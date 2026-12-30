<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Registration, progress summaries, and learner data lifecycle.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\local;

/** Progress is isolated by Moodle activity and Moodle user. */
final class progress {
    /** Serialize writes across browser sessions for one registration. */
    public static function locked(int $trailid, int $userid, callable $work) {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('mod_xapitrail')->get_lock("$trailid/$userid", 10);
        if (!$lock) {
            throw new \moodle_exception('busy', 'xapitrail');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            try {
                $value = $work();
                $transaction->allow_commit();
                return $value;
            } catch (\Throwable $ex) {
                $transaction->rollback($ex);
            }
        } finally {
            $lock->release();
        }
    }

    public static function launch(int $trailid, int $userid): \stdClass {
        global $DB;
        return self::locked($trailid, $userid, static function() use ($DB, $trailid, $userid) {
            $params = ['trailid' => $trailid, 'userid' => $userid];
            $row = $DB->get_record('xapitrail_attempt', $params);
            if (!$row) {
                $id = $DB->insert_record('xapitrail_attempt', $params + ['registration' => \core\uuid::generate(),
                    'timecreated' => time(), 'timemodified' => time()]);
                $row = $DB->get_record('xapitrail_attempt', ['id' => $id], '*', MUST_EXIST);
            } else {
                $row->timemodified = time();
                $DB->set_field('xapitrail_attempt', 'timemodified', $row->timemodified, ['id' => $row->id]);
            }
            return $row;
        });
    }

    public static function actor(string $registration): array {
        global $CFG;
        return ['objectType' => 'Agent', 'account' => ['homePage' => $CFG->wwwroot, 'name' => $registration]];
    }

    public static function status(\stdClass $attempt): string {
        if ($attempt->passed) {
            return get_string('passed', 'xapitrail');
        }
        return get_string($attempt->completed ? 'completed' : 'inprogress', 'xapitrail');
    }

    /** Delete all dependent records in the same transaction. */
    public static function erase(int $trailid, ?int $userid = null): void {
        global $DB;
        $params = ['trailid' => $trailid];
        if ($userid !== null) {
            $params['userid'] = $userid;
        }
        $condition = 'trailid = :trailid' . ($userid === null ? '' : ' AND userid = :userid');
        $where = "attemptid IN (SELECT id FROM {xapitrail_attempt} WHERE $condition)";
        $transaction = $DB->start_delegated_transaction();
        foreach (['xapitrail_receipt', 'xapitrail_state'] as $table) {
            $DB->delete_records_select($table, $where, $params);
        }
        $DB->delete_records('xapitrail_attempt', $params);
        $transaction->allow_commit();
    }
}
