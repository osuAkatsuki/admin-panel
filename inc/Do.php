<?php

// We aren't calling the class Do because otherwise it would conflict with do { } while ();
class D
{
	/*
	 * SaveSystemSettings
	 * Save system settings function (ADMIN CP)
	 */
	public static function SaveSystemSettings()
	{
		try {
			// Get values
			if (isset($_POST['wm'])) {
				$wm = $_POST['wm'];
			} else {
				$wm = 0;
			}
			if (isset($_POST['gm'])) {
				$gm = $_POST['gm'];
			} else {
				$gm = 0;
			}
			if (isset($_POST['r'])) {
				$r = $_POST['r'];
			} else {
				$r = 0;
			}
			if (!empty($_POST['ga'])) {
				$ga = $_POST['ga'];
			} else {
				$ga = '';
			}
			if (!empty($_POST['ha'])) {
				$ha = $_POST['ha'];
			} else {
				$ha = '';
			}
			// Save new values
			$GLOBALS['db']->execute("UPDATE system_settings SET value_int = ? WHERE name = 'website_maintenance' LIMIT 1", [$wm]);
			$GLOBALS['db']->execute("UPDATE system_settings SET value_int = ? WHERE name = 'game_maintenance' LIMIT 1", [$gm]);
			$GLOBALS['db']->execute("UPDATE system_settings SET value_int = ? WHERE name = 'registrations_enabled' LIMIT 1", [$r]);
			$GLOBALS['db']->execute("UPDATE system_settings SET value_string = ? WHERE name = 'website_global_alert' LIMIT 1", [$ga]);
			$GLOBALS['db']->execute("UPDATE system_settings SET value_string = ? WHERE name = 'website_home_alert' LIMIT 1", [$ha]);
			// RAP log
			postWebhookMessage("has updated system settings.\n\n> :gear: Visit [System Settings](https://old.akatsuki.gg/index.php?p=101) page on **Admin Panel**");
			rapLog("has updated system settings");
			// Done, redirect to success page
			redirect('index.php?p=101&s=Settings saved!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=101&e=' . $e->getMessage());
		}
	}

	/*
	 * SaveBanchoSettings
	 * Save bancho settings function (ADMIN CP)
	 */
	public static function SaveBanchoSettings()
	{
		try {
			// Get values
			if (isset($_POST['bm'])) {
				$bm = $_POST['bm'];
			} else {
				$bm = 0;
			}
			if (isset($_POST['od'])) {
				$od = $_POST['od'];
			} else {
				$od = 0;
			}
			if (isset($_POST['rm'])) {
				$rm = $_POST['rm'];
			} else {
				$rm = 0;
			}
			if (!empty($_POST['lm'])) {
				$lm = $_POST['lm'];
			} else {
				$lm = '';
			}
			if (!empty($_POST['ln'])) {
				$ln = $_POST['ln'];
			} else {
				$ln = '';
			}
			if (!empty($_POST['cv'])) {
				$cv = $_POST['cv'];
			} else {
				$cv = '';
			}
			if (!empty($_POST['cmd5'])) {
				$cmd5 = $_POST['cmd5'];
			} else {
				$cmd5 = '';
			}
			// Save new values
			$GLOBALS['db']->execute("UPDATE bancho_settings SET value_int = ? WHERE name = 'bancho_maintenance' LIMIT 1", [$bm]);
			$GLOBALS['db']->execute("UPDATE bancho_settings SET value_int = ? WHERE name = 'free_direct' LIMIT 1", [$od]);
			$GLOBALS['db']->execute("UPDATE bancho_settings SET value_int = ? WHERE name = 'restricted_joke' LIMIT 1", [$rm]);
			$GLOBALS['db']->execute("UPDATE bancho_settings SET value_string = ? WHERE name = 'login_messages' LIMIT 1", [$lm]);
			$GLOBALS['db']->execute("UPDATE bancho_settings SET value_string = ? WHERE name = 'login_notification' LIMIT 1", [$ln]);
			$GLOBALS['db']->execute("UPDATE bancho_settings SET value_string = ? WHERE name = 'osu_versions' LIMIT 1", [$cv]);
			$GLOBALS['db']->execute("UPDATE bancho_settings SET value_string = ? WHERE name = 'osu_md5s' LIMIT 1", [$cmd5]);
			// Pubsub
			redisConnect();
			$GLOBALS["redis"]->publish("peppy:reload_settings", "reload");
			// Rap log
			postWebhookMessage("has updated Bancho settings.\n\n> :gear: Visit [Bancho Settings](https://old.akatsuki.gg/index.php?p=111) page on **Admin Panel**");
			rapLog("has updated Bancho settings");
			// Done, redirect to success page
			redirect('index.php?p=111&s=Settings saved!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=111&e=' . $e->getMessage());
		}
	}

