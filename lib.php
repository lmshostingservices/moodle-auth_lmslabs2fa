<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Library functions for auth_lmslabs2fa.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Whether this request may skip the interactive 2FA challenge.
 *
 * The path alone is deliberately insufficient: Moodle defines WS_SERVER only
 * while running an actual web-service server, where token authentication is
 * still performed by Moodle before protected functions are executed.
 *
 * @return bool
 */
function auth_lmslabs2fa_bypass_webservice_request(): bool {
    if (!get_config('auth_lmslabs2fa', 'bypass_webservice')) {
        return false;
    }

    return defined('WS_SERVER') && WS_SERVER;
}

/**
 * Return true if the given user has been assigned any of the given role shortnames
 * in any context (system, course category, course, or module).
 *
 * @param int   $userid         User ID to check.
 * @param array $roleshortnames Array of role shortname strings (e.g. ['editingteacher', 'teacher']).
 * @return bool
 */
function auth_lmslabs2fa_user_has_role(int $userid, array $roleshortnames): bool {
    global $DB;
    if (empty($roleshortnames)) {
        return false;
    }
    [$insql, $params] = $DB->get_in_or_equal($roleshortnames, SQL_PARAMS_QM);
    $params[] = $userid;
    return $DB->record_exists_sql(
        "SELECT 1
           FROM {role_assignments} ra
           JOIN {role} r ON r.id = ra.roleid
          WHERE r.shortname $insql
            AND ra.userid = ?",
        $params
    );
}

/**
 * Determine whether 2FA should be enforced for the given user, based on the
 * plugin's role enforcement settings.
 *
 * Logic:
 *   - Site admins → checked if enforce_admins is enabled (default: 1).
 *   - All other roles → dynamically read from enforce_role_{shortname} settings.
 *     Any Moodle role whose checkbox is ticked triggers 2FA for users who hold
 *     that role in any context (system, category, course, or module).
 *   - Backward compat: legacy enforce_teachers / enforce_students settings are
 *     still honoured so sites upgrading from v1.3.x are unaffected.
 *
 * @param object $user  A Moodle user object (must have ->id).
 * @return bool
 */
function auth_lmslabs2fa_user_requires_2fa($user): bool {
    $config = get_config('auth_lmslabs2fa');

    // Site administrators (is_siteadmin — not a Moodle role assignment).
    // Default is 1 (enabled) — preserves the original "admins-only" behaviour.
    $enforceadmins = isset($config->enforce_admins) ? (int)$config->enforce_admins : 1;
    if ($enforceadmins && is_siteadmin($user)) {
        return true;
    }

    // Dynamic role enforcement: collect every enabled enforce_role_{shortname}
    // in one pass, then fire a single DB query.
    $enabledshortnames = [];
    $allroles = get_all_roles();
    foreach ($allroles as $role) {
        $key = 'enforce_role_' . $role->shortname;
        if (!empty($config->$key)) {
            $enabledshortnames[] = $role->shortname;
        }
    }
    if (!empty($enabledshortnames) && auth_lmslabs2fa_user_has_role($user->id, $enabledshortnames)) {
        return true;
    }

    // Backward compatibility: honour legacy enforce_teachers / enforce_students
    // so sites upgrading from v1.3.x are not left without enforcement.
    $enforceteachers = isset($config->enforce_teachers) ? (int)$config->enforce_teachers : 0;
    if ($enforceteachers && auth_lmslabs2fa_user_has_role($user->id, ['editingteacher', 'teacher'])) {
        return true;
    }
    $enforcestudents = isset($config->enforce_students) ? (int)$config->enforce_students : 0;
    if ($enforcestudents && auth_lmslabs2fa_user_has_role($user->id, ['student'])) {
        return true;
    }

    return false;
}

/**
 * Determine whether the given user is allowed to log in via SSO, based on the
 * plugin's SSO role access settings.
 *
 * Logic:
 *   - Site admins → checked if sso_allow_admins is enabled (default: 1).
 *   - All other roles → dynamically read from sso_allow_role_{shortname} settings.
 *   - Backward compat: legacy sso_allow_teachers / sso_allow_students settings
 *     are still honoured so sites upgrading from v1.3.x are unaffected.
 *
 * @param object $user  A Moodle user object (must have ->id).
 * @return bool
 */
