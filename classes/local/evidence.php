<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Explain the recorded signals for a single learner registration.
 *
 * @package    mod_xapitrail
 * @copyright  2026 Rahul Kumar and xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */


namespace mod_xapitrail\local;

/** Build a small, identifier-free snapshot for display and optional author testing. */
final class evidence {
    /** Return counts and recorded outcomes. The caller authorises access to the attempt. */
    public static function snapshot(?\stdClass $attempt): array {
        global $DB;
        $receipts = 0;
        $states = 0;
        if ($attempt) {
            $where = ['attemptid' => $attempt->id];
            $receipts = $DB->count_records('xapitrail_receipt', $where);
            $states = $DB->count_records('xapitrail_state', $where);
        }
        $reason = 'unopened';
        if ($attempt) {
            if ($attempt->passed) {
                $reason = 'passed';
            } else if ($attempt->completed) {
                $reason = 'completed';
            } else if ($receipts) {
                $reason = 'pending';
            } else {
                $reason = $states ? 'saved' : 'opened';
            }
        }
        return ['reason' => $reason, 'acceptedstatements' => $receipts, 'storedstates' => $states,
            'completed' => !empty($attempt->completed), 'passed' => !empty($attempt->passed),
            'scorepercent' => isset($attempt->score) ? (float) $attempt->score : null];
    }

    /** Render the same explanation on the learner and trainer screens. */
    public static function render(array $snapshot): string {
        $items = '';
        foreach (['acceptedstatements', 'storedstates', 'scorepercent'] as $key) {
            $value = $snapshot[$key];
            if ($key === 'scorepercent') {
                $value = $value === null ? get_string('scorenotreceived', 'xapitrail') : format_float($value, 1) . '%';
            }
            $items .= \html_writer::tag('dt', get_string($key, 'xapitrail')) . \html_writer::tag('dd', s((string) $value));
        }
        return \html_writer::tag('details', \html_writer::tag('summary', get_string('trackingdetails', 'xapitrail'))
            . \html_writer::tag('p', get_string('evidence' . $snapshot['reason'], 'xapitrail'))
            . \html_writer::tag('dl', $items));
    }
}
