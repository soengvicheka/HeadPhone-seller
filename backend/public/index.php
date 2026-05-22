<?php

declare(strict_types=1);

function send_json(int $status, $body): void
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function send_html(int $status, string $html): void
{
    header('Content-Type: text/html; charset=utf-8');
    http_response_code($status);
    echo $html;
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

// Basic demo dataset (no database required).
$products = [
    [
        'id' => 1,
        'name' => 'SoundWave Pro X',
        'brand' => 'SoundWave',
        'category' => 'Over-Ear',
        'price' => 149.99,
        'description' => 'Comfortable over-ear headphones with punchy bass and balanced mids.',
        'image' => '/spa/images/over-ear.svg',
        'features' => ['Noise Isolation', '40h Battery', 'Fast Charging'],
        'stock' => 12,
    ],
    [
        'id' => 2,
        'name' => 'Studio Monitor 50',
        'brand' => 'Auralab',
        'category' => 'Studio',
        'price' => 219.00,
        'description' => 'Neutral studio monitoring with wide soundstage and accurate detail.',
        'image' => '/spa/images/studio.svg',
        'features' => ['Flat Response', 'Detachable Cable', 'Comfort Pads'],
        'stock' => 7,
    ],
    [
        'id' => 3,
        'name' => 'Swift Buds Air',
        'brand' => 'Swift',
        'category' => 'Earbuds',
        'price' => 89.50,
        'description' => 'Lightweight true wireless earbuds with clear vocals and deep bass.',
        'image' => '/spa/images/earbuds.svg',
        'features' => ['Bluetooth 5.3', 'Charging Case', 'Touch Controls'],
        'stock' => 20,
    ],
    [
        'id' => 4,
        'name' => 'GamePulse 7.1',
        'brand' => 'GamePulse',
        'category' => 'Gaming',
        'price' => 129.00,
        'description' => 'Gaming headset with spatial audio and a noise-cancelling mic.',
        'image' => '/spa/images/gaming.svg',
        'features' => ['Surround Sound', 'Noise-cancelling Mic', 'RGB Lighting'],
        'stock' => 9,
    ],
];

// Serve the SPA for any non-API path.
if (!str_starts_with($path, '/api/')) {
    if ($method !== 'GET') {
        send_json(405, ['message' => 'Method Not Allowed']);
    }
    $html = file_get_contents(__DIR__ . '/spa.html');
    if ($html === false) {
        send_html(500, 'Missing spa.html');
    }
    send_html(200, $html);
}

if ($method !== 'GET') {
    send_json(405, ['message' => 'Method Not Allowed']);
}

if ($path === '/api/products') {
    send_json(200, [
        'data' => $products,
    ]);
}

if (preg_match('#^/api/products/(\d+)$#', $path, $m)) {
    $id = (int) $m[1];
    foreach ($products as $p) {
        if ((int) $p['id'] === $id) {
            send_json(200, $p);
        }
    }
    send_json(404, ['message' => 'Not Found']);
}

send_json(404, ['message' => 'Not Found']);
