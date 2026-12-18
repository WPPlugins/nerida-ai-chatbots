=== Nerida AI Chatbots ===
Contributors: neridagrouplabs
Tags: chatbot, ai chatbot, customer support, chat, assistant
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build customizable AI chatbots with your own API credentials. Includes a live preview, contact shortcuts and privacy controls.

== Description ==

Nerida AI Chatbots by Nerida Group is a bring-your-own-key AI chatbot plugin. Create multiple assistants, choose a provider and model, define instructions, select public WordPress content, and customize the appearance. Publish as a floating widget or use a shortcode. All local features are available without a plugin subscription. Third-party API usage may cost money; no credits are included.

* OpenRouter, RapidRouter, Google Gemini, OpenAI and Anthropic API connections; optional native WordPress AI Client.
* Live conversational preview, model discovery and optional backup provider.
* Customer support, sales, information and action templates; AI Chatbot Mode and 360 Mode with contact shortcuts.
* Configurable colors, icons, fonts and optional sounds. Token Saver can select relevant public context and shorten history without extra AI requests.
* Administrator-only conversation inbox, optional recording and separate IP collection controls.
* Privacy-first DPDPA and EU presets disable Nerida AI Chatbots recording and IP-based throttling. These are technical settings, not legal compliance certification.

The source code is included in readable PHP, CSS and JavaScript. No build step or remote executable code is required.

== Installation ==

1. Install and activate Nerida AI Chatbots from the WordPress Plugins screen.
2. On a normal first-time individual activation, Nerida AI Chatbots opens its setup wizard. Choose a free or paid API path to authorize AI services. Standard mode is the default. Local interface fonts load without a privacy-mode change; external font requests require separate permission. Remote custom icon images have a separate optional permission. Bulk/network activation does not redirect.
3. Follow the setup guide or save a provider key in API providers, then create a chatbot and select a model. Your API account must allow the selected model.
4. Add instructions and public website content. Test the bot using the live preview; tests can incur API charges.
5. Publish the bot and enable the floating widget, or insert its shortcode, for example `[nerida_ai_chatbot id="demo"]`.
6. Review the privacy disclosures, configure your provider's own spending limits, and test on staging. Clear page and CDN caches after changes to privacy or model settings.

For upgrades from the unpublished previous Nerida build, back up the database, deactivate the old plugin, install and activate this package, then remove the old plugin directory using your hosting file manager (do not use its WordPress Delete action, which would erase shared settings). Existing chatbot settings, encrypted keys, logs and shortcodes remain compatible. Clear all page and CDN caches.

For upgrades from unpublished Chatmax builds, back up the database, deactivate the old plugin (do not uninstall it), then activate Nerida AI Chatbots. Existing settings are copied and the log table is renamed; legacy shortcodes remain supported. Quota counters restart at migration; configure provider-side spending caps. Clear all caches. Do not reactivate the old plugin without restoring your backup.

== Frequently Asked Questions ==

= Is Nerida AI Chatbots free? =

The plugin itself has no paid feature locks. You must provide your own API account. Some providers offer limited free models; availability, pricing and quotas may change. A ChatGPT or Claude subscription does not necessarily include API access. Verify provider terms for your audience. Gemini currently restricts websites likely to be accessed by under-18s and requires paid services for API clients made available in the EEA, Switzerland or the UK.

= Where are API keys stored? =

Keys remain server-side. New and migrated database credentials are encrypted using AES-256-GCM with a key derived from WordPress authentication salts or the optional NERIDANORA_CREDENTIAL_SECRET constant. PHP OpenSSL with AES-GCM is required for database storage; otherwise define credentials in wp-config.php. Changing salts or the dedicated secret may make existing ciphertext unreadable; re-enter keys if this occurs. Encryption does not protect against a compromised PHP runtime, theft of both the database and configuration, or old plaintext backups.

Legacy NCS_ and NERIDANORA_ constants are also accepted for upgrades. New provider key aliases use NERIDA_AI_CHATBOTS_ followed by the provider name and _API_KEY; these take precedence. Supported constants: NERIDANORA_OPENROUTER_API_KEY, NERIDANORA_RAPIDROUTER_API_KEY, NERIDANORA_GEMINI_API_KEY, NERIDANORA_OPENAI_API_KEY, NERIDANORA_ANTHROPIC_API_KEY. Constants override database credentials. Use restricted keys and provider-side budgets. Rotate keys previously stored in plaintext if backups or database access may have been exposed.

= How does the public endpoint work? =

