# Imágenes de las categorías (`local_slxdcategorymedia`)

English: [README.md](README.md)

Plugin local de Moodle que añade a cada **categoría de cursos** dos imágenes propias, guardadas en la propia
categoría:

- **Icono**: SVG, o PNG con transparencia, de un solo color (el tema puede colorearlo con CSS).
- **Foto de cabecera**: JPEG, PNG o WebP, para mostrarla como banda ancha detrás del título de la página de la
  categoría.

Moodle (hasta la 5.3) no tiene campos personalizados de categoría; este plugin cubre ese hueco para las imágenes. No muestra nada
por sí mismo: **el tema** (u otro plugin) decide dónde usarlas a través de su API. Desarrollado por Studio LXD; es
genérico (sin textos ni datos de ninguna organización).

## Requisitos

- Moodle 4.5 a 5.3 (`requires = 2024100700`, `supported = [405, 503]`) y PHP 8.1 o superior (el mínimo que exija la versión de Moodle).
- Sin dependencias de otros plugins.
- Versión 0.2.0, madurez ALPHA.

## Instalación

1. Copiar la carpeta en `local/slxdcategorymedia` (en Moodle 5.1 o superior, `public/local/slxdcategorymedia`).
2. Ejecutar la actualización: *Administración del sitio > Notificaciones*, o `php admin/cli/upgrade.php`.

## Uso

En el menú de administración de cada categoría (*Administración del sitio > Cursos > Gestionar cursos y categorías*,
abrir la categoría, o desde la página de la categoría en el catálogo) aparece **«Imágenes de la categoría»**. La página
muestra las imágenes actuales y un formulario con un gestor de ficheros para cada una (un fichero en cada uno; para
quitar una imagen, se borra del gestor y se guarda).

| Imagen | Tipos | Recomendación |
|---|---|---|
| Icono | `.svg`, `.png` | Icono de línea monocromo, cuadrado, con fondo transparente. El color del fichero da igual si el tema lo pinta como máscara. |
| Foto de cabecera | `.jpg`, `.jpeg`, `.png`, `.webp` | 2000 px de ancho, panorámica (p. ej. 2000 × 800), motivo centrado, JPEG de menos de 300 KB. Sin texto: el tema escribe encima el nombre de la categoría. |

## Permisos

| Capacidad | Contexto | Por defecto |
|---|---|---|
| `local/slxdcategorymedia:manage` | Categoría | Gestor (`manager`); se clona de `moodle/category:manage`. Riesgos XSS (un SVG puede llevar código) y spam. |

Las imágenes se sirven a quien puede ver la categoría (como su descripción): sin sesión si el sitio no fuerza el acceso
(`forcelogin`), y nunca las de una categoría oculta a quien no puede verla. Los SVG abiertos directamente se descargan
en lugar de mostrarse (protección del núcleo frente a XSS), pero funcionan como imagen o máscara CSS.

## Almacenamiento

Ficheros del contexto de la categoría, componente `local_slxdcategorymedia`, áreas `icon` y `banner`, elemento 0. Al
borrar la categoría se borran con ella. La URL lleva la fecha de modificación del fichero en lugar del elemento, así
que se puede guardar en caché un año y cambia cuando se sustituye la imagen.

## API para temas y plugins

Con dependencia blanda (sin declararla en `version.php`):

```php
if (class_exists(\local_slxdcategorymedia\api::class)) {
    $icon = \local_slxdcategorymedia\api::get_icon_url($categoryid);     // \core\url o null.
    $photo = \local_slxdcategorymedia\api::get_banner_url($categoryid);  // \core\url o null.
}
```

| Método | Devuelve |
|---|---|
| `api::get_icon_url(int $categoryid)` | URL del icono, o `null` si no tiene o la categoría no existe. |
| `api::get_banner_url(int $categoryid)` | URL de la foto de cabecera, o `null`. |
| `api::get_file(int $categoryid, string $filearea)` | El `stored_file` (`api::ICON` o `api::BANNER`), o `null`. |
| `api::set_file_from_pathname(int $categoryid, string $filearea, string $pathname, ?string $filename = null)` | Sustituye la imagen por un fichero del servidor (p. ej. desde un script de puesta en marcha). |
| `api::delete_file(int $categoryid, string $filearea)` | Quita la imagen. |

## Privacidad

No guarda datos personales (`null_provider`): solo imágenes de las categorías. El campo `userid` de los ficheros es el
del núcleo.

## Pruebas

- PHPUnit: `tests/api_test.php` (URL, sustitución, tipos, borrado con la categoría), `tests/lib_test.php` (enlace del
  menú y permisos) y `tests/privacy/provider_test.php`.
- Behat: `tests/behat/manage_images.feature` (subir y quitar imágenes de una categoría; sin acceso para quien crea
  cursos).
- CI: `.github/workflows/ci.yml` (moodle-plugin-ci 4; Moodle 4.5, 5.1, 5.2 y 5.3 (PHP 8.1 a 8.4, PostgreSQL 17 y MariaDB 11.4)).

## Licencia

© 2026 Studio LXD · GNU GPL v3 o posterior.
