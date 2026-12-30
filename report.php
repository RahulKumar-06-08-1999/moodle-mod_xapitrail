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
$status = optional_param('status', 'all', PARAM_ALPHA);
$filters = ['all' => '', 'notstarted' => 'a.id IS NULL',
    'inprogress' => 'a.id IS NOT NULL AND a.passed = 0 AND a.completed = 0',
    'completed' => 'a.passed = 0 AND a.completed = 1', 'passed' => 'a.passed = 1'];
if (!array_key_exists($status, $filters)) {
    $status = 'all';
}
$url = new moodle_url('/mod/xapitrail/report.php', ['id' => $id, 'status' => $status]);
$search = trim(optional_param('search', '', PARAM_TEXT));
if ($search !== '') {
    $url->param('search', $search);
}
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
$from .= ($restricted && (!$group || !isset($allowed[$group]))) ? ' WHERE 1 = 0' : ' WHERE 1 = 1';
if ($search !== '') {
    $fullname = $DB->sql_fullname('u.firstname', 'u.lastname');
    $from .= ' AND ' . $DB->sql_like($fullname, ':learnername', false);
    $params['learnername'] = '%' . $DB->sql_like_escape($search) . '%';
}
$scope = $from;
if ($filters[$status] !== '') {
    $from .= ' AND ' . $filters[$status];
}
$sql = "SELECT u.id $names, a.id AS attemptid, a.completed, a.passed, a.score, a.durationsecs, a.timemodified" . $from .
    ' ORDER BY u.lastname, u.firstname, u.id';
$head = [get_string('fullname'), get_string('status'), get_string('score', 'xapitrail'),
    get_string('durationsecs', 'xapitrail'), get_string('lastactivity', 'xapitrail')];
$formatrow = static function($row) {
    return [fullname($row), $row->attemptid ? \mod_xapitrail\local\progress::status($row) : get_string('notstarted', 'xapitrail'),
        $row->score === null ? '' : format_float($row->score, 1), $row->durationsecs ?? '',
        $row->timemodified ? userdate($row->timemodified) : ''];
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
$url->param('group', $group);
$label = get_string('findlearner', 'xapitrail');
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $url->out_omit_querystring(),
    'role' => 'search', 'aria-label' => $label, 'class' => 'mb-3']);
echo html_writer::input_hidden_params($url, ['search']);
echo html_writer::label($label, 'xapitrail-search');
echo html_writer::empty_tag('input', ['type' => 'search', 'class' => 'form-control mb-2', 'name' => 'search',
    'id' => 'xapitrail-search', 'value' => $search]);
