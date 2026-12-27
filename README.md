# xAPI Trail for Moodle

xAPI Trail is a Moodle activity for workplace onboarding, refresher courses and other self-paced learning. Upload a single-activity Tin Can ZIP, let learners return to their saved place, and review outcomes in a course report. The included shift-handover exercise demonstrates the entire workflow. Tracking stays on the Moodle site. There is no account, subscription or external learning record store to configure.

The beta is tested on Moodle 4.5 and 5.2 with PostgreSQL. Both test sites exercise the learner journey in Chromium, Moodle completion, course duplication, a trainer CSV export and privacy erasure.

## Install

Download the plugin ZIP from the [releases page](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/releases). In **Site administration → Plugins → Install plugins**, upload the ZIP and follow Moodle’s installation steps. For a manual installation, place the plugin in `mod/xapitrail` under Moodle’s web root and visit **Site administration → Notifications**. In Moodle 5.1 and later the web root is the `public` directory. PHP needs the ZIP and DOM extensions. Enable slash arguments and configure the web server to forward PHP path information.

## Try the included course

1. Download **shift-handover.zip** from the release, or zip the three files inside `examples/handover` together. The manifest is named `tincan.xml`.
2. Turn editing on in a course. Choose **Add an activity or resource → xAPI Trail**, name the activity and upload the package.
3. To use its result in learning paths, enable Moodle completion tracking and select **Receive a completed or passed outcome from the package** under the activity’s automatic completion conditions.
4. As a learner, select **Start learning**, choose a handover note and save a checkpoint. Return to the activity and reopen it. Your choice is restored. Submit the note that names an owner and deadline.
5. As a trainer, open **Learner progress**. The report shows active enrolled participants included in Moodle completion reports, including those who have yet to start, their outcome, latest scaled score and last activity. Group selection applies to the screen and CSV download.

## Package support

Use a ZIP containing exactly one Tin Can manifest with one launchable activity. The manifest may be in a subdirectory. Its launch element must identify a local HTML file relative to the manifest. The ZIP limit is 64 MiB compressed, 256 MiB expanded, 64 MiB per file and 3,000 entries. Site or course upload limits can be smaller. Publish a revised package as a new activity to preserve the meaning of historical results.

The launch supplies an endpoint, a pseudonymous account actor, a registration UUID and the manifest activity ID. Tracking uses the signed-in Moodle browser session. The learner and package must share the Moodle origin. Only grant package-authoring and course-restore privileges to people trusted to publish active HTML and JavaScript on your site.

| Resource | Implemented operations |
| --- | --- |
| Statements | POST a statement or batch of up to 100. PUT a single statement with a UUID. Duplicate deliveries with the same ID and payload are accepted once. |
| State | GET, PUT or DELETE an identified document. GET its activity’s state IDs. POST merges JSON objects. Each registration has up to 32 documents of 256 KiB each. |
| About | GET the API version used by this receiver. |

Only a root activity statement can mark the Moodle activity completed or passed. A scaled score is displayed as a percentage. The progress report retains a previously earned completion or pass. Moodle can use the outcome for activity completion and restricted access. The receiver stores registration summaries, statement ID/digest receipts and state documents. Full statement retrieval, agent/activity profiles, attachments, external or offline clients, cmi5 and SCORM packages are outside this beta’s supported profile. Some authoring tools require additional LRS features or explicit HTTP credentials. Test a representative export before rolling it out.

## Data and maintenance

The module implements Moodle privacy export and deletion. Course backups can include learner progress when user information is enabled. Backups without users include activity settings and package assets. Package authors control their course content and any external resources it loads.

Report compatibility issues in the [issue tracker](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/issues). Include the Moodle version, publisher/export format, and which step failed. Use a synthetic example for reports.

Licensed under the GNU General Public License, version 3 or later. See [COPYING](COPYING).
