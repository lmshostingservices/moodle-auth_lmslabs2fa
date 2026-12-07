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
 * auth_simple2fa file.
 *
 * @package    auth_simple2fa
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Xmldb auth simple2fa upgrade.
 *
 * @param mixed $oldversion
 */
function xmldb_auth_simple2fa_upgrade($oldversion) {
    if ($oldversion < 2026072300) {
        upgrade_plugin_savepoint(true, 2026072300, 'auth', 'simple2fa');
    }
    if ($oldversion < 2026090801) {
        // No schema change: advance the installed version for the web-service
        // request handling fix.
        upgrade_plugin_savepoint(true, 2026090801, 'auth', 'simple2fa');
    }
    if ($oldversion < 2026090802) {
        // No schema change: clean Marketplace rebuild.
        upgrade_plugin_savepoint(true, 2026090802, 'auth', 'simple2fa');
    }
    return true;
}
