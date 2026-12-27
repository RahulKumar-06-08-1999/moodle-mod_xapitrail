<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Restore task for xAPI Trail.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/restore_xapitrail_stepslib.php');

/** Decode course links and restore activity data. */
class restore_xapitrail_activity_task extends restore_activity_task {
    protected function define_my_settings() {
    }

    protected function define_my_steps() {
        $this->add_step(new restore_xapitrail_activity_structure_step('xapitrail_structure', 'xapitrail.xml'));
    }

    public static function define_decode_contents() {
        return [new restore_decode_content('xapitrail', ['intro'], 'xapitrail')];
    }

    public static function define_decode_rules() {
        return [new restore_decode_rule('XAPITRAILVIEW', '/mod/xapitrail/view.php?id=$1', 'course_module')];
    }
}
