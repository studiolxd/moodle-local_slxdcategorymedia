# Category images (`local_slxdcategorymedia`)

Español: [README.es.md](README.es.md)

Moodle local plugin that adds two images to each **course category**, stored in the category itself:

- **Icon**: SVG, or PNG with transparency, in a single colour (the theme can colour it with CSS).
- **Header photo**: JPEG, PNG or WebP, to be shown as a wide band behind the title of the category page.

Moodle (up to 5.3) has no custom fields for categories; this plugin fills that gap for images. It does not display anything
by itself: **the theme** (or another plugin) decides where to use them through its API. Developed by Studio LXD; it is
generic (no texts or data of any particular organisation).

## Requirements

- Moodle 4.5 to 5.3 (`requires = 2024100700`, `supported = [405, 503]`) and PHP 8.1 or later (the minimum required by your
  Moodle version).
- No dependencies on other plugins.
- Release 0.2.0, maturity ALPHA.

## Installation

1. Copy the folder to `local/slxdcategorymedia` (in Moodle 5.1 or later, `public/local/slxdcategorymedia`).
2. Run the upgrade: *Site administration > Notifications*, or `php admin/cli/upgrade.php`.

## Usage

The administration menu of each category (*Site administration > Courses > Manage courses and categories*, open the
category, or from the category page in the course catalogue) gets a **"Category images"** item. The page shows the
current images and a form with a file manager for each one (one file each; to remove an image, delete it from the file
manager and save).

| Image | Types | Recommendation |
|---|---|---|
| Icon | `.svg`, `.png` | Monochrome line icon, square, with a transparent background. The colour of the file does not matter if the theme paints it as a mask. |
| Header photo | `.jpg`, `.jpeg`, `.png`, `.webp` | 2000 px wide, panoramic (e.g. 2000 × 800), subject in the centre, JPEG under 300 KB. No text: the theme writes the category name over it. |

## Permissions

| Capability | Context | Default |
|---|---|---|
| `local/slxdcategorymedia:manage` (Manage the icon and the header photo of a course category) | Category | Manager (`manager`); cloned from `moodle/category:manage`. XSS risk (an SVG can contain code) and spam risk. |

The images are served to anyone who can see the category (like its description): without logging in if the site does not
force login (`forcelogin`), and never the images of a hidden category to someone who cannot see it. SVG files opened
directly are downloaded instead of displayed (core protection against XSS), but they work as an image or a CSS mask.

## Storage

Files in the category context, component `local_slxdcategorymedia`, file areas `icon` and `banner`, item 0. They are
deleted together with the category. The URL contains the file's modification time instead of the item id, so it can be
cached for a year and changes when the image is replaced.

## API for themes and plugins

As a soft dependency (without declaring it in `version.php`):

```php
if (class_exists(\local_slxdcategorymedia\api::class)) {
    $icon = \local_slxdcategorymedia\api::get_icon_url($categoryid);     // \core\url or null.
    $photo = \local_slxdcategorymedia\api::get_banner_url($categoryid);  // \core\url or null.
}
```

| Method | Returns |
|---|---|
| `api::get_icon_url(int $categoryid)` | URL of the icon, or `null` if there is none or the category does not exist. |
| `api::get_banner_url(int $categoryid)` | URL of the header photo, or `null`. |
| `api::get_file(int $categoryid, string $filearea)` | The `stored_file` (`api::ICON` or `api::BANNER`), or `null`. |
| `api::set_file_from_pathname(int $categoryid, string $filearea, string $pathname, ?string $filename = null)` | Replaces the image with a file from the server (e.g. from a setup script). |
| `api::delete_file(int $categoryid, string $filearea)` | Removes the image. |

## Privacy

It stores no personal data (`null_provider`): only images of the categories. The `userid` field of the files is the
core one.

## Tests

- PHPUnit: `tests/api_test.php` (URLs, replacement, types, deletion with the category), `tests/lib_test.php` (menu link
  and permissions) and `tests/privacy/provider_test.php`.
- Behat: `tests/behat/manage_images.feature` (uploading and removing images of a category; no access for course
  creators).
- CI: `.github/workflows/ci.yml` (moodle-plugin-ci 4; Moodle 4.5, 5.1, 5.2 and 5.3, with PHP 8.1 to 8.4, PostgreSQL 17 and
  MariaDB 11.4).

## Licence

© 2026 Studio LXD · GNU GPL v3 or later.
