<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

// Load Active Categories first (needed for slug resolution & 301 SEO redirects)
$categories = [];
$catById = [];
$catBySlug = [];
$catQuery = $event->query("SELECT * FROM tbl_cat WHERE status=1 ORDER BY id ASC");
if ($catQuery) {
    while ($cat = $catQuery->fetch_assoc()) {
        $cSlug = cg_slugify($cat['title'], 'category');
        $cat['slug'] = $cSlug;
        $categories[] = $cat;
        $catById[(int)$cat['id']] = $cat;
        $catBySlug[$cSlug] = $cat;
    }
}

$searchQ = trim($_GET['q'] ?? '');
$selectedCatId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$selectedCatSlug = trim((string)($_GET['cat_slug'] ?? ''));
$selectedCatTitle = '';

if ($selectedCatSlug !== '' && isset($catBySlug[strtolower($selectedCatSlug)])) {
    $matchedCat = $catBySlug[strtolower($selectedCatSlug)];
    $selectedCatId = (int)$matchedCat['id'];
    $selectedCatSlug = $matchedCat['slug'];
    $selectedCatTitle = $matchedCat['title'];
} elseif ($selectedCatId > 0 && isset($catById[$selectedCatId])) {
    $selectedCatSlug = $catById[$selectedCatId]['slug'];
    $selectedCatTitle = $catById[$selectedCatId]['title'];
} else {
    $selectedCatId = 0;
    $selectedCatSlug = '';
}

$dateFilter = $_GET['date'] ?? 'all';
if (!in_array($dateFilter, ['all', 'today', 'tomorrow', 'weekend'], true)) {
    $dateFilter = 'all';
}
$isFree = isset($_GET['free']) && $_GET['free'] == '1';

// 301 Permanent SEO Redirect from legacy events.php?... URLs (e.g. events.php?free=1 -> /v2/offers, events.php?cat=5 -> /v2/events/category/techno)
if (cg_is_legacy_php_request('events.php')) {
    cg_redirect_301(cg_events_url($selectedCatSlug, $dateFilter, $isFree, $searchQ));
}

$webName = $set['webname'] ?? 'ClubGo';
if ($selectedCatTitle !== '') {
    $fallbackTitle = $selectedCatTitle . ' Events & Parties - ' . $webName;
    $fallbackDesc  = 'Book passes, VIP tables & guestlist for the best ' . $selectedCatTitle . ' events and nightlife parties on ' . $webName . '.';
    $seoSource     = $catById[$selectedCatId] ?? [];
    $fallbackImg   = !empty($seoSource['cover_img']) ? $seoSource['cover_img'] : (!empty($seoSource['img']) ? $seoSource['img'] : '');
} elseif ($isFree) {
    $fallbackTitle = 'Free Guestlist Passes & Nightlife Offers - ' . $webName;
    $fallbackDesc  = 'Explore free club entry, ladies night offers, and exclusive guestlist passes in your city with ' . $webName . '.';
    $seoSource     = cg_load_page_seo($event, 'offers');
    $fallbackImg   = '';
} elseif ($dateFilter !== 'all') {
    $fallbackTitle = ucfirst($dateFilter) . "'s Parties & Nightlife Events - " . $webName;
    $fallbackDesc  = 'Discover ' . $dateFilter . "'s top DJ nights, live music, and club parties on " . $webName . '.';
    $seoSource     = [];
    $fallbackImg   = '';
} else {
    $fallbackTitle = 'Explore Events, DJ Nights & Parties - ' . $webName;
    $fallbackDesc  = 'Find top DJ nights, concerts, club guestlists, and live performances in your city on ' . $webName . '.';
    $seoSource     = cg_load_page_seo($event, 'events');
    $fallbackImg   = '';
}
$seoMeta = cg_build_seo_meta($seoSource, [
    'title'       => $fallbackTitle,
    'description' => $fallbackDesc,
    'canonical'   => cg_absolute_url(cg_events_url($selectedCatSlug, $dateFilter, $isFree, '')),
    'image'       => $fallbackImg,
]);
require_once 'includes/header.php';

