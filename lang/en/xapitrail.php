<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * English language strings.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['busy'] = 'Another request is updating this learner’s progress. Please try again.';
$string['completed'] = 'Completed';
$string['completiondetail'] = 'Complete or pass the package';
$string['completionresult'] = 'Receive a completed or passed outcome from the package';
$string['downloadcsv'] = 'Download CSV';
$string['immutable'] = 'This activity keeps its original package and learner history. Add a new activity to publish a revised package.';
$string['inprogress'] = 'In progress';
$string['invalidpackage'] = 'Choose a valid ZIP with one Tin Can manifest, a single launchable activity and a local HTML entry point. Check file names and package limits in the README.';
$string['lastactivity'] = 'Last activity';
$string['launch'] = 'Start learning';
$string['modulename'] = 'xAPI Trail';
$string['modulename_help'] = 'Upload a single-activity Tin Can package. Learners launch it in Moodle and trainers can review progress, outcomes and scaled scores.';
$string['modulenameplural'] = 'xAPI Trails';
$string['noneavailable'] = 'No xAPI Trail activities are available in this course.';
$string['notstarted'] = 'Not started';
$string['package'] = 'Tin Can package';
$string['package_help'] = 'Choose a ZIP from a trusted author with one tincan.xml manifest and one local HTML launch activity. Package scripts run in the Moodle site origin. To publish a new version, create a new activity.';
$string['passed'] = 'Passed';
$string['pluginadministration'] = 'xAPI Trail administration';
$string['pluginname'] = 'xAPI Trail';
$string['privacy:metadata:activityiri'] = 'The content activity identifier.';
$string['privacy:metadata:attemptid'] = 'The learner registration that owns this record.';
$string['privacy:metadata:completed'] = 'Whether the package reported completion.';
$string['privacy:metadata:digest'] = 'A digest of the accepted statement.';
$string['privacy:metadata:document'] = 'Resume data supplied by the package.';
$string['privacy:metadata:mediatype'] = 'The document format.';
$string['privacy:metadata:passed'] = 'Whether the package reported success.';
$string['privacy:metadata:registration'] = 'A random registration identifier for this learner and activity.';
$string['privacy:metadata:score'] = 'The latest scaled score converted to a percentage.';
$string['privacy:metadata:stateid'] = 'The package-defined state document name.';
$string['privacy:metadata:statekey'] = 'An internal lookup key for this document.';
$string['privacy:metadata:statementid'] = 'The identifier of an accepted statement.';
$string['privacy:metadata:timecreated'] = 'When the learner first opened the package.';
$string['privacy:metadata:timemodified'] = 'When the record was last updated.';
$string['privacy:metadata:trailid'] = 'The Moodle activity.';
$string['privacy:metadata:userid'] = 'The learner.';
$string['privacy:metadata:xapitrail_attempt'] = 'A learner’s registration, outcome, score and activity times.';
$string['privacy:metadata:xapitrail_receipt'] = 'Statement identifiers and content digests used to recognise delivery retries.';
$string['privacy:metadata:xapitrail_state'] = 'Content-defined resume data for the learner’s registration.';
$string['report'] = 'Learner progress';
$string['resetprogress'] = 'Delete xAPI Trail learner progress';
$string['resume'] = 'Open learning again';
$string['score'] = 'Scaled score (%)';
$string['xapitrail:addinstance'] = 'Add an xAPI Trail activity and publish active course content';
$string['xapitrail:view'] = 'Launch a package and view personal progress';
$string['xapitrail:viewreport'] = 'View and export learner progress';
$string['yourscore'] = 'Latest scaled score: {$a}%';
$string['yourstatus'] = 'Your progress: {$a}';
