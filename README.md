# BitwiseCode Agent Tools for MCP

Permission-checked WordPress Abilities for AI assistants, by **BitwiseCode**. Requires WordPress 6.9+ and PHP 7.4+.

The plugin registers up to 37 scoped abilities through the native WordPress Abilities API. Connect ChatGPT or Claude through the plugin's built-in OAuth-protected MCP endpoint, or use any compatible MCP provider such as the optional official [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/).

## Abilities

| Module | Abilities |
| --- | --- |
| WordPress | `site-info`, `list-content`, `get-content`, `create-draft`, `update-content`, `list-revisions` |
| Media | `list-media`, `get-media`, `update-media-alt`, `upload-image` |
| Elementor | `elementor-document`, `elementor-get-element`, `elementor-update-text`, `elementor-undo`, `elementor-validate-json`, `elementor-export-json`, `elementor-create-document`, `elementor-update-settings`, `elementor-add-element`, `elementor-delete-element`, `elementor-move-element`, `elementor-regenerate-css` |
| SEO | `rank-math-read`, `rank-math-update`, `yoast-seo-read`, `yoast-seo-update` |
| WooCommerce | `wc-products`, `wc-product`, `wc-update-stock`, `wc-update-prices`, `wc-order-report` |
| Taxonomies | `list-taxonomies`, `list-taxonomy-terms`, `get-post-terms`, `create-taxonomy-term`, `assign-post-terms` |
| Diagnostics | `pagespeed-audit` |

The public plugin directory and text domain are `bitwisecode-agent-tools-for-mcp`. Existing protocol identifiers and the site-local MCP/OAuth routes intentionally retain their original names for connection compatibility. Full ability names are prefixed with `bc-mcp-abilities/`. Elementor, WooCommerce, Rank Math and Yoast SEO abilities need the corresponding plugin.

## Public edition scope

The public edition excludes remote administration, menu and redirect operations, arbitrary custom post types, same-site URL probes and arbitrary revision restoration. New post/page and Elementor text writes reject shortcodes and block markup; ordinary sanitized HTML remains supported. Performance audits only target the homepage or an exact public post/page permalink. The original repository branch retains the legacy functionality independently of this release.

## Permissions

- Every ability requires a signed-in WordPress user and checks that user's capabilities for each item.
- All editing abilities are off by default. An administrator enables each one individually, and only administrators can run them.
- Read-only abilities can be hidden individually, which removes them from every connection method.
- Edits use revision tokens, so changes made in the meantime are never silently overwritten.

## Connecting ChatGPT

1. Open **Settings → BitwiseCode Agent Tools for MCP → Connections**.
2. Turn on **Enable MCP connection** and **Secure WordPress sign-in**. HTTPS and pretty permalinks are required.
3. In ChatGPT, add a custom MCP connection with the MCP server URL shown, choose automatic OAuth registration, then sign in to WordPress and approve access.

For Claude, add a custom remote connector in Claude and enter the **same built-in URL** shown for ChatGPT. The plugin supports Claude's exact published OAuth callback, without requiring MCP Adapter.

Connected assistants are listed on the same screen, where they can be revoked individually or all at once. Changing a user's password or role disconnects that user.

## Development

```bash
composer install
composer lint
wp eval-file tests/smoke.php   # on a disposable WordPress site
```

GitHub Actions runs PHP lint (7.4–8.4), WordPress Coding Standards, Plugin Check, and integration tests with Elementor, WooCommerce and Yoast SEO.

See [SECURITY.md](SECURITY.md) for security details and how to report a vulnerability.

License: GPL-2.0-or-later. Copyright 2026 BitwiseCode.
