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
 * Privacy API implementation for auth_simple2fa.
 *
 * @package    auth_simple2fa
 * @copyright  2025 CB Plugins
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_simple2fa\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\context;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_user_data_provider,
    \core_privacy\local\request\core_userlist_provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('auth_simple2fa', [
            'userid'         => 'privacy:metadata:auth_simple2fa:userid',
            'secret'         => 'privacy:metadata:auth_simple2fa:secret',
            'confirmed'      => 'privacy:metadata:auth_simple2fa:confirmed',
            'timecreated'    => 'privacy:metadata:auth_simple2fa:timecreated',
            'lastcodetime'   => 'privacy:metadata:auth_simple2fa:lastcodetime',
            'failedattempts' => 'privacy:metadata:auth_simple2fa:failedattempts',
            'lockuntil'      => 'privacy:metadata:auth_simple2fa:lockuntil',
        ], 'privacy:metadata:auth_simple2fa');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {auth_simple2fa} a
                  JOIN {context} ctx ON ctx.instanceid = a.userid AND ctx.contextlevel = :contextlevel
                 WHERE a.userid = :userid";
        $contextlist->add_from_sql($sql, ['contextlevel' => CONTEXT_USER, 'userid' => $userid]);
        return $contextlist;
    }

    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_user) {
            return;
        }
        $userlist->add_from_sql('userid', "SELECT userid FROM {auth_simple2fa} WHERE userid = ?",
            [$context->instanceid]);
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        if (!$record = $DB->get_record('auth_simple2fa', ['userid' => $userid])) {
            return;
        }
        $data = (object)[
            'confirmed'      => transform::yesno($record->confirmed),
            'timecreated'    => transform::datetime($record->timecreated),
            'failedattempts' => $record->failedattempts,
            'lockuntil'      => $record->lockuntil ? transform::datetime($record->lockuntil) : '-',
        ];
        writer::with_context(\context_user::instance($userid))
            ->export_data([get_string('pluginname', 'auth_simple2fa')], $data);
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if (!$context instanceof \context_user) {
            return;
        }
        $DB->delete_records('auth_simple2fa', ['userid' => $context->instanceid]);
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $DB->delete_records('auth_simple2fa', ['userid' => $contextlist->get_user()->id]);
    }

    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_user) {
            return;
        }
        $DB->delete_records('auth_simple2fa', ['userid' => $context->instanceid]);
    }
}
