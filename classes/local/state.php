<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Registration-scoped xAPI State API subset for bookmarking.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\local;

/** Reads and writes opaque state documents with bounded storage. */
final class state {
    public static function request(string $method, \stdClass $attempt, string $activity, ?string $stateid,
            string $body, string $type): array {
        global $DB;
        if (strlen($activity) > 2048 || !preg_match('/^[a-z][a-z0-9+.-]*:\S+$/iD', $activity) ||
                ($stateid !== null && ($stateid === '' || strlen($stateid) > 255))) {
            throw new protocol_error('Invalid activity or state ID.', 400);
        }
        if ($stateid === null) {
            if ($method !== 'GET') {
                throw new protocol_error('A state ID is required for this operation.', 400);
            }
            $rows = $DB->get_records('xapitrail_state', ['attemptid' => $attempt->id], 'id', 'id,activityiri,stateid');
            $ids = [];
            foreach ($rows as $row) {
                if ($row->activityiri === $activity) {
                    $ids[] = $row->stateid;
                }
            }
            return [200, 'application/json', json_encode($ids)];
        }
        $key = ['attemptid' => $attempt->id, 'statekey' => hash('sha256', $activity . "\0" . $stateid)];
        $prior = $DB->get_record('xapitrail_state', $key);
        if ($method === 'GET') {
            if (!$prior) {
                throw new protocol_error('State document was not found.', 404);
            }
            return [200, $prior->mediatype, base64_decode($prior->document)];
        }
        if ($method === 'DELETE') {
            if ($prior) {
                $DB->delete_records('xapitrail_state', $key);
                $DB->set_field('xapitrail_attempt', 'timemodified', time(), ['id' => $attempt->id]);
            }
            return [204, '', ''];
        }
        if (!in_array($method, ['PUT', 'POST'], true)) {
            throw new protocol_error('Unsupported State operation.', 405);
        }
        // Serve state strictly as data, even for a content-supplied media type.
        $type = strtolower(trim(explode(';', $type)[0]));
        if (!in_array($type, ['application/json', 'text/plain', 'application/octet-stream'], true)) {
            throw new protocol_error('Unsupported state media type.', 415);
        }
        if ($type === 'application/json') {
            $document = json_decode($body);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new protocol_error('Invalid JSON state document.', 400);
            }
            if ($method === 'POST' && $prior) {
                $old = json_decode(base64_decode($prior->document));
                if ($prior->mediatype !== $type || !is_object($document) || !is_object($old)) {
                    throw new protocol_error('Merging requires two JSON objects.', 409);
                }
                $body = json_encode((object) array_replace((array) $old, (array) $document));
            }
        } else if ($method === 'POST' && $prior) {
            throw new protocol_error('Use PUT to replace a non-JSON document.', 409);
        }
        if (strlen($body) > 262144 || (!$prior && $DB->count_records('xapitrail_state', ['attemptid' => $attempt->id]) >= 32)) {
            throw new protocol_error('Registration state limit exceeded.', 413);
        }
        $values = $key + ['activityiri' => $activity, 'stateid' => $stateid, 'mediatype' => $type,
            'document' => base64_encode($body), 'timemodified' => time()];
        if ($prior) {
            $DB->update_record('xapitrail_state', $values + ['id' => $prior->id]);
        } else {
            $DB->insert_record('xapitrail_state', $values);
        }
        $DB->set_field('xapitrail_attempt', 'timemodified', $values['timemodified'], ['id' => $attempt->id]);
        return [204, '', ''];
    }
}
