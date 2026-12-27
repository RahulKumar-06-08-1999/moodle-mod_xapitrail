<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Backup task for xAPI Trail.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/backup_xapitrail_stepslib.php');

/** Package files and optional learner progress. */
class backup_xapitrail_activity_task extends backup_activity_task {
    protected function define_my_settings() {
    }

    protected function define_my_steps() {
        $this->add_step(new backup_xapitrail_activity_structure_step('xapitrail_structure', 'xapitrail.xml'));
    }

    public static function encode_content_links($content) {
        global $CFG;
        $root = preg_quote($CFG->wwwroot, '~');
        return preg_replace('~' . $root . '/mod/xapitrail/view.php\?id=([0-9]+)~', '$@XAPITRAILVIEW*$1@$', $content);
    }
}
