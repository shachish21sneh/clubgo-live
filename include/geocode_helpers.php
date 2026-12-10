<?php
/**
 * Server-Side Reverse Geocoding Helpers (Google Maps Geocoding API primary + OpenStreetMap fallback).
 *
 * - Stores API key securely in `tbl_setting.google_maps_api_key` (never hardcoded in git).
 * - Resolves Latitude + Longitude into structured address fields:
 *     venue_name, street_address, area, city, state, country, postal_code, formatted_address.
 */

if (!function_exists('cg_ensure_maps_key_column')) {
    function cg_ensure_maps_key_column($conn) {
        static $checked = false;
        if ($checked || !$conn || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;
        try {
            $res = @$conn->query("SHOW COLUMNS FROM tbl_setting LIKE 'google_maps_api_key'");
            if (!$res || $res->num_rows === 0) {
                @$conn->query("ALTER TABLE tbl_setting ADD COLUMN google_maps_api_key VARCHAR(255) NULL DEFAULT NULL");
            }
        } catch (Throwable $e) {
            error_log('cg_ensure_maps_key_column warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('cg_get_google_maps_api_key')) {
    function cg_get_google_maps_api_key($conn = null, array $set = []) {
        $envKey = trim((string)(getenv('GOOGLE_MAPS_API_KEY') ?: ''));
        if ($envKey !== '') {
            return $envKey;
        }
        if (!empty($set['google_maps_api_key'])) {
            return trim((string)$set['google_maps_api_key']);
        }
        if ($conn && ($conn instanceof mysqli)) {
            cg_ensure_maps_key_column($conn);
            $res = @$conn->query("SELECT google_maps_api_key FROM tbl_setting LIMIT 1");
            if ($res && ($row = $res->fetch_assoc()) && !empty($row['google_maps_api_key'])) {
                return trim((string)$row['google_maps_api_key']);
            }
        }
        return '';
    }
}

if (!function_exists('cg_http_get_json')) {
    function cg_http_get_json($url, array $headers = [], $timeoutSec = 8) {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeoutSec);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            $filteredHeaders = [];
            foreach ($headers as $h) {
                if (stripos($h, 'User-Agent:') === 0) {
                    curl_setopt($ch, CURLOPT_USERAGENT, trim(substr($h, 11)));
                } else {
                    $filteredHeaders[] = $h;
                }
            }
            if (!empty($filteredHeaders)) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $filteredHeaders);
            }
            $body = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($body === false || $body === '') {
                return ['ok' => false, 'http' => $httpCode, 'error' => $err ?: 'Empty HTTP response'];
            }
            $decoded = json_decode($body, true);
            if (!is_array($decoded)) {
                return ['ok' => false, 'http' => $httpCode, 'error' => 'Invalid JSON response'];
            }
            return ['ok' => ($httpCode >= 200 && $httpCode < 300), 'http' => $httpCode, 'data' => $decoded];
        }

        $hdrStr = implode("\r\n", $headers);
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'header'  => $hdrStr,
                'timeout' => $timeoutSec,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false || $body === '') {
            return ['ok' => false, 'http' => 0, 'error' => 'HTTP request failed'];
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'http' => 0, 'error' => 'Invalid JSON response'];
        }
        return ['ok' => true, 'http' => 200, 'data' => $decoded];
    }
}

