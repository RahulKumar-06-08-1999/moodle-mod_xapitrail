<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Activity lifecycle and file serving callbacks.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/** Features used by core when building the activity editor and course page. */
function xapitrail_supports($feature) {
    return match ($feature) {
        FEATURE_MOD_INTRO, FEATURE_BACKUP_MOODLE2, FEATURE_COMPLETION_TRACKS_VIEWS,
            FEATURE_COMPLETION_HAS_RULES, FEATURE_GROUPS, FEATURE_SHOW_DESCRIPTION => true,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_INTERACTIVECONTENT,
        default => null,
    };
}

/** Create a recording activity and install the validated package in its module context. */
function xapitrail_add_instance($data, $form = null) {
    global $DB;
    $context = context_module::instance($data->coursemodule);
    require_capability('mod/xapitrail:addinstance', $context);
    $zip = \mod_xapitrail\local\draft::open((int) $data->package);
    try {
        $package = \mod_xapitrail\local\package::inspect($zip);
        $transaction = $DB->start_delegated_transaction();
        $data->activityiri = $package['activityiri'];
        $data->launchpath = $package['launchpath'];
        $data->timemodified = time();
        $id = $DB->insert_record('xapitrail', $data);
        \mod_xapitrail\local\package::import($zip, $package['paths'], $context->id);
        $transaction->allow_commit();
        return $id;
    } finally {
        $zip->close();
    }
}

/** Keep the package associated with historical learner results. */
function xapitrail_update_instance($data, $form = null) {
    global $DB;
    unset($data->activityiri, $data->launchpath);
    $data->id = $data->instance;
    $data->timemodified = time();
    return $DB->update_record('xapitrail', $data);
}

/** Remove progress and activity configuration. Core removes context files. */
function xapitrail_delete_instance($id) {
    global $DB;
    if (!$DB->record_exists('xapitrail', ['id' => $id])) {
        return false;
    }
    $transaction = $DB->start_delegated_transaction();
    \mod_xapitrail\local\progress::erase($id);
    $DB->delete_records('xapitrail', ['id' => $id]);
    $transaction->allow_commit();
    return true;
}

/** Let course managers decide whether to clear xAPI records when reusing a course. */
function xapitrail_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'xapitrailheader', get_string('modulenameplural', 'xapitrail'));
    $mform->addElement('advcheckbox', 'reset_xapitrail', get_string('resetprogress', 'xapitrail'));
    $mform->addHelpButton('reset_xapitrail', 'resetprogress', 'xapitrail');
}

/** Preserve progress until the course manager explicitly selects it. */
function xapitrail_reset_course_form_defaults($course) {
    return ['reset_xapitrail' => 0];
}

/** Moodle handles course and activity completion records through its separate reset option. */
function xapitrail_reset_userdata($data) {
    global $DB;
    if (empty($data->reset_xapitrail)) {
        return [];
    }
    $transaction = $DB->start_delegated_transaction();
    $ids = $DB->get_fieldset_select('xapitrail', 'id', 'course = ?', [$data->courseid]);
    foreach ($ids as $id) {
        \mod_xapitrail\local\progress::erase((int) $id);
    }
    $transaction->allow_commit();
    return [['component' => get_string('modulenameplural', 'xapitrail'),
        'item' => get_string('resetprogress', 'xapitrail'), 'error' => false]];
}

/** Cache the intro and selected completion rule on the course page. */
function xapitrail_get_coursemodule_info($cm) {
    global $DB;
    $trail = $DB->get_record('xapitrail', ['id' => $cm->instance]);
    if (!$trail) {
        return false;
    }
    $info = new cached_cm_info();
    $info->name = $trail->name;
    if ($cm->showdescription) {
        $info->content = format_module_intro('xapitrail', $trail, $cm->id, false);
    }
    if ($cm->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completionresult'] = $trail->completionresult;
    }
    return $info;
}

/** Serve packaged assets only after normal course and activity access checks. */
function xapitrail_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_MODULE || $filearea !== 'content' || array_shift($args) !== '0') {
        return false;
    }
    require_login($course, false, $cm);
    require_capability('mod/xapitrail:view', $context);
    $name = array_pop($args);
    $dir = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'mod_xapitrail', 'content', 0, $dir, $name);
    if (!$file || $file->is_directory()) {
        return false;
    }
    header('Referrer-Policy: no-referrer');
    send_stored_file($file, 0, 0, $forcedownload, $options);
}