$currentUid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// Build SQL Query (Current & Future events only)
$today = date('Y-m-d');
$sql = "SELECT * FROM tbl_event WHERE status=1 AND sdate >= '$today'";

if (!empty($searchQ)) {
    $escapedQ = $event->real_escape_string($searchQ);
    $sql .= " AND (title LIKE '%$escapedQ%' OR place_name LIKE '%$escapedQ%' OR address LIKE '%$escapedQ%')";
}

if ($selectedCatId > 0) {
    $sql .= " AND FIND_IN_SET('$selectedCatId', cid)";
}

if ($dateFilter === 'today') {
    $sql .= " AND sdate = '$today'";
} elseif ($dateFilter === 'tomorrow') {
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $sql .= " AND sdate = '$tomorrow'";
} elseif ($dateFilter === 'weekend') {
    $saturday = date('Y-m-d', strtotime('next Saturday'));
    $sunday = date('Y-m-d', strtotime('next Sunday'));
    $sql .= " AND (sdate = '$saturday' OR sdate = '$sunday')";
}

if ($isFree) {
    $sql .= " AND payment_type = 'F'";
}

$sql .= " ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 50";

$eventsResult = $event->query($sql);
$eventsList = [];

if ($eventsResult && $eventsResult->num_rows > 0) {
    $rawEvents = [];
    $eids = [];
    while ($ev = $eventsResult->fetch_assoc()) {
        $rawEvents[] = $ev;
        $eids[] = (int)$ev['id'];
    }

    $eidString = implode(',', $eids);

    // 1. Batch user bookmarks
    $userBookmarks = [];
    if ($currentUid > 0) {
        $favRes = $event->query("SELECT eid FROM tbl_fav WHERE uid=$currentUid");
        if ($favRes) while ($fr = $favRes->fetch_assoc()) $userBookmarks[(int)$fr['eid']] = true;
    }

    // 2. Batch prices (discount-aware starting price per event)
    $pricesByEid = [];
    $pRes = $event->query("SELECT eid, entry_type, price, discount_price, couple_price, discount_couple_price, female_price, discount_female_price, male_price, discount_male_price FROM tbl_type_price WHERE eid IN ($eidString) AND status=1");
    if ($pRes) {
        while ($pr = $pRes->fetch_assoc()) {
            $pricesByEid[(int)$pr['eid']][] = $pr;
        }
    }
    $pricesMap = [];
    foreach ($pricesByEid as $eIdKey => $tierRows) {
        $pricesMap[$eIdKey] = cg_event_min_display_price($tierRows);
    }

    // 3. Batch total tickets
    $totalMap = [];
    $totRes = $event->query("SELECT eid, SUM(ticket_book) as total FROM tbl_type_price WHERE eid IN ($eidString) GROUP BY eid");
    if ($totRes) {
        while ($tr = $totRes->fetch_assoc()) {
            $totalMap[(int)$tr['eid']] = (int)($tr['total'] ?? 0);
        }
    }

    foreach ($rawEvents as $ev) {
        $eid = (int)$ev['id'];
        $ev['min_price_info'] = $pricesMap[$eid] ?? null;
        $ev['min_price'] = $ev['min_price_info'] ? $ev['min_price_info']['effective'] : 0;
        $ev['is_bookmarked'] = isset($userBookmarks[$eid]);
        $totCount = $totalMap[$eid] ?? 0;
        $ev['total_members'] = $totCount > 0 ? $totCount : rand(15, 60);
        $eventsList[] = $ev;
    }
}
?>

