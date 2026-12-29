# Site background images

Enabled on the current site. On another installation, install Composer dependencies,
enable the `usandthem11` theme, then run `drush en usandthem_background` to install
the bundled content type, fields, image styles and view.

## Adding photos

1. Visit `/node/add/background_image` (Content → Add content → Background image).
2. Give the photo an internal title and upload one JPG, PNG or WebP image.
3. Publish it to include it in the rotation. Unpublish it to remove it.

Use sharp originals, ideally at least 2560px wide, with the subject near the
centre. Uploads must be at least 1200 × 800px and at most 15 MB. Drupal constrains
oversized uploads to 3840 × 3840px. The photo is decorative and does not require
alt text; put meaningful information in the page content instead.

## Display

- `/admin/structure/views/view/random_background` edits the random-image view.
- One published photo is selected per server-rendered inner page. Views caching
  is disabled and max-age 0 bubbles through the template, so a cached full page
  does not freeze the random choice. This reduces whole-page cache reuse on inner
  pages; the homepage is unaffected. Revisit the cache strategy if traffic grows.
- The custom theme embeds `random_background:embed_1` through HTML preprocessing
  and `html.html.twig`. The optional block display need not be placed as well.
- The homepage bypasses both the view and its background layer, retaining video.
- Admin pages using another theme are unaffected.
- Without published photos the regular dark background remains.
- Mobile (<768px) and desktop (>=768px) receive separate crops, including 2x
  retina variants. Image styles can be adjusted under Configuration → Media.
- `cover` fills the viewport and deliberately crops the image. Portrait mobile
  and wide desktop compositions will differ. Centre important subjects.
- The viewport layer uses `position: fixed`, `100lvh` (with `100vh` fallback),
  and `pointer-events: none`, avoiding iOS `background-attachment: fixed`
  problems and resize jumps when Safari's address bar changes height.
- The image sits behind the existing tinted/blurred panels. No parallax or
  animation is added. Actual-device visual checking can follow photo uploads.

## Contrib compatibility

Background Images Formatter 1.18 does not supply the `ImageDerivativeUtilities`
constructor argument required by Drupal 11.5. The feature substitutes a small
subclass for the responsive formatter, retaining its plugin ID and settings.
Contributed files are unchanged. Remove the adapter when upstream fixes this.

The responsive formatter also uses a core preprocessing wrapper deprecated for
Drupal 12. Reassess module compatibility before the next major Drupal upgrade.
