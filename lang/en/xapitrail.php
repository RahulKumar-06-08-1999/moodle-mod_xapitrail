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
$string['completionresult'] = 'Receive a completed or passed outcome from the package';
$string['downloadcsv'] = 'Download CSV';
$string['findlearner'] = 'Find a learner by first or last name';
$string['clearsearch'] = 'Clear learner search';
$string['emptysearch'] = 'No matching learners in this view. Check the name, group and status filters.';
$string['resetprogress'] = 'Delete all xAPI Trail registrations, scores, checkpoints and statement receipts in this course';
$string['resetprogress_help'] = 'This permanently clears learner progress for all xAPI Trail activities in this course. The activities and uploaded packages stay available. Select the Moodle completion reset option separately if learners also need a fresh completion record.';
$string['downloadsample'] = 'Download the shift-handover practice ZIP';
$string['sampleunavailable'] = 'Moodle could not prepare the practice ZIP. Please try again.';
$string['emptyreport'] = 'No learners match the selected group and status. Try another filter.';
$string['immutable'] = 'This activity keeps its original package and learner history. Add a new activity to publish a revised package.';
$string['inprogress'] = 'In progress';
$string['invalidpackage'] = 'Choose a valid ZIP with one Tin Can manifest, a single launchable activity and a local HTML entry point. Check file names and package limits in the README.';
$string['lastactivity'] = 'Last activity';
$string['launch'] = 'Start learning';
$string['modulename'] = 'xAPI Trail';
$string['modulename_help'] = 'Use this activity for self-paced training delivered as a trusted single-activity Tin Can ZIP. Learners can resume when the package saves a checkpoint. Trainers can see who has started, passed or still needs a follow-up and export a group report. Tracking stays in Moodle.';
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
$string['resume'] = 'Open learning again';
$string['score'] = 'Scaled score (%)';
$string['durationsecs'] = 'Reported duration (seconds)';
$string['durationhelp'] = 'The summary uses all matching learners across pages. Averages exclude missing values and include reported zeros. Duration is the latest time sent for the whole activity by the package. It may cover just one session.';
$string['reportoverview'] = 'Summary for matching learners';
$string['finishedrate'] = 'Completed or passed';
$string['finishedvalue'] = '{$a->finished} of {$a->total} ({$a->rate}%)';
$string['meanscore'] = 'Average scaled score';
$string['meantime'] = 'Average reported duration';
$string['measuredvalue'] = '{$a->value} (reported for {$a->count} of {$a->total})';
$string['unreported'] = 'No data reported';
$string['zeroseconds'] = '0 seconds';
$string['yourduration'] = 'Latest package duration in seconds: {$a}';
$string['privacy:metadata:durationsecs'] = 'The latest duration reported by the package for its root activity in seconds.';
$string['xapitrail:addinstance'] = 'Add an xAPI Trail activity and publish active course content';
$string['xapitrail:view'] = 'Launch a package and view personal progress';
$string['xapitrail:viewreport'] = 'View and export learner progress';
$string['yourscore'] = 'Latest scaled score: {$a}%';
$string['yourstatus'] = 'Your progress: {$a}';

$string['guide'] = 'xAPI Trail help';
$string['guidecheckpointa'] = 'A checkpoint stores resume data. Completion is recorded when the package sends a completed or passed result for the activity identified in its manifest. Open What has Moodle recorded? to see which signals have arrived.';
$string['guidecheckpointq'] = 'I saved my work. Why is completion still pending?';
$string['guidecompletea'] = 'Enable completion tracking in the course. In the activity completion settings, enable Receive a completed or passed outcome from the package. The package must send that result for the root activity. The scaled score is available in the plugin report.';
$string['guidecompleteq'] = 'How do I use an outcome for Moodle activity completion?';
$string['guidediagnostica'] = 'A course author can reproduce the issue in their own practice activity and download their own test summary. Include the publisher version, export settings and first step that failed. For public reports, use a redistributable example with synthetic content.';
$string['guidediagnosticq'] = 'What should I share when a package behaves unexpectedly?';
$string['guideformatsa'] = 'Choose a single-activity Tin Can (xAPI) ZIP containing tincan.xml and a local HTML launch file. The checker identifies common SCORM and cmi5 manifests and explains the next step. A course author can use Check a package before adding the activity.';
$string['guideformatsq'] = 'Which package should I export?';
$string['guideintro'] = 'Use this guide when preparing a package, returning to a saved activity, or checking a group’s progress. The included shift-handover sample demonstrates the full journey.';
$string['guidefirstq'] = 'I am new here. Where should I start?';
$string['guidefirsta'] = 'A trusted course author checks the Tin Can ZIP and adds an activity. A learner opens the activity and follows the package’s save and finish controls. The trainer then opens Learner progress to review the group. An administrator can try the free shift-handover sample from the project release first.';
$string['guidelauncha'] = 'Select Start learning on the activity page. If the package offers a save button or checkpoint, use it before leaving. Choose Open learning again to return. The package controls which screen and answers it restores.';
$string['guidelaunchq'] = 'How do I open the course and resume later?';
$string['guidelrsa'] = 'xAPI Trail runs inside Moodle using the signed-in browser session. All plugin features are available under its open-source licence. Its receiver handles a documented subset of xAPI. External clients, offline synchronisation and full statement retrieval are outside the supported profile.';
$string['guidelrsq'] = 'Do I need a subscription, account or external LRS?';
$string['guideprivacya'] = 'The plugin stores progress and package-defined resume data on this Moodle site. Learners can see their own records. Trainers with reporting permission can see participants in their permitted group scope. Package content can load external resources chosen by its author.';
$string['guideprivacyq'] = 'Who can see the results and where is tracking stored?';
$string['guidereportsa'] = 'Open Learner progress, choose a group and select Not started. Search by first or last name to find a learner. Download CSV respects the group, name search and status across all pages. Select a learner name to inspect their progress.';
$string['guidereportsq'] = 'Who has yet to start, and how do I export that list?';
$string['guidescorea'] = 'A blank score means the package has yet to send a scaled score for its root activity. A reported zero is displayed as zero. The progress report shows the latest scaled score and retains earned outcomes. Individual question answers and a full event history are not available in this report.';
$string['guidescoreq'] = 'What does a blank score mean? Can I see individual answers?';
$string['guideupdatea'] = 'Create a new activity for a revised ZIP. The original activity keeps its original package, registrations and results so the outcomes still refer to the content each learner opened.';
$string['guideupdateq'] = 'Can I replace a ZIP after learners start?';
$string['guidevendora'] = 'Compatibility depends on the publishing version and settings. The supplied shift-handover course is covered by automated tests. For a publisher export, test launch, checkpoint restore, outcome and scaled score on a practice activity before assigning it to learners.';
$string['guidevendorq'] = 'Will my Storyline, Rise or Captivate export work?';

