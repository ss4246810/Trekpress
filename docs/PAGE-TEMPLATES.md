# Give each designed page a clear template and WordPress page

For both new builds and supplied designs, keep a dedicated template entry file for
each designed editorial page. Map the file to the actual WordPress page and URL.
Templates define layout; WordPress page content/fields provide editable content.
Do not put every page layout into a large conditional in page.php or functions.php.
Share header/footer and reusable sections through template parts to avoid duplication.
Every designed route/template must also follow DESIGN-INTEGRATION.md's section
workflow, including single trek and destination templates. Separate files alone
do not provide section-level quality: inventory, implement, populate, test,
compare and review each actual section, then verify the assembled page.

## Classic theme file convention

Create files for the pages actually requested, for example:

```text
active-theme/
├── front-page.php
├── page.php                         # Generic fallback
├── page-templates/
│   ├── template-about.php
│   ├── template-contact.php
│   └── template-booking.php
└── template-parts/                  # Shared sections/components
```

This is a project convention, not a claim those example files already exist in
the starter. Preserve the supplied theme's organization where it already provides
working page templates. Use a child theme for third-party parent customizations.
Each named page template needs a valid human-readable header, for example:

```php
<?php
/**
 * Template Name: About Us
 * Template Post Type: page
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
while (have_posts()) {
    the_post();
    get_template_part('template-parts/content', 'single');
}
get_footer();
```

Replace/extend the body for the actual page design and its editable fields. An
empty wrapper alone does not implement the requested About layout. Keep content
dynamic and preserve the theme's existing main landmark/header/footer contract.

## Create and connect the page

The agent normally creates/reuses and assigns pages itself using WordPress APIs
or WP-CLI, then explains the setup to the client. Inspect pages by ID/slug first;
reuse existing records and preserve content, status, URLs and working assignments.
Do not create a duplicate About page on every setup rerun or publish unapproved
content. Create the template file first, refresh theme discovery when necessary,
then assign its theme-relative path, such as `page-templates/template-about.php`.
WordPress APIs support the `page_template` argument; check WP_Error and read back
the assignment. Do not merely write a filename into a document and claim it is linked.
Never create pages or change template assignments on ordinary frontend requests.

For each page, record its actual ID/title, URL/slug, template file, displayed
template name, routing mechanism, editor path and verification in PROJECT-PROGRESS.md.
Add it to the intended menu using the real page reference, not a dead `#` link.
Include the content fields and template-selection steps in ADMIN-GUIDE.md.

Explain the equivalent manual process when presenting the page. If the user
requests manual setup, provide its exact title, slug and template name first:

1. Open Pages → Add New, or edit the existing page to avoid duplicates.
2. Set the agreed title and slug; add content through its documented editor fields.
3. In the page settings choose Template → the actual template name, such as About Us.
   Some editors show this under Page Attributes; inspect the active editor first.
4. Click Publish/Update (or the editor's actual Save action), then open View Page.
5. In a classic theme, add the page under Appearance → Menus and Save Menu.

For automated delivery, say what was already created/assigned and how the client
can repeat these steps for another page. Do not make them recreate an existing page.
If tools or permissions prevent assignment, state that it is incomplete and give
the exact manual steps; do not claim the public route has been verified.

## Respect WordPress routing

- Homepage: set/verify Settings → Reading → a static homepage. An existing
  `front-page.php` takes precedence over the page's selected template. Keep it as
  the dedicated home entry or deliberately delegate to the home implementation;
  never claim a template dropdown selection overrides it. The starter already has
  front-page.php, and its named Home Template currently delegates to generic page.php.
- Posts page: the page assigned under Settings → Reading → Posts page uses the
  posts-index hierarchy (home.php/index.php), not its selected page template.
  Implement and document the actual posts entry file instead.
- Treks/destinations: use their existing archive and single templates and plugin
  loader. Do not create one PHP file per trek or a Page that conflicts with an
  existing archive URL. A separate editorial landing page can have its own template
  and distinct URL when required. Booking form overrides remain partials.
- Block themes: use their native HTML templates/customTemplates declarations and
  page assignment/Site Editor controls. Inspect saved template customizations too.
  Do not add classic PHP files and claim the block theme will render them.

## Verify each page connection

Check template discovery in the actual editor, save and reload the assignment,
and confirm the real public URL renders the intended template and editable fields.
Saving template metadata alone is not proof of routing. Check menu links, mobile/
desktop output and a saved content change. Recheck homepage/posts/archive rules,
slug changes and missing/invalid template fallback where relevant. Rerun page
configuration to confirm it preserves records and does not create duplicates.
Record expected/observed results in the per-feature test record. Follow the normal
section review process within each page, with exact admin editing instructions.

References: [WordPress page templates](https://developer.wordpress.org/themes/classic-themes/templates/page-template-files/),
[front-page precedence](https://developer.wordpress.org/themes/classic-themes/functionality/custom-front-page-templates/),
[page creation/template argument](https://developer.wordpress.org/reference/functions/wp_insert_post/).
