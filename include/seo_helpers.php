<?php
/**
 * ClubGo SEO URL & Slug Helpers
 * Clean title-based URLs across the entire website (no .php extensions or numeric IDs).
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
        return $scheme . '://' . $host . cg_base_path() . ltrim((string)$relativePath, '/');
    }
}

if (!function_exists('cg_is_legacy_php_request')) {
    function cg_is_legacy_php_request($phpFilename) {
        if (!in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'HEAD'], true)) {
            return false;
        }
        $reqPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        return (bool)preg_match('#/' . preg_quote($phpFilename, '#') . '$#i', $reqPath);
    }
}

if (!function_exists('cg_redirect_301')) {
    function cg_redirect_301($relativePath = '') {
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . cg_absolute_url($relativePath));
        exit;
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
        return 'venues';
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
        return 'events';
    }
}

if (!function_exists('cg_book_url')) {
    function cg_book_url($ev) {
        if (is_array($ev)) {
            $slug = trim((string)($ev['slug'] ?? ''));
            if ($slug === '' && !empty($ev['title'])) {
                $slug = cg_slugify($ev['title'], 'event');
            }
            if ($slug !== '') {
                return 'book/' . rawurlencode($slug);
            }
            if (!empty($ev['id'])) {
                return 'book_ticket.php?eid=' . (int)$ev['id'];
            }
        }
        return 'events';
    }
}

if (!function_exists('cg_category_url')) {
    function cg_category_url($cat) {
        $title = is_array($cat) ? ($cat['title'] ?? '') : (string)$cat;
        $slug = cg_slugify($title, '');
        return $slug !== '' ? ('events/category/' . rawurlencode($slug)) : 'events';
    }
}

if (!function_exists('cg_events_url')) {
    function cg_events_url($catSlug = '', $date = 'all', $isFree = false, $searchQ = '') {
        $catSlug = trim((string)$catSlug);
        $date = trim((string)$date);
        $searchQ = trim((string)$searchQ);
        $q = [];

        if ($catSlug !== '') {
            $path = 'events/category/' . rawurlencode($catSlug);
            if (in_array($date, ['today', 'tomorrow', 'weekend'], true)) {
                $q['date'] = $date;
            }
            if ($isFree) {
                $q['free'] = '1';
            }
        } elseif ($isFree && !in_array($date, ['today', 'tomorrow', 'weekend'], true) && $searchQ === '') {
            return 'offers';
        } elseif (in_array($date, ['today', 'tomorrow', 'weekend'], true)) {
            $path = 'events/' . $date;
            if ($isFree) {
                $q['free'] = '1';
            }
        } else {
            $path = $isFree ? 'offers' : 'events';
        }

        if ($searchQ !== '') {
            $q['q'] = $searchQ;
        }
        return !empty($q) ? ($path . '?' . http_build_query($q)) : $path;
    }
}

if (!function_exists('cg_venues_url')) {
    function cg_venues_url($vcatSlug = '', $cityId = 0, $searchQ = '') {
        $vcatSlug = trim((string)$vcatSlug);
        $searchQ = trim((string)$searchQ);
        $path = $vcatSlug !== '' ? ('venues/' . rawurlencode($vcatSlug)) : 'venues';
        $q = [];
        if ((int)$cityId > 0) {
            $q['city'] = (int)$cityId;
        }
        if ($searchQ !== '') {
            $q['q'] = $searchQ;
        }
        return !empty($q) ? ($path . '?' . http_build_query($q)) : $path;
    }
}

if (!function_exists('cg_page_url')) {
    function cg_page_url($page) {
        $title = is_array($page) ? ($page['title'] ?? '') : (string)$page;
        $slug = cg_slugify($title, 'info');
        return 'page/' . rawurlencode($slug);
    }
}

if (!function_exists('cg_ticket_url')) {
    function cg_ticket_url($tid, $confirmed = false) {
        return 'ticket/' . (int)$tid . ($confirmed ? '?confirmed=1' : '');
    }
}

if (!function_exists('cg_blog_url')) {
    function cg_blog_url($blog) {
        $slug = is_array($blog) ? trim((string)($blog['slug'] ?? '')) : '';
        if ($slug === '' && is_array($blog)) {
            $slug = cg_slugify($blog['title'] ?? '', 'post');
        } elseif ($slug === '' && is_string($blog)) {
            $slug = cg_slugify($blog, 'post');
        }
        return 'blog/' . rawurlencode($slug);
    }
}

if (!function_exists('cg_blogs_url')) {
    function cg_blogs_url($catSlug = '', $searchQ = '') {
        $catSlug = trim((string)$catSlug);
        $searchQ = trim((string)$searchQ);
        $path = $catSlug !== '' ? ('blog/category/' . rawurlencode($catSlug)) : 'blog';
        if ($searchQ !== '') {
            return $path . '?' . http_build_query(['q' => $searchQ]);
        }
        return $path;
    }
}
