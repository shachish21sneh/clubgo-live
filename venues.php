<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

// Fetch Venue Categories first (for slug resolution & 301 SEO redirects)
$venueCats = [];
$vcatById = [];
$vcatBySlug = [];
$vcRes = $event->query("SELECT * FROM tbl_venue_category WHERE status='A' ORDER BY id ASC");
if ($vcRes) {
    while ($vc = $vcRes->fetch_assoc()) {
        $vSlug = cg_slugify($vc['name'], 'venue-category');
        $vc['slug'] = $vSlug;
        $venueCats[] = $vc;
        $vcatById[(int)$vc['id']] = $vc;
        $vcatBySlug[$vSlug] = $vc;
    }
}

$selectedVCat = isset($_GET['vcat']) ? (int)$_GET['vcat'] : 0;
$selectedVCatSlug = trim((string)($_GET['vcat_slug'] ?? ''));
$selectedVCatName = '';

if ($selectedVCatSlug !== '' && isset($vcatBySlug[strtolower($selectedVCatSlug)])) {
    $matchedVC = $vcatBySlug[strtolower($selectedVCatSlug)];
    $selectedVCat = (int)$matchedVC['id'];
    $selectedVCatSlug = $matchedVC['slug'];
    $selectedVCatName = $matchedVC['name'];
} elseif ($selectedVCat > 0 && isset($vcatById[$selectedVCat])) {
    $selectedVCatSlug = $vcatById[$selectedVCat]['slug'];
    $selectedVCatName = $vcatById[$selectedVCat]['name'];
} else {
    $selectedVCat = 0;
    $selectedVCatSlug = '';
}

$searchQ = trim($_GET['q'] ?? '');
$explicitCity = isset($_GET['city']) ? (int)$_GET['city'] : 0;

// 301 Permanent SEO Redirect from legacy venues.php / venues.php?vcat=... -> /v2/venues or /v2/venues/<slug>
if (cg_is_legacy_php_request('venues.php')) {
    cg_redirect_301(cg_venues_url($selectedVCatSlug, $explicitCity, $searchQ));
}

$webName = $set['webname'] ?? 'ClubGo';
$seoSource = ($selectedVCat > 0 && isset($vcatById[$selectedVCat])) ? $vcatById[$selectedVCat] : cg_load_page_seo($event, 'venues');
$fallbackTitle = ($selectedVCatName !== '' ? ('Top ' . $selectedVCatName . ' Venues & Nightlife') : 'Top Nightclubs, Lounges & Party Venues') . ' - ' . $webName;
$fallbackDesc = $selectedVCatName !== ''
    ? ('Explore top ' . $selectedVCatName . ' venues, opening hours, menus, and upcoming events on ' . $webName . '.')
    : ('Discover top nightclubs, lounges, cafes, and party venues with upcoming events and booking on ' . $webName . '.');
$seoMeta = cg_build_seo_meta($seoSource, [
    'title'       => $fallbackTitle,
    'description' => $fallbackDesc,
    'canonical'   => cg_absolute_url(cg_venues_url($selectedVCatSlug, 0, '')),
]);
require_once 'includes/header.php';

$currentUid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$selectedCity = $explicitCity > 0 ? $explicitCity : $selectedCityId;

$sql = "SELECT v.*, c.name as city_name FROM tbl_veneu v LEFT JOIN tbl_city c ON v.loc_city_id = c.id WHERE v.loc_status='A'";

if ($selectedCity > 0) {
    $sql .= " AND v.loc_city_id = $selectedCity";
}

if ($selectedVCat > 0) {
    $sql .= " AND FIND_IN_SET('$selectedVCat', REPLACE(v.loc_category_id, ' ', ''))";
}

if (!empty($searchQ)) {
    $esc = $event->real_escape_string($searchQ);
    $sql .= " AND (v.loc_title LIKE '%$esc%' OR v.loc_customer_headlines LIKE '%$esc%')";
}

$sql .= " ORDER BY CASE WHEN v.priority > 0 THEN 0 ELSE 1 END ASC, v.priority ASC, v.loc_updated_on DESC, v.loc_id DESC";
$vRes = $event->query($sql);
$venues = [];
$venueIds = [];
if ($vRes) {
    while ($ve = $vRes->fetch_assoc()) {
        $venues[] = $ve;
        $venueIds[] = (int)$ve['loc_id'];
    }
}

// Batch load user venue bookmarks & upcoming event counts
$favVenues = [];
if ($currentUid > 0) {
    $fvRes = $event->query("SELECT vid FROM tbl_fav_venue WHERE uid=$currentUid");
    if ($fvRes) {
        while ($fr = $fvRes->fetch_assoc()) $favVenues[(int)$fr['vid']] = true;
    }
}

$eventCountMap = [];
$today = date('Y-m-d');
if (!empty($venueIds)) {
    $vIdStr = implode(',', $venueIds);
    $ecRes = $event->query("SELECT loc_id, COUNT(*) AS cnt FROM tbl_event WHERE status=1 AND sdate >= '$today' AND loc_id IN ($vIdStr) GROUP BY loc_id");
    if ($ecRes) {
        while ($er = $ecRes->fetch_assoc()) $eventCountMap[(int)$er['loc_id']] = (int)$er['cnt'];
    }
}