function auth_lmslabs2fa_user_sso_allowed($user): bool {
    $config = get_config('auth_lmslabs2fa');

    // Site administrators (is_siteadmin — not a Moodle role assignment).
    $allowadmins = isset($config->sso_allow_admins) ? (int)$config->sso_allow_admins : 1;
    if ($allowadmins && is_siteadmin($user)) {
        return true;
    }

    // Dynamic role access: collect every enabled sso_allow_role_{shortname}
    // in one pass, then fire a single DB query.
    $allowedshortnames = [];
    $allroles = get_all_roles();
    foreach ($allroles as $role) {
        $key = 'sso_allow_role_' . $role->shortname;
        if (!empty($config->$key)) {
            $allowedshortnames[] = $role->shortname;
        }
    }
    if (!empty($allowedshortnames) && auth_lmslabs2fa_user_has_role($user->id, $allowedshortnames)) {
        return true;
    }

    // Backward compatibility: honour legacy sso_allow_teachers / sso_allow_students
    // so sites upgrading from v1.3.x keep their existing access rules.
    $allowteachers = isset($config->sso_allow_teachers) ? (int)$config->sso_allow_teachers : 1;
    if ($allowteachers && auth_lmslabs2fa_user_has_role($user->id, ['editingteacher', 'teacher'])) {
        return true;
    }
    $allowstudents = isset($config->sso_allow_students) ? (int)$config->sso_allow_students : 1;
    if ($allowstudents && auth_lmslabs2fa_user_has_role($user->id, ['student'])) {
        return true;
    }

    // No matching roles — deny.
    return false;
}

/**
 * Called after require_login() on every page load.
 * Enforces 2FA for users whose role has 2FA enabled in the plugin settings.
 */
function auth_lmslabs2fa_after_require_login() {
    global $USER, $SESSION;

    // Not logged in or guest — nothing to do.
    if (!isloggedin() || isguestuser()) {
        return;
    }

    // Check role-based enforcement settings.
    if (!auth_lmslabs2fa_user_requires_2fa($USER)) {
        return;
    }

    // Token-authenticated web-service calls must return the service response,
    // not an interactive 2FA redirect. Moodle still rejects invalid tokens.
    if (auth_lmslabs2fa_bypass_webservice_request()) {
        return;
    }

    // Already verified this session.
    if (!empty($SESSION->lmslabs2fa_verified)) {
        return;
    }

    // Get current script path safely (some pages don't set $PAGE->url).
    $scriptname = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';

    // Don't redirect if already on 2FA pages (prevent redirect loop).
    if (strpos($scriptname, '/auth/lmslabs2fa/') !== false) {
        return;
    }

    // Don't redirect on AJAX requests.
    if (defined('AJAX_SCRIPT') && AJAX_SCRIPT) {
        return;
    }

    // Don't redirect during logout.
    if (strpos($scriptname, '/login/logout.php') !== false) {
        return;
    }

    // BUG-2FA-3 FIX: Previously bypassed 2FA for ALL /admin/ URLs — a security
    // hole allowing unverified admins to access any admin page. Now only the
    // upgrade/install paths (which run before Moodle session is fully available)
    // are exempted. All other admin pages correctly enforce 2FA.
    $isupgradepath = strpos($scriptname, '/admin/cli/') !== false
        || preg_match('#/admin/(upgrade|index)\.php$#', $scriptname);
    if ($isupgradepath) {
        return;
    }

    // BUG-2FA-10 FIX: Preserve the page the user was trying to reach so we can
    // redirect them back there after 2FA is complete, instead of always landing on /my.
    $SESSION->lmslabs2fa_wantsurl = qualified_me();

    // Redirect to 2FA verification.
    redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
}

/**
 * Extend navigation — can be used for admin menu items.
 *
 * @param global_navigation $navigation
 */
function auth_lmslabs2fa_extend_navigation(global_navigation $navigation) {
    // Navigation extensions if needed.
}
