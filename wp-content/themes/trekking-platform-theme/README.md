# TrekPress theme

Classic presentation layer for TrekPress Core. Install/activate the core plugin
first, then this theme. Existing PHP identifiers and the `trekking-platform-theme`
folder/text domain are stable compatibility contracts.

Edit PHP templates and `assets/src/app.css`; run `npm run dev` from the TrekPress
repository root. Run `npm run build` for production and include `assets/css/app.css`.
ZIP recipients do not need build tooling. Site identity and logo use WordPress settings.

The four trek/destination root templates delegate to complete plugin defaults.
Replace a wrapper to supply your layout. Overrides in a child theme win before
parent templates. `trek-templates/booking-form-template.php` overrides the form.

Persistent business logic belongs in the plugin. Repository docs/CUSTOMIZATION.md
and docs/CONTENT-MODEL.md describe design entrypoints and data contracts.