$todayDayName = date('l');
function getVenueTodayHours($venue, $dayName) {
    if (!empty($venue['loc_days_json'])) {
        $sched = json_decode($venue['loc_days_json'], true);
        if (is_array($sched)) {
            if (!empty($sched[$dayName]['start']) && !empty($sched[$dayName]['end'])) {
                $s = date('g:i A', strtotime($sched[$dayName]['start']));
                $e = date('g:i A', strtotime($sched[$dayName]['end']));
                return $s . ' - ' . $e;
            }
            // Show first open day if closed today
            foreach ($sched as $d => $times) {
                if (!empty($times['start']) && !empty($times['end'])) {
                    return 'Open ' . substr($d, 0, 3) . ' (' . date('g:i A', strtotime($times['start'])) . ')';
                }
            }
        }
    }
    if (!empty($venue['loc_start_time']) && $venue['loc_start_time'] !== '00:00:00') {
        return date('g:i A', strtotime($venue['loc_start_time'])) . ' - ' . date('g:i A', strtotime($venue['loc_end_time']));
    }
    return 'Open Tonight';
}
?>

<main style="padding: 32px 0 60px;">
    <div class="container">
        
        <div style="margin-bottom: 22px;">
            <h1 style="font-size: 28px; font-weight: 800; margin-bottom: 8px;">Top Nightclubs, Lounges & Bars</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Browse verified partner clubs, cocktail lounges, and rooftops in your city.</p>
        </div>

        <!-- Venue Category Chips (mirrors ExploreVenuePage.dart) -->
        <?php if (!empty($venueCats)): ?>
        <div class="category-scroll" style="margin-bottom: 24px;">
            <a href="<?php echo htmlspecialchars(cg_venues_url('', $explicitCity, $searchQ)); ?>" class="category-chip <?php echo ($selectedVCat === 0) ? 'active' : ''; ?>">
                <span>All Venues</span>
            </a>
            <?php foreach ($venueCats as $vc): ?>
            <a href="<?php echo htmlspecialchars(cg_venues_url($vc['slug'], $explicitCity, $searchQ)); ?>" class="category-chip <?php echo ($selectedVCat === (int)$vc['id']) ? 'active' : ''; ?>">
                <span><?php echo htmlspecialchars($vc['name']); ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($venues)): ?>
        <div class="venue-grid">
            <?php foreach ($venues as $ve): 
                $vid = (int)$ve['loc_id'];
                $vImg = !empty($ve['loc_image']) ? $ve['loc_image'] : 'placeholder-image.jpg';
                $evCount = $eventCountMap[$vid] ?? 0;
                $isBookmarked = isset($favVenues[$vid]);
                $todayHrs = getVenueTodayHours($ve, $todayDayName);
            ?>
            <div class="venue-card">
                <div class="venue-card-media">
                    <a href="<?php echo htmlspecialchars(cg_venue_url($ve)); ?>" style="display:block; width:100%; height:100%;">
                        <img src="<?php echo htmlspecialchars(get_image_url($vImg)); ?>" alt="<?php echo htmlspecialchars($ve['loc_title']); ?>" loading="lazy">
                    </a>
                    <span class="venue-city-pill"><?php echo htmlspecialchars($ve['city_name'] ?? 'ClubGo'); ?></span>
                    <?php if ($evCount > 0): ?>
                        <span class="badge badge-accent" style="position:absolute; bottom:12px; left:12px; box-shadow:0 2px 8px rgba(0,0,0,0.2);">
                            <?php echo $evCount; ?> <?php echo $evCount === 1 ? 'Event' : 'Events'; ?>
                        </span>
                    <?php endif; ?>
                    <button type="button" class="bookmark-btn <?php echo $isBookmarked ? 'active' : ''; ?>" data-vid="<?php echo $vid; ?>" aria-label="Save Venue">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    </button>
                </div>
                <div class="venue-card-content">
                    <h3 class="venue-card-title">
                        <a href="<?php echo htmlspecialchars(cg_venue_url($ve)); ?>"><?php echo htmlspecialchars($ve['loc_title']); ?></a>
                    </h3>
                    <p class="venue-cuisines"><?php echo htmlspecialchars($ve['loc_customer_headlines'] ?: 'Cocktails, DJ & Nightlife'); ?></p>
                    
                    <div class="venue-timing" style="margin-bottom:12px;">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><?php echo htmlspecialchars($todayHrs); ?></span>
                    </div>

                    <a href="<?php echo htmlspecialchars(cg_venue_url($ve)); ?>" class="btn btn-primary btn-sm w-100" style="margin-top:auto;">
                        <?php echo $evCount > 0 ? 'View Venue & Book Events' : 'View Venue Details'; ?>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="text-align:center; padding:60px 20px; background:var(--surface); border-radius:var(--radius-lg); border:1px solid var(--border);">
            <svg width="48" height="48" fill="none" stroke="var(--text-muted)" viewBox="0 0 24 24" style="margin:0 auto 16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            <h3 style="font-size:18px; margin-bottom:6px;">No venues found for this selection</h3>
            <p style="color:var(--text-muted); font-size:14px; margin-bottom:20px;">Try choosing another category or city from the location selector.</p>
            <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                <?php if ($selectedVCat > 0): ?>
                    <a href="venues" class="btn btn-secondary">All Venue Categories</a>
                <?php endif; ?>
                <button type="button" class="btn btn-primary" onclick="openModal('cityModal')">Switch City</button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
