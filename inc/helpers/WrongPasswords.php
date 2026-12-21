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
		$attempt->fingerprint = self::ShortMd5($account . ":" . $passwordMd5);

		// The account comes second, so that a refused address never touches its count
		[$fromAddress, $isNew] = $attempt->Count("akatsuki:wrong_passwords:address:" . self::Network(self::Address()));
		$mayGoOn = !self::IsFull($fromAddress, self::LIMIT_PER_ADDRESS, $isNew)
			|| ($fromAddress <= self::LIMIT_PER_KNOWN_ADDRESS && self::IsKnownAddress($userId));
		if ($mayGoOn) {
			[$forAccount, $isNew] = $attempt->Count("akatsuki:wrong_passwords:account:" . $account);
			$mayGoOn = !self::IsFull($forAccount, self::LIMIT_PER_ACCOUNT, $isNew)
				|| self::IsKnownAddress($userId);
		}
		if (!$mayGoOn) {
			$attempt->Succeeded();
			throw new Exception("There were too many wrong passwords. Please try again in an hour.");
		}
		return $attempt;
	}

	public function Succeeded()
	{
		redisConnect();
		foreach ($this->addedTo as $key) {
			$GLOBALS["redis"]->sRem($key, $this->fingerprint);
		}
	}

	/*
	 * Whether an attempt goes over a limit. Once the limit is reached, every password that isn't counted yet goes over
	 * it, and so does every one that is: otherwise the answer would tell which passwords somebody tried. The other
	 * services have the same rule, and test it with the same values.
	 */
	public static function IsFull($count, $limit, $isNew)
	{
		return $count > $limit || ($count == $limit && !$isNew);
	}

	// Adds the password to a key. Returns how many there are, and whether it wasn't there yet.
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
		return [$count, (bool) $added];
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
