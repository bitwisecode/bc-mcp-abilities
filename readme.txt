=== BitwiseCode Agent Tools for MCP ===
Contributors: bitwisecode
Tags: mcp, abilities, ai, automation
Requires at least: 6.9
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Permission-checked WordPress Abilities for AI agents, with an optional built-in MCP endpoint and OAuth. Works with the official MCP Adapter.

== Description ==

BitwiseCode Agent Tools for MCP lets AI assistants work with your WordPress site through the native WordPress Abilities API. It provides up to 37 scoped actions for reading and editing ordinary posts, pages, media, categories and tags, Elementor pages, WooCommerce product data and post SEO fields. Some actions require separate supported plugins; disabled read-only actions are not exposed.

AI assistants reach these actions through MCP (Model Context Protocol). Connect ChatGPT or Claude through the plugin's built-in MCP endpoint and WordPress sign-in, or use a compatible MCP provider such as the official MCP Adapter. The abilities also work through the WordPress Abilities API without any AI assistant connected.

= Public edition scope =

This plugin is limited to content and related data. It does not expose plugin or theme administration, user management, code execution, navigation menu or redirect management, arbitrary custom post types, general WordPress settings, or arbitrary revision restoration. New content writes accept ordinary sanitized HTML and plain text, not shortcodes or block markup. Elementor edits are limited to ordinary posts and pages. Performance audits are limited to the homepage and exact public post or page permalinks.

= Permissions you control =

* All editing actions are off by default. An administrator enables each one individually.
* Every action checks the connected WordPress user's permissions. Actions targeting existing content also check access to the relevant item.
* Read-only actions can be hidden individually.
* Supported updates to existing content and product data use revision checks to help prevent overwriting newer changes. Creating new items does not require a prior revision.
* Elementor edits keep a one-step undo.

= Connection management =

* Built-in OAuth connections ask users to sign in to WordPress and approve the assistant's access.
* Administrators can see every connected assistant and revoke one or all of them.
* Changing a user's password or role disconnects that user's assistants. Deactivating the plugin disconnects all assistants; reactivation requires a new authorization.
* An activity history shows which actions ran, by which user and with what result, for up to seven days.

== Privacy & External Services ==

BitwiseCode Agent Tools for MCP does not send website data to a central BitwiseCode service or use analytics trackers. Its MCP endpoint runs on the installed WordPress site. The external services listed below are optional, and installing or activating the plugin does not automatically transmit data to them.

= Google PageSpeed Insights (Google) =

Purpose: Offer the optional read-only AI action bc-mcp-abilities/pagespeed-audit. This action is not a separate WordPress dashboard or settings page. When an authenticated WordPress administrator explicitly requests an audit for the homepage or an exact publicly accessible HTTPS post or page permalink on their own website, the WordPress server sends that public page URL to Google's PageSpeed Insights API (https://www.googleapis.com/pagespeedonline/v5/runPagespeed). Google can fetch and analyze that URL and return Lighthouse performance, accessibility, best-practices and SEO results. Google's API may reject requests or be temporarily unavailable; the plugin does not guarantee an audit result. No WordPress account passwords or private post content are sent by this action. Requests do not happen automatically; successful results are cached locally for one hour.

Provider: Google. API terms: https://developers.google.com/terms . Privacy policy: https://policies.google.com/privacy . API information: https://developers.google.com/speed/docs/insights/v5/get-started .

= Optional AI assistants: ChatGPT and Claude =

BitwiseCode Agent Tools for MCP does not require ChatGPT or Claude to be installed or connected. If a site administrator chooses to connect a supported third-party AI assistant, the assistant accesses this WordPress site's MCP endpoint using an authorized user account. The site sends responses to requested tools, which may include WordPress posts, pages, SEO information, product information or other information that the user is authorized to access. If editing permissions are explicitly enabled, the assistant may also send requested changes to WordPress. The external client may process the submitted prompts, tool inputs and returned information under that provider's policies. Connection requests and data transfers occur only when the external client is used; simply installing BitwiseCode Agent Tools for MCP does not send data to those providers.

ChatGPT is provided by OpenAI. Terms: https://openai.com/policies/terms-of-use/ . Privacy: https://openai.com/policies/privacy-policy/ .

