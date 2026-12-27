<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Completion when the root learning activity reports a terminal success.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\completion;

/** Package outcome rule for course completion and restricted access. */
class custom_completion extends \core_completion\activity_custom_completion {
    public function get_state(string $rule): int {
        global $DB;
        $this->validate_rule($rule);
        $done = $DB->record_exists_select('xapitrail_attempt',
            'trailid = ? AND userid = ? AND (completed = 1 OR passed = 1)', [$this->cm->instance, $this->userid]);
        return $done ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    public static function get_defined_custom_rules(): array {
        return ['completionresult'];
    }

    public function get_custom_rule_descriptions(): array {
        return ['completionresult' => get_string('completionresult', 'xapitrail')];
    }

    public function get_sort_order(): array {
        return ['completionview', 'completionresult'];
    }
}
