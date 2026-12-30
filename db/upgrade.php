<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Upgrade steps for xAPI Trail.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade an existing installation from its stored version.
 *
 * @param int $oldversion Installed plugin version.
 * @return bool Whether the upgrade completed.
 */
function xmldb_xapitrail_upgrade($oldversion) {
    global $DB;
    if ($oldversion < 2026122800) {
        // Beta 2 introduces the upgrade callback and retains the beta 1 database schema.
        upgrade_mod_savepoint(true, 2026122800, 'xapitrail');
    }

    if ($oldversion < 2026122801) {
        // This release reads existing receipts and state documents without migrating learner records.
        upgrade_mod_savepoint(true, 2026122801, 'xapitrail');
    }

    if ($oldversion < 2026122802) {
        // The renamed public beta keeps the same schema and learner records.
        upgrade_mod_savepoint(true, 2026122802, 'xapitrail');
    }

    if ($oldversion < 2026122900) {
        upgrade_mod_savepoint(true, 2026122900, 'xapitrail');
    }
    if ($oldversion < 2026123000) {
        upgrade_mod_savepoint(true, 2026123000, 'xapitrail');
    }
    if ($oldversion < 2026123001) {
        // Earlier builds recorded checkpoint times separately from the timestamp shown in reports.
        $DB->execute("UPDATE {xapitrail_attempt}
                         SET timemodified = (SELECT MAX(s.timemodified) FROM {xapitrail_state} s
                                              WHERE s.attemptid = {xapitrail_attempt}.id)
                       WHERE EXISTS (SELECT 1 FROM {xapitrail_state} s
                                      WHERE s.attemptid = {xapitrail_attempt}.id
                                            AND s.timemodified > {xapitrail_attempt}.timemodified)");
        upgrade_mod_savepoint(true, 2026123001, 'xapitrail');
    }

    if ($oldversion < 2026123002) {
        upgrade_mod_savepoint(true, 2026123002, 'xapitrail');
    }
    if ($oldversion < 2026123003) {
        $dbman = $DB->get_manager();
        $table = new xmldb_table('xapitrail_attempt');
        $field = new xmldb_field('durationsecs', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'score');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026123003, 'xapitrail');
    }
    return true;
}