if (!function_exists('cg_parse_google_geocode_results')) {
    /**
     * Extract structured address components from Google Maps Geocoding API results.
     */
    function cg_parse_google_geocode_results(array $results) {
        if (empty($results)) {
            return null;
        }

        // Prefer the most specific result that isn't solely a plus_code
        $best = $results[0];
        foreach ($results as $r) {
            $types = (array)($r['types'] ?? []);
            if (!in_array('plus_code', $types, true)) {
                $best = $r;
                break;
            }
        }

        $getComp = function (array $components, array $wantedTypes) {
            foreach ($wantedTypes as $t) {
                foreach ($components as $c) {
                    $cTypes = (array)($c['types'] ?? []);
                    if (in_array($t, $cTypes, true) && !empty($c['long_name'])) {
                        return trim((string)$c['long_name']);
                    }
                }
            }
            return '';
        };

        // Scan best result first, then merge any missing fields (like venue/building name) from sibling results
        $comps = (array)($best['address_components'] ?? []);
        $allComps = $comps;
        foreach ($results as $r) {
            if (!empty($r['address_components']) && is_array($r['address_components'])) {
                foreach ($r['address_components'] as $ac) {
                    $allComps[] = $ac;
                }
            }
        }

        $venueName = $getComp($comps, ['point_of_interest', 'establishment', 'premise', 'subpremise']);
        if ($venueName === '') {
            $venueName = $getComp($allComps, ['point_of_interest', 'establishment', 'premise']);
        }

        $streetNum = $getComp($comps, ['street_number']);
        $route     = $getComp($comps, ['route']);
        $sub3      = $getComp($comps, ['sublocality_level_3', 'sublocality_level_2']);
        $streetParts = array_filter([$streetNum, $route]);
        $streetAddress = trim(implode(' ', $streetParts));
        if ($streetAddress === '' && $sub3 !== '') {
            $streetAddress = $sub3;
        }

        $area = $getComp($comps, ['sublocality_level_1', 'sublocality', 'neighborhood', 'sublocality_level_2']);
        if ($area === '') {
            $area = $getComp($allComps, ['sublocality_level_1', 'sublocality', 'neighborhood']);
        }

        $city = $getComp($comps, ['locality', 'administrative_area_level_2', 'postal_town']);
        if ($city === '') {
            $city = $getComp($allComps, ['locality', 'administrative_area_level_2']);
        }

        $state      = $getComp($comps, ['administrative_area_level_1']) ?: $getComp($allComps, ['administrative_area_level_1']);
        $country    = $getComp($comps, ['country']) ?: $getComp($allComps, ['country']);
        $postalCode = $getComp($comps, ['postal_code']) ?: $getComp($allComps, ['postal_code']);

        $formatted = trim((string)($best['formatted_address'] ?? ''));
        // Strip leading Plus Code (e.g., "G7X2+QJ New Delhi...") when building clean full address
        if ($formatted !== '' && preg_match('/^[23456789CFGHJMPQRVWX]{4,8}\+[23456789CFGHJMPQRVWX]{2,3},?\s+/i', $formatted)) {
            $formatted = trim(preg_replace('/^[23456789CFGHJMPQRVWX]{4,8}\+[23456789CFGHJMPQRVWX]{2,3},?\s+/i', '', $formatted));
        }

        if ($formatted === '') {
            $formatted = cg_compose_formatted_address($venueName, $streetAddress, $area, $city, $state, $postalCode, $country);
        } elseif ($venueName !== '' && stripos($formatted, $venueName) === false) {
            $formatted = $venueName . ', ' . $formatted;
        }

        return [
            'venue_name'        => $venueName,
            'street_address'    => $streetAddress,
            'area'              => $area,
            'city'              => $city,
            'state'             => $state,
            'country'           => $country,
            'postal_code'       => $postalCode,
            'formatted_address' => $formatted,
        ];
    }
}

