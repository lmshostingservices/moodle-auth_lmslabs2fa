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
 * Whether the plugin is switched on in Manage authentication.
 *
 * Nothing is enforced until a site administrator enables the plugin there.
 *
 * @return bool
 */
function auth_lmslabs2fa_is_enabled(): bool {
    return is_enabled_auth('lmslabs2fa');
}

/**
 * Determine whether 2FA must be completed by the given user.
 *
 * One rule, used by every check in the plugin:
 *   - Nothing is enforced while the plugin is not enabled in Manage authentication.
 *   - Site admins: enforced when "Enforce 2FA for Site Administrators" is on. This is
 *     free and works without an LMS Labs account.
 *   - Other roles (enforce_role_{shortname}, and the legacy enforce_teachers /
 *     enforce_students settings): enforced only once the plugin is unlocked, because
 *     role enforcement is part of the one-time LMS Labs unlock. The plugin settings page
 *     says clearly whether role enforcement is active.
 *
 * @param object $user  A Moodle user object (must have ->id).
 * @return bool
 */
function auth_lmslabs2fa_user_requires_2fa($user): bool {
    if (!auth_lmslabs2fa_is_enabled()) {
        return false;
    }
    $config = get_config('auth_lmslabs2fa');

    // Site administrators (is_siteadmin — not a Moodle role assignment).
    $enforceadmins = isset($config->enforce_admins) ? (int)$config->enforce_admins : 1;
    if ($enforceadmins && is_siteadmin($user)) {
        return true;
    }

    $shortnames = auth_lmslabs2fa_enforced_roles();
    if (empty($shortnames) || !auth_lmslabs2fa_user_has_role($user->id, $shortnames)) {
        return false;
    }
    return \auth_lmslabs2fa\unlock_verifier::can_use();
}

/**
 * Shortnames of the roles (other than site administrators) that must use 2FA.
 *
 * @return string[]
 */
function auth_lmslabs2fa_enforced_roles(): array {
    $config = get_config('auth_lmslabs2fa');
    $shortnames = [];
    foreach (get_all_roles() as $role) {
        $key = 'enforce_role_' . $role->shortname;
        if (!empty($config->$key)) {
            $shortnames[] = $role->shortname;
        }
    }
    // Legacy settings from versions 1.3.x.
    if (!empty($config->enforce_teachers)) {
        $shortnames[] = 'editingteacher';
        $shortnames[] = 'teacher';
    }
    if (!empty($config->enforce_students)) {
        $shortnames[] = 'student';
    }
    return array_values(array_unique($shortnames));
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
 * Called after require_login() on every request that requires a signed-in user.
 *
 * A session that has passed only the password may do nothing else until the second
 * factor is entered: page requests are sent to the 2FA page, and AJAX, web service and
 * other requests that cannot be redirected are refused with an exception. The only
 * exceptions are the 2FA page itself, logout, and the upgrade screen while Moodle
 * needs upgrading.
 *
 * @param mixed $courseorid Course passed to require_login().
 * @param bool|null $autologinguest Passed by require_login(), unused.
 * @param mixed $cm Passed by require_login(), unused.
 * @param bool|null $setwantsurltome Passed by require_login(), unused.
 * @param bool|null $preventredirect Whether require_login() was asked not to redirect.
 */
function auth_lmslabs2fa_after_require_login(
    $courseorid = null,
    $autologinguest = null,
    $cm = null,
    $setwantsurltome = null,
    $preventredirect = null
) {
    auth_lmslabs2fa_enforce((bool)$preventredirect);
}

/**
 * Enforces the second factor for the current session.
 *
 * @param bool $preventredirect Throw instead of redirecting.
 */
function auth_lmslabs2fa_enforce(bool $preventredirect = false): void {
    global $USER, $SESSION, $SCRIPT;
    static $running = false;

    // Redirecting can print a page, which runs the page hook again: check only once.
    if ($running) {
        return;
    }

    // Not logged in or guest — nothing to do.
    if (!isloggedin() || isguestuser()) {
        return;
    }

    // Already verified this session.
    if (!empty($SESSION->lmslabs2fa_verified)) {
        return;
    }

    // An administrator who passed 2FA is logged in as another user.
    if (\core\session\manager::is_loggedinas()) {
        return;
    }

    if (!auth_lmslabs2fa_user_requires_2fa($USER)) {
        return;
    }

    // Token-authenticated web-service calls, only when the administrator allowed it.
    if (auth_lmslabs2fa_bypass_webservice_request()) {
        return;
    }

    $script = (string)$SCRIPT;
    if ($script === '/auth/lmslabs2fa/login.php' || $script === '/login/logout.php') {
        return;
    }
    // Let a pending Moodle upgrade run; the 2FA page needs the upgraded code.
    if ($script === '/admin/index.php' && moodle_needs_upgrading()) {
        return;
    }

    $cannotredirect = $preventredirect
        || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)
        || (defined('WS_SERVER') && WS_SERVER)
        || (defined('CLI_SCRIPT') && CLI_SCRIPT);
    if ($cannotredirect) {
        throw new \moodle_exception('twofactorrequired', 'auth_lmslabs2fa');
    }

    // Return the user to the page they asked for once 2FA is complete.
    $running = true;
    $SESSION->lmslabs2fa_wantsurl = qualified_me();
    redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
}

/**
 * Before any page is sent (Moodle 4.0 to 4.3; 4.4+ uses the hook in db/hooks.php).
 *
 * Covers pages that do not call require_login(), so an unverified session cannot use
 * any page of the site.
 */
function auth_lmslabs2fa_before_http_headers() {
    auth_lmslabs2fa_enforce();
}
