<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Create synthetic acceptance fixtures in the throwaway GitHub Actions site.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true' || !getenv('TRAIL_WEBROOT') || !getenv('TRAIL_PASSWORD')) {
    exit(1);
}
define('CLI_SCRIPT', true);
require getenv('TRAIL_WEBROOT') . '/config.php';
if ($CFG->wwwroot !== 'http://127.0.0.1:8000' || $CFG->dataroot !== getenv('RUNNER_TEMP') . '/traildata') {
    exit(1);
}
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/group/lib.php');
\core\session\manager::set_user(get_admin());
set_config('enablecompletion', 1);
set_config('skiplangupgrade', 1);
$course = create_course((object) ['category' => $DB->get_field('course_categories', 'id', [], IGNORE_MULTIPLE),
    'fullname' => 'Team onboarding', 'shortname' => 'TEAM', 'enablecompletion' => 1]);
$enrol = enrol_get_plugin('manual');
$instances = enrol_get_instances($course->id, true);
$manual = array_values(array_filter($instances, fn($i) => $i->enrol === 'manual'))[0];
foreach ([['learner', 'Alex', 'Morgan', 'student'], ['newstarter', 'Casey', 'Park', 'student'],
        ['grouptutor', 'Jo', 'River', 'teacher'], ['trainer', 'Taylor', 'Fox', 'editingteacher']] as [$username, $first, $last, $role]) {
    $user = user_create_user((object) ['username' => $username, 'firstname' => $first, 'lastname' => $last,
        'email' => $username . '@example.invalid', 'confirmed' => 1, 'auth' => 'manual',
        'mnethostid' => $CFG->mnet_localhost_id, 'password' => getenv('TRAIL_PASSWORD')]);
    $created = $DB->get_record('user', ['id' => $user], '*', MUST_EXIST);
    if (!validate_internal_user_password($created, getenv('TRAIL_PASSWORD'))) {
        throw new RuntimeException('The disposable Moodle fixture did not save the intended password.');
    }
    $enrol->enrol_user($manual, $user, $DB->get_field('role', 'id', ['shortname' => $role]));
}
$coursecontext = context_course::instance($course->id);
$teacherrole = $DB->get_field('role', 'id', ['shortname' => 'teacher'], MUST_EXIST);
assign_capability('moodle/site:accessallgroups', CAP_PREVENT, $teacherrole, $coursecontext);
$team = groups_create_group((object) ['courseid' => $course->id, 'name' => 'Shift A']);
foreach (['learner', 'grouptutor'] as $name) {
    groups_add_member($team, $DB->get_field('user', 'id', ['username' => $name], MUST_EXIST));
}
$sample = make_request_directory() . '/handover.zip';
$zip = new ZipArchive();
$zip->open($sample, ZipArchive::CREATE);
foreach (['index.html', 'lesson.js', 'tincan.xml'] as $asset) {
    $zip->addFile($CFG->dirroot . '/mod/xapitrail/examples/handover/' . $asset, $asset);
}
$zip->close();
$draft = file_get_unused_draft_itemid();
get_file_storage()->create_file_from_pathname(['contextid' => context_user::instance($USER->id)->id,
    'component' => 'user', 'filearea' => 'draft', 'itemid' => $draft, 'filepath' => '/', 'filename' => 'handover.zip'], $sample);
$activity = add_moduleinfo((object) ['modulename' => 'xapitrail',
    'module' => $DB->get_field('modules', 'id', ['name' => 'xapitrail']), 'name' => 'Shift handover practice',
    'intro' => 'Practise handing an open task to the next shift.', 'introformat' => FORMAT_PLAIN,
    'package' => $draft, 'groupmode' => SEPARATEGROUPS, 'section' => 0, 'visible' => 1, 'completion' => COMPLETION_TRACKING_AUTOMATIC,
    'completionresult' => 1, 'completionview' => 0, 'completiongradeitemnumber' => '', 'completionexpected' => 0], $course);
$trainer = $DB->get_record('user', ['username' => 'trainer'], '*', MUST_EXIST);
if (getenv('TRAIL_INSTALL') === 'upgrade') {
    $prior = $DB->insert_record('xapitrail_attempt', ['trailid' => $activity->instance, 'userid' => get_admin()->id,
        'registration' => \core\uuid::generate(), 'timecreated' => 100, 'timemodified' => 100]);
    $DB->insert_record('xapitrail_state', ['attemptid' => $prior, 'activityiri' => 'urn:example:practice',
        'stateid' => 'place', 'statekey' => hash('sha256', "urn:example:practice\0place"),
        'mediatype' => 'text/plain', 'document' => base64_encode('page 2'), 'timemodified' => 200]);
}
\core\session\manager::set_user($trainer);
$draft = file_get_unused_draft_itemid();
get_file_storage()->create_file_from_pathname(['contextid' => context_user::instance($trainer->id)->id,
    'component' => 'user', 'filearea' => 'draft', 'itemid' => $draft, 'filepath' => '/', 'filename' => 'sample.zip'], $sample);
file_put_contents(getenv('RUNNER_TEMP') . '/check-fixture', json_encode(['draft' => $draft, 'course' => $course->id,
    'other' => $DB->get_field('user', 'id', ['username' => 'newstarter'], MUST_EXIST)]));
echo $activity->coursemodule . PHP_EOL;
