# Developer references

The manifest records the exact six repositories and commits supplied in the
original workspace. Fetch on demand, outside the runtime packages:

```sh
npm run references -- tailwindcss _tw
npm run references -- WordPress-Coding-Standards wp-cli
# All six, including optional Alpine and Lucide:
npm run references
```

Existing directories are never overwritten. To update a reference, review the
new upstream revision, update manifest.json deliberately, and fetch into a clean
reference directory. A pinned reference is source context, not a requirement to
upgrade runtime dependencies to its current branch.

| Reference | Use |
| --- | --- |
| `WordPress-Coding-Standards` | WordPress PHP conventions and optional PHPCS configuration |
| `_tw` | WordPress/Tailwind build and theme organization examples |
| `tailwindcss` | Installed-major syntax, source detection and build behavior |
| `wp-cli` | WordPress command structure and development workflows |
| `alpine` | Optional reference if a client specifically needs Alpine interactions |
| `lucide` | Optional reference for a consistent icon subset |

Do not edit reference checkouts or package them with a client site. Their upstream
licenses remain applicable. No Alpine/Lucide runtime is installed by TrekPress.
Official docs: [WordPress](https://developer.wordpress.org/),
[Tailwind CLI](https://tailwindcss.com/docs/installation/tailwind-cli),
[WP-CLI](https://developer.wordpress.org/cli/commands/).
