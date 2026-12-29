# Us and Them site pages

Enable with `drush en usandthem_site`. Installation sets Drupal's custom error
paths to `/page-not-found` and `/access-denied`. Both routes are public so Drupal
can render them for anonymous visitors. Their HTTP statuses remain 404 and 403,
including when those paths are visited directly.

Canonical background-image node pages return 404, including canonical aliases.
This is a route restriction rather than an entity-view prohibition: the random
background view and image formatter still need to read those entities. Admin
edit/delete routes retain Drupal's normal permission checks. Background images
themselves remain public assets, as required for displaying them on the site.

Copy lives in `src/Controller/ErrorPageController.php`; markup lives in
`templates/usandthem-error-page.html.twig` and uses the theme's `content-panel`.
Uninstallation clears the error-path settings only if they still match this
module's routes.

## Article images

Update `11001` converts Article's existing `field_image` from an Image field to
an entity reference restricted to Image media. It preserves the machine name,
cardinality, translations, file metadata and current/historical node references.
Existing uploads become reusable Media items before the old field is purged.
The update only purges that field's storage UUID, not unrelated deleted fields.

Article editing uses Media Library. Dedicated Media view modes retain the
Article's wide full-page image and medium teaser image styles, without changing
the global default Media display. A database snapshot should always precede
this schema/data migration. The current site's pre-migration snapshot is
`before-article-image-media-20261225`.

## Inline Article images

Update `11002` creates a dedicated `article_inline_image` Media view mode and
`article_inline` responsive image style. It uses uncropped, lazy-loaded AVIF
variants at 480, 960 and 1920 pixels wide. All scale effects disable upscaling;
small original uploads remain at their original size.

The Full HTML Media Embed filter now defaults to this inline view mode. Existing
embeds that do not specify a view mode adopt it without resaving content. This
is a text-format setting, so it also applies to inline Image media embedded in
other Full HTML content. Explicit embed view modes are preserved. The global
Image media display, Article hero/teaser displays and Gallery carousel settings
remain unchanged.

Adjust widths under `/admin/config/media/image-styles` (Article inline styles),
responsive source selection under `/admin/config/media/responsive-image-style`,
and the image formatter under Image media's Article inline image display.
Deploy the update with `drush updatedb -y` followed by `drush cr`.

## Booking enquiries

`/contact` embeds the `booking_enquiry` Webform in the site's glass panel. The
main menu includes Contact. Update `11003` creates the form and menu link only
when they do not already exist; it leaves the original Contact webform intact.
The optional configuration also supports fresh installations.

Manage fields at `/admin/structure/webform/manage/booking_enquiry`; notifications
at `/admin/structure/webform/manage/booking_enquiry/handlers`; submissions at
`/admin/structure/webform/manage/booking_enquiry/results/submissions`.
Notifications go to `hello@usandthem.live`, use the site mail address as From,
and use the visitor's email as Reply-To. There is no automatic email response.
Only name and email are required. Telephone uses the mobile telephone keyboard.
The last step includes a privacy-policy link and prompts for venue/location/date
information without adding mandatory booking fields.

Honeypot is enabled specifically for this form, including the existing
five-second time restriction. Standard Webform/Honeypot integration validates
the initial wizard step and does not reapply protection after it succeeds.
Administrators with the bypass permission do not see those protections.
Anonymous visitors can submit, but cannot view stored submissions. Submitted IP
addresses are not stored. Successful submission displays an inline confirmation.
DDEV captures outgoing notifications in Mailpit; production delivery must be
verified using the production mail transport.

The template is `templates/usandthem-contact.html.twig`; theme styling is in
`themes/custom/usandthem11/scss/_contact.scss`. Deploy using `drush updatedb -y`
and `drush cr`; existing forms are deliberately not overwritten by update reruns.
