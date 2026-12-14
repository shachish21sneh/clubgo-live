<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';
cg_ensure_venue_menu_column($event);
cg_ensure_venue_location_columns($event);

$reqSlug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
$vid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$venue = null;

if ($reqSlug !== '') {
    $escSlug = $event->real_escape_string($reqSlug);
    $vQuery = @$event->query("SELECT v.*, c.name as city_name FROM tbl_veneu v LEFT JOIN tbl_city c ON v.loc_city_id = c.id WHERE v.slug='$escSlug' AND v.loc_status='A' LIMIT 1");
    if ($vQuery && $vQuery->num_rows > 0) {
        $venue = $vQuery->fetch_assoc();
    } else {
        $cleanReqSlug = cg_slugify($reqSlug, '');
        if ($cleanReqSlug !== '' && $cleanReqSlug !== strtolower($reqSlug)) {
            $escClean = $event->real_escape_string($cleanReqSlug);
            $vCleanQ = @$event->query("SELECT v.*, c.name as city_name FROM tbl_veneu v LEFT JOIN tbl_city c ON v.loc_city_id = c.id WHERE (v.slug='$escClean' OR v.slug LIKE '$escClean-%') AND v.loc_status='A' ORDER BY (v.slug='$escClean') DESC, v.loc_id DESC LIMIT 1");
            if ($vCleanQ && $vCleanQ->num_rows > 0) {
                cg_redirect_301(cg_venue_url($vCleanQ->fetch_assoc()));
            }
        }
        // Fallback match against computed title slug if row wasn't backfilled yet
        $allV = $event->query("SELECT v.*, c.name as city_name FROM tbl_veneu v LEFT JOIN tbl_city c ON v.loc_city_id = c.id WHERE v.loc_status='A'");
        if ($allV) {
            while ($row = $allV->fetch_assoc()) {
                $rowSlug = cg_slugify($row['loc_title'], 'venue');
                if ($rowSlug === strtolower($reqSlug) || ($cleanReqSlug !== '' && $rowSlug === $cleanReqSlug)) {
                    if ($cleanReqSlug !== '' && $cleanReqSlug !== strtolower($reqSlug)) {
                        cg_redirect_301(cg_venue_url($row));
                    }
                    $venue = $row;
                    break;
                }
            }
        }
    }
} elseif ($vid > 0) {
    $vQuery = $event->query("SELECT v.*, c.name as city_name FROM tbl_veneu v LEFT JOIN tbl_city c ON v.loc_city_id = c.id WHERE v.loc_id=$vid AND v.loc_status='A' LIMIT 1");
    if ($vQuery && $vQuery->num_rows > 0) {
        $venue = $vQuery->fetch_assoc();
        // 301 Permanent SEO Redirect from legacy ?id=62 to clean title URL /venue/<slug>
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . cg_absolute_url(cg_venue_url($venue)));
        exit;
    }
}

if (!$venue) {
    header('Location: ' . cg_base_path() . 'venues');
    exit;
}

