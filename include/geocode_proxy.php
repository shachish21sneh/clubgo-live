<?php
/**
 * Admin Geocoding & Place Search JSON Endpoint
 * - Reverse geocode: GET/POST `lat` & `lng` (or `latitude` & `longitude`)
 * - Forward place search: GET/POST `q` (or `query`) or `mode=search`
 */
@ini_set('serialize_precision', '-1');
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

$mode  = strtolower(trim((string)($_REQUEST['mode'] ?? '')));
$query = trim((string)($_REQUEST['q'] ?? $_REQUEST['query'] ?? ''));
$lat   = $_REQUEST['lat'] ?? $_REQUEST['latitude'] ?? '';
$lng   = $_REQUEST['lng'] ?? $_REQUEST['lon'] ?? $_REQUEST['longitude'] ?? $_REQUEST['longtitude'] ?? '';

if ($query === '' && $lat === '' && $lng === '') {
    $rawBody = file_get_contents('php://input');
    $json = json_decode((string)$rawBody, true);
    if (is_array($json)) {
        $mode  = strtolower(trim((string)($json['mode'] ?? $mode)));
        $query = trim((string)($json['q'] ?? $json['query'] ?? ''));
        $lat   = $json['lat'] ?? $json['latitude'] ?? '';
        $lng   = $json['lng'] ?? $json['lon'] ?? $json['longitude'] ?? $json['longtitude'] ?? '';
    }
}

$settingsArr = is_array($set ?? null) ? $set : [];
if ($mode === 'search' || ($query !== '' && $lat === '' && $lng === '')) {
    $result = cg_search_places($query, $event, $settingsArr);
} else {
    $result = cg_reverse_geocode($lat, $lng, $event, $settingsArr);
}

if (empty($result['ok'])) {
    http_response_code((int)($result['code'] ?? 400));
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
