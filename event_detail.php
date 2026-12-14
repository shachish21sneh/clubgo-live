<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

$reqSlug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
$eid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ev = null;

if ($reqSlug !== '') {
    $escSlug = $event->real_escape_string($reqSlug);
    $evQuery = @$event->query("SELECT * FROM tbl_event WHERE slug='$escSlug' AND status=1 LIMIT 1");
    if ($evQuery && $evQuery->num_rows > 0) {
        $ev = $evQuery->fetch_assoc();
    } else {
        // 301 redirect if a legacy slug contained a phone number (e.g. ...-for-booking-9990831155)
        $cleanReqSlug = cg_slugify($reqSlug, '');
        if ($cleanReqSlug !== '' && $cleanReqSlug !== strtolower($reqSlug)) {
            $escClean = $event->real_escape_string($cleanReqSlug);
            $evCleanQ = @$event->query("SELECT * FROM tbl_event WHERE (slug='$escClean' OR slug LIKE '$escClean-%') AND status=1 ORDER BY (slug='$escClean') DESC, id DESC LIMIT 1");
            if ($evCleanQ && $evCleanQ->num_rows > 0) {
                cg_redirect_301(cg_event_url($evCleanQ->fetch_assoc()));
            }
        }
        $allEv = $event->query("SELECT * FROM tbl_event WHERE status=1 ORDER BY id DESC");
        if ($allEv) {
            while ($row = $allEv->fetch_assoc()) {
                $rowSlug = cg_slugify($row['title'], 'event');
                if ($rowSlug === strtolower($reqSlug) || ($cleanReqSlug !== '' && $rowSlug === $cleanReqSlug)) {
                    if ($cleanReqSlug !== '' && $cleanReqSlug !== strtolower($reqSlug)) {
                        cg_redirect_301(cg_event_url($row));
                    }
                    $ev = $row;
                    break;
                }
            }
        }
    }
} elseif ($eid > 0) {
    $evQuery = $event->query("SELECT * FROM tbl_event WHERE id=$eid AND status=1 LIMIT 1");
    if ($evQuery && $evQuery->num_rows > 0) {
        $ev = $evQuery->fetch_assoc();
        // 301 Permanent SEO Redirect from legacy ?id= to clean title URL /event/<slug>
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . cg_absolute_url(cg_event_url($ev)));
        exit;
    }
}

if (!$ev) {
    header('Location: ' . cg_base_path() . 'events');
    exit;
}

