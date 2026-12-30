<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Learner overview and course package launch action.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'xapitrail');
require_login($course, false, $cm);
$context = context_module::instance($id);
require_capability('mod/xapitrail:view', $context);
$trail = $DB->get_record('xapitrail', ['id' => $cm->instance], '*', MUST_EXIST);
$PAGE->set_url('/mod/xapitrail/view.php', ['id' => $id]);
$PAGE->set_title(format_string($trail->name));
$PAGE->set_heading(format_string($course->fullname));
$attempt = $DB->get_record('xapitrail_attempt', ['trailid' => $trail->id, 'userid' => $USER->id]) ?: null;
$snapshot = \mod_xapitrail\local\evidence::snapshot($attempt);
$author = has_capability('mod/xapitrail:addinstance', context_course::instance($course->id));
if (optional_param('testsummary', false, PARAM_BOOL)) {
    require_capability('mod/xapitrail:addinstance', context_course::instance($course->id));
    require_sesskey();
    $summary = ['pluginversion' => get_config('mod_xapitrail', 'version'), 'moodlebranch' => $CFG->branch,
        'signals' => $snapshot];
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="xapi-trail-test.json"');
    header('Cache-Control: no-store');
    echo json_encode($summary, JSON_PRETTY_PRINT) . "\n";
    exit;
}
$event = \mod_xapitrail\event\course_module_viewed::create(['objectid' => $trail->id, 'context' => $context]);
$event->trigger();
(new completion_info($course))->set_module_viewed($cm);
echo $OUTPUT->header();
if ($attempt) {
    echo html_writer::tag('p', get_string('yourstatus', 'xapitrail', \mod_xapitrail\local\progress::status($attempt)));
    if ($attempt->score !== null) {
        echo html_writer::tag('p', get_string('yourscore', 'xapitrail', format_float($attempt->score, 1)));
    }
    if ($attempt->durationsecs !== null) {
        echo html_writer::tag('p', get_string('yourduration', 'xapitrail', (int) $attempt->durationsecs));
    }
}
echo $OUTPUT->single_button(new moodle_url('/mod/xapitrail/launch.php', ['id' => $id]),
    get_string($attempt ? 'resume' : 'launch', 'xapitrail'), 'post');
echo \mod_xapitrail\local\evidence::render($snapshot);
if ($author) {
    echo html_writer::tag('p', html_writer::link(new moodle_url('/mod/xapitrail/check.php', ['course' => $course->id]),
        get_string('checkpackage', 'xapitrail')));
    echo $OUTPUT->single_button(new moodle_url($PAGE->url, ['testsummary' => 1]),
        get_string('downloadtestsummary', 'xapitrail'), 'post');
}
if (has_capability('mod/xapitrail:viewreport', $context)) {
    echo html_writer::link(new moodle_url('/mod/xapitrail/report.php', ['id' => $id]), get_string('report', 'xapitrail'));
}
echo html_writer::tag('p', html_writer::link(new moodle_url('/mod/xapitrail/faq.php', ['course' => $course->id]),
    get_string('guide', 'xapitrail')));
echo $OUTPUT->footer();
