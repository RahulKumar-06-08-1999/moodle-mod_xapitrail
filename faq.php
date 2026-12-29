<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Answer common learner, trainer and course author questions.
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
$PAGE->set_context($context);
$PAGE->set_url('/mod/xapitrail/faq.php', ['course' => $id]);
$PAGE->set_pagelayout('incourse');
$title = get_string('guide', 'xapitrail');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string('guideintro', 'xapitrail'));
foreach (['first', 'launch', 'checkpoint', 'score', 'formats', 'vendor', 'privacy', 'reports', 'complete',
        'update', 'lrs', 'diagnostic'] as $topic) {
    echo html_writer::tag('details', html_writer::tag('summary', get_string('guide' . $topic . 'q', 'xapitrail'))
        . html_writer::tag('p', get_string('guide' . $topic . 'a', 'xapitrail')));
}
echo $OUTPUT->footer();
