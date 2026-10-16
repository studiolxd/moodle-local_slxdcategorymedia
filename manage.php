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
 * Icon and header photo of a course category.
 *
 * @package    local_slxdcategorymedia
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Load Moodle config. __DIR__ resolves symlinks, so the standard
// '../../config.php' breaks when this plugin dir is symlinked into
// Moodle for development. Resolve config.php via the web document root
// (the Moodle web root in both the legacy and 5.x `public/` layouts);
// fall back to the relative path for CLI / non-symlinked installs.
require_once(
    (!empty($_SERVER['DOCUMENT_ROOT'])
        && is_file(rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php'))
        ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php'
        : __DIR__ . '/../../config.php'
);
require_once($CFG->libdir . '/filelib.php');

use local_slxdcategorymedia\api;
use local_slxdcategorymedia\form\media_form;

$id = required_param('id', PARAM_INT);
$category = core_course_category::get($id, MUST_EXIST, true);
$context = context_coursecat::instance($category->id);

require_login();
require_capability('local/slxdcategorymedia:manage', $context);

$url = new moodle_url('/local/slxdcategorymedia/manage.php', ['id' => $category->id]);
$categoryurl = new moodle_url('/course/index.php', ['categoryid' => $category->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_category_by_id($category->id);
$PAGE->set_pagelayout('admin');
$PAGE->set_pagetype('local-slxdcategorymedia-manage');
$title = get_string('categoryimages', 'local_slxdcategorymedia');
$PAGE->set_title($title . moodle_page::TITLE_SEPARATOR . $category->get_formatted_name());
$PAGE->set_heading($category->get_formatted_name());
$PAGE->navbar->add($title, $url);

$data = (object) ['id' => $category->id];
foreach (api::FILEAREAS as $filearea) {
    file_prepare_standard_filemanager(
        $data,
        $filearea,
        api::get_filemanager_options($filearea),
        $context,
        api::COMPONENT,
        $filearea,
        0
    );
}
$form = new media_form($url);
$form->set_data($data);

if ($form->is_cancelled()) {
    redirect($categoryurl);
} else if ($formdata = $form->get_data()) {
    foreach (api::FILEAREAS as $filearea) {
        file_postupdate_standard_filemanager(
            $formdata,
            $filearea,
            api::get_filemanager_options($filearea),
            $context,
            api::COMPONENT,
            $filearea,
            0
        );
    }
    redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$iconurl = api::get_icon_url($category->id);
$bannerurl = api::get_banner_url($category->id);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_slxdcategorymedia/manage', [
    'heading' => $title,
    'categoryname' => $category->get_formatted_name(),
    'categoryurl' => $categoryurl->out(false),
    'iconurl' => $iconurl ? $iconurl->out(false) : '',
    'bannerurl' => $bannerurl ? $bannerurl->out(false) : '',
    'form' => $form->render(),
]);
echo $OUTPUT->footer();
