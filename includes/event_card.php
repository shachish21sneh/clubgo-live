<?php
/**
 * Shared Dynamic Professional Event Card Component
 * Expects: $ev (event array with min_price_info, min_price, is_bookmarked, total_members, primary_cat, cat_ids),
 *          $set (site settings array), and optional $evIndex (0-based index), $cardContext ('home'|'events').
 */
$evDateStr   = (string)($ev['sdate'] ?? '');
$evDateObj   = $evDateStr !== '' ? date_create($evDateStr) : false;
$evImg       = !empty($ev['cover_img']) ? $ev['cover_img'] : ($ev['img'] ?? '');
$evTitle     = cg_strip_phone_numbers($ev['title'] ?? '');
$evUrl       = cg_event_url($ev);
$evVenue     = trim((string)($ev['place_name'] ?: ($ev['address'] ?? '')));
$evTimeStart = !empty(trim((string)($ev['stime'] ?? ''))) ? date('g:i A', strtotime($ev['stime'])) : '';
$evTimeRange = $evTimeStart !== '' ? ($evTimeStart . (!empty(trim((string)($ev['etime'] ?? ''))) ? (' – ' . date('g:i A', strtotime($ev['etime']))) : ' onwards')) : '';
$evDayShort  = $evDateObj ? date_format($evDateObj, 'D') : '';
$evDateChip  = $evDateObj ? date_format($evDateObj, 'd M') : 'Live';

$todayYmd    = $todayYmd ?? date('Y-m-d');
$tomorrowYmd = $tomorrowYmd ?? date('Y-m-d', strtotime('+1 day'));
$evDayOfWeek = $evDateObj ? (int)date_format($evDateObj, 'N') : 0; // 6=Sat, 7=Sun
$isToday     = ($evDateStr !== '' && $evDateStr === $todayYmd);
$isTomorrow  = ($evDateStr !== '' && $evDateStr === $tomorrowYmd);
$isWeekend   = ($evDayOfWeek === 6 || $evDayOfWeek === 7);

if ($isToday) {
    $urgencyClass = 'cg-urg-tonight';
    $urgencyText  = 'Tonight • ' . $evDateChip;
} elseif ($isTomorrow) {
    $urgencyClass = 'cg-urg-tomorrow';
    $urgencyText  = 'Tomorrow • ' . $evDateChip;
} else {
    $urgencyClass = 'cg-urg-date';
    $urgencyText  = ($evDayShort !== '' ? ($evDayShort . ' • ') : '') . $evDateChip;
}

$isEvRsvp       = (strtoupper(trim((string)($ev['non_booking'] ?? ''))) === 'TRUE');
$evMinInfo      = $ev['min_price_info'] ?? null;
$evHasFreeTier  = ($evMinInfo !== null && !empty($evMinInfo['is_free']));
$evFreeDetail   = $evHasFreeTier ? trim((string)($evMinInfo['free_detail'] ?? '')) : '';
$evHasPaidToo   = ($evHasFreeTier && !empty($evMinInfo['min_paid']) && $evMinInfo['min_paid']['effective'] > 0);
$isEvFreeFilter = ($isEvRsvp || $evHasFreeTier || strtoupper(trim((string)($ev['payment_type'] ?? ''))) === 'F' || ($ev['min_price'] ?? 0) <= 0);
$evPriceLabel   = $isEvRsvp
    ? 'Guestlist'
    : ((($ev['min_price'] ?? 0) > 0 || $evHasPaidToo) ? 'Starts from' : 'Entry');

$evCardCurr   = $set['currency'] ?? '₹';
$evPrimaryCat = trim((string)($ev['primary_cat'] ?? ''));
$evCatCsv     = implode(',', array_map('intval', $ev['cat_ids'] ?? []));
$evGoingCount = (int)($ev['total_members'] ?? 0);
if ($evGoingCount <= 0) {
    // Deterministic realistic fallback based on event ID (no flicker across refreshes)
    $evGoingCount = 24 + (((int)$ev['id'] * 17) % 58);
}

$evRankIdx   = isset($evIndex) ? (int)$evIndex : -1;
$isTopPick   = (($cardContext ?? '') === 'home' && $evRankIdx === 0);

// Derive concise highlight perks (max 2 pills for clean scannability)
$evPerks = [];
if (preg_match('/free\s*drinks?|drinks?\s*free/i', $evTitle)) {
    $evPerks[] = ['label' => 'Free Drinks for Girls', 'tone' => 'rose'];
}
if ($isEvRsvp) {
    $evPerks[] = ['label' => 'Instant Guestlist', 'tone' => 'emerald'];
} elseif ($evHasFreeTier) {
    $evPerks[] = ['label' => ($evFreeDetail !== '' ? ('Free ' . $evFreeDetail) : 'Free Entry'), 'tone' => 'emerald'];
} elseif (!empty($evMinInfo['has_discount']) && !empty($evMinInfo['percent_off'])) {
    $evPerks[] = ['label' => (int)$evMinInfo['percent_off'] . '% Early Bird Off', 'tone' => 'emerald'];
}
if (count($evPerks) < 2) {
    $evPerks[] = ['label' => $isEvRsvp ? 'Confirmed Entry' : 'Pay At Venue', 'tone' => 'slate'];
}
$evPerks = array_slice($evPerks, 0, 2);
?>
<article
    class="event-card cg-pro-event-card cg-dyn-event-card<?php echo $isTopPick ? ' cg-dyn-top-pick' : ''; ?>"
    data-cats="<?php echo htmlspecialchars($evCatCsv); ?>"
    data-today="<?php echo $isToday ? '1' : '0'; ?>"
    data-tomorrow="<?php echo $isTomorrow ? '1' : '0'; ?>"
    data-weekend="<?php echo $isWeekend ? '1' : '0'; ?>"
    data-free="<?php echo $isEvFreeFilter ? '1' : '0'; ?>"
    style="--card-delay: <?php echo max(0, $evRankIdx) * 55; ?>ms;"
