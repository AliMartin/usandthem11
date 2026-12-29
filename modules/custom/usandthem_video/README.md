# Site video

Provides the existing decorative homepage background block and the main
Media-backed promo page at `/video`.

## Manage the promo

Open `/admin/config/media/promo-video` (Configuration → Media → Promo video).
The form requires `administer media` and lets you set:

- Page title.
- Optional formatted subtitle, including linked filming/editing credits.
- Promo video: a core Video Media item (local MP4), or a core Remote video Media
  item containing a YouTube URL. Vimeo selections are rejected for this page.
- Optional poster Image media.
- Optional fixed background Image media behind the glass panel.

Upload/replace MP4s at `/media/add/video` or through the Media library, then
select the item in Promo video settings. For YouTube, create a Remote video item
at `/media/add/remote_video`, then select it in the same settings form. The media
must be published and viewable by visitors. Missing/inaccessible selections show
a coming-soon message rather than exposing their files.

The development page currently selects Video Media 68, imported from the
supplied `Us-And-Them-Promo-Video.mp4`. Its managed file is
`public://videos/us-and-them-promo.mp4` (408,529,537 bytes). The original file was
copied intact, without re-encoding. Poster/background initially use Image Media 5.

The original decorative homepage background video remains separate.

## Player and consent

Plyr 3.8.5 is installed under `libraries/plyr` through Composer. The controller
reads the selected Media source, and the dedicated Twig template provides the
player; no default Video/Remote video displays are changed site-wide.

The player has play/pause, seeking, time, volume, playback-speed settings,
picture-in-picture and fullscreen where supported. Autoplay is disabled. Native
HTML5 controls remain a fallback if enhancement is unavailable. Keyboard control
is focused on the player, and touch-sized circular controls use the gallery's
light border/dark fill and primary-colour hover state. Theme rules are in
`scss/_promo-video.scss`.

For YouTube, only its identifier is passed to the client. No YouTube iframe/API
or remote thumbnail is created by this page before saved YouTube consent through
Klaro. The local poster is used for the consent placeholder. Revocation destroys
the player. The existing Klaro YouTube service must remain enabled. Playback uses
the privacy-enhanced YouTube host after consent. Core Remote video creation may
contact the provider on the server to retrieve its metadata as usual.

The route uses the site's shared glass panel, with Gallery-width layout and
responsive fixed background rendering. Selection settings are stored in
`usandthem_video.promo` (`promo_media`, `poster_media`, `background_media`, `title`).

## Deployment and checks

Run `composer install`, `drush updatedb -y`, then `drush cr` on an existing site.
Update 11001 installs the new settings and poster image style. A new module
installation installs the same configuration from `config/install`.

Deploy managed files and Media content with the site database/file workflow;
Composer does not contain the supplied MP4. The optional import script registers
`public://videos/us-and-them-promo.mp4` and selects its Media item, but requires
that the supplied file has already been placed there. It also creates the Video
main-menu link if absent:

`drush php:script modules/custom/usandthem_video/scripts/import-promo.php`

Local MP4 playback, fullscreen, metadata duration (2:42), settings-form selections
and 390px phone layout were checked in Chrome. The HTTP server returns 206 for
byte-range requests, enabling seeking. No live external YouTube video was used
for the checks.

The consent regression check exercises the actual JavaScript with fake player
and consent APIs and makes no external requests:

`node modules/custom/usandthem_video/tests/promo-consent.test.cjs`
