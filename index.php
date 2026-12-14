<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

// 301 SEO Redirects: index.php?cat=5 -> /v2/events/category/<slug>, index.php -> /v2/
if (isset($_GET['cat']) && (int)$_GET['cat'] > 0) {
    $catRow = $event->query("SELECT id, title FROM tbl_cat WHERE id=" . (int)$_GET['cat'] . " AND status=1 LIMIT 1")->fetch_assoc();
    cg_redirect_301($catRow ? cg_category_url($catRow) : 'events');
}
if (cg_is_legacy_php_request('index.php') && empty($_GET)) {
    cg_redirect_301('');
}

$homeSeoRow = cg_load_page_seo($event, 'home');
$seoMeta = cg_build_seo_meta($homeSeoRow, [
    'title'       => ($set['webname'] ?? 'ClubGo') . ' - Explore Parties, Clubs & Nightlife Events',
    'description' => 'Discover and book the best parties, DJ nights, live music, club passes, free guestlists, and nightlife venues in your city with ClubGo.',
    'keywords'    => 'ClubGo, nightlife Delhi NCR, club guestlist, Bollywood night, techno parties, VIP table booking',
    'canonical'   => cg_absolute_url(''),
    'image'       => 'images/website/clubgoimg.webp',
    'type'        => 'website',
]);
require_once 'includes/header.php'; ?>
<script type="application/ld+json">
<?php echo json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => $set['webname'] ?? 'ClubGo',
    'url' => cg_absolute_url(''),
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => cg_absolute_url('events') . '?q={search_term_string}',
        'query-input' => 'required name=search_term_string'
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
</script>
<?php
$currentUid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$today = date('Y-m-d');

// 0. Live platform stats (1 fast aggregate query)
$statsRow = $event->query("SELECT
    (SELECT COUNT(*) FROM tbl_veneu WHERE loc_status='A') AS club_cnt,
    (SELECT COUNT(*) FROM tbl_event WHERE status=1) AS event_cnt,
    (SELECT COUNT(*) FROM tbl_city WHERE status='A') AS city_cnt")->fetch_assoc();
$statClubs  = max(10, (int)($statsRow['club_cnt'] ?? 40));
$statEvents = max(50, (int)($statsRow['event_cnt'] ?? 130));
$statCities = max(4, (int)($statsRow['city_cnt'] ?? 4));

// 1. Fetch Featured Events for Hero Spotlight Carousel (Current & Future, priority ASC)
$heroEvents = [];
$heroQuery = $event->query("SELECT * FROM tbl_event WHERE status=1 AND sdate >= '$today' AND (cover_img != '' OR img != '') ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 5");
if ($heroQuery) {
    while ($ev = $heroQuery->fetch_assoc()) {
        $heroEvents[] = $ev;
    }
}

// 2. Fetch Active Categories
$categories = [];
$catNameMap = [];
$catQuery = $event->query("SELECT * FROM tbl_cat WHERE status=1 ORDER BY id ASC");
if ($catQuery) {
    while ($cat = $catQuery->fetch_assoc()) {
        $categories[] = $cat;
        $catNameMap[(int)$cat['id']] = $cat['title'];
    }
}

// 3. Fetch Upcoming Events (Current & Future, priority ASC)
$selectedCatId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$eventSql = "SELECT * FROM tbl_event WHERE status=1 AND sdate >= '$today'";
if ($selectedCatId > 0) {
    $eventSql .= " AND FIND_IN_SET('$selectedCatId', cid)";
}
$eventSql .= " ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 9";
$eventsResult = $event->query($eventSql);
$upcomingEvents = [];

if ($eventsResult && $eventsResult->num_rows > 0) {
    $rawEvents = [];
    $eids = [];
    while ($ev = $eventsResult->fetch_assoc()) {
        $rawEvents[] = $ev;
        $eids[] = (int)$ev['id'];
    }
    $eidString = implode(',', $eids);

    $userBookmarks = [];
    if ($currentUid > 0) {
        $favRes = $event->query("SELECT eid FROM tbl_fav WHERE uid=$currentUid");
        if ($favRes) while ($fr = $favRes->fetch_assoc()) $userBookmarks[(int)$fr['eid']] = true;
    }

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
        $ev['total_members'] = $totalMap[$eid] ?? 0;
        $evCatLabel = 'DJ Night';
        $evCatIds = [];
        if (!empty($ev['cid'])) {
            foreach (explode(',', $ev['cid']) as $cItem) {
                $cidInt = (int)trim($cItem);
                if ($cidInt > 0) {
                    $evCatIds[] = $cidInt;
                    if ($evCatLabel === 'DJ Night' && isset($catNameMap[$cidInt])) {
                        $evCatLabel = $catNameMap[$cidInt];
                    }
                }
            }
        }
        $ev['primary_cat'] = $evCatLabel;
        $ev['cat_ids'] = $evCatIds;
        $upcomingEvents[] = $ev;
    }
}

