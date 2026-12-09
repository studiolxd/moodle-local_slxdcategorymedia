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

use PHPUnit\Framework\Attributes\CoversFunction;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/slxdcategorymedia/lib.php');

#[CoversFunction('local_slxdcategorymedia_extend_navigation_category_settings')]
/**
 * Tests for the callbacks and the capability of local_slxdcategorymedia.
 *
 * @package    local_slxdcategorymedia
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::local_slxdcategorymedia_extend_navigation_category_settings
 */
final class lib_test extends \advanced_testcase {
    /**
     * Runs the navigation callback on an empty category administration node.
     *
     * @param \context $context Context of the category.
     * @return \navigation_node|false The node added by the plugin, or false.
     */
    private function navigation_node(\context $context) {
        $root = new \navigation_node(['text' => 'Category administration', 'key' => 'categorysettings']);
        local_slxdcategorymedia_extend_navigation_category_settings($root, $context);
        return $root->get('local_slxdcategorymedia');
    }

    /**
     * Managers (and admins) get the "Category images" link to the page of the category.
     */
    public function test_navigation_for_managers(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $context = \core\context\coursecat::instance($category->id);
        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id, $context->id);

        foreach ([get_admin(), $manager] as $user) {
            $this->setUser($user);
            $node = $this->navigation_node($context);
            $this->assertNotFalse($node);
            $this->assertSame(get_string('categoryimages', 'local_slxdcategorymedia'), $node->text);
            $this->assertEquals(
                new \moodle_url('/local/slxdcategorymedia/manage.php', ['id' => $category->id]),
                $node->action
            );
        }
    }

    /**
     * Other users (course creators, teachers, visitors) get no link and do not have the capability.
     */
    public function test_navigation_for_others(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $context = \core\context\coursecat::instance($category->id);
        $creator = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('coursecreator', $creator->id, $context->id);
        $user = $this->getDataGenerator()->create_user();

        foreach ([$creator, $user] as $who) {
            $this->setUser($who);
            $this->assertFalse($this->navigation_node($context));
            $this->assertFalse(has_capability('local/slxdcategorymedia:manage', $context));
        }
        $this->setGuestUser();
        $this->assertFalse($this->navigation_node($context));
    }

    /**
     * The capability is granted to managers of a parent category too, and follows moodle/category:manage.
     */
    public function test_capability_inherited(): void {
        $this->resetAfterTest();
        $parent = $this->getDataGenerator()->create_category();
        $child = $this->getDataGenerator()->create_category(['parent' => $parent->id]);
        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id, \core\context\coursecat::instance($parent->id)->id);

        $childcontext = \core\context\coursecat::instance($child->id);
        $this->assertTrue(has_capability('local/slxdcategorymedia:manage', $childcontext, $manager));
        $this->assertTrue(has_capability('moodle/category:manage', $childcontext, $manager));
    }
}