echo html_writer::tag('button', get_string('search'), ['type' => 'submit', 'class' => 'btn btn-secondary']);
if ($search !== '') {
    $clear = new moodle_url($url);
    $clear->remove_params('search');
    echo ' ' . html_writer::link($clear, get_string('clearsearch', 'xapitrail'));
}
echo html_writer::end_tag('form');
// Count only matching learners in the permitted roster, including those without a registration.
$counts = ['all' => 0, 'notstarted' => 0, 'inprogress' => 0, 'completed' => 0, 'passed' => 0];
$stage = 'CASE WHEN a.id IS NULL THEN 0 WHEN a.passed = 1 THEN 3 WHEN a.completed = 1 THEN 2 ELSE 1 END';
$stages = ['notstarted', 'inprogress', 'completed', 'passed'];
foreach ($DB->get_records_sql("SELECT $stage AS stage, COUNT(1) AS total" . $scope . " GROUP BY $stage", $params) as $record) {
    $counts[$stages[$record->stage]] = (int) $record->total;
    $counts['all'] += (int) $record->total;
}
$links = [];
foreach ($counts as $key => $count) {
    $label = ($key === 'all' ? get_string('all') : get_string($key, 'xapitrail')) . ' (' . $count . ')';
    $links[] = html_writer::link(new moodle_url($url, ['status' => $key]), s($label),
        $key === $status ? ['aria-current' => 'page'] : []);
}
echo html_writer::tag('nav', html_writer::alist($links), ['aria-label' => get_string('filterstatus', 'xapitrail')]);
if ($counts[$status]) {
    // The same group, name and outcome constraints apply to every summary and export.
    $metrics = $DB->get_record_sql("SELECT COUNT(1) AS total,
        SUM(CASE WHEN a.completed = 1 OR a.passed = 1 THEN 1 ELSE 0 END) AS finished,
        COUNT(a.score) AS scored, AVG(a.score) AS meanscore,
        COUNT(a.durationsecs) AS timed, AVG(a.durationsecs) AS meantime" . $from, $params);
    if ($metrics->total) {
        $metrics->rate = format_float($metrics->finished * 100 / $metrics->total, 1);
        $numbers = ['finishedrate' => get_string('finishedvalue', 'xapitrail', $metrics)];
        foreach (['meanscore' => 'scored', 'meantime' => 'timed'] as $metric => $denominator) {
            $count = $metrics->{$denominator};
            if (!$count) {
                $numbers[$metric] = get_string('unreported', 'xapitrail');
                continue;
            }
            $value = $metric === 'meanscore' ? format_float((float) $metrics->$metric, 1) . '%'
                : format_time((int) round($metrics->$metric));
            if ($metric === 'meantime' && (int) round($metrics->$metric) === 0) {
                $value = get_string('zeroseconds', 'xapitrail');
            }
            $numbers[$metric] = get_string('measuredvalue', 'xapitrail', (object) [
                'value' => $value, 'count' => $count, 'total' => $metrics->total,
            ]);
        }
        $items = '';
        foreach ($numbers as $label => $value) {
            $items .= html_writer::tag('div', html_writer::tag('dt', get_string($label, 'xapitrail')) .
                html_writer::tag('dd', s($value)), ['class' => 'col-md-4']);
        }
        echo $OUTPUT->heading(get_string('reportoverview', 'xapitrail'), 3);
        echo html_writer::tag('dl', $items, ['class' => 'row xapitrail-overview']);
        echo html_writer::tag('p', get_string('durationhelp', 'xapitrail'), ['class' => 'small']);
    }
}
$learnerid = optional_param('learnerid', 0, PARAM_INT);
if ($learnerid) {
    $member = $DB->get_record_sql("SELECT u.id $names, a.id AS attemptid" . $from . ' AND u.id = :member',
        $params + ['member' => $learnerid]);
    if ($member) {
        $attempt = $member->attemptid ? $DB->get_record('xapitrail_attempt', ['id' => $member->attemptid], '*', MUST_EXIST) : null;
        echo $OUTPUT->heading(s(fullname($member)), 3);
        echo \mod_xapitrail\local\evidence::render(\mod_xapitrail\local\evidence::snapshot($attempt));
    } else {
        echo $OUTPUT->notification(get_string('outsideview', 'xapitrail'), 'info');
    }
}
$table = new html_table();
$table->head = $head;
$page = min($page, max(0, (int) ceil($counts[$status] / 50) - 1));
foreach ($DB->get_records_sql($sql, $params, $page * 50, 50) as $row) {
    $cells = array_map('s', $formatrow($row));
    $cells[0] = html_writer::link(new moodle_url($url, ['learnerid' => $row->id, 'page' => $page]), $cells[0]);
    $table->data[] = $cells;
}
if ($table->data) {
    echo html_writer::table($table);
} else {
    echo html_writer::tag('p', get_string($search === '' ? 'emptyreport' : 'emptysearch', 'xapitrail'));
}
echo $OUTPUT->paging_bar($counts[$status], $page, 50, $url);
echo $OUTPUT->single_button(new moodle_url($url, ['download' => 1]), get_string('downloadcsv', 'xapitrail'), 'post');
echo $OUTPUT->footer();
