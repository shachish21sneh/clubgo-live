<?php
/**
 * Admin Reverse Geocoding JSON Endpoint
 * Accepts GET/POST `lat` & `lng` (or `latitude` & `longitude`) and returns structured address details.
 */
require_once __DIR__ . '/eventconfig.php';
require_once __DIR__ . '/geocode_helpers.php';

header('Content-Type: application/json; charset=utf-8');

// Require authenticated admin session
if (empty($_SESSION['eventname'])) {
    http_response_code(401);
    echo json_encode([
        'ok'      => false,
        'message' => 'Admin authentication required.',
    ]);
    exit;
}

$lat = $_REQUEST['lat'] ?? $_REQUEST['latitude'] ?? '';
$lng = $_REQUEST['lng'] ?? $_REQUEST['lon'] ?? $_REQUEST['longitude'] ?? $_REQUEST['longtitude'] ?? '';

if ($lat === '' && $lng === '') {
    $rawBody = file_get_contents('php://input');
    $json = json_decode((string)$rawBody, true);
    if (is_array($json)) {
        $lat = $json['lat'] ?? $json['latitude'] ?? '';
        $lng = $json['lng'] ?? $json['lon'] ?? $json['longitude'] ?? $json['longtitude'] ?? '';
    }
}

$result = cg_reverse_geocode($lat, $lng, $event, is_array($set ?? null) ? $set : []);

if (empty($result['ok'])) {
    http_response_code((int)($result['code'] ?? 400));
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