Claude is provided by Anthropic. Consumer terms: https://www.anthropic.com/legal/consumer-terms . Privacy policy: https://www.anthropic.com/legal/privacy . Claude custom remote connectors and ChatGPT can use the same BitwiseCode Agent Tools for MCP OAuth endpoint when enabled, without installing MCP Adapter.

= Optional image import from user-selected websites =

When an authorized administrator explicitly enables and invokes the image-import ability, WordPress fetches a chosen publicly accessible HTTPS image URL from the external image host. This can reveal the requested URL and this server's public IP address to the remote host. The remote site's terms and privacy policy depend on the image source chosen by the administrator. No other images are imported automatically.

= Local data and security history =

The plugin stores connection configuration, registered OAuth clients, short-lived OAuth authorization/access data, a list of each user's approved assistant connections, administrator-selected ability permissions and at most 100 execution audit records. Audit entries include the timestamp, numeric WordPress user ID, action name, read/edit type and outcome, and expire after up to seven days. They do not contain prompts, request bodies, tokens, passwords or response data. Administrators can export or clear local audit history. Additional connection diagnostics are off unless enabled by an administrator, and retain sanitized events for no more than 24 hours.

Administrators can see and revoke connected assistants under Settings > BitwiseCode Agent Tools for MCP > Connections. Changing a user's password or role, or turning the MCP connection or WordPress sign-in off, disconnects the affected assistants. Unused client registrations are removed automatically.

Uninstall removes plugin-owned settings, registered OAuth clients, connection approvals, stored OAuth codes and tokens, audit history and Elementor recovery data, on every site of a multisite network. On sites with a persistent object cache, cached temporary credentials expire on their own; all existing credentials become invalid after plugin removal. Uninstall does not delete ordinary WordPress posts, pages, products or media.

== Supported Integrations ==

- WordPress native Abilities API (6.9 or newer) and optional built-in OAuth MCP transport.
- Optional official MCP Adapter for compatible clients.
- Optional on-demand Google PageSpeed Insights action, accessible to authorized administrators through the WordPress Abilities API or connected AI assistants; Google API availability is not guaranteed.
- Optional Elementor, WooCommerce, Rank Math and Yoast SEO functionality, requiring the corresponding plugin.
- For modern Yoast SEO versions, SEO titles and descriptions are updated using Yoast's own Abilities API so its indexable data can be refreshed consistently.

== Installation ==

1. Install on WordPress 6.9 or later.
2. Activate the plugin.
3. Use the native WordPress Abilities API, optionally enable the built-in MCP/OAuth connection in Settings, or install the official MCP Adapter. The built-in connection requires HTTPS and pretty permalinks.
4. Grant WordPress users only the capabilities they actually need.

== Frequently Asked Questions ==

= Does it work without the MCP Adapter? =
Yes. WordPress registers these abilities through its native Abilities API. The plugin can also host its own OAuth-protected MCP endpoint when a site administrator enables it.

= Does it allow anonymous management? =
No. Every ability requires a signed-in WordPress user with the appropriate permissions.

= Can an AI assistant change my website? =
Only when a site administrator has enabled the specific editing action, and the connected user has the required WordPress capabilities (including manage_options). Content-specific changes also check permissions for the target item.

= What does the built-in connection require? =
HTTPS and pretty permalinks (any setting other than Plain under Settings > Permalinks). If your site is behind a proxy or CDN, WordPress must detect HTTPS correctly.

= Why is there no PageSpeed Insights screen in WordPress? =
The PageSpeed action is available through the Abilities API and supported AI assistants, not as a separate WordPress admin page. On a public HTTPS website, a connected administrator can request the pagespeed-audit action. Administrators can hide this read-only action under Settings > BitwiseCode Agent Tools for MCP > Abilities & permissions. The action also depends on Google's API being available.

= How do I disconnect an AI assistant? =
Go to Settings > BitwiseCode Agent Tools for MCP > Connections and revoke the connection, or choose Disconnect all assistants. Turning off the MCP connection or WordPress sign-in also disconnects everyone.

= Does turning off the connection block every route? =
It turns off the built-in ChatGPT and Claude connections. Actions remain available through the WordPress Abilities REST API and the official MCP Adapter to users who authenticate another way, such as with an Application Password. To restrict every route, hide read-only actions or leave editing actions disabled.

== Changelog ==

= 1.0.0 =
* Initial release.
* ChatGPT and Claude can use the same built-in OAuth-protected MCP endpoint without MCP Adapter.