Published bots accept anonymous JSON requests. Browser origin checks deter cross-site browser requests but are not authentication. Atomic server-side fixed-window counters limit public request attempts, including backup-provider attempts. Chat responses include no-store cache headers. The daily allowance applies to public AI calls, not administrator previews and tests. Distributed clients can still consume the allowed budget, and provider billing may vary. Configure provider-side hard spending caps and host/WAF protections. No payment or account actions are executed by the AI.

= Does it store conversations? =

Standard mode is the initial privacy setting on new installations; administrators can change it later. No local chat transcripts or raw IP logs are stored by default. The live widget retains conversation history in memory for the current page session, and sends bounded context to the configured AI provider. Visitors acknowledge a processing notice before chatting. Each chatbot has customizable privacy and recording notice text, button labels, layout, icon visibility and a preview. When recording is off, acknowledgement may be retained for the current page and chatbot instance only (no cookies or browser storage), or requested for each new conversation. Recording always requires acknowledgement for each new conversation. The entire notice body is editable, including the optional recommended processing-details placeholder. Site administrators are responsible for accurate disclosures about their configuration and applicable privacy obligations. No fixed disclosure paragraph is appended to custom text. Optional recording stores exchanges, random session IDs, timestamps and completion status in a WordPress database table; optional IP recording stores the server-observed IP address. Standard mode uses temporary IP-derived rate-limit counters. Privacy presets disable new local transcripts and IP-based throttling; prior logs are not automatically erased. Session IDs are client-generated, not proof of visitor identity. Logs are retained for 30 days, subject to WordPress cron. Administrators can delete individual sessions or all logs. Preview conversations are not recorded. Aggregate usage counts are approximate. Your provider and hosting service may process and retain data independently.

= Can I use Google Fonts? =

The interface uses bundled Instrument Sans and Instrument Serif without external requests. Both are available in the chatbot font picker even when Google Fonts is disabled. Optional remote chatbot fonts and the Google Fonts catalog require a separate opt-in. DPDPA and EU modes block remote frontend fonts. Local brand fonts are independent of privacy mode. The full catalog requires NERIDANORA_GOOGLE_FONTS_API_KEY (or the legacy constant).

= How does selected website context work? =

Select up to 20 published, publicly viewable pages or posts. The plugin extracts plain text without executing shortcodes or rendering pages, including supported static Elementor widgets (headings, text, HTML, buttons, icon lists and similar widgets). Dynamic tags, unsupported widgets and protected posts are not fetched or executed. Review selected content before using it: raw page content may include text not visible to every visitor. Do not select pages containing confidential or audience-restricted information. Add missing details manually in Knowledge. Relevant excerpts share a bounded byte budget with manual knowledge; long pages may be incomplete. If a direct provider explicitly rejects the request for context size, the plugin can retry once with a smaller reference budget and shorter history, subject to the public daily request allowance. This does not guarantee compatibility with every model. No additional AI call is used to rank excerpts.

= Is the SSE response format available? =

Yes, optionally enable the streaming response format (SSE) in Intelligence. Supported direct providers return SSE through the WordPress HTTP API. The response is buffered before display; live token-by-token delivery is not supported. The native AI Client uses complete responses. Disable the option if your model does not support SSE.

= What happens when I uninstall? =

Deactivation retains settings; uninstall deletes this site's Nerida AI Chatbots settings, credentials, chat logs, cleanup event and rate counters. Legacy options from unpublished builds remain until the old plugin is removed. On multisite, activate individually per site; network-wide activation is not supported in this release. Remove any wp-config.php constants separately.

== External services ==

AI services and optional external fonts require explicit administrator authorization. No external requests are made by the plugin during activation. Model discovery sends the configured provider credential to the provider's model catalog. Chat requests send the credential, model ID, user messages, bounded conversation history, assistant instructions and selected public website reference text to the configured service and, if used, the backup. These are independent services; their terms and privacy policies apply. Do not place confidential information or credentials in assistant instructions or website references. Visitors can ask the model to repeat the supplied context; system prompts are not a confidentiality boundary.

= OpenRouter =
* API: https://openrouter.ai/api/v1/models/user and https://openrouter.ai/api/v1/chat/completions
* Terms: https://openrouter.ai/terms
* Privacy: https://openrouter.ai/privacy

= RapidRouter =
* API: https://rapidrouter.ai/api/v1/models and https://rapidrouter.ai/api/v1/chat/completions
* Terms: https://rapidrouter.ai/legal/terms
* Privacy: https://rapidrouter.ai/legal/privacy

