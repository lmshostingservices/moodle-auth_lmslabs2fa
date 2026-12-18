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
 * Settings for auth_lmslabs2fa.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('authsettings', new admin_externalpage(
        'auth_lmslabs2fa_manage',
        get_string('manage_title', 'auth_lmslabs2fa'),
        new moodle_url('/auth/lmslabs2fa/manage.php'),
        'moodle/site:config'
    ));
    $ADMIN->add('authsettings', new admin_externalpage(
        'auth_lmslabs2fa_unlock',
        get_string('unlock_title', 'auth_lmslabs2fa'),
        new moodle_url('/auth/lmslabs2fa/unlock.php'),
        'moodle/site:config'
    ));

    // Status box: only on this plugin's own settings page. It makes no network request.
    $currentsection = optional_param('section', '', PARAM_ALPHANUMEXT);
    if ($currentsection === 'authsettinglmslabs2fa') {
        require_once($CFG->dirroot . '/auth/lmslabs2fa/lib.php');
        $enabled = auth_lmslabs2fa_is_enabled();
        $admins = get_config('auth_lmslabs2fa', 'enforce_admins');
        $admins = ($admins === false || (int)$admins === 1);
        $unlocked = \auth_lmslabs2fa\unlock_verifier::is_unlocked();
        $roles = auth_lmslabs2fa_enforced_roles();
        $line = function (bool $on, string $key, $a = null) {
            $class = $on ? 'auth-lmslabs2fa-badge-on' : 'auth-lmslabs2fa-badge-off';
            return html_writer::tag('li', html_writer::span(get_string($on ? 'status_on' : 'status_off', 'auth_lmslabs2fa'), $class)
                . ' ' . get_string($key, 'auth_lmslabs2fa', $a));
        };
        $manageauthsurl = (new moodle_url('/admin/settings.php', ['section' => 'manageauths']))->out(false);
        $items = $line($enabled, 'status_enabled', $manageauthsurl)
            . $line($enabled && $admins, 'status_admins')
            . $line($enabled && $unlocked && !empty($roles), 'status_roles', $roles ? implode(', ', $roles) : '-')
            . $line($enabled && $unlocked && get_config('auth_lmslabs2fa', 'enablesso'), 'status_sso')
            . $line($unlocked, 'status_unlocked', (new moodle_url('/auth/lmslabs2fa/unlock.php'))->out(false));
        $statushtml = html_writer::div(html_writer::tag('ul', $items), 'auth-lmslabs2fa-status');
        $settings->add(new admin_setting_heading(
            'auth_lmslabs2fa/status',
            get_string('status_heading', 'auth_lmslabs2fa'),
            $statushtml . get_string('quickstart_desc', 'auth_lmslabs2fa', (object)[
                'manageauths' => $manageauthsurl,
                'unlock' => (new moodle_url('/auth/lmslabs2fa/unlock.php'))->out(false),
                'manage' => (new moodle_url('/auth/lmslabs2fa/manage.php'))->out(false),
            ])
        ));
    }

    // Check if Central Config plugin is installed (provides site-wide credentials).
    $centralconfiginstalled = file_exists($CFG->dirroot . '/local/aiconfig/version.php');

    // API Credentials heading.
    $settings->add(new admin_setting_heading(
        'auth_lmslabs2fa/apicredentials',
        get_string('apicredentials', 'auth_lmslabs2fa'),
        get_string('apicredentials_desc', 'auth_lmslabs2fa')
    ));

    // Site ID (fallback if Central Config not installed).
    $siteidsetting = new admin_setting_configtext(
        'auth_lmslabs2fa/siteid',
        get_string('siteid', 'auth_lmslabs2fa'),
        get_string('siteid_desc', 'auth_lmslabs2fa') . ($centralconfiginstalled ? ' ' . get_string(
            'centralconfig_fallback',
            'auth_lmslabs2fa'
        ) : ''),
        '',
        PARAM_TEXT
    );
    $siteidsetting->set_updatedcallback('\\auth_lmslabs2fa\\unlock_verifier::clear_cache');
    $settings->add($siteidsetting);

    // API Key (fallback if Central Config not installed).
    $apikeysetting = new admin_setting_configpasswordunmask(
        'auth_lmslabs2fa/apikey',
        get_string('apikey', 'auth_lmslabs2fa'),
        get_string('apikey_desc', 'auth_lmslabs2fa') . ($centralconfiginstalled ? ' ' . get_string(
            'centralconfig_fallback',
            'auth_lmslabs2fa'
        ) : ''),
        ''
    );
    $apikeysetting->set_updatedcallback('\\auth_lmslabs2fa\\unlock_verifier::clear_cache');
    $settings->add($apikeysetting);

    // SSO / OAuth2 Configuration
    // BUG-SSO-2 FIX: Added explicit section heading so SSO settings are
    // discoverable. Previously these fields appeared without any heading,
    // making the SSO feature invisible to administrators reviewing settings.
    $settings->add(new admin_setting_heading(
        'auth_lmslabs2fa/heading_sso_config',
        get_string('heading_sso_config', 'auth_lmslabs2fa'),
        get_string('heading_sso_config_desc', 'auth_lmslabs2fa')
    ));

    // SSO Enable/Disable.
    $settings->add(new admin_setting_configcheckbox(
        'auth_lmslabs2fa/enablesso',
        get_string('enablesso', 'auth_lmslabs2fa'),
        get_string('enablesso_desc', 'auth_lmslabs2fa'),
        0
    ));

    // OAuth2 Client ID.
    $settings->add(new admin_setting_configtext(
        'auth_lmslabs2fa/clientid',
        get_string('clientid', 'auth_lmslabs2fa'),
        get_string('clientid_desc', 'auth_lmslabs2fa'),
        ''
    ));

    // OAuth2 Client Secret.
    $settings->add(new admin_setting_configpasswordunmask(
        'auth_lmslabs2fa/clientsecret',
        get_string('clientsecret', 'auth_lmslabs2fa'),
        get_string('clientsecret_desc', 'auth_lmslabs2fa'),
        ''
    ));

    // Authorization URL.
    $settings->add(new admin_setting_configtext(
        'auth_lmslabs2fa/authurl',
        get_string('authurl', 'auth_lmslabs2fa'),
        get_string('authurl_desc', 'auth_lmslabs2fa'),
        ''
    ));

    // Token URL.
    $settings->add(new admin_setting_configtext(
        'auth_lmslabs2fa/tokenurl',
        get_string('tokenurl', 'auth_lmslabs2fa'),
        get_string('tokenurl_desc', 'auth_lmslabs2fa'),
        ''
    ));

    // User Info URL.
    $settings->add(new admin_setting_configtext(
        'auth_lmslabs2fa/userinfourl',
        get_string('userinfourl', 'auth_lmslabs2fa'),
        get_string('userinfourl_desc', 'auth_lmslabs2fa'),
        ''
    ));

    // Account matching rules.
    $settings->add(new admin_setting_configcheckbox(
        'auth_lmslabs2fa/sso_create_accounts',
        get_string('sso_create_accounts', 'auth_lmslabs2fa'),
        get_string('sso_create_accounts_desc', 'auth_lmslabs2fa'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'auth_lmslabs2fa/sso_trust_email',
        get_string('sso_trust_email', 'auth_lmslabs2fa'),
        get_string('sso_trust_email_desc', 'auth_lmslabs2fa'),
        0
    ));

    // Web service bypass.
    $settings->add(new admin_setting_heading(
        'auth_lmslabs2fa/heading_webservice',
        get_string('heading_webservice', 'auth_lmslabs2fa'),
        ''
    ));
    $settings->add(new admin_setting_configcheckbox(
        'auth_lmslabs2fa/bypass_webservice',
        get_string('bypass_webservice', 'auth_lmslabs2fa'),
        get_string('bypass_webservice_desc', 'auth_lmslabs2fa'),
        0
    ));

    // 2FA Role Enforcement
    $settings->add(new admin_setting_heading(
        'auth_lmslabs2fa/heading_2fa_roles',
        get_string('heading_2fa_roles', 'auth_lmslabs2fa'),
        get_string('heading_2fa_roles_desc', 'auth_lmslabs2fa')
    ));
    // Site Administrators are special in Moodle: managed via is_siteadmin(), not a role assignment.
    $settings->add(new admin_setting_configcheckbox(
        'auth_lmslabs2fa/enforce_admins',
        get_string('enforce_admins', 'auth_lmslabs2fa'),
        get_string('enforce_admins_desc', 'auth_lmslabs2fa'),
        1
    ));
    // Dynamic: one checkbox per Moodle role — covers ALL roles defined on this site.
    // Wrapped in try/catch so a DB or context issue never breaks the settings page.
    $rolenames2fa = [];
    if ($currentsection === 'authsettinglmslabs2fa') {
        try {
            $allroles2fa   = get_all_roles();
            $systemcontext = context_system::instance();
            $rolenames2fa  = role_fix_names($allroles2fa, $systemcontext, ROLENAME_BOTH);
        } catch (\Throwable $e) {
            // Role list unavailable — dynamic checkboxes will be skipped this load.
            debugging('auth_lmslabs2fa: could not load roles for settings page: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
    foreach ($rolenames2fa as $role) {
        $settings->add(new admin_setting_configcheckbox(
            'auth_lmslabs2fa/enforce_role_' . $role->shortname,
            $role->localname,
            get_string('enforce_role_desc', 'auth_lmslabs2fa', $role->localname),
            0
        ));
    }

    // SSO Role Access.
    $settings->add(new admin_setting_heading(
        'auth_lmslabs2fa/heading_sso_roles',
        get_string('heading_sso_roles', 'auth_lmslabs2fa'),
        get_string('heading_sso_roles_desc', 'auth_lmslabs2fa')
    ));
    // Site Administrators.
    $settings->add(new admin_setting_configcheckbox(
        'auth_lmslabs2fa/sso_allow_admins',
        get_string('sso_allow_admins', 'auth_lmslabs2fa'),
        get_string('sso_allow_admins_desc', 'auth_lmslabs2fa'),
        1
    ));
    // Dynamic: one checkbox per Moodle role (reuse $rolenames2fa fetched above).
    foreach ($rolenames2fa as $role) {
        $settings->add(new admin_setting_configcheckbox(
            'auth_lmslabs2fa/sso_allow_role_' . $role->shortname,
            $role->localname,
            get_string('sso_allow_role_desc', 'auth_lmslabs2fa', $role->localname),
            0
        ));
    }
}
