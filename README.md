# AI Website Builder — starter plugin

Version: 0.1.0

This is the first development scaffold for an MCP-connected WordPress website builder.

## Included in this milestone

- WordPress plugin bootstrap and modular PHP classes.
- MCP JSON-RPC endpoint at `/wp-json/awb-mcp/v1/mcp`.
- `initialize`, `ping`, `tools/list`, and `tools/call` handling.
- `get_site_info` tool.
- `get_available_builders` tool (detection only).
- `create_page_draft` tool (creates a normal WordPress draft, not a native builder layout).
- Capability check requiring an authenticated user who can edit pages.
- Basic same-host Origin validation for browser-originated requests.

## Requirements

- WordPress 6.4+
- PHP 8.0+
- An authenticated WordPress account with the `edit_pages` capability.
- HTTPS strongly recommended when connecting remotely.

## Install

1. Upload `ai-website-builder.zip` in **Plugins → Add New Plugin → Upload Plugin**.
2. Activate the plugin.
3. Create a dedicated WordPress user with the minimum required page-editing permissions.
4. Create an Application Password for that user under **Users → Profile → Application Passwords**.
5. Configure your MCP client to send authenticated HTTP POST requests to:

   `https://YOUR-SITE.example/wp-json/awb-mcp/v1/mcp`

   Use HTTP Basic authentication with the WordPress username and Application Password. Do not put credentials in a URL or share them in chat.

## Initial MCP tools

- `get_site_info`
- `get_available_builders`
- `create_page_draft`

## Important limitations

This is a development starter, not a production-ready MCP service. It currently implements a basic JSON-RPC/MCP request subset over WordPress REST POST. It does not yet implement streaming, GET handling, OAuth, rate limiting, audit logs, builder-native page generation, Figma import, screenshot analysis, or visual QA. Builder detection is informational only. The draft tool sanitizes HTML and does not create Elementor, Divi, or WPBakery data.

Before production use, add transport conformance tests, stronger authentication/token management, rate limiting, audit logging, robust Origin/host validation, and full MCP client interoperability testing.