$todayYmd = $today;
$tomorrowYmd = date('Y-m-d', strtotime('+1 day'));
$homeFilterCounts = ['all' => count($upcomingEvents), 'today' => 0, 'tomorrow' => 0, 'weekend' => 0, 'free' => 0];
foreach ($upcomingEvents as $evCountItem) {
    $dStr = (string)($evCountItem['sdate'] ?? '');
    $dObj = $dStr !== '' ? date_create($dStr) : false;
    $dow  = $dObj ? (int)date_format($dObj, 'N') : 0;
    if ($dStr === $todayYmd) $homeFilterCounts['today']++;
    if ($dStr === $tomorrowYmd) $homeFilterCounts['tomorrow']++;
    if ($dow === 6 || $dow === 7) $homeFilterCounts['weekend']++;
    $isFreeCnt = (strtoupper(trim((string)($evCountItem['non_booking'] ?? ''))) === 'TRUE')
        || (!empty($evCountItem['min_price_info']['is_free']))
        || (strtoupper(trim((string)($evCountItem['payment_type'] ?? ''))) === 'F')
        || (($evCountItem['min_price'] ?? 0) <= 0);
    if ($isFreeCnt) $homeFilterCounts['free']++;
}

// 4. Fetch Top Venues & Nightclubs (sorted by priority ASC, 8 cards = 2 balanced rows of 4)
$venueSql = "SELECT v.*, c.name as city_name FROM tbl_veneu v LEFT JOIN tbl_city c ON v.loc_city_id = c.id WHERE v.loc_status='A' ORDER BY CASE WHEN v.priority > 0 THEN 0 ELSE 1 END ASC, v.priority ASC, v.loc_updated_on DESC, v.loc_id DESC LIMIT 8";
$venuesResult = $event->query($venueSql);
$venues = [];
if ($venuesResult) {
    while ($ve = $venuesResult->fetch_assoc()) {
        $venues[] = $ve;
    }
}

// 5. Fetch Latest 3 Blog Stories from ClubGo Journal
$homeBlogs = [];
$blogRes = @$event->query("SELECT id, title, slug, category, excerpt, cover_img, author, read_time, published_at FROM tbl_blog WHERE status = 1 ORDER BY is_featured DESC, published_at DESC, id DESC LIMIT 3");
if ($blogRes) {
    while ($br = $blogRes->fetch_assoc()) {
        $homeBlogs[] = $br;
    }
}

// Hero Fallback: if no future events, spotlight top 4 active venues in hero stage
$heroIsVenueFallback = empty($heroEvents) && !empty($venues);
$heroCount = $heroIsVenueFallback ? min(4, count($venues)) : count($heroEvents);
?>

