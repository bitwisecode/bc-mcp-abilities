# WordPress.org compliance — Phase 1

Baseline: main tree ade686e7a73b515105aa9287d63fc607ee0de493. Internal engineering note, not part of the distributable plugin.

## Static inventory (54 potential abilities; availability depends on configuration)

| Group | Count | Ability slugs | Public candidate decision |
|---|---:|---|---|
| Core | 13 | site-info, list-content, get-content, create-draft, update-content, list-revisions, restore-revision, list-media, get-media, update-media-alt, elementor-document, elementor-get-element, check-url | Retain ordinary content/media; restrict site-info to non-sensitive metadata and review check-url |
| Custom content | 5 | content-types, search-custom-content, get-custom-content, create-custom-draft, update-custom-content | Review allowed types; exclude code, templates affecting site-wide administration, and sensitive system types |
| Elementor agent | 8 | elementor-validate-json, elementor-export-json, elementor-create-document, elementor-update-settings, elementor-add-element, elementor-delete-element, elementor-move-element, elementor-regenerate-css | Retain bounded ordinary post/page editing; review widget and document allowlists, indirect code and global template changes |
| Elementor | 2 | elementor-update-text, elementor-undo | Retain bounded content edits |
| Integrations | 3 | rank-math-read, rank-math-update, upload-image | Retain post SEO and vetted image imports; review URL, MIME, size and capability boundaries |
| Menus | 4 | list-menus, get-menu, create-menu, add-menu-item | Retain read only if safe; hold theme-option writes from public edition pending classification |
| Performance | 1 | pagespeed-audit | Retain public-page analysis, with explicit service disclosure |
| Rank Math redirects | 6 | rankmath-list-redirects, rankmath-check-redirect, rankmath-create-redirect, rankmath-update-redirect, rankmath-delete-redirect, rankmath-bulk-import-redirects | Hold site-wide redirect writes from public edition; review read access and effects on critical paths |
| Release integrations | 3 | yoast-seo-read, yoast-seo-update, wc-update-prices | Retain bounded post SEO and product prices |
| Taxonomies | 5 | list-taxonomies, list-taxonomy-terms, get-post-terms, create-taxonomy-term, assign-post-terms | Retain ordinary content taxonomy operations with allowlists |
| WooCommerce | 4 | wc-products, wc-product, wc-update-stock, wc-order-report | Retain scoped product/inventory and aggregate order reports; review resource-level access |

The admin write catalog contains 27 slugs. No dedicated plugin/theme installation, activation, deletion, arbitrary PHP execution, or user management ability was identified in the registration inventory. This is not proof that administrative effects are impossible through indirect paths.

## Reviewer findings

- Naming: proposed BitwiseCode Agent Tools for MCP, slug bitwisecode-agent-tools-for-mcp. Search results showed no exact match; final availability and reservation are up to WordPress.org.
- Core include: site_info() included wp-admin/includes/plugin.php without using it; removed.
- Permissions: the server uses WP_Ability::execute(), which WordPress documents as validating input and checking permission before executing. Native registration attaches can_read/can_write callbacks. All writes currently require manage_options and an enabled ability. Discovery also checks permission. The automated report is not proof of a bypass. Added direct REST execution regression assertions for an editor, admin opt-in and confirmation. CI must pass before making claims to the reviewer.
- OAuth input: submitted() returns raw POST; request fields, nonce, JSON registration payload and Authorization fallback require focused validation and sanitization work. Preserve exact opaque credentials by rejecting invalid values, not silently altering valid ones.
- Remote administration: built-in OAuth sets the current WP user to the authorized account; direct site-local endpoint and no central BitwiseCode proxy are documented. Review actual administrative effects across built-in MCP, native Abilities REST and optional MCP Adapter. Public edition must exclude prohibited administrative features from registration, execution, UI, docs and distribution rather than merely hiding them. Apply least privilege and prevent indirect changes through content types, HTML, widgets, URLs, menus and redirects. An independent infrastructure assessment remains required if reviewers classify retained remote operations as administrative.
- No live site changes, no release submission and no security audit certification.

## Follow-up gates

1. Rename public edition and update text domain, directory/packaging, tests and documentation; decide compatibility of protocol IDs separately.
2. Sanitize and validate all untrusted inputs and enforce OAuth protocol requirements.
3. Verify authorization at all execution paths; add role, hidden/disabled ability, confirmation, resource capability and token lifecycle tests.
4. Establish public-only registration and packaging boundary; exclude administrative code paths and ensure no bypass.
5. Run PHP lint, WPCS, Plugin Check and real disposable WordPress/MCP integration tests.
6. Build and inspect final ZIP, submit through WordPress.org, and reply in the existing review thread. Do not claim approval or independent assessment.

