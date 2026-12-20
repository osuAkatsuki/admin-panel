<?php

/**
 * Limits how many different wrong passwords can be tried from an address and for an
 * account.
 *
 * hanayo, bancho-service-rs and score-service-rs use the same counts, so that nobody can
 * go on guessing in another place. The keys, the fingerprints and the limits have to match.
 */
class WrongPasswords
{
	const LIMIT_PER_ADDRESS = 20;
	const LIMIT_PER_ACCOUNT = 10;
	const LIMIT_PER_KNOWN_ADDRESS = 100;
	const WINDOW_SECONDS = 3600;

	private $userId;
	private $addedTo = [];
	private $fingerprint;

	/**
	 * Has to be called before checking a password, and Succeeded after it if the password
	 * is right. Counting only afterwards would let many guesses through at the same moment.
	 */
	public static function BeginAttempt($username, $passwordMd5)
	{
		$user = $GLOBALS["db"]->fetch("SELECT id FROM users WHERE username_safe = ?", [safeUsername($username)]);
		$userId = $user ? (int) $user["id"] : null;

		$account = $userId ?? "unknown:" . self::ShortMd5(safeUsername($username));

		$attempt = new self();
		$attempt->userId = $userId;
		$attempt->fingerprint = self::ShortMd5($account . ":" . $passwordMd5);

		// The account comes second, so that a refused address never touches its count
		$fromAddress = $attempt->Count("akatsuki:wrong_passwords:address:" . self::Network(self::Address()));
		$mayGoOn = $fromAddress <= self::LIMIT_PER_ADDRESS
			|| ($fromAddress <= self::LIMIT_PER_KNOWN_ADDRESS && self::IsKnownAddress($userId));
		if ($mayGoOn) {
			$mayGoOn = $attempt->Count("akatsuki:wrong_passwords:account:" . $account) <= self::LIMIT_PER_ACCOUNT
				|| self::IsKnownAddress($userId);
		}
		if (!$mayGoOn) {
			$attempt->Log(true);
			$attempt->Succeeded();
			throw new Exception("There were too many wrong passwords. Please try again in an hour.");
		}
		return $attempt;
	}

	/**
	 * Logs a wrong password. The same one is only logged once an hour.
	 */
	public function Failed()
	{
		if ($this->addedTo) {
			$this->Log(false);
		}
	}

	// Never includes what was entered, because people sometimes type their password into the
	// wrong field. Lines with this event are kept for a shorter time than others, because of
	// the address (see config/loki in hetzner-infra).
	private function Log($refused)
	{
		error_log(json_encode(array_filter([
			"message" => "Failed login",
			"event" => "failed_login",
			"ip" => self::Address(),
			"user_id" => $this->userId,
			"refused" => $refused,
		], fn($value) => $value !== null)));
	}

	public function Succeeded()
	{
		redisConnect();
		foreach ($this->addedTo as $key) {
			$GLOBALS["redis"]->sRem($key, $this->fingerprint);
		}
	}

	private function Count($key)
	{
		redisConnect();
		list($added, , $count) = $GLOBALS["redis"]->multi()
			->sAdd($key, $this->fingerprint)
			->rawCommand("EXPIRE", $key, self::WINDOW_SECONDS, "NX")
			->sCard($key)
			->exec();
		if ($added) {
			$this->addedTo[] = $key;
		}
		return $count;
	}

	private static function IsKnownAddress($userId)
	{
		if ($userId === null) {
			return false;
		}
		$known = $GLOBALS["db"]->fetchAll("SELECT ip FROM ip_user WHERE userid = ?", [$userId]);
		return in_array(self::Network(self::Address()), array_map([self::class, "Network"], array_column($known, "ip")), true);
	}

	// getIP returns the address of our own proxy, which all visitors share
	private static function Address()
	{
		return $_SERVER["HTTP_CF_CONNECTING_IP"] ?? getIP();
	}

	// Long enough that nobody can choose guesses that count as one
	private static function ShortMd5($value)
	{
		return substr(md5($value), 0, 16);
	}

	// An IPv6 network counts as one address, because one customer gets all of it
	private static function Network($ip)
	{
		$bytes = @inet_pton($ip);
		if ($bytes === false || strlen($bytes) === 4) {
			return $ip;
		}
		if (substr($bytes, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
			return inet_ntop(substr($bytes, 12));
		}
		return inet_ntop(substr($bytes, 0, 8) . str_repeat("\0", 8)) . "/64";
	}
}
