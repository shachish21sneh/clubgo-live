<?php
/**
 * ClubGo SEO URL & Slug Helpers
 * Clean title-based URLs across the entire website (no .php extensions or numeric IDs).
 */

if (!function_exists('cg_strip_phone_numbers')) {
    function cg_strip_phone_numbers($text) {
        $text = html_entity_decode((string)$text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 1. Remove booking/call/contact phrases followed by a 7+ digit phone number (works for space or hyphen-delimited slugs too)
        $text = preg_replace(
            '/(?:^|[\s\|,:;\-\(\)\/])(?:for[\s\-]+(?:table[\s\-]+|vip[\s\-]+)?bookings?|table[\s\-]+bookings?|bookings?|call(?:[\s\-]+us|[\s\-]+now|[\s\-]+for[\s\-]+bookings?)?|contact(?:[\s\-]+us|[\s\-]+for[\s\-]+bookings?)?|whatsapp|rsvp|enquir(?:y|ies)|inquir(?:y|ies)|ph(?:one)?|mob(?:ile)?|tel|helpline|info)[\s\|,:;\-\(\)\/@]*(?:\+?\s*(?:91|0)?[\s\-\.]?)?(?:\d[\d\s\-\.\(\)]{6,}\d)/iu',
            ' ',
            $text
        );

        // 2. Remove any remaining standalone phone-like digit sequences (7+ total digits, excluding dates like 27-09-2026)
        $text = preg_replace_callback('/(?:\+?\d[\d\s\-\.\(\)]{6,}\d)/u', function ($m) {
            $raw = trim($m[0]);
            if (preg_match('/^\d{1,4}[\-\.\/]\d{1,2}[\-\.\/]\d{2,4}$/', $raw)) {
                return $m[0];
            }
            $digits = preg_replace('/\D/', '', $raw);
            if (strlen($digits) >= 7) {
                return ' ';
            }
            return $m[0];
        }, $text);

        // 3. Clean orphaned trailing booking/contact CTA words left after removing phone numbers
        $text = preg_replace(
            '/(?:[\s\|,:;\-\/]*\b(?:for[\s\-]+(?:table[\s\-]+|vip[\s\-]+)?bookings?|table[\s\-]+bookings?|bookings?|call(?:[\s\-]+us|[\s\-]+now)?|contact(?:[\s\-]+us)?|whatsapp|rsvp|enquir(?:y|ies)|inquir(?:y|ies)|ph(?:one)?|mob(?:ile)?|tel|helpline))+\s*$/iu',
            '',
            $text
        );

        // 4. Normalize whitespace and dangling edge separators
        $text = preg_replace('/\s{2,}/', ' ', (string)$text);
        $text = trim($text, " \t\n\r\0\x0B|:-,/");
        return $text;
    }
}

if (!function_exists('cg_slugify')) {
    function cg_slugify($text, $fallback = 'item') {
        $text = cg_strip_phone_numbers($text);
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
        $scriptDir = (string)preg_replace('#/(?:eapi|include|includes)$#i', '', $scriptDir);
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

if (!function_exists('cg_is_legacy_path_prefix')) {
    function cg_is_legacy_path_prefix($prefix) {
        if (!in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'HEAD'], true)) {
            return false;
        }
        $reqPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        $base = cg_base_path();
        $cleanPrefix = trim((string)$prefix, '/');
        return (bool)preg_match('#^' . preg_quote($base, '#') . preg_quote($cleanPrefix, '#') . '(?:/|$)#i', $reqPath);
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
        return 'news/' . rawurlencode($slug);
    }
}

if (!function_exists('cg_blogs_url')) {
    function cg_blogs_url($catSlug = '', $searchQ = '') {
        $catSlug = trim((string)$catSlug);
        $searchQ = trim((string)$searchQ);
        $path = $catSlug !== '' ? ('news/category/' . rawurlencode($catSlug)) : 'news';
        if ($searchQ !== '') {
            return $path . '?' . http_build_query(['q' => $searchQ]);
        }
        return $path;
    }
}

if (!function_exists('cg_valid_robots')) {
    function cg_valid_robots($val) {
        $allowed = ['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'];
        $v = strtolower(trim((string)$val));
        return in_array($v, $allowed, true) ? $v : 'index, follow';
    }
}

if (!function_exists('cg_load_page_seo')) {
    function cg_load_page_seo($conn, $pageKey) {
        if (!$conn || !($conn instanceof mysqli)) return [];
        $key = $conn->real_escape_string(trim((string)$pageKey));
        try {
            $res = @$conn->query("SELECT * FROM tbl_seo_pages WHERE page_key = '$key' LIMIT 1");
            if ($res && $res->num_rows > 0) {
                return $res->fetch_assoc();
            }
        } catch (Throwable $e) {}
        return [];
    }
}

if (!function_exists('cg_build_seo_meta')) {
    function cg_build_seo_meta($row, $fallbacks = []) {
        $row = is_array($row) ? $row : [];
        $title = trim((string)($row['meta_title'] ?? ''));
        if ($title === '') $title = trim((string)($fallbacks['title'] ?? 'ClubGo'));

        $desc = trim((string)($row['meta_description'] ?? ''));
        if ($desc === '') $desc = trim((string)($fallbacks['description'] ?? ''));

        $keywords = trim((string)($row['meta_keywords'] ?? ''));
        if ($keywords === '') $keywords = trim((string)($fallbacks['keywords'] ?? ''));

        $ogTitle = trim((string)($row['og_title'] ?? ''));
        if ($ogTitle === '') $ogTitle = $title;

        $ogDesc = trim((string)($row['og_description'] ?? ''));
        if ($ogDesc === '') $ogDesc = $desc;

        $ogImgRaw = trim((string)($row['og_image'] ?? ''));
        if ($ogImgRaw === '') $ogImgRaw = trim((string)($fallbacks['image'] ?? ''));
        $ogImg = '';
        if ($ogImgRaw !== '') {
            if (preg_match('/^https?:\/\//i', $ogImgRaw)) {
                $ogImg = $ogImgRaw;
            } else {
                $ogImg = cg_absolute_url(ltrim($ogImgRaw, '/'));
            }
        }

        $canonical = trim((string)($row['canonical_url'] ?? ''));
        if ($canonical !== '' && !preg_match('/^https?:\/\//i', $canonical)) {
            $canonical = cg_absolute_url(ltrim($canonical, '/'));
        }
        if ($canonical === '') $canonical = trim((string)($fallbacks['canonical'] ?? ''));

        $robots = cg_valid_robots($row['meta_robots'] ?? ($fallbacks['robots'] ?? 'index, follow'));
        $ogType = trim((string)($fallbacks['type'] ?? 'website'));

        return [
            'title'          => $title,
            'description'    => $desc,
            'keywords'       => $keywords,
            'og_title'       => $ogTitle,
            'og_description' => $ogDesc,
            'og_image'       => $ogImg,
            'og_type'        => $ogType,
            'canonical'      => $canonical,
            'robots'         => $robots,
        ];
    }
}

if (!function_exists('cg_extract_seo_post')) {
    function cg_extract_seo_post($conn, $existingOgImg = '') {
        $metaTitle    = trim((string)($_POST['meta_title'] ?? ''));
        $metaDesc     = trim((string)($_POST['meta_description'] ?? ''));
        $metaKeywords = trim((string)($_POST['meta_keywords'] ?? ''));
        $ogTitle      = trim((string)($_POST['og_title'] ?? ''));
        $ogDesc       = trim((string)($_POST['og_description'] ?? ''));
        $canonicalUrl = trim((string)($_POST['canonical_url'] ?? ''));
        $metaRobots   = cg_valid_robots($_POST['meta_robots'] ?? 'index, follow');

        $ogImg = trim((string)($_POST['existing_og_image'] ?? $existingOgImg));
        if (!empty($_POST['remove_og_image'])) {
            $ogImg = '';
        }
        if (!empty($_FILES['og_image_file']['name']) && !empty($_FILES['og_image_file']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['og_image_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $dir = dirname(__DIR__) . '/images/seo/';
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $fname = uniqid('og_') . '.' . $ext;
                if (move_uploaded_file($_FILES['og_image_file']['tmp_name'], $dir . $fname)) {
                    $ogImg = 'images/seo/' . $fname;
                }
            }
        }

        $raw = [
            'meta_title'       => $metaTitle,
            'meta_description' => $metaDesc,
            'meta_keywords'    => $metaKeywords,
            'og_title'         => $ogTitle,
            'og_description'   => $ogDesc,
            'og_image'         => $ogImg,
            'canonical_url'    => $canonicalUrl,
            'meta_robots'      => $metaRobots,
        ];

        $escaped = [];
        foreach ($raw as $k => $v) {
            $escaped[$k] = ($conn instanceof mysqli) ? $conn->real_escape_string($v) : $v;
        }
        return ['raw' => $raw, 'escaped' => $escaped];
    }
}

if (!function_exists('cg_parse_terms_sections')) {
    /**
     * Parse raw Terms & Conditions HTML (including malformed <ol><li><h2>...</h2></li><ul><li>...</li></ul></ol>)
     * into clean structured sections: [ ['title' => string, 'points' => string[]], ... ].
     */
    function cg_parse_terms_sections($rawHtml) {
        $html = trim((string)$rawHtml);
        if ($html === '') return [];

        // Normalize line breaks and strip redundant top-level "Terms & Conditions" h1 banner
        $html = preg_replace('#<center\b[^>]*>\s*<h1\b[^>]*>.*?</h1>\s*</center>#is', '', $html);
        $html = preg_replace('#^\s*<h1\b[^>]*>\s*terms\s*(?:&amp;|&|and)\s*conditions\s*</h1>#is', '', $html);

        $cleanText = function ($fragment) {
            $txt = preg_replace('#<br\s*/?>#i', "\n", (string)$fragment);
            $txt = strip_tags($txt);
            $txt = html_entity_decode($txt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $txt = str_replace("\xC2\xA0", ' ', $txt);
            $txt = preg_replace('/[ \t]+/', ' ', $txt);
            $txt = preg_replace('/\s*\n\s*/', "\n", $txt);
            return trim($txt);
        };

        $sections = [];
        $current = null;

        // Match headings (optionally wrapped inside <li><h2>...</h2></li>) OR content items (<li> / <p>)
        $pattern = '#(?:<li\b[^>]*>\s*)?<h([1-4])\b[^>]*>(.*?)</h\1>(?:\s*</li>)?|<li\b[^>]*>(.*?)</li>|<p\b[^>]*>(.*?)</p>#is';
        if (preg_match_all($pattern, $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $headingRaw = $m[2] ?? '';
                $liRaw      = $m[3] ?? '';
                $pRaw       = $m[4] ?? '';

                if ($headingRaw !== '') {
                    $title = $cleanText($headingRaw);
                    $title = preg_replace('/^\d+\s*[\.\)\-:]\s*/', '', $title);
                    if ($title === '' || preg_match('/^terms\s*(?:&|and)\s*conditions$/i', $title)) {
                        continue;
                    }
                    if ($current !== null && ($current['title'] !== '' || !empty($current['points']))) {
                        $sections[] = $current;
                    }
                    $current = ['title' => $title, 'points' => []];
                } elseif ($liRaw !== '' || $pRaw !== '') {
                    $frag = $liRaw !== '' ? $liRaw : $pRaw;
                    // If a <li> contains nested <ul>/<ol>, extract its own inner <li>s separately or strip nested lists
                    if (preg_match('#<h[1-4]\b#i', $frag)) {
                        continue;
                    }
                    $point = $cleanText($frag);
                    if ($point === '') continue;
                    if ($current === null) {
                        $current = ['title' => '', 'points' => []];
                    }
                    $current['points'][] = $point;
                }
            }
            if ($current !== null && ($current['title'] !== '' || !empty($current['points']))) {
                $sections[] = $current;
            }
        }

        // Fallback for plain text without HTML tags
        if (empty($sections)) {
            $plain = $cleanText($html);
            if ($plain !== '') {
                $lines = array_values(array_filter(array_map('trim', explode("\n", $plain)), function ($l) {
                    return $l !== '';
                }));
                if (!empty($lines)) {
                    $sections[] = ['title' => '', 'points' => $lines];
                }
            }
        }

        return $sections;
    }
}

if (!function_exists('cg_render_formatted_terms_html')) {
    /**
     * Render clean, editorial-grade structured Terms & Conditions markup for website cards & modals.
     */
    function cg_render_formatted_terms_html($rawHtml, $compact = false) {
        $sections = cg_parse_terms_sections($rawHtml);
        if (empty($sections)) {
            return '';
        }

        $cls = $compact ? 'cg-terms-sections cg-terms-sections--compact' : 'cg-terms-sections';
        $out = '<div class="' . $cls . '">';
        $secNum = 0;

        foreach ($sections as $sec) {
            $title  = trim((string)($sec['title'] ?? ''));
            $points = is_array($sec['points'] ?? null) ? $sec['points'] : [];
            if ($title === '' && empty($points)) continue;

            $out .= '<div class="cg-terms-section">';
            if ($title !== '') {
                $secNum++;
                $numStr = str_pad((string)$secNum, 2, '0', STR_PAD_LEFT);
                $out .= '<div class="cg-terms-sec-head">';
                $out .= '<span class="cg-terms-sec-num">' . htmlspecialchars($numStr) . '</span>';
                $out .= '<h4 class="cg-terms-sec-title">' . htmlspecialchars($title) . '</h4>';
                $out .= '</div>';
            }
            if (!empty($points)) {
                $out .= '<ul class="cg-terms-list">';
                foreach ($points as $pt) {
                    $out .= '<li><span class="cg-terms-dot" aria-hidden="true"></span><span>' . nl2br(htmlspecialchars($pt)) . '</span></li>';
                }
                $out .= '</ul>';
            }
            $out .= '</div>';
        }

        $out .= '</div>';
        return $out;
    }
}

if (!function_exists('cg_has_rich_text')) {
    /**
     * Returns true ONLY if the string/HTML contains real visible text (not empty tags like <p><br></p>, <p>&nbsp;</p>, whitespace, or "null")
     * or an embedded image tag.
     */
    function cg_has_rich_text($raw) {
        if ($raw === null || is_array($raw) || is_object($raw)) {
            return false;
        }
        $str = trim((string)$raw);
        if ($str === '' || strcasecmp($str, 'null') === 0) {
            return false;
        }
        if (preg_match('/<img\b[^>]+src=/i', $str)) {
            return true;
        }
        $clean = preg_replace('/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/i', '', $str);
        $clean = strip_tags($clean);
        $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Strip non-breaking spaces and zero-width characters
        $clean = preg_replace('/[\x{00A0}\x{200B}\x{200C}\x{200D}\x{FEFF}\s]+/u', '', $clean);
        return ($clean !== '' && strcasecmp($clean, 'null') !== 0);
    }
}

if (!function_exists('cg_parse_open_days')) {
    /**
     * Parses venue loc_days_json and returns ONLY days (in Mon..Sun order) that have valid start & end times configured by admin.
     * Each entry: ['day' => 'Friday', 'start' => '20:00', 'end' => '01:00', 'label' => '8:00 PM - 1:00 AM']
     */
    function cg_parse_open_days($jsonRaw) {
        $result = [];
        if (empty($jsonRaw)) {
            return $result;
        }
        $decoded = is_array($jsonRaw) ? $jsonRaw : json_decode((string)$jsonRaw, true);
        if (!is_array($decoded)) {
            return $result;
        }
        $allDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        foreach ($allDays as $day) {
            $d = $decoded[$day] ?? null;
            if (!is_array($d)) continue;
            $s = trim((string)($d['start'] ?? ''));
            $e = trim((string)($d['end'] ?? ''));
            if ($s === '' || $e === '') continue;
            $tsS = strtotime($s);
            $tsE = strtotime($e);
            if ($tsS === false || $tsE === false) continue;
            $result[$day] = [
                'day'   => $day,
                'start' => $s,
                'end'   => $e,
                'label' => date('g:i A', $tsS) . ' - ' . date('g:i A', $tsE),
            ];
        }
        return $result;
    }
}