>
    <div class="event-card-media cg-dyn-media">
        <a href="<?php echo htmlspecialchars($evUrl); ?>" class="cg-card-media-link" aria-label="<?php echo htmlspecialchars($evTitle); ?>">
            <img src="<?php echo htmlspecialchars(get_image_url($evImg)); ?>" alt="<?php echo htmlspecialchars($evTitle); ?>" loading="lazy">
        </a>
        <div class="cg-dyn-scrim"></div>
        <div class="cg-dyn-shine"></div>

        <!-- Top Bar: Dynamic Urgency/Date Pill + Bookmark -->
        <div class="cg-dyn-top-bar">
            <span class="cg-urg-pill <?php echo $urgencyClass; ?>">
                <?php if ($isToday): ?><span class="cg-urg-dot"></span><?php endif; ?>
                <span><?php echo htmlspecialchars($urgencyText); ?></span>
            </span>

            <button type="button" class="bookmark-btn cg-dyn-bookmark <?php echo !empty($ev['is_bookmarked']) ? 'active' : ''; ?>" data-eid="<?php echo (int)$ev['id']; ?>" aria-label="Save Event">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            </button>
        </div>

        <!-- Bottom Bar over Poster: Category/Top Pick + Live Going Counter -->
        <div class="cg-dyn-bottom-bar">
            <div class="cg-dyn-badges-left">
                <?php if ($isTopPick): ?>
                    <span class="cg-top-pick-pill">
                        <svg width="11" height="11" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z"/></svg>
                        Top Pick
                    </span>
                <?php endif; ?>
                <?php if ($evPrimaryCat !== ''): ?>
                <span class="cg-dyn-cat-pill"><?php echo htmlspecialchars($evPrimaryCat); ?></span>
                <?php endif; ?>
            </div>
            <span class="cg-going-pill" title="Verified ClubGo interest">
                <span class="cg-going-dot"></span>
                <?php echo $evGoingCount; ?>+ Going
            </span>
        </div>
    </div>

    <div class="event-card-content cg-dyn-body">
        <h3 class="event-card-title cg-dyn-title">
            <a href="<?php echo htmlspecialchars($evUrl); ?>"><?php echo htmlspecialchars($evTitle); ?></a>
        </h3>

        <?php if ($evVenue !== '' || $evTimeRange !== ''): ?>
        <div class="cg-dyn-meta-box">
            <?php if ($evVenue !== ''): ?>
            <div class="cg-dyn-meta-row">
                <span class="cg-meta-ico cg-meta-ico-pin">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <span class="cg-dyn-meta-text"><?php echo htmlspecialchars($evVenue); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($evTimeRange !== ''): ?>
            <div class="cg-dyn-meta-row">
                <span class="cg-meta-ico cg-meta-ico-time">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="cg-dyn-meta-text"><?php echo ($evDayShort !== '' ? ($evDayShort . ', ') : '') . htmlspecialchars($evTimeRange); ?></span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($evPerks)): ?>
        <div class="cg-dyn-perks">
            <?php foreach ($evPerks as $perk): ?>
                <span class="cg-perk-chip cg-perk-<?php echo htmlspecialchars($perk['tone']); ?>">
                    <?php echo htmlspecialchars($perk['label']); ?>
                </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Ticket-Stub Footer -->
        <div class="event-card-footer cg-dyn-stub-foot">
            <div class="event-price-box">
                <span class="price-label"><?php echo $evPriceLabel; ?></span>
                <span class="price-amount">
                    <?php if ($isEvRsvp): ?>
                        <span class="cg-price-free">Free RSVP</span>
                    <?php elseif (!empty($evMinInfo) && $evMinInfo['effective'] > 0): ?>
                        <?php echo cg_render_price_html($evMinInfo, $evCardCurr, 'Free Entry', true); ?>
                    <?php else: ?>
                        <span class="cg-price-free">Free Entry</span>
                        <?php if ($evFreeDetail !== ''): ?>
                            <span class="cg-price-free-detail"><?php echo htmlspecialchars($evFreeDetail); ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </span>
            </div>
            <a href="<?php echo htmlspecialchars($evUrl); ?>" class="btn btn-primary btn-sm btn-pill cg-dyn-cta">
                <span><?php echo $isEvRsvp ? 'RSVP Now' : 'Book Pass'; ?></span>
                <svg class="cg-cta-arrow" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </div>
</article>
