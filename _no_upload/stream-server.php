<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

$server = stream_socket_server('tcp://127.0.0.1:0');
if (!$server) {
    throw new RuntimeException('Could not bind loopback HTTP fixture.');
}
echo 'http://' . stream_socket_get_name($server, false) . "\n";

foreach (['200 OK', '503 Service Unavailable', '429 Too Many Requests'] as $status) {
    $client = stream_socket_accept($server, 5);
    if (!$client) {
        throw new RuntimeException('Missing HTTP request.');
    }
    stream_set_timeout($client, 5);
    $request = fgets($client);
    while (($line = fgets($client)) !== false && $line !== "\r\n") {
        // Consume the remaining HTTP headers.
    }
    if (!str_starts_with((string) $request, 'POST /botoffline/getWebhookInfo HTTP/')
        || stream_get_contents($client, 2) !== '[]') {
        throw new RuntimeException('Unexpected Telegram request.');
    }
    $body = $status === '200 OK' ? '{"ok":true,"result":9}' : '{"ok":false}';
    fwrite($client, "HTTP/1.1 $status\r\nConnection: close\r\n\r\n$body");
    fclose($client);
}
