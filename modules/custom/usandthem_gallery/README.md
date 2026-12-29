# Gallery

Run `composer install`, then `drush en usandthem_gallery -y` and `drush cr`.
Installation creates the Gallery type, optional Body, an unlimited Image-media
reference field, Media Library widget, image styles, Splide optionsets, and the
`/gallery` landing node and main-menu link when the alias is available.

Edit the landing page at `/node/24/edit` on the current development site, or use
its normal Edit link. Media Library supports selecting/uploading multiple
images and reordering them. The order is preserved in the main carousel and
thumbnail navigation. Each Gallery is a normal node; `/gallery` belongs to the
landing node, and additional Gallery nodes can have their own aliases.

## Display

- Drupal Splide 2.0.14 + Splidebox 2.0.13 + Blazy 3.0.19.
- Splide JS 4.1.4 is pinned in Composer and installed in `libraries/splide`.
  Browser assets are served locally, without a CDN requirement.
- One uncropped main image with previous/next arrows and thumbnail navigation.
  Thumbnails show 8/5/3 items at desktop/tablet/phone sizes and scroll to make
  all selected images available. Drag/swipe and keyboard navigation are enabled.
- No autoplay. Splide's default reduced-motion behavior remains enabled.
- Select the main image to open the large viewport viewer. It has previous/next,
  Escape to close, zoom and a full-screen toggle where supported by the browser.
- The theme adds viewer dialog semantics, labels and keyboard focus handling.
- `gallery_large` and `gallery_fullscreen` preserve the full image; only the
  small thumbnails are cropped. Uploaded originals are retained.
- Gallery nodes use a fixed Image media background (currently Media 5), including
  when visited through their node URL. Other pages retain their usual backgrounds.
  Change it at Appearance → Us and Them → Settings → Gallery background
  (`/admin/appearance/settings/usandthem11`). The selection is stored as the
  integer `gallery_background_media` in `usandthem11.settings`. For example:
  `drush cset usandthem11.settings gallery_background_media 5 -y && drush cr`.

Gallery-specific presentation lives in the theme's `_gallery.scss`,
`node--gallery--full.html.twig` and `gallery.js`. The library alter adds an
explicit `splide/nav` dependency on `splide/load`, so synchronization runs after
both slider instances have been constructed. No contributed code is modified.
Optionsets can be adjusted at `/admin/config/media/splide`.

## Review content

The development landing page contains six existing concert photographs. The
population script creates reusable Media entities referencing the original
files; it does not copy or alter those files or the original background nodes.
It refuses to overwrite a nonempty gallery. These images are not automatically
created during module installation on a different environment.

`drush php:script modules/custom/usandthem_gallery/scripts/populate.php`
