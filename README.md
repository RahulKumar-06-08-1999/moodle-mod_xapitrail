# xAPI Trail for Moodle

xAPI Trail is a Moodle activity for workplace onboarding, refresher courses and other self-paced learning. Upload a single-activity Tin Can ZIP, let learners return to their saved place, and review outcomes in a course report. The included shift-handover exercise demonstrates the entire workflow. Tracking stays on the Moodle site. There is no account, subscription or external learning record store to configure.

The [public acceptance workflow](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/actions/workflows/moodle.yml) installs the release package into disposable Moodle sites and tests the included course in Chromium. Its matrix covers Moodle 4.5 and 5.2 on PostgreSQL, upgrades from earlier preview builds, and Moodle 5.2 on MySQL 8.4.

## Install

Download the plugin ZIP from the [releases page](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/releases). In **Site administration → Plugins → Install plugins**, upload the ZIP and follow Moodle’s installation steps. For a manual installation, place the plugin in `mod/xapitrail` under Moodle’s web root and visit **Site administration → Notifications**. In Moodle 5.1 and later the web root is the `public` directory. PHP needs the ZIP and DOM extensions. Enable slash arguments and configure the web server to forward PHP path information.

## Try the included course

1. Download **shift-handover.zip** from the release, or zip the three files inside `examples/handover` together. The manifest is named `tincan.xml`.
2. Turn editing on in a course. Choose **Add an activity or resource → xAPI Trail**, name the activity and upload the package.
3. To use its result in learning paths, enable Moodle completion tracking and select **Receive a completed or passed outcome from the package** under the activity’s automatic completion conditions.
4. As a learner, select **Start learning**, choose a handover note and save a checkpoint. Return to the activity and reopen it. Your choice is restored. Submit the note that names an owner and deadline.
5. As a trainer, open **Learner progress**. The report shows active enrolled participants included in Moodle completion reports, including those who have yet to start, their outcome, latest scaled score and last activity. Group selection applies to the screen and CSV download.

## Questions you can answer in Moodle

Open **xAPI Trail help** from an activity or the package checker for an in-course guide covering eleven common questions.

| Question | Where to look |
| --- | --- |
| Will Moodle accept this ZIP? | Open **Check a package** from the activity editor or an existing activity as a course author. See its manifest, launch file, activity identifier and expanded size. A format error explains what to change. Structural checks do not run the course. |
| Did my checkpoint reach Moodle? | Open **What has Moodle recorded?** on the activity page. The number of stored resume documents tells you whether any state remains. Relaunch the package to check that it restores the right place. |
| I finished a question. Why does the activity still say *In progress*? | Read the recorded outcome and number of accepted statements. Question-level results and saved state can exist before the package sends a completion or pass for the root activity. Check the package completion trigger and the Moodle activity completion setting. |
| Is a blank score the same as zero? | A blank report cell means Moodle has not received a scaled score for the root activity. An explicit zero appears as zero. The score is the latest received value. |
| Who needs a follow-up? | In **Learner progress**, select a group and a status. Select a participant to inspect their tracking details. **Download CSV** exports the same filtered roster across all pages. **Passed** takes precedence over **Completed** in the status counts. |
| What can I share with a maintainer? | As a course author, try the package on your own registration and choose **Download my test summary (JSON)**. The file contains plugin and Moodle versions, recorded outcomes, counts and the scaled score. It omits names, account identifiers, URLs, answers and resume contents. |
| Can this show every slide visited or answer given? | Tracking retains statement receipts and aggregate outcomes. A historical click-by-click or question-level report cannot be reconstructed from those receipts. |

## Compatibility evidence

The bundled shift-handover course has a reproducible test covering package inspection, launch, checkpoint restore, pass, score, Moodle completion, group-scoped reporting and CSV. A package that passes structural inspection still needs a learner test.

| Export | Evidence |
| --- | --- |
| Bundled Tin Can shift-handover ZIP | See the acceptance run for the release commit. Source is in `examples/handover`. |
| Storyline 360, Rise 360, Adobe Captivate | Publisher-specific exports await testing. Check each export and completion setting separately. |
| SCORM or cmi5 | The checker recognises their common manifests and provides guidance. The player accepts the single-activity Tin Can profile described below. |

To contribute a compatibility result, open an issue with publisher and version, export settings, Moodle and plugin versions, and individual results for launch, save, resume, outcome and score. A small redistributable synthetic course lets others repeat the test. Share only samples you have permission to distribute.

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
