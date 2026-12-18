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
 * Install steps for auth_lmslabs2fa.
 *
 * @package    auth_lmslabs2fa
 * @copyright  2026 LMS Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Carry settings and enrolled authenticators over from auth_simple2fa.
 *
 * LMS Labs Two-Factor Login was called auth_simple2fa before version 2.0.0.
 * On a site that still has the old plugin, this copies its settings and every
 * user's authenticator secret, switches enabled authentication from the old
 * plugin to this one, and turns the old plugin's enforcement off so users are
 * not asked for a code twice. The old plugin can then be uninstalled.
 *
 * @return bool
 */
function xmldb_auth_lmslabs2fa_install() {
    global $DB, $CFG;

    $dbman = $DB->get_manager();
    $oldconfig = (array) get_config('auth_simple2fa');
    unset($oldconfig['version']);

    foreach ($oldconfig as $name => $value) {
        set_config($name, $value, 'auth_lmslabs2fa');
    }

    if ($dbman->table_exists('auth_simple2fa')) {
        $records = $DB->get_recordset('auth_simple2fa');
        foreach ($records as $record) {
            unset($record->id);
            if (!$DB->record_exists('auth_lmslabs2fa', ['userid' => $record->userid])) {
                $DB->insert_record('auth_lmslabs2fa', $record);
            }
        }
        $records->close();
        // Copied secrets were stored base64 encoded: encrypt them.
        \auth_lmslabs2fa\secret_store::encrypt_legacy_secrets();
    }

    // Users set to the old authentication method move to this one.
    $DB->set_field('user', 'auth', 'lmslabs2fa', ['auth' => 'simple2fa']);

    // Swap the old plugin for this one in the enabled authentication list.
    if (!empty($CFG->auth)) {
        $enabled = explode(',', $CFG->auth);
        $position = array_search('simple2fa', $enabled);
        if ($position !== false) {
            $enabled[$position] = 'lmslabs2fa';
            set_config('auth', implode(',', array_unique($enabled)));
        }
    }

    // The old plugin's page hook still runs while it is installed, so switch its
    // enforcement and SSO off. Its own settings are otherwise left untouched.
    foreach (array_keys($oldconfig) as $name) {
        if ($name === 'enablesso' || strpos($name, 'enforce_') === 0 || strpos($name, 'sso_allow_') === 0) {
            set_config($name, 0, 'auth_simple2fa');
        }
    }

    return true;
}
