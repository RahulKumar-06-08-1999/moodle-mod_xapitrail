# xAPI Trail for Moodle

Created and maintained by **[Rahul Kumar](https://github.com/RahulKumar-06-08-1999)** · Moodle activity · GPL-3.0-or-later

**Give trainers a course-level answer to “Who finished?”** A course author uploads a trusted single-activity Tin Can ZIP. Learners can resume a saved checkpoint when the package supports it. Trainers can filter outcomes by group and export them to CSV. Moodle stores the tracking data on the site.

[Download the beta](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/releases/tag/v0.0.1-beta) · [Try the shift-handover exercise](#try-the-included-course) · [Test results](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/actions/workflows/moodle.yml) · [Feedback](#feedback-and-contributions)

[Try the interactive trainer report](https://rahulkumar-06-08-1999.github.io/moodle/xapi-trail/#demo) · [Installation guide and walkthrough](https://rahulkumar-06-08-1999.github.io/moodle/xapi-trail/) · [Roadmap](https://rahulkumar-06-08-1999.github.io/moodle/#roadmap)

## Beta status

| As of 30 December 2026 | Current status |
| --- | --- |
| Moodle Marketplace | Automated checks passed. Human approval is pending. |
| External use | The maintainer has received no confirmed reports of production use by other sites. |

If you try a learning package, [share a compatibility result](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/issues/new?template=compatibility.yml) with the Moodle version and what happened at launch, resume and completion.

![The fictional shift-handover exercise showing a learner's pass and recorded score](https://raw.githubusercontent.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/main/.github/preview/learner-progress.png)

The [public acceptance workflow](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/actions/workflows/moodle.yml) installs the release package into disposable Moodle sites and tests the included course in Chromium. Its matrix covers Moodle 4.5 and 5.2 on PostgreSQL, upgrades from earlier preview builds, and Moodle 5.2 on MySQL 8.4.

## Is this activity right for your course?

A training manager wants to know which colleagues finished a handover exercise. The course author has a trusted single-activity Tin Can ZIP. A learner can start it on Monday, save a checkpoint if the package supports it and return on Tuesday. When the package reports a pass, the trainer sees that outcome in Moodle and can export the group’s progress. The included practice ZIP lets you try this with fictional data.

| Your role | Your first step |
| --- | --- |
| Site administrator | Install the module, enable completion tracking if needed and give package-authoring access to trusted staff. |
| Course author | Use **Check a package**, add the activity and try launch, resume and completion with a test account. |
| Learner | Open the activity and follow the learning package’s save and finish controls. |
| Trainer | Open **Learner progress**, select a group or status and download the matching CSV. |

For SCORM packages use Moodle’s SCORM activity. Teams needing a standalone LRS, offline clients or multi-activity cmi5 should review the compatibility section before installing.

## Install

Download the plugin ZIP from the [releases page](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/releases). In **Site administration → Plugins → Install plugins**, upload the ZIP and follow Moodle’s installation steps. For a manual installation, place the plugin in `mod/xapitrail` under Moodle’s web root and visit **Site administration → Notifications**. In Moodle 5.1 and later the web root is the `public` directory. PHP needs the ZIP and DOM extensions. Enable slash arguments and configure the web server to forward PHP path information.

## Try the included course

1. In the activity editor, open **Check a package in a new tab** and select **Download the shift-handover practice ZIP**. Use that file in the checker or upload it in the editor. The same example is available from the GitHub release.
2. Turn editing on in a course. Choose **Add an activity or resource → xAPI Trail**, name the activity and upload the package.
3. To use its result in learning paths, enable Moodle completion tracking and select **Receive a completed or passed outcome from the package** under the activity’s automatic completion conditions.
4. As a learner, select **Start learning**, choose a handover note and save a checkpoint. Return to the activity and reopen it. Your choice is restored. Submit the note that names an owner and deadline.
5. As a trainer, open **Learner progress**. The report shows active enrolled participants included in Moodle completion reports, including those who have yet to start, their outcome, latest scaled score and last activity. Group selection applies to the screen and CSV download.

**Last activity** includes opening or reopening the package, saving or removing a checkpoint, and recording a new statement. On upgrade, retained checkpoints can supply a more recent date for existing learners.

## Questions you can answer in Moodle

**How is my group doing?** Open **Learner progress**. The summary follows your group, name and status filters across all pages. It shows the share who completed or passed, average scaled score and average reported duration. Each average gives its own sample size. A reported zero counts and an absent value stays blank. CSV contains the individual durations in seconds.

The package controls the meaning of time. xAPI Trail keeps the latest root activity duration in whole seconds, including zero. It accepts fixed-length days, hours, minutes and seconds. A duration may describe just one session. Time spent with a tab open, calendar months or years, and individual question durations do not contribute to the average.

Open **xAPI Trail help** from an activity or the package checker for an in-course guide covering common questions.

| Question | Where to look |
| --- | --- |
| Will Moodle accept this ZIP? | Open **Check a package** from the activity editor or an existing activity as a course author. See its manifest, launch file, activity identifier and expanded size. A format error explains what to change. Structural checks do not run the course. |
| Did my checkpoint reach Moodle? | Open **What has Moodle recorded?** on the activity page. The number of stored resume documents tells you whether any state remains. Relaunch the package to check that it restores the right place. |
| I finished a question. Why does the activity still say *In progress*? | Read the recorded outcome and number of accepted statements. Question-level results and saved state can exist before the package sends a completion or pass for the root activity. Check the package completion trigger and the Moodle activity completion setting. |
| Is a blank score the same as zero? | A blank report cell means Moodle has not received a scaled score for the root activity. An explicit zero appears as zero. The score is the latest received value. |
| Who needs a follow-up? | In **Learner progress**, select a group and a status. Search by first or last name, then select a participant to inspect their tracking details. **Download CSV** exports matching learners across all pages. **Passed** takes precedence over **Completed** in the status counts. |
| How can I reuse a course for the next group? | Back up any records you need first. In Moodle's **Reset course** form, expand **xAPI Trail** and select the option to delete learner progress. It starts unchecked. A reset with this option permanently removes registrations, scores, checkpoints and receipts for all xAPI Trail activities in this course. Activities and package files remain. Select Moodle's separate completion reset option if needed. |
| What can I share with a maintainer? | As a course author, try the package on your own registration and choose **Download my test summary (JSON)**. The file contains plugin and Moodle versions, recorded outcomes, counts and the scaled score. It omits names, account identifiers, URLs, answers and resume contents. |
| Can this show every slide visited or answer given? | Tracking retains statement receipts and aggregate outcomes. A historical click-by-click or question-level report cannot be reconstructed from those receipts. |

## Compatibility evidence

The bundled shift-handover course has a reproducible test covering package inspection, launch, checkpoint restore, pass, score, Moodle completion, group-scoped reporting and CSV. A package that passes structural inspection still needs a learner test.

| Export | Evidence |
| --- | --- |
| Bundled Tin Can shift-handover ZIP | See the acceptance run for the release commit. Source is in `examples/handover`. |
| [Independent Tin Can example](https://github.com/jerry42/xapi-package/tree/0c18e1479136b0a5fbd5fb18de75b32310e7629e) | The browser test configures a local lesson and activity ID and uses the example's TinCanJS library to save and recover a checkpoint, then send completion. This fixture runs only on disposable test sites. |
| Articulate Storyline 360 | The single-slide sample launched twice and reported completion. It provided no checkpoint to test resume. |
| Articulate Rise | The player wrote state 32 times and retrieved it three times after reopening. It remained in progress. Completion still needs verification. |
| Adobe Captivate | The sample used the alternate request format, saved state and retrieved it twice after reopening. The activity reached Completed and the sample also sent a failed statement. Passing the assessment is a separate outcome. |
| SCORM or cmi5 | The checker recognises their common manifests and provides guidance. The player accepts the single-activity Tin Can profile described below. |

The [publisher test run](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/actions/runs/52807016310) covered one public example per product on a disposable Moodle 5.2 site. The [test script](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/blob/850c1df/.github/ci/interop_publishers.py) identifies each version of the sample. State retrieval alone does not confirm where the player resumes. Test your own export settings and completion criteria.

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

## Feedback and contributions

[Share an independent site trial](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/issues/new?template=site-trial.yml). Mention the Moodle build and export tool, and whether you could start, resume and complete the lesson. Reporting is voluntary and public. Omit site addresses, learner data and private packages.

| What you want to share | How to reach Rahul Kumar |
| --- | --- |
| Something went wrong | [Report a bug](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/issues/new?template=bug.yml) with the Moodle version, plugin version and steps. |
| A feature would help your team | [Suggest a feature](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/issues/new?template=feature.yml) or add your use case to an existing idea. |
| You tested an authoring tool | [Share a compatibility result](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/issues/new?template=compatibility.yml) using a synthetic course. |
| A suspected security or privacy issue | [Send a private report](https://github.com/RahulKumar-06-08-1999/moodle-mod_xapitrail/security/advisories/new). |

Contributions are welcome. For a code change, explain the user-facing outcome, link the relevant issue and describe how you tested it. For public examples and screenshots, use fictional site and learner data.

## Maintainer and reuse

Rahul Kumar maintains this project. The source and bundled examples are available under the GNU General Public License, version 3 or later. You may use, study, modify and redistribute them under that licence. Keep applicable copyright and licence notices, identify modifications and supply corresponding source when the licence requires it. See [COPYING](COPYING).

Please identify the maintainer of a modified distribution and link back to the upstream project so users know where to get support. The project name identifies the upstream release. A fork should clearly describe its relationship to upstream. Images and learning packages uploaded by a site administrator or author retain their own applicable rights.
