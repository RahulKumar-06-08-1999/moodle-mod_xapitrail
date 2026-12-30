<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Session-bound Tin Can tracking endpoint for content hosted in this activity.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

use mod_xapitrail\local\progress;
use mod_xapitrail\local\protocol_error;
use mod_xapitrail\local\state;
use mod_xapitrail\local\statements;

define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('X-Experience-API-Version: 1.0.3');
try {
    if (!preg_match('~^/([1-9][0-9]*)/([a-f0-9]{48})/(statements|activities/state|about)/?$~D',
            $_SERVER['PATH_INFO'] ?? '', $parts)) {
        throw new protocol_error('Unknown launch resource.', 404);
    }
    [, $id, $key, $resource] = $parts;
    [$course, $cm] = get_course_and_cm_from_cmid((int) $id, 'xapitrail');
    require_login($course, false, $cm, false, true);
    require_capability('mod/xapitrail:view', context_module::instance($cm->id));
    if (!isset($SESSION->xapitrailkeys[$id]) || !hash_equals($SESSION->xapitrailkeys[$id], $key)) {
        throw new protocol_error('Launch the activity from Moodle to renew this session.', 403);
    }
    $method = $_SERVER['REQUEST_METHOD'];
    $body = file_get_contents('php://input', false, null, 0, 1048577);
    if (strlen($body) > 1048576) {
        throw new protocol_error('Request exceeds the size limit.', 413);
    }
    $mediatype = $_SERVER['CONTENT_TYPE'] ?? 'application/octet-stream';
    // Some Tin Can drivers send the xAPI alternate request syntax when leaving a page.
    // Only decode a form on this authenticated endpoint. Retain all resource and actor checks.
    if ($method === 'POST' && strtolower(trim(explode(';', $mediatype)[0])) === 'application/x-www-form-urlencoded') {
        $allowed = $resource === 'activities/state' ? ['PUT', 'POST', 'GET', 'DELETE'] : ['PUT', 'POST'];
        $method = $_GET['method'] ?? '';
        if (!in_array($method, $allowed, true) || count($_GET) !== 1) {
            throw new protocol_error('Invalid alternate request method.', 400);
        }
        $form = array_change_key_case($_POST, CASE_LOWER);
        $body = $form['content'] ?? null;
        $mediatype = $form['content-type'] ?? 'application/octet-stream';
        if (($body === null && in_array($method, ['PUT', 'POST'], true)) ||
                ($body !== null && !is_string($body)) || !is_string($mediatype)) {
            throw new protocol_error('Invalid alternate request payload.', 400);
        }
        $body = $body ?? '';
    }
    if ($resource === 'about' && $method === 'GET') {
        $reply = [200, 'application/json', '{"version":["1.0.3"]}'];
    } else {
        $reply = progress::locked($cm->instance, $USER->id, static function() use (
                $DB, $cm, $USER, $resource, $method, $body, $mediatype) {
            $attempt = $DB->get_record('xapitrail_attempt', ['trailid' => $cm->instance, 'userid' => $USER->id]);
            if (!$attempt) {
                throw new protocol_error('This registration has ended. Reopen the activity from Moodle.', 409);
            }
            if ($resource === 'activities/state') {
                $actor = json_decode(optional_param('agent', '', PARAM_RAW), true);
                $reg = optional_param('registration', $attempt->registration, PARAM_RAW);
                if (!statements::same_actor($actor, progress::actor($attempt->registration)) || $reg !== $attempt->registration) {
                    throw new protocol_error('Agent or registration does not match this launch.', 403);
                }
                return state::request($method, $attempt, optional_param('activityId', '', PARAM_RAW),
                    optional_param('stateId', null, PARAM_RAW), $body, $mediatype);
            }
            if ($resource !== 'statements' || !in_array($method, ['POST', 'PUT'], true)) {
                throw new protocol_error('Unsupported operation.', 405);
            }
            $s = json_decode($body, true);
            if (!is_array($s) || !$s) {
                throw new protocol_error('Expected a statement or batch of statements.', 400);
            }
            $putid = optional_param('statementId', null, PARAM_RAW);
            if ($method === 'PUT' && (!statements::uuid($putid) || array_is_list($s))) {
                throw new protocol_error('PUT requires a statement ID and a single statement.', 400);
            }
            if ($method === 'POST' && $putid !== null) {
                throw new protocol_error('Use PUT for statementId.', 400);
            }
            $root = $DB->get_field('xapitrail', 'activityiri', ['id' => $cm->instance], MUST_EXIST);
            $ids = statements::save(array_is_list($s) ? $s : [$s], $attempt, $root, $putid);
            return $method === 'PUT' ? [204, '', ''] : [200, 'application/json', json_encode($ids)];
        });
        if ($resource === 'statements') {
            $completion = new completion_info($course);
            if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
                $completion->update_state($cm, COMPLETION_UNKNOWN, $USER->id);
            }
        }
    }
} catch (protocol_error $e) {
    $reply = [$e->getCode(), 'application/json', json_encode(['error' => $e->getMessage()])];
}
[$status, $type, $content] = $reply;
http_response_code($status);
if ($type !== '') {
    header('Content-Type: ' . $type);
}
echo $content;
