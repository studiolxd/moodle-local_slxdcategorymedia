<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_slxdcategorymedia;

use core\context\coursecat as context_coursecat;
use core\url;
use stored_file;

/**
 * Public API: the icon and the header photo of a course category.
 *
 * The files are stored in the context of the category (file areas "icon" and "banner", item 0, one file each), so
 * they are deleted together with the category. Themes and other plugins should only use this class:
 *
 *     if (class_exists(\local_slxdcategorymedia\api::class)) {
 *         $url = \local_slxdcategorymedia\api::get_icon_url($categoryid);
 *     }
 *
 * @package    local_slxdcategorymedia
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api {
    /** @var string Component of the files. */
    public const COMPONENT = 'local_slxdcategorymedia';

    /** @var string File area of the icon (SVG or PNG with transparency, one colour). */
    public const ICON = 'icon';

    /** @var string File area of the header photo (JPEG, PNG or WebP). */
    public const BANNER = 'banner';

    /** @var string[] File areas of the plugin. */
    public const FILEAREAS = [self::ICON, self::BANNER];

    /** @var string[][] Accepted file types by file area. */
    public const ACCEPTED_TYPES = [
        self::ICON => ['.svg', '.png'],
        self::BANNER => ['.jpg', '.jpeg', '.png', '.webp'],
    ];

    /**
     * Returns the URL of the icon of a category.
     *
     * @param int $categoryid Category id.
     * @return url|null Null when the category has no icon or does not exist.
     */
    public static function get_icon_url(int $categoryid): ?url {
        return self::get_file_url($categoryid, self::ICON);
    }

    /**
     * Returns the URL of the header photo of a category.
     *
     * @param int $categoryid Category id.
     * @return url|null Null when the category has no photo or does not exist.
     */
    public static function get_banner_url(int $categoryid): ?url {
        return self::get_file_url($categoryid, self::BANNER);
    }

    /**
     * Returns the URL of the file of one of the file areas of a category.
     *
     * The URL carries the time the file was modified in place of the item id (always 0), so that browsers and proxies
     * can keep it for a long time and still get the new file when it is replaced.
     *
     * @param int $categoryid Category id.
     * @param string $filearea One of FILEAREAS.
     * @return url|null Null when there is no file.
     */
    public static function get_file_url(int $categoryid, string $filearea): ?url {
        $file = self::get_file($categoryid, $filearea);
        if (!$file) {
            return null;
        }
        return url::make_pluginfile_url(
            $file->get_contextid(),
            self::COMPONENT,
            $filearea,
            $file->get_timemodified(),
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * Returns the file of one of the file areas of a category.
     *
     * @param int $categoryid Category id.
     * @param string $filearea One of FILEAREAS.
     * @return stored_file|null Null when there is no file or the category does not exist.
     */
    public static function get_file(int $categoryid, string $filearea): ?stored_file {
        self::validate_filearea($filearea);
        $context = context_coursecat::instance($categoryid, IGNORE_MISSING);
        if (!$context) {
            return null;
        }
        $files = get_file_storage()->get_area_files($context->id, self::COMPONENT, $filearea, 0, 'filename', false);
        return $files ? reset($files) : null;
    }

    /**
     * Replaces the file of one of the file areas of a category with a file of the server (e.g. from a set-up script).
     *
     * @param int $categoryid Category id.
     * @param string $filearea One of FILEAREAS.
     * @param string $pathname Path of the file.
     * @param string|null $filename Name of the stored file (by default, the name of the file).
     * @return stored_file The new file.
     */
    public static function set_file_from_pathname(
        int $categoryid,
        string $filearea,
        string $pathname,
        ?string $filename = null
    ): stored_file {
        global $USER;
        self::validate_filearea($filearea);
        $filename = clean_param($filename ?? basename($pathname), PARAM_FILE);
        $extension = '.' . \core_text::strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!is_readable($pathname) || !in_array($extension, self::ACCEPTED_TYPES[$filearea], true)) {
            throw new \invalid_parameter_exception("Not a readable {$filearea} file: {$pathname}");
        }
        $context = context_coursecat::instance($categoryid);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, self::COMPONENT, $filearea, 0);
        return $fs->create_file_from_pathname([
            'contextid' => $context->id,
            'component' => self::COMPONENT,
            'filearea' => $filearea,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
            'userid' => isloggedin() ? $USER->id : null,
        ], $pathname);
    }

    /**
     * Removes the file of one of the file areas of a category.
     *
     * @param int $categoryid Category id.
     * @param string $filearea One of FILEAREAS.
     */
    public static function delete_file(int $categoryid, string $filearea): void {
        self::validate_filearea($filearea);
        $context = context_coursecat::instance($categoryid, IGNORE_MISSING);
        if ($context) {
            get_file_storage()->delete_area_files($context->id, self::COMPONENT, $filearea, 0);
        }
    }

    /**
     * Options of the file manager of a file area (one file of the accepted types).
     *
     * @param string $filearea One of FILEAREAS.
     * @return array
     */
    public static function get_filemanager_options(string $filearea): array {
        global $CFG;
        require_once($CFG->dirroot . '/repository/lib.php'); // FILE_INTERNAL.
        self::validate_filearea($filearea);
        return [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => $CFG->maxbytes,
            'accepted_types' => self::ACCEPTED_TYPES[$filearea],
            'return_types' => FILE_INTERNAL,
        ];
    }

    /**
     * Throws an exception if a file area is not one of the plugin.
     *
     * @param string $filearea File area.
     */
    protected static function validate_filearea(string $filearea): void {
        if (!in_array($filearea, self::FILEAREAS, true)) {
            throw new \coding_exception("Unknown file area of local_slxdcategorymedia: {$filearea}");
        }
    }
}
