<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Access to the editing user's package upload.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\local;

/** Open a private temporary copy of a Moodle draft file. */
final class draft {
    public static function open(int $draftid): \ZipArchive {
        global $USER;
        $files = get_file_storage()->get_area_files(\context_user::instance($USER->id)->id,
            'user', 'draft', $draftid, 'id', false);
        $file = reset($files);
        if (!$draftid || count($files) !== 1 || $file->get_filesize() > 67108864) {
            throw new \moodle_exception('invalidpackage', 'xapitrail');
        }
        $path = make_request_directory() . '/package.zip';
        if (!$file->copy_content_to($path)) {
            throw new \moodle_exception('invalidpackage', 'xapitrail');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            throw new \moodle_exception('invalidpackage', 'xapitrail');
        }
        return $zip;
    }
}
