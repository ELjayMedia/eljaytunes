# Dependency security gate: temporary Tailwind 3 exception

This exception applies only to the **npm build-time dependency graph**. It must not
be interpreted as a declaration that all dependency vulnerabilities are fixed.

## Blocking checks

- `npm ci --ignore-scripts`: lockfile reproducibility.
- `npm audit --omit=dev --audit-level=moderate`: any moderate or higher finding
  in production/runtime npm dependencies fails CI.
- `composer audit --locked`: Composer advisories continue to fail CI.
- A full `npm audit --json` must parse successfully. Any new affected package,
  security advisory, or critical severity in the full tree fails CI.

## Explicitly monitored and temporarily accepted findings

The 14 October 2026 audit on PR #228 reported eight affected packages:
`braces`, `micromatch`, `chokidar`, `fast-glob`, `postcss-nested`,
`postcss-selector-parser`, `tailwindcss`, and `@tailwindcss/typography`.
The transitive issues were reported under:

- [GHSA-vfj7-8cjw-p6xm](https://github.com/advisories/GHSA-vfj7-8cjw-p6xm)
  (braces denial of service)
- [GHSA-rj75-hqrm-r3gf](https://github.com/advisories/GHSA-rj75-hqrm-r3gf)
  (PostCSS selector parsing complexity)

These are **not fixed** by this change; they are currently allowed only when
associated with the above package and advisory allowlist. The CI workflow retains
the full audit JSON as an artifact and emits a warning on every run containing
accepted findings. Other advisories are never covered by this exception.

## Required remediation

1. Plan and test the Tailwind CSS 3 to 4 migration, including plugins,
   custom directives, compiled CSS and the production build.
2. Remove each exception as dependencies are upgraded.
3. Restore an unqualified blocking full npm audit when the dependency graph is
   clean.
4. Review this exception at least monthly; reassess immediately if an affected
   build tool consumes untrusted input during CI or if any additional advisory appears.

**No release or deployment permission is changed by this policy.** The workflow
only evaluates and reports dependency security posture.