	/*
	 * SaveEditUser
	 * Save edit user function (ADMIN CP)
	 */
	public static function SaveEditUser()
	{
		try {
			$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			// Check if everything is set (username color, username style, rank, allowed and notes can be empty)
			if (!$id || !isset($_POST['up'], $_POST['aka'])) {
				throw new Exception('Nice troll');
			}
			// Check if this user exists and get old data
			$oldData = $GLOBALS["db"]->fetch("SELECT privileges, country, username FROM users WHERE id = ?", [$id]);
			if (!$oldData) {
				throw new Exception("That user doesn\'t exist");
			}
			// Check if we can edit this user
			if ((($oldData["privileges"] & Privileges::AdminManageUsers) > 0) && $id !== (int)$_SESSION["userid"] && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to edit this user");
			}

			$privileges = null;
			if ($id !== (int)$_SESSION["userid"] && hasPrivilege(Privileges::AdminManagePrivileges)) {
				$privileges = filter_input(INPUT_POST, 'priv', FILTER_VALIDATE_INT, [
					'options' => ['min_range' => 0, 'max_range' => 2147483647],
				]);
				if ($privileges === false) {
					throw new Exception('Invalid privilege value');
				}
				$addedPrivileges = (int)$privileges & ~(int)$oldData["privileges"];
				if (!currentUserCanGrantPrivileges($addedPrivileges)) {
					throw new Exception("You can't give privileges that you don't have yourself");
				}
			}

			// Check if silence end has changed. if so, we have to kick the client
			// in order to silence him
			//$oldse = current($GLOBALS["db"]->fetch("SELECT silence_end FROM users WHERE username = ?", array($_POST["u"])));

			// Save new data (email, and cm notes)
			$GLOBALS['db']->execute('UPDATE users SET notes = ? WHERE id = ? LIMIT 1', [$_POST['ncm'], $id]);
			// Edit silence time if we can silence users
			if (hasPrivilege(Privileges::AdminSilenceUsers)) {
				$GLOBALS['db']->execute('UPDATE users SET silence_end = ?, silence_reason = ? WHERE id = ? LIMIT 1', [$_POST['se'], $_POST['sr'], $id]);
			}
			// Edit privileges if we can
			if ($privileges !== null) {
				$restricted = ($privileges & Privileges::UserPublic) === 0;
				if ($restricted) {
					$privileges &= ~Privileges::UserPendingVerification;
				}
				$GLOBALS['db']->execute('UPDATE users SET privileges = ? WHERE id = ? LIMIT 1', [$privileges, $id]);
				updateBanBancho($id, $restricted);
			}
			// Save new userpage
			$GLOBALS['db']->execute('UPDATE users SET userpage_content = ? WHERE id = ? LIMIT 1', [$_POST['up'], $id]);
			// Update country flag if set
			if (isset($_POST['country']) && countryCodeToReadable($_POST['country']) != 'unknown country' && $oldData["country"] != $_POST['country']) {
				$GLOBALS['db']->execute('UPDATE users SET country = ? WHERE id = ?', [$_POST['country'], $id]);

				postWebhookMessage(sprintf("has changed [%s](https://akatsuki.gg/u/%s)'s flag to :flag_%s:", $oldData["username"], $id, strtolower($_POST['country'])));
				rapLog(sprintf("has changed %s's flag to %s", $oldData["username"], $_POST['country']));
			}
			// Set username style/color/aka
			$GLOBALS['db']->execute('UPDATE users SET username_aka = ? WHERE id = ?', [$_POST['aka'], $id]);
			// RAP log
			postWebhookMessage(sprintf("has edited [%s](https://akatsuki.gg/u/%s)\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $oldData["username"], $id, $id));
			rapLog(sprintf("has edited user %s", $oldData["username"]));
			// Done, redirect to success page
			redirect('index.php?p=102&s=User edited!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	/*
	 * BanUnbanUser
	 * Ban/Unban user function (ADMIN CP)
	 */
	public static function BanUnbanUser()
	{
		try {
			// Check if everything is set
			if (empty($_GET['id'])) {
				throw new Exception('Nice troll.');
			}
			// Get user's username
			$userData = $GLOBALS['db']->fetch('SELECT username, privileges FROM users WHERE id = ? LIMIT 1', $_GET['id']);
			if (!$userData) {
				throw new Exception("User doesn't exist");
			}
			// Check if we can ban this user
			if (($userData["privileges"] & Privileges::AdminManageUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to ban this user");
			}
			// Get new allowed value
			if (($userData["privileges"] & Privileges::UserNormal) > 0) {
				// Ban, reset UserNormal and UserPublic bits
				$banDateTime = time();
				$newPrivileges = $userData["privileges"] & ~Privileges::UserNormal;
				$newPrivileges &= ~(Privileges::UserPublic | Privileges::UserPendingVerification);
			} else {
				// Unban, set UserNormal and UserPublic bits
				$banDateTime = 0;
				$newPrivileges = $userData["privileges"] | Privileges::UserNormal;
			}
			//$newPrivileges = $userData["privileges"] ^ Privileges::UserBasic;
			// Change privileges
			$GLOBALS['db']->execute('UPDATE users SET privileges = ?, ban_datetime = ? WHERE id = ? LIMIT 1', [$newPrivileges, $banDateTime, $_GET['id']]);
			updateBanBancho($_GET["id"], ($newPrivileges & Privileges::UserPublic) === 0);
			// Rap log
			postWebhookMessage(sprintf("has %s user [%s](https://akatsuki.gg/u/%s).\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", ($newPrivileges & Privileges::UserNormal) > 0 ? "unbanned" : "banned", $userData["username"], $_GET['id'], $_GET['id']));
			rapLog(sprintf("has %s user %s", ($newPrivileges & Privileges::UserNormal) > 0 ? "unbanned" : "banned", $userData["username"]));
			// Done, redirect to success page
			redirect('index.php?p=102&s=User banned/unbanned/activated!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	/*
	 * QuickEditUser
	 * Redirects to the edit user page for the user with $_POST["u"] username
	 */
	public static function QuickEditUser($email = false)
	{
		try {
			// Check if everything is set
			if (empty($_POST['u'])) {
				throw new Exception('Nice troll.');
			}
			// Get user id
			$id = current($GLOBALS['db']->fetch(sprintf('SELECT id FROM users WHERE %s = ? LIMIT 1', $email ? 'email' : 'username'), [$_POST['u']]));
			// Check if that user exists
			if (!$id) {
				throw new Exception("That user doesn't exist");
			}
			// Done, redirect to edit page
			redirect('index.php?p=103&id=' . $id);
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	/*
	 * QuickEditUserBadges
	 * Redirects to the edit user badges page for the user with $_POST["u"] username
	 */
	public static function QuickEditUserBadges()
	{
		try {
			// Check if everything is set
			if (empty($_POST['u'])) {
				throw new Exception('Nice troll.');
			}
			// Get user id
			$id = current($GLOBALS['db']->fetch('SELECT id FROM users WHERE username = ? LIMIT 1', $_POST['u']));
			// Check if that user exists
			if (!$id) {
				throw new Exception("That user doesn't exist");
			}
			// Done, redirect to edit page
			redirect('index.php?p=110&id=' . $id);
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=108&e=' . $e->getMessage());
		}
	}

	/*
	 * ChangeIdentity
	 * Change identity function (ADMIN CP)
	 */
	public static function ChangeIdentity()
	{
		try {
			// Check if everything is set
			$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			if (!$id || empty($_POST['newu'])) {
				throw new Exception('Nice troll.');
			}
			// Check if we can edit this user
			$userData = $GLOBALS["db"]->fetch("SELECT privileges, username FROM users WHERE id = ? LIMIT 1", [$id]);
			if (!$userData) {
				throw new Exception("User doesn't exist");
			}
			if ((($userData["privileges"] & Privileges::AdminManageUsers) > 0) && $id !== (int)$_SESSION["userid"] && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to edit this user");
			}
			// No username with mixed spaces
			if (strpos($_POST["newu"], " ") !== false && strpos($_POST["newu"], "_") !== false) {
				throw new Exception('Usernames with both spaces and underscores are not supported.');
			}
			// Check if username is already in db
			$safe = safeUsername($_POST["newu"]);
			$trimmedName = trim($_POST["newu"]);
			if ($GLOBALS['db']->fetch('SELECT * FROM users WHERE username_safe = ? AND id != ? LIMIT 1', [$safe, $id])) {
				throw new Exception('Username already used by another user. No changes have been made.');
			}

			// Send username change work to pep.py
			redisConnect();
			$GLOBALS["redis"]->publish("peppy:change_username", json_encode([
				"userID" => $id,
				"newUsername" => $trimmedName
			]));

			$GLOBALS["redis"]->publish("api:change_username", $id);

			// log this username change to the users rap notes
			appendNotes($id, sprintf("Username change: '%s' -> '%s'", $userData["username"], $trimmedName));

			// rap log
			postWebhookMessage(sprintf("has changed %s's username to [%s](https://akatsuki.gg/u/%s).\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $userData["username"], $trimmedName, $id, $id));
			rapLog(sprintf("has changed %s's username to %s", $userData["username"], $trimmedName));
			// Done, redirect to success page
			redirect('index.php?p=102&s=User identity changed! It might take a while to change the username if the user is online on Bancho.');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	/*
	 * ChangeWhitelist
	 * Change whitelist function (ADMIN CP)
	 */
	public static function ChangeWhitelist()
	{
		try {
			// Check if everything is set
			if (!isset($_POST['id']) || !isset($_POST['newwhitelist']) || empty($_POST['id'])) {
				throw new Exception('Nice troll.');
			}
			// Check if we can edit this user
			$userData = $GLOBALS["db"]->fetch("SELECT username, privileges, whitelist FROM users WHERE id = ? LIMIT 1", [$_POST["id"]]);
			if (!$userData) {
				throw new Exception("User doesn't exist");
			}
			if ((($userData["privileges"] & Privileges::AdminManageUsers) > 0) && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to edit this user");
			}

			// whitelist must be a value between 0 and 7
			if ($_POST["newwhitelist"] < 0 || $_POST["newwhitelist"] > 7) {
				throw new Exception("Invalid whitelist value");
			}

			$GLOBALS['db']->execute('UPDATE users SET whitelist = ? WHERE id = ?', [$_POST['newwhitelist'], $_POST["id"]]);
			// MySQL may store another value than the posted one, such as 1 for "0.5", so log what it stored
			$newWhitelist = $GLOBALS["db"]->fetch("SELECT whitelist FROM users WHERE id = ? LIMIT 1", [$_POST["id"]])["whitelist"];

			$oldWhitelistName = getWhitelist($userData["whitelist"]) ?: "None";
			$newWhitelistName = getWhitelist($newWhitelist) ?: "None";

			// log this whitelist change to the users rap notes
			appendNotes($_POST["id"], sprintf("Whitelist change: %s -> %s by %s (%s)", $oldWhitelistName, $newWhitelistName, $_SESSION["username"], $_SESSION["userid"]));

			// rap log
			postWebhookMessage(sprintf("has changed %s's whitelist from %s to %s.\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $userData["username"], $oldWhitelistName, $newWhitelistName, $_POST["id"]));
			rapLog(sprintf("has changed %s's whitelist from %s to %s", $userData["username"], $oldWhitelistName, $newWhitelistName));
			// Done, redirect to success page
			redirect('index.php?p=102&s=User whitelist changed! It might take a while to change the whitelist if the user is online on Bancho.');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	/*
	 * ChangeEmailAddress
	 * Change email address function (ADMIN CP)
	 */
	public static function ChangeEmailAddress()
	{
		try {
			// Check if everything is set
			if (!isset($_POST['id']) || !isset($_POST['newe']) || empty($_POST['id']) || empty($_POST['newe'])) {
				throw new Exception('Nice troll.');
			}
			// Check if we can edit this user
			$privileges = $GLOBALS["db"]->fetch("SELECT privileges FROM users WHERE id = ? LIMIT 1", [$_POST["id"]]);
			if (!$privileges) {
				throw new Exception("User doesn't exist");
			}
			$privileges = current($privileges);
			if ((($privileges & Privileges::AdminManageUsers) > 0) && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to edit this user");
			}
			// Validate email address
			if (!filter_var($_POST["newe"], FILTER_VALIDATE_EMAIL)) {
				throw new Exception('Invalid email address');
			}
			// Check if email address is already in db
			if ($GLOBALS['db']->fetch('SELECT * FROM users WHERE email = ? AND id != ? LIMIT 1', [$_POST["newe"], $_POST["id"]])) {
				throw new Exception('Email address already used by another user. No changes have been made.');
			}

			$GLOBALS['db']->execute('UPDATE users SET email = ? WHERE id = ?', [$_POST['newe'], $_POST["id"]]);

			// log this email address change to the users rap notes
			appendNotes($_POST["id"], sprintf("Email address changed by admin '%s' (%s)", $_SESSION["username"], $_SESSION["userid"]));

			// Done, redirect to success page
			redirect('index.php?p=102&s=User email address changed!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	/*
	 * SaveBadge
	 * Save badge function (ADMIN CP)
	 */
	public static function SaveBadge()
	{
		try {
			// Check if everything is set
			if (!isset($_POST['id']) || !isset($_POST['n']) || !isset($_POST['i']) || !isset($_POST['c']) || empty($_POST['n']) || empty($_POST['i'])) {
				throw new Exception('Nice troll.');
			}

			// Check if we are creating or editing a doc page
			if ($_POST['id'] == 0) {
				if (empty($_POST['c'])) {
					$GLOBALS['db']->execute('INSERT INTO badges (id, name, icon, colour) VALUES (NULL, ?, ?, NULL)', [$_POST['n'], $_POST['i']]);
				} else {
					$GLOBALS['db']->execute('INSERT INTO badges (id, name, icon, colour) VALUES (NULL, ?, ?, ?)', [$_POST['n'], $_POST['i'], $_POST['c']]);
				}
			} else {
				if (empty($_POST['c'])) {
					$GLOBALS['db']->execute('UPDATE badges SET name = ?, icon = ?, colour = NULL WHERE id = ? LIMIT 1', [$_POST['n'], $_POST['i'], $_POST['id']]);
				} else {
					$GLOBALS['db']->execute('UPDATE badges SET name = ?, icon = ?, colour = ? WHERE id = ? LIMIT 1', [$_POST['n'], $_POST['i'], $_POST['c'], $_POST['id']]);
				}
			}
			// RAP log
			postWebhookMessage(sprintf("has %s badge %s.\n\n> :gear: [View all badges](https://old.akatsuki.gg/index.php?p=109) on **Admin Panel**", $_POST['id'] == 0 ? "created" : "edited", $_POST["n"]));
			rapLog(sprintf("has %s badge %s", $_POST['id'] == 0 ? "created" : "edited", $_POST["n"]));
			// Done, redirect to success page
			redirect('index.php?p=108&s=Badge edited!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=108&e=' . $e->getMessage());
		}
	}

	/*
	 * SaveUserBadges
	 * Save user badges function (ADMIN CP)
	 */
	public static function SaveUserBadges()
	{
		try {
			// Check if everything is set
			if (!isset($_POST['u']) || !isset($_POST['b01']) || !isset($_POST['b02']) || !isset($_POST['b03']) || !isset($_POST['b04']) || !isset($_POST['b05']) || !isset($_POST['b06']) || empty($_POST['u'])) {
				throw new Exception('Nice troll.');
			}
			$user = $GLOBALS['db']->fetch('SELECT id FROM users WHERE username = ?', $_POST['u']);
			// Make sure that this user exists
			if (!$user) {
				throw new Exception("That user doesn't exist.");
			}
			requireMayActOn($user["id"]);
			// delete current badges
			$GLOBALS["db"]->execute("DELETE FROM user_badges WHERE user = ?", [$user["id"]]);
			// add badges
			for ($i = 0; $i <= 6; $i++) {
				$x = $_POST["b0" . $i];
				if ($x == 0) continue;
				$GLOBALS["db"]->execute("INSERT INTO user_badges(user, badge) VALUES (?, ?);", [$user["id"], $x]);
			}
			// RAP log
			postWebhookMessage(sprintf("has edited [%s](https://akatsuki.gg/u/%s)'s badges.\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $_POST["u"], $user["id"], $user["id"]));
			rapLog(sprintf("has edited %s's badges", $_POST["u"]));
			// Done, redirect to success page
			redirect('index.php?p=108&s=Badge edited!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=108&e=' . $e->getMessage());
		}
	}

	/*
	 * GrantDan
	 * Gives a mania dan to a user who proved it on another server (ADMIN CP)
	 */
	public static function GrantDan()
	{
		$userID = (int)($_POST['id'] ?? 0);
		try {
			$username = self::usernameForDans($userID);
			$danName = self::danName((int)($_POST['dan'] ?? 0));
			$reason = trim($_POST['reason'] ?? '');
			$proofUrl = trim($_POST['proof'] ?? '');
			if ($reason === '' || mb_strlen($reason) > 255) {
				throw new Exception('Write a reason of at most 255 characters.');
			}
			if (!preg_match('#^https?://#i', $proofUrl) || strlen($proofUrl) > 512 || !filter_var($proofUrl, FILTER_VALIDATE_URL)) {
				throw new Exception('Link the proof, with an address that starts with https://.');
			}

			$granted = $GLOBALS['db']->execute(
				'INSERT IGNORE INTO dan_grants (user_id, dan_id, granted_by, reason, proof_url) VALUES (?, ?, ?, ?, ?)',
				[$userID, (int)$_POST['dan'], $_SESSION['userid'], $reason, $proofUrl]
			);
			if ($granted->rowCount() !== 1) {
				throw new Exception("This user was already granted $danName.");
			}

			postWebhookMessage(sprintf("has granted %s to [%s](https://akatsuki.gg/u/%s).\n\nReason: %s\nProof: %s", $danName, $username, $userID, $reason, $proofUrl));
			rapLog(sprintf('has granted %s to %s (%s) for: %s (%s)', $danName, $username, $userID, $reason, $proofUrl));
			redirect("index.php?p=145&id=$userID&s=" . urlencode("Granted $danName!"));
		} catch (Exception $e) {
			redirect("index.php?p=145&id=$userID&e=" . urlencode($e->getMessage()));
		}
	}

	/*
	 * RevokeDan
	 * Takes back a dan that staff gave. Dans that the user earned stay (ADMIN CP)
	 */
	public static function RevokeDan()
	{
		$userID = (int)($_POST['id'] ?? 0);
		try {
			$username = self::usernameForDans($userID);
			$danName = self::danName((int)($_POST['dan'] ?? 0));

			$revoked = $GLOBALS['db']->execute('DELETE FROM dan_grants WHERE user_id = ? AND dan_id = ?', [$userID, (int)$_POST['dan']]);
			if ($revoked->rowCount() !== 1) {
				throw new Exception("This user wasn't granted $danName.");
			}

			postWebhookMessage(sprintf('has revoked %s from [%s](https://akatsuki.gg/u/%s).', $danName, $username, $userID));
			rapLog(sprintf('has revoked %s from %s (%s)', $danName, $username, $userID));
			redirect("index.php?p=145&id=$userID&s=" . urlencode("Revoked $danName!"));
		} catch (Exception $e) {
			redirect("index.php?p=145&id=$userID&e=" . urlencode($e->getMessage()));
		}
	}

	private static function usernameForDans($userID)
	{
		$user = $GLOBALS['db']->fetch('SELECT username FROM users WHERE id = ?', [$userID]);
		if (!$user) {
			throw new Exception("That user doesn't exist.");
		}
		requireMayActOn($userID);
		return $user['username'];
	}

	private static function danName($danID)
	{
		$dan = $GLOBALS['db']->fetch('SELECT ladder, name FROM dans WHERE id = ?', [$danID]);
		if (!$dan) {
			throw new Exception("That dan doesn't exist.");
		}
		return readableDanLadder($dan['ladder']) . ' ' . $dan['name'];
	}

	/*
	 * RemoveBadge
	 * Remove badge function (ADMIN CP)
	 */
	public static function RemoveBadge()
	{
		try {
			// Make sure that this is not the "None badge"
			if (empty($_GET['id'])) {
				throw new Exception("You can't delete this badge.");
			}
			// Make sure that this badge exists
			$name = $GLOBALS['db']->fetch('SELECT name FROM badges WHERE id = ? LIMIT 1', $_GET['id']);
			// Badge doesn't exists wtf
			if (!$name) {
				throw new Exception("This badge doesn't exists");
			}
			// Delete badge
			$GLOBALS['db']->execute('DELETE FROM badges WHERE id = ? LIMIT 1', $_GET['id']);
			// delete badge from relationships table
			$GLOBALS['db']->execute('DELETE FROM user_badges WHERE badge = ?', $_GET['id']);
			// RAP log
			$badgeName = current($name) ?: 'Unknown Badge';
			postWebhookMessage(sprintf("has deleted badge %s.\n\n> :gear: [View all badges](https://old.akatsuki.gg/index.php?p=109) on **Admin Panel**", $badgeName));
			rapLog(sprintf("has deleted badge %s", $badgeName));
			// Done, redirect to success page
			redirect('index.php?p=108&s=Badge deleted!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=108&e=' . $e->getMessage());
		}
	}

	/*
	 * SilenceUser
	 * Silence someone (ADMIN CP)
	 */
	public static function silenceUser()
	{
		try {
			// Check if everything is set
			if (!isset($_POST['u']) || !isset($_POST['c']) || !isset($_POST['un']) || !isset($_POST['r']) || !isset($_POST["r"]) || empty($_POST['u']) || empty($_POST['un']) || empty($_POST["r"])) {
				throw new Exception('Invalid request');
			}
			// Get user id
			$id = getUserID($_POST["u"]);
			// Check if that user exists
			if (!$id) {
				throw new Exception("That user doesn't exist");
			}
			requireMayActOn($id);
			// Calculate silence period length
			$silenceLength = (int) $_POST['c'] * (int) $_POST['un'];
			if ($silenceLength > (60 * 60 * 24 * 30)) {
				throw new Exception('Invalid silence length. Maximum silence length is 30 days.');
			}
			// Silence and reconnect that user
			$GLOBALS["db"]->execute("UPDATE users SET silence_end = ?, silence_reason = ? WHERE id = ? LIMIT 1", [time() + $silenceLength, $_POST["r"], $id]);
			updateSilenceBancho($id);
			// RAP log and redirect
			if ($silenceLength > 0) {
				postWebhookMessage(sprintf("has silenced user [%s](https://akatsuki.gg/u/%s) for %s.\n**Reason**: \"%s\"\n\n\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $_POST['u'], $id, timeDifference(time() + $silenceLength, time(), false), $_POST["r"], $id));
				rapLog(sprintf("has silenced user %s for %s for the following reason: \"%s\"", $_POST['u'], timeDifference(time() + $silenceLength, time(), false), $_POST["r"]));
				$msg = 'index.php?p=102&s=User silenced!';
			} else {
				postWebhookMessage(sprintf("has removed [%s](https://akatsuki.gg/u/%s)'s silence", $_POST['u'], $id));
				rapLog(sprintf("has removed %s's silence", $_POST['u']));
				$msg = 'index.php?p=102&s=User silence removed!';
			}
			if (isset($_POST["resend"])) {
				redirect(stripSuccessError($_SERVER["HTTP_REFERER"]) . '&s=' . $msg);
			} else {
				redirect('index.php?p=102&s=' . $msg);
			}
		} catch (Exception $e) {
			// Redirect to Exception page
			if (isset($_POST["resend"])) {
				redirect(stripSuccessError($_SERVER["HTTP_REFERER"]) . '&e=' . $e->getMessage());
			} else {
				redirect('index.php?p=102&e=' . $e->getMessage());
			}
		}
	}

	/*
	 * KickUser
	 * Kick someone from bancho (ADMIN CP)
	 */
	public static function KickUser()
	{
		try {
			// Check if everything is set
			if (!isset($_POST['u']) || empty($_POST['u']) || !isset($_POST["r"]) || empty($_POST["r"])) {
				throw new Exception('Invalid request');
			}
			// Get user id
			$id = current($GLOBALS['db']->fetch('SELECT id FROM users WHERE username = ? LIMIT 1', $_POST['u']));
			// Check if that user exists
			if (!$id) {
				throw new Exception("That user doesn't exist");
			}
			requireMayActOn($id);
			// Kick that user
			redisConnect();
			$GLOBALS["redis"]->publish("peppy:disconnect", json_encode([
				"userID" => intval($id),
				"reason" => $_POST["r"]
			]));
			// Rap log
			postWebhookMessage(sprintf("has kicked [%s](https://akatsuki.gg/u/%s) from the server.\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", getUserUsername($id), $id, $id));
			rapLog(sprintf("has kicked %s from the server", getUserUsername($id)));
			// Done, redirect to success page
			redirect('index.php?p=102&s=User kicked!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	/*
	 * ResetAvatar
	 * Reset soneone's avatar (ADMIN CP)
	 */
	public static function ResetAvatar()
	{
		try {
			// Check if everything is set
			if (!isset($_GET['id']) || empty($_GET['id'])) {
				throw new Exception('Invalid request');
			}
			requireMayActOn((int)$_GET['id']);
			global $INTERNAL_ASSETS_SERVICE_BASE_URL;
			// Remove the avatar via the assets service
			$ch = curl_init($INTERNAL_ASSETS_SERVICE_BASE_URL . "/api/v1/users/" . (int) $_GET["id"] . "/avatar");
			curl_setopt_array($ch, [
				CURLOPT_CUSTOMREQUEST => "DELETE",
				CURLOPT_HTTPHEADER => ["X-Api-Key: " . ASSETS_SERVICE_API_KEY],
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT => 5,
			]);
			curl_exec($ch);
			$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			if ($status !== 204) {
				throw new Exception("Failed to reset avatar (assets service returned HTTP $status)");
			}
			// Rap log
			postWebhookMessage(sprintf("has reset [%s](https://akatsuki.gg/u/%s)'s Avatar\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", getUserUsername($_GET['id']), $_GET['id'], $_GET['id']));
			rapLog(sprintf("has reset %s's Avatar", getUserUsername($_GET['id'])));
			// Done, redirect to success page
			redirect('index.php?p=102&s=Avatar reset!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	private static function connectionLinkDefinitions()
	{
		return [
			'discord' => [
				'label' => 'Discord',
				'idColumn' => 'discord_account_id',
				'selectColumns' => 'username, discord_account_id',
				'updateSql' => 'UPDATE users SET discord_account_id = NULL WHERE id = ? LIMIT 1',
			],
			'twitch' => [
				'label' => 'Twitch',
				'idColumn' => 'twitch_account_id',
				'selectColumns' => 'username, twitch_account_id',
				'updateSql' => 'UPDATE users SET twitch_account_id = NULL, twitch_username = NULL WHERE id = ? LIMIT 1',
			],
			'osu' => [
				'label' => 'osu!',
				'idColumn' => 'official_osu_user_id',
				'selectColumns' => 'username, official_osu_user_id',
				'updateSql' => 'UPDATE users SET official_osu_user_id = NULL, official_osu_username = NULL WHERE id = ? LIMIT 1',
			],
		];
	}

	/*
	 * ResetConnectionLink
	 * Reset someone's connected profile link (ADMIN CP)
	 */
	public static function ResetConnectionLink()
	{
		try {
			// Check if everything is set
			if (!isset($_GET['id']) || empty($_GET['id'])) {
				throw new Exception('Invalid request');
			}

			if (!isset($_GET['provider']) || empty($_GET['provider'])) {
				throw new Exception('Invalid connection provider');
			}
			requireMayActOn((int)$_GET['id']);

			$definitions = self::connectionLinkDefinitions();
			if (!isset($definitions[$_GET['provider']])) {
				throw new Exception('Invalid connection provider');
			}

			$definition = $definitions[$_GET['provider']];

			// Get user data to check if they have the requested link
			$userData = $GLOBALS['db']->fetch('SELECT ' . $definition['selectColumns'] . ' FROM users WHERE id = ? LIMIT 1', [$_GET['id']]);
			if (!$userData) {
				throw new Exception('User not found');
			}

			if (empty($userData[$definition['idColumn']])) {
				throw new Exception('User does not have a ' . $definition['label'] . ' link to reset');
			}

			// Reset the requested connection link
			$GLOBALS['db']->execute($definition['updateSql'], [$_GET['id']]);

			// Rap log
			postWebhookMessage(sprintf("has reset [%s](https://akatsuki.gg/u/%s)'s %s link\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $userData['username'], $_GET['id'], $definition['label'], $_GET['id']));
			rapLog(sprintf("has reset %s's %s link", $userData['username'], $definition['label']));

			// Done, redirect to success page
			redirect('index.php?p=103&id=' . $_GET['id'] . '&s=' . $definition['label'] . ' link reset!');
		} catch (Exception $e) {
			// Redirect to Exception page
			redirect('index.php?p=103&id=' . ($_GET['id'] ?? '') . '&e=' . $e->getMessage());
		}
	}

	/*
	 * Logout
	 * Logout and return to home
	 */
	public static function Logout()
	{
		// Logging out without being logged in doesn't make much sense
		if (checkLoggedIn()) {
			startSessionIfNotStarted();
			if (isset($_COOKIE['sli'])) {
				$rch = new RememberCookieHandler();
				$rch->Destroy();
			}
			$_SESSION = [];
			session_unset();
			session_destroy();
		} else {
			// Uhm, some kind of error/h4xx0r. Let's return to login page just because yes.
			redirect('index.php?p=2');
		}
	}


	/*
	 * WipeAccount
	 * Wipes an account
	 */
	public static function WipeAccount()
	{
		try {
			if (!isset($_POST['id']) || empty($_POST['id'])) {
				throw new Exception('Invalid request');
			}
			$userData = $GLOBALS["db"]->fetch("SELECT username, privileges FROM users WHERE id = ? LIMIT 1", [$_POST["id"]]);
			if (!$userData) {
				throw new Exception("User doesn't exist.");
			}
			$username = $userData["username"];
			// Check if we can wipe this user
			if (($userData["privileges"] & Privileges::AdminManageUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to wipe this account");
			}

			if ($_POST["rx"] == 1) {
				$scores_table = "scores_relax";
			} else if ($_POST["rx"] == 2) {
				$scores_table = "scores_ap";
			} else if ($_POST["rx"] == 0) {
				$scores_table = "scores";
			}

			// Fails before anything is deleted if the repair can't be requested
			redisConnect();

			// Delete scores
			if ($_POST["gm"] == -1) {

				if ($_POST["rx"] != 3) {
					$GLOBALS['db']->execute('DELETE FROM ' . $scores_table . ' WHERE userid = ?', [$_POST['id']]);
				} else {
					$dt = ['scores', 'scores_relax', 'scores_ap'];
					foreach ($dt as $st) {
						$GLOBALS['db']->execute('DELETE FROM ' . $st . ' WHERE userid = ?', [$_POST['id']]);
					}
				}
			} else {
				if ($_POST["rx"] == 3) {
					$dt = ['scores', 'scores_relax', 'scores_ap'];
				} else {
					$dt = [$scores_table];
				}

				foreach ($dt as $st) {
					// TODO: we should not be hard deleting scores, but either marking them as "inactive"
					// or moving them to another table (e.g. insert into select * from ...)
					$GLOBALS['db']->execute('DELETE FROM ' . $st . ' WHERE userid = ? AND play_mode = ?', [$_POST['id'], $_POST["gm"]]);
				}
			}

			// Next, on the new tables
			if ($_POST["gm"] == -1) { // All modes
				if ($_POST["rx"] == 0) {
					$modeInts = [0, 1, 2, 3];
				} else if ($_POST["rx"] == 1) {
					$modeInts = [4, 5, 6];
				} else if ($_POST["rx"] == 2) {
					$modeInts = [8];
				} else if ($_POST["rx"] == 3) {
					$modeInts = [0, 1, 2, 3, 4, 5, 6, 8];
				}
			} else if ((0 <= $_POST["gm"]) && ($_POST["gm"] <= 3)) { // Single mode
				if ($_POST["rx"] == 0) {
					$modeInts = [$_POST["gm"]];
				} else if ($_POST["rx"] == 1) {
					if ($_POST["gm"] == 3) {
						throw new Exception("Relax does not support mania");
					}
					$modeInts = [(int) $_POST["gm"] + 4];
				} else if ($_POST["rx"] == 2) {
					if ($_POST["gm"] != 0) {
						throw new Exception("Autopilot only supports standard");
					}
					$modeInts = [(int) $_POST["gm"] + 8];
				} else if ($_POST["rx"] == 3) {
					// Relax has no mania, and autopilot only has standard
					$modeInts = [[0, 4, 8], [1, 5], [2, 6], [3]][$_POST["gm"]];
				}
			}
			foreach ($modeInts as $modeInt) {
				$GLOBALS['db']->execute(
					'
					UPDATE user_stats
					   SET max_combo = 0,
					       total_score = 0,
					       replays_watched = 0,
					       playcount = 0,
					       total_hits = 0,
						   level = 0
					 WHERE user_id = ?
					   AND mode = ?',
					[$_POST['id'], $modeInt]
				);
			}
			requestPlayerRepair($_POST['id']);

			// RAP log
			postWebhookMessage(sprintf("has wiped [%s](https://akatsuki.gg/u/%s)'s account.", $username, $_POST["id"]));
			rapLog(sprintf("has wiped %s's account", $username));

			// Done
			$wipeText = "Vanilla";

			if ($_POST["rx"] == 3) {
				$wipeText = "Vanilla, Relax and Autopilot";
			} else if ($_POST["rx"] == 2) {
				$wipeText = "Autopilot";
			} else if ($_POST["rx"] == 1) {
				$wipeText = "Relax";
			}

			redirect('index.php?p=102&s=User ' . $wipeText . ' scores and stats have been wiped!');
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}


	/*
	 * ProcessRankRequest
	 * Rank/unrank a beatmap
	 */
	public static function ProcessRankRequest()
	{
		global $INTERNAL_BANCHO_SERVICE_BASE_URL;
		global $ScoresConfig;
		try {
			if (!isset($_GET["id"]) || !isset($_GET["r"]) || empty($_GET["id"]))
				throw new Exception("no");

			// Get beatmapset id
			$requestData = $GLOBALS["db"]->fetch("SELECT * FROM rank_requests WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$requestData)
				throw new Exception("Rank request not found");

			if ($requestData["type"] == "s") {
				// We already have the beatmapset id
				$bsid = $requestData["bid"];
			} else {
				// We have the beatmap but we don't have the beatmap set id.
				$result = $GLOBALS["db"]->fetch("SELECT beatmapset_id FROM beatmaps WHERE beatmap_id = ? LIMIT 1", [$requestData["bid"]]);
				if (!$result)
					throw new Exception("Beatmap set id not found. Load the beatmap ingame and try again.");
				$bsid = current($result);
			}

			// TODO: Save all beatmaps from a set in db with a given beatmap set id

			if ($_GET["r"] == 0) {
				// Unrank the map set and force osu!api update by setting latest update to 01/01/1970 top stampa piede
				$GLOBALS["db"]->execute("UPDATE beatmaps SET ranked = 0, ranked_status_freezed = 0, latest_update = 0 WHERE beatmapset_id = ?", [$bsid]);
			} else {
				// Rank the map set and freeze status rank
				$GLOBALS["db"]->execute("UPDATE beatmaps SET ranked = 2, ranked_status_freezed = 1 WHERE beatmapset_id = ?", [$bsid]);

				// send a message to #announce
				$bm = $GLOBALS["db"]->fetch("SELECT beatmapset_id, song_name FROM beatmaps WHERE beatmapset_id = ? LIMIT 1", [$bsid]);

				$msg = "[https://osu.ppy.sh/s/" . $bsid . " " . $bm["song_name"] . "] is now ranked!";
				$to = "#announce";
				$requestUrl = $INTERNAL_BANCHO_SERVICE_BASE_URL . "/api/v1/fokabotMessage?k=" . urlencode($ScoresConfig["api_key"]) . "&to=" . urlencode($to) . "&msg=" . urlencode($msg);
				$resp = makeJsonWebRequest("GET", $requestUrl);

				if ($resp["message"] != "ok") {
					postWebhookMessage("failed to send FokaBot message :( Error: " . print_r($resp["message"], true));
					rapLog("failed to send FokaBot message :( Error: " . print_r($resp["message"], true));
				}
			}

			// RAP log
			postWebhookMessage(sprintf("has %s beatmap set %s", $_GET["r"] == 0 ? "unranked" : "ranked", $bsid));
			rapLog(sprintf("has %s beatmap set %s", $_GET["r"] == 0 ? "unranked" : "ranked", $bsid), $_SESSION["userid"]);

			// Done
			redirect("index.php?p=117&s=野生のちんちんが現れる");
		} catch (Exception $e) {
			redirect("index.php?p=117&e=" . $e->getMessage());
		}
	}


	public static function savePrivilegeGroup()
	{
		try {
			// Args check
			if (!isset($_POST["id"]) || !isset($_POST["n"]) || !isset($_POST["priv"]) || !isset($_POST["c"]))
				throw new Exception("DON'T YOU TRYYYY!!");
			$privileges = filter_input(INPUT_POST, 'priv', FILTER_VALIDATE_INT, [
				'options' => ['min_range' => 0, 'max_range' => 2147483647],
			]);
			if ($privileges === false) {
				throw new Exception('Invalid privilege value');
			}

			if ($_POST["id"] == 0) {
				// New group
				if (!currentUserCanGrantPrivileges($privileges)) {
					throw new Exception("You can't give privileges that you don't have yourself");
				}
				// Make sure name is unique
				$other = $GLOBALS["db"]->fetch("SELECT id FROM privileges_groups WHERE name = ?", [$_POST["n"]]);
				if ($other) {
					throw new Exception("There's another group with the same name");
				}

				// Insert new group
				$GLOBALS["db"]->execute("INSERT INTO privileges_groups (id, name, privileges, color) VALUES (NULL, ?, ?, ?)", [$_POST["n"], $privileges, $_POST["c"]]);
			} else {
				// Get old privileges and make sure group exists
				$oldPriv = $GLOBALS["db"]->fetch("SELECT privileges FROM privileges_groups WHERE id = ? LIMIT 1", [$_POST["id"]]);
				if (!$oldPriv) {
					throw new Exception("That privilege group doesn't exist");
				}
				$oldPriv = current($oldPriv);
				// Only someone with all of the group's privileges, before and after, may change it
				if (!currentUserCanGrantPrivileges((int)$oldPriv | $privileges)) {
					throw new Exception("You can only change a group if you have all of its privileges yourself");
				}
				// Update existing group
				$GLOBALS["db"]->execute("UPDATE privileges_groups SET name = ?, privileges = ?, color = ? WHERE id = ? LIMIT 1", [$_POST["n"], $privileges, $_POST["c"], $_POST["id"]]);
				// Keep subscription benefits when changing the underlying role.
				$rolePrivileges = $oldPriv & ~Privileges::UserSubscription;
				$users = $GLOBALS["db"]->fetchAll("SELECT id FROM users WHERE privileges = ? OR privileges = ? OR (privileges = ? AND ? > 3)", [$oldPriv, $oldPriv | Privileges::UserSubscription, $rolePrivileges, $rolePrivileges]);
				foreach ($users as $user) {
					$GLOBALS["db"]->execute("UPDATE users SET privileges = (privileges & ~?) | ? WHERE id = ? LIMIT 1", [$rolePrivileges, $privileges, $user["id"]]);
				}
			}

			rapLog(sprintf("has saved privilege group %s (%d)", $_POST["n"], $privileges));
			// Fin.
			redirect("index.php?p=118&s=Saved!");
		} catch (Exception $e) {
			// There's a memino divertentino
			redirect("index.php?p=118&e=" . $e->getMessage());
		}
	}


	/*
	 * RestrictUnrestrictUserReason
     * (Un)restrict a user with a reason (ADMIN CP)
	 */
	public static function RestrictUnrestrictUserReason()
	{
		try {
			// Check if everything is set
			if (empty($_POST['id']) || empty($_POST['reason'])) {
				throw new Exception('Nice troll.');
			}
			// Get user's username
			$userData = $GLOBALS['db']->fetch('SELECT username, privileges FROM users WHERE id = ? LIMIT 1', $_POST['id']);
			if (!$userData) {
				throw new Exception("User doesn't exist");
			}
			// Check if we can ban this user
			if (($userData["privileges"] & Privileges::AdminManageUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to ban this user");
			}

			// Toggle restriction status depending on it's current value
			if (!isRestricted($_POST["id"])) {
				// Restrict, set UserNormal and reset UserPublic
				$newPrivileges = ($userData["privileges"] | Privileges::UserNormal) & ~(Privileges::UserPublic | Privileges::UserPendingVerification);
				$banDateTime = time();

				$GLOBALS['db']->execute('UPDATE users SET privileges = ?, ban_datetime = ? WHERE id = ? LIMIT 1', [$newPrivileges, $banDateTime, $_POST['id']]);

				updateBanBancho($_POST["id"], true);

				appendNotes($_POST['id'], $_SESSION["username"] . ' (' . $_SESSION["userid"] . ') restricted for: ' . $_POST['reason']);

				postWebhookMessage(sprintf("has restricted [%s](https://akatsuki.gg/u/%s)\n**Reason**: %s\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $userData["username"], $_POST['id'], $_POST["reason"], $_POST['id']));
				rapLog(sprintf("restricted %s for '%s'.", $userData["username"], $_POST["reason"]));
			} else {
				// Remove restrictions, set both UserPublic and UserNormal
				$newPrivileges = $userData["privileges"] | Privileges::UserNormal | Privileges::UserPublic;
				$banDateTime = 0;

				$GLOBALS['db']->execute('UPDATE users SET privileges = ?, ban_datetime = ? WHERE id = ? LIMIT 1', [$newPrivileges, $banDateTime, $_POST['id']]);

				updateBanBancho($_POST["id"], false);

				appendNotes($_POST['id'], $_SESSION["username"] . ' (' . $_SESSION["userid"] . ') unrestricted for: ' . $_POST['reason']);

				postWebhookMessage(sprintf("has unrestricted [%s](https://akatsuki.gg/u/%s)\n**Reason**: %s\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $userData["username"], $_POST['id'], $_POST["reason"], $_POST['id']));
				rapLog(sprintf("unrestricted %s for '%s'.", $userData["username"], $_POST["reason"]));
			}

			// Done, redirect to success page
			if (isset($_POST["resend"])) {
				redirect(stripSuccessError($_SERVER["HTTP_REFERER"]) . '&s=User restricted/unrestricted!');
			} else {
				redirect('index.php?p=102&s=User restricted/unrestricted!');
			}
		} catch (Exception $e) {
			// Redirect to Exception page
			if (isset($_POST["resend"])) {
				redirect(stripSuccessError($_SERVER["HTTP_REFERER"]) . '&e=' . $e->getMessage());
			} else {
				redirect('index.php?p=102&e=' . $e->getMessage());
			}
		}
	}

	/*
	 * RestrictUnrestrictUser
	 * (Un)restrict user function (ADMIN CP)
	 */
	public static function RestrictUnrestrictUser()
	{
		try {
			// Check if everything is set
			if (empty($_GET['id'])) {
				throw new Exception('Nice troll.');
			}
			// Get user's username
			$userData = $GLOBALS['db']->fetch('SELECT username, privileges FROM users WHERE id = ? LIMIT 1', $_GET['id']);
			if (!$userData) {
				throw new Exception("User doesn't exist");
			}
			// Check if we can ban this user
			if (($userData["privileges"] & Privileges::AdminManageUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to ban this user");
			}
			// Get new allowed value
			if (!isRestricted($_GET["id"])) {
				// Restrict, set UserNormal and reset UserPublic
				$banDateTime = time();
				$newPrivileges = $userData["privileges"] | Privileges::UserNormal;
				$newPrivileges &= ~(Privileges::UserPublic | Privileges::UserPendingVerification);
			} else {
				// Remove restrictions, set both UserPublic and UserNormal
				$banDateTime = 0;
				$newPrivileges = $userData["privileges"] | Privileges::UserNormal;
				$newPrivileges |= Privileges::UserPublic;
			}
			// Change privileges
			$GLOBALS['db']->execute('UPDATE users SET privileges = ?, ban_datetime = ? WHERE id = ? LIMIT 1', [$newPrivileges, $banDateTime, $_GET['id']]);
			updateBanBancho($_GET["id"], ($newPrivileges & Privileges::UserPublic) === 0);

			$msg = ($newPrivileges & Privileges::UserPublic) > 0 ? "unrestricted" : "restricted";

			// Rap log
			postWebhookMessage(sprintf("has %s user [%s](https://akatsuki.gg/u/%s).\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $msg, $userData["username"], $_GET['id'], $_GET['id']));
			rapLog(sprintf("has %s user %s", $msg, $userData["username"]));
			// Done, redirect to success page
			if (isset($_GET["resend"])) {
				redirect(stripSuccessError($_SERVER["HTTP_REFERER"]) . '&s=User ' . $msg . '!');
			} else {
				redirect('index.php?p=102&s=User ' . $msg . '!');
			}
		} catch (Exception $e) {
			// Redirect to Exception page
			if (isset($_GET["resend"])) {
				redirect(stripSuccessError($_SERVER["HTTP_REFERER"]) . '&e=' . $e->getMessage());
			} else {
				redirect('index.php?p=102&e=' . $e->getMessage());
			}
		}
	}

	/*
	 * BanUnbanUserReason
     * (Un)ban a user with a reason (ADMIN CP)
	 */
	public static function BanUnbanUserReason()
	{
		try {
			// Check if everything is set
			if (empty($_POST['id']) || empty($_POST['reason'])) {
				throw new Exception('Nice troll.');
			}
			// Get user's username
			$userData = $GLOBALS['db']->fetch('SELECT username, privileges, ban_datetime FROM users WHERE id = ? LIMIT 1', $_POST['id']);
			if (!$userData) {
				throw new Exception("User doesn't exist");
			}
			// Check if we can ban this user
			if (($userData["privileges"] & Privileges::AdminManageUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to ban this user");
			}

			// Toggle ban status depending on it's current value
			if (!isBanned($_POST["id"])) {
				// Remove normal & public privileges
				$newPrivileges = ($userData["privileges"] & ~Privileges::UserNormal) & ~(Privileges::UserPublic | Privileges::UserPendingVerification);
				$banDateTime = time();

				$GLOBALS['db']->execute('UPDATE users SET privileges = ?, ban_datetime = ? WHERE id = ?', [$newPrivileges, $banDateTime, $_POST['id']]);

				updateBanBancho($_POST["id"], true);

				appendNotes($_POST['id'], $_SESSION["username"] . ' (' . $_SESSION["userid"] . ') banned for: ' . $_POST['reason']);

				postWebhookMessage(sprintf("has banned user [%s](https://akatsuki.gg/u/%s).\n**Reason**: %s\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $userData["username"], $_POST['id'], $_POST['reason'], $_POST['id'], $_POST['id']));
				rapLog(sprintf("banned %s for '%s'.", $userData["username"], $_POST["reason"]));
			} else {
				// Remove ban, set UserNormal
				$newPrivileges = ($userData["privileges"] | Privileges::UserNormal);
				$banDateTime = $userData["ban_datetime"];

				$GLOBALS['db']->execute('UPDATE users SET privileges = ?, ban_datetime = ? WHERE id = ?', [$newPrivileges, $banDateTime, $_POST['id']]);

				updateBanBancho($_POST["id"], false);

				appendNotes($_POST['id'], $_SESSION["username"] . ' (' . $_SESSION["userid"] . ') unbanned (set to restricted) for: ' . $_POST['reason']);

				postWebhookMessage(sprintf("has unbanned (set to restricted) user [%s](https://akatsuki.gg/u/%s).\n**Reason**: %s\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $userData["username"], $_POST['id'], $_POST['reason'], $_POST['id'], $_POST['id']));
				rapLog(sprintf("unbanned (set to restricted) %s for '%s'.", $userData["username"], $_POST["reason"]));
			}

			// Done, redirect to success page
			if (isset($_POST["resend"])) {
				redirect(stripSuccessError($_SERVER["HTTP_REFERER"]) . '&s=User banned/unbanned!');
			} else {
				redirect('index.php?p=102&s=User banned/unbanned!');
			}
		} catch (Exception $e) {
			// Redirect to Exception page
			if (isset($_POST["resend"])) {
				redirect(stripSuccessError($_SERVER["HTTP_REFERER"]) . '&e=' . $e->getMessage());
			} else {
				redirect('index.php?p=102&e=' . $e->getMessage());
			}
		}
	}

	public static function GiveDonor()
	{
		try {
			if (!isset($_POST["id"]) || empty($_POST["id"]) || !isset($_POST["m"]) || empty($_POST["m"]))
				throw new Exception("Invalid user");

			$username = $GLOBALS["db"]->fetch("SELECT username FROM users WHERE id = ?", [$_POST["id"]]);
			if (!$username) {
				throw new Exception("That user doesn't exist");
			}
			$username = current($username);

			$months = giveDonor($_POST["id"], $_POST["m"], $_POST["type"] == 0);

			postWebhookMessage(sprintf("has given [%s](https://akatsuki.gg/u/%s) %s month(s) of [**AKATSUKI+**](https://akatsuki.gg/premium) :credit_card:", $username, $_POST["id"], $_POST["m"]));
			rapLog(sprintf("has given %s (%s) %s month(s) of premium", $username, $_POST["id"], $_POST["m"]), $_SESSION["userid"]);
			redirect("index.php?p=102&s=AKATSUKI+ status changed. AKATSUKI+ for that user now expires in " . $months . " months!");
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	public static function RemoveDonor()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"]))
				throw new Exception("Invalid user");

			$username = $GLOBALS["db"]->fetch("SELECT username FROM users WHERE id = ?", [$_GET["id"]]);
			if (!$username) {
				throw new Exception("That user doesn't exist");
			}
			$username = current($username);
			$GLOBALS["db"]->execute("UPDATE users SET privileges = privileges & ~8388612, donor_expire = 0, can_custom_badge = 0 WHERE id = ? LIMIT 1", [$_GET["id"]]);

			// Remove supporter badge
			// 36 = supporter badge id
			// 59 = premium badge id
			$GLOBALS["db"]->execute("DELETE FROM user_badges WHERE user = ? AND (badge = ? OR badge = ?)", [$_GET["id"], 36, 59]);

			postWebhookMessage(sprintf("has removed [%s](https://akatsuki.gg/u/%s)'s AKATSUKI+", $username, $_GET["id"]));
			rapLog(sprintf("has removed %s's donation status", $username), $_SESSION["userid"]);
			redirect("index.php?p=102&s=AKATSUKI+ status changed!");
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	public static function Rollback()
	{
		try {
			if (!isset($_POST["id"]) || empty($_POST["id"]))
				throw new Exception("Invalid user");
			$userData = $GLOBALS["db"]->fetch("SELECT username, privileges FROM users WHERE id = ? LIMIT 1", [$_POST["id"]]);
			if (!$userData) {
				throw new Exception("That user doesn't exist");
			}
			$username = $userData["username"];
			// Check if we can rollback this user
			if (($userData["privileges"] & Privileges::AdminManageUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to rollback this account");
			}
			switch ($_POST["period"]) {
				case "d":
					$periodSeconds = 86400;
					$periodName = "Day";
					break;
				case "w":
					$periodSeconds = 86400 * 7;
					$periodName = "Week";
					break;
				case "m":
					$periodSeconds = 86400 * 30;
					$periodName = "Month";
					break;
				case "y":
					$periodSeconds = 86400 * 365;
					$periodName = "Year";
					break;
			}

			//$removeAfterOsuTime = UNIXTimestampToOsuDate(time()-($_POST["length"]*$periodSeconds));
			$removeAfter = time() - ((int) $_POST["length"] * $periodSeconds);
			$rollbackString = $_POST["length"] . " " . $periodName;
			if ($_POST["length"] > 1) {
				$rollbackString .= "s";
			}

			$GLOBALS["db"]->execute("DELETE FROM scores_relax WHERE userid = ? AND time >= ?", [$_POST["id"], $removeAfter]);
			$GLOBALS["db"]->execute("DELETE FROM scores_ap WHERE userid = ? AND time >= ?", [$_POST["id"], $removeAfter]);
			$GLOBALS["db"]->execute("DELETE FROM scores WHERE userid = ? AND time >= ?", [$_POST["id"], $removeAfter]);
			requestPlayerRepair($_POST["id"]);

			postWebhookMessage(sprintf("has rolled back %s [%s](https://akatsuki.gg/u/%s)'s account.\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $rollbackString, $username, $_POST["id"], $_POST['id']));
			rapLog(sprintf("has rolled back %s %s's account", $rollbackString, $username), $_SESSION["userid"]);
			redirect("index.php?p=102&s=User account has been rolled back!");
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	public static function ToggleCustomBadge()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"]))
				throw new Exception("Invalid user");
			$userData = $GLOBALS["db"]->fetch("SELECT username, privileges FROM users WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$userData) {
				throw new Exception("That user doesn't exist");
			}
			$username = $userData["username"];
			// Check if we can edit this user
			if (($userData["privileges"] & Privileges::AdminManageUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to grant/revoke custom badge privilege on this account");
			}

			// Grant/revoke custom badge privilege
			$can = current($GLOBALS["db"]->fetch("SELECT can_custom_badge FROM users WHERE id = ?", [$_GET["id"]]));
			$grantRevoke = ($can == 0) ? "granted" : "revoked";
			$can = !$can;
			$GLOBALS["db"]->execute("UPDATE users SET can_custom_badge = ? WHERE id = ?", [$can, $_GET["id"]]);

			postWebhookMessage(sprintf("has %s custom badge privilege on [%s](https://akatsuki.gg/u/%s)'s account.\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $grantRevoke, $username, $_GET["id"], $_POST['id']));
			rapLog(sprintf("has %s custom badge privilege on %s's account", $grantRevoke, $username), $_SESSION["userid"]);
			redirect("index.php?p=102&s=Custom badge privilege " . $grantRevoke . "!");
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	public static function DeleteUserAccount()
	{
		global $INTERNAL_USERS_SERVICE_BASE_URL;
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"]))
				throw new Exception("Invalid user");
			$userId = (int)$_GET["id"];
			if ($userId === 999 || $userId === (int)$_SESSION["userid"]) {
				throw new Exception("This account can't be deleted from here");
			}
			requireMayActOn($userId);
			$userData = $GLOBALS["db"]->fetch("SELECT username, privileges, userpage_allowed FROM users WHERE id = ? LIMIT 1", [$userId]);
			if (!$userData) {
				throw new Exception("That user doesn't exist");
			}
			$requestUrl = $INTERNAL_USERS_SERVICE_BASE_URL . "/api/v1/users/" . $userId;
			// Deletion runs several steps in one transaction (including an assets service call),
			// and the users service cancels it if we disconnect, so don't use the 1s default
			$resp = makeWebRequest("DELETE", $requestUrl, 30, ["X-Api-Key: " . ($_ENV["USERS_SERVICE_API_KEY"] ?? "")]);
			if ($resp["status"] < 200 || $resp["status"] >= 300) {
				postWebhookMessage("Failed to process a GDPR/CCPA user deletion request for user: " . $userId);
				rapLog("Failed to process a GDPR/CCPA user deletion request for user: " . $userId);
				throw new Exception("Failed to delete user account (users service returned HTTP " . $resp["status"] . ")");
			}
			postWebhookMessage("Successfully processed a GDPR/CCPA user deletion request for user: " . $userId);
			rapLog("Successfully processed a GDPR/CCPA user deletion request for user: " . $userId);
			redirect("index.php?p=102&s=User account has been deleted");
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	public static function ToggleUserpage()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"]))
				throw new Exception("Invalid user");
			$userData = $GLOBALS["db"]->fetch("SELECT username, privileges, userpage_allowed FROM users WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$userData) {
				throw new Exception("That user doesn't exist");
			}
			$username = $userData["username"];
			// Check if we can edit this user
			if (($userData["privileges"] & Privileges::AdminSilenceUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to grant/revoke userpages on this account");
			}

			// Grant/revoke userpage privilege
			$can = $userData["userpage_allowed"];
			$grantRevoke = ($can == 0) ? "enabled" : "disabled";
			$can = ($can == 1) ? 0 : 1;
			$GLOBALS["db"]->execute("UPDATE users SET userpage_allowed = ? WHERE id = ? LIMIT 1", [$can, $_GET["id"]]);

			rapLog(sprintf("has %s userpage on %s's account", $grantRevoke, $username), $_SESSION["userid"]);
			redirect("index.php?p=102&s=Userpage revoked/granted!");
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}


	public static function lockUnlockUser()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"]))
				throw new Exception("Invalid user");
			$userData = $GLOBALS["db"]->fetch("SELECT id, privileges, username FROM users WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$userData) {
				throw new Exception("That user doesn't exist");
			}
			// Check if we can edit this user
			if (($userData["privileges"] & Privileges::AdminManageUsers) > 0 && !hasPrivilege(Privileges::AdminCaker)) {
				throw new Exception("You don't have enough permissions to lock this account");
			}
			// Make sure the user is not banned/restricted
			if (!hasPrivilege(Privileges::UserPublic, $_GET["id"])) {
				throw new Exception("The user is banned or restricted. You can't lock an account if it's banned or restricted. Only normal accounts can be locked.");
			}

			// Grant/revoke custom badge privilege
			$lockUnlock = (hasPrivilege(Privileges::UserNormal, $_GET["id"])) ? "locked" : "unlocked";
			$GLOBALS["db"]->execute("UPDATE users SET privileges = privileges ^ 2 WHERE id = ? LIMIT 1", [$_GET["id"]]);

			postWebhookMessage(sprintf("has %s [%s](https://akatsuki.gg/u/%s)'s account.\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", $lockUnlock, $userData["username"], $_GET["id"], $_POST['id']));
			rapLog(sprintf("has %s %s's account", $lockUnlock, $userData["username"]), $_SESSION["userid"]);
			redirect("index.php?p=102&s=User " . $lockUnlock . "!");
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	public static function RankBeatmapNew()
	{
		global $INTERNAL_BANCHO_SERVICE_BASE_URL;
		global $ScoresConfig;
		try {
			if (!isset($_POST["beatmaps"])) {
				throw new Exception("Invalid form data");
			}

			$bsid = -1;
			$result = "";
			$updateCache = false;
			// Song names of the difficulties this submission makes ranked, by beatmap id
			$newlyRanked = [];

			// Do stuff for each beatmap
			foreach ($_POST["beatmaps"] as $beatmapID => $status) {
				$logToRap = true;

				// Get beatmap set id if not set yet
				if ($bsid == -1) {
					$bsid = $GLOBALS["db"]->fetch("SELECT beatmapset_id FROM beatmaps WHERE beatmap_id = ? LIMIT 1", [$beatmapID]);
					if (!$bsid) {
						throw new Exception("Beatmap set not found! Please load one diff from this set ingame and try again.");
					}
					$bsid = current($bsid);
				}

				// Change beatmap status
				switch ($status) {
						// Rank beatmap
					case "rank":
						// Approved (3) already counts as ranked, so only other statuses newly become ranked
						$before = $GLOBALS["db"]->fetch("SELECT ranked, song_name FROM beatmaps WHERE beatmap_id = ? LIMIT 1", [$beatmapID]);
						if ($before && !in_array((int) $before["ranked"], [2, 3], true)) {
							$newlyRanked[$beatmapID] = $before["song_name"];
						}
						$GLOBALS["db"]->execute("UPDATE beatmaps SET ranked = 2, ranked_status_freezed = 1 WHERE beatmap_id = ? LIMIT 1", [$beatmapID]);
						$result .= "$beatmapID has been ranked. | ";
						break;

						// Force osu!api update (unfreeze)
					case "update":
						$updateCache = true;
						$GLOBALS["db"]->execute("UPDATE beatmaps SET ranked = 0, ranked_status_freezed = 0 WHERE beatmap_id = ? LIMIT 1", [$beatmapID]);
						$result .= "$beatmapID's ranked status is the same from official osu!. | ";
						break;

						// No changes
					case "no":
						$logToRap = false;
						$result .= "$beatmapID's ranked status has not been edited!. | ";
						break;

						// EH! VOLEVI!
					default:
						throw new Exception("Unknown ranked status value.");
						break;
				}

				// RAP Log
				if ($logToRap) {
					postWebhookMessage(sprintf("has %s beatmap set %s", $status == "rank" ? "ranked" : "unranked", $bsid));
					rapLog(sprintf("has %s beatmap set %s", $status == "rank" ? "ranked" : "unranked", $bsid), $_SESSION["userid"]);
				}
			}

			$setUrl = "https://osu.ppy.sh/s/" . $bsid;

			// One news item for the difficulties this made ranked. The statuses are already saved,
			// so a failure here is reported but doesn't stop the rest
			if ($newlyRanked) {
				try {
					$title = reset($newlyRanked);
					$body = null;
					$newsBeatmapID = key($newlyRanked);
					if (count($newlyRanked) > 1) {
						// "Artist - Title [Version]" -> "Artist - Title"
						$versionStart = strrpos($title, " [");
						if ($versionStart !== false && str_ends_with($title, "]")) {
							$title = substr($title, 0, $versionStart);
						}
						$body = count($newlyRanked) . " difficulties";
						$newsBeatmapID = null;
					}
					$stmt = $GLOBALS["db"]->execute("INSERT INTO news (kind, title, body, url, author_id, beatmapset_id, beatmap_id) VALUES ('ranked', ?, ?, ?, ?, ?, ?)", [mb_substr($title, 0, 255), $body, $setUrl, $_SESSION["userid"], $bsid, $newsBeatmapID]);
					if ($stmt->rowCount() !== 1) {
						throw new Exception($stmt->errorInfo()[2] ?? "nothing was inserted");
					}
				} catch (Throwable $e) {
					error_log("Couldn't write the ranked news item for beatmap set " . $bsid . ": " . $e->getMessage());
					$result .= "Couldn't write the news item for this set. | ";
				}
			}

			// Send a message to #announce
			$bm = $GLOBALS["db"]->fetch("SELECT beatmapset_id, song_name FROM beatmaps WHERE beatmapset_id = ? LIMIT 1", [$bsid]);
			$msg = "[" . $setUrl . " " . $bm["song_name"] . "] is now ranked!";
			$to = "#announce";
			$requestUrl = $INTERNAL_BANCHO_SERVICE_BASE_URL . "/api/v1/fokabotMessage?k=" . urlencode($ScoresConfig["api_key"]) . "&to=" . urlencode($to) . "&msg=" . urlencode($msg);
			$resp = makeJsonWebRequest("GET", $requestUrl);
			if ($resp["message"] != "ok") {
				postWebhookMessage(sprintf("failed to send FokaBot message :( Error: %s", print_r($resp["message"], true)));
				rapLog("failed to send FokaBot message :( Error: " . print_r($resp["message"], true));
			}

			// Done
			redirect("index.php?p=117&s=" . $result);
		} catch (Exception $e) {
			redirect('index.php?p=117&e=' . $e->getMessage());
		}
	}

	public static function RedirectRankBeatmap()
	{
		try {
			if (!isset($_POST["id"]) || empty($_POST["id"]) || !isset($_POST["type"]) || empty($_POST["type"])) {
				throw new Exception("Invalid beatmap id or type");
			}
			if ($_POST["type"] == "bsid") {
				$bsid = htmlspecialchars($_POST["id"]);
			} else {
				$bsid = $GLOBALS["db"]->fetch("SELECT beatmapset_id FROM beatmaps WHERE beatmap_id = ? LIMIT 1", [$_POST["id"]]);
				if (!$bsid) {
					throw new Exception("Beatmap set not found in Akatsuki's database. Please use beatmap set id or load at least one difficulty in game before trying to rank a beatmap by its id.");
				}
				$bsid = current($bsid);
			}
			redirect("index.php?p=124&bsid=" . $bsid);
		} catch (Exception $e) {
			redirect('index.php?p=125&e=' . $e->getMessage());
		}
	}

	public static function ClearHWIDMatches()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"])) {
				throw new Exception("Invalid user ID");
			}
			requireMayActOn((int)$_GET["id"]);
			$GLOBALS["db"]->execute("DELETE FROM hw_user WHERE userid = ?", [(int)$_GET["id"]]);
			postWebhookMessage(sprintf("has cleared [%s](https://akatsuki.gg/u/%s)'s **HWID matches**.\n\n> :bust_in_silhouette: [View this user](https://old.akatsuki.gg/index.php?p=103&id=%s) on **Admin Panel**", getUserUsername($_GET["id"]), $_GET["id"], $_GET["id"]));
			rapLog(sprintf("has cleared %s's HWID matches.", getUserUsername($_GET["id"])));
			redirect('index.php?p=102&s=HWID matches cleared! Make sure to clear HWID of ONLY the multi-accounts (NOT THE MAIN ACCOUNT), as we don\'t want to lose that data!!');
		} catch (Exception $e) {
			redirect('index.php?p=102&e=' . $e->getMessage());
		}
	}

	public static function TakeReport()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"])) {
				throw new Exception("Missing report id");
			}
			$status = $GLOBALS["db"]->fetch("SELECT assigned FROM reports WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$status) {
				throw new Exception("Invalid report id");
			}
			if ($status["assigned"] < 0) {
				throw new Exception("This report is closed");
			} else if ($status["assigned"] == $_SESSION["userid"]) {
				// Unassign
				$GLOBALS["db"]->execute("UPDATE reports SET assigned = 0 WHERE id = ? LIMIT 1", [$_GET["id"]]);
			} else {
				// Assign to current user
				$GLOBALS["db"]->execute("UPDATE reports SET assigned = ? WHERE id = ? LIMIT 1", [$_SESSION["userid"], $_GET["id"]]);
			}

			redirect("index.php?p=127&id=" . $_GET["id"] . "&s=Assignee changed!");
		} catch (Exception $e) {
			redirect("index.php?p=127&id=" . $_GET["id"] . "&e=" . $e->getMessage());
		}
	}

	public static function SolveUnsolveReport()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"])) {
				throw new Exception("Missing report id");
			}
			$status = $GLOBALS["db"]->fetch("SELECT assigned FROM reports WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$status) {
				throw new Exception("Invalid report id");
			}
			if ($status["assigned"] < 0 && $status["assigned"] != -1) {
				throw new Exception("This report is closed or it's marked as useless");
			}
			if ($status["assigned"] == -1) {
				// Unsolve
				$GLOBALS["db"]->execute("UPDATE reports SET assigned = 0 WHERE id = ? LIMIT 1", [$_GET["id"]]);
			} else {
				// Solve
				$GLOBALS["db"]->execute("UPDATE reports SET assigned = -1 WHERE id = ? LIMIT 1", [$_GET["id"]]);
			}
			redirect("index.php?p=127&id=" . $_GET["id"] . "&s=Solved status changed!");
		} catch (Exception $e) {
			redirect("index.php?p=127&id=" . $_GET["id"] . "&e=" . $e->getMessage());
		}
	}

	public static function UselessUsefulReport()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"])) {
				throw new Exception("Missing report id");
			}
			$status = $GLOBALS["db"]->fetch("SELECT assigned FROM reports WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$status) {
				throw new Exception("Invalid report id");
			}
			if ($status["assigned"] < 0 && $status["assigned"] != -2) {
				throw new Exception("This report is closed");
			}
			if ($status["assigned"] == -2) {
				// Useful (open)
				$GLOBALS["db"]->execute("UPDATE reports SET assigned = 0 WHERE id = ? LIMIT 1", [$_GET["id"]]);
			} else {
				// Useless
				$GLOBALS["db"]->execute("UPDATE reports SET assigned = -2 WHERE id = ? LIMIT 1", [$_GET["id"]]);
			}
			redirect("index.php?p=127&id=" . $_GET["id"] . "&s=Useful status changed!");
		} catch (Exception $e) {
			redirect("index.php?p=127&id=" . $_GET["id"] . "&e=" . $e->getMessage());
		}
	}

	public static function UploadMainMenuIcon()
	{
		try {
			if (!isset($_POST["name"]) || empty($_POST["name"]) || !isset($_POST["url"]) || empty($_POST["url"])) {
				throw new Exception("Missing required parameter(s).");
			}
			if (!isset($_FILES["file"]) || empty($_FILES["file"]) || $_FILES["file"]["error"] != 0) {
				throw new Exception("Nothing uploaded");
			}
			$path = "main_menu_icons";
			$verifyImg = getimagesize($_FILES["file"]["tmp_name"]);
			if ($verifyImg["mime"] !== "image/png") {
				throw new Exception("Only png images are allowed");
			}
			$fileName = randomFileName($path, ".png");
			$finalFilePath = $path . "/" . $fileName . ".png";
			if (!move_uploaded_file($_FILES["file"]["tmp_name"], $finalFilePath)) {
				throw new Exception("File upload failed. Check server's permissions.");
			}
			$defaultCount = current($GLOBALS["db"]->fetch("SELECT COUNT(*) FROM main_menu_icons WHERE is_default = 1"));
			$GLOBALS["db"]->execute("INSERT INTO main_menu_icons (name, file_id, url, is_default) VALUES (?, ?, ?, ?)", [$_POST["name"], $fileName, $_POST["url"], (int)($defaultCount == 0)]);
			$msg = "Main menu icon uploaded successfully";
			$msg .= $defaultCount == 0 ? " and set as default image." : "!";
			redirect("index.php?p=111&s=" . $msg);
		} catch (Exception $e) {
			redirect("index.php?p=111&e=" . $e->getMessage());
		}
	}

	public static function DeleteMainMenuIcon()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"])) {
				throw new Exception("Missing required parameter");
			}
			$icon = $GLOBALS["db"]->fetch("SELECT file_id FROM main_menu_icons WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$icon) {
				throw new Exception("The icon doesn't exist.");
			}
			unlink("main_menu_icons/" . $icon["file_id"] . ".png");
			$GLOBALS["db"]->execute("DELETE FROM main_menu_icons WHERE id = ? LIMIT 1", [$_GET["id"]]);
			updateMainMenuIconBancho();
			redirect("index.php?p=111&s=Main menu icon deleted successfully!");
		} catch (Exception $e) {
			redirect("index.php?p=111&e=" . $e->getMessage());
		}
	}

	public static function SetDefaultMainMenuIcon()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"])) {
				throw new Exception("Missing required parameter");
			}
			$GLOBALS["db"]->execute("UPDATE main_menu_icons SET is_default = IF(id = ?, 1, 0)", [$_GET["id"]]);
			redirect("index.php?p=111&s=Default main menu icon set successfully!");
		} catch (Exception $e) {
			redirect("index.php?p=111&e=" . $e->getMessage());
		}
	}

	public static function SetMainMenuIcon()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"])) {
				throw new Exception("Missing required parameter");
			}
			$GLOBALS["db"]->execute("UPDATE main_menu_icons SET is_current = IF(id = ?, 1, 0)", [$_GET["id"]]);
			updateMainMenuIconBancho();
			redirect("index.php?p=111&s=Main menu icon set successfully!");
		} catch (Exception $e) {
			redirect("index.php?p=111&e=" . $e->getMessage());
		}
	}

	public static function RestoreMainMenuIcon()
	{
		try {
			$GLOBALS["db"]->execute("UPDATE main_menu_icons SET is_current = IF((SELECT id FROM (SELECT * FROM main_menu_icons) AS x WHERE x.is_default = 1 AND x.id = main_menu_icons.id LIMIT 1), 1, 0)", [$_GET["id"]]);
			updateMainMenuIconBancho();
			redirect("index.php?p=111&s=Main menu icon restored successfully!");
		} catch (Exception $e) {
			redirect("index.php?p=111&e=" . $e->getMessage());
		}
	}

	public static function RemoveMainMenuIcon()
	{
		try {
			$GLOBALS["db"]->execute("UPDATE main_menu_icons SET is_current = 0", [$_GET["id"]]);
			updateMainMenuIconBancho();
			redirect("index.php?p=111&s=Main menu icon removed successfully!");
		} catch (Exception $e) {
			redirect("index.php?p=111&e=" . $e->getMessage());
		}
	}

	/*
	 * AddNews
	 * Add a news announcement (ADMIN CP)
	 */
	public static function AddNews()
	{
		try {
			$title = trim($_POST["title"] ?? "");
			$body = trim($_POST["body"] ?? "");
			$url = trim($_POST["url"] ?? "");
			if ($title === "") {
				throw new Exception("Missing title");
			}
			if (mb_strlen($title) > 255) {
				throw new Exception("The title can't be longer than 255 characters");
			}
			if ($url !== "" && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($url, PHP_URL_SCHEME)), ["http", "https"], true) || strlen($url) > 512)) {
				throw new Exception("The URL must be an http or https URL of at most 512 characters");
			}
			$stmt = $GLOBALS["db"]->execute("INSERT INTO news (kind, title, body, url, author_id) VALUES ('announcement', ?, ?, ?, ?)", [$title, $body === "" ? null : $body, $url === "" ? null : $url, $_SESSION["userid"]]);
			if ($stmt->rowCount() !== 1) {
				throw new Exception("Couldn't add the news item");
			}
			// RAP log
			postWebhookMessage(sprintf("has added news item \"%s\".\n\n> :gear: [View all news](https://old.akatsuki.gg/index.php?p=144) on **Admin Panel**", $title));
			rapLog(sprintf("has added news item \"%s\"", $title));
			redirect("index.php?p=144&s=News item added!");
		} catch (Exception $e) {
			redirect("index.php?p=144&e=" . $e->getMessage());
		}
	}

	/*
	 * DeleteNews
	 * Delete a news item (ADMIN CP)
	 */
	public static function DeleteNews()
	{
		try {
			if (!isset($_GET["id"]) || empty($_GET["id"])) {
				throw new Exception("Missing required parameter");
			}
			$item = $GLOBALS["db"]->fetch("SELECT title FROM news WHERE id = ? LIMIT 1", [$_GET["id"]]);
			if (!$item) {
				throw new Exception("The news item doesn't exist");
			}
			$GLOBALS["db"]->execute("DELETE FROM news WHERE id = ? LIMIT 1", [$_GET["id"]]);
			// RAP log
			postWebhookMessage(sprintf("has deleted news item \"%s\".\n\n> :gear: [View all news](https://old.akatsuki.gg/index.php?p=144) on **Admin Panel**", $item["title"]));
			rapLog(sprintf("has deleted news item \"%s\"", $item["title"]));
			redirect("index.php?p=144&s=News item deleted!");
		} catch (Exception $e) {
			redirect("index.php?p=144&e=" . $e->getMessage());
		}
	}

	public static function BulkBan()
	{
		try {
			if (!isset($_POST["uid"]) || empty($_POST["uid"])) {
				throw new Exception("No user ids provided.");
			}
			$result = "";
			$errors = "";
			foreach ($_POST["uid"] as $uid) {
				$uid = (int)$uid;
				$user = $GLOBALS["db"]->fetch("SELECT privileges, username FROM users WHERE id = ? LIMIT 1", [$uid]);
				if (!$user) {
					$errors .= "$uid doesn't exist | ";
					continue;
				}
				if (($user["privileges"] & Privileges::AdminManageUsers) > 0) {
					$errors .= "No privileges to ban $uid. | ";
					continue;
				}
				$GLOBALS["db"]->execute("UPDATE users SET privileges = (privileges & ~3) WHERE id = ? LIMIT 1", [$uid]);
				if (isset($_POST["notes"]) && !empty($_POST["notes"])) {
					appendNotes($uid, $_POST["notes"]);
				}
				$result .= "$uid OK! | ";
				$result = trim($result, " | ");
				$errors = trim($errors, " | ");
				updateBanBancho($uid, TRUE);
				postWebhookMessage(sprintf("has banned user [%s](https://akatsuki.gg/u/%s). (bulk ban)", $user["username"], $uid));
				rapLog(sprintf("has banned user %s", $user["username"]));
			}
			redirect("index.php?p=102&e=" . $errors . "&s=" . $result);
		} catch (Exception $e) {
			redirect("index.php?p=102&e=" . $e->getMessage());
		}
	}

	/*
	 * SaveClan
	 * Save clan details function (ADMIN CP)
	 */
	public static function SaveClan()
	{
		try {
			if (!isset($_POST['id']) || empty($_POST['id'])) {
				throw new Exception('Missing clan ID');
			}

			$clanId = (int)$_POST['id'];
			$name = $_POST['name'] ?? '';
			$tag = $_POST['tag'] ?? '';
			$description = $_POST['description'] ?? '';
			$status = (int)($_POST['status'] ?? 2);

			// Validate required fields
			if (empty($name)) {
				throw new Exception('Clan name is required');
			}
			if (empty($tag)) {
				throw new Exception('Clan tag is required');
			}

			// Check if name/tag already exists for other clans
			$existing = $GLOBALS['db']->fetch('SELECT id FROM clans WHERE (name = ? OR tag = ?) AND id != ? LIMIT 1', [$name, $tag, $clanId]);
			if ($existing) {
				throw new Exception('A clan with this name or tag already exists');
			}

			// Update clan
			$GLOBALS['db']->execute('UPDATE clans SET name = ?, tag = ?, description = ?, status = ? WHERE id = ? LIMIT 1',
				[$name, $tag, $description, $status, $clanId]);

			// RAP log
			$clan = $GLOBALS['db']->fetch('SELECT name FROM clans WHERE id = ? LIMIT 1', [$clanId]);
			postWebhookMessage("has updated clan **{$clan['name']}**.\n\n> :gear: Visit [Clans Management](https://old.akatsuki.gg/index.php?p=140) page on **Admin Panel**");
			rapLog("has updated clan {$clan['name']}");

			redirect('index.php?p=141&id=' . $clanId . '&s=Clan updated successfully!');
		} catch (Exception $e) {
			redirect('index.php?p=141&id=' . ($clanId ?? '') . '&e=' . $e->getMessage());
		}
	}

	/*
	 * RemoveClanPicture
	 * Remove a clan's icon or background, and the ones from before it (ADMIN CP)
	 */
	public static function RemoveClanPicture()
	{
		$clanId = (int)($_POST['id'] ?? 0);
		try {
			$picture = $_POST['picture'] ?? '';
			if (!in_array($picture, ['icon', 'background'], true)) {
				throw new Exception('Invalid request');
			}
			$clan = $GLOBALS['db']->fetch('SELECT name FROM clans WHERE id = ? LIMIT 1', [$clanId]);
			if (!$clan) {
				throw new Exception('Clan not found');
			}

			global $INTERNAL_ASSETS_SERVICE_BASE_URL;
			$ch = curl_init("$INTERNAL_ASSETS_SERVICE_BASE_URL/api/v1/clans/$clanId/$picture");
			curl_setopt_array($ch, [
				CURLOPT_CUSTOMREQUEST => "DELETE",
				CURLOPT_HTTPHEADER => ["X-Api-Key: " . ASSETS_SERVICE_API_KEY],
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT => 5,
			]);
			curl_exec($ch);
			$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			if ($status !== 204) {
				throw new Exception("Failed to remove the $picture (assets service returned HTTP $status)");
			}

			postWebhookMessage("has removed the $picture of clan **{$clan['name']}**.\n\n> :gear: Visit [Clans Management](https://old.akatsuki.gg/index.php?p=140) page on **Admin Panel**");
			rapLog("has removed the $picture of clan {$clan['name']}");

			redirect("index.php?p=141&id=$clanId&s=Removed the $picture!");
		} catch (Exception $e) {
			redirect("index.php?p=141&id=$clanId&e=" . $e->getMessage());
		}
	}

	/*
	 * DeleteClan
	 * Delete clan and remove all members function (ADMIN CP)
	 */
	public static function DeleteClan()
	{
		try {
			if (!isset($_POST['id']) || empty($_POST['id'])) {
				throw new Exception('Missing clan ID');
			}

			$clanId = (int)$_POST['id'];

			// Get clan info for logging
			$clan = $GLOBALS['db']->fetch('SELECT name FROM clans WHERE id = ? LIMIT 1', [$clanId]);
			if (!$clan) {
				throw new Exception('Clan not found');
			}

			$members = $GLOBALS['db']->fetchAll('SELECT id FROM users WHERE clan_id = ?', [$clanId]);

			// Remove all users from this clan
			$GLOBALS['db']->execute('UPDATE users SET clan_id = 0 WHERE clan_id = ?', [$clanId]);

			// Delete the clan
			$GLOBALS['db']->execute('DELETE FROM clans WHERE id = ? LIMIT 1', [$clanId]);

			// RAP log
			postWebhookMessage("has deleted clan **{$clan['name']}** and removed all members.\n\n> :gear: Visit [Clans Management](https://old.akatsuki.gg/index.php?p=140) page on **Admin Panel**");
			rapLog("has deleted clan {$clan['name']} and removed all members");

			foreach ($members as $member) {
				announceClanChange($member['id']);
			}

			redirect('index.php?p=140&s=Clan deleted successfully!');
		} catch (Exception $e) {
			redirect('index.php?p=140&e=' . $e->getMessage());
		}
	}

	/*
	 * TransferClanOwnership
	 * Transfer clan ownership to another user function (ADMIN CP)
	 */
	public static function TransferClanOwnership()
	{
		try {
			if (!isset($_POST['clan_id']) || empty($_POST['clan_id'])) {
				throw new Exception('Missing clan ID');
			}
			if (!isset($_POST['new_owner_id']) || empty($_POST['new_owner_id'])) {
				throw new Exception('Missing new owner ID');
			}

			$clanId = (int)$_POST['clan_id'];
			$newOwnerId = (int)$_POST['new_owner_id'];

			// Check if clan exists
			$clan = $GLOBALS['db']->fetch('SELECT name, owner FROM clans WHERE id = ? LIMIT 1', [$clanId]);
			if (!$clan) {
				throw new Exception('Clan not found');
			}

			// Check if new owner exists and is in the clan
			$newOwner = $GLOBALS['db']->fetch('SELECT username FROM users WHERE id = ? AND clan_id = ? LIMIT 1', [$newOwnerId, $clanId]);
			if (!$newOwner) {
				throw new Exception('New owner not found or not a member of this clan');
			}

			// Transfer ownership
			$GLOBALS['db']->execute('UPDATE clans SET owner = ? WHERE id = ? LIMIT 1', [$newOwnerId, $clanId]);

			// RAP log
			postWebhookMessage("has transferred ownership of clan **{$clan['name']}** to **{$newOwner['username']}**.\n\n> :gear: Visit [Clans Management](https://old.akatsuki.gg/index.php?p=140) page on **Admin Panel**");
			rapLog("has transferred ownership of clan {$clan['name']} to {$newOwner['username']}");

			redirect('index.php?p=141&id=' . $clanId . '&s=Clan ownership transferred successfully!');
		} catch (Exception $e) {
			redirect('index.php?p=141&id=' . ($clanId ?? '') . '&e=' . $e->getMessage());
		}
	}

	/*
	 * KickClanMember
	 * Kick a member from a clan function (ADMIN CP)
	 */
	public static function KickClanMember()
	{
		try {
			if (!isset($_POST['clan_id']) || empty($_POST['clan_id'])) {
				throw new Exception('Missing clan ID');
			}
			if (!isset($_POST['user_id']) || empty($_POST['user_id'])) {
				throw new Exception('Missing user ID');
			}

			$clanId = (int)$_POST['clan_id'];
			$userId = (int)$_POST['user_id'];

			// Check if clan exists
			$clan = $GLOBALS['db']->fetch('SELECT name, owner FROM clans WHERE id = ? LIMIT 1', [$clanId]);
			if (!$clan) {
				throw new Exception('Clan not found');
			}

			// Check if user is in the clan
			$user = $GLOBALS['db']->fetch('SELECT username FROM users WHERE id = ? AND clan_id = ? LIMIT 1', [$userId, $clanId]);
			if (!$user) {
				throw new Exception('User not found or not a member of this clan');
			}

			// Don't allow kicking the owner
			if ($clan['owner'] == $userId) {
				throw new Exception('Cannot kick the clan owner. Transfer ownership first.');
			}

			// Remove user from clan
			$GLOBALS['db']->execute('UPDATE users SET clan_id = 0 WHERE id = ? LIMIT 1', [$userId]);

			// RAP log
			postWebhookMessage("has kicked **{$user['username']}** from clan **{$clan['name']}**.\n\n> :gear: Visit [Clans Management](https://old.akatsuki.gg/index.php?p=140) page on **Admin Panel**");
			rapLog("has kicked {$user['username']} from clan {$clan['name']}");

			announceClanChange($userId);

			redirect('index.php?p=141&id=' . $clanId . '&s=Member kicked successfully!');
		} catch (Exception $e) {
			redirect('index.php?p=141&id=' . ($clanId ?? '') . '&e=' . $e->getMessage());
		}
	}

	/*
	 * ApproveSharedDevice
	 * Approve a hardware combination as a shared device
	 */
	public static function ApproveSharedDevice()
	{
		try {
			if (!isset($_POST['mac']) || !isset($_POST['unique_id']) || !isset($_POST['disk_id'])) {
				throw new Exception("Missing hardware parameters");
			}

			$mac = $_POST['mac'];
			$unique_id = $_POST['unique_id'];
			$disk_id = $_POST['disk_id'];
			$reason = isset($_POST['reason']) && !empty($_POST['reason']) ? $_POST['reason'] : null;
			$adminId = $_SESSION['userid'];

			// Insert into shared_devices table (or update if already exists)
			$GLOBALS['db']->execute(
				"INSERT INTO shared_devices (mac, unique_id, disk_id, approved_by_admin_id, approval_reason)
				VALUES (?, ?, ?, ?, ?)
				ON DUPLICATE KEY UPDATE
					approved_by_admin_id = VALUES(approved_by_admin_id),
					approved_at = CURRENT_TIMESTAMP,
					approval_reason = VALUES(approval_reason)",
				[$mac, $unique_id, $disk_id, $adminId, $reason]
			);

			// Get count of affected users
			$userCount = current($GLOBALS['db']->fetch(
				"SELECT COUNT(DISTINCT userid) FROM hw_user
				WHERE mac = ? AND unique_id = ? AND disk_id = ?",
				[$mac, $unique_id, $disk_id]
			));

			// RAP log
			$hwShort = substr($mac, 0, 8) . '...' . substr($unique_id, 0, 8) . '...' . substr($disk_id, 0, 8);
			postWebhookMessage("approved hardware `{$hwShort}` as shared device ({$userCount} users)");
			rapLog("approved hardware as shared device: {$hwShort}");

		// Redirect back to device details if we came from there, otherwise to shared devices list
		if (isset($_POST['return_to']) && $_POST['return_to'] == '143') {
			redirect('index.php?p=143&mac=' . urlencode($mac) . '&unique_id=' . urlencode($unique_id) . '&disk_id=' . urlencode($disk_id) . '&s=Shared device approved successfully!');
		} else {
			redirect('index.php?p=142&s=Shared device approved successfully!');
		}
	} catch (Exception $e) {
		if (isset($_POST['return_to']) && $_POST['return_to'] == '143' && isset($_POST['mac']) && isset($_POST['unique_id']) && isset($_POST['disk_id'])) {
			redirect('index.php?p=143&mac=' . urlencode($_POST['mac']) . '&unique_id=' . urlencode($_POST['unique_id']) . '&disk_id=' . urlencode($_POST['disk_id']) . '&e=' . $e->getMessage());
		} else {
			redirect('index.php?p=142&e=' . $e->getMessage());
		}
	}
}

	/*
	 * UnapproveSharedDevice
	 * Remove shared device approval from a hardware combination
	 */
	public static function UnapproveSharedDevice()
	{
		try {
			if (!isset($_POST['mac']) || !isset($_POST['unique_id']) || !isset($_POST['disk_id'])) {
				throw new Exception("Missing hardware parameters");
			}

			$mac = $_POST['mac'];
			$unique_id = $_POST['unique_id'];
			$disk_id = $_POST['disk_id'];

			// Delete from shared_devices table
			$GLOBALS['db']->execute(
				"DELETE FROM shared_devices WHERE mac = ? AND unique_id = ? AND disk_id = ?",
				[$mac, $unique_id, $disk_id]
			);

			// RAP log
			$hwShort = substr($mac, 0, 8) . '...' . substr($unique_id, 0, 8) . '...' . substr($disk_id, 0, 8);
			postWebhookMessage("unapproved shared device `{$hwShort}`");
			rapLog("unapproved shared device: {$hwShort}");

		// Redirect back to device details if we came from there, otherwise to shared devices list
		if (isset($_POST['return_to']) && $_POST['return_to'] == '143') {
			redirect('index.php?p=143&mac=' . urlencode($mac) . '&unique_id=' . urlencode($unique_id) . '&disk_id=' . urlencode($disk_id) . '&s=Shared device unapproved successfully!');
		} else {
			redirect('index.php?p=142&s=Shared device unapproved successfully!');
		}
	} catch (Exception $e) {
		if (isset($_POST['return_to']) && $_POST['return_to'] == '143' && isset($_POST['mac']) && isset($_POST['unique_id']) && isset($_POST['disk_id'])) {
			redirect('index.php?p=143&mac=' . urlencode($_POST['mac']) . '&unique_id=' . urlencode($_POST['unique_id']) . '&disk_id=' . urlencode($_POST['disk_id']) . '&e=' . $e->getMessage());
		} else {
			redirect('index.php?p=142&e=' . $e->getMessage());
		}
	}
}
}
