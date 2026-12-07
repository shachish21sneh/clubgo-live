<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$emitUrl = function ($loc, $lastmod = '', $changefreq = 'weekly', $priority = '0.7') {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
    if ($lastmod !== '') {
        echo "    <lastmod>" . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
    }
    echo "    <changefreq>" . $changefreq . "</changefreq>\n";
    echo "    <priority>" . $priority . "</priority>\n";
    echo "  </url>\n";
};

$isIndexable = function ($robots) {
    return stripos((string)$robots, 'noindex') === false;
};

// 1. Static / Global Listing Pages (respect tbl_seo_pages meta_robots)
$globalPages = [
    'home'   => ['', 'daily', '1.0'],
    'events' => ['events', 'daily', '0.9'],
    'offers' => ['offers', 'daily', '0.9'],
    'venues' => ['venues', 'daily', '0.9'],
    'blog'   => ['blog', 'daily', '0.8'],
];
foreach ($globalPages as $key => $cfg) {
    $seo = cg_load_page_seo($event, $key);
    if ($isIndexable($seo['meta_robots'] ?? 'index, follow')) {
        $lm = !empty($seo['updated_at']) ? date('Y-m-d', strtotime($seo['updated_at'])) : date('Y-m-d');
        $emitUrl(cg_absolute_url($cfg[0]), $lm, $cfg[1], $cfg[2]);
    }
}

// 2. Event Categories
$catRes = @$event->query("SELECT id, title, meta_robots FROM tbl_cat WHERE status = 1 ORDER BY id ASC");
if ($catRes) {
    while ($c = $catRes->fetch_assoc()) {
        if ($isIndexable($c['meta_robots'] ?? '')) {
            $emitUrl(cg_absolute_url(cg_category_url($c)), '', 'weekly', '0.7');
        }
    }
}

// 3. Venue Categories
$vcRes = @$event->query("SELECT id, name, meta_robots FROM tbl_venue_category WHERE status = 'A' ORDER BY id ASC");
if ($vcRes) {
    while ($vc = $vcRes->fetch_assoc()) {
        if ($isIndexable($vc['meta_robots'] ?? '')) {
            $emitUrl(cg_absolute_url(cg_venues_url(cg_slugify($vc['name'], 'venues'))), '', 'weekly', '0.7');
        }
    }
}

// 4. Published Events
$evRes = @$event->query("SELECT id, title, slug, sdate, updated_at, meta_robots FROM tbl_event WHERE status = 1 ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, id DESC LIMIT 500");
if ($evRes) {
    while ($ev = $evRes->fetch_assoc()) {
        if ($isIndexable($ev['meta_robots'] ?? '')) {
            $lm = !empty($ev['updated_at']) ? date('Y-m-d', strtotime($ev['updated_at'])) : (!empty($ev['sdate']) ? $ev['sdate'] : '');
            $emitUrl(cg_absolute_url(cg_event_url($ev)), $lm, 'daily', '0.8');
        }
    }
}

// 5. Active Venues
$venRes = @$event->query("SELECT loc_id, loc_title, slug, loc_updated_on, meta_robots FROM tbl_veneu WHERE loc_status = 'A' ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, loc_id DESC LIMIT 500");
if ($venRes) {
    while ($v = $venRes->fetch_assoc()) {
        if ($isIndexable($v['meta_robots'] ?? '')) {
            $lm = !empty($v['loc_updated_on']) ? date('Y-m-d', strtotime($v['loc_updated_on'])) : '';
            $emitUrl(cg_absolute_url(cg_venue_url($v)), $lm, 'weekly', '0.8');
        }
    }
}

// 6. Published Blog Posts
$bRes = @$event->query("SELECT id, title, slug, published_at, updated_at, meta_robots FROM tbl_blog WHERE status = 1 ORDER BY published_at DESC, id DESC LIMIT 500");
if ($bRes) {
    while ($b = $bRes->fetch_assoc()) {
        if ($isIndexable($b['meta_robots'] ?? '')) {
            $lm = !empty($b['updated_at']) ? date('Y-m-d', strtotime($b['updated_at'])) : (!empty($b['published_at']) ? $b['published_at'] : '');
            $emitUrl(cg_absolute_url(cg_blog_url($b)), $lm, 'weekly', '0.8');
        }
    }
}

// 7. Published CMS Pages
$pRes = @$event->query("SELECT id, title, meta_robots FROM tbl_page WHERE status = 1 ORDER BY id ASC");
if ($pRes) {
    while ($p = $pRes->fetch_assoc()) {
        if ($isIndexable($p['meta_robots'] ?? '')) {
            $emitUrl(cg_absolute_url(cg_page_url($p)), '', 'monthly', '0.5');
        }
    }
}

echo "</urlset>\n";
