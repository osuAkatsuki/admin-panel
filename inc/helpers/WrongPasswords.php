<?php

/**
 * Limits how many different wrong passwords an address can try.
 *
 * hanayo, bancho-service-rs and score-service-rs use the same counts, so that nobody
 * can go on guessing in another place. The keys and the fingerprints have to match.
 */
class WrongPasswords
{
	const LIMIT = 20;
	const WINDOW_SECONDS = 3600;

	public static function LimitReached()
	{
		redisConnect();
		return $GLOBALS["redis"]->sCard(self::Key(self::Address())) >= self::LIMIT;
	}

	public static function Add($username, $passwordMd5)
	{
		redisConnect();
		$key = self::Key(self::Address());
		// So short that many passwords share it, so it can't reveal one
		$fingerprint = substr(md5(safeUsername($username) . ":" . $passwordMd5), 0, 4);
		$GLOBALS["redis"]->multi()->sAdd($key, $fingerprint)->expire($key, self::WINDOW_SECONDS)->exec();
	}

	// getIP returns the address of our own proxy, which all visitors share
	private static function Address()
	{
		return $_SERVER["HTTP_CF_CONNECTING_IP"] ?? getIP();
	}

	/**
	 * An IPv6 network counts as one address, because one customer gets all of it.
	 */
	public static function Key($ip)
	{
		$bytes = @inet_pton($ip);
		if ($bytes !== false && strlen($bytes) === 16) {
			if (substr($bytes, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
				$ip = inet_ntop(substr($bytes, 12));
			} else {
				$ip = inet_ntop(substr($bytes, 0, 8) . str_repeat("\0", 8)) . "/64";
			}
		}
		return "akatsuki:wrong_passwords:" . $ip;
	}
}
