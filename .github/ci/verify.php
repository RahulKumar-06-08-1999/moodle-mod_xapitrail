<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Verify completion, course duplication and privacy erasure inside the disposable acceptance site.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true' || !getenv('TRAIL_WEBROOT')) {
    exit(1);
}
define('CLI_SCRIPT', true);
require getenv('TRAIL_WEBROOT') . '/config.php';
if ($CFG->wwwroot !== 'http://127.0.0.1:8000' || $CFG->dataroot !== getenv('RUNNER_TEMP') . '/traildata') {
    exit(1);
}
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/completionlib.php');
\core\session\manager::set_user(get_admin());
$cmid = (int) trim(file_get_contents(getenv('RUNNER_TEMP') . '/activity-id'));
[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'xapitrail');
$learner = $DB->get_record('user', ['username' => 'learner'], '*', MUST_EXIST);
$attempt = $DB->get_record('xapitrail_attempt', ['trailid' => $cm->instance, 'userid' => $learner->id], '*', MUST_EXIST);
$check = static function(bool $condition, string $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$check((new completion_info($course))->get_data($cm, false, $learner->id)->completionstate == COMPLETION_COMPLETE,
    'Moodle course completion rule did not receive the package result.');
foreach (['imsmanifest.xml' => 'checkims', 'cmi5.xml' => 'checkcmi5', 'notes.txt' => 'checkmissingmanifest',
        'tincan.xml' => 'checkmanifestxml'] as $filename => $code) {
    $path = make_request_directory() . '/format.zip';
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE);
    $zip->addFromString($filename, 'sample');
    $zip->addFromString('index.html', '<p>Training</p>');
    $zip->close();
    $zip->open($path);
    try {
        \mod_xapitrail\local\package::inspect($zip);
        throw new RuntimeException('Expected a package format message.');
    } catch (moodle_exception $e) {
        $check($e->errorcode === $code, 'Unexpected package format message.');
    } finally {
        $zip->close();
    }
}
$evidence = \mod_xapitrail\local\evidence::snapshot($attempt);
foreach (['PT0S' => 0, 'PT1H2M3.6S' => 3724, 'P1DT2H' => 93600, 'P1M' => null, 'PT' => null,
        'PT-1S' => null, 'P99999999D' => null, 'P1DT' => null] as $duration => $expected) {
    $check(\mod_xapitrail\local\statements::duration_seconds($duration) === $expected, 'Invalid duration handling.');
}
$check($attempt->durationsecs === null, 'Missing duration was replaced by a value.');
if (getenv('TRAIL_INSTALL') === 'upgrade') {
    $prior = $DB->get_field('xapitrail_attempt', 'timemodified',
        ['trailid' => $cm->instance, 'userid' => get_admin()->id], MUST_EXIST);
    $check((int) $prior === 200, 'The historical checkpoint did not update the report timestamp.');
}
$where = ['id' => $attempt->id];
$DB->set_field('xapitrail_attempt', 'timemodified', 100, $where);
\mod_xapitrail\local\state::request('PUT', $attempt, 'urn:example:practice', 'place', 'page 2', 'text/plain');
$check((int) $DB->get_field('xapitrail_attempt', 'timemodified', $where) > 100, 'Saving did not update last activity.');
$DB->set_field('xapitrail_attempt', 'timemodified', 100, $where);
\mod_xapitrail\local\state::request('GET', $attempt, 'urn:example:practice', 'place', '', '');
$check((int) $DB->get_field('xapitrail_attempt', 'timemodified', $where) === 100, 'Reading updated last activity.');
\mod_xapitrail\local\state::request('DELETE', $attempt, 'urn:example:practice', 'place', '', '');
$check((int) $DB->get_field('xapitrail_attempt', 'timemodified', $where) > 100, 'Deleting a checkpoint was missed.');
$DB->set_field('xapitrail_attempt', 'timemodified', 100, $where);
$reopened = \mod_xapitrail\local\progress::launch($cm->instance, $learner->id);
$check($reopened->id == $attempt->id && $reopened->timemodified > 100, 'Reopening should update the same registration.');
$check($evidence['reason'] === 'passed' && $evidence['acceptedstatements'] == 1 && $evidence['storedstates'] == 1 &&
    $evidence['scorepercent'] === 100.0, 'Recorded evidence did not match the learner journey.');