$eid = (int)$ev['id'];
cg_ensure_venue_location_columns($event);
$evVenueRow = null;
if (!empty($ev['loc_id'])) {
    $evVenueRes = $event->query("SELECT loc_id, loc_title, slug, place_name, loc_address, latitude, longtitude, loc_open_close FROM tbl_veneu WHERE loc_id=" . (int)$ev['loc_id'] . " LIMIT 1");
    if ($evVenueRes && $evVenueRes->num_rows > 0) {
        $evVenueRow = $evVenueRes->fetch_assoc();
    }
}
$evLoc = cg_resolve_event_location($event, $ev, $evVenueRow);
$evEffectivePlace = $evLoc['place_name'];
$evEffectiveAddr  = $evLoc['address'];
$cleanEvTitle = cg_strip_phone_numbers($ev['title']);
$plainEvDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string)($ev['description'] ?? ''))));
$evFallbackDesc = $plainEvDesc !== '' ? mb_substr(cg_strip_phone_numbers($plainEvDesc), 0, 155) : ('Book tickets & guestlist for ' . $cleanEvTitle . ' at ' . ($evEffectivePlace ?: 'ClubGo') . '.');
$evFallbackImg = !empty($ev['cover_img']) ? get_image_url($ev['cover_img']) : (!empty($ev['img']) ? get_image_url($ev['img']) : '');
$seoMeta = cg_build_seo_meta($ev, [
    'title'       => $cleanEvTitle . ' - ' . ($set['webname'] ?? 'ClubGo'),
    'description' => $evFallbackDesc,
    'canonical'   => cg_absolute_url(cg_event_url($ev)),
    'image'       => $evFallbackImg,
    'type'        => 'website',
]);
require_once 'includes/header.php'; ?>
<script type="application/ld+json">
<?php echo json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Event',
    'name' => $ev['title'],
    'description' => $seoMeta['description'],
    'image' => $seoMeta['og_image'] ?: $evFallbackImg,
    'startDate' => trim((string)$ev['sdate']) . (!empty($ev['stime']) ? ('T' . $ev['stime']) : ''),
    'endDate' => trim((string)(!empty($ev['edate']) ? $ev['edate'] : $ev['sdate'])) . (!empty($ev['etime']) ? ('T' . $ev['etime']) : ''),
    'eventStatus' => 'https://schema.org/EventScheduled',
    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'location' => [
        '@type' => 'Place',
        'name' => $evEffectivePlace ?: 'ClubGo Venue',
        'address' => $evEffectiveAddr ?: ($evEffectivePlace ?: 'New Delhi, India'),
    ],
    'url' => $seoMeta['canonical'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
</script>
<?php

$currency = $set['currency'] ?? '₹';
$currentUid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$sdate = !empty($ev['sdate']) ? date_create($ev['sdate']) : false;
$formattedDate = $sdate ? date_format($sdate, 'l, d F Y') : '';
$hasStime = !empty(trim((string)($ev['stime'] ?? '')));
$hasEtime = !empty(trim((string)($ev['etime'] ?? '')));
$formattedTime = '';
if ($hasStime && $hasEtime) {
    $formattedTime = date("g:i A", strtotime($ev['stime'])) . ' to ' . date("g:i A", strtotime($ev['etime']));
} elseif ($hasStime) {
    $formattedTime = date("g:i A", strtotime($ev['stime'])) . ' onwards';
}

$isNonBooking = (strtoupper(trim((string)($ev['non_booking'] ?? ''))) === 'TRUE');
$rsvpNumber = trim((string)($ev['user_number'] ?? ''));
$rsvpLink = trim((string)($ev['user_link'] ?? ''));
if ($rsvpLink !== '' && !preg_match('/^https?:\/\//i', $rsvpLink)) {
    $rsvpLink = 'https://' . $rsvpLink;
} elseif ($rsvpLink !== '') {
    $rsvpLink = preg_replace('/^https?:\/\//i', 'https://', $rsvpLink);
}

// Fetch Category Names
$catTitles = [];
if (!empty($ev['cid'])) {
    $cids = array_filter(array_map('intval', explode(',', $ev['cid'])));
    if (!empty($cids)) {
        $cidsStr = implode(',', $cids);
        $catRes = $event->query("SELECT title FROM tbl_cat WHERE id IN ($cidsStr)");
        if ($catRes) {
            while ($cRow = $catRes->fetch_assoc()) {
                $catTitles[] = $cRow['title'];
            }
        }
    }
}

// Fetch complete merged media (Event Covers/Images/Gallery + Linked Venue Images + Merged Event/Venue Menu + Dress Code + Floor Plans)
$completeMedia = cg_fetch_event_complete_media($event, $ev);
if (!$evVenueRow && !empty($completeMedia['venue_row'])) {
    $evVenueRow = $completeMedia['venue_row'];
}
$galleryImages = $completeMedia['all_gallery'];
$eventPhotoAlbums = $completeMedia['gallery_albums'];
$eventMenuAlbums = $completeMedia['menu_albums'];
$venueMenuFile = $completeMedia['venue_menu_file'];
$eventDressAlbums = $completeMedia['dress_albums'];
$eventFloorPlans = $completeMedia['floor_images'];

$menuDescRaw = trim((string)($ev['menu_description'] ?? ''));
$hasMenuDesc = cg_has_rich_text($menuDescRaw);
$hasPhotosSection = !empty($eventPhotoAlbums);
$hasMenuSection = (!empty($eventMenuAlbums) || !empty($venueMenuFile['exists']) || $hasMenuDesc);
$hasDressSection = !empty($eventDressAlbums);
$hasFloorSection = !empty($eventFloorPlans);

$allGalleryViewerPayload = !empty($galleryImages) ? [[
    'category' => 'All Photos',
    'images'   => array_map(function ($img) { return get_image_url($img); }, $galleryImages),
]] : [];

$eventPhotoAlbumsViewerPayload = array_map(function ($alb) {
    return [
        'category' => $alb['category'],
        'images'   => array_map(function ($img) { return get_image_url($img); }, $alb['images']),
    ];
}, $eventPhotoAlbums);

$eventMenuViewerPayload = array_map(function ($alb) {
    return [
        'category' => $alb['category'],
        'images'   => array_map(function ($img) { return get_image_url($img); }, $alb['images']),
    ];
}, $eventMenuAlbums);

$eventDressViewerPayload = array_map(function ($alb) {
    return [
        'category' => $alb['category'],
        'images'   => array_map(function ($img) { return get_image_url($img); }, $alb['images']),
    ];
}, $eventDressAlbums);

$eventFloorViewerPayload = !empty($eventFloorPlans) ? [[
    'category' => 'Floor Plan',
    'images'   => array_map(function ($img) { return get_image_url($img); }, $eventFloorPlans),
]] : [];

// Parse Custom Headlines (mirrors HeadlineFAQStyle.dart — keep only items with real non-empty text)
$customHeadlines = [];
if (!empty($ev['headline_json'])) {
    $decodedH = json_decode($ev['headline_json'], true);
    if (is_array($decodedH)) {
        foreach ($decodedH as $item) {
            if (!is_array($item)) continue;
            $hlTitle = trim((string)($item['title'] ?? ''));
            $hlDesc  = trim((string)($item['description'] ?? ''));
            if (cg_has_rich_text($hlTitle) || cg_has_rich_text($hlDesc)) {
                $customHeadlines[] = ['title' => $hlTitle, 'description' => $hlDesc];
            }
        }
    }
}

// Fetch Ticket Types & Total Going
cg_ensure_ratio_columns($event);
$ticketTypes = [];
$tQuery = $event->query("SELECT * FROM tbl_type_price WHERE eid=$eid AND status=1 ORDER BY start_time ASC, id ASC");
$minPriceInfo = null;
$minPrice = 0;
$totalGoing = 0;
if ($tQuery) {
    while ($t = $tQuery->fetch_assoc()) {
        $ticketTypes[] = $t;
        $totalGoing += (int)($t['ticket_book'] ?? 0);
    }
    $ticketTypes = cg_sort_ticket_rows_by_time($ticketTypes, 'start_time', $ev['stime'] ?? '', 'id');
    $minPriceInfo = cg_event_min_display_price($ticketTypes);
    $minPrice = $minPriceInfo ? $minPriceInfo['effective'] : 0;
}

// Sponsor
$sponsors = [];
$sponQuery = $event->query("SELECT * FROM tbl_sponsore WHERE eid=$eid AND status=1");
if ($sponQuery) {
    while ($sp = $sponQuery->fetch_assoc()) {
        if (trim((string)($sp['title'] ?? '')) !== '' || trim((string)($sp['img'] ?? '')) !== '') {
            $sponsors[] = $sp;
        }
    }
}

// Bookmark check
$isBookmarked = false;
if ($currentUid > 0) {
    $fCheck = $event->query("SELECT id FROM tbl_fav WHERE uid=$currentUid AND eid=$eid");
    $isBookmarked = ($fCheck && $fCheck->num_rows > 0);
}

// Google Maps Direction URL (Event location -> fallback to Linked Venue location)
$latVal = trim((string)($evLoc['latitude'] ?? ''));
$lngVal = trim((string)($evLoc['longtitude'] ?? ''));
$hasCoords = !empty($evLoc['has_coords']);
$mapQuery = (string)($evLoc['map_query'] ?? '');
$mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($mapQuery);

// Similar Events (Current & Future only)
$similarEvents = [];
$today = date('Y-m-d');
if (!empty($ev['similer_event'])) {
    $simIds = array_filter(array_map('intval', explode(',', $ev['similer_event'])));
    if (!empty($simIds)) {
        $simStr = implode(',', $simIds);
        $simRes = $event->query("SELECT id, title, slug, priority, img, cover_img, sdate, stime, place_name, address, payment_type, non_booking FROM tbl_event WHERE id IN ($simStr) AND status=1 AND sdate >= '$today' ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 3");
        if ($simRes) {
            while ($sRow = $simRes->fetch_assoc()) {
                $similarEvents[] = $sRow;
            }
        }
    }
}
?>

<main style="padding: 24px 0 60px;">
    <div class="container">
        
        <!-- Breadcrumb / Back Link -->
        <div style="margin-bottom: 20px;">
            <a href="events" style="display:inline-flex; align-items:center; gap:6px; font-size:14px; font-weight:600; color:var(--text-muted);">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Events
            </a>
        </div>

        <div class="detail-layout">
            <!-- Left: Main Event Details -->
            <div class="detail-main">
                
                <!-- Main Hero Image Slider (Includes Event Covers, Event Images, Gallery & Linked Venue Images) -->
                <?php
                $eventHeroSliderUrls = [];
                $rawEventSliderList = !empty($galleryImages) ? $galleryImages : (!empty($ev['img']) ? [$ev['img']] : []);
                foreach ($rawEventSliderList as $hImg) {
                    $resolvedUrl = get_image_url($hImg);
                    if ($resolvedUrl !== '' && !in_array($resolvedUrl, $eventHeroSliderUrls, true)) {
                        $eventHeroSliderUrls[] = $resolvedUrl;
                    }
                }
                if (!empty($eventHeroSliderUrls)) {
                    $cgHeroSliderConfig = [
                        'id'          => 'eventHeroSlider',
                        'images'      => $eventHeroSliderUrls,
                        'alt_prefix'  => $ev['title'] ?? 'Event',
                        'viewer_fn'   => 'openHeroGalleryViewer',
                        'autoplay_ms' => 4500,
                    ];
                    include 'includes/hero_slider.php';
                }
                ?>

                <!-- Event Primary Info Card -->
                <div class="detail-info-card">
                    <div class="cg-detail-title-row">
                        <div style="min-width:0; flex:1;">
                            <?php if (!empty($catTitles) || $ev['payment_type'] === 'F' || $totalGoing > 0): ?>
                            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                                <?php foreach ($catTitles as $cTitle): ?>
                                    <span class="badge badge-primary"><?php echo htmlspecialchars($cTitle); ?></span>
                                <?php endforeach; ?>
                                <?php if ($ev['payment_type'] === 'F'): ?>
                                    <span class="badge badge-success">Free Entry / Guestlist</span>
                                <?php endif; ?>
                                <?php if ($totalGoing > 0): ?>
                                    <span class="badge badge-accent"><?php echo $totalGoing; ?>+ Going</span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <h1 class="cg-detail-h1"><?php echo htmlspecialchars($ev['title']); ?></h1>
                        </div>

                        <!-- Bookmark Button -->
                        <button type="button" class="bookmark-btn <?php echo $isBookmarked ? 'active' : ''; ?>" data-eid="<?php echo $ev['id']; ?>" style="position:static; flex-shrink:0;">
                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                        </button>
                    </div>

                    <!-- Meta Grid (Date, Time, Location + Directions — only render blocks with real data) -->
                    <?php
                    $hasDateBlock = ($formattedDate !== '' || $formattedTime !== '');
                    $hasLocBlock  = ($evEffectivePlace !== '' || $evEffectiveAddr !== '' || !empty($evVenueRow) || !empty($ev['loc_id']));
                    ?>
                    <?php if ($hasDateBlock || $hasLocBlock): ?>
                    <div class="detail-meta-grid" style="<?php echo (!$hasDateBlock || !$hasLocBlock) ? 'grid-template-columns:1fr;' : ''; ?>">
                        <?php if ($hasDateBlock): ?>
                        <div class="detail-meta-item">
                            <div class="meta-icon-box">
                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <div style="font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Date &amp; Time</div>
                                <?php if ($formattedDate !== ''): ?>
                                <div style="font-weight:700; font-size:14px;">
                                    <?php
                                    echo htmlspecialchars($formattedDate);
                                    if (!empty($ev['edate']) && $ev['edate'] !== $ev['sdate']) {
                                        $endDtObj = date_create($ev['edate']);
                                        if ($endDtObj) echo ' – ' . htmlspecialchars(date_format($endDtObj, 'd M Y'));
                                    }
                                    ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($formattedTime !== ''): ?>
                                <div style="font-size:13px; color:var(--text-muted);"><?php echo htmlspecialchars($formattedTime); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($hasLocBlock): ?>
                        <div class="detail-meta-item">
                            <div class="meta-icon-box">
                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <div style="flex:1;">
                                <div style="font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Location &amp; Venue</div>
                                <?php if (!empty($evVenueRow)): ?>
                                    <div style="font-weight:700; font-size:14px;"><a href="<?php echo htmlspecialchars(cg_venue_url($evVenueRow)); ?>" style="color:var(--primary);"><?php echo htmlspecialchars($evEffectivePlace ?: $evVenueRow['loc_title']); ?></a></div>
                                <?php elseif (!empty($ev['loc_id']) && $evEffectivePlace !== ''): ?>
                                    <div style="font-weight:700; font-size:14px;"><a href="venue_detail.php?id=<?php echo (int)$ev['loc_id']; ?>" style="color:var(--primary);"><?php echo htmlspecialchars($evEffectivePlace); ?></a></div>
                                <?php elseif ($evEffectivePlace !== ''): ?>
                                    <div style="font-weight:700; font-size:14px;"><?php echo htmlspecialchars($evEffectivePlace); ?></div>
                                <?php endif; ?>
                                <?php if ($evEffectiveAddr !== '' && strcasecmp($evEffectiveAddr, $evEffectivePlace) !== 0): ?>
                                <div style="font-size:13px; color:var(--text-muted); margin-bottom:6px;"><?php echo htmlspecialchars($evEffectiveAddr); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($mapQuery)): ?>
                                <a href="<?php echo htmlspecialchars($mapUrl); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:700; color:var(--primary); margin-top:4px;">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                                    Get Direction
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Sponsor / Host Row if available -->
                    <?php if (!empty($sponsors)): ?>
                    <div style="display:flex; align-items:center; flex-wrap:wrap; gap:12px; padding-top:16px; border-top:1px solid var(--border-light);">
                        <span style="font-size:13px; font-weight:600; color:var(--text-muted);">Organized by:</span>
                        <div style="display:flex; align-items:center; flex-wrap:wrap; gap:12px;">
                            <?php foreach ($sponsors as $sp): ?>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <?php if (!empty($sp['img'])): ?>
                                        <img src="<?php echo htmlspecialchars(get_image_url($sp['img'])); ?>" alt="<?php echo htmlspecialchars($sp['title']); ?>" style="height:30px; width:30px; border-radius:var(--radius-xs); object-fit:cover;">
                                    <?php endif; ?>
                                    <span style="font-weight:700; font-size:14px;"><?php echo htmlspecialchars($sp['title']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Custom Headlines Card (mirrors HeadlineFAQStyle.dart) -->
                <?php if (!empty($customHeadlines)): ?>
                <div class="detail-info-card">
                    <h3 style="font-size:18px; font-weight:800; margin-bottom:14px;">Event Highlights</h3>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <?php foreach ($customHeadlines as $hlIdx => $hl): ?>
                        <div style="<?php echo $hlIdx > 0 ? 'padding-top:12px; border-top:1px solid var(--border-light);' : ''; ?>">
                            <?php if ($hl['title'] !== ''): ?>
                            <div style="font-weight:700; font-size:15px; margin-bottom:<?php echo $hl['description'] !== '' ? '4px' : '0'; ?>;"><?php echo htmlspecialchars($hl['title']); ?></div>
                            <?php endif; ?>
                            <?php if ($hl['description'] !== ''): ?>
                            <div style="font-size:14px; color:var(--text-secondary); line-height:1.6;"><?php echo nl2br(htmlspecialchars($hl['description'])); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php
                $evDescRaw = trim((string)($ev['description'] ?? ''));
                $hasAboutSection = cg_has_rich_text($evDescRaw);
                $evTermsRaw = trim((string)($ev['term_and_condition'] ?? ''));
                $hasTermsContent = cg_has_rich_text($evTermsRaw);
                $disclaimerRaw = trim((string)($ev['disclaimer'] ?? ''));
                $hasDisclaimerContent = cg_has_rich_text($disclaimerRaw);
                $hasTermsSection = ($hasTermsContent || $hasDisclaimerContent);
                $visibleNavSections = (int)$hasAboutSection + (int)$hasPhotosSection + (int)$hasMenuSection + (int)$hasDressSection + (int)$hasFloorSection + (int)$hasTermsSection;
                $firstJumpAssigned = false;
                ?>

                <!-- Quick Section Jump Bar (only show when at least 2 sections have data) -->
                <?php if ($visibleNavSections >= 2): ?>
                <div class="detail-info-card" id="evSectionNav" style="padding: 10px 14px;">
                    <div class="tabs-nav cg-ev-jump-tabs" style="margin-bottom:0; border-bottom:none;">
                        <?php if ($hasAboutSection): $firstJumpAssigned = true; ?>
                        <button type="button" class="tab-btn cg-sec-jump-btn active" data-jump="secAbout" onclick="jumpToEventSection('secAbout', this)">About Event</button>
                        <?php endif; ?>
                        <?php if ($hasPhotosSection): ?>
                        <button type="button" class="tab-btn cg-sec-jump-btn <?php echo !$firstJumpAssigned ? 'active' : ''; $firstJumpAssigned = true; ?>" data-jump="secPhotos" onclick="jumpToEventSection('secPhotos', this)">Photos &amp; Venue</button>
                        <?php endif; ?>
                        <?php if ($hasMenuSection): ?>
                        <button type="button" class="tab-btn cg-sec-jump-btn <?php echo !$firstJumpAssigned ? 'active' : ''; $firstJumpAssigned = true; ?>" data-jump="secMenu" onclick="jumpToEventSection('secMenu', this)">Menu</button>
                        <?php endif; ?>
                        <?php if ($hasDressSection): ?>
                        <button type="button" class="tab-btn cg-sec-jump-btn <?php echo !$firstJumpAssigned ? 'active' : ''; $firstJumpAssigned = true; ?>" data-jump="secDress" onclick="jumpToEventSection('secDress', this)">Dress Code</button>
                        <?php endif; ?>
                        <?php if ($hasFloorSection): ?>
                        <button type="button" class="tab-btn cg-sec-jump-btn <?php echo !$firstJumpAssigned ? 'active' : ''; $firstJumpAssigned = true; ?>" data-jump="secFloor" onclick="jumpToEventSection('secFloor', this)">Floor Plan</button>
                        <?php endif; ?>
                        <?php if ($hasTermsSection): ?>
                        <button type="button" class="tab-btn cg-sec-jump-btn <?php echo !$firstJumpAssigned ? 'active' : ''; ?>" data-jump="secTerms" onclick="jumpToEventSection('secTerms', this)"><?php echo $hasTermsContent ? 'Terms' : 'Disclaimer'; ?></button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Section: About Event (shown only when real description exists) -->
                <?php if ($hasAboutSection): ?>
                <div class="detail-info-card" id="secAbout" style="scroll-margin-top:90px;">
                    <h3 style="font-size:19px; font-weight:800; margin-bottom:12px;">About Event</h3>
                    <div class="cg-prose-content" style="font-size:15px; color:var(--text-secondary); line-height:1.7;">
                        <?php
                        if (preg_match('/<(p|br|div|ul|ol|li|h[1-6]|table)\b/i', $evDescRaw)) {
                            echo $evDescRaw;
                        } else {
                            echo nl2br($evDescRaw);
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Section: Event & Venue Photos (All Event Images, Cover Images, Gallery & Venue Images) -->
                <?php if ($hasPhotosSection): ?>
                <div class="detail-info-card" id="secPhotos" style="scroll-margin-top:90px;">
                    <h3 style="font-size:19px; font-weight:800; margin-bottom:16px;">Event &amp; Venue Photos</h3>
                    <div class="cg-album-grid">
                        <?php foreach ($eventPhotoAlbums as $pIdx => $alb):
                            $cnt = (int)$alb['count'];
                            $coverUrl = get_image_url($alb['cover_img']);
                        ?>
                        <button type="button" class="cg-album-card" onclick="cgOpenAlbumViewer(window.__cgEventPhotoAlbums, <?php echo $pIdx; ?>, 0, 'Photos', 'photo')">
                            <div class="cg-album-stack <?php echo $cnt > 1 ? 'has-stack' : ''; ?>">
                                <div class="cg-album-cover-wrap">
                                    <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="<?php echo htmlspecialchars($alb['category']); ?>" loading="lazy">
                                    <span class="cg-album-count-pill"><?php echo $cnt . ' ' . ($cnt === 1 ? 'photo' : 'photos'); ?></span>
                                </div>
                            </div>
                            <div class="cg-album-title"><?php echo htmlspecialchars($alb['category']); ?></div>
                            <div class="cg-album-sub"><?php echo $cnt . ' ' . ($cnt === 1 ? 'photo' : 'photos'); ?></div>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Section: Menu (Merged Event Menu + Linked Venue Menu Albums + Official Venue Menu PDF) -->
                <?php if ($hasMenuSection): ?>
                <div class="detail-info-card" id="secMenu" style="scroll-margin-top:90px;">
                    <h3 style="font-size:19px; font-weight:800; margin-bottom:16px;">Menu</h3>

                    <?php if (!empty($venueMenuFile['exists']) && !empty($venueMenuFile['is_pdf'])): ?>
                    <div class="cg-venue-menu-doc" style="<?php echo !empty($eventMenuAlbums) ? 'margin-bottom:20px;' : ''; ?>">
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
                                onclick='openEventMenuPdf(<?php echo json_encode($venueMenuFile["url"]); ?>, <?php echo json_encode(($ev["place_name"] ?? "Venue") . " - Menu"); ?>)'>
                                Preview Menu
                            </button>
                            <a href="<?php echo htmlspecialchars($venueMenuFile['url']); ?>" download="<?php echo htmlspecialchars($venueMenuFile['filename']); ?>" class="btn btn-secondary btn-sm btn-pill">
                                Download PDF
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($eventMenuAlbums)): ?>
                    <div class="cg-album-grid" style="<?php echo $hasMenuDesc ? 'margin-bottom:20px;' : ''; ?>">
                        <?php foreach ($eventMenuAlbums as $albIdx => $alb):
                            $cnt = (int)$alb['count'];
                            $coverUrl = get_image_url($alb['cover_img']);
                        ?>
                        <button type="button" class="cg-album-card" onclick="cgOpenAlbumViewer(window.__cgEventMenuAlbums, <?php echo $albIdx; ?>, 0, 'Menu', 'page')">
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

                    <?php if ($hasMenuDesc): ?>
                        <div class="cg-prose-content" style="padding:16px; background:var(--bg-alt); border-radius:var(--radius-md); font-size:14px; color:var(--text-secondary); line-height:1.7;">
                            <?php
                            if (preg_match('/<[a-z][\s\S]*>/i', $menuDescRaw)) {
                                echo preg_replace('/<(script|style|iframe|object|embed)\b[^>]*>[\s\S]*?<\/\1>/i', '', $menuDescRaw);
                            } else {
                                echo nl2br(htmlspecialchars($menuDescRaw));
                            }
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Section: Dress Code (All Dress Code Photos & Men/Women Stacked Albums) -->
                <?php if ($hasDressSection): ?>
                <div class="detail-info-card" id="secDress" style="scroll-margin-top:90px;">
                    <h3 style="font-size:19px; font-weight:800; margin-bottom:16px;">Dress Code</h3>
                    <div class="cg-album-grid">
                        <?php foreach ($eventDressAlbums as $dIdx => $alb):
                            $cnt = (int)$alb['count'];
                            $coverUrl = get_image_url($alb['cover_img']);
                        ?>
                        <button type="button" class="cg-album-card" onclick="cgOpenAlbumViewer(window.__cgEventDressAlbums, <?php echo $dIdx; ?>, 0, 'Dress Code', 'photo')">
                            <div class="cg-album-stack <?php echo $cnt > 1 ? 'has-stack' : ''; ?>">
                                <div class="cg-album-cover-wrap">
                                    <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="<?php echo htmlspecialchars($alb['category']); ?>" loading="lazy">
                                    <span class="cg-album-count-pill"><?php echo $cnt . ' ' . ($cnt === 1 ? 'photo' : 'photos'); ?></span>
                                </div>
                            </div>
                            <div class="cg-album-title"><?php echo htmlspecialchars($alb['category']); ?></div>
                            <div class="cg-album-sub"><?php echo $cnt . ' ' . ($cnt === 1 ? 'photo' : 'photos'); ?></div>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Section: Floor Plan (Supports 1 or Multiple Floor Plan Photos) -->
                <?php if ($hasFloorSection): ?>
                <div class="detail-info-card" id="secFloor" style="scroll-margin-top:90px;">
                    <h3 style="font-size:19px; font-weight:800; margin-bottom:16px;">Floor Plan &amp; VIP Tables</h3>
                    <div class="cg-album-grid">
                        <?php foreach ($eventFloorPlans as $fpIdx => $fpImg): ?>
                        <button type="button" class="cg-album-card" onclick="cgOpenAlbumViewer(window.__cgEventFloorAlbums, 0, <?php echo $fpIdx; ?>, 'Floor Plan', 'photo')">
                            <div class="cg-album-stack">
                                <div class="cg-album-cover-wrap">
                                    <img src="<?php echo htmlspecialchars(get_image_url($fpImg)); ?>" alt="Floor Plan <?php echo $fpIdx + 1; ?>" loading="lazy">
                                    <span class="cg-album-count-pill"><?php echo count($eventFloorPlans) > 1 ? ('Layout ' . ($fpIdx + 1) . ' / ' . count($eventFloorPlans)) : 'Floor Plan'; ?></span>
                                </div>
                            </div>
                            <div class="cg-album-title"><?php echo count($eventFloorPlans) > 1 ? ('Floor Plan ' . ($fpIdx + 1)) : 'Venue Floor Plan'; ?></div>
                            <div class="cg-album-sub">Tap to zoom</div>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Section: Terms & Conditions / Disclaimer (Collapsible — hidden completely when empty from admin) -->
                <?php if ($hasTermsSection): ?>
                <div class="detail-info-card cg-terms-accordion" id="secTerms" style="scroll-margin-top:90px;">
                    <button type="button" class="cg-terms-toggle" id="termsToggleBtn" aria-expanded="false" aria-controls="termsBodyContent" onclick="toggleEventTerms()">
                        <span class="cg-terms-toggle-left">
                            <span class="cg-terms-toggle-title"><?php echo $hasTermsContent ? 'Entry Policy &amp; Terms' : 'Event Disclaimer'; ?></span>
                            <span class="cg-terms-toggle-sub" id="termsToggleHint"><?php echo $hasTermsContent ? 'Click to view terms &amp; conditions' : 'Click to view event disclaimer'; ?></span>
                        </span>
                        <span class="cg-terms-chevron" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </span>
                    </button>
                    <div id="termsBodyContent" class="cg-terms-body" hidden>
                        <?php if ($hasTermsContent): ?>
                            <?php echo cg_render_formatted_terms_html($evTermsRaw, false); ?>
                        <?php endif; ?>

                        <?php if ($hasDisclaimerContent): ?>
                            <div class="cg-terms-disclaimer-box cg-prose-content" style="<?php echo !$hasTermsContent ? 'margin-top:0;' : ''; ?>">
                                <strong>Disclaimer:</strong>
                                <?php
                                if (preg_match('/<[a-z][\s\S]*>/i', $disclaimerRaw)) {
                                    echo preg_replace('/<(script|style|iframe|object|embed)\b[^>]*>[\s\S]*?<\/\1>/i', '', $disclaimerRaw);
                                } else {
                                    echo nl2br(htmlspecialchars($disclaimerRaw));
                                }
                                ?>
                            </div>
                        <?php endif; ?>

                        <div class="cg-terms-foot-bar">
                            <button type="button" class="cg-terms-hide-btn" onclick="toggleEventTerms(false)">
                                <span><?php echo $hasTermsContent ? 'Hide Terms' : 'Hide Disclaimer'; ?></span>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Similar Events Recommendation -->
                <?php if (!empty($similarEvents)): ?>
                <div>
                    <h3 style="font-size:20px; font-weight:800; margin-bottom:16px;">Similar Events</h3>
                    <div class="cg-similar-grid">
                        <?php foreach ($similarEvents as $sim): 
                            $simDate = date_create($sim['sdate']);
                        ?>
                        <div class="event-card">
                            <div class="event-card-media" style="aspect-ratio:16/9;">
                                <img src="<?php echo htmlspecialchars(get_image_url(!empty($sim['cover_img']) ? $sim['cover_img'] : $sim['img'])); ?>" alt="<?php echo htmlspecialchars($sim['title']); ?>">
                            </div>
                            <div class="event-card-content" style="padding:14px;">
                                <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:700; color:var(--primary); margin-bottom:4px;">
                                    <span><?php echo $simDate ? date_format($simDate, 'd M Y') : ''; ?></span>
                                    <span><?php echo ($sim['payment_type'] === 'F') ? 'Free' : 'Paid'; ?></span>
                                </div>
                                <h4 style="font-size:15px; font-weight:700; margin-bottom:6px;">
                                    <a href="<?php echo htmlspecialchars(cg_event_url($sim)); ?>"><?php echo htmlspecialchars(cg_strip_phone_numbers($sim['title'] ?? '')); ?></a>
                                </h4>
                                <?php $simPlace = trim((string)($sim['place_name'] ?: ($sim['address'] ?? ''))); ?>
                                <?php if ($simPlace !== ''): ?>
                                <div style="font-size:12px; color:var(--text-muted); margin-top:auto;"><?php echo htmlspecialchars($simPlace); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right: Sticky Booking Drawer (exact match to EventDetails.dart RSVP vs BUY TICKET) -->
            <div>
                <div class="booking-sidebar">
                    <?php if ($isNonBooking): ?>
                        <!-- RSVP Mode -->
                        <div class="cg-sidebar-price-row">
                            <div style="min-width:0;">
                                <span class="price-label">Booking Mode</span>
                                <div class="price-amount" style="font-size:22px; color:var(--primary);">
                                    <?php echo ($ev['payment_type'] === 'F') ? '<span style="color:var(--success);">Free RSVP / Guestlist</span>' : 'Direct RSVP'; ?>
                                </div>
                            </div>
                            <span class="badge badge-primary" style="flex-shrink:0;">RSVP Only</span>
                        </div>

                        <hr style="border:none; border-top:1px solid var(--border);">

                        <p style="font-size:13px; color:var(--text-muted); line-height:1.6;">
                            Reserve your guestlist spot or VIP table directly with the event organizer.
                        </p>

                        <button type="button" class="btn btn-primary btn-lg w-100" onclick="openModal('rsvpModal')">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            RSVP
                        </button>

                    <?php else: ?>
                        <!-- Standard Ticket Booking Mode -->
                        <?php
                            $detailHasFree = ($minPriceInfo !== null && !empty($minPriceInfo['is_free']));
                            $detailFreeDetail = $detailHasFree ? trim((string)($minPriceInfo['free_detail'] ?? '')) : '';
                        ?>
                        <div class="cg-sidebar-price-row">
                            <div style="min-width:0;">
                                <span class="price-label">Ticket Starting From</span>
                                <div class="price-amount" style="font-size:24px; color:var(--primary);">
                                    <?php if ($minPriceInfo && $minPriceInfo['effective'] > 0): ?>
                                        <?php echo cg_render_price_html($minPriceInfo, $currency, 'Free Guestlist', true); ?>
                                    <?php elseif ($detailHasFree): ?>
                                        <span style="color:var(--success);">Free Entry</span>
                                        <?php if ($detailFreeDetail !== ''): ?>
                                            <span class="cg-price-free-detail" style="font-size:12px;">Free for <?php echo htmlspecialchars($detailFreeDetail); ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:var(--success);">Free Guestlist</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="badge badge-success" style="flex-shrink:0;">Pay At Venue</span>
                        </div>

                        <hr style="border:none; border-top:1px solid var(--border);">

                        <div>
                            <?php
                                $coupleTickets = [];
                                $singleTickets = [];
                                foreach ($ticketTypes as $ttItem) {
                                    $etNorm = strtolower(trim((string)($ttItem['entry_type'] ?? 'couple')));
                                    if ($etNorm === 'single') {
                                        $singleTickets[] = $ttItem;
                                    } else {
                                        $coupleTickets[] = $ttItem;
                                    }
                                }
                                $bookBaseUrl = cg_book_url($ev);
                                $bookJoin = (strpos($bookBaseUrl, '?') !== false) ? '&' : '?';
                            ?>
                            <?php if (!empty($ticketTypes)): ?>
                                <?php if (!empty($coupleTickets)): ?>
                                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                                        <h4 style="font-size:14px; font-weight:800; margin:0; text-transform:uppercase; letter-spacing:0.4px; color:var(--text-main);">Couple &amp; Group Tickets</h4>
                                        <span style="font-size:11px; font-weight:700; color:var(--primary); background:rgba(233,30,99,0.08); padding:3px 9px; border-radius:999px;"><?php echo count($coupleTickets); ?> <?php echo count($coupleTickets) === 1 ? 'Pass' : 'Passes'; ?></span>
                                    </div>
                                    <?php foreach ($coupleTickets as $tt):
                                        $tierPricing = cg_resolve_ticket_tier_pricing($tt);
                                        $tierMinInfo = cg_tier_min_display_price($tt);
                                        $passUrl = $bookBaseUrl . $bookJoin . 'mode=couple&tid=' . (int)$tt['id'];
                                    ?>
                                    <a href="<?php echo htmlspecialchars($passUrl); ?>" class="booking-ticket-type" style="display:block; text-decoration:none; color:inherit;">
                                        <div class="ticket-header">
                                            <div>
                                                <div class="ticket-name"><?php echo htmlspecialchars($tt['name'] ?: 'General Entry'); ?></div>
                                            </div>
                                            <div class="ticket-price-val" style="font-size:14px;">
                                                <?php if (!empty($tierMinInfo['is_free'])): ?>
                                                    <span style="color:var(--success);"><?php echo htmlspecialchars($tierMinInfo['free_label'] ?: 'Free Entry'); ?></span>
                                                <?php elseif ($tierMinInfo && $tierMinInfo['effective'] > 0): ?>
                                                    <?php echo cg_render_price_html($tierMinInfo, $currency, 'Free Entry', true); ?>
                                                <?php else: ?>
                                                    <span style="color:var(--success);">Free Entry</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div style="display:flex; flex-wrap:wrap; column-gap:14px; row-gap:4px; font-size:11px; color:var(--text-secondary); margin-top:6px;">
                                            <span>Couple: <strong><?php echo cg_render_price_html($tierPricing['couple'], $currency, 'Free', true); ?></strong></span>
                                            <span>Male: <strong><?php echo cg_render_price_html($tierPricing['male'], $currency, 'Free', true); ?></strong></span>
                                            <span>Female: <strong><?php echo cg_render_price_html($tierPricing['female'], $currency, 'Free', true); ?></strong></span>
                                        </div>
                                        <?php if (!empty(trim((string)($tt['details'] ?? '')))): ?>
                                            <p style="font-size:12px; color:var(--text-muted); margin-top:4px; margin-bottom:0;"><?php echo htmlspecialchars(trim((string)$tt['details'])); ?></p>
                                        <?php endif; ?>
                                    </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <?php if (!empty($coupleTickets) && !empty($singleTickets)): ?>
                                    <hr style="border:none; border-top:1px dashed var(--border); margin:16px 0;">
                                <?php endif; ?>

                                <?php if (!empty($singleTickets)): ?>
                                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                                        <h4 style="font-size:14px; font-weight:800; margin:0; text-transform:uppercase; letter-spacing:0.4px; color:var(--text-main);">Single / Solo Tickets</h4>
                                        <span style="font-size:11px; font-weight:700; color:#0f766e; background:#f0fdfa; border:1px solid #99f6e4; padding:3px 9px; border-radius:999px;">Single Entry</span>
                                    </div>
                                    <?php foreach ($singleTickets as $tt):
                                        $tierPricing = cg_resolve_ticket_tier_pricing($tt);
                                        $singlePassLabel = trim((string)($tt['single_name'] ?? ''));
                                        $singlePassDesc  = trim((string)($tt['description'] ?? ''));
                                        $passUrl = $bookBaseUrl . $bookJoin . 'mode=single&tid=' . (int)$tt['id'];
                                    ?>
                                    <a href="<?php echo htmlspecialchars($passUrl); ?>" class="booking-ticket-type" style="display:block; text-decoration:none; color:inherit;">
                                        <div class="ticket-header">
                                            <div>
                                                <div class="ticket-name"><?php echo htmlspecialchars($tt['name'] ?: 'Single Entry'); ?></div>
                                            </div>
                                            <div class="ticket-price-val" style="font-size:14px;">
                                                <?php if ($tierPricing['single']['effective'] > 0): ?>
                                                    <?php echo cg_render_price_html($tierPricing['single'], $currency, 'Free', true); ?>
                                                <?php else: ?>
                                                    <span style="color:var(--success);">Free</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if ($singlePassLabel !== '' || $singlePassDesc !== ''): ?>
                                        <div style="display:flex; flex-wrap:wrap; gap:8px; font-size:11px; color:var(--text-secondary); margin-top:6px;">
                                            <?php if ($singlePassLabel !== ''): ?>
                                                <span>Pass: <strong><?php echo htmlspecialchars($singlePassLabel); ?></strong></span>
                                            <?php endif; ?>
                                            <?php if ($singlePassLabel !== '' && $singlePassDesc !== ''): ?>
                                                <span>•</span>
                                            <?php endif; ?>
                                            <?php if ($singlePassDesc !== ''): ?>
                                                <span><?php echo htmlspecialchars($singlePassDesc); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        <?php if (!empty(trim((string)($tt['details'] ?? '')))): ?>
                                            <p style="font-size:12px; color:var(--text-muted); margin-top:4px; margin-bottom:0;"><?php echo htmlspecialchars(trim((string)$tt['details'])); ?></p>
                                        <?php endif; ?>
                                    </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <p style="font-size:13px; color:var(--text-muted);">No ticket passes available for online booking at this moment.</p>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($ticketTypes)): ?>
                        <a href="<?php echo htmlspecialchars(cg_book_url($ev)); ?>" class="btn btn-primary btn-lg w-100" style="margin-top:4px;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                            BUY TICKET
                        </a>
                        <?php else: ?>
                        <button type="button" class="btn btn-secondary btn-lg w-100" disabled style="opacity:0.6; cursor:not-allowed;">
                            No Tickets Available
                        </button>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div style="font-size:12px; text-align:center; color:var(--text-muted); display:flex; align-items:center; justify-content:center; gap:6px;">
                        <svg width="14" height="14" fill="none" stroke="var(--success)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        100% Safe & Verified Club Booking
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Sticky Mobile Booking CTA Bar (Immediate Conversion Above Bottom Nav on <=991px) -->
<div class="cg-mobile-book-bar">
    <div class="cg-mobile-book-meta">
        <span class="cg-mobile-book-label"><?php echo $isNonBooking ? 'Guestlist' : 'Starts From'; ?></span>
        <strong class="cg-mobile-book-price">
            <?php
            if ($isNonBooking) {
                echo ($ev['payment_type'] === 'F') ? 'Free RSVP' : 'Direct RSVP';
            } elseif (!empty($minPriceInfo['is_free']) || ($minPriceInfo['effective'] ?? 0) <= 0) {
                echo 'Free Entry';
            } else {
                echo htmlspecialchars(cg_format_money($minPriceInfo['effective'], $currency));
            }
            ?>
        </strong>
    </div>
    <?php if ($isNonBooking): ?>
        <button type="button" class="btn btn-primary btn-pill cg-mobile-book-btn" onclick="openModal('rsvpModal')">RSVP Now</button>
    <?php elseif (!empty($ticketTypes)): ?>
        <a href="<?php echo htmlspecialchars(cg_book_url($ev)); ?>" class="btn btn-primary btn-pill cg-mobile-book-btn">Buy Ticket</a>
    <?php else: ?>
        <button type="button" class="btn btn-secondary btn-pill cg-mobile-book-btn" disabled>Sold Out</button>
    <?php endif; ?>
