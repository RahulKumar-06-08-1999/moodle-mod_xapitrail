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