$string['acceptedstatements'] = 'Distinct statements accepted';
$string['checkactivitycount'] = 'The manifest must declare exactly one activity that has a launch element.';
$string['checkbeforeadding'] = 'Check a package in a new tab';
$string['checkcmi5'] = 'A cmi5 manifest was found. Export this activity as Tin Can (xAPI) with a tincan.xml manifest to use it here.';
$string['checkduplicate'] = 'Two archive entries have the same path when compared without case. Give them distinct names and update references.';
$string['checkentrycount'] = 'Use a ZIP containing the manifest and launch file, with no more than 3,000 entries.';
$string['checkims'] = 'An IMS manifest was found. For a SCORM export, use the Moodle SCORM activity or republish as Tin Can (xAPI).';
$string['checkiri'] = 'The launchable activity needs an absolute activity identifier in its manifest, up to 2,048 bytes.';
$string['checklaunchpath'] = 'The launch element must point to an existing local HTML file relative to tincan.xml. Check the path and letter case.';
$string['checklimits'] = 'Reduce the archive to 256 MiB expanded, 64 MiB per file and paths no longer than 700 bytes.';
$string['checkmanifestxml'] = 'The Tin Can manifest could not be read. Use valid XML up to 256 KiB without a document type declaration.';
$string['checkmanymanifests'] = 'The ZIP contains multiple Tin Can manifests. Upload one published package per activity.';
$string['checkmissingmanifest'] = 'The ZIP has no tincan.xml file. Choose the published Tin Can package, including its manifest and content.';
$string['checknext'] = 'Create a test activity with this ZIP. Open it as a learner, save and reopen a checkpoint, then finish the activity and check the recorded outcome.';
$string['checkpackage'] = 'Check a package';
$string['checkpassed'] = 'The package passed the structural checks.';
$string['checkpath'] = 'One or more file paths cannot be imported. Use Moodle-compatible relative paths and remove empty, reserved or parent-directory segments.';
$string['checkpurpose'] = 'Choose a ZIP to check its structure without launching it. Only publish packages from trusted authors. Package scripts run on your Moodle site, and the structural check cannot verify what those scripts do.';
$string['downloadtestsummary'] = 'Download my test summary (JSON)';
$string['evidencecompleted'] = 'The package reported completion for the activity named in its manifest. A package can complete without reporting a pass or a scaled score.';
$string['evidenceopened'] = 'The package has opened. Moodle has not received a statement or retained a resume document yet. Try a scored interaction or save a checkpoint, then return here.';
$string['evidencepassed'] = 'The package reported success for the activity named in its manifest. Moodle can use this outcome when the activity completion rule is enabled.';
$string['evidencepending'] = 'Moodle has accepted statements. Completion is pending because the package has yet to report completion or success for the activity named in its manifest. A quiz question can report its own result without completing the whole activity.';
$string['evidencesaved'] = 'Resume data is stored. The package has not sent a statement yet. Saving a checkpoint and finishing the activity are separate steps.';
$string['evidenceunopened'] = 'No launch has been recorded. Open the package to start a registration.';
$string['expandedsize'] = 'Expanded size';
$string['filecount'] = 'Files in the archive';
$string['filterstatus'] = 'Filter participants by status';
$string['launchfile'] = 'Launch file';
$string['manifest'] = 'Manifest file';
$string['outsideview'] = 'This participant is outside the selected report view.';
$string['rootiri'] = 'Root activity identifier';
$string['scorenotreceived'] = 'No scaled score received';
$string['scorepercent'] = 'Latest scaled score';
$string['storedstates'] = 'Resume documents currently stored';
$string['trackingdetails'] = 'What has Moodle recorded?';
