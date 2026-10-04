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

namespace local_slxdcategorymedia\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_slxdcategorymedia\api;

/**
 * Form with the icon and the header photo of a course category (one file manager each).
 *
 * @package    local_slxdcategorymedia
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class media_form extends \moodleform {
    /**
     * Defines the form.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement(
            'filemanager',
            'icon_filemanager',
            get_string('icon', 'local_slxdcategorymedia'),
            null,
            api::get_filemanager_options(api::ICON)
        );
        $mform->addHelpButton('icon_filemanager', 'icon', 'local_slxdcategorymedia');

        $mform->addElement(
            'filemanager',
            'banner_filemanager',
            get_string('banner', 'local_slxdcategorymedia'),
            null,
            api::get_filemanager_options(api::BANNER)
        );
        $mform->addHelpButton('banner_filemanager', 'banner', 'local_slxdcategorymedia');

        $this->add_action_buttons();
    }
}
