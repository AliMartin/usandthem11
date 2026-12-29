# Durga McBroom SEO analysis investigation

Verified against the local DDEV site on 26 December 2026.

## Installed versions and configuration

`composer.lock` and the installed code agree:

| Package | Version |
| --- | --- |
| drupal/core and core-recommended | 11.5.1 |
| drupal/metatag | 2.2.8 |
| drupal/yoast_seo | 2.2.0 (Drupal release 8.x-2.2) |
| goalgorilla/rtseo.js | 2.1.0 |

There are no relevant configuration exports in `sync/`; it contains only
`.htaccess`. Article setup is implemented in the existing `usandthem_seo`
module's installation hook. Active database configuration was inspected as the
source of truth rather than assuming that hook still describes the database.

Article's default form uses `yoast_seo_widget` for `field_yoast_seo`, with title
and description editing enabled, public theme `usandthem11`, and view mode
`full`. `field_metatag` uses `metatag_firehose`, and `path` uses `path`.
Automatic analysis refresh is enabled. The SEO/Metatag fields are hidden in
Article's public default display; no separate full display is configured, so
full rendering falls back to default. These settings are appropriate.

Article defaults are title `[node:title] | [site:name]`, description
`[node:summary]`, and canonical `[node:url]`. Only Articles have the SEO field.

## Saved metadata and title pipeline

Alias `/durga-mcbroom` resolves to node 4. Its ordinary title is `Durga McBroom`.
The SEO field stores focus keyword `Durga McBroom`; its own title/description
properties are empty. The supplied search title and description are saved in
`field_metatag` and are valid.

The PHP flow is:

1. `EntityAnalyser::createEntityPreview()` renders the entity and obtains
   `tagsFromEntityWithDefaults()` from Metatag.
2. `yoast_seo_metatags_alter()` optionally overrides title/description from the
   SEO field, but only when those properties are nonempty. Neither overrides
   the saved Metatag values on this node.
3. The analyser replaces context-aware tokens, then calls Metatag's
   `generateRawElements()` to resolve tokens and obtain metadata values.
4. It maps the metadata title to `metaTitle` and description to `meta`.
   The separate `title` property is the ordinary node label.
5. `AnalysisFormHandler::analysisSubmitAjax()` sends the payload through the
   `updateSeoData` event. The browser orchestrator merges it into its data,
   renders the snippet, measures its title width, then invokes RTSEO analysis.
6. RTSEO uses `metaTitle` as the SEO title. Its title-width assessment relies on
   `titleWidth`, not simply whether the node label or metadata string is set.

Both the actual browser AJAX payload and a read-only PHP preview contain:

- `metaTitle`: `Durga McBroom | Pink Floyd Vocalist | Us and Them`
- `meta`: `Discover Durga McBroom’s career touring and recording with Pink Floyd, from Delicate Sound of Thunder to PULSE, and her own live show, Us and Them.`
- `title`: `Durga McBroom`
- `url`: `/durga-mcbroom`

Default-token replacement was also checked independently. No unresolved-token
failure was found. The public HTTP response already contained the exact expected
`<title>Durga McBroom | Pink Floyd Vocalist | Us and Them</title>`, description,
and canonical URL before the fix, and retains them afterward.

## Confirmed root cause and resolution

In yoast_seo 2.2.0, `updatePreview()` creates native DOM spans with
`document.createElement()`, but calls `.attr('contenteditable', 'true')` when
title/description editing is enabled. `.attr()` is a jQuery method, not a native
DOM method. The live edit page confirmed the AJAX error:

`TypeError: snippetTitle.attr is not a function`

The exception interrupts `setData()` before it sets `titleWidth` and completes
analysis. The width assessment reports “Please create an SEO title” for a missing
or invalid width. This is an analysis/UI defect, not missing public metadata.
It is not evidence of a Drupal token or Metatag failure, or a general Drupal 11
incompatibility. The initial server-side integration check did not exercise the
browser's DOM operations, which is why it did not catch this defect.

Upstream issue: https://www.drupal.org/project/yoast_seo/issues/3560779
Patch #7: https://www.drupal.org/files/issues/2026-01-24/3560779-5.patch

The issue is marked Needs review; Composer and the project release page still
list 2.2.0 as the latest stable version. The upstream patch replaces only the two
invalid `.attr()` calls with native `.setAttribute()` calls, retaining the safe
text-based rendering introduced in this release.

The patch is stored in `patches/yoast_seo-3560779-5.patch`, registered under
`extra.patches` in `composer.json`, and checksum-locked in `patches.lock.json`.
Composer Patches 2.0.0 was added because the repository had no patch-management
convention or plugin. The contributed code was changed by Composer patching,
not by a manual edit. No custom JavaScript workaround or additional Drupal
module was introduced.

A fresh browser edit tab now shows the expected snippet and “The SEO title has
a nice length.” The measured width was 428px and the AJAX exception was absent.
The Article was not saved during testing. Existing content, stored metadata,
configuration and styling were preserved.

## Secondary competing-link warning

The full rendered entity is analysed, including its article wrapper, heading,
image and body. Site navigation, breadcrumbs and footer are not part of the
analysis payload. Both PHP and the live browser show only one actual anchor:
`<a class="btn btn-primary" href="/tour-dates">See upcoming shows</a>`.

RTSEO.js 2.1.0's bundled `getAnchorsFromText` uses:

```js
/<a(?:[^>]+)?>(.*?)<\/a>/ig
```

There is no tag-name boundary after `a`. This matches the opening `<article>`
and consumes the heading/body through the first real `</a>`. The live researcher
confirmed that `keyword.matchedAnchors[0]` starts with the article wrapper and
contains the heading `Durga McBroom`. This makes ordinary heading/body text look
like keyword-bearing anchor text. The competing-link warning is a separate
confirmed library false positive, not an undisclosed internal link.

Leave the content and semantic article markup intact. The maintainable next
step for that warning is an upstream RTSEO.js anchor-parser fix, managed through
Composer if needed, with a regression case for `<article>` preceding `<a>`.
No secondary library patch was included in this title fix.

A further description-keyword warning was visible during verification even
though both the payload and Paper description contain the supplied text. This
was not altered as part of the title fix; the public description remains valid.

## Deployment and verification

Deploy `composer.json`, `composer.lock`, `patches.lock.json`, and the patch file.
Run `composer install` and `drush cr`. An already-installed checkout must use
`composer patches-repatch` to reinstall/apply a newly added patch; an ordinary
install may have no package operation to trigger patch application.

Use `composer validate --no-check-publish` and the existing read-only integration
check:

`ddev drush php:script modules/custom/usandthem_seo/scripts/verify.php`

Also open node 4's edit form in a fresh browser tab, verify the snippet and title
assessment, and inspect the browser console. PHP checks alone cannot verify
DOM execution. No database update or configuration import is required.

Remove the local patch when a tested stable upstream release includes the fix.
No commit or push was made.
