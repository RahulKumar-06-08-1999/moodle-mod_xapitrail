<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Activity editor.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/moodleform_mod.php');

/** Configure a learning package and its completion criterion. */
class mod_xapitrail_mod_form extends moodleform_mod {
    public function definition() {
        $form = $this->_form;
        $form->addElement('header', 'general', get_string('general', 'form'));
        $form->addElement('text', 'name', get_string('name'), ['size' => 55, 'maxlength' => 255]);
        $form->setType('name', PARAM_TEXT);
        $form->addRule('name', null, 'required', null, 'client');
        $this->standard_intro_elements();
        if (empty($this->current->instance)) {
            $form->addElement('filepicker', 'package', get_string('package', 'xapitrail'), null,
                ['accepted_types' => ['.zip'], 'maxbytes' => 67108864]);
            $form->addHelpButton('package', 'package', 'xapitrail');
            $checker = new moodle_url('/mod/xapitrail/check.php', ['course' => $this->get_course()->id]);
            $form->addElement('static', 'packagechecker', '', html_writer::link($checker,
                get_string('checkbeforeadding', 'xapitrail'), ['target' => '_blank', 'rel' => 'noopener']));
            $form->addRule('package', null, 'required');
        } else {
            $form->addElement('static', 'packageinfo', get_string('package', 'xapitrail'), get_string('immutable', 'xapitrail'));
        }
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($this->current->instance) && empty($errors['package'])) {
            try {
                $zip = \mod_xapitrail\local\draft::open((int) ($data['package'] ?? 0));
                try {
                    \mod_xapitrail\local\package::inspect($zip);
                } finally {
                    $zip->close();
                }
            } catch (\moodle_exception $e) {
                $errors['package'] = $e->getMessage();
            }
        }
        return $errors;
    }

    public function add_completion_rules() {
        $name = 'completionresult' . $this->get_suffix();
        $this->_form->addElement('advcheckbox', $name, '', get_string('completionresult', 'xapitrail'));
        return [$name];
    }

    public function completion_rule_enabled($data) {
        return !empty($data['completionresult' . $this->get_suffix()]);
    }
}
