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

namespace auth_lmslabs2fa;

/**
 * Finds (or, only where the site allows it, creates) the Moodle account for an SSO sign-in.
 *
 * Rules:
 *   - The identity provider must say the email address is verified (email_verified),
 *     unless the administrator turned on "Trust email addresses from this provider".
 *   - Exactly one active local account may have that address. Suspended and deleted
 *     accounts, accounts set to "No login", accounts whose authentication method is
 *     disabled and accounts from other MNet hosts are never signed in.
 *   - Site administrators and other existing users must also pass the SSO role rules.
 *   - A missing account is created only when "Create accounts on first SSO sign-in" is
 *     on and the site does not prevent account creation ($CFG->authpreventaccountcreation).
 *
 * @package    auth_lmslabs2fa
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sso_account {
    /**
     * Resolves the account to sign in.
     *
     * @param array $userinfo Claims returned by the provider's userinfo endpoint.
     * @return \stdClass Full user record.
     * @throws \moodle_exception When the sign-in must be refused.
     */
    public static function resolve(array $userinfo): \stdClass {
        global $CFG, $DB;

        $email = \core_text::strtolower(trim((string)($userinfo['email'] ?? '')));
        if ($email === '' || !validate_email($email)) {
            throw new \moodle_exception('sso_noemail', 'auth_lmslabs2fa');
        }
        if (!self::email_verified($userinfo) && !get_config('auth_lmslabs2fa', 'sso_trust_email')) {
            throw new \moodle_exception('sso_emailnotverified', 'auth_lmslabs2fa');
        }

        $select = $DB->sql_equal('email', ':email', false) . ' AND deleted = 0 AND mnethostid = :mnethostid';
        $matches = $DB->get_records_select('user', $select, [
            'email' => $email,
            'mnethostid' => $CFG->mnet_localhost_id,
        ], 'id ASC', '*', 0, 2);

        if (count($matches) > 1) {
            throw new \moodle_exception('sso_ambiguous', 'auth_lmslabs2fa');
        }

        if ($matches) {
            $user = reset($matches);
            if (!empty($user->suspended)) {
                throw new \moodle_exception('sso_suspended', 'auth_lmslabs2fa');
            }
            if ($user->auth === 'nologin' || !is_enabled_auth($user->auth)) {
                throw new \moodle_exception('sso_authnotallowed', 'auth_lmslabs2fa');
            }
            if (!auth_lmslabs2fa_user_sso_allowed($user)) {
                throw new \moodle_exception('sso_role_denied', 'auth_lmslabs2fa');
            }
            return $user;
        }

        if (!get_config('auth_lmslabs2fa', 'sso_create_accounts') || !empty($CFG->authpreventaccountcreation)) {
            throw new \moodle_exception('sso_noaccount', 'auth_lmslabs2fa');
        }
        return self::create($email, $userinfo);
    }

    /**
     * Whether the provider marked the email address as verified.
     *
     * @param array $userinfo Claims.
     * @return bool
     */
    public static function email_verified(array $userinfo): bool {
        $value = $userinfo['email_verified'] ?? null;
        return $value === true || $value === 1 || (is_string($value) && strtolower($value) === 'true');
    }

    /**
     * Creates a new account that can only sign in through SSO.
     *
     * @param string $email Verified email address.
     * @param array $userinfo Claims.
     * @return \stdClass
     */
    protected static function create(string $email, array $userinfo): \stdClass {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');

        if ($DB->record_exists('user', ['username' => $email, 'mnethostid' => $CFG->mnet_localhost_id])) {
            throw new \moodle_exception('sso_ambiguous', 'auth_lmslabs2fa');
        }
        $name = clean_param((string)($userinfo['name'] ?? ''), PARAM_NOTAGS);
        $user = (object)[
            'username' => $email,
            'email' => $email,
            'auth' => 'lmslabs2fa',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'firstname' => clean_param((string)($userinfo['given_name'] ?? ''), PARAM_NOTAGS) ?: ($name ?: $email),
            'lastname' => clean_param((string)($userinfo['family_name'] ?? ''), PARAM_NOTAGS) ?: '-',
        ];
        if (method_exists('\\core\\user', 'create_user')) {
            $user->id = \core\user::create_user($user, false, true);
        } else {
            $user->id = user_create_user($user, false, true);
        }
        return $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
    }
}
