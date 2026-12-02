# Source and compatibility

TrekPress starts from `git@github.com:ss4246810/CustomthemeTrekking.git`, commit
`988783dc526151168639bc135a645f9d3e8e9424`.

Imported only `trekking-platform-core` (0.4.3) and `trekking-platform-theme` (0.5.0).
The original checkout is separately preserved outside this repo. WordPress core,
wp-config.php, uploads, logs, design archives, and Git history were excluded.

Distribution: TrekPress 0.1.0; plugin 0.4.4; theme 0.6.0.
Folder names, text domains, `TREKKING_*` constants, `trekking_*` functions,
post types, metadata, capabilities and AJAX actions remain compatible.
Do not rename these for branding; change display names and theme design.

The source has no custom-code license declaration. Its WordPress core license
is not evidence of ownership of every bundled image. Before public release,
the owner must confirm the intended custom-code license and demo-image rights.
See THIRD-PARTY-NOTICES.md. No new blanket license is asserted by this scaffold.