$vid = (int)$venue['loc_id'];
$venueLoc = cg_resolve_venue_location($venue);
$plainVenueDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string)($venue['loc_description'] ?? ''))));
$venFallbackDesc = $plainVenueDesc !== '' ? mb_substr($plainVenueDesc, 0, 155) : ('Book VIP tables, guestlist & events at ' . $venue['loc_title'] . ' in ' . ($venue['city_name'] ?? 'Delhi') . ' on ClubGo.');
$venFallbackImg = !empty($venue['loc_image']) ? get_image_url($venue['loc_image']) : '';
$seoMeta = cg_build_seo_meta($venue, [
    'title'       => $venue['loc_title'] . ' - Nightclub & Lounge in ' . ($venue['city_name'] ?? 'Delhi'),
    'description' => $venFallbackDesc,
    'canonical'   => cg_absolute_url(cg_venue_url($venue)),
    'image'       => $venFallbackImg,
    'type'        => 'website',
]);
require_once 'includes/header.php';
$venueJsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'NightClub',
    'name' => $venue['loc_title'],
    'description' => $seoMeta['description'],
    'image' => $seoMeta['og_image'] ?: $venFallbackImg,
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => $venueLoc['address'] !== '' ? $venueLoc['address'] : ($venue['loc_customer_headlines'] ?: $venue['loc_title']),
        'addressLocality' => $venue['city_name'] ?? 'New Delhi',
        'addressCountry' => 'IN',
    ],
    'url' => $seoMeta['canonical'],
];
if ($venueLoc['has_coords']) {
    $venueJsonLd['geo'] = [
        '@type' => 'GeoCoordinates',
        'latitude' => (float)$venueLoc['latitude'],
        'longitude' => (float)$venueLoc['longtitude'],
    ];
}
?>
<script type="application/ld+json">
<?php echo json_encode($venueJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
</script>
<?php

$currentUid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// Venue Bookmark check
$isVenueBookmarked = false;
if ($currentUid > 0) {
    $fvCheck = $event->query("SELECT id FROM tbl_fav_venue WHERE uid=$currentUid AND vid=$vid LIMIT 1");
    $isVenueBookmarked = ($fvCheck && $fvCheck->num_rows > 0);
}

// Fetch Venue Categories (from Admin loc_category_id -> tbl_venue_category)
$venueCatsList = [];
if (!empty($venue['loc_category_id'])) {
    $vcIds = array_filter(array_map('intval', explode(',', $venue['loc_category_id'])));
    if (!empty($vcIds)) {
        $vcRes = $event->query("SELECT name FROM tbl_venue_category WHERE id IN (" . implode(',', $vcIds) . ") AND status='A'");
        if ($vcRes) while ($vc = $vcRes->fetch_assoc()) {
            $nm = trim((string)($vc['name'] ?? ''));
            if ($nm !== '') $venueCatsList[] = $nm;
        }
    }
}

// Fetch Cuisines
$cuisinesList = [];
if (!empty($venue['loc_cuisines_id'])) {
    $cIds = array_filter(array_map('intval', explode(',', $venue['loc_cuisines_id'])));
    if (!empty($cIds)) {
        $cRes = $event->query("SELECT name FROM tbl_cuisines WHERE id IN (" . implode(',', $cIds) . ")");
        if ($cRes) while ($c = $cRes->fetch_assoc()) {
            $nm = trim((string)($c['name'] ?? ''));
            if ($nm !== '') $cuisinesList[] = $nm;
        }
    }
}

// Fetch Facilities
$facilitiesList = [];
if (!empty($venue['loc_facilities_id'])) {
    $fIds = array_filter(array_map('intval', explode(',', $venue['loc_facilities_id'])));
    if (!empty($fIds)) {
        $fRes = $event->query("SELECT name FROM tbl_facilities WHERE id IN (" . implode(',', $fIds) . ")");
        if ($fRes) while ($f = $fRes->fetch_assoc()) {
            $nm = trim((string)($f['name'] ?? ''));
            if ($nm !== '') $facilitiesList[] = $nm;
        }
    }
}

// Fetch Known For
$knownList = [];
if (!empty($venue['loc_known_for'])) {
    $kIds = array_filter(array_map('intval', explode(',', $venue['loc_known_for'])));
    if (!empty($kIds)) {
        $kRes = $event->query("SELECT name FROM tbl_known_for WHERE id IN (" . implode(',', $kIds) . ")");
        if ($kRes) while ($k = $kRes->fetch_assoc()) {
            $nm = trim((string)($k['name'] ?? ''));
            if ($nm !== '') $knownList[] = $nm;
        }
    }
}

// Fetch Packages (mirrors eapi/e_venue_data.php pakages)
$packagesList = [];
if (!empty($venue['loc_package_id'])) {
    $pIds = array_filter(array_map('intval', explode(',', $venue['loc_package_id'])));
    if (!empty($pIds)) {
        $pRes = $event->query("SELECT pi.name, p.title AS pkg_title, p.price AS pkg_price FROM tbl_package_items pi LEFT JOIN tbl_package p ON pi.package_id = p.id WHERE pi.id IN (" . implode(',', $pIds) . ")");
        if ($pRes) while ($pk = $pRes->fetch_assoc()) {
            if (trim((string)($pk['name'] ?? '')) !== '') $packagesList[] = $pk;
        }
    }
}

// Fetch Venue Gallery
$venueGallery = [];
if (!empty($venue['loc_image'])) $venueGallery[] = $venue['loc_image'];
if (!empty($venue['banner_image']) && !in_array($venue['banner_image'], $venueGallery)) $venueGallery[] = $venue['banner_image'];

$vgRes = $event->query("SELECT img FROM tbl_venue_gallery WHERE vid=$vid AND status=1 ORDER BY id ASC");
if ($vgRes) {
    while ($vg = $vgRes->fetch_assoc()) {
        if (!empty($vg['img']) && !in_array($vg['img'], $venueGallery)) $venueGallery[] = $vg['img'];
    }
}

$venuePhotoViewerPayload = !empty($venueGallery) ? [[
    'category' => 'Venue Photos',
    'images'   => array_map(function ($img) { return get_image_url($img); }, $venueGallery),
]] : [];

// Uploaded Official Venue Menu File (PDF or Image from tbl_veneu.menu_file)
$venueMenuFile = cg_venue_menu_info($venue['menu_file'] ?? '');

// Fetch Venue Menu Albums (Food, Bar, Drinks, etc.)
$venueMenuAlbums = cg_fetch_venue_menu_albums($event, $vid, true)['albums'];

$venueMenuViewerPayload = array_map(function ($alb) {
    return [
        'category' => $alb['category'],
        'images'   => array_map(function ($img) { return get_image_url($img); }, $alb['images']),
    ];
}, $venueMenuAlbums);

// Parse ONLY configured Opening Hours days (hide entire section & unfilled days when admin left them empty)
$openDaysList = cg_parse_open_days($venue['loc_days_json'] ?? '');
$hasAnyOpenDay = !empty($openDaysList);
$todayName = date('l');
$todayTiming = isset($openDaysList[$todayName]) ? $openDaysList[$todayName]['label'] : '';
$openDaysSummary = $hasAnyOpenDay
    ? implode(', ', array_map(function ($d) { return substr($d, 0, 3); }, array_keys($openDaysList)))
    : '';
$hasVenueAbout = cg_has_rich_text($venue['loc_description'] ?? '');
$hasVenueHeadline = cg_has_rich_text($venue['loc_customer_headlines'] ?? '');
$hasVenueLocation = ($venueLoc['raw_place'] !== '' || $venueLoc['address'] !== '' || trim((string)($venue['city_name'] ?? '')) !== '');
$hasVenueDetailsCard = ($hasAnyOpenDay || !empty($cuisinesList) || !empty($facilitiesList) || !empty($knownList) || !empty($packagesList));

// Fetch Categories Map for Venue Events
$catMap = [];
$catResAll = $event->query("SELECT id, title FROM tbl_cat");
if ($catResAll) while ($cr = $catResAll->fetch_assoc()) $catMap[(int)$cr['id']] = $cr['title'];

// Fetch Events Assigned to this Venue at Event Creation/Update (Current & Upcoming, chronological order)
$venueEvents = [];
$today = date('Y-m-d');
$evRes = $event->query("SELECT * FROM tbl_event WHERE status=1 AND loc_id=$vid AND (sdate >= '$today' OR (edate IS NOT NULL AND edate != '' AND edate >= '$today')) ORDER BY sdate ASC, stime ASC, CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC LIMIT 12");
$userEventBookmarks = [];
if ($currentUid > 0) {
    $efRes = $event->query("SELECT eid FROM tbl_fav WHERE uid=$currentUid");
    if ($efRes) while ($ef = $efRes->fetch_assoc()) $userEventBookmarks[(int)$ef['eid']] = true;
}
if ($evRes) {
    while ($ev = $evRes->fetch_assoc()) {
        $evCats = [];
        if (!empty($ev['cid'])) {
            foreach (explode(',', $ev['cid']) as $cId) {
                $cId = (int)trim($cId);
                if (isset($catMap[$cId])) $evCats[] = $catMap[$cId];
            }
        }
        $ev['cat_titles'] = $evCats;
        $ev['is_bookmarked'] = isset($userEventBookmarks[(int)$ev['id']]);
        $venueEvents[] = $ev;
    }
}

// Fetch Similar Venues (batched event counts — eliminates N+1 queries)
$similarVenues = [];
if (!empty($venue['loc_similer_venue'])) {
    $svIds = array_filter(array_map('intval', explode(',', $venue['loc_similer_venue'])));
    if (!empty($svIds)) {
        $svStr = implode(',', $svIds);
        $svRes = $event->query("SELECT v.loc_id, v.priority, v.loc_title, v.slug, v.loc_image, c.name AS city FROM tbl_veneu v LEFT JOIN tbl_city c ON v.loc_city_id = c.id WHERE v.loc_id IN ($svStr) AND v.loc_status = 'A' ORDER BY CASE WHEN v.priority > 0 THEN 0 ELSE 1 END ASC, v.priority ASC, v.loc_updated_on DESC, v.loc_id DESC LIMIT 6");
        $svCountMap = [];
        $svCntRes = $event->query("SELECT loc_id, COUNT(id) AS c FROM tbl_event WHERE loc_id IN ($svStr) AND status=1 AND (sdate >= '$today' OR (edate IS NOT NULL AND edate != '' AND edate >= '$today')) GROUP BY loc_id");
        if ($svCntRes) {
            while ($scr = $svCntRes->fetch_assoc()) {
                $svCountMap[(int)$scr['loc_id']] = (int)$scr['c'];
            }
        }
        if ($svRes) {
            while ($sv = $svRes->fetch_assoc()) {
                $sv['eventcount'] = (int)($svCountMap[(int)$sv['loc_id']] ?? 0);
                $similarVenues[] = $sv;
            }
        }
    }
}
?>

<main style="padding: 24px 0 36px;">
    <div class="container">
        
        <div style="margin-bottom: 20px;">
            <a href="venues" style="display:inline-flex; align-items:center; gap:6px; font-size:14px; font-weight:600; color:var(--text-muted);">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Venues
            </a>
        </div>

        <div class="detail-layout">
            <!-- Left Main Content -->
            <div class="detail-main">
                <!-- Venue Hero Image Slider -->
                <?php
                $venueHeroSliderUrls = [];
                $rawVenueSliderList = !empty($venueGallery) ? $venueGallery : (!empty($venue['loc_image']) ? [$venue['loc_image']] : []);
                foreach ($rawVenueSliderList as $vImg) {
                    $resolvedUrl = get_image_url($vImg);
                    if ($resolvedUrl !== '' && !in_array($resolvedUrl, $venueHeroSliderUrls, true)) {
                        $venueHeroSliderUrls[] = $resolvedUrl;
                    }
                }
                if (!empty($venueHeroSliderUrls)) {
                    $cgHeroSliderConfig = [
                        'id'          => 'venueHeroSlider',
                        'images'      => $venueHeroSliderUrls,
                        'alt_prefix'  => $venue['loc_title'] ?? 'Venue',
                        'viewer_fn'   => 'openVenuePhotoViewer',
                        'autoplay_ms' => 4500,
                    ];
                    include 'includes/hero_slider.php';
                }
                ?>

                <!-- Venue Info Card -->
                <div class="detail-info-card">
                    <div class="cg-detail-title-row">
                        <div style="min-width:0; flex:1;">
                            <?php $vCityLabel = trim((string)($venue['city_name'] ?? '')); ?>
                            <?php if ($vCityLabel !== '' || !empty($venueCatsList)): ?>
                            <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                                <?php if ($vCityLabel !== ''): ?>
                                    <span class="badge badge-primary"><?php echo htmlspecialchars($vCityLabel); ?></span>
                                <?php endif; ?>
                                <?php foreach ($venueCatsList as $vcName): ?>
                                    <span class="badge" style="background:var(--bg-alt); color:var(--text-secondary); border:1px solid var(--border);"><?php echo htmlspecialchars($vcName); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <h1 class="cg-detail-h1"><?php echo htmlspecialchars($venue['loc_title']); ?></h1>
                            <?php if ($hasVenueHeadline): ?>
                            <p style="color:var(--text-muted); font-size:14px; margin-top:6px;"><?php echo htmlspecialchars(trim((string)$venue['loc_customer_headlines'])); ?></p>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="bookmark-btn <?php echo $isVenueBookmarked ? 'active' : ''; ?>" data-vid="<?php echo $vid; ?>" style="position:static; flex-shrink:0;" aria-label="Save Venue">
                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                        </button>
                    </div>

                    <!-- Meta Grid (only show blocks that have real data from admin) -->
                    <?php if ($hasAnyOpenDay || $hasVenueLocation): ?>
                    <div class="detail-meta-grid" style="<?php echo (!$hasAnyOpenDay || !$hasVenueLocation) ? 'grid-template-columns:1fr;' : ''; ?>">
                        <?php if ($hasAnyOpenDay): ?>
                        <div class="detail-meta-item">
                            <div class="meta-icon-box">
                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <?php if ($todayTiming !== ''): ?>
                                    <div style="font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Today (<?php echo $todayName; ?>)</div>
                                    <div style="font-weight:700; font-size:14px; color:var(--text-main);">
                                        <?php echo htmlspecialchars($todayTiming); ?>
                                    </div>
                                <?php else: ?>
                                    <div style="font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Open Days</div>
                                    <div style="font-weight:700; font-size:14px; color:var(--text-main);">
                                        <?php echo htmlspecialchars($openDaysSummary); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($venueEvents)): ?>
                                <div style="font-size:12px; color:var(--success); font-weight:600;">
                                    <?php echo count($venueEvents) . ' Upcoming Event(s)'; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($hasVenueLocation): ?>
                        <div class="detail-meta-item">
                            <div class="meta-icon-box">
                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <div style="flex:1; min-width:0;">
                                <div style="font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Location</div>
                                <?php
                                $vMetaPrimary = ($venueLoc['raw_place'] !== '') ? $venueLoc['raw_place'] : $vCityLabel;
                                if ($vMetaPrimary !== ''):
                                ?>
                                <div style="font-weight:700; font-size:14px;">
                                    <?php
                                    echo htmlspecialchars($vMetaPrimary);
                                    if ($venueLoc['raw_place'] !== '' && $vCityLabel !== '' && stripos($vMetaPrimary, $vCityLabel) === false) {
                                        echo ' <span style="font-weight:600; color:var(--text-muted);">• ' . htmlspecialchars($vCityLabel) . '</span>';
                                    }
                                    ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($venueLoc['address'] !== ''): ?>
                                <div style="font-size:13px; color:var(--text-muted); margin:3px 0 6px; line-height:1.45;"><?php echo htmlspecialchars($venueLoc['address']); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($venueLoc['map_query'])): ?>
                                <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($venueLoc['map_query']); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:700; color:var(--primary);">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                                    Get Direction →
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- About Venue (hidden when empty or blank rich-text HTML) -->
                    <?php if ($hasVenueAbout): ?>
                    <div style="margin-top:20px; padding-top:20px; border-top:1px solid var(--border-light);">
                        <h3 style="font-size:17px; font-weight:800; margin-bottom:10px;">About Venue</h3>
                        <div class="cg-prose-content" style="font-size:15px; color:var(--text-secondary); line-height:1.7;">
                            <?php echo $venue['loc_description']; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Venue Photos Gallery Card (shown when multiple venue photos exist) -->
                <?php if (count($venueGallery) > 1): ?>
                <div class="detail-info-card" id="secVenuePhotos">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                        <h3 style="font-size:20px; font-weight:800; margin:0;">Venue Photos</h3>
                        <button type="button" class="btn btn-secondary btn-sm btn-pill" onclick="openVenuePhotoViewer(0)">
                            View All (<?php echo count($venueGallery); ?>)
                        </button>
                    </div>
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:12px;">
                        <?php foreach ($venueGallery as $vpIdx => $vpImg): ?>
                        <button type="button" onclick="openVenuePhotoViewer(<?php echo $vpIdx; ?>)"
                            style="position:relative; border:1px solid var(--border); border-radius:12px; overflow:hidden; aspect-ratio:4/3; padding:0; background:#0f172a; cursor:pointer; display:block; width:100%;">
                            <img src="<?php echo htmlspecialchars(get_image_url($vpImg)); ?>"
                                alt="<?php echo htmlspecialchars($venue['loc_title'] . ' Photo ' . ($vpIdx + 1)); ?>"
                                loading="lazy"
                                style="width:100%; height:100%; object-fit:cover; display:block; transition:transform 0.25s ease;"
                                onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Venue Menu Section (Zomato-style Stacked Category Albums + Optional PDF/Doc) -->
                <?php if (!empty($venueMenuFile['exists']) || !empty($venueMenuAlbums)): ?>
                <div class="detail-info-card">
                    <h3 style="font-size:20px; font-weight:800; margin-bottom:16px;"><?php echo htmlspecialchars($venue['loc_title'] . ' Menu'); ?></h3>

                    <?php if (!empty($venueMenuFile['exists'])): ?>
                    <div class="cg-venue-menu-doc" style="<?php echo !empty($venueMenuAlbums) ? 'margin-bottom:20px;' : ''; ?>">
                        <?php if ($venueMenuFile['is_pdf']): ?>
                            <div class="cg-venue-menu-doc-left">
                                <div class="cg-venue-menu-pdf-badge">
                                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span>PDF</span>
                                </div>
                                <div style="min-width:0;">
                                    <div style="font-weight:800; font-size:15px; color:var(--text-main);">Official Venue Menu</div>
                                    <div style="font-size:12px; color:var(--text-muted); word-break:break-word;">
                                        <?php echo htmlspecialchars($venueMenuFile['filename']); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="cg-venue-menu-doc-actions">
                                <button type="button" class="btn btn-primary btn-sm btn-pill"
                                    onclick='openVenueMenuPdf(<?php echo json_encode($venueMenuFile["url"]); ?>, <?php echo json_encode(($venue["loc_title"] ?? "Venue") . " - Menu"); ?>)'>
                                    Preview Menu
                                </button>
                                <a href="<?php echo htmlspecialchars($venueMenuFile['url']); ?>" download="<?php echo htmlspecialchars($venueMenuFile['filename']); ?>" class="btn btn-secondary btn-sm btn-pill">
                                    Download PDF
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="cg-venue-menu-doc-left">
                                <img src="<?php echo htmlspecialchars($venueMenuFile['url']); ?>"
                                    alt="<?php echo htmlspecialchars($venue['loc_title'] . ' Menu'); ?>"
                                    class="cg-venue-menu-thumb"
                                    onclick="openVenueLightbox(this.src)">
                                <div style="min-width:0;">
                                    <div style="font-weight:800; font-size:15px; color:var(--text-main);">Official Venue Menu</div>
                                    <div style="font-size:12px; color:var(--text-muted);">Tap preview to zoom or download full menu image.</div>
                                </div>
                            </div>
                            <div class="cg-venue-menu-doc-actions">
                                <button type="button" class="btn btn-primary btn-sm btn-pill"
                                    onclick='openVenueLightbox(<?php echo json_encode($venueMenuFile["url"]); ?>)'>
                                    View Menu
                                </button>
                                <a href="<?php echo htmlspecialchars($venueMenuFile['url']); ?>" download="<?php echo htmlspecialchars($venueMenuFile['filename']); ?>" class="btn btn-secondary btn-sm btn-pill">
                                    Download
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($venueMenuAlbums)): ?>
                    <div class="cg-album-grid">
                        <?php foreach ($venueMenuAlbums as $albIdx => $alb):
                            $cnt = (int)$alb['count'];
                            $coverUrl = get_image_url($alb['cover_img']);
                        ?>
                        <button type="button" class="cg-album-card" onclick="cgOpenAlbumViewer(window.__cgVenueMenuAlbums, <?php echo $albIdx; ?>, 0, <?php echo htmlspecialchars(json_encode($venue['loc_title'] . ' Menu'), ENT_QUOTES); ?>, 'page')">
                            <div class="cg-album-stack <?php echo $cnt > 1 ? 'has-stack' : ''; ?>">
                                <div class="cg-album-cover-wrap">
                                    <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="<?php echo htmlspecialchars($alb['category']); ?>" loading="lazy">
                                    <span class="cg-album-count-pill"><?php echo $cnt . ' ' . ($cnt === 1 ? 'page' : 'pages'); ?></span>
                                </div>
                            </div>
                            <div class="cg-album-title"><?php echo htmlspecialchars($alb['category']); ?></div>
                            <div class="cg-album-sub"><?php echo $cnt . ' ' . ($cnt === 1 ? 'page' : 'pages'); ?></div>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Opening Hours, Cuisines, Facilities, Known For, Packages (hidden completely when all are empty) -->
                <?php if ($hasVenueDetailsCard): $_vDetFirst = true; ?>
                <div class="detail-info-card">
                    <div style="display:flex; flex-direction:column; gap:24px;">
                        <!-- Opening Hours (only configured open days — hidden when empty) -->
                        <?php if ($hasAnyOpenDay): $_vDetFirst = false; ?>
                        <div>
                            <h3 style="font-size:17px; font-weight:800; margin-bottom:12px;">Opening Hours</h3>
                            <div class="cg-hours-list">
                                <?php foreach ($openDaysList as $day => $dayInfo):
                                    $isTodayRow = ($day === $todayName);
                                ?>
                                <div class="cg-hours-row <?php echo $isTodayRow ? 'today' : ''; ?>">
                                    <span><?php echo htmlspecialchars($day); ?><?php echo $isTodayRow ? ' <small class="badge badge-primary" style="margin-left:6px; font-size:10px;">Today</small>' : ''; ?></span>
                                    <strong style="color:var(--text-main);"><?php echo htmlspecialchars($dayInfo['label']); ?></strong>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Cuisines -->
                        <?php if (!empty($cuisinesList)): ?>
                        <div style="<?php echo $_vDetFirst ? '' : 'padding-top:18px; border-top:1px solid var(--border-light);'; $_vDetFirst = false; ?>">
                            <h3 style="font-size:17px; font-weight:800; margin-bottom:12px;">Cuisines</h3>
                            <div style="display:flex; flex-wrap:wrap; gap:8px;">
                                <?php foreach ($cuisinesList as $cItem): ?>
                                    <span class="badge badge-primary" style="padding:7px 14px; font-size:13px;"><?php echo htmlspecialchars($cItem); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Facilities -->
                        <?php if (!empty($facilitiesList)): ?>
                        <div style="<?php echo $_vDetFirst ? '' : 'padding-top:18px; border-top:1px solid var(--border-light);'; $_vDetFirst = false; ?>">
                            <h3 style="font-size:17px; font-weight:800; margin-bottom:12px;">Facilities</h3>
                            <div class="cg-auto-feature-grid">
                                <?php foreach ($facilitiesList as $fItem): ?>
                                    <div style="display:flex; align-items:center; gap:8px; font-size:14px; font-weight:600; color:var(--text-secondary); min-width:0;">
                                        <svg width="18" height="18" fill="none" stroke="var(--success)" viewBox="0 0 24 24" style="flex-shrink:0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?php echo htmlspecialchars($fItem); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Known For -->
                        <?php if (!empty($knownList)): ?>
                        <div style="<?php echo $_vDetFirst ? '' : 'padding-top:18px; border-top:1px solid var(--border-light);'; $_vDetFirst = false; ?>">
                            <h3 style="font-size:17px; font-weight:800; margin-bottom:12px;">Known For</h3>
                            <div class="cg-auto-feature-grid">
                                <?php foreach ($knownList as $kItem): ?>
                                    <div style="display:flex; align-items:center; gap:8px; font-size:14px; color:var(--text-secondary); min-width:0;">
                                        <span style="width:6px; height:6px; border-radius:50%; background:var(--primary); flex-shrink:0;"></span>
                                        <span><?php echo htmlspecialchars($kItem); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Packages -->
                        <?php if (!empty($packagesList)): ?>
                        <div style="<?php echo $_vDetFirst ? '' : 'padding-top:18px; border-top:1px solid var(--border-light);'; $_vDetFirst = false; ?>">
                            <h3 style="font-size:17px; font-weight:800; margin-bottom:12px;">Packages</h3>
                            <div class="cg-auto-feature-grid">
                                <?php foreach ($packagesList as $pk):
                                    $pkTitle = trim((string)($pk['pkg_title'] ?? ''));
                                    $pkPrice = trim((string)($pk['pkg_price'] ?? ''));
                                ?>
                                    <div style="padding:10px 14px; background:var(--bg-alt); border-radius:var(--radius-sm); display:flex; align-items:flex-start; gap:8px; font-size:13px; color:var(--text-secondary); min-width:0;">
                                        <span style="width:6px; height:6px; border-radius:50%; background:var(--accent); flex-shrink:0; margin-top:6px;"></span>
                                        <div style="min-width:0;">
                                            <div style="font-weight:700; color:var(--text-main);"><?php echo htmlspecialchars($pk['name']); ?></div>
                                            <?php if ($pkTitle !== '' || $pkPrice !== ''): ?>
                                            <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px;">
                                                <?php echo htmlspecialchars($pkTitle); ?><?php echo ($pkTitle !== '' && $pkPrice !== '') ? ' • ' : ''; ?><?php echo $pkPrice !== '' ? htmlspecialchars(($set['currency'] ?? '₹') . $pkPrice) : ''; ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- VENUE EVENTS (shown only when this venue is assigned/chosen in active upcoming events) -->
                <?php if (!empty($venueEvents)): ?>
                <div id="venueEventsSection">
                    <h3 style="font-size:20px; font-weight:800; margin-bottom:16px;">Venue Events at <?php echo htmlspecialchars($venue['loc_title']); ?></h3>
                    <div class="cg-venue-events-grid">
                        <?php foreach ($venueEvents as $vev): 
                            $date = date_create($vev['sdate']);
                            $isRsvpEv = (strtoupper(trim((string)($vev['non_booking'] ?? ''))) === 'TRUE');
                            $evNum = trim((string)($vev['user_number'] ?? ''));
                            $evLink = trim((string)($vev['user_link'] ?? ''));
                            if ($evLink !== '' && !preg_match('/^https?:\/\//i', $evLink)) $evLink = 'https://' . $evLink;
                            elseif ($evLink !== '') $evLink = preg_replace('/^https?:\/\//i', 'https://', $evLink);
                        ?>
                        <div class="event-card">
                            <div class="event-card-media">
                                <a href="<?php echo htmlspecialchars(cg_event_url($vev)); ?>" style="display:block; width:100%; height:100%;">
                                    <img src="<?php echo htmlspecialchars(get_image_url(!empty($vev['cover_img']) ? $vev['cover_img'] : $vev['img'])); ?>" alt="<?php echo htmlspecialchars(cg_strip_phone_numbers($vev['title'] ?? '')); ?>">
                                </a>
                                <div class="event-date-badge">
                                    <span class="month"><?php echo $date ? date_format($date, 'M') : ''; ?></span>
                                    <span class="day"><?php echo $date ? date_format($date, 'd') : ''; ?></span>
                                </div>
                                <button type="button" class="bookmark-btn <?php echo $vev['is_bookmarked'] ? 'active' : ''; ?>" data-eid="<?php echo (int)$vev['id']; ?>" aria-label="Save Event">
                                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                </button>
                            </div>
                            <div class="event-card-content">
                                <div style="display:flex; justify-content:space-between; align-items:center; font-size:12px; font-weight:700; color:var(--primary); margin-bottom:6px;">
                                    <span><?php echo date('g:i A', strtotime($vev['stime'])); ?> Onwards</span>
                                    <span class="badge <?php echo ($vev['payment_type'] === 'F') ? 'badge-success' : 'badge-primary'; ?>">
                                        <?php echo ($vev['payment_type'] === 'F') ? 'Free' : 'Paid'; ?>
                                    </span>
                                </div>
                                <h4 class="event-card-title">
                                    <a href="<?php echo htmlspecialchars(cg_event_url($vev)); ?>"><?php echo htmlspecialchars(cg_strip_phone_numbers($vev['title'] ?? '')); ?></a>
                                </h4>
                                <?php if (!empty($vev['cat_titles'])): ?>
                                <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:12px;">
                                    <?php foreach ($vev['cat_titles'] as $ct): ?>
                                        <span class="badge badge-primary" style="font-size:11px;"><?php echo htmlspecialchars($ct); ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>

                                <div style="display:flex; gap:8px; margin-top:auto;">
                                    <?php if ($isRsvpEv): ?>
                                        <button type="button" class="btn btn-primary btn-sm btn-pill" style="flex:1;"
                                            onclick='openVenueRsvpModal(<?php echo json_encode($vev["title"]); ?>, <?php echo json_encode($evNum); ?>, <?php echo json_encode($evLink); ?>)'>
                                            RSVP
                                        </button>
                                    <?php else: ?>
                                        <a href="<?php echo htmlspecialchars(cg_book_url($vev)); ?>" class="btn btn-primary btn-sm btn-pill" style="flex:1;">
                                            Buy Ticket
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?php echo htmlspecialchars(cg_event_url($vev)); ?>" class="btn btn-secondary btn-sm btn-pill">
                                        Details
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Similar Venues (mirrors VenueDetail.dart SIMILAR VENUE) -->
                <?php if (!empty($similarVenues)): ?>
                <div>
                    <h3 style="font-size:20px; font-weight:800; margin-bottom:16px;">Similar Venues</h3>
                    <div class="cg-similar-grid">
                        <?php foreach ($similarVenues as $sv): ?>
                        <div class="venue-card">
                            <div class="venue-card-media">
                                <a href="<?php echo htmlspecialchars(cg_venue_url($sv)); ?>" style="display:block; width:100%; height:100%;">
                                    <img src="<?php echo htmlspecialchars(get_image_url($sv['loc_image'])); ?>" alt="<?php echo htmlspecialchars($sv['loc_title']); ?>" loading="lazy">
                                </a>
                                <?php if ($sv['eventcount'] > 0): ?>
                                    <span class="badge badge-accent" style="position:absolute; top:10px; right:10px;"><?php echo $sv['eventcount']; ?> events</span>
                                <?php endif; ?>
                            </div>
                            <div class="venue-card-content">
                                <h4 class="venue-card-title">
                                    <a href="<?php echo htmlspecialchars(cg_venue_url($sv)); ?>"><?php echo htmlspecialchars($sv['loc_title']); ?></a>
                                </h4>
                                <div style="font-size:12px; color:var(--text-muted);"><?php echo htmlspecialchars($sv['city'] ?: 'DelhiNCR'); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Sticky Booking Sidebar (Hidden on <=991px when Venue Events already shown above to prevent mobile duplication) -->
            <div class="<?php echo !empty($venueEvents) ? 'cg-venue-desktop-sidebar' : ''; ?>">
                <div class="booking-sidebar">
                    <div>
                        <span class="price-label"><?php echo !empty($venueEvents) ? 'Venue Events &amp; Booking' : 'Venue Snapshot'; ?></span>
                        <h3 style="font-size:19px; font-weight:800; margin-top:2px;"><?php echo htmlspecialchars($venue['loc_title']); ?></h3>
                    </div>

                    <hr style="border:none; border-top:1px solid var(--border);">

                    <?php if (!empty($venueEvents)): ?>
                        <div style="font-size:13px; color:var(--text-muted);">Select an upcoming event at this venue to book tickets or RSVP:</div>
                        <div style="display:flex; flex-direction:column; gap:10px;">
                            <?php foreach (array_slice($venueEvents, 0, 4) as $se):
                                $sDt = date_create($se['sdate']);
                                $isRsvpSe = (strtoupper(trim((string)($se['non_booking'] ?? ''))) === 'TRUE');
                                $seNum = trim((string)($se['user_number'] ?? ''));
                                $seLink = trim((string)($se['user_link'] ?? ''));
                                if ($seLink !== '' && !preg_match('/^https?:\/\//i', $seLink)) $seLink = 'https://' . $seLink;
                                elseif ($seLink !== '') $seLink = preg_replace('/^https?:\/\//i', 'https://', $seLink);
                            ?>
                            <div class="booking-ticket-type" style="margin-bottom:0;">
                                <div style="font-size:11px; font-weight:700; color:var(--primary); margin-bottom:2px;">
                                    <?php echo $sDt ? date_format($sDt, 'D, d M') : ''; ?> • <?php echo date('g:i A', strtotime($se['stime'])); ?>
                                </div>
                                <div style="font-weight:700; font-size:14px; margin-bottom:8px; line-height:1.3;">
                                    <a href="<?php echo htmlspecialchars(cg_event_url($se)); ?>"><?php echo htmlspecialchars(cg_strip_phone_numbers($se['title'] ?? '')); ?></a>
                                </div>
                                <?php if ($isRsvpSe): ?>
                                    <button type="button" class="btn btn-primary btn-sm w-100"
                                        onclick='openVenueRsvpModal(<?php echo json_encode($se["title"]); ?>, <?php echo json_encode($seNum); ?>, <?php echo json_encode($seLink); ?>)'>
                                        RSVP Now
                                    </button>
                                <?php else: ?>
                                    <a href="<?php echo htmlspecialchars(cg_book_url($se)); ?>" class="btn btn-primary btn-sm w-100">
                                        Buy Ticket
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <?php if ($hasAnyOpenDay || $vCityLabel !== '' || !empty($cuisinesList)): ?>
                        <div style="font-size:13px; display:flex; flex-direction:column; gap:8px;">
                            <?php if ($hasAnyOpenDay && $todayTiming !== ''): ?>
                            <div><strong>Today (<?php echo $todayName; ?>):</strong> <span style="color:var(--success); font-weight:700;"><?php echo htmlspecialchars($todayTiming); ?></span></div>
                            <?php elseif ($hasAnyOpenDay): ?>
                            <div><strong>Open Days:</strong> <span style="color:var(--text-main); font-weight:700;"><?php echo htmlspecialchars($openDaysSummary); ?></span></div>
                            <?php endif; ?>
                            <?php if ($vCityLabel !== ''): ?>
                            <div><strong>City:</strong> <?php echo htmlspecialchars($vCityLabel); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($cuisinesList)): ?>
                            <div><strong>Cuisines:</strong> <?php echo htmlspecialchars(implode(', ', array_slice($cuisinesList, 0, 4))); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <a href="events" class="btn btn-primary btn-lg w-100">
                            Explore All Upcoming Parties
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- RSVP Modal for Venue Events -->
<div class="modal-backdrop" id="venueRsvpModal">
    <div class="modal-box" style="max-width:440px;">
        <div class="modal-header">
            <div class="modal-title">Continue Booking With</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('venueRsvpModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body" style="text-align:center;">
            <p id="venueRsvpTitle" style="font-size:14px; font-weight:700; margin-bottom:16px;"></p>
            <div id="venueRsvpActions" style="display:flex; flex-direction:column; gap:10px;"></div>
            <button type="button" class="btn btn-secondary w-100" onclick="closeModal('venueRsvpModal')" style="margin-top:10px;">Cancel</button>
        </div>
    </div>
</div>

<!-- Lightbox Image Modal -->
<div class="modal-backdrop" id="venueLightboxModal">
    <div class="modal-box" style="max-width:860px; background:transparent; border:none; box-shadow:none; align-items:center;">
        <button type="button" class="modal-close-btn" onclick="closeModal('venueLightboxModal')" style="align-self:flex-end; background:#fff; margin-bottom:10px;">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        <img id="venueLightboxImg" src="" alt="Preview" style="max-height:80vh; max-width:100%; border-radius:var(--radius-md); object-fit:contain;">
    </div>
</div>

<!-- PDF Menu Preview Modal -->
<div class="modal-backdrop" id="venueMenuPdfModal">
    <div class="modal-box" style="max-width:860px; width:94vw;">
        <div class="modal-header">
            <div class="modal-title" id="venueMenuPdfTitle">Venue Menu</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('venueMenuPdfModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:14px;">
            <iframe id="venueMenuPdfFrame" src="" title="Venue Menu PDF" style="width:100%; height:70vh; border:1px solid var(--border); border-radius:var(--radius-sm); background:#fff;"></iframe>
            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:12px; flex-wrap:wrap;">
                <a id="venueMenuPdfNewTab" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm btn-pill">Open in New Tab</a>
                <a id="venueMenuPdfDownload" href="#" download class="btn btn-primary btn-sm btn-pill">Download PDF</a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/album_viewer_modal.php'; ?>
<script>
window.__cgVenuePhotoAlbums = <?php echo json_encode($venuePhotoViewerPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.__cgVenueMenuAlbums = <?php echo json_encode($venueMenuViewerPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
function openVenuePhotoViewer(startIdx) {
    const slider = document.getElementById('venueHeroSlider');
    const idx = (typeof startIdx === 'number')
        ? startIdx
        : (slider ? parseInt(slider.getAttribute('data-active-idx') || '0', 10) : 0);
    if (window.__cgVenuePhotoAlbums && window.__cgVenuePhotoAlbums.length && typeof cgOpenAlbumViewer === 'function') {
        cgOpenAlbumViewer(window.__cgVenuePhotoAlbums, 0, isNaN(idx) ? 0 : idx, 'Photos', 'photo');
    } else {
        const main = document.getElementById('venueHeroSliderMainImg');
        if (main && main.src) openVenueLightbox(main.src);
    }
}

function openVenueLightbox(src) {
    const img = document.getElementById('venueLightboxImg');
    if (img && src) {
        img.src = src;
        openModal('venueLightboxModal');
    }
}

function openVenueMenuPdf(url, title) {
    if (!url) return;
    const titleEl = document.getElementById('venueMenuPdfTitle');
    const frameEl = document.getElementById('venueMenuPdfFrame');
    const tabEl = document.getElementById('venueMenuPdfNewTab');
    const dlEl = document.getElementById('venueMenuPdfDownload');
    if (titleEl) titleEl.innerText = title || 'Venue Menu';
    if (frameEl) frameEl.src = url;
    if (tabEl) tabEl.href = url;
    if (dlEl) dlEl.href = url;
    openModal('venueMenuPdfModal');
}

function openVenueRsvpModal(title, num, link) {
    document.getElementById('venueRsvpTitle').innerText = title || 'Event RSVP';
    const box = document.getElementById('venueRsvpActions');
    let html = '';
    if (num) {
        const clean = num.replace(/\s+/g, '');
        html += `<div style="font-size:18px;font-weight:800;padding:10px;background:var(--bg-alt);border-radius:var(--radius-sm);">${escapeHtmlV(num)}</div>
                 <a href="tel:${encodeURIComponent(clean)}" class="btn btn-primary w-100">Call to Book</a>`;
    }
    if (link) {
        html += `<div style="font-size:13px;word-break:break-all;padding:8px 10px;background:var(--bg-alt);border-radius:var(--radius-sm);">${escapeHtmlV(link)}</div>
                 <a href="${escapeHtmlV(link)}" target="_blank" rel="noopener noreferrer" class="btn btn-primary w-100" style="background:linear-gradient(135deg,#16a34a 0%,#22c55e 100%);box-shadow:0 4px 14px rgba(34,197,94,0.3);">Book via Link / WhatsApp</a>`;
    }
    if (!num && !link) {
        html = '<div style="padding:14px;background:var(--bg-alt);border-radius:var(--radius-sm);font-weight:600;">Please Contact To Administrator</div>';
    }
    box.innerHTML = html;
    openModal('venueRsvpModal');
}

function escapeHtmlV(str) {
    return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}
</script>

<?php require_once 'includes/footer.php'; ?>