</div>

<!-- RSVP "Continue Booking With" Modal (mirrors EventDetails.dart lines 145-275) -->
<div class="modal-backdrop" id="rsvpModal">
    <div class="modal-box" style="max-width:440px;">
        <div class="modal-header">
            <div class="modal-title">Continue Booking With</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('rsvpModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body" style="text-align:center;">
            <p style="font-size:14px; color:var(--text-muted); margin-bottom:18px;">
                Choose your preferred option to confirm RSVP for <strong><?php echo htmlspecialchars($ev['title']); ?></strong>:
            </p>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <?php if ($rsvpNumber !== ''): ?>
                    <div style="font-size:18px; font-weight:800; color:var(--text-main); padding:10px; background:var(--bg-alt); border-radius:var(--radius-sm);">
                        <?php echo htmlspecialchars($rsvpNumber); ?>
                    </div>
                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $rsvpNumber)); ?>" class="btn btn-primary w-100">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        Call to Book
                    </a>
                <?php endif; ?>

                <?php if ($rsvpLink !== ''): ?>
                    <div style="font-size:13px; color:var(--text-secondary); word-break:break-all; padding:8px 10px; background:var(--bg-alt); border-radius:var(--radius-sm); <?php echo $rsvpNumber !== '' ? 'margin-top:6px;' : ''; ?>">
                        <?php echo htmlspecialchars($rsvpLink); ?>
                    </div>
                    <a href="<?php echo htmlspecialchars($rsvpLink); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary w-100" style="background:linear-gradient(135deg, #16a34a 0%, #22c55e 100%); box-shadow:0 4px 14px rgba(34,197,94,0.3);">
                        Book via Link / WhatsApp
                    </a>
                <?php endif; ?>

                <?php if ($rsvpNumber === '' && $rsvpLink === ''): ?>
                    <div style="padding:14px; background:var(--bg-alt); border-radius:var(--radius-sm); font-weight:600;">
                        Please Contact To Administrator
                    </div>
                <?php endif; ?>

                <button type="button" class="btn btn-secondary w-100" onclick="closeModal('rsvpModal')" style="margin-top:4px;">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Lightbox Image Modal -->
