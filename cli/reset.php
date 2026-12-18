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
// require_login() is not used: this is a command-line script for server administrators.

/**
 * Command line: reset a user's authenticator (for example a locked-out administrator).
 *
 * Usage: php auth/lmslabs2fa/cli/reset.php --username=admin
 *
 * @package   auth_lmslabs2fa
 * @copyright 2026 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(['username' => '', 'help' => false], ['u' => 'username', 'h' => 'help']);

if ($options['help'] || $options['username'] === '') {
    cli_writeln(get_string('cli_reset_help', 'auth_lmslabs2fa'));
    exit($options['help'] ? 0 : 1);
}

$user = $DB->get_record('user', [
    'username' => core_text::strtolower($options['username']),
    'mnethostid' => $CFG->mnet_localhost_id,
    'deleted' => 0,
]);
if (!$user) {
    cli_error(get_string('cli_reset_nouser', 'auth_lmslabs2fa', $options['username']));
}

$DB->delete_records('auth_lmslabs2fa', ['userid' => $user->id]);
cli_writeln(get_string('cli_reset_done', 'auth_lmslabs2fa', $user->username));
exit(0);