= Google Gemini =
* API: https://generativelanguage.googleapis.com/v1beta/models and model generateContent endpoints.
* Terms: https://ai.google.dev/gemini-api/terms
* Privacy: https://policies.google.com/privacy

= OpenAI =
* API: https://api.openai.com/v1/models and https://api.openai.com/v1/chat/completions
* Terms: https://openai.com/policies/services-agreement/
* Privacy: https://openai.com/policies/privacy-policy/

= Anthropic =
* API: https://api.anthropic.com/v1/models and https://api.anthropic.com/v1/messages
* Terms: https://www.anthropic.com/legal/commercial-terms
* Privacy: https://www.anthropic.com/legal/privacy

= WordPress AI Client (optional) =
On compatible WordPress installations, select WordPress AI Client in the chatbot builder. WordPress chooses a compatible model from the site’s configured connectors; an optional model ID is treated as a preference. Check status and test the connection in API providers. No additional plugin API key is required. The selected connector receives chat messages, bounded history, instructions and public reference text; its own privacy and pricing terms apply. The plugin does not enable tools or abilities. Existing AI authorization and public request limits still apply. Usage totals for this route are estimates.
* Documentation: https://make.wordpress.org/core/2026/03/24/introducing-the-ai-client-in-wordpress-7-0/

= Provider identification images (administrator interface only) =
All identification images are served from the plugin package; no remote logo requests. See assets/brands/NOTICE.txt for provenance and attribution.

= Google Fonts (optional selected chatbot fonts) =
* Catalog: https://www.googleapis.com/webfonts/v1/webfonts (uses your separate developer API key, if configured).
* Font files and CSS: https://fonts.googleapis.com/ and https://fonts.gstatic.com/ (server IP for authorized catalog requests; browser IP for authorized external chatbot fonts). Interface fonts use the SIL Open Font License 1.1: https://github.com/Instrument/instrument-sans and https://github.com/Instrument/instrument-serif.
* Terms: https://developers.google.com/fonts/terms
* Privacy: https://policies.google.com/privacy
* Privacy information: https://developers.google.com/fonts/faq

= Custom contact and image URLs =
Administrators may choose custom external contact destinations and images. Contact destinations open only when the visitor clicks; the destination's own policy applies. Remote custom images require the separate optional image permission. Use trusted same-origin images to avoid third-party asset requests. The plugin does not enable unrestricted SVG uploads.

== Privacy and security ==

No telemetry is sent to Nerida Group. Aggregate model and token statistics are stored locally. Administrator actions require manage_options and nonce checks. Verify AI output and review provider terms, retention, applicable privacy obligations and audience restrictions before publishing.

== Changelog ==

= 1.0.0 =
* Hardened administrator input validation and nonce checks, escaped SVG/icon output, and parameterized SQL identifiers and session queries.
* Restored first-activation onboarding; service permissions are handled in the setup flow without changing privacy mode. Google Fonts and remote icon permissions are independent.
* Local brand fonts are independent of privacy presets; optional external font requests require explicit consent.
* Provider identification images are served locally; no remote logo requests.
* Centralized read-only admin query handling; documented narrowly scoped exceptions for atomic quotas and private conversation-table operations.
* Preserved Standard Mode as the initial privacy configuration.
* First public release of Nerida AI Chatbots; improved public-page context extraction, static Elementor support, bounded reference selection and context-size error handling; migrated legacy identifiers and fixed the conversation table schema. Standard privacy mode is saved explicitly at activation.
* Additional validation of external links, provider responses and asset permissions; no-store response headers and Unicode-safe truncation.
* Encrypted credential storage, explicit external-service permissions, public-request validation, atomic quota enforcement and updated privacy notice.
* Five direct API providers and optional WordPress AI Client, chatbot builder, templates, themes, conversation inbox and optional recording, contact actions and usage estimates.
* Direct inference uses the WordPress HTTP API, with optional buffered SSE responses for supported direct providers.

== Source and licensing ==

Source is included in PHP, JavaScript and CSS; GPLv2 or later (LICENSE.txt). Icon attributions are in assets/FONT-AWESOME-LICENSE.txt and assets/brands/NOTICE.txt. Brand marks identify integrations and do not imply endorsement. Instrument Sans and Instrument Serif are licensed under SIL OFL 1.1. The bundled WOFF2 files and corresponding license texts are in assets/fonts.

== Screenshots ==

1. Manage your AI chatbots from a unified dashboard.
2. Customize your chatbot with an interactive live preview.
3. Connect multiple AI providers and configure your preferred models.



