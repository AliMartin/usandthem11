# Article SEO

The Composer dependency `drupal/yoast_seo:^2.2` installs Real-time SEO for Drupal,
Metatag and the RTSEO.js library. Deploy with Composer install, then enable this
site integration with `drush en usandthem_seo -y` and rebuild caches.

Installation attaches optional `field_yoast_seo` and `field_metatag` fields only
to Article. Existing Article content is retained. Its default editing form has
Real-time SEO, Meta tags and URL alias widgets. The SEO widget allows custom
search titles/descriptions and analyses the full Article using the public theme.
The fields remain hidden on public Article displays. No other content type gets
SEO fields or analysis controls.

Article metadata defaults to `[node:title] | [site:name]`, `[node:summary]` and
`[node:url]` for the title, description and canonical URL respectively. Metatag's
standard global defaults also apply as normal. Article editors can override the
search title/description using the SEO widget. Automatic analysis refresh is
enabled. The existing content_editor role receives `use yoast seo`; administrator
roles retain their usual full access. No additional publishing permissions are
granted.

To use: edit an Article, enter a focus keyword in Real-time SEO, review the
preview/analysis, adjust the content or metadata, then save. Existing Articles do
not need to be resaved to get the metadata defaults. Scores become available as
Articles are analysed; no focus keywords have been invented for existing content.

Read-only integration verification:
`ddev drush php:script modules/custom/usandthem_seo/scripts/verify.php`
