<?php

declare(strict_types=1);

/**
 * Deterministic router for the local HTTP server used by HttpIntegrationTest.
 *
 * Start it with: php -S 127.0.0.1:<port> tests/data/http-server.php
 *
 * Every route returns a fixed response: no dates, randomness, filesystem
 * access or outbound network calls, so the suite is reproducible.
 */

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? null;
$method = is_string($requestMethod) ? $requestMethod : 'GET';
$requestUri = $_SERVER['REQUEST_URI'] ?? null;
$uri = is_string($requestUri) ? $requestUri : '/';
$parsedPath = parse_url($uri, PHP_URL_PATH);
$path = is_string($parsedPath) ? $parsedPath : '/';

if ($method !== 'GET' && $method !== 'HEAD') {
    http_response_code(405);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Method not allowed.\n";
    return;
}

$html = '<!DOCTYPE html>'
    . '<html lang="en"><head><title>Local test page</title>'
    . '<meta name="description" content="Deterministic page served by the integration fixture.">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
    . '<body><h1>Local test page</h1><p>Hello from the local HTTP server.</p></body></html>';

switch ($path) {
    case '/ok':
        header('Content-Type: text/html; charset=UTF-8');
        echo $html;
        return;

    case '/redirect':
        http_response_code(302);
        header('Location: /ok');
        return;

    case '/loop':
        http_response_code(302);
        header('Location: /loop');
        return;

    case '/redirect-to-metadata':
        http_response_code(302);
        header('Location: http://169.254.169.254/latest/meta-data/');
        return;

    case '/oversized':
        header('Content-Type: text/html; charset=UTF-8');
        // No Content-Length: the client can only notice the size while
        // streaming, which is exactly the limit under test.
        $chunk = str_repeat('a', 1024);
        for ($i = 0; $i < 64; $i++) {
            echo $chunk;
            flush();
        }
        return;

    case '/slow':
        header('Content-Type: text/html; charset=UTF-8');
        // Keep the connection busy long enough for the client timeout, but
        // stop once the client disconnects: the built-in server has one worker.
        for ($i = 0; $i < 20; $i++) {
            echo 'chunk';
            flush();
            if (connection_aborted() !== 0) {
                return;
            }
            usleep(100_000);
        }
        return;

    case '/json':
        header('Content-Type: application/json; charset=UTF-8');
        echo '{"ok":true}';
        return;

    case '/missing':
        http_response_code(404);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html><body><h1>Not found</h1></body></html>';
        return;

    case '/robots.txt':
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\nDisallow: /private\n";
        return;

    case '/sitemap.xml':
        header('Content-Type: application/xml; charset=UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>'
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            . '<url><loc>http://127.0.0.1/</loc></url></urlset>';
        return;
}

http_response_code(404);
header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html><body><h1>Unknown route</h1></body></html>';