<main style="padding: 32px 0 60px;">
    <div class="container">
        <!-- Page Header & Filter Bar -->
        <div style="margin-bottom: 28px;">
            <h1 style="font-size: 28px; font-weight: 800; margin-bottom: 8px;">
                <?php
                if ($selectedCatTitle !== '') {
                    echo htmlspecialchars($selectedCatTitle) . ' Events & Parties';
                } elseif ($isFree) {
                    echo 'Offers & Free Guestlist Passes';
                } elseif ($dateFilter !== 'all') {
                    echo ucfirst($dateFilter) . "'s Events & Parties";
                } else {
                    echo 'Explore All Events & Parties';
                }
                ?>
            </h1>
            <p style="color: var(--text-muted); font-size: 14px;">Find top DJ nights, concerts, club guestlists, and live performances in your city.</p>
        </div>

        <!-- Filter Controls Bar -->
        <div class="cg-filter-bar">
            
            <!-- Category Pills Filter -->
            <div class="cg-filter-cats">
                <a href="<?php echo htmlspecialchars(cg_events_url('', $dateFilter, $isFree, $searchQ)); ?>" class="badge <?php echo ($selectedCatId === 0) ? 'badge-primary' : 'badge-dark'; ?> cg-filter-cat-pill">
                    All Categories
                </a>
                <?php foreach ($categories as $cat): ?>
                <a href="<?php echo htmlspecialchars(cg_events_url($cat['slug'], $dateFilter, $isFree, $searchQ)); ?>" class="badge <?php echo ($selectedCatId === (int)$cat['id']) ? 'badge-primary' : 'badge-dark'; ?> cg-filter-cat-pill">
                    <?php echo htmlspecialchars($cat['title']); ?>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- Date & Free Fast Filters -->
            <div class="cg-filter-dates">
                <a href="<?php echo htmlspecialchars(cg_events_url($selectedCatSlug, $dateFilter === 'today' ? 'all' : 'today', $isFree, $searchQ)); ?>" class="btn btn-sm <?php echo ($dateFilter === 'today') ? 'btn-primary' : 'btn-secondary'; ?>">
                    Today
                </a>
                <a href="<?php echo htmlspecialchars(cg_events_url($selectedCatSlug, $dateFilter === 'tomorrow' ? 'all' : 'tomorrow', $isFree, $searchQ)); ?>" class="btn btn-sm <?php echo ($dateFilter === 'tomorrow') ? 'btn-primary' : 'btn-secondary'; ?>">
                    Tomorrow
                </a>
                <a href="<?php echo htmlspecialchars(cg_events_url($selectedCatSlug, $dateFilter === 'weekend' ? 'all' : 'weekend', $isFree, $searchQ)); ?>" class="btn btn-sm <?php echo ($dateFilter === 'weekend') ? 'btn-primary' : 'btn-secondary'; ?>">
                    Weekend
                </a>
                <a href="<?php echo htmlspecialchars(cg_events_url($selectedCatSlug, $dateFilter, !$isFree, $searchQ)); ?>" class="btn btn-sm <?php echo $isFree ? 'btn-primary' : 'btn-secondary'; ?>" style="border-color: var(--success); color: <?php echo $isFree ? '#fff' : 'var(--success)'; ?>;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Free / Guestlist
                </a>
            </div>
        </div>

        <!-- Events Catalog Grid -->
        <?php if (!empty($eventsList)): ?>
        <div class="event-grid">
            <?php foreach ($eventsList as $ev): 
                $date = date_create($ev['sdate']);
                $eventImg = !empty($ev['cover_img']) ? $ev['cover_img'] : $ev['img'];
                $cleanTitle = cg_strip_phone_numbers($ev['title']);
                $evTimeRange = date("g:i A", strtotime($ev['stime'])) . (!empty($ev['etime']) ? (' – ' . date("g:i A", strtotime($ev['etime']))) : ' onwards');
                $isEvRsvp = (strtoupper(trim($ev['non_booking'] ?? '')) === 'TRUE');
            ?>
            <article class="event-card cg-pro-event-card">
                <div class="event-card-media">
                    <a href="<?php echo htmlspecialchars(cg_event_url($ev)); ?>" class="cg-card-media-link">
                        <img src="<?php echo htmlspecialchars(get_image_url($eventImg)); ?>" alt="<?php echo htmlspecialchars($cleanTitle); ?>" loading="lazy">
                    </a>
                    <div class="cg-card-scrim"></div>

                    <!-- Calendar Date Chip -->
                    <div class="cg-cal-chip">
                        <span class="cg-cal-month"><?php echo $date ? date_format($date, 'M') : 'LIVE'; ?></span>
                        <span class="cg-cal-day"><?php echo $date ? date_format($date, 'd') : 'NOW'; ?></span>
                    </div>

                    <!-- Bookmark Button -->
                    <button type="button" class="bookmark-btn <?php echo $ev['is_bookmarked'] ? 'active' : ''; ?>" data-eid="<?php echo (int)$ev['id']; ?>" aria-label="Save Event">
                        <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    </button>
                </div>

                <div class="event-card-content">
                    <h3 class="event-card-title">
                        <a href="<?php echo htmlspecialchars(cg_event_url($ev)); ?>"><?php echo htmlspecialchars($cleanTitle); ?></a>
                    </h3>

                    <div class="cg-event-meta-list">
                        <div class="event-card-venue">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span><?php echo htmlspecialchars($ev['place_name'] ?: ($ev['address'] ?: 'Venue Details')); ?></span>
                        </div>
                        <div class="cg-event-time-row">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span><?php echo htmlspecialchars($evTimeRange); ?></span>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <?php
                        $evMinInfo = $ev['min_price_info'] ?? null;
                        $evHasFreeTier = ($evMinInfo !== null && !empty($evMinInfo['is_free']));
                        $evFreeDetail = $evHasFreeTier ? trim((string)($evMinInfo['free_detail'] ?? '')) : '';
                        $evHasPaidToo = ($evHasFreeTier && !empty($evMinInfo['min_paid']) && $evMinInfo['min_paid']['effective'] > 0);
                        $evPriceLabel = $isEvRsvp
                            ? 'Guestlist'
                            : (($ev['min_price'] > 0 || $evHasPaidToo) ? 'Starts from' : 'Entry');
                    ?>
                    <div class="event-card-footer cg-pro-card-foot">
                        <div class="event-price-box">
                            <span class="price-label"><?php echo $evPriceLabel; ?></span>
                            <span class="price-amount">
                                <?php $cardCurr = $set['currency'] ?? '₹'; ?>
                                <?php if ($isEvRsvp): ?>
                                    <span class="cg-price-free">Free RSVP</span>
                                <?php elseif (!empty($evMinInfo) && $evMinInfo['effective'] > 0): ?>
                                    <?php echo cg_render_price_html($evMinInfo, $cardCurr, 'Free Entry', true); ?>
                                <?php else: ?>
                                    <span class="cg-price-free">Free Entry</span>
                                    <?php if ($evFreeDetail !== ''): ?>
                                        <span class="cg-price-free-detail"><?php echo htmlspecialchars($evFreeDetail); ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        <a href="<?php echo htmlspecialchars(cg_event_url($ev)); ?>" class="btn btn-primary btn-sm btn-pill">
                            <?php echo $isEvRsvp ? 'RSVP Now' : 'Book Pass'; ?>
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="text-align:center; padding:60px 20px; background:var(--surface); border-radius:var(--radius-lg); border:1px solid var(--border);">
            <svg width="48" height="48" fill="none" stroke="var(--text-muted)" viewBox="0 0 24 24" style="margin:0 auto 16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h3 style="font-size:18px; margin-bottom:6px;">No events matched your search</h3>
            <p style="color:var(--text-muted); font-size:14px; margin-bottom:20px;">Try clearing filters or search for another club, artist, or music genre.</p>
            <a href="events" class="btn btn-secondary">Reset All Filters</a>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
