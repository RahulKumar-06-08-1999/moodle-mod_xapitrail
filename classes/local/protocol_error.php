<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * HTTP error from the scoped xAPI receiver.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\local;

/** Exception messages are fixed protocol diagnostics. */
class protocol_error extends \RuntimeException {
}
