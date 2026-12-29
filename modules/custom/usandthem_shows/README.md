# Shows

Enable with `ddev drush en usandthem_shows -y` (or `drush en` on the server).
The module installs the Show type, five required fields, form/display settings,
Pathauto pattern, Shows View and front-page-only upcoming block in the theme's
content region. Theme templates and `_shows.scss` supply the glass panel and
responsive table/card presentation (cards below 992px). No image, body or price fields are added.

Create content at `/node/add/show`. Use the title for an internal/editorial show
name; the venue and city in listings display as plain text. Dates have no
time component. Ticket links accept external URLs and open a new window.

`/shows` lists all published shows, ordered by date ascending. The homepage
lists the next five published shows dated today or later. Views result caching
is disabled so the relative date cutoff remains current across midnight.
Both displays include the Facebook empty state. Individual Show canonical pages
return 404 (including aliases); listings and administrative editing remain
available. Aliases are retained for future use and follow
`/show/YYYY-MM-DD/venue-city`; Pathauto also resolves any remaining collisions.

## Local test content

Run `ddev drush php:script modules/custom/usandthem_shows/scripts/seed.php`.
This creates ten published, clearly labelled test gigs at future dates with
placeholder example.com ticket links, including two visits to the same venue.
Re-running skips existing test titles. Fixtures are deliberately separate from
module installation so deployment does not create fictional public shows.
Delete the TEST SHOW nodes before launching real listings.

Run `ddev drush php:script modules/custom/usandthem_shows/scripts/check.php`
for read-only checks of the upcoming results and empty state.
