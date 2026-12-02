# Release checks

From the TrekPress repository root run:

```sh
npm ci
npm run build
npm run check
npm test
npm run package
```

Use `docs/QA-CHECKLIST.md` in the repository for WordPress activation, editing,
booking request, browser, permissions and handover verification. Activate
**TrekPress Core** and **TrekPress**. Preserve the existing folder identifiers.
The old PowerShell lint script remains historical tooling; the cross-platform
repository check now covers PHP and JavaScript syntax for both custom packages.
