<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Privacy metadata, export and erasure.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_xapitrail\local\progress;

/** Learner data belongs to its Moodle module context. */
class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider, \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        $tables = [
            'xapitrail_attempt' => ['trailid', 'userid', 'registration', 'completed', 'passed', 'score',
                'durationsecs', 'timecreated', 'timemodified'],
            'xapitrail_receipt' => ['attemptid', 'statementid', 'digest'],
            'xapitrail_state' => ['attemptid', 'statekey', 'activityiri', 'stateid', 'mediatype', 'document', 'timemodified'],
        ];
        foreach ($tables as $table => $fields) {
            $descriptions = [];
            foreach ($fields as $field) {
                $descriptions[$field] = 'privacy:metadata:' . $field;
            }
            $collection->add_database_table($table, $descriptions, 'privacy:metadata:' . $table);
        }
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql("SELECT ctx.id FROM {context} ctx
            JOIN {course_modules} cm ON cm.id = ctx.instanceid
            JOIN {modules} m ON m.id = cm.module AND m.name = :name
            JOIN {xapitrail_attempt} a ON a.trailid = cm.instance
            WHERE ctx.contextlevel = :level AND a.userid = :userid",
            ['name' => 'xapitrail', 'level' => CONTEXT_MODULE, 'userid' => $userid]);
        return $list;
    }

    private static function instance(\context $context): ?int {
        if (!$context instanceof \context_module) {
            return null;
        }
        $cm = get_coursemodule_from_id('xapitrail', $context->instanceid);
        return $cm ? (int) $cm->instance : null;
    }

    public static function get_users_in_context(userlist $userlist) {
        $id = self::instance($userlist->get_context());
        if ($id) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {xapitrail_attempt} WHERE trailid = :id', ['id' => $id]);
        }
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            $id = self::instance($context);
            if (!$id) {
                continue;
            }
            $attempt = $DB->get_record('xapitrail_attempt', ['trailid' => $id, 'userid' => $contextlist->get_user()->id]);
            if (!$attempt) {
                continue;
            }
            $params = ['attemptid' => $attempt->id];
            $attempt->receipts = array_values($DB->get_records('xapitrail_receipt', $params, 'id', 'statementid,digest'));
            $attempt->state = array_values($DB->get_records('xapitrail_state', $params, 'id', 'statekey,activityiri,stateid,mediatype,document,timemodified'));
            $attempt->stateencoding = 'base64';
            unset($attempt->id);
            writer::with_context($context)->export_data([], $attempt);
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($id = self::instance($context)) {
            progress::erase($id);
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($id = self::instance($context)) {
                progress::erase($id, $contextlist->get_user()->id);
            }
        }
    }

    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($id = self::instance($userlist->get_context())) {
            foreach ($userlist->get_userids() as $userid) {
                progress::erase($id, $userid);
            }
        }
    }
}
