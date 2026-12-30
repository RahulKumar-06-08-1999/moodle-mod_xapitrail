<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Scoped xAPI statement processing.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\local;

/** Process statements for a single Moodle learner and activity. */
final class statements {
    public static function uuid($id): bool {
        return is_string($id) && preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD', $id) === 1;
    }

    public static function same_actor($actor, array $expected): bool {
        return is_array($actor) && ($actor['objectType'] ?? 'Agent') === 'Agent' &&
            !array_key_exists('mbox', $actor) &&
            !array_key_exists('openid', $actor) && !array_key_exists('mbox_sha1sum', $actor) &&
            is_array($actor['account'] ?? null) && count($actor['account']) === 2 &&
            ($actor['account']['homePage'] ?? null) === $expected['account']['homePage'] &&
            ($actor['account']['name'] ?? null) === $expected['account']['name'];
    }

    /** Convert fixed-length xAPI durations to whole seconds without guessing calendar month lengths. */
    public static function duration_seconds($value): ?int {
        if (!is_string($value) || strlen($value) > 64 || !preg_match(
                '/^P(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+(?:\.\d+)?)S)?)?$/D', $value, $parts)
                || $value === 'P' || str_ends_with($value, 'T')) {
            return null;
        }
        $total = ((float) ($parts[1] ?? 0) * DAYSECS) + ((float) ($parts[2] ?? 0) * HOURSECS)
            + ((float) ($parts[3] ?? 0) * MINSECS) + (float) ($parts[4] ?? 0);
        return $total <= 2147483647 ? (int) round($total) : null;
    }

    /** Only the manifest's root activity is eligible to update the outcome. */
    public static function outcome(array $statement, string $root, \stdClass $attempt, array $actor): array {
        $verb = $statement['verb']['id'] ?? null;
        $object = $statement['object']['id'] ?? null;
        if (!self::same_actor($statement['actor'] ?? null, $actor) ||
                ($statement['context']['registration'] ?? $attempt->registration) !== $attempt->registration) {
            throw new protocol_error('Actor or registration does not match this launch.', 403);
        }
        if (!is_string($verb) || !is_string($object) || !preg_match('/^[a-z][a-z0-9+.-]*:\S+$/iD', $verb) ||
                !preg_match('/^[a-z][a-z0-9+.-]*:\S+$/iD', $object)) {
            throw new protocol_error('Expected an activity statement with a verb IRI and an object IRI.', 400);
        }
        if ($object !== $root || ($statement['object']['objectType'] ?? 'Activity') !== 'Activity') {
            return [];
        }
        $result = $statement['result'] ?? [];
        if (!is_array($result)) {
            throw new protocol_error('Invalid result.', 400);
        }
        $changes = [];
        $duration = self::duration_seconds($result['duration'] ?? null);
        if ($duration !== null) {
            $changes['durationsecs'] = $duration;
        }
        if (($result['completion'] ?? false) === true || $verb === 'http://adlnet.gov/expapi/verbs/completed') {
            $changes['completed'] = 1;
        }
        if (($result['success'] ?? false) === true || $verb === 'http://adlnet.gov/expapi/verbs/passed') {
            $changes['passed'] = 1;
        }
        $score = $result['score']['scaled'] ?? null;
        if ($score !== null) {
            if ((!is_float($score) && !is_int($score)) || $score < -1 || $score > 1) {
                throw new protocol_error('Scaled score must be a number between -1 and 1.', 400);
            }
            $changes['score'] = round(100 * $score, 4);
        }
        return $changes;
    }

    /** Caller holds the registration lock and transaction, including for batches. */
    public static function save(array $batch, \stdClass $attempt, string $root, ?string $putid): array {
        global $DB;
        if (!$batch || count($batch) > 100) {
            throw new protocol_error('Submit between 1 and 100 statements.', 400);
        }
        $ids = [];
        foreach ($batch as $s) {
            if (!is_array($s)) {
                throw new protocol_error('Invalid statement.', 400);
            }
            $id = $s['id'] ?? $putid ?? \core\uuid::generate();
            if (!self::uuid($id) || ($putid !== null && strcasecmp($putid, $id) !== 0)) {
                throw new protocol_error('Invalid or mismatched statement ID.', 400);
            }
            $id = strtolower($id);
            $s['id'] = $id;
            $changes = self::outcome($s, $root, $attempt, progress::actor($attempt->registration));
            $key = ['attemptid' => $attempt->id, 'statementid' => $id];
            $digest = hash('sha256', json_encode($s, JSON_THROW_ON_ERROR));
            $prior = $DB->get_field('xapitrail_receipt', 'digest', $key);
            if ($prior !== false && $digest !== $prior) {
                throw new protocol_error('This statement ID is already in use.', 409);
            }
            if ($prior === false) {
                $DB->insert_record('xapitrail_receipt', $key + ['digest' => $digest]);
                $DB->update_record('xapitrail_attempt', ['id' => $attempt->id, 'timemodified' => time()] + $changes);
            }
            $ids[] = $id;
        }
        return $ids;
    }
}
