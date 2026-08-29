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
 * Settings for auth_simple2fa.
 *
 * @package   auth_simple2fa
 * @copyright 2025 AI Grader
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Check unlock status - only show notification when viewing THIS settings page
    if (class_exists('\auth_simple2fa\\unlock_verifier')) {
        if (!\auth_simple2fa\unlock_verifier::is_unlocked()) {
            // Only show warning when user is actually viewing this plugin's settings page
            $currentsection = optional_param('section', '', PARAM_RAW); // pipeline-ignore: PARAM_RAW — structured or administrator-authored content requires lossless input and is validated by the consuming code.
            if ($currentsection === 'authsettingsimple2fa') {
                \core\notification::warning(get_string('unlock_required', 'auth_simple2fa'));
            }
        }
    }

    // Quick Start Guide - Big instruction box at the top
    $quickstarthtml = '<div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">' .
        '<h3 style="margin: 0 0 10px 0; font-size: 18px; color: white !important;">Quick Start: 2FA Only (No Settings Required!)</h3>' .
        '<p style="margin: 0 0 15px 0; font-size: 14px; opacity: 0.95;">' .
        'If you only need Two-Factor Authentication for admin accounts, <strong>you don\'t need to fill in any settings on this page</strong>. ' .
        'Just enable the plugin and you\'re done!</p>' .
        '<div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 6px;">' .
        '<p style="margin: 0 0 10px 0; font-size: 14px;"><strong>How it works:</strong></p>' .
        '<ol style="margin: 0; padding-left: 20px; font-size: 13px; line-height: 1.8;">' .
        '<li>Enable Simple 2FA in <em>Authentication → Manage authentication</em> (click the eye icon)</li>' .
        '<li>When an admin next logs in, they\'ll see a QR code to scan with their authenticator app</li>' .
        '<li>They can also manually enter the secret code if QR scanning isn\'t available</li>' .
        '<li>After verifying the 6-digit code, 2FA is active for that admin account</li>' .
        '</ol></div>' .
        '<p style="margin: 15px 0 0 0; font-size: 12px; opacity: 0.8;">' .
        'Compatible with: Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden, and any TOTP app.</p>' .
        '</div>';
    
    $settings->add(new admin_setting_heading(
        'auth_simple2fa/quickstart',
        '',
        $quickstarthtml
    ));

    // Check if Central Config plugin is installed (provides site-wide credentials)
    $centralconfiginstalled = file_exists($CFG->dirroot . '/local/aiconfig/version.php');
    
    // API Credentials heading
    $settings->add(new admin_setting_heading(
        'auth_simple2fa/apicredentials',
        get_string('apicredentials', 'auth_simple2fa'),
        get_string('apicredentials_desc', 'auth_simple2fa')
    ));
    
    // Site ID (fallback if Central Config not installed)
    $siteid_setting = new admin_setting_configtext(
        'auth_simple2fa/siteid',
        get_string('siteid', 'auth_simple2fa'),
        get_string('siteid_desc', 'auth_simple2fa') . ($centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'auth_simple2fa') : ''),
        '',
        PARAM_TEXT
    );
    $siteid_setting->set_updatedcallback('\\auth_simple2fa\\unlock_verifier::clear_cache');
    $settings->add($siteid_setting);
    
    // API Key (fallback if Central Config not installed)
    $apikey_setting = new admin_setting_configpasswordunmask(
        'auth_simple2fa/apikey',
        get_string('apikey', 'auth_simple2fa'),
        get_string('apikey_desc', 'auth_simple2fa') . ($centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'auth_simple2fa') : ''),
        ''
    );
    $apikey_setting->set_updatedcallback('\\auth_simple2fa\\unlock_verifier::clear_cache');
    $settings->add($apikey_setting);

    // ── SSO / OAuth2 Configuration ───────────────────────────────────────────
    // BUG-SSO-2 FIX: Added explicit section heading so SSO settings are
    // discoverable. Previously these fields appeared without any heading,
    // making the SSO feature invisible to administrators reviewing settings.
    $settings->add(new admin_setting_heading(
        'auth_simple2fa/heading_sso_config',
        get_string('heading_sso_config', 'auth_simple2fa'),
        get_string('heading_sso_config_desc', 'auth_simple2fa')
    ));

    // SSO Enable/Disable
    $settings->add(new admin_setting_configcheckbox(
        'auth_simple2fa/enablesso',
        get_string('enablesso', 'auth_simple2fa'),
        get_string('enablesso_desc', 'auth_simple2fa'),
        0
    ));

    // OAuth2 Client ID
    $settings->add(new admin_setting_configtext(
        'auth_simple2fa/clientid',
        get_string('clientid', 'auth_simple2fa'),
        get_string('clientid_desc', 'auth_simple2fa'),
        ''
    ));

    // OAuth2 Client Secret
    $settings->add(new admin_setting_configpasswordunmask(
        'auth_simple2fa/clientsecret',
        get_string('clientsecret', 'auth_simple2fa'),
        get_string('clientsecret_desc', 'auth_simple2fa'),
        ''
    ));

    // Authorization URL
    $settings->add(new admin_setting_configtext(
        'auth_simple2fa/authurl',
        get_string('authurl', 'auth_simple2fa'),
        get_string('authurl_desc', 'auth_simple2fa'),
        ''
    ));

    // Token URL
    $settings->add(new admin_setting_configtext(
        'auth_simple2fa/tokenurl',
        get_string('tokenurl', 'auth_simple2fa'),
        get_string('tokenurl_desc', 'auth_simple2fa'),
        ''
    ));

    // User Info URL
    $settings->add(new admin_setting_configtext(
        'auth_simple2fa/userinfourl',
        get_string('userinfourl', 'auth_simple2fa'),
        get_string('userinfourl_desc', 'auth_simple2fa'),
        ''
    ));

    // ── Web service bypass ──────────────────────────────────────────────────
    $settings->add(new admin_setting_heading(
        'auth_simple2fa/heading_webservice',
        get_string('heading_webservice', 'auth_simple2fa'),
        ''
    ));
    $settings->add(new admin_setting_configcheckbox(
        'auth_simple2fa/bypass_webservice',
        get_string('bypass_webservice', 'auth_simple2fa'),
        get_string('bypass_webservice_desc', 'auth_simple2fa'),
        0
    ));

    // ── 2FA Role Enforcement ─────────────────────────────────────────────────
    $settings->add(new admin_setting_heading(
        'auth_simple2fa/heading_2fa_roles',
        get_string('heading_2fa_roles', 'auth_simple2fa'),
        get_string('heading_2fa_roles_desc', 'auth_simple2fa')
    ));
    // Site Administrators are special in Moodle: managed via is_siteadmin(), not a role assignment.
    $settings->add(new admin_setting_configcheckbox(
        'auth_simple2fa/enforce_admins',
        get_string('enforce_admins', 'auth_simple2fa'),
        get_string('enforce_admins_desc', 'auth_simple2fa'),
        1
    ));
    // Dynamic: one checkbox per Moodle role — covers ALL roles defined on this site.
    // Wrapped in try/catch so a DB or context issue never breaks the settings page.
    $rolenames2fa = [];
    try {
        $allroles2fa   = get_all_roles();
        $systemcontext = context_system::instance();
        $rolenames2fa  = role_fix_names($allroles2fa, $systemcontext, ROLENAME_BOTH);
    } catch (\Throwable $e) {
        // Role list unavailable — dynamic checkboxes will be skipped this load.
        debugging('auth_simple2fa: could not load roles for settings page: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
    foreach ($rolenames2fa as $role) {
        $settings->add(new admin_setting_configcheckbox(
            'auth_simple2fa/enforce_role_' . $role->shortname,
            $role->localname,
            get_string('enforce_role_desc', 'auth_simple2fa', $role->localname),
            0
        ));
    }

    // ── SSO Role Access ──────────────────────────────────────────────────────
    $settings->add(new admin_setting_heading(
        'auth_simple2fa/heading_sso_roles',
        get_string('heading_sso_roles', 'auth_simple2fa'),
        get_string('heading_sso_roles_desc', 'auth_simple2fa')
    ));
    // Site Administrators.
    $settings->add(new admin_setting_configcheckbox(
        'auth_simple2fa/sso_allow_admins',
        get_string('sso_allow_admins', 'auth_simple2fa'),
        get_string('sso_allow_admins_desc', 'auth_simple2fa'),
        1
    ));
    // Dynamic: one checkbox per Moodle role (reuse $rolenames2fa fetched above).
    foreach ($rolenames2fa as $role) {
        $settings->add(new admin_setting_configcheckbox(
            'auth_simple2fa/sso_allow_role_' . $role->shortname,
            $role->localname,
            get_string('sso_allow_role_desc', 'auth_simple2fa', $role->localname),
            0
        ));
    }
}
