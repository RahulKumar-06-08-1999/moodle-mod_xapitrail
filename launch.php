<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Launch a Tin Can activity with a session-bound tracking endpoint.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'xapitrail');
require_login($course, false, $cm);
require_sesskey();
$context = context_module::instance($id);
require_capability('mod/xapitrail:view', $context);
if (isguestuser()) {
    throw new require_login_exception();
}
$trail = $DB->get_record('xapitrail', ['id' => $cm->instance], '*', MUST_EXIST);
$attempt = \mod_xapitrail\local\progress::launch($trail->id, $USER->id);
$SESSION->xapitrailkeys[$id] ??= bin2hex(random_bytes(24));
$dir = dirname($trail->launchpath);
$url = moodle_url::make_pluginfile_url($context->id, 'mod_xapitrail', 'content', 0,
    $dir === '.' ? '/' : '/' . $dir . '/', basename($trail->launchpath));
$url->params([
    'endpoint' => $CFG->wwwroot . '/mod/xapitrail/xapi.php/' . $id . '/' . $SESSION->xapitrailkeys[$id] . '/',
    'actor' => json_encode(\mod_xapitrail\local\progress::actor($attempt->registration)),
    'registration' => $attempt->registration,
    'activity_id' => $trail->activityiri,
]);
header('Referrer-Policy: no-referrer');
redirect($url);