$zero = clone $attempt;
$zero->passed = 0;
$zero->completed = 0;
$zero->score = 0;
$result = \mod_xapitrail\local\evidence::snapshot($zero);
$check($result['scorepercent'] === 0.0 && $result['reason'] === 'pending', 'A zero score must remain visible.');
$copy = duplicate_module($course, $cm);
$check($copy && $copy->instance != $cm->instance, 'Course duplication failed.');
$copycontext = context_module::instance($copy->id);
$check(get_file_storage()->file_exists($copycontext->id, 'mod_xapitrail', 'content', 0, '/', 'index.html'),
    'The duplicated activity lost its entry point.');
$check(!$DB->record_exists('xapitrail_attempt', ['trailid' => $copy->instance]), 'Course duplication included learner history.');
$context = context_module::instance($cmid);
$contexts = \mod_xapitrail\privacy\provider::get_contexts_for_userid($learner->id);
$check(in_array($context->id, $contexts->get_contextids()), 'Privacy context lookup missed the learner.');
$list = new \core_privacy\local\request\approved_userlist($context, 'mod_xapitrail', [$learner->id]);
\mod_xapitrail\privacy\provider::delete_data_for_users($list);
$check(!$DB->record_exists('xapitrail_attempt', ['id' => $attempt->id]), 'Privacy erasure left an attempt.');
foreach (['xapitrail_receipt', 'xapitrail_state'] as $table) {
    $check(!$DB->record_exists($table, ['attemptid' => $attempt->id]), 'Privacy erasure left a dependent record.');
}
echo "Completion, duplication and learner erasure passed.\n";

// The independent upload still has a statement receipt and checkpoint after the first activity's privacy test.
$external = $DB->get_field('xapitrail', 'id', ['course' => $course->id, 'name' => 'Independent course'], MUST_EXIST);
$where = ['trailid' => $external, 'userid' => $learner->id];
$saved = $DB->get_record('xapitrail_attempt', $where, '*', MUST_EXIST);
foreach (['xapitrail_receipt', 'xapitrail_state'] as $table) {
    $check($DB->record_exists($table, ['attemptid' => $saved->id]), 'Missing reset fixture in ' . $table);
}
reset_course_userdata((object) ['id' => $course->id, 'reset_xapitrail' => 0]);
$check($DB->record_exists('xapitrail_attempt', ['id' => $saved->id]), 'Reset discarded progress without consent.');
$othercourse = create_course((object) ['category' => $course->category, 'fullname' => 'Other course', 'shortname' => 'other']);
reset_course_userdata((object) ['id' => $othercourse->id, 'reset_xapitrail' => 1]);
$check($DB->record_exists('xapitrail_attempt', ['id' => $saved->id]), 'Reset affected another course.');
reset_course_userdata((object) ['id' => $course->id, 'reset_xapitrail' => 1, 'reset_completion' => 1]);
$check(!$DB->record_exists_sql('SELECT 1 FROM {xapitrail_attempt} a JOIN {xapitrail} x ON x.id = a.trailid
    WHERE x.course = ?', [$course->id]), 'Course reset left registrations.');
foreach (['xapitrail_receipt', 'xapitrail_state'] as $table) {
    $check(!$DB->record_exists($table, ['attemptid' => $saved->id]), 'Reset left a dependent record.');
}
$check(get_file_storage()->file_exists($context->id, 'mod_xapitrail', 'content', 0, '/', 'index.html'),
    'Reset removed course content.');
$fresh = \mod_xapitrail\local\progress::launch($external, $learner->id);
$check($fresh->registration !== $saved->registration && !$fresh->completed, 'Could not start fresh after reset.');
echo "Optional course reset, retained content and fresh registration passed.\n";
