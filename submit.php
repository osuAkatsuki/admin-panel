<?php
/*
 * Form submission php file
*/
require_once './inc/functions.php';
try {
	startSessionIfNotStarted();

	// Find what the user wants to do (compatible with both GET/POST forms)
	if (isset($_POST['action']) && !empty($_POST['action'])) {
		$action = $_POST['action'];
	} elseif (isset($_GET['action']) && !empty($_GET['action'])) {
		$action = $_GET['action'];
	} else {
		throw new Exception("Couldn't find action parameter");
	}
	foreach ($pages as $page) {
		if ($action == $page::URL) {
			if (defined(get_class($page) . '::LoggedIn')) {
				if ($page::LoggedIn) {
					clir();
				} else {
					clir(true, 'index.php?p=1&e=1');
				}
			}
			checkMustHave($page);
			$page->D();

			return;
		}
	}
	if (!csrfCheck()) {
		throw new Exception("csrf token check not passed");	// I'M. HOW. TO. BASIC!!
	}

	// What shall we do?
	switch ($action) {
		case 'logout':
			D::Logout();
			redirect('index.php');
			break;
			break;

			// Admin functions, need sessionCheckAdmin() because can be performed only by admins

		case 'saveSystemSettings':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::SaveSystemSettings();
			break;
		case 'saveBanchoSettings':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::SaveBanchoSettings();
			break;
		case 'saveEditUser':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::SaveEditUser();
			break;
		case 'banUnbanUser': // TODO
			sessionCheckAdmin(Privileges::AdminCaker);
			D::BanUnbanUser();
			break;
		case 'restrictUnrestrictUser':	// TODO
			sessionCheckAdmin(Privileges::AdminCaker);
			D::RestrictUnrestrictUser();
			break;
		case 'restrictUnrestrictUserReason':
			sessionCheckAdmin(Privileges::AdminBanUsers);
			D::RestrictUnrestrictUserReason();
			break;
		case 'banUnbanUserReason':
			sessionCheckAdmin(Privileges::AdminBanUsers);
			D::BanUnbanUserReason();
			break;
		case 'quickEditUser':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::QuickEditUser(false);
			break;
		case 'quickEditUserEmail':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::QuickEditUser(true);
			break;
		case 'changeIdentity':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::ChangeIdentity();
			break;
		case 'changeWhitelist':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::ChangeWhitelist();
			break;
		case 'changeEmailAddress':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::ChangeEmailAddress();
			break;
		case 'removeBadge':	// TODO
			sessionCheckAdmin(Privileges::AdminManageBadges);
			D::RemoveBadge();
			break;
		case 'saveBadge':
			sessionCheckAdmin(Privileges::AdminManageBadges);
			D::SaveBadge();
			break;
		case 'quickEditUserBadges':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::QuickEditUserBadges();
			break;
		case 'saveUserBadges':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::SaveUserBadges();
			break;
		case 'grantDan':
			sessionCheckAdmin(Privileges::AdminManageBadges);
			D::GrantDan();
			break;
		case 'revokeDan':
			sessionCheckAdmin(Privileges::AdminManageBadges);
			D::RevokeDan();
			break;
		case 'silenceUser':
			sessionCheckAdmin(Privileges::AdminSilenceUsers);
			D::SilenceUser();
			break;
		case 'kickUser':
			sessionCheckAdmin(Privileges::AdminSilenceUsers);
			D::KickUser();
			break;
		case 'resetAvatar':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::ResetAvatar();
			break;
		case 'resetConnectionLink':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::ResetConnectionLink();
			break;
		case 'wipeAccount':
			sessionCheckAdmin(Privileges::AdminWipeUsers);
			D::WipeAccount();
			break;
			/*case 'processRankRequest':
			sessionCheckAdmin(Privileges::AdminManageBeatmaps);
			D::ProcessRankRequest();
		break;*/
		case 'savePrivilegeGroup':
			// Like the page that edits groups: saving one changes every account that has it
			sessionCheckAdmin(Privileges::AdminCaker);
			D::savePrivilegeGroup();
			break;
		case 'giveDonor':
			sessionCheckAdmin(Privileges::AdminCaker);
			D::GiveDonor();
			break;
		case 'removeDonor':	// TODO
			sessionCheckAdmin(Privileges::AdminCaker);
			D::RemoveDonor();
			break;
		case 'rollback':
			sessionCheckAdmin(Privileges::AdminWipeUsers);
			D::Rollback();
			break;
		case 'toggleCustomBadge':	// TODO
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::ToggleCustomBadge();
			break;
		case 'toggleUserpage':
			sessionCheckAdmin(Privileges::AdminSilenceUsers);
			D::ToggleUserpage();
			break;
		case 'deleteUserAccount':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::DeleteUserAccount();
			break;
		case 'lockUnlockUser':	// TODO
			sessionCheckAdmin(Privileges::AdminCaker);
			D::LockUnlockUser();
			break;
		case 'rankBeatmapNew':
			sessionCheckAdmin(Privileges::AdminManageBeatmaps);
			D::RankBeatmapNew();
			break;
		case 'redirectRankBeatmap':
			sessionCheckAdmin(Privileges::AdminManageBeatmaps);
			D::RedirectRankBeatmap();
			break;
		case 'clearHWID':	// TODO
			sessionCheckAdmin(Privileges::AdminBanUsers);
			D::ClearHWIDMatches();
			break;
		case 'takeReport':	// TODO?
			sessionCheckAdmin(Privileges::AdminManageReports);
			D::TakeReport();
			break;
		case 'solveUnsolveReport':	// TODO?
			sessionCheckAdmin(Privileges::AdminManageReports);
			D::SolveUnsolveReport();
			break;
		case 'uselessUsefulReport':	// TODO?
			sessionCheckAdmin(Privileges::AdminManageReports);
			D::UselessUsefulReport();
			break;
		case 'setMainMenuIcon':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::SetMainMenuIcon();
			break;
		case 'setDefaultMainMenuIcon':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::SetDefaultMainMenuIcon();
			break;
		case 'restoreMainMenuIcon':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::RestoreMainMenuIcon();
			break;
		case 'deleteMainMenuIcon':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::DeleteMainMenuIcon();
			break;
		case 'uploadMainMenuIcon':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::UploadMainMenuIcon();
			break;
		case 'removeMainMenuIcon':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::RemoveMainMenuIcon();
			break;
		case 'addNews':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::AddNews();
			break;
		case 'deleteNews':
			sessionCheckAdmin(Privileges::AdminManageSettings);
			D::DeleteNews();
			break;
		case 'bulkBan':
			sessionCheckAdmin(Privileges::AdminBanUsers);
			D::BulkBan();
			break;
		case 'saveClan':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::SaveClan();
			break;
		case 'removeClanPicture':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::RemoveClanPicture();
			break;
		case 'deleteClan':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::DeleteClan();
			break;
		case 'transferClanOwnership':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::TransferClanOwnership();
			break;
		case 'kickClanMember':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::KickClanMember();
			break;
		case 'approveSharedDevice':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::ApproveSharedDevice();
			break;
		case 'unapproveSharedDevice':
			sessionCheckAdmin(Privileges::AdminManageUsers);
			D::UnapproveSharedDevice();
			break;
		default:
			throw new Exception('Invalid action value');
	}
} catch (Exception $e) {
	// Redirect to Exception page
	redirect('index.php?p=99&e=' . $e->getMessage());
}
