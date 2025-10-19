# Hybird Media Property Listing

A lightweight WordPress plugin that registers a "Property" custom post type and provides a shortcode to display property listings with media support. No theme template files or PHP template integrations are included — usage is via the shortcode only.

## Requirements
- WordPress 5.5+
- PHP 7.4+

## Installation
1. Upload the folder `hybird-media-property-listing` to `wp-content/plugins/`.
2. Activate the plugin in Plugins → Installed Plugins.

## Usage

Shortcode:
`[hybird_property_list]`

Shortcode attributes:
- `agents` — filters by agent (default: `all`)
- `bedrooms` — field to Bedrooms by (e.g., `1`, `2`, `3`, `..`)
- `filters` — field to show hide filters by default showing but you can hide with  (`hide`, `invisible`, `off`, `none`, `disabled`) keywords

Examples:
- `[hybird_property_list agents="agent name"]`
- `[hybird_property_list bedrooms="2"]`
- `[hybird_property_list filters="hide"]`

## Changelog
- 1.0.0 — Initial release: CPT, shortcode, media support.

## License
GPLv2 or later.
