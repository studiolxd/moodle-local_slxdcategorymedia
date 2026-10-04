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

/**
 * Callbacks of local_slxdcategorymedia.
 *
 * @package    local_slxdcategorymedia
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_slxdcategorymedia\api;

/**
 * Adds the "Category images" link to the administration menu of a course category.
 *
 * @param navigation_node $navigation Category administration node.
 * @param context $context Context of the category.
 */
function local_slxdcategorymedia_extend_navigation_category_settings(navigation_node $navigation, context $context): void {
    if ($context->contextlevel != CONTEXT_COURSECAT || !has_capability('local/slxdcategorymedia:manage', $context)) {
        return;
    }
    $navigation->add(
        get_string('categoryimages', 'local_slxdcategorymedia'),
        new moodle_url('/local/slxdcategorymedia/manage.php', ['id' => $context->instanceid]),
        navigation_node::TYPE_SETTING,
        null,
        'local_slxdcategorymedia',
        new pix_icon('i/files', '')
    );
}

/**
 * Serves the icon and the header photo of a course category.
 *
 * They are shown wherever the category is (the public course catalogue too), so they are served to everybody who can
 * see the category, as the category description: login is only required when the site forces it. SVG icons are
 * downloaded instead of displayed when opened directly (core send_stored_file()), but they still work as images.
 *
 * @param stdClass $course Course object (the site).
 * @param stdClass|null $cm Course module (unused).
 * @param context $context Context of the file.
 * @param string $filearea File area.
 * @param array $args Extra arguments: revision (ignored), then the file name.
 * @param bool $forcedownload Whether to force the download.
 * @param array $options Additional options affecting the file serving.
 * @return bool False if the file is not found (otherwise the file is sent and the script ends).
 */
function local_slxdcategorymedia_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $CFG;

    if ($context->contextlevel != CONTEXT_COURSECAT || !in_array($filearea, api::FILEAREAS, true)) {
        return false;
    }
    if ($CFG->forcelogin) {
        require_login(null, false);
    }
    // Hidden categories only for those who can see them.
    if (!core_course_category::get($context->instanceid, IGNORE_MISSING)) {
        return false;
    }

    // The first argument is the revision (time modified of the file), which only busts caches.
    array_shift($args);
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, api::COMPONENT, $filearea, 0, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }

    // The URL changes with the file, so it can be cached for a long time.
    $options['cacheability'] = $options['cacheability'] ?? 'public';
    $options['immutable'] = true;
    send_stored_file($file, YEARSECS, 0, $forcedownload, $options);
}
