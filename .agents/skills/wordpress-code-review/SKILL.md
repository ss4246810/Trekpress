---
name: wordpress-code-review
description: Review WordPress theme or plugin changes for actionable correctness, compatibility, security, performance, and accessibility regressions. Activate for a requested code review or pre-merge assessment; reviewing does not by itself authorize implementing fixes.
---

# WordPress code review

## Establish the review boundary

Read repository instructions, the requested diff or files, intended behavior, supported versions, and relevant callers. If there is no Git repository or comparison base, state whether the work is a file review rather than inventing a diff. Trace surrounding code far enough to assess impact, but keep findings tied to the requested scope.

The workspace contains classic trekking themes, custom field models, and payment plugins. Confirm the target project's contracts rather than applying assumptions from a similarly named neighboring theme.

## Review priorities

1. **Behavior and data integrity:** Check changed hooks, accepted argument counts, query context, template hierarchy, failure handling, and changes to stored data or URLs. Look for regressions affecting old content, pagination, revisions, and upgrades.
2. **Access and input boundaries:** Trace modified requests to their permission checks, schema validation, prepared SQL, and context-sensitive output escaping. Distinguish guest workflows from staff operations. A nonce does not establish authorization.
3. **Booking consistency:** If touched, assess authoritative totals, currency precision, departure eligibility, seat concurrency, idempotency, and verified payment evidence. Inspect callback ordering and failure recovery rather than only the happy path.
4. **Runtime and lifecycle compatibility:** Compare syntax and APIs against declared PHP/WordPress requirements. Check activation versus upgrade migrations, uninstall data retention, parent/child theme behavior, and plugin extension contracts.
5. **Frontend correctness:** Check mobile-first Tailwind markup, literal classes detectable in production, semantic controls, keyboard focus, form errors, and responsive media. Watch for global Preflight or asset-order changes breaking existing plugin output.
6. **Performance and maintenance:** Look for unbounded queries, repeated per-card work, synchronous remote calls, private-data caching, duplicate assets, and unnecessary new dependencies. Separate measurable regressions from speculative optimization preferences.

Do not elevate formatting preferences, hypothetical attacks without reachable paths, or unrelated legacy issues into blocking defects. Follow the project's coding rules when they matter to the change; avoid demanding an architecture rewrite because a different pattern is familiar.

## Evidence and validation

- For each potential finding, establish a concrete trigger and observable consequence. Check whether existing guards, call-site restrictions, or tests already prevent it before reporting.
- Use the existing targeted checks or a small safe reproduction when helpful. Do not change website files while conducting a review unless fixes were also requested. Use synthetic data for booking and access-control examples.
- Read specialized booking, security, or performance guidance only when the reviewed change actually enters that domain. A review should remain useful without loading every other skill.
- Identify coverage gaps that affect confidence, but do not invent tests or claim execution when the toolchain is unavailable. Review package and lockfile changes for scope and compatibility rather than recommending upgrades by default.

## Trekking example and output

If a callback marks a trek booking paid based solely on `?status=success`, trace the redirect handler and report the ability to confirm an unpaid booking, with the exact affected lines and required conditions. If verified provider evidence is already required downstream, do not report the redirect parameter alone as a vulnerability.

Present confirmed findings first, ordered by severity. Give each a concise title, file and line, failure scenario, impact, and a focused correction direction. Then list material assumptions and validation performed. If no actionable defects were found, say so and identify relevant testing limits without manufacturing findings. Keep fixes separate unless the user's request includes implementation.
