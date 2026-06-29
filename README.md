# [VersoBit] Telegram

Maintained Telegram login, notification, and two-factor integration for XenForo.

## Requirements

- XenForo 2.1.0+
- PHP dependencies installed from Composer through the bundled `vendor/` directory

## What it does

- Adds Telegram connected-account login support.
- Sends XenForo notifications and conversation alerts through Telegram.
- Provides Telegram-based two-factor authentication options.
- Supports webhook and long-polling update modes.
- Adds Telegram bot setup, proxy, and webhook configuration options.
- Includes importer support for the original SourceModders Telegram add-ons.
- Bundles compatibility classes and the `phptg/bot-api` Composer dependency required by the add-on.

## Version 3.1.2

This package merges the maintained Telegram core, notification, and two-factor functionality into a single `[VersoBit] Telegram` XenForo add-on.

## Installation

Upload the contents of the release zip's `upload/` directory to the XenForo installation root, then install or upgrade `[VersoBit] Telegram` from the XenForo Admin control panel.

## Development

This is the development package repo for:

```text
/src/addons/VersoBit/Telegram
```

Build output includes bundled JavaScript from `_files/js/VersoBit/` as configured by `build.json`.

The current release archives are stored in `_releases/`.
