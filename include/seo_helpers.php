<?php
/**
 * ClubGo SEO URL & Slug Helpers
 * Clean title-based URLs: /v2/venue/<venue-slug> and /v2/event/<event-slug>
 */

if (!function_exists('cg_slugify')) {
    function cg_slugify($text, $fallback = 'item') {
        $text = html_entity_decode((string)$text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace('&', ' and ', $text);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($converted !== false && $converted !== '') {
                $text = $converted;
            }
        }
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim((string)$text, '-');
        if (strlen($text) > 180) {
            $text = rtrim(substr($text, 0, 180), '-');
        }
        return $text !== '' ? $text : $fallback;
    }
}

if (!function_exists('cg_base_path')) {
    function cg_base_path() {
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
        $scriptDir = str_replace('\\', '/', $scriptDir);
        $scriptDir = rtrim($scriptDir, '/');
        return ($scriptDir === '' || $scriptDir === '.') ? '/' : ($scriptDir . '/');
    }
}

if (!function_exists('cg_absolute_url')) {
    function cg_absolute_url($relativePath = '') {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'www.clubgo.in';
        return $scheme . '://' . $host . cg_base_path() . ltrim($relativePath, '/');
    }
}

if (!function_exists('cg_unique_slug')) {
    function cg_unique_slug($conn, $table, $idCol, $title, $excludeId = 0, $extraHint = '') {
        $base = cg_slugify($title, $table === 'tbl_veneu' ? 'venue' : 'event');
        $candidate = $base;
        $attempt = 0;

        while (true) {
            $esc = $conn->real_escape_string($candidate);
            $sql = "SELECT `$idCol` FROM `$table` WHERE `slug` = '$esc'";
            if ($excludeId > 0) {
                $sql .= " AND `$idCol` != " . (int)$excludeId;
            }
            $sql .= " LIMIT 1";
            $chk = @$conn->query($sql);
            if (!$chk || $chk->num_rows === 0) {
                return $candidate;
            }
            $attempt++;
            if ($attempt === 1 && $extraHint !== '') {
                $hintSlug = cg_slugify($extraHint, '');
                if ($hintSlug !== '' && strpos($base, $hintSlug) === false) {
                    $candidate = substr($base, 0, 160) . '-' . $hintSlug;
                    continue;
                }
            }
            $candidate = substr($base, 0, 170) . '-' . ($attempt + 1);
        }
    }
}

if (!function_exists('cg_venue_url')) {
    function cg_venue_url($venue) {
        if (is_array($venue)) {
            $slug = trim((string)($venue['slug'] ?? ''));
            if ($slug === '' && !empty($venue['loc_title'])) {
                $slug = cg_slugify($venue['loc_title'], 'venue');
            }
            if ($slug !== '') {
                return 'venue/' . rawurlencode($slug);
            }
            if (!empty($venue['loc_id'])) {
                return 'venue_detail.php?id=' . (int)$venue['loc_id'];
            }
        }
        return 'venues.php';
    }
}

if (!function_exists('cg_event_url')) {
    function cg_event_url($ev) {
        if (is_array($ev)) {
            $slug = trim((string)($ev['slug'] ?? ''));
            if ($slug === '' && !empty($ev['title'])) {
                $slug = cg_slugify($ev['title'], 'event');
            }
            if ($slug !== '') {
                return 'event/' . rawurlencode($slug);
            }
            if (!empty($ev['id'])) {
                return 'event_detail.php?id=' . (int)$ev['id'];
            }
        }
        return 'events.php';
    }
}
