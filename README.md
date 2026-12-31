# [VersoBit] Telegram

Maintained Telegram login, notification, and two-factor integration for XenForo.

## Requirements

- XenForo 2.1.0+
- 64-bit PHP 8.0+ with the bundled `vendor/` directory
- cURL for proxy support, or `allow_url_fopen` for direct requests without cURL

## What it does

- Adds Telegram connected-account login support.
- Sends XenForo notifications and conversation alerts through Telegram.
- Provides Telegram-based two-factor authentication options.
- Supports webhook and long-polling update modes.
- Adds Telegram bot setup, proxy, and webhook configuration options.
- Includes importer support for the original SourceModders Telegram add-ons.
- Bundles compatibility classes and the `phptg/bot-api` Composer dependency required by the add-on.

## Version 3.1.3

This package merges the maintained Telegram core, notification, and two-factor functionality into a single `[VersoBit] Telegram` XenForo add-on, with PHP 8.0–8.6 compatibility and a guard in `HtmlPurifier::stripAttributes()` for empty or malformed HTML fragments without a `<body>` node.

## Installation

Upload the contents of the release zip's `upload/` directory to the XenForo installation root, then install or upgrade `[VersoBit] Telegram` from the XenForo Admin control panel.

## Development

This is the development package repo for:

```text
/src/addons/VersoBit/Telegram
```

Build output includes bundled JavaScript from `_files/js/VersoBit/` as configured by `build.json`.

The current release archives are stored in `_releases/`.

### PHP compatibility

PHP 8.2+ uses the bundled `phptg/bot-api` SDK. On PHP 8.0 and 8.1, `LegacyApi` handles the JSON requests and raw results used by this add-on. The rest of the SDK still requires PHP 8.2+. Use PHP 8.2+ to run Composer when rebuilding dependencies.

Both XenForo and Composer load `Compat/platform.php` to enforce the runtime requirements. Review this check and the backport when changing dependencies.

Run the offline tests with `php _no_upload/compatibility.php` and `php -n _no_upload/compatibility.php` for the stream fallback. In a XenForo source tree, also run `php _no_upload/compatibility.php xf` to test XenForo's add-on loader.
