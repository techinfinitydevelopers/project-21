=== ClaudeWP Bridge ===
Contributors: techinfinity
Tags: api, rest, claude, ai, elementor
Requires at least: 5.8
Tested up to: 6.7
Stable tag: 1.0.0
License: GPL-2.0+

Full-access REST API bridge for Claude Code.

== Description ==

ClaudeWP Bridge exposes a comprehensive REST API that gives Claude Code
complete read/write/execute access to every layer of WordPress:

* Files — read, write, delete, move, upload
* Database — raw SQL, table list, describe, export
* Posts/Pages — CRUD, meta, status
* Elementor — read/write widget JSON, build full pages, flush cache
* Themes — list, activate, theme mods
* Plugins — list, activate, deactivate, install, delete
* Users — CRUD, roles
* Media — list, upload, delete
* Menus — read/write nav menus
* Taxonomies — terms CRUD
* Options — get/set/delete WP options
* Settings — core WP settings
* WP-CLI — execute CLI commands (if available)
* Server — PHP info, cron jobs, environment
* Search — full-site content search

== Installation ==

1. Upload `claudewp-bridge.zip` via Plugins → Add New → Upload
2. Activate the plugin
3. Go to Settings → ClaudeWP Bridge
4. Copy the auto-generated API token

== Usage ==

All requests require:
  Authorization: Bearer YOUR_TOKEN

Base URL: https://yoursite.com/wp-json/claudewp/v1/

Example:
  GET /status                    → health check (no auth)
  GET /server/info               → server environment
  POST /elementor/build          → build a full Elementor page
  POST /files/write              → write any file on the server
  POST /db/query                 → execute SQL

== Changelog ==

= 1.0.0 =
* Initial release
