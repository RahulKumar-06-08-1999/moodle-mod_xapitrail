<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Validates single-activity Tin Can archives and imports their files.
 *
 * @package    mod_xapitrail
 * @copyright  2026 xAPI Trail contributors
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace mod_xapitrail\local;

use ZipArchive;

/** Package inspection does not execute published course content. */
final class package {
    /** Inspect paths, manifest and expansion limits before writing any files. */
    public static function inspect(ZipArchive $zip): array {
        $bad = static fn(string $reason) => new \moodle_exception('check' . $reason, 'xapitrail');
        if ($zip->numFiles < 2 || $zip->numFiles > 3000) {
            throw $bad('entrycount');
        }
        $paths = [];
        $seen = [];
        $manifests = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->statIndex($i);
            $path = $entry['name'];
            $total += $entry['size'];
            if ($total > 256 * 1024 * 1024 || $entry['size'] > 64 * 1024 * 1024 || strlen($path) > 700) {
                throw $bad('limits');
            }
            $parts = explode('/', rtrim($path, '/'));
            foreach ($parts as $part) {
                if ($part === '' || $part === '.' || $part === '..' || strlen($part) > 220 ||
                        preg_match('~[\\\\\x00-\x1f\x7f:#?%]~', $part) || clean_param($part, PARAM_FILE) !== $part) {
                    throw $bad('path');
                }
            }
            $key = \core_text::strtolower(rtrim($path, '/'));
            if (isset($seen[$key])) {
                throw $bad('duplicate');
            }
            $seen[$key] = true;
            if (str_ends_with($path, '/')) {
                continue;
            }
            $paths[] = $path;
            if (strtolower(basename($path)) === 'tincan.xml') {
                $manifests[] = $path;
            }
        }
        if (!$manifests) {
            $files = array_map(static fn($path) => strtolower(basename($path)), $paths);
            if (in_array('cmi5.xml', $files, true)) {
                throw $bad('cmi5');
            }
            if (in_array('imsmanifest.xml', $files, true)) {
                throw $bad('ims');
            }
            throw $bad('missingmanifest');
        }
        if (count($manifests) !== 1) {
            throw $bad('manymanifests');
        }
        if ($zip->statName($manifests[0])['size'] > 262144) {
            throw $bad('manifestxml');
        }
        $xml = $zip->getFromName($manifests[0]);
        if ($xml === false || $xml === '' || str_contains($xml, "\0") || stripos($xml, '<!DOCTYPE') !== false) {
            throw $bad('manifestxml');
        }
        $doc = new \DOMDocument();
        if (!@$doc->loadXML($xml, LIBXML_NONET) || $doc->doctype) {
            throw $bad('manifestxml');
        }
        $xpath = new \DOMXPath($doc);
        $activities = $xpath->query('/*[local-name()="tincan"]/*[local-name()="activities"]/*[local-name()="activity"][*[local-name()="launch"]]');
        if ($activities->length !== 1) {
            throw $bad('activitycount');
        }
        $activity = $activities->item(0);
        $id = trim($activity->getAttribute('id'));
        $entrypoint = rawurldecode(trim($xpath->evaluate('string(*[local-name()="launch"][1])', $activity)));
        $dir = dirname($manifests[0]);
        $launch = ($dir === '.' ? '' : $dir . '/') . preg_replace('~^(\./)+~', '', $entrypoint);
        if (!preg_match('~^[a-z][a-z0-9+.-]*:[^\s]+$~iD', $id) || strlen($id) > 2048) {
            throw $bad('iri');
        }
        if (!in_array($launch, $paths, true) || !preg_match('~\.html?$~iD', $launch)) {
            throw $bad('launchpath');
        }
        return ['activityiri' => $id, 'launchpath' => $launch, 'paths' => $paths,
            'manifest' => $manifests[0], 'expandedbytes' => $total];
    }

    /** Copy one archive member at a time into Moodle's file pool. */
    public static function import(ZipArchive $zip, array $paths, int $contextid): void {
        $fs = get_file_storage();
        $tempdir = make_request_directory();
        $tempfile = $tempdir . '/member';
        foreach ($paths as $path) {
            $source = $zip->getStream($path);
            $output = fopen($tempfile, 'wb');
            try {
                if (!$source || !$output || stream_copy_to_stream($source, $output, 67108865) !== $zip->statName($path)['size']) {
                    throw new \moodle_exception('invalidpackage', 'xapitrail');
                }
            } finally {
                if ($source) {
                    fclose($source);
                }
                if ($output) {
                    fclose($output);
                }
            }
            $dir = dirname($path);
            $fs->create_file_from_pathname(['contextid' => $contextid, 'component' => 'mod_xapitrail',
                'filearea' => 'content', 'itemid' => 0, 'filepath' => $dir === '.' ? '/' : '/' . $dir . '/',
                'filename' => basename($path)], $tempfile);
        }
    }
}
