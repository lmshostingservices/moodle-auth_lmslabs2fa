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
 * Upgrade steps for auth_lmslabs2fa.
 *
 * @package    auth_lmslabs2fa
 * @copyright  2026 LMS Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade auth_lmslabs2fa.
 *
 * @param int $oldversion The version being upgraded from.
 * @return bool
 */
function xmldb_auth_lmslabs2fa_upgrade($oldversion) {
    if ($oldversion < 2026121801) {
        // Authenticator secrets were only base64 encoded: encrypt them with \core\encryption.
        \auth_lmslabs2fa\secret_store::encrypt_legacy_secrets();

        // Activation is now confirmed by an administrator and remembered; the old cached
        // check (and its automatic credit spend) is gone.
        unset_config('unlockstate', 'auth_lmslabs2fa');

        upgrade_plugin_savepoint(true, 2026121801, 'auth', 'lmslabs2fa');
    }

    return true;
}