<div class="modal-backdrop" id="imageLightboxModal">
    <div class="modal-box" style="max-width:860px; background:transparent; border:none; box-shadow:none; align-items:center;">
        <button type="button" class="modal-close-btn" onclick="closeModal('imageLightboxModal')" style="align-self:flex-end; background:#fff; margin-bottom:10px;">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        <img id="lightboxImg" src="" alt="Preview" style="max-height:80vh; max-width:100%; border-radius:var(--radius-md); object-fit:contain;">
    </div>
</div>

<!-- PDF Menu Preview Modal (when linked venue has a PDF menu) -->
<div class="modal-backdrop" id="eventMenuPdfModal">
    <div class="modal-box" style="max-width:860px; width:94vw;">
        <div class="modal-header">
            <div class="modal-title" id="eventMenuPdfTitle">Venue Menu</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('eventMenuPdfModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:14px;">
            <iframe id="eventMenuPdfFrame" src="" title="Venue Menu PDF" style="width:100%; height:70vh; border:1px solid var(--border); border-radius:var(--radius-sm); background:#fff;"></iframe>
            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:12px; flex-wrap:wrap;">
                <a id="eventMenuPdfNewTab" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm btn-pill">Open in New Tab</a>
                <a id="eventMenuPdfDownload" href="#" download class="btn btn-primary btn-sm btn-pill">Download PDF</a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/album_viewer_modal.php'; ?>
<style>
.cg-terms-accordion {
    padding: 0 !important;
    overflow: hidden;
}
.cg-terms-toggle {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 20px 24px;
    background: transparent;
    border: none;
    cursor: pointer;
    text-align: left;
    transition: background 0.18s ease;
}
.cg-terms-toggle:hover {
    background: var(--bg-alt);
}
.cg-terms-toggle-left {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.cg-terms-toggle-title {
    font-size: 19px;
    font-weight: 800;
    color: var(--text-main);
    line-height: 1.25;
}
.cg-terms-toggle-sub {
    font-size: 12.5px;
    font-weight: 500;
    color: var(--text-muted);
}
.cg-terms-chevron {
    width: 34px;
    height: 34px;
    border-radius: 999px;
    background: var(--bg-alt);
    color: var(--text-main);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: transform 0.22s ease, background 0.18s ease, color 0.18s ease;
}
.cg-terms-toggle[aria-expanded="true"] .cg-terms-chevron {
    transform: rotate(180deg);
    background: rgba(233, 30, 99, 0.1);
    color: var(--primary);
}
.cg-terms-body {
    padding: 0 24px 22px 24px;
    border-top: 1px solid var(--border);
    padding-top: 16px;
}
@media (max-width: 640px) {
    .cg-terms-toggle {
        padding: 16px 18px;
    }
    .cg-terms-toggle-title {
        font-size: 17px;
    }
    .cg-terms-body {
        padding: 14px 18px 18px 18px;
    }
}
</style>
<script>
window.__cgAllGalleryAlbums = <?php echo json_encode($allGalleryViewerPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.__cgEventPhotoAlbums = <?php echo json_encode($eventPhotoAlbumsViewerPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.__cgEventMenuAlbums = <?php echo json_encode($eventMenuViewerPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.__cgEventDressAlbums = <?php echo json_encode($eventDressViewerPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.__cgEventFloorAlbums = <?php echo json_encode($eventFloorViewerPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

function toggleEventTerms(forceOpen) {
    const btn = document.getElementById('termsToggleBtn');
    const body = document.getElementById('termsBodyContent');
    const hint = document.getElementById('termsToggleHint');
    if (!btn || !body) return;
    const shouldOpen = (typeof forceOpen === 'boolean') ? forceOpen : body.hasAttribute('hidden');
    if (shouldOpen) {
        body.removeAttribute('hidden');
        btn.setAttribute('aria-expanded', 'true');
        if (hint) hint.textContent = 'Click to hide terms & conditions';
    } else {
        body.setAttribute('hidden', '');
        btn.setAttribute('aria-expanded', 'false');
        if (hint) hint.textContent = 'Click to view terms & conditions';
    }
}

function jumpToEventSection(sectionId, btnEl) {
    if (sectionId === 'secTerms') {
        toggleEventTerms(true);
    }
    const nav = document.getElementById('evSectionNav');
    if (nav) {
        nav.querySelectorAll('.cg-sec-jump-btn').forEach(function (b) { b.classList.remove('active'); });
    }
    if (btnEl) {
        btnEl.classList.add('active');
    }
    const target = document.getElementById(sectionId);
    if (target) {
        const headerOffset = 92;
        const topPos = target.getBoundingClientRect().top + window.pageYOffset - headerOffset;
        window.scrollTo({ top: Math.max(0, topPos), behavior: 'smooth' });
        target.style.transition = 'box-shadow 0.35s ease, border-color 0.35s ease';
        const prevBorder = target.style.borderColor;
        const prevShadow = target.style.boxShadow;
        target.style.borderColor = 'var(--primary)';
        target.style.boxShadow = '0 0 0 3px rgba(233, 30, 99, 0.14)';
        setTimeout(function () {
            target.style.borderColor = prevBorder;
            target.style.boxShadow = prevShadow;
        }, 900);
    }
}

(function initEventSectionScrollSpy() {
    const nav = document.getElementById('evSectionNav');
    if (!nav) return;
    const btns = Array.prototype.slice.call(nav.querySelectorAll('.cg-sec-jump-btn[data-jump]'));
    if (!btns.length) return;
    const sections = btns.map(function (b) {
        return { btn: b, el: document.getElementById(b.getAttribute('data-jump')) };
    }).filter(function (s) { return !!s.el; });

    let ticking = false;
    window.addEventListener('scroll', function () {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(function () {
            const scrollY = window.pageYOffset + 130;
            let current = sections[0];
            for (let i = 0; i < sections.length; i++) {
                if (sections[i].el.offsetTop <= scrollY) {
                    current = sections[i];
                }
            }
            if (current) {
                btns.forEach(function (b) { b.classList.remove('active'); });
                current.btn.classList.add('active');
            }
            ticking = false;
        });
    }, { passive: true });
})();

function openHeroGalleryViewer(startIdx) {
    const slider = document.getElementById('eventHeroSlider');
    const idx = (typeof startIdx === 'number')
        ? startIdx
        : (slider ? parseInt(slider.getAttribute('data-active-idx') || '0', 10) : 0);
    if (window.__cgAllGalleryAlbums && window.__cgAllGalleryAlbums.length && typeof cgOpenAlbumViewer === 'function') {
        cgOpenAlbumViewer(window.__cgAllGalleryAlbums, 0, isNaN(idx) ? 0 : idx, 'Photos', 'photo');
    } else {
        const main = document.getElementById('eventHeroSliderMainImg');
        if (main && main.src) openLightbox(main.src);
    }
}

function openEventMenuPdf(url, title) {
    if (!url) return;
    const titleEl = document.getElementById('eventMenuPdfTitle');
    const frameEl = document.getElementById('eventMenuPdfFrame');
    const tabEl = document.getElementById('eventMenuPdfNewTab');
    const dlEl = document.getElementById('eventMenuPdfDownload');
    if (titleEl) titleEl.innerText = title || 'Venue Menu';
    if (frameEl) frameEl.src = url;
    if (tabEl) tabEl.href = url;
    if (dlEl) dlEl.href = url;
    openModal('eventMenuPdfModal');
}

function openLightbox(src) {
    const img = document.getElementById('lightboxImg');
    if (img && src) {
        img.src = src;
        openModal('imageLightboxModal');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