if (!function_exists('cg_parse_nominatim_result')) {
    /**
     * Extract structured address components from OpenStreetMap Nominatim reverse response.
     */
    function cg_parse_nominatim_result(array $data) {
        if (empty($data) || !empty($data['error'])) {
            return null;
        }

        $addr = is_array($data['address'] ?? null) ? $data['address'] : [];
        $pick = function (array $keys) use ($addr) {
            foreach ($keys as $k) {
                if (!empty($addr[$k]) && is_string($addr[$k])) {
                    return trim($addr[$k]);
                }
            }
            return '';
        };

        $houseNum = str_replace(';', '/', $pick(['house_number']));
        $road     = $pick(['road', 'pedestrian', 'footway', 'street', 'residential', 'path']);
        $streetAddress = trim(implode(' ', array_filter([$houseNum, $road])));

        $area = $pick(['suburb', 'neighbourhood', 'quarter', 'administrative', 'city_district', 'hamlet', 'village', 'town']);
        $city = $pick(['city', 'town', 'municipality', 'county', 'state_district']);
        if ($city === '' && $area !== '') {
            $city = $area;
        }
        $state      = $pick(['state', 'region']);
        $country    = $pick(['country']);
        $postalCode = $pick(['postcode']);

        $venueName = trim((string)($data['name'] ?? ''));
        if ($venueName !== '' && (strcasecmp($venueName, $city) === 0 || strcasecmp($venueName, $area) === 0 || strcasecmp($venueName, $road) === 0 || strcasecmp($venueName, $streetAddress) === 0)) {
            $venueName = '';
        }
        if ($venueName === '') {
            $venueName = $pick(['amenity', 'building', 'retail', 'leisure', 'tourism', 'shop', 'club', 'hotel', 'mall', 'commercial', 'office', 'industrial']);
            if ($venueName !== '' && (strcasecmp($venueName, $city) === 0 || strcasecmp($venueName, $area) === 0 || strcasecmp($venueName, $road) === 0)) {
                $venueName = '';
            }
        }

        $formatted = cg_compose_formatted_address($venueName, $streetAddress, $area, $city, $state, $postalCode, $country);
        if ($formatted === '' && !empty($data['display_name'])) {
            $formatted = trim((string)$data['display_name']);
        }

        if ($formatted === '') {
            return null;
        }

        return [
            'venue_name'        => $venueName,
            'street_address'    => $streetAddress,
            'area'              => $area,
            'city'              => $city,
            'state'             => $state,
            'country'           => $country,
            'postal_code'       => $postalCode,
            'formatted_address' => $formatted,
        ];
    }
}

if (!function_exists('cg_parse_bigdatacloud_result')) {
    /**
     * Extract structured address components from BigDataCloud reverse geocoding fallback.
     */
    function cg_parse_bigdatacloud_result(array $data) {
        if (empty($data)) {
            return null;
        }
        $area       = trim((string)($data['locality'] ?? ''));
        $city       = trim((string)($data['city'] ?? ''));
        $state      = trim((string)($data['principalSubdivision'] ?? ''));
        $country    = trim((string)($data['countryName'] ?? ''));
        $postalCode = trim((string)($data['postcode'] ?? ''));

        // Require at least a country or state so open-ocean region labels (e.g. "Polynesian Triangle") are treated as unresolvable
        if ($country === '' && $state === '') {
            return null;
        }
        if ($city === '' && $area !== '') {
            $city = $area;
            $area = '';
        }

        $formatted = cg_compose_formatted_address('', '', $area, $city, $state, $postalCode, $country);
        if ($formatted === '') {
            return null;
        }

        return [
            'venue_name'        => '',
            'street_address'    => '',
            'area'              => $area,
            'city'              => $city,
            'state'             => $state,
            'country'           => $country,
            'postal_code'       => $postalCode,
            'formatted_address' => $formatted,
        ];
    }
}