Keep main intact until the edition strategy and integration changes are verified.

## Phase 2 — Naming and packaging

Public name: BitwiseCode Agent Tools for MCP. Public slug, main PHP filename and translation domain: bitwisecode-agent-tools-for-mcp. The existing private repository name, PHP class names, option keys, ability namespace/category, OAuth resource routes and MCP server identifier are intentionally retained for compatibility. Settings page slug changes; local development workflows still use the original repository checkout directory. The public ZIP and Plugin Check build use the new slug. Do not activate both editions simultaneously: they share internal identifiers. The public submission must not be built from main until the compliance boundary is complete. WordPress.org slug reservation is pending.

## Phase 3 — Input validation

OAuth form extraction now validates allowlisted fields and rejects malformed values before handlers use them; opaque state and credentials are preserved rather than normalized. Registration JSON is decoded with a depth bound, validates exact allowlisted callback URLs, and returns only sanitized supported metadata. Authorization headers are validated before use, including CGI fallbacks, and malformed credentials are never treated as anonymous. MCP envelopes reject oversized bodies, invalid IDs, malformed method names and non-object argument containers. Existing ability-level schema and resource sanitizers remain in place. Added negative and compatibility regression assertions. CI and full HTTP OAuth regression remain release gates; this is not an independent security audit.

## Phase 4 — Authorization hardening

Native registrations record first-party read/write policy, enforce the same permission gate in the permission and execute callbacks, and require a known enabled write slug. Discovery checks additional capability requirements for menus, WooCommerce, performance and redirects. The MCP transport resolves only first-party registered abilities, explicitly checks the actual execution input against the ability permission callback, requires write confirmation from its registration policy, revalidates the bearer token at execution and restores the original WordPress user in a finally block. Token redemption/refresh checks current editing capability; bearer scopes and credential case are strict. Tests cover native and MCP denials, identity restoration, direct callback denial and scope validation. Public edition scope reduction remains Phase 5. Independent audit not performed.

## Phase 5 — Public edition boundary

Public release reduces the catalog from 54 to 37 abilities (18 writes). Removed the three entire custom content, navigation menu and Rank Math redirection modules, plus the general URL check and arbitrary post revision restore handlers. Site info now exposes only site name and home URL. Ordinary categories/tags only, with post/page access checks. New post/page and Elementor text changes reject shortcode-like and Gutenberg block syntax; ordinary sanitized HTML stays supported. PageSpeed targets only the homepage or exact published, non-password-protected post/page permalinks without query strings. Tests assert removed modules and abilities are absent, dashboard does not expose them, authenticated administrator MCP calls fail, and unsupported content is rejected. The original main branch remains unchanged. These conservative restrictions are not a substitute for independent security assessment if WordPress.org still requires it.

## Phase 6 — Release quality gates

Phase 5 functional workflows passed. Fixed two PHPCS errors, 18 alignment warnings and missing-ability lookup debug notices. WordPress 7.2 was released December 8, 2026; readme now targets 7.2, with explicit 6.9/7.2 smoke test matrix and runtime version assertion. A successful 7.2 run is required before submission. Smoke tests fail on debug notices. The ZIP and Plugin Check use the same exact release file manifest; packaging rejects additional source modules and validates headers. GPLv2 license text is bundled. No Plugin Check errors or warnings are suppressed.

### Live read-access UI follow-up

Live diagnosis found all 19 read slugs explicitly saved in the disabled-read option while all 18 writes were enabled. The dashboard previously used visually identical switches with inverse semantics for reads and writes. The read form now uses positive ON = allow, OFF = hide controls and an explicit form marker; the sanitizer converts selected enabled reads into the existing denylist. No saved permission is reset or migrated automatically. Regression coverage verifies all-on, all-off, mixed, legacy storage and admin copy. Live site settings were not changed by this commit.

## Phase 7 — Comprehensive integration testing

Live read checks confirmed site identity, content, media, taxonomy and Rank Math operations; inactive Elementor and WooCommerce returned explicit unavailable errors. The live site was not modified. Added TLS HTTP OAuth coverage and installed-ZIP lifecycle checks in disposable CI, plus integration coverage for stock, order-report data minimization and Rank Math. Deactivation now revokes all grants; unknown opaque revocation tokens are accepted idempotently per RFC 7009; empty ability schema properties serialize as an object. These checks still require successful CI completion before the final submission.
