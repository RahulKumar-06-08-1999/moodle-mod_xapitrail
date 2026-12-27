<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Group-aware learner progress report and CSV export.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$download = optional_param('download', false, PARAM_BOOL);
$page = max(0, optional_param('page', 0, PARAM_INT));
[$course, $cm] = get_course_and_cm_from_cmid($id, 'xapitrail');
require_login($course, false, $cm);
$context = context_module::instance($id);
require_capability('mod/xapitrail:viewreport', $context);
$url = new moodle_url('/mod/xapitrail/report.php', ['id' => $id]);
$PAGE->set_url($url);
$title = get_string('report', 'xapitrail');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname));
$group = groups_get_activity_group($cm, true) ?: 0;
$restricted = groups_get_activity_groupmode($cm) == SEPARATEGROUPS &&
    !has_capability('moodle/site:accessallgroups', $context);
$allowed = groups_get_activity_allowed_groups($cm);
[$enrolled, $params] = get_enrolled_sql($context, 'moodle/course:isincompletionreports', $group, true);
$names = \core_user\fields::for_name()->get_sql('u')->selects;
$from = " FROM {user} u JOIN ($enrolled) e ON e.id = u.id
     LEFT JOIN {xapitrail_attempt} a ON a.userid = u.id AND a.trailid = :trail";
$params['trail'] = $cm->instance;
if ($restricted && (!$group || !isset($allowed[$group]))) {
    $from .= ' WHERE 1 = 0';
}
$sql = "SELECT u.id $names, a.id AS attemptid, a.completed, a.passed, a.score, a.timemodified" . $from .
    ' ORDER BY u.lastname, u.firstname, u.id';
$head = [get_string('fullname'), get_string('status'), get_string('score', 'xapitrail'), get_string('lastactivity', 'xapitrail')];
$formatrow = static function($row) {
    return [fullname($row), $row->attemptid ? \mod_xapitrail\local\progress::status($row) : get_string('notstarted', 'xapitrail'),
        $row->score === null ? '' : format_float($row->score, 1), $row->timemodified ? userdate($row->timemodified) : ''];
};
if ($download) {
    require_sesskey();
    $rows = $DB->get_recordset_sql($sql, $params);
    try {
        \core\dataformat::download_data('xapi-trail', 'csv', $head, $rows, static function($row) use ($formatrow) {
            return array_map(static function($value) {
                return preg_match('/^\s*[=+\-@\t\r]/u', $value) ? "'" . $value : $value;
            }, $formatrow($row));
        });
    } finally {
        $rows->close();
    }
    exit;
}
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
groups_print_activity_menu($cm, $url);
$table = new html_table();
$table->head = $head;
foreach ($DB->get_records_sql($sql, $params, $page * 50, 50) as $row) {
    $table->data[] = array_map('s', $formatrow($row));
}
echo html_writer::table($table);
echo $OUTPUT->paging_bar($DB->count_records_sql('SELECT COUNT(1)' . $from, $params), $page, 50, $url);
echo $OUTPUT->single_button(new moodle_url($url, ['download' => 1]), get_string('downloadcsv', 'xapitrail'), 'post');
echo $OUTPUT->footer();
