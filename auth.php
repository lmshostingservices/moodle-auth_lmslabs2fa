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
 * Authentication plugin for LMS Labs Two-Factor Login and SSO.
 *
 * This plugin enforces two-factor authentication for site administrators only.
 * Regular users can log in normally without 2FA requirements.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/authlib.php');

/**
 * LMS Labs Two-Factor Login authentication plugin.
 */
class auth_plugin_lmslabs2fa extends auth_plugin_base {
    /**
     * Constructor.
     */
    public function __construct() {
        $this->authtype = 'lmslabs2fa';
        $this->config = get_config('auth_lmslabs2fa');
    }

    /**
     * Authenticate the user — LMS Labs Two-Factor Login is not a primary auth provider.
     *
     * LMS Labs Two-Factor Login is an overlay plugin that enforces a second factor after the
     * primary auth plugin (manual, email, LDAP, etc.) has already authenticated
     * the user. It never handles username/password authentication itself, so
     * this method always returns false.
     *
     * Note: In Moodle 4.x, user_login() became abstract in auth_plugin_base.
     * Older Moodle versions provided a default implementation returning false,
     * but it must now be explicitly declared in every auth plugin.
     *
     * @param string $username The username.
     * @param string $password The user's password.
     * @return bool Always false — authentication is delegated to the user's actual auth plugin.
     */
    public function user_login($username, $password) {
        return false;
    }

    /**
     * Hook called after login - enforces 2FA for admins.
     */
    public function loginpage_hook() {
        global $USER, $SESSION, $CFG;

        // Not logged in or guest - nothing to do.
        if (!isloggedin() || isguestuser()) {
            return;
        }

        // Check if plugin is unlocked - if not, 2FA is disabled.
        if (class_exists('\auth_lmslabs2fa\\unlock_verifier')) {
            if (!\auth_lmslabs2fa\unlock_verifier::is_unlocked()) {
                return; // Plugin not unlocked - skip 2FA.
            }
        }

        // BUG-2FA-2 FIX: Use role-aware check instead of admin-only hardcode.
        // Previously: if (!is_siteadmin($USER)) which ignored enforce_teachers
        // and enforce_students settings, making those settings non-functional.
        require_once($CFG->dirroot . '/auth/lmslabs2fa/lib.php');
        if (!auth_lmslabs2fa_user_requires_2fa($USER)) {
            return;
        }

        // Already verified this session.
        if (!empty($SESSION->lmslabs2fa_verified)) {
            return;
        }

        // Keep both enforcement hooks on the same strict web-service rule.
        if (auth_lmslabs2fa_bypass_webservice_request()) {
            return;
        }

        // Redirect to 2FA verification.
        redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
    }

    /**
     * Post-authentication hook - enforce 2FA for admins.
     *
     * @param object $user The user object
     * @param string $username Username
     * @param string $password Password
     * @return bool
     */
    public function user_authenticated_hook(&$user, $username, $password) {
        global $SESSION;

        // Only site admins require 2FA.
        if (!is_siteadmin($user->id)) {
            return true;
        }

        // Mark that 2FA verification is needed.
        $SESSION->lmslabs2fa_pending = true;

        return true;
    }

    /**
     * Returns true if this authentication plugin is internal.
     *
     * @return bool
     */
    public function is_internal() {
        return false;
    }

    /**
     * Returns true if this authentication plugin can change password.
     *
     * @return bool
     */
    public function can_change_password() {
        return false;
    }

    /**
     * Returns true if plugin allows resetting of internal password.
     *
     * @return bool
     */
    public function can_reset_password() {
        return false;
    }

    /**
     * Returns true if plugin can be manually set.
     *
     * @return bool
     */
    public function can_be_manually_set() {
        return true;
    }

    /**
     * Prints a form for configuring this authentication plugin.
     *
     * @param object $config
     * @param object $err
     * @param array $userfields
     */
    public function config_form($config, $err, $userfields) {
        // Configuration is handled via settings.php.
    }

    /**
     * Processes and stores configuration data for this authentication plugin.
     *
     * @param object $config
     * @return bool
     */
    public function process_config($config) {
        return true;
    }

    /**
     * Returns a list of identity providers (SSO buttons) to display on the login page.
     *
     * @param string|moodle_url $wantsurl The requested URL.
     * @return array List of identity providers with url, name, and iconurl.
     */
    public function loginpage_idp_list($wantsurl) {
        global $CFG;

        // Check if SSO is enabled.
        if (!get_config('auth_lmslabs2fa', 'enablesso')) {
            return [];
        }

        // Check if required settings are configured.
        $clientid = get_config('auth_lmslabs2fa', 'clientid');
        $authurl = get_config('auth_lmslabs2fa', 'authurl');

        if (empty($clientid) || empty($authurl)) {
            return [];
        }

        // Determine provider name from auth URL.
        $providername = 'SSO Login';
        $iconurl = null;

        if (strpos($authurl, 'google') !== false || strpos($authurl, 'googleapis') !== false) {
            $providername = 'Google';
            $iconurl = new moodle_url('/auth/lmslabs2fa/pix/google.svg');
        } else if (strpos($authurl, 'microsoft') !== false || strpos($authurl, 'login.microsoftonline') !== false) {
            $providername = 'Microsoft';
            $iconurl = new moodle_url('/auth/lmslabs2fa/pix/microsoft.svg');
        } else if (strpos($authurl, 'okta') !== false) {
            $providername = 'Okta';
        } else if (strpos($authurl, 'auth0') !== false) {
            $providername = 'Auth0';
        }

        return [
            [
                'url' => new moodle_url('/auth/lmslabs2fa/sso/login.php', ['wantsurl' => $wantsurl]),
                'name' => get_string('loginwith', 'auth_lmslabs2fa', $providername),
                'iconurl' => $iconurl,
            ],
        ];
    }
}
