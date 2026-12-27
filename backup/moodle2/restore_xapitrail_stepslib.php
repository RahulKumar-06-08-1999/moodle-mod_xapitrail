<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Restore package content and optionally remap learners.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/** Registration and resume documents survive backups that include user data. */
class restore_xapitrail_activity_structure_step extends restore_activity_structure_step {
    protected function define_structure() {
        $base = '/activity/xapitrail';
        $paths = [new restore_path_element('xapitrail', $base)];
        if ($this->get_setting_value('userinfo')) {
            $attempt = $base . '/attempts/attempt';
            $paths[] = new restore_path_element('xapitrail_attempt', $attempt);
            $paths[] = new restore_path_element('xapitrail_receipt', $attempt . '/receipt');
            $paths[] = new restore_path_element('xapitrail_state', $attempt . '/state');
        }
        return $this->prepare_activity_structure($paths);
    }

    protected function process_xapitrail($data) {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        $this->apply_activity_instance($DB->insert_record('xapitrail', $data));
    }

    protected function process_xapitrail_attempt($data) {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;
        $data->trailid = $this->get_new_parentid('xapitrail');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if ($data->userid) {
            $this->set_mapping('xapitrail_attempt', $oldid, $DB->insert_record('xapitrail_attempt', $data));
        }
    }

    protected function process_xapitrail_receipt($data) {
        $this->restore_child('xapitrail_receipt', $data);
    }

    protected function process_xapitrail_state($data) {
        $this->restore_child('xapitrail_state', $data);
    }

    private function restore_child(string $table, array $data): void {
        global $DB;
        $parent = $this->get_mappingid('xapitrail_attempt', $this->get_old_parentid('xapitrail_attempt'));
        if ($parent) {
            $data['attemptid'] = $parent;
            $DB->insert_record($table, $data);
        }
    }

    protected function after_execute() {
        $this->add_related_files('mod_xapitrail', 'intro', null);
        $this->add_related_files('mod_xapitrail', 'content', null);
    }
}
