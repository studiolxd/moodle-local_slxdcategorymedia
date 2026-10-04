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

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the public API of local_slxdcategorymedia.
 *
 * @package    local_slxdcategorymedia
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdcategorymedia\api
 */
#[CoversClass(api::class)]
final class api_test extends \advanced_testcase {
    /** @var string Test icon. */
    private const ICON = __DIR__ . '/fixtures/icon.svg';

    /** @var string Test photo. */
    private const PHOTO = __DIR__ . '/fixtures/photo.jpg';

    /**
     * A category without images has no URLs.
     */
    public function test_no_images(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();

        $this->assertNull(api::get_icon_url($category->id));
        $this->assertNull(api::get_banner_url($category->id));
        $this->assertNull(api::get_file($category->id, api::ICON));
    }

    /**
     * A category that does not exist has no URLs either (no exception).
     */
    public function test_missing_category(): void {
        $this->resetAfterTest();
        $this->assertNull(api::get_icon_url(999999));
        $this->assertNull(api::get_banner_url(999999));
    }

    /**
     * The URLs point to the files of the category, with the revision in place of the item id.
     */
    public function test_urls(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $other = $this->getDataGenerator()->create_category();
        $context = \core\context\coursecat::instance($category->id);

        $icon = api::set_file_from_pathname($category->id, api::ICON, self::ICON);
        $photo = api::set_file_from_pathname($category->id, api::BANNER, self::PHOTO, 'header.jpg');

        $iconurl = api::get_icon_url($category->id)->out(false);
        $this->assertStringContainsString(
            "/pluginfile.php/{$context->id}/local_slxdcategorymedia/icon/{$icon->get_timemodified()}/icon.svg",
            $iconurl
        );
        $bannerurl = api::get_banner_url($category->id)->out(false);
        $this->assertStringContainsString(
            "/pluginfile.php/{$context->id}/local_slxdcategorymedia/banner/{$photo->get_timemodified()}/header.jpg",
            $bannerurl
        );

        // The images belong to their category only.
        $this->assertNull(api::get_icon_url($other->id));
        $this->assertNull(api::get_banner_url($other->id));
    }

    /**
     * Setting a file replaces the previous one: each area keeps one file.
     */
    public function test_set_file_replaces(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $context = \core\context\coursecat::instance($category->id);

        api::set_file_from_pathname($category->id, api::BANNER, self::PHOTO, 'first.jpg');
        api::set_file_from_pathname($category->id, api::BANNER, self::PHOTO, 'second.jpg');

        $files = get_file_storage()->get_area_files($context->id, api::COMPONENT, api::BANNER, 0, 'filename', false);
        $this->assertSame(['second.jpg'], array_values(array_map(fn($file) => $file->get_filename(), $files)));
        $this->assertSame('second.jpg', api::get_file($category->id, api::BANNER)->get_filename());
        $this->assertSame(sha1_file(self::PHOTO), api::get_file($category->id, api::BANNER)->get_contenthash());
    }

    /**
     * Files of a type that the area does not accept are rejected.
     */
    public function test_set_file_rejects_other_types(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();

        $this->expectException(\invalid_parameter_exception::class);
        api::set_file_from_pathname($category->id, api::ICON, self::PHOTO);
    }

    /**
     * Unknown file areas are a coding error.
     */
    public function test_unknown_filearea(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();

        $this->expectException(\coding_exception::class);
        api::get_file($category->id, 'description');
    }

    /**
     * Deleting a file leaves the area empty.
     */
    public function test_delete_file(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        api::set_file_from_pathname($category->id, api::ICON, self::ICON);
        api::set_file_from_pathname($category->id, api::BANNER, self::PHOTO);

        api::delete_file($category->id, api::ICON);

        $this->assertNull(api::get_icon_url($category->id));
        $this->assertNotNull(api::get_banner_url($category->id));
    }

    /**
     * The images are deleted together with their category.
     */
    public function test_files_deleted_with_category(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $contextid = \core\context\coursecat::instance($category->id)->id;
        api::set_file_from_pathname($category->id, api::ICON, self::ICON);
        api::set_file_from_pathname($category->id, api::BANNER, self::PHOTO);

        \core_course_category::get($category->id)->delete_full(false);

        $this->assertTrue(get_file_storage()->is_area_empty($contextid, api::COMPONENT, api::ICON));
        $this->assertTrue(get_file_storage()->is_area_empty($contextid, api::COMPONENT, api::BANNER));
    }

    /**
     * The file managers take one file of the accepted types.
     */
    public function test_filemanager_options(): void {
        $this->assertSame(1, api::get_filemanager_options(api::ICON)['maxfiles']);
        $this->assertSame(['.svg', '.png'], api::get_filemanager_options(api::ICON)['accepted_types']);
        $this->assertSame(['.jpg', '.jpeg', '.png', '.webp'], api::get_filemanager_options(api::BANNER)['accepted_types']);
    }
}
