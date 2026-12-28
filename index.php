<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * List the course's visible xAPI Trail activities.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_course_login($course);
$PAGE->set_url('/mod/xapitrail/index.php', ['id' => $id]);
$PAGE->set_pagelayout('incourse');
$title = get_string('modulenameplural', 'xapitrail');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if (has_capability('mod/xapitrail:addinstance', context_course::instance($course->id))) {
    echo html_writer::tag('p', html_writer::link(new moodle_url('/mod/xapitrail/check.php', ['course' => $course->id]),
        get_string('checkpackage', 'xapitrail')));
}
$items = [];
foreach (get_fast_modinfo($course)->get_instances_of('xapitrail') as $cm) {
    if ($cm->uservisible) {
        $items[] = html_writer::link($cm->url, $cm->get_formatted_name());
    }
}
echo $items ? html_writer::alist($items) : $OUTPUT->notification(get_string('noneavailable', 'xapitrail'), 'info');
echo $OUTPUT->footer();