if (!function_exists('cg_compose_formatted_address')) {
    /**
     * Combine non-empty, non-duplicate address parts into a clean single-line address.
     */
    function cg_compose_formatted_address($venueName, $streetAddress, $area, $city, $state, $postalCode, $country) {
        $cityStr   = trim((string)$city);
        $stateStr  = trim((string)$state);
        $zipStr    = trim((string)$postalCode);
        $sameCityState = ($cityStr !== '' && $stateStr !== '' && strcasecmp($cityStr, $stateStr) === 0);

        $rawParts = [];
        foreach ([$venueName, $streetAddress, $area] as $p) {
            $p = trim((string)$p);
            if ($p !== '') {
                $rawParts[] = $p;
            }
        }
        if (!$sameCityState && $cityStr !== '') {
            $rawParts[] = $cityStr;
        }
        $stateZip = trim(implode(' ', array_filter([$sameCityState ? $cityStr : $stateStr, $zipStr])));
        if ($stateZip !== '') {
            $rawParts[] = $stateZip;
        }
        $country = trim((string)$country);
        if ($country !== '') {
            $rawParts[] = $country;
        }

        $dedup = [];
        $seen = [];
        foreach ($rawParts as $part) {
            $norm = strtolower(preg_replace('/\s+/', ' ', $part));
            if ($norm !== '' && !isset($seen[$norm])) {
                $seen[$norm] = true;
                $dedup[] = $part;
            }
        }
        return implode(', ', $dedup);
    }
}

if (!function_exists('cg_suggested_place_name')) {
    /**
     * Pick the cleanest concise Place Name from structured address components.
     */
    function cg_suggested_place_name(array $addr) {
        $venue  = trim((string)($addr['venue_name'] ?? ''));
        $street = trim((string)($addr['street_address'] ?? ''));
        $area   = trim((string)($addr['area'] ?? ''));
        $city   = trim((string)($addr['city'] ?? ''));

        if ($venue !== '') {
            if ($area !== '' && stripos($venue, $area) === false) {
                return $venue . ', ' . $area;
            }
            return $venue;
        }
        if ($area !== '' && $city !== '' && strcasecmp($area, $city) !== 0) {
            return $area . ', ' . $city;
        }
        if ($street !== '' && $city !== '' && strcasecmp($street, $city) !== 0) {
            return $street . ', ' . $city;
        }
        if ($area !== '') {
            return $area;
        }
        if ($street !== '') {
            return $street;
        }
        return $city;
    }
}

