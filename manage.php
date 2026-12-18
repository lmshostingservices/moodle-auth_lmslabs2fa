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
 * Site administrators: reset a user's authenticator.
 *
 * After a reset the user sets up a new authenticator app at their next sign-in.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2026 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
admin_externalpage_setup('auth_lmslabs2fa_manage');

$query = trim(optional_param('q', '', PARAM_NOTAGS));
$resetid = optional_param('reset', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
$url = new moodle_url('/auth/lmslabs2fa/manage.php', $query !== '' ? ['q' => $query] : []);

if ($resetid) {
    $target = $DB->get_record('user', ['id' => $resetid, 'deleted' => 0], '*', MUST_EXIST);
    if ($confirm && confirm_sesskey()) {
        $DB->delete_records('auth_lmslabs2fa', ['userid' => $target->id]);
        if ((int)$target->id === (int)$USER->id) {
            unset($SESSION->lmslabs2fa_verified);
        }
        redirect(
            $url,
            get_string('manage_resetdone', 'auth_lmslabs2fa', fullname($target)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    $yes = new single_button(
        new moodle_url($url, ['reset' => $target->id, 'confirm' => 1, 'sesskey' => sesskey()]),
        get_string('manage_reset', 'auth_lmslabs2fa'),
        'post'
    );
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('manage_resetconfirm', 'auth_lmslabs2fa', fullname($target)), $yes, $url);
    echo $OUTPUT->footer();
    die();
}

$rows = [];
$params = [];
$where = '';
if ($query !== '') {
    $where = ' AND (' . $DB->sql_like('u.username', ':q1', false) . ' OR ' . $DB->sql_like('u.email', ':q2', false)
        . ' OR ' . $DB->sql_like($DB->sql_fullname('u.firstname', 'u.lastname'), ':q3', false) . ')';
    $like = '%' . $DB->sql_like_escape($query) . '%';
    $params = ['q1' => $like, 'q2' => $like, 'q3' => $like];
}
$userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
$sql = "SELECT a.id AS recordid, a.confirmed, a.lockuntil, a.timecreated, u.id, u.username, u.email, $userfields
          FROM {auth_lmslabs2fa} a
          JOIN {user} u ON u.id = a.userid
         WHERE u.deleted = 0$where
      ORDER BY u.lastname, u.firstname, u.id";
$total = $DB->count_records_sql("SELECT COUNT(1) FROM {auth_lmslabs2fa} a JOIN {user} u ON u.id = a.userid
                                   WHERE u.deleted = 0$where", $params);
foreach ($DB->get_records_sql($sql, $params, 0, 100) as $row) {
    if (!empty($row->lockuntil) && $row->lockuntil > time()) {
        $status = get_string('manage_status_locked', 'auth_lmslabs2fa');
    } else {
        $status = get_string($row->confirmed ? 'manage_status_active' : 'manage_status_pending', 'auth_lmslabs2fa');
    }
    $rows[] = [
        'name' => fullname($row),
        'username' => $row->username,
        'email' => $row->email,
        'status' => $status,
        'since' => userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        'reseturl' => (new moodle_url($url, ['reset' => $row->id]))->out(false),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manage_title', 'auth_lmslabs2fa'));
echo $OUTPUT->render_from_template('auth_lmslabs2fa/manage', [
    'actionurl' => (new moodle_url('/auth/lmslabs2fa/manage.php'))->out(false),
    'query' => $query,
    'rows' => $rows,
    'hasrows' => !empty($rows),
    'more' => $total > count($rows),
    'total' => $total,
]);
echo $OUTPUT->footer();
