<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Inspect a package before adding a course activity.
 *
 * @package    mod_xapitrail
 * @copyright  2026 Rahul Kumar and xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
$id = required_param('course', PARAM_INT);
$course = get_course($id);
require_login($course);
$context = context_course::instance($id);
require_capability('mod/xapitrail:addinstance', $context);
if (optional_param('sample', false, PARAM_BOOL)) {
    require_once($CFG->libdir . '/filelib.php');
    $files = [];
    foreach (['tincan.xml', 'index.html', 'lesson.js'] as $name) {
        $files[$name] = __DIR__ . '/examples/handover/' . $name;
    }
    $zip = make_request_directory() . '/shift-handover.zip';
    if (!get_file_packer('application/zip')->archive_to_pathname($files, $zip)) {
        throw new moodle_exception('sampleunavailable', 'xapitrail');
    }
    send_temp_file($zip, 'shift-handover.zip');
}
$url = new moodle_url('/mod/xapitrail/check.php', ['course' => $id]);
$title = get_string('checkpackage', 'xapitrail');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname));
$form = new \mod_xapitrail\form\package_check($url);
$info = null;
$error = null;
if ($data = $form->get_data()) {
    require_sesskey();
    try {
        $zip = \mod_xapitrail\local\draft::open((int) $data->package);
        try {
            $info = \mod_xapitrail\local\package::inspect($zip);
        } finally {
            $zip->close();
        }
    } catch (moodle_exception $e) {
        $error = $e->getMessage();
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string('checkpurpose', 'xapitrail'));
echo html_writer::tag('p', html_writer::link(new moodle_url($url, ['sample' => 1]), get_string('downloadsample', 'xapitrail')));
if ($error !== null) {
    echo $OUTPUT->notification($error, 'error');
} else if ($info !== null) {
    echo $OUTPUT->notification(get_string('checkpassed', 'xapitrail'), 'success');
    $table = new html_table();
    foreach (['manifest' => $info['manifest'], 'launchfile' => $info['launchpath'], 'rootiri' => $info['activityiri'],
            'filecount' => count($info['paths']), 'expandedsize' => display_size($info['expandedbytes'])] as $key => $value) {
        $table->data[] = [get_string($key, 'xapitrail'), s((string) $value)];
    }
    echo html_writer::table($table);
    echo html_writer::tag('p', get_string('checknext', 'xapitrail'));
}
$form->display();
echo html_writer::tag('p', html_writer::link(new moodle_url('/mod/xapitrail/faq.php', ['course' => $course->id]),
    get_string('guide', 'xapitrail')));
echo $OUTPUT->footer();
