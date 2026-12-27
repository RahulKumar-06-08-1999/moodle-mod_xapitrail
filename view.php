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
$event = \mod_xapitrail\event\course_module_viewed::create(['objectid' => $trail->id, 'context' => $context]);
$event->trigger();
(new completion_info($course))->set_module_viewed($cm);
$attempt = $DB->get_record('xapitrail_attempt', ['trailid' => $trail->id, 'userid' => $USER->id]);
echo $OUTPUT->header();
if (trim(strip_tags($trail->intro ?? '')) !== '' || str_contains($trail->intro ?? '', '<')) {
    echo $OUTPUT->box(format_module_intro('xapitrail', $trail, $id), 'generalbox');
}
if ($attempt) {
    echo html_writer::tag('p', get_string('yourstatus', 'xapitrail', \mod_xapitrail\local\progress::status($attempt)));
    if ($attempt->score !== null) {
        echo html_writer::tag('p', get_string('yourscore', 'xapitrail', format_float($attempt->score, 1)));
    }
}
echo $OUTPUT->single_button(new moodle_url('/mod/xapitrail/launch.php', ['id' => $id]),
    get_string($attempt ? 'resume' : 'launch', 'xapitrail'), 'post');
if (has_capability('mod/xapitrail:viewreport', $context)) {
    echo html_writer::link(new moodle_url('/mod/xapitrail/report.php', ['id' => $id]), get_string('report', 'xapitrail'));
}
echo $OUTPUT->footer();