<main class="cg-home-main">
    <!-- 1. Cinematic Midnight Split-Stage Hero -->
    <section class="cg-hero-stage">
        <div class="container">
            <div class="cg-hero-grid">
                <!-- Left Editorial Stage -->
                <div class="cg-hero-copy">
                    <div class="cg-live-pill">
                        <span class="cg-live-dot"></span>
                        <span>Live Nightlife in <?php echo htmlspecialchars($selectedCityName); ?></span>
                    </div>

                    <h1 class="cg-hero-h1">
                        Your VIP Pass to <span class="cg-crimson-text">Unforgettable</span> Nights &amp; Clubs.
                    </h1>

                    <p class="cg-hero-lead">
                        Book instant QR event passes, complimentary couple &amp; ladies guestlists, and VIP bottle tables at India's most sought-after nightclubs and lounges.
                    </p>

                    <!-- Primary Action Buttons -->
                    <div class="cg-hero-cta-row">
                        <a href="events" class="btn btn-primary btn-lg btn-pill">
                            <span>Explore Events</span>
                            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                        <a href="offers" class="cg-btn-glass btn-lg btn-pill">
                            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                            <span>Free Guestlist</span>
                        </a>
                    </div>

                    <!-- Quick Discovery Shortcuts -->
                    <div class="cg-hero-shortcuts">
                        <a href="events/today" class="cg-shortcut-pill">Tonight</a>
                        <a href="events/weekend" class="cg-shortcut-pill">This Weekend</a>
                        <a href="venues" class="cg-shortcut-pill">Top Clubs</a>
                        <a href="news" class="cg-shortcut-pill">Nightlife Guides</a>
                    </div>

                    <!-- Platform Proof Metrics -->
                    <div class="cg-hero-stats">
                        <div class="cg-stat-item">
                            <strong><?php echo $statClubs; ?>+</strong>
                            <span>Verified Clubs</span>
                        </div>
                        <div class="cg-stat-divider"></div>
                        <div class="cg-stat-item">
                            <strong><?php echo $statEvents; ?>+</strong>
                            <span>Curated Nights</span>
                        </div>
                        <div class="cg-stat-divider"></div>
                        <div class="cg-stat-item">
                            <strong>100%</strong>
                            <span>Instant QR Entry</span>
                        </div>
                    </div>
                </div>

                <!-- Right Featured Spotlight Carousel -->
                <div class="cg-hero-spotlight">
                    <div class="hero-carousel cg-spotlight-frame">
                        <div class="hero-slider-track">
                            <?php if (!$heroIsVenueFallback): ?>
                                <?php foreach ($heroEvents as $hev):
                                    $sdate = date_create($hev['sdate']);
                                    $heroImg = !empty($hev['cover_img']) ? $hev['cover_img'] : $hev['img'];
                                    $heroTitle = cg_strip_phone_numbers($hev['title']);
                                    $isHeroRsvp = (strtoupper(trim($hev['non_booking'] ?? '')) === 'TRUE');
                                ?>
                                <div class="hero-slide cg-spotlight-slide">
                                    <img src="<?php echo htmlspecialchars(get_image_url($heroImg)); ?>" alt="<?php echo htmlspecialchars($heroTitle); ?>">
                                    <div class="cg-spotlight-overlay">
                                        <div class="cg-spotlight-top">
                                            <span class="cg-spot-badge">Featured Night</span>
                                            <span class="cg-spot-date"><?php echo $sdate ? date_format($sdate, 'D, d M') : 'Upcoming'; ?></span>
                                        </div>
                                        <div class="cg-spotlight-bottom">
                                            <h2 class="cg-spotlight-title"><?php echo htmlspecialchars($heroTitle); ?></h2>
                                            <div class="cg-spotlight-meta">
                                                <?php if (!empty($hev['place_name'])): ?>
                                                <span>
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                    <?php echo htmlspecialchars($hev['place_name']); ?>
                                                </span>
                                                <?php endif; ?>
                                                <span>
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <?php echo date("g:i A", strtotime($hev['stime'])); ?> onwards
                                                </span>
                                            </div>
                                            <a href="<?php echo htmlspecialchars(cg_event_url($hev)); ?>" class="btn btn-primary btn-sm btn-pill">
                                                <?php echo $isHeroRsvp ? 'Free RSVP Now' : 'Book Passes'; ?> →
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach (array_slice($venues, 0, 4) as $hven):
                                    $vImg = !empty($hven['loc_image']) ? $hven['loc_image'] : 'images/website/clubgoimg.webp';
                                ?>
                                <div class="hero-slide cg-spotlight-slide">
                                    <img src="<?php echo htmlspecialchars(get_image_url($vImg)); ?>" alt="<?php echo htmlspecialchars($hven['loc_title']); ?>">
                                    <div class="cg-spotlight-overlay">
                                        <div class="cg-spotlight-top">
                                            <span class="cg-spot-badge">Featured Club</span>
                                            <span class="cg-spot-date"><?php echo htmlspecialchars($hven['city_name'] ?? 'Delhi NCR'); ?></span>
                                        </div>
                                        <div class="cg-spotlight-bottom">
                                            <h2 class="cg-spotlight-title"><?php echo htmlspecialchars($hven['loc_title']); ?></h2>
                                            <div class="cg-spotlight-meta">
                                                <span><?php echo htmlspecialchars($hven['loc_customer_headlines'] ?: 'Luxury Nightclub & Cocktail Lounge'); ?></span>
                                            </div>
                                            <a href="<?php echo htmlspecialchars(cg_venue_url($hven)); ?>" class="btn btn-primary btn-sm btn-pill">
                                                Explore Club →
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <?php if ($heroCount > 1): ?>
                        <div class="cg-spotlight-nav">
                            <div class="cg-hero-dots">
                                <?php for ($d = 0; $d < $heroCount; $d++): ?>
                                    <button type="button" class="hero-dot <?php echo ($d === 0) ? 'active' : ''; ?>" aria-label="Slide <?php echo $d + 1; ?>"></button>
                                <?php endfor; ?>
                            </div>
                            <div class="cg-spotlight-arrows">
                                <button type="button" class="cg-spot-arrow" id="heroPrevBtn" aria-label="Previous">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <button type="button" class="cg-spot-arrow" id="heroNextBtn" aria-label="Next">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Browse by Vibe (Interactive Dynamic Category Strip) -->
    <section class="cg-vibe-section">
        <div class="container">
            <div class="cg-vibe-bar" id="cgHomeVibeBar">
                <a href="events" class="cg-vibe-card active" data-vibe-filter="all">
                    <span class="cg-vibe-icon-box">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    </span>
                    <span>All Vibes</span>
                </a>
                <?php foreach ($categories as $cat): ?>
                <a href="<?php echo htmlspecialchars(cg_category_url($cat)); ?>" class="cg-vibe-card" data-vibe-filter="<?php echo (int)$cat['id']; ?>">
                    <?php if (!empty($cat['img'])): ?>
                        <span class="cg-vibe-img-box">
                            <img src="<?php echo htmlspecialchars(get_image_url($cat['img'])); ?>" alt="<?php echo htmlspecialchars($cat['title']); ?>" loading="lazy">
                        </span>
                    <?php endif; ?>
                    <span><?php echo htmlspecialchars($cat['title']); ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 3. Curated Upcoming Events Section (Dynamic Showcase) -->
    <section class="cg-section cg-events-showcase" id="cgUpcomingEvents">
        <div class="container">
            <div class="cg-showcase-header">
                <div class="section-title-wrap">
                    <div class="cg-eyebrow-row">
                        <span class="section-tag">Curated Lineup • <?php echo htmlspecialchars($selectedCityName); ?></span>
                        <?php if ($homeFilterCounts['all'] > 0): ?>
                        <span class="cg-live-count-pill" id="cgHomeEventCount">
                            <span class="cg-live-count-dot"></span>
                            <span><?php echo (int)$homeFilterCounts['all']; ?> Live Events</span>
                        </span>
                        <?php endif; ?>
                    </div>
                    <h2 class="section-title">Upcoming Parties &amp; DJ Nights</h2>
                </div>
                <a href="events" class="section-link cg-explore-all-link">
                    <span>Explore All Events</span>
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <?php if (!empty($upcomingEvents)): ?>
            <!-- Dynamic Interactive Filter Tabs -->
            <div class="cg-dyn-filter-bar" id="cgHomeTimeTabs" role="tablist" aria-label="Filter upcoming events">
                <button type="button" class="cg-dyn-tab active" data-time-filter="all" role="tab" aria-selected="true">
                    <span>All Events</span>
                    <span class="cg-tab-count"><?php echo (int)$homeFilterCounts['all']; ?></span>
                </button>
                <button type="button" class="cg-dyn-tab" data-time-filter="today" role="tab" aria-selected="false">
                    <?php if ($homeFilterCounts['today'] > 0): ?><span class="cg-tab-live-dot"></span><?php endif; ?>
                    <span>Tonight</span>
                    <span class="cg-tab-count"><?php echo (int)$homeFilterCounts['today']; ?></span>
                </button>
                <button type="button" class="cg-dyn-tab" data-time-filter="tomorrow" role="tab" aria-selected="false">
                    <span>Tomorrow</span>
                    <span class="cg-tab-count"><?php echo (int)$homeFilterCounts['tomorrow']; ?></span>
                </button>
                <button type="button" class="cg-dyn-tab" data-time-filter="weekend" role="tab" aria-selected="false">
                    <span>This Weekend</span>
                    <span class="cg-tab-count"><?php echo (int)$homeFilterCounts['weekend']; ?></span>
                </button>
                <button type="button" class="cg-dyn-tab" data-time-filter="free" role="tab" aria-selected="false">
                    <span>Free Entry</span>
                    <span class="cg-tab-count"><?php echo (int)$homeFilterCounts['free']; ?></span>
                </button>
            </div>

            <div class="event-grid cg-dyn-event-grid" id="cgHomeEventGrid">
                <?php
                $cardContext = 'home';
                foreach ($upcomingEvents as $evIndex => $ev) {
                    include 'includes/event_card.php';
                }
                ?>
            </div>

            <!-- Dynamic Empty Filter State -->
            <div class="cg-empty-box cg-dyn-empty-filter" id="cgHomeEmptyFilter" style="display:none;">
                <h3>No parties matched this filter right now</h3>
                <p>Try switching to another night or explore all upcoming club nights &amp; guestlists in <?php echo htmlspecialchars($selectedCityName); ?>.</p>
                <button type="button" class="btn btn-primary btn-pill" id="cgResetHomeFilters">Show All Events</button>
            </div>
            <?php else: ?>
            <div class="cg-empty-box">
                <h3>New Weekend Lineups Dropping Soon</h3>
                <p>Explore our top partner nightclubs &amp; lounges below or browse exclusive free guestlist venues.</p>
                <a href="venues" class="btn btn-primary btn-pill">Explore Partner Clubs</a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
    (function () {
        var grid = document.getElementById('cgHomeEventGrid');
        if (!grid) return;

        var cards = Array.prototype.slice.call(grid.querySelectorAll('.cg-dyn-event-card'));
        var vibeLinks = Array.prototype.slice.call(document.querySelectorAll('#cgHomeVibeBar [data-vibe-filter]'));
        var timeTabs = Array.prototype.slice.call(document.querySelectorAll('#cgHomeTimeTabs [data-time-filter]'));
        var emptyBox = document.getElementById('cgHomeEmptyFilter');
        var countPill = document.getElementById('cgHomeEventCount');
        var resetBtn = document.getElementById('cgResetHomeFilters');

        var activeVibe = 'all';
        var activeTime = 'all';

        function applyHomeFilters(shouldAnimate) {
            var visible = 0;
            cards.forEach(function (card) {
                var cats = (card.getAttribute('data-cats') || '').split(',').filter(Boolean);
                var matchVibe = (activeVibe === 'all') || (cats.indexOf(activeVibe) !== -1);
                var matchTime = true;
                if (activeTime === 'today') matchTime = card.getAttribute('data-today') === '1';
                else if (activeTime === 'tomorrow') matchTime = card.getAttribute('data-tomorrow') === '1';
                else if (activeTime === 'weekend') matchTime = card.getAttribute('data-weekend') === '1';
                else if (activeTime === 'free') matchTime = card.getAttribute('data-free') === '1';

                if (matchVibe && matchTime) {
                    card.style.display = '';
                    card.style.setProperty('--card-delay', (visible * 45) + 'ms');
                    if (shouldAnimate) {
                        card.classList.remove('cg-card-animate');
                        void card.offsetWidth;
                        card.classList.add('cg-card-animate');
                    }
                    visible++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (emptyBox) {
                emptyBox.style.display = (visible === 0) ? 'block' : 'none';
            }
            if (countPill) {
                var span = countPill.querySelector('span:last-child');
                if (span) {
                    span.textContent = visible + (visible === 1 ? ' Live Event' : ' Live Events');
                }
            }
        }

        vibeLinks.forEach(function (link) {
            link.addEventListener('click', function (e) {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                e.preventDefault();
                activeVibe = link.getAttribute('data-vibe-filter') || 'all';
                vibeLinks.forEach(function (el) { el.classList.toggle('active', el === link); });
                applyHomeFilters(true);
            });
        });

        timeTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                activeTime = tab.getAttribute('data-time-filter') || 'all';
                timeTabs.forEach(function (el) {
                    var isAct = (el === tab);
                    el.classList.toggle('active', isAct);
                    el.setAttribute('aria-selected', isAct ? 'true' : 'false');
                });
                applyHomeFilters(true);
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                activeVibe = 'all';
                activeTime = 'all';
                vibeLinks.forEach(function (el) { el.classList.toggle('active', el.getAttribute('data-vibe-filter') === 'all'); });
                timeTabs.forEach(function (el) {
                    var isAll = el.getAttribute('data-time-filter') === 'all';
                    el.classList.toggle('active', isAll);
                    el.setAttribute('aria-selected', isAll ? 'true' : 'false');
                });
                applyHomeFilters(true);
            });
        }
    })();
    </script>

    <!-- 4. Popular Clubs & Lounges Section -->
    <?php if (!empty($venues)): ?>
    <section class="cg-section cg-section-tinted">
        <div class="container">
            <div class="section-header">
                <div class="section-title-wrap">
                    <span class="section-tag">Handpicked Destinations</span>
                    <h2 class="section-title">Popular Clubs &amp; Lounges</h2>
                </div>
                <a href="venues" class="section-link">
                    <span>Explore All Clubs</span>
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="venue-grid">
                <?php foreach ($venues as $ve):
                    $vImg = !empty($ve['loc_image']) ? $ve['loc_image'] : 'images/website/clubgoimg.webp';
                    $vHoursTxt = '';
                    $todayDay = date('l');
                    $vOpenDays = cg_parse_open_days($ve['loc_days_json'] ?? '');
                    if (!empty($vOpenDays)) {
                        if (isset($vOpenDays[$todayDay])) {
                            $vHoursTxt = $vOpenDays[$todayDay]['label'];
                        } else {
                            $firstOpen = reset($vOpenDays);
                            $vHoursTxt = substr($firstOpen['day'], 0, 3) . ' • ' . date('g:i A', strtotime($firstOpen['start']));
                        }
                    } elseif (!empty($ve['loc_start_time']) && $ve['loc_start_time'] !== '00:00:00' && !empty($ve['loc_end_time']) && $ve['loc_end_time'] !== '00:00:00') {
                        $vHoursTxt = date('g:i A', strtotime($ve['loc_start_time'])) . ' – ' . date('g:i A', strtotime($ve['loc_end_time']));
                    }
                    $vCityNm = trim((string)($ve['city_name'] ?? ''));
                ?>
                <article class="venue-card cg-pro-venue-card">
                    <a href="<?php echo htmlspecialchars(cg_venue_url($ve)); ?>" class="venue-card-media">
                        <img src="<?php echo htmlspecialchars(get_image_url($vImg)); ?>" alt="<?php echo htmlspecialchars($ve['loc_title']); ?>" loading="lazy">
                        <div class="cg-card-scrim"></div>
                        <?php if ($vCityNm !== ''): ?>
                        <span class="venue-city-pill"><?php echo htmlspecialchars($vCityNm); ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="venue-card-content">
                        <h3 class="venue-card-title">
                            <a href="<?php echo htmlspecialchars(cg_venue_url($ve)); ?>"><?php echo htmlspecialchars($ve['loc_title']); ?></a>
                        </h3>
                        <?php if (cg_has_rich_text($ve['loc_customer_headlines'] ?? '')): ?>
                        <p class="venue-cuisines"><?php echo htmlspecialchars(trim((string)$ve['loc_customer_headlines'])); ?></p>
                        <?php endif; ?>
                        <div class="cg-venue-card-foot" style="<?php echo $vHoursTxt === '' ? 'justify-content:flex-end;' : ''; ?>">
                            <?php if ($vHoursTxt !== ''): ?>
                            <div class="venue-timing">
                                <span class="cg-open-dot"></span>
                                <span><?php echo htmlspecialchars($vHoursTxt); ?></span>
                            </div>
                            <?php endif; ?>
                            <a href="<?php echo htmlspecialchars(cg_venue_url($ve)); ?>" class="cg-venue-go">View →</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- 5. ClubGo VIP Rewards Banner -->
    <?php
    $rewardCurr = trim((string)($set['currency'] ?? '₹'));
    $rewardAmtVal = (int)($set['rcredit'] ?? ($set['scredit'] ?? 0));
    $rewardLabel = $rewardAmtVal > 0 ? ($rewardCurr . number_format($rewardAmtVal)) : 'Instant';
    ?>
    <section class="promo-section">
        <div class="container">
            <div class="promo-banner cg-pro-promo">
                <div class="promo-content">
                    <span class="cg-spot-badge" style="margin-bottom:14px;">ClubGo VIP Rewards</span>
                    <h2 class="promo-title">Invite Friends &amp; Earn <?php echo htmlspecialchars($rewardLabel); ?> Wallet Cashback</h2>
                    <p class="promo-subtitle">Share your personal invite code with your party crew. When they sign up and book their first club pass, both of you unlock instant wallet credits for passes &amp; VIP tables.</p>
                </div>
                <div class="promo-actions">
                    <a href="wallet" class="btn btn-lg btn-pill cg-promo-cta">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Claim <?php echo htmlspecialchars($rewardAmtVal > 0 ? ($rewardCurr . number_format($rewardAmtVal)) : 'VIP'); ?> Rewards</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. Latest from ClubGo Journal (Blog Showcase) -->
    <?php if (!empty($homeBlogs)): ?>
    <section class="cg-section">
        <div class="container">
            <div class="section-header">
                <div class="section-title-wrap">
                    <span class="section-tag">ClubGo Journal</span>
                    <h2 class="section-title">Nightlife Guides &amp; Party Tips</h2>
                </div>
                <a href="news" class="section-link">
                    <span>Read All Articles</span>
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="cg-blog-grid">
                <?php foreach ($homeBlogs as $post): ?>
                <article class="cg-blog-card">
                    <a href="<?php echo htmlspecialchars(cg_blog_url($post)); ?>" class="cg-blog-card-media">
                        <img src="<?php echo htmlspecialchars(get_image_url($post['cover_img'])); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" loading="lazy">
                        <?php if (trim((string)($post['category'] ?? '')) !== ''): ?>
                        <span class="cg-blog-card-cat"><?php echo htmlspecialchars($post['category']); ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="cg-blog-card-body">
                        <div class="cg-blog-meta">
                            <span><?php echo date('d M Y', strtotime($post['published_at'])); ?></span>
                            <?php if (trim((string)($post['read_time'] ?? '')) !== ''): ?>
                            <span>•</span>
                            <span><?php echo htmlspecialchars($post['read_time']); ?></span>
                            <?php endif; ?>
                        </div>
                        <h3 class="cg-blog-card-title">
                            <a href="<?php echo htmlspecialchars(cg_blog_url($post)); ?>"><?php echo htmlspecialchars($post['title']); ?></a>
                        </h3>
                        <?php if (cg_has_rich_text($post['excerpt'] ?? '')): ?>
                        <p class="cg-blog-card-excerpt"><?php echo htmlspecialchars(trim((string)$post['excerpt'])); ?></p>
                        <?php endif; ?>
                        <div class="cg-blog-card-foot">
                            <?php if (trim((string)($post['author'] ?? '')) !== ''): ?>
                            <span class="cg-blog-author"><?php echo htmlspecialchars(trim((string)$post['author'])); ?></span>
                            <?php endif; ?>
                            <a href="<?php echo htmlspecialchars(cg_blog_url($post)); ?>" class="cg-blog-readmore">Read Story →</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- 7. Why Party with ClubGo (Trust & Guarantee Cards) -->
    <section class="cg-trust-section">
        <div class="container">
            <div class="cg-trust-grid">
                <div class="cg-trust-card">
                    <div class="cg-trust-icon cg-ti-crimson">
                        <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    </div>
                    <h3>Instant QR Passes</h3>
                    <p>Receive verified digital QR tickets on your phone in seconds—breeze past club queues effortlessly.</p>
                </div>

                <div class="cg-trust-card">
                    <div class="cg-trust-icon cg-ti-amber">
                        <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                    </div>
                    <h3>Free Guestlists &amp; Drinks</h3>
                    <p>Unlock verified couple entry, complimentary ladies night cocktails, and exclusive club packages.</p>
                </div>

                <div class="cg-trust-card">
                    <div class="cg-trust-icon cg-ti-emerald">
                        <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h3>100% Guaranteed Entry</h3>
                    <p>Direct venue door synchronization backed by ClubGo concierge support for zero hassle at check-in.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once 'includes/footer.php'; ?>
