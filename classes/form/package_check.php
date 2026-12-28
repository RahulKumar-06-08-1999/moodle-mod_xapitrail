<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Check an author-uploaded package without installing it.
 *
 * @package    mod_xapitrail
 * @copyright  2026 Rahul Kumar and xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/** The file stays in Moodle's normal user draft area. */
class package_check extends \moodleform {
    public function definition() {
        $form = $this->_form;
        $form->addElement('filepicker', 'package', get_string('package', 'xapitrail'), null,
            ['accepted_types' => ['.zip'], 'maxbytes' => 67108864]);
        $form->addRule('package', null, 'required', null, 'client');
        $form->addElement('submit', 'submitbutton', get_string('checkpackage', 'xapitrail'));
    }
}
