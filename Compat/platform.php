<?php

// XF loads Composer's file map directly. Check both entry points here because
// the bundled SDK's generated PHP 8.2 check cannot account for LegacyApi.
if (PHP_VERSION_ID < 80000 || PHP_INT_SIZE !== 8) {
    throw new RuntimeException('VersoBit Telegram requires 64-bit PHP 8.0 or later.');
}
