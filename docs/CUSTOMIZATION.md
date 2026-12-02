# Build a company design

For a complete AI-driven build, use [AI-WORKFLOW.md](AI-WORKFLOW.md). For an
existing design or theme, start with [DESIGN-INTEGRATION.md](DESIGN-INTEGRATION.md).

1. Record supplied branding, content and acceptance criteria in PROJECT-BRIEF.md.
   The agent can populate this from the user’s description.
2. Use WordPress Settings and Customizer for site identity, logo and menu assignments.
3. Change brand tokens in the theme’s `assets/src/app.css`. Run `npm run dev`.
4. Replace `front-page.php`, header/footer and the four trek/destination wrappers
   with the company layout. Inspect plugin templates first to preserve their fields.
5. Extract repeated markup to `template-parts/`; pass explicit arguments to
   `get_template_part()` rather than creating undocumented globals.
6. Keep data retrieval in existing `trekking_*` helpers. Use WordPress attachment
   functions for new responsive image markup. Handle missing data explicitly.
7. Restyle the booking partial through `trek-templates/booking-form-template.php`.
   Copy the plugin partial as the starting point; retain JS field/selector contracts.
8. Build, validate, test and follow QA-CHECKLIST.md with actual operator content.

## Example: a custom detail template

Replace the theme’s `single-trek.php` wrapper with a template that calls
`get_header()`, advances the loop with `the_post()`, and uses:

```php
$post_id = get_the_ID();
$duration = trekking_get_trek_duration($post_id);
$itinerary = trekking_get_itinerary($post_id);
```

Render strings using `esc_html()`, attributes with `esc_attr()`, URLs with
`esc_url()`, and approved rich content with `wp_kses_post()` or the content pipeline.
Call `get_footer()` afterward. Template helper names and structured field shapes
are in CONTENT-MODEL.md and the plugin source.

## Child theme option

Create another theme folder with a style.css header containing:

```css
/*
Theme Name: My Trek Company
Template: trekking-platform-theme
Version: 1.0.0
Text Domain: my-trek-company
*/
```

The parent enqueues both its own CSS and the child stylesheet. Override templates
in the child; these win over parent framework templates. For child Tailwind work,
add the child source directory to `@source` in the build input, or build a child
`assets/css/app.css` with the same token contract. The asset resolver prefers that
child asset when present. Package and install a child theme separately with its parent.

See the official [WordPress child theme guide](https://developer.wordpress.org/themes/advanced-topics/child-themes/)
and [Tailwind CLI guide](https://tailwindcss.com/docs/installation/tailwind-cli).