if (!function_exists('cg_reverse_geocode')) {
    /**
     * Reverse geocode (lat, lng) using Google Maps Geocoding API first,
     * falling back cleanly to OpenStreetMap Nominatim & BigDataCloud if Google returns REQUEST_DENIED/billing pending.
     */
    function cg_reverse_geocode($latRaw, $lngRaw, $conn = null, array $set = []) {
        $latStr = trim((string)$latRaw);
        $lngStr = trim((string)$lngRaw);

        if ($latStr === '' || $lngStr === '' || !is_numeric($latStr) || !is_numeric($lngStr)) {
            return [
                'ok'      => false,
                'code'    => 400,
                'message' => 'Please enter valid numeric Latitude and Longitude values.',
            ];
        }

        $lat = (float)$latStr;
        $lng = (float)$lngStr;

        if (!is_finite($lat) || !is_finite($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return [
                'ok'      => false,
                'code'    => 400,
                'message' => 'Coordinates out of range. Latitude must be between -90 and 90, and Longitude between -180 and 180.',
            ];
        }

        if (abs($lat) < 0.00001 && abs($lng) < 0.00001) {
            return [
                'ok'      => false,
                'code'    => 400,
                'message' => 'Please enter real venue coordinates instead of 0.0, 0.0.',
            ];
        }

        $googleNotice = '';
        $apiKey = cg_get_google_maps_api_key($conn, $set);

        // 1. Primary: Google Maps Geocoding API
        if ($apiKey !== '') {
            $gUrl = 'https://maps.googleapis.com/maps/api/geocode/json?latlng='
                . rawurlencode($lat . ',' . $lng)
                . '&language=en&key=' . rawurlencode($apiKey);

            $gResp = cg_http_get_json($gUrl, ['Accept: application/json'], 8);
            if ($gResp['ok'] && !empty($gResp['data'])) {
                $status = (string)($gResp['data']['status'] ?? '');
                if ($status === 'OK' && !empty($gResp['data']['results'])) {
                    $parsed = cg_parse_google_geocode_results($gResp['data']['results']);
                    if ($parsed !== null) {
                        $parsed['place_name'] = cg_suggested_place_name($parsed);
                        return [
                            'ok'       => true,
                            'provider' => 'google',
                            'lat'      => round($lat, 7),
                            'lng'      => round($lng, 7),
                            'address'  => $parsed,
                        ];
                    }
                } elseif ($status === 'ZERO_RESULTS') {
                    return [
                        'ok'      => false,
                        'code'    => 404,
                        'message' => 'No street or venue address could be found for these coordinates. Please verify the latitude and longitude.',
                    ];
                } else {
                    $googleNotice = trim((string)($gResp['data']['error_message'] ?? $status));
                }
            }
        }

        // 2. Automatic Fallback: OpenStreetMap Nominatim Reverse Geocoding
        $nUrl = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat='
            . rawurlencode((string)$lat)
            . '&lon=' . rawurlencode((string)$lng)
            . '&addressdetails=1&zoom=18&accept-language=en';

        $nResp = cg_http_get_json($nUrl, [
            'Accept: application/json',
            'User-Agent: ClubGoAdmin/2.0 (clubgo.dev@gmail.com)',
        ], 8);

        if ($nResp['ok'] && !empty($nResp['data'])) {
            $parsed = cg_parse_nominatim_result($nResp['data']);
            if ($parsed !== null) {
                $parsed['place_name'] = cg_suggested_place_name($parsed);
                return [
                    'ok'            => true,
                    'provider'      => 'openstreetmap',
                    'google_notice' => $googleNotice,
                    'lat'           => round($lat, 7),
                    'lng'           => round($lng, 7),
                    'address'       => $parsed,
                ];
            }
        }

        // 3. Secondary Fallback: BigDataCloud Reverse Geocode (handles Nominatim rate-limits)
        $bUrl = 'https://api.bigdatacloud.net/data/reverse-geocode-client?latitude='
            . rawurlencode((string)$lat)
            . '&longitude=' . rawurlencode((string)$lng)
            . '&localityLanguage=en';

        $bResp = cg_http_get_json($bUrl, ['Accept: application/json'], 8);
        if ($bResp['ok'] && !empty($bResp['data'])) {
            $parsed = cg_parse_bigdatacloud_result($bResp['data']);
            if ($parsed !== null) {
                $parsed['place_name'] = cg_suggested_place_name($parsed);
                return [
                    'ok'            => true,
                    'provider'      => 'bigdatacloud',
                    'google_notice' => $googleNotice,
                    'lat'           => round($lat, 7),
                    'lng'           => round($lng, 7),
                    'address'       => $parsed,
                ];
            }
        }

        return [
            'ok'      => false,
            'code'    => 404,
            'message' => 'Unable to resolve an address for the entered coordinates. Please check the latitude/longitude or enter the address manually.',
        ];
    }
}

if (!function_exists('cg_search_places')) {
    /**
     * Forward place search (query -> matching places with lat, lng & structured address).
     * Uses Google Maps Geocoding API primary + OpenStreetMap Nominatim search fallback.
     */
    function cg_search_places($queryRaw, $conn = null, array $set = []) {
        $query = trim(preg_replace('/\s+/', ' ', (string)$queryRaw));
        if (mb_strlen($query) < 2) {
            return [
                'ok'      => false,
                'code'    => 400,
                'message' => 'Please enter at least 2 characters to search for a place.',
            ];
        }

        $googleNotice = '';
        $apiKey = cg_get_google_maps_api_key($conn, $set);

        // 1. Primary: Google Maps Geocoding API (forward search)
        if ($apiKey !== '') {
            $gUrl = 'https://maps.googleapis.com/maps/api/geocode/json?address='
                . rawurlencode($query)
                . '&region=in&language=en&key=' . rawurlencode($apiKey);

            $gResp = cg_http_get_json($gUrl, ['Accept: application/json'], 8);
            if ($gResp['ok'] && !empty($gResp['data'])) {
                $status = (string)($gResp['data']['status'] ?? '');
                if ($status === 'OK' && !empty($gResp['data']['results'])) {
                    $places = [];
                    foreach (array_slice($gResp['data']['results'], 0, 5) as $item) {
                        $loc = $item['geometry']['location'] ?? null;
                        if (!is_array($loc) || !isset($loc['lat'], $loc['lng'])) {
                            continue;
                        }
                        $parsed = cg_parse_google_geocode_results([$item]);
                        if ($parsed === null) {
                            continue;
                        }
                        $parsed['place_name'] = cg_suggested_place_name($parsed);
                        $places[] = [
                            'lat'        => round((float)$loc['lat'], 7),
                            'lng'        => round((float)$loc['lng'], 7),
                            'place_name' => $parsed['place_name'],
                            'address'    => $parsed,
                        ];
                    }
                    if (!empty($places)) {
                        return [
                            'ok'       => true,
                            'provider' => 'google',
                            'query'    => $query,
                            'places'   => $places,
                        ];
                    }
                } elseif ($status === 'ZERO_RESULTS') {
                    // Fall through to Nominatim just in case OSM knows the venue
                } else {
                    $googleNotice = trim((string)($gResp['data']['error_message'] ?? $status));
                }
            }
        }

        // 2. Automatic Fallback: OpenStreetMap Nominatim Search (with smart query simplification fallback)
        $nomQueries = [$query];
        if (strpos($query, ',') !== false) {
            $commaParts = array_values(array_filter(array_map('trim', explode(',', $query)), function ($p) {
                return $p !== '';
            }));
            if (count($commaParts) >= 2) {
                $nomQueries[] = implode(', ', array_slice($commaParts, 1));
                $nomQueries[] = $commaParts[1];
            }
        } else {
            $words = preg_split('/\s+/', $query);
            if (is_array($words) && count($words) >= 4) {
                $nomQueries[] = $words[0] . ' ' . $words[1] . ' ' . $words[count($words) - 1];
                $nomQueries[] = $words[0] . ' ' . $words[1];
            }
        }
        $nomQueries = array_values(array_unique($nomQueries));

        foreach ($nomQueries as $qIdx => $nomQ) {
            if ($qIdx > 0) {
                usleep(250000);
            }
            $nUrl = 'https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&limit=5&accept-language=en&q='
                . rawurlencode($nomQ);

            $nResp = cg_http_get_json($nUrl, [
                'Accept: application/json',
                'User-Agent: ClubGoAdmin/2.0 (clubgo.dev@gmail.com)',
            ], 8);

            if ($nResp['ok'] && !empty($nResp['data']) && is_array($nResp['data'])) {
                $places = [];
                foreach ($nResp['data'] as $item) {
                    if (!is_array($item) || !isset($item['lat'], $item['lon'])) {
                        continue;
                    }
                    $parsed = cg_parse_nominatim_result($item);
                    if ($parsed === null) {
                        continue;
                    }
                    $parsed['place_name'] = cg_suggested_place_name($parsed);
                    $places[] = [
                        'lat'        => round((float)$item['lat'], 7),
                        'lng'        => round((float)$item['lon'], 7),
                        'place_name' => $parsed['place_name'],
                        'address'    => $parsed,
                    ];
                }
                if (!empty($places)) {
                    return [
                        'ok'            => true,
                        'provider'      => 'openstreetmap',
                        'google_notice' => $googleNotice,
                        'query'         => $query,
                        'matched_query' => $nomQ,
                        'places'        => $places,
                    ];
                }
            }
        }

        return [
            'ok'      => false,
            'code'    => 404,
            'message' => 'No matching places found for "' . $query . '". Try adding the city/area or enter Latitude & Longitude directly.',
        ];
    }
}
