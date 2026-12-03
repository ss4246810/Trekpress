# How to update your website

The agent maintains this guide for the actual active theme and installed plugins.
These starter paths describe the bundled classic TrekPress theme. Replace/extend
them as each project section is built; a custom theme may have different controls.
Do not mark an edit verified without saving and checking its rendered result.

## Sign in and save

Open your website's `/wp-admin/`. For a managed local preview, the agent provides
the URL; login details are in the ignored `.cache/local/site.json`. Keep passwords
out of this guide. Ask the project owner for the account with the access you need.

In page/record editors use **Update** (or **Publish** for new content). In the
Customizer use **Publish**, in Menus use **Save Menu**, and in Settings use
**Save Changes**. Refresh the public page after saving; clear only the relevant
site cache if changes are delayed.

## Starter editing map

| What to change | Admin location / field | Save action | Access / project verification |
| --- | --- | --- | --- |
| Website name and tagline | Settings → General → Site Title / Tagline | Save Changes | Administrator; verify in project |
| Logo | Appearance → Customize → Site Identity → Logo | Publish | Theme editing access; verify in project |
| Header/footer links and order | Appearance → Menus; assign Primary Menu / Footer Menu under Manage Locations | Save Menu / Save Changes | Theme editing access; verify in project |
| Header button text and link | Appearance → Customize → TrekPress Sections → Header | Publish | Theme editing access; both fields needed to show button |
| Primary and hover colors | Appearance → Customize → TrekPress Sections → Brand Colors | Publish | Theme editing access; no CSS build needed |
| Homepage title and introduction | Pages → the page assigned as Homepage under Settings → Reading | Update | Permission to edit that page; verify in project |
| Homepage trek section heading, count, link text and visibility | Appearance → Customize → TrekPress Sections → Homepage Treks | Publish | Theme editing access; count 1–12 |
| Trek cards/details and itinerary | Trek Framework → Treks → choose a trek | Update | Trek editing access; verify in project |
| Destination content | Trek Framework → Destinations → choose a destination | Update | Destination editing access; verify in project |
| Departure dates and prices | Trek Framework → Departures → choose a departure and linked trek | Update | Departure editing access; verify in project |
| FAQ sets and testimonials | Trek Framework → FAQs / Testimonials → choose a record | Update | Corresponding content access; verify in project |
| Public email, phone, address, office hours and social links | Settings → TrekPress Company Details | Save Changes | Administrator; blank fields hidden in starter footer |
| Footer headings, contact visibility, message and copyright suffix | Appearance → Customize → TrekPress Sections → Footer | Publish | Theme editing access; clear message/suffix to remove text |
| Footer company description | Settings → General → Tagline | Save Changes | Administrator; shared tagline |

The public contact email does not change WordPress's administrator email or booking
notification recipients. Booking entries are pending requests; staff still follow
up with the traveler. Supplied themes must explicitly connect company details and
implement any design-specific sections; these controls are not automatically copied
into them. Theme appearance settings belong to the active theme, while company
details and trek records remain when themes change.

## Project-specific sections

### Create a page and select its layout

The agent records each implemented page's title/slug and exact template name here.
For a classic named template: Pages → Add New (or edit the existing page) → page
settings → Template → choose the documented name → Publish/Update. Some editors
show Template under Page Attributes. Use View Page to check the result and add it
under Appearance → Menus when needed. Avoid creating a duplicate of a page the
agent has already configured. Block themes can use different template controls.

The Homepage and Posts page are assigned under Settings → Reading and can follow
special routing rather than their selected page template. The agent must document
the actual route for this project; see docs/PAGE-TEMPLATES.md.

The agent replaces this row with an entry for every implemented section, including
hero text/images/buttons, repeatable rows and agreed visibility/order/layout choices.

| Page / section | What you can edit | Exact admin path and field | Save action / role | Saved-edit verification / limitations |
| --- | --- | --- | --- | --- |
| Agent inventories the actual project | Not yet implemented | To verify | To verify | Not tested |

## Images and safe updates

Use the Media Library to select approved images, add meaningful alternative text
and follow the section's documented image dimensions/crop. Routine text, media and
supported layout changes should not require code or CSS builds. Preview long titles
and mobile layouts before publishing. Ask the project maintainer about structural
redesigns beyond the available layout controls.

Project media guidance, staff training, backup owner and support contact: the agent
fills these using supplied facts before handover. No invented contact details.
