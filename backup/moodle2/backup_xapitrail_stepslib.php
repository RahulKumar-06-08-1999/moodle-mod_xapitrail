<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Backup structure for package content and progress records.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/** User records are included only when user information is enabled. */
class backup_xapitrail_activity_structure_step extends backup_activity_structure_step {
    protected function define_structure() {
        $trail = new backup_nested_element('xapitrail', ['id'],
            ['name', 'intro', 'introformat', 'activityiri', 'launchpath', 'completionresult', 'timemodified']);
        $attempts = new backup_nested_element('attempts');
        $attempt = new backup_nested_element('attempt', ['id'],
            ['userid', 'registration', 'completed', 'passed', 'score', 'durationsecs', 'timecreated', 'timemodified']);
        $receipt = new backup_nested_element('receipt', ['id'], ['statementid', 'digest']);
        $state = new backup_nested_element('state', ['id'],
            ['statekey', 'activityiri', 'stateid', 'mediatype', 'document', 'timemodified']);
        $trail->add_child($attempts);
        $attempts->add_child($attempt);
        $attempt->add_child($receipt);
        $attempt->add_child($state);
        $trail->set_source_table('xapitrail', ['id' => backup::VAR_ACTIVITYID]);
        if ($this->get_setting_value('userinfo')) {
            $attempt->set_source_table('xapitrail_attempt', ['trailid' => backup::VAR_PARENTID]);
            $receipt->set_source_table('xapitrail_receipt', ['attemptid' => backup::VAR_PARENTID]);
            $state->set_source_table('xapitrail_state', ['attemptid' => backup::VAR_PARENTID]);
        }
        $attempt->annotate_ids('user', 'userid');
        $trail->annotate_files('mod_xapitrail', 'intro', null);
        $trail->annotate_files('mod_xapitrail', 'content', null);
        return $this->prepare_activity_structure($trail);
    }
}
