<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

$reqSlug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
$eid = isset($_GET['eid']) ? (int)$_GET['eid'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$ev = null;

if ($reqSlug !== '') {
    $escSlug = $event->real_escape_string($reqSlug);
    $evQuery = @$event->query("SELECT * FROM tbl_event WHERE slug='$escSlug' AND status=1 LIMIT 1");
    if ($evQuery && $evQuery->num_rows > 0) {
        $ev = $evQuery->fetch_assoc();
    } else {
        $cleanReqSlug = cg_slugify($reqSlug, '');
        if ($cleanReqSlug !== '' && $cleanReqSlug !== strtolower($reqSlug)) {
            $escClean = $event->real_escape_string($cleanReqSlug);
            $evCleanQ = @$event->query("SELECT * FROM tbl_event WHERE (slug='$escClean' OR slug LIKE '$escClean-%') AND status=1 ORDER BY (slug='$escClean') DESC, id DESC LIMIT 1");
            if ($evCleanQ && $evCleanQ->num_rows > 0) {
                cg_redirect_301(cg_book_url($evCleanQ->fetch_assoc()));
            }
        }
        $allEv = $event->query("SELECT * FROM tbl_event WHERE status=1 ORDER BY id DESC");
        if ($allEv) {
            while ($row = $allEv->fetch_assoc()) {
                $rowSlug = cg_slugify($row['title'], 'event');
                if ($rowSlug === strtolower($reqSlug) || ($cleanReqSlug !== '' && $rowSlug === $cleanReqSlug)) {
                    if ($cleanReqSlug !== '' && $cleanReqSlug !== strtolower($reqSlug)) {
                        cg_redirect_301(cg_book_url($row));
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
        if (cg_is_legacy_php_request('book_ticket.php')) {
            cg_redirect_301(cg_book_url($ev));
        }
    }
}

if (!$ev) {
    header('Location: ' . cg_base_path() . 'events');
    exit;
}

$eid = (int)$ev['id'];
$pageTitle = 'Book Tickets - ' . $ev['title'] . ' - ' . ($set['webname'] ?? 'ClubGo');
$canonicalUrl = cg_absolute_url(cg_book_url($ev));
require_once 'includes/header.php';

$currency = $set['currency'] ?? '₹';
$isNonBooking = (strtoupper(trim((string)($ev['non_booking'] ?? ''))) === 'TRUE');
$rsvpNumber = trim((string)($ev['user_number'] ?? ''));
$rsvpLink = trim((string)($ev['user_link'] ?? ''));
if ($rsvpLink !== '' && !preg_match('/^https?:\/\//i', $rsvpLink)) {
    $rsvpLink = 'https://' . $rsvpLink;
} elseif ($rsvpLink !== '') {
    $rsvpLink = preg_replace('/^https?:\/\//i', 'https://', $rsvpLink);
}

// Fetch Categories
$catTitles = [];
if (!empty($ev['cid'])) {
    $cids = array_filter(array_map('intval', explode(',', $ev['cid'])));
    if (!empty($cids)) {
        $cRes = $event->query("SELECT title FROM tbl_cat WHERE id IN (" . implode(',', $cids) . ")");
        if ($cRes) {
            while ($cr = $cRes->fetch_assoc()) $catTitles[] = $cr['title'];
        }
    }
}

// Fetch Ticket Types (exact structure matching eapi/e_get_type_price.php + shared pricing & ratio engine)
cg_ensure_ratio_columns($event);
$ticketList = [];
$tQuery = $event->query("SELECT * FROM tbl_type_price WHERE eid=$eid AND status=1 ORDER BY start_time ASC, id ASC");
if ($tQuery) {
    while ($row = $tQuery->fetch_assoc()) {
        $tier = cg_resolve_ticket_tier_pricing($row);
        $ratioInfo = cg_parse_couple_ratio($row);
        $ticketList[] = [
            'typeid' => (int)$row['id'],
            'ticket_type' => $row['type'] ?? '',
            'ticket_name' => $row['name'] ?: 'General Entry',
            'ticket_details' => $row['details'] ?? '',
            'ticket_price' => $tier['single']['original'],
            'ticket_discount' => $tier['single']['discount'],
            'ticket_effective_price' => $tier['single']['effective'],
            'ticket_desc' => trim((string)($row['description'] ?? '')),
            'ticket_stime' => !empty($row['start_time']) ? $row['start_time'] : ($ev['stime'] ?: '21:00:00'),
            'ticket_etime' => !empty($row['end_time']) ? $row['end_time'] : ($ev['etime'] ?: '23:59:00'),
            'ticket_limit' => max(0, (int)($row['tlimit'] ?? 0) - (int)($row['ticket_book'] ?? 0)),
            'tlimit' => (int)($row['tlimit'] ?? 0),
            'couple_ratio' => $ratioInfo['enabled'] ? $ratioInfo['raw'] : '',
            'couple_ratio_display' => $ratioInfo['enabled'] ? $ratioInfo['display_ratio'] : '',
            'couple_ratio_couples' => $ratioInfo['couple_ratio'],
            'couple_ratio_males' => $ratioInfo['max_stag_qty'],
            'min_stag_qty' => $ratioInfo['min_stag_qty'],
            'max_stag_qty' => $ratioInfo['max_stag_qty'],
            'ratio_enabled' => $ratioInfo['enabled'],
            'entry_type' => $tier['entry_type'],
            'ticket_singlename' => $row['single_name'] ?? '',
            'has_discount' => $tier['has_discount'],
            'ticket_cprice' => $tier['couple']['original'],
            'ticket_cdiscount' => $tier['couple']['discount'],
            'ticket_ceffective_price' => $tier['couple']['effective'],
            'ticket_cdesc' => trim((string)($row['description_couple'] ?? '')),
            'ticket_fprice' => $tier['female']['original'],
            'ticket_fdiscount' => $tier['female']['discount'],
            'ticket_feffective_price' => $tier['female']['effective'],
            'ticket_fdesc' => trim((string)($row['description_female'] ?? '')),
            'ticket_mprice' => $tier['male']['original'],
            'ticket_mdiscount' => $tier['male']['discount'],
            'ticket_meffective_price' => $tier['male']['effective'],
            'ticket_mdesc' => trim((string)($row['description_male'] ?? '')),
        ];
    }
    $ticketList = cg_sort_ticket_rows_by_time($ticketList, 'ticket_stime', $ev['stime'] ?? '', 'typeid');
}

// Fetch Active Coupons (auto-expire past coupons like eapi/e_couponlist.php)
$todayStr = date('Y-m-d');
$activeCoupons = [];
$cQuery = $event->query("SELECT * FROM tbl_coupon WHERE status=1 ORDER BY id DESC");
if ($cQuery) {
    while ($cRow = $cQuery->fetch_assoc()) {
        if (!empty($cRow['cdate']) && $cRow['cdate'] < $todayStr) {
            $event->query("UPDATE tbl_coupon SET status=0 WHERE id=" . (int)$cRow['id']);
        } else {
            $activeCoupons[] = [
                'id' => (int)$cRow['id'],
                'c_img' => !empty($cRow['c_img']) ? get_image_url($cRow['c_img']) : '',
                'cdate' => $cRow['cdate'],
                'c_desc' => strip_tags((string)($cRow['c_desc'] ?? '')),
                'c_subtitle' => trim((string)($cRow['subtitle'] ?? '')),
                'c_value' => (float)$cRow['c_value'],
                'coupon_code' => $cRow['c_title'],
                'coupon_title' => $cRow['ctitle'] ?: $cRow['c_title'],
                'min_amt' => (float)($cRow['min_amt'] ?? 0),
            ];
        }
    }
}

$userWallet = !empty($loggedInUser) ? (float)($loggedInUser['wallet'] ?? 0) : 0;
$sDateObj = date_create($ev['sdate']);
$headerDateText = $sDateObj ? date_format($sDateObj, 'j M') : '';
$headerTimeText = !empty($ev['stime']) ? date('g:i A', strtotime($ev['stime'])) : '';
?>

<main style="padding: 24px 0 40px;">
    <div class="container">

        <!-- Back Navigation -->
        <div style="margin-bottom: 20px;">
            <a href="<?php echo htmlspecialchars(cg_event_url($ev)); ?>" style="display:inline-flex; align-items:center; gap:6px; font-size:14px; font-weight:600; color:var(--text-muted);">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Event Details
            </a>
        </div>

        <!-- Event Top Header Card (mirrors mobile app ticket.dart header) -->
        <div class="detail-info-card cg-book-head-card" style="margin-bottom: 24px;">
            <div class="cg-book-head-row">
                <div style="flex:1; min-width:0;">
                    <span class="section-tag" style="margin-bottom:4px; display:block;">Ticket Booking</span>
                    <h1 class="cg-detail-h1" style="margin-bottom:6px;"><?php echo htmlspecialchars($ev['title']); ?></h1>
                    <?php if (!empty($catTitles)): ?>
                    <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                        <?php foreach ($catTitles as $ct): ?>
                            <span class="badge badge-primary"><?php echo htmlspecialchars($ct); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div style="font-size:13px; color:var(--text-muted); display:flex; align-items:center; gap:6px;">
                        <svg width="15" height="15" fill="none" stroke="var(--primary)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span><?php echo htmlspecialchars($ev['address'] ?: $ev['place_name']); ?></span>
                    </div>
                </div>
                <div class="cg-date-corner-box">
                    <div class="cg-date-corner-day"><?php echo htmlspecialchars($headerDateText); ?></div>
                    <div class="cg-date-corner-time"><?php echo htmlspecialchars($headerTimeText); ?></div>
                    <div class="cg-date-corner-sub">Onwards</div>
                </div>
            </div>
        </div>

        <?php if ($isNonBooking): ?>
        <!-- RSVP Non-Booking Mode (exact match to EventDetails.dart RSVP flow) -->
        <div class="detail-info-card" style="max-width:600px; margin:0 auto; text-align:center; padding:40px 28px;">
            <span class="badge badge-primary" style="margin-bottom:12px;">RSVP / Direct Guestlist</span>
            <h2 style="font-size:22px; font-weight:800; margin-bottom:10px;">Continue Booking With</h2>
            <p style="font-size:14px; color:var(--text-muted); margin-bottom:24px;">
                Bookings & VIP table reservations for this event are handled directly via our guestlist host.
            </p>
            <div style="display:flex; flex-direction:column; gap:12px; max-width:360px; margin:0 auto;">
                <?php if ($rsvpNumber !== ''): ?>
                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $rsvpNumber)); ?>" class="btn btn-primary btn-lg w-100">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        Call <?php echo htmlspecialchars($rsvpNumber); ?>
                    </a>
                <?php endif; ?>
                <?php if ($rsvpLink !== ''): ?>
                    <a href="<?php echo htmlspecialchars($rsvpLink); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-lg w-100" style="background:linear-gradient(135deg, #16a34a 0%, #22c55e 100%); box-shadow:0 4px 14px rgba(34,197,94,0.3);">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        Continue via WhatsApp / Booking Link
                    </a>
                <?php endif; ?>
                <?php if ($rsvpNumber === '' && $rsvpLink === ''): ?>
                    <div style="padding:14px; background:var(--bg-alt); border-radius:var(--radius-sm); font-weight:600; color:var(--text-secondary);">
                        Please Contact To Administrator
                    </div>
                <?php endif; ?>
                <a href="<?php echo htmlspecialchars(cg_event_url($ev)); ?>" class="btn btn-secondary w-100">Back to Event</a>
            </div>
        </div>

        <?php elseif (empty($ticketList)): ?>
        <div class="detail-info-card" style="max-width:560px; margin:0 auto; text-align:center; padding:48px 24px;">
            <svg width="48" height="48" fill="none" stroke="var(--text-muted)" viewBox="0 0 24 24" style="margin:0 auto 14px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
            <h2 style="font-size:20px; font-weight:800; margin-bottom:8px;">No Tickets Available</h2>
            <p style="font-size:14px; color:var(--text-muted); margin-bottom:20px;">Tickets for this event haven't been released yet or are currently sold out.</p>
            <a href="events" class="btn btn-primary">Explore Other Events</a>
        </div>

        <?php else: ?>
        <!-- Main Interactive Ticket Booking Flow (exact mobile app steps) -->
        <div class="detail-layout">
            <!-- Left Column: Step 1 Date -> Step 2 Time -> Step 3 Ticket -> Step 4 Couple/Male/Female Counters -->
            <div class="detail-main" style="gap: 20px;">

                <!-- Inline Toast Notification Banner -->
                <div id="bookingToast" class="cg-inline-toast" style="display:none;"></div>

                <!-- Step 1: SELECT DATE -->
                <div class="detail-info-card" style="padding:22px 24px;">
                    <div class="cg-step-label">SELECT DATE</div>
                    <div id="dateChipsContainer" class="cg-chip-scroll"></div>
                </div>

                <!-- Step 1.5: ENTRY TYPE TABS (Separates Couple & Group Tickets vs Single / Solo Tickets) -->
                <div class="detail-info-card" id="entryModeCard" style="display:none; padding:20px 24px;">
                    <div class="cg-step-label" style="margin-bottom:12px;">TICKET CATEGORY</div>
                    <div class="cg-entry-mode-tabs" id="entryModeTabsContainer"></div>
                </div>

                <!-- Step 2: SELECT TIME -->
                <div class="detail-info-card" style="padding:22px 24px;">
                    <div class="cg-step-label">SELECT TIME</div>
                    <div id="timeChipsContainer" class="cg-chip-scroll">
                        <div class="cg-empty-hint">Please Select Date First</div>
                    </div>
                </div>

                <!-- Step 3: TICKETS -->
                <div class="detail-info-card" style="padding:22px 24px;">
                    <div class="cg-step-label" id="ticketsSectionLabel">TICKETS</div>
                    <div id="ticketCardsContainer" class="cg-ticket-grid">
                        <div class="cg-empty-hint">Please select a time slot to view available tickets</div>
                    </div>
                </div>

                <!-- Step 4: GUEST SELECTION (Single Ticket OR Couple / Male / Female with Dynamic Ratio Validation) -->
                <div class="detail-info-card" id="guestCounterCard" style="display:none; padding:22px 24px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
                        <div class="cg-step-label" style="margin-bottom:0;" id="guestCardHeading">SELECT GUESTS</div>
                    </div>

                    <!-- Single Entry Mode (shown ONLY when entry_type === 'single') -->
                    <div id="singleGuestContainer" style="display:none;">
                        <div class="cg-guest-row" style="border-bottom:none; padding-bottom:0;">
                            <div class="cg-guest-info">
                                <div class="cg-guest-title">
                                    <span id="singleGuestNameLabel">Single Entry</span>
                                    <span class="cg-guest-price" id="singlePriceLabel"><?php echo htmlspecialchars($currency); ?>0</span>
                                </div>
                                <div class="cg-guest-desc" id="singleDescLabel"></div>
                            </div>
                            <div class="cg-counter-box">
                                <button type="button" class="cg-circle-btn" onclick="handleCounter('single', -1)" aria-label="Remove Single Ticket">−</button>
                                <span class="cg-counter-val" id="singleCounterVal">00</span>
                                <button type="button" class="cg-circle-btn" onclick="handleCounter('single', 1)" aria-label="Add Single Ticket">+</button>
                            </div>
                        </div>
                    </div>

                    <!-- Couple Entry Mode (shown ONLY when entry_type === 'couple') -->
                    <div id="coupleGuestContainer">
                        <div id="ratioHintNote" class="cg-ratio-hint">
                            Single male entry is allowed with couples only. Select a Couple pass for male entry.
                        </div>

                        <!-- Couple Row -->
                        <div class="cg-guest-row">
                            <div class="cg-guest-info">
                                <div class="cg-guest-title">
                                    Couple <span class="cg-guest-price" id="couplePriceLabel"><?php echo htmlspecialchars($currency); ?>0</span>
                                </div>
                                <div class="cg-guest-desc" id="coupleDescLabel"></div>
                            </div>
                            <div class="cg-counter-box">
                                <button type="button" class="cg-circle-btn" onclick="handleCounter('couple', -1)" aria-label="Remove Couple">−</button>
                                <span class="cg-counter-val" id="coupleCounterVal">00</span>
                                <button type="button" class="cg-circle-btn" onclick="handleCounter('couple', 1)" aria-label="Add Couple">+</button>
                            </div>
                        </div>

                        <!-- Male Row -->
                        <div class="cg-guest-row">
                            <div class="cg-guest-info">
                                <div class="cg-guest-title">
                                    Male <span class="cg-guest-price" id="malePriceLabel"><?php echo htmlspecialchars($currency); ?>0</span>
                                </div>
                                <div class="cg-guest-desc" id="maleDescLabel"></div>
                            </div>
                            <div class="cg-counter-box">
                                <button type="button" class="cg-circle-btn" onclick="handleCounter('male', -1)" aria-label="Remove Male">−</button>
                                <span class="cg-counter-val" id="maleCounterVal">00</span>
                                <button type="button" class="cg-circle-btn" onclick="handleCounter('male', 1)" aria-label="Add Male">+</button>
                            </div>
                        </div>

                        <!-- Female Row -->
                        <div class="cg-guest-row" style="border-bottom:none; padding-bottom:0;">
                            <div class="cg-guest-info">
                                <div class="cg-guest-title">
                                    Female <span class="cg-guest-price" id="femalePriceLabel"><?php echo htmlspecialchars($currency); ?>0</span>
                                </div>
                                <div class="cg-guest-desc" id="femaleDescLabel"></div>
                            </div>
                            <div class="cg-counter-box">
                                <button type="button" class="cg-circle-btn" onclick="handleCounter('female', -1)" aria-label="Remove Female">−</button>
                                <span class="cg-counter-val" id="femaleCounterVal">00</span>
                                <button type="button" class="cg-circle-btn" onclick="handleCounter('female', 1)" aria-label="Add Female">+</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Sticky Column: Coupon, Wallet, Price Breakdown & CONTINUE -->
            <div>
                <div class="booking-sidebar">
                    <h3 style="font-size:18px; font-weight:800; margin-bottom:2px;">Booking Summary</h3>

                    <!-- Apply Coupon Trigger (mirrors mobile app CouponList trigger) -->
                    <button type="button" class="cg-coupon-trigger" id="applyCouponTriggerBtn" onclick="openCouponModal()">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="width:36px; height:36px; border-radius:10px; background:var(--primary-subtle); color:var(--primary); display:flex; align-items:center; justify-content:center;">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            </div>
                            <div style="text-align:left;">
                                <div id="couponTriggerTitle" style="font-weight:700; font-size:14px; color:var(--text-main);">Apply Coupon</div>
                                <div style="font-size:12px; color:var(--text-muted);"><?php echo count($activeCoupons) > 0 ? (count($activeCoupons) . ' offer(s) available') : 'Enter a promo code'; ?></div>
                            </div>
                        </div>
                        <svg width="18" height="18" fill="none" stroke="var(--text-muted)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>

                    <!-- Applied Voucher Card (mirrors mobile app Applied Voucher Code box) -->
                    <div id="appliedVoucherCard" style="display:none; padding:12px 14px; border:1px dashed var(--success); background:var(--success-subtle); border-radius:var(--radius-sm); justify-content:space-between; align-items:flex-start; gap:10px;">
                        <div>
                            <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--success);">Applied Voucher Code</div>
                            <div id="appliedVoucherCode" style="font-weight:800; font-size:14px; color:var(--text-main);"></div>
                            <div id="appliedVoucherTitle" style="font-size:12px; color:var(--text-secondary);"></div>
                        </div>
                        <button type="button" onclick="removeAppliedCoupon()" style="background:none; border:none; cursor:pointer; color:var(--text-muted); font-size:18px; line-height:1;" title="Remove Coupon">&times;</button>
                    </div>

                    <!-- Pay from Wallet (when logged in with balance > 0) -->
                    <?php if ($userWallet > 0): ?>
                    <div style="padding:12px 14px; background:linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border:1px solid #f59e0b; border-radius:var(--radius-sm); display:flex; justify-content:space-between; align-items:center; gap:10px;">
                        <div>
                            <div style="font-weight:700; font-size:13px; color:#b45309;">Pay from ClubGo Wallet</div>
                            <div style="font-size:12px; color:#92400e;">Available: <?php echo htmlspecialchars($currency); ?><?php echo number_format($userWallet, 2); ?></div>
                        </div>
                        <input type="checkbox" id="walletToggleSwitch" onchange="recalcPricing()" style="width:18px; height:18px; cursor:pointer;">
                    </div>
                    <?php endif; ?>

                    <!-- Live Selection Snapshot -->
                    <div style="font-size:13px; color:var(--text-secondary); display:flex; flex-direction:column; gap:6px; padding:12px 14px; background:var(--bg-alt); border-radius:var(--radius-sm);">
                        <div style="display:flex; justify-content:space-between;">
                            <span style="color:var(--text-muted);">Date</span>
                            <strong id="sidebarDateVal">—</strong>
                        </div>
                        <div style="display:flex; justify-content:space-between;">
                            <span style="color:var(--text-muted);">Entry Time</span>
                            <strong id="sidebarTimeVal">—</strong>
                        </div>
                        <div style="display:flex; justify-content:space-between;">
                            <span style="color:var(--text-muted);">Ticket</span>
                            <strong id="sidebarTicketVal">Not selected</strong>
                        </div>
                        <div style="display:flex; justify-content:space-between;">
                            <span style="color:var(--text-muted);">Guests</span>
                            <strong id="sidebarGuestsVal">0 Guests</strong>
                        </div>
                    </div>

                    <!-- Price Rows (Original Price, Ticket Discount, Sub Total, Coupon, Wallet, Total / Pay At Venue) -->
                    <div style="display:flex; flex-direction:column; gap:10px; font-size:14px;">
                        <div style="display:none; justify-content:space-between;" id="priceOriginalRow">
                            <span style="color:var(--text-muted);">Original Price:</span>
                            <span style="color:var(--text-muted); text-decoration:line-through; font-weight:600;" id="priceOriginalVal"><?php echo htmlspecialchars($currency); ?>0.00</span>
                        </div>
                        <div style="display:none; justify-content:space-between; color:var(--success);" id="priceDiscountRow">
                            <span>Ticket Discount:</span>
                            <span style="font-weight:700;" id="priceDiscountVal">- <?php echo htmlspecialchars($currency); ?>0.00</span>
                        </div>
                        <div style="display:flex; justify-content:space-between;">
                            <span style="color:var(--text-muted);">Sub Total:</span>
                            <span style="font-weight:700;" id="priceSubtotal"><?php echo htmlspecialchars($currency); ?>0.00</span>
                        </div>
                        <div style="display:none; justify-content:space-between; color:var(--success);" id="priceCouponRow">
                            <span>Coupon Code:</span>
                            <span style="font-weight:700;" id="priceCouponVal">- <?php echo htmlspecialchars($currency); ?>0.00</span>
                        </div>
                        <div style="display:none; justify-content:space-between; color:#b45309;" id="priceWalletRow">
                            <span>Wallet:</span>
                            <span style="font-weight:700;" id="priceWalletVal">- <?php echo htmlspecialchars($currency); ?>0.00</span>
                        </div>
                        <hr style="border:none; border-top:1px dashed var(--border);">
                        <div style="display:flex; justify-content:space-between; align-items:center; font-size:17px; font-weight:800;">
                            <div>
                                <div>Total:</div>
                                <div style="font-size:11px; font-weight:600; color:var(--success);">Pay At Venue</div>
                            </div>
                            <span style="color:var(--primary); font-size:20px;" id="priceGrandTotal"><?php echo htmlspecialchars($currency); ?>0.00</span>
                        </div>
                    </div>

                    <button type="button" class="btn btn-primary btn-lg w-100" id="continueBookingBtn" onclick="openBookingSummaryModal()">
                        CONTINUE
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- Available Coupons Modal (mirrors mobile app CouponList.dart) -->
<div class="modal-backdrop" id="couponModal">
    <div class="modal-box" style="max-width:520px;">
        <div class="modal-header">
            <div class="modal-title">Available Coupons</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('couponModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <!-- Manual Coupon Entry -->
            <div style="display:flex; gap:8px; margin-bottom:14px;">
                <input type="text" id="manualCouponInput" class="form-control" placeholder="Enter voucher code" style="text-transform:uppercase; min-width:0; flex:1;">
                <button type="button" class="btn btn-primary" style="flex-shrink:0;" onclick="applyManualCoupon()">Apply</button>
            </div>
            <div id="manualCouponMsg" style="font-size:12px; margin-bottom:16px;"></div>

            <!-- Active Coupons List -->
            <div id="couponListContainer">
                <?php if (!empty($activeCoupons)): ?>
                    <?php foreach ($activeCoupons as $cp): ?>
                    <div class="cg-coupon-item" data-min-amt="<?php echo $cp['min_amt']; ?>">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span class="cg-coupon-code-pill"><?php echo htmlspecialchars($cp['coupon_code']); ?></span>
                            <strong style="font-size:16px; color:var(--primary);"><?php echo htmlspecialchars($currency . number_format($cp['c_value'])); ?> OFF</strong>
                        </div>
                        <div style="font-weight:700; font-size:14px; margin-bottom:2px;"><?php echo htmlspecialchars($cp['coupon_title']); ?></div>
                        <?php if (!empty($cp['c_subtitle'])): ?>
                            <div style="font-size:12.5px; font-weight:600; color:var(--text-secondary); margin-bottom:4px;"><?php echo htmlspecialchars($cp['c_subtitle']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($cp['c_desc'])): ?>
                            <p style="font-size:12px; color:var(--text-muted); margin-bottom:8px;"><?php echo htmlspecialchars($cp['c_desc']); ?></p>
                        <?php endif; ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                            <span style="font-size:11px; color:var(--text-muted);">Min order: <?php echo htmlspecialchars($currency . number_format($cp['min_amt'])); ?> • Valid till <?php echo htmlspecialchars($cp['cdate']); ?></span>
                            <button type="button" class="btn btn-sm btn-outline cg-coupon-apply-btn"
                                data-cid="<?php echo $cp['id']; ?>"
                                data-code="<?php echo htmlspecialchars($cp['coupon_code']); ?>"
                                data-title="<?php echo htmlspecialchars($cp['coupon_title']); ?>"
                                data-val="<?php echo $cp['c_value']; ?>"
                                data-min="<?php echo $cp['min_amt']; ?>"
                                onclick="applyCouponFromList(this)">
                                Apply
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align:center; padding:24px; color:var(--text-muted); font-size:13px;">
                        No active coupons available right now.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Booking Summary Confirmation Modal (exact mirror of continuebottomSheet() in ticket.dart) -->
<div class="modal-backdrop" id="bookingSummaryModal">
    <div class="modal-box" style="max-width:540px;">
        <div class="modal-header">
            <div class="modal-title">Booking Summary</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('bookingSummaryModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:20px 24px;">
            <div id="summaryErrorBox" style="display:none; padding:10px 14px; background:var(--danger-subtle); color:var(--danger); border-radius:var(--radius-sm); font-size:13px; font-weight:600; margin-bottom:14px;"></div>

            <!-- User Details Row (or Guest Form if not logged in) -->
            <?php if ($loggedInUser): ?>
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:14px;">
                <div style="font-weight:800; font-size:15px; color:var(--text-main);"><?php echo htmlspecialchars($loggedInUser['name']); ?></div>
                <div style="text-align:right; font-size:13px; color:var(--text-secondary);">
                    <div><?php echo htmlspecialchars($loggedInUser['mobile']); ?></div>
                    <div><?php echo htmlspecialchars($loggedInUser['email']); ?></div>
                </div>
            </div>
            <?php else: ?>
            <div style="background:var(--bg-alt); padding:14px; border-radius:var(--radius-md); margin-bottom:14px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <span style="font-weight:700; font-size:13px;">Primary Guest Details</span>
                    <button type="button" class="btn btn-sm btn-outline" onclick="closeModal('bookingSummaryModal'); openModal('authModal');">Sign In / OTP</button>
                </div>
                <div class="cg-guest-form-grid">
                    <input type="text" id="summaryGuestName" class="form-control" style="height:42px; background:var(--surface);" placeholder="Full Name *" required>
                    <input type="tel" id="summaryGuestMobile" class="form-control" style="height:42px; background:var(--surface);" placeholder="10-digit Mobile *" maxlength="10" required>
                </div>
                <input type="email" id="summaryGuestEmail" class="form-control" style="height:40px; background:var(--surface);" placeholder="Email Address (optional)">
            </div>
            <?php endif; ?>

            <hr style="border:none; border-top:1.5px dashed var(--border); margin:14px 0;">

            <!-- Event Title & Address -->
            <div style="font-weight:800; font-size:16px; margin-bottom:3px;"><?php echo htmlspecialchars($ev['title']); ?></div>
            <div style="font-size:13px; color:var(--text-muted); margin-bottom:14px;"><?php echo htmlspecialchars($ev['address'] ?: $ev['place_name']); ?></div>

            <div class="cg-summary-grid">
                <div class="cg-summary-item">
                    <div class="cg-summary-label">Ticket Type</div>
                    <div class="cg-summary-val" id="modalTicketType">—</div>
                </div>
                <div class="cg-summary-item">
                    <div class="cg-summary-label">Guests</div>
                    <div class="cg-summary-val" id="modalGuestsSummary">—</div>
                </div>
                <div class="cg-summary-item">
                    <div class="cg-summary-label">Selected Date</div>
                    <div class="cg-summary-val" id="modalSelectedDate">—</div>
                </div>
                <div class="cg-summary-item">
                    <div class="cg-summary-label">Event Start Time</div>
                    <div class="cg-summary-val" id="modalSelectedTime">—</div>
                </div>
                <div class="cg-summary-item">
                    <div class="cg-summary-label">Last Entry Time</div>
                    <div class="cg-summary-val" id="modalLastEntryTime">—</div>
                </div>
                <div class="cg-summary-item">
                    <div class="cg-summary-label">Pay At Venue</div>
                    <div class="cg-summary-val" style="color:var(--primary); font-size:17px;" id="modalPayAtVenue"><?php echo htmlspecialchars($currency); ?>0.00</div>
                </div>
            </div>

            <div class="cg-savings-banner" id="modalSavingsBanner">
                <span>Discount Applied</span>
                <span id="modalSavingsText">You save ₹0.00</span>
            </div>

            <!-- Collapsible Terms Preview (only rendered when admin entered terms or disclaimer) -->
            <?php
            $btHasTerms = cg_has_rich_text($ev['term_and_condition'] ?? '');
            $btHasDisclaimer = cg_has_rich_text($ev['disclaimer'] ?? '');
            $btHasAnyTerms = ($btHasTerms || $btHasDisclaimer);
            ?>
            <?php if ($btHasAnyTerms): ?>
            <div id="termsPreviewBox" style="display:none; max-height:220px; overflow-y:auto; padding:12px; background:var(--bg-alt); border-radius:var(--radius-sm); border:1px solid var(--border); margin-bottom:14px;">
                <?php if ($btHasTerms): ?>
                    <?php echo cg_render_formatted_terms_html($ev['term_and_condition'], true); ?>
                <?php endif; ?>
                <?php if ($btHasDisclaimer): ?>
                    <div class="cg-terms-disclaimer-box" style="<?php echo $btHasTerms ? 'margin-top:10px;' : 'margin-top:0;'; ?> padding:10px 12px; font-size:12px;">
                        <strong>Disclaimer:</strong> <?php echo nl2br(htmlspecialchars(trim(html_entity_decode(strip_tags((string)$ev['disclaimer']), ENT_QUOTES | ENT_HTML5, 'UTF-8')))); ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Required Terms Checkbox (mirrors ticket.dart lines 2258-2299) -->
            <label style="display:flex; align-items:flex-start; gap:10px; font-size:13px; color:var(--text-secondary); cursor:pointer; margin:16px 0 18px;">
                <input type="checkbox" id="acceptTermsCheckbox" style="width:18px; height:18px; margin-top:2px; accent-color:var(--primary); cursor:pointer; flex-shrink:0;">
                <span>
                    <?php if ($btHasAnyTerms): ?>
                    I confirm that I've reviewed the booking summary and agree to the
                    <a href="javascript:void(0);" onclick="event.preventDefault(); const box = document.getElementById('termsPreviewBox'); if (box) box.style.display = (box.style.display === 'none' ? 'block' : 'none');" style="color:var(--primary); font-weight:700; text-decoration:underline;">terms and conditions.</a>
                    <?php else: ?>
                    I confirm that I've reviewed the booking summary and wish to proceed.
                    <?php endif; ?>
                </span>
            </label>

            <button type="button" id="finalConfirmBookingBtn" class="btn btn-primary btn-lg w-100" onclick="submitFinalBooking()">
                CONTINUE & CONFIRM BOOKING
            </button>
        </div>
    </div>
</div>

<!-- Dynamic Couple & Male Stag Entry Ratio Policy Popup -->
<div class="modal-backdrop" id="ratioPolicyModal" role="dialog" aria-modal="true" aria-labelledby="ratioPolicyTitle">
    <div class="modal-box" style="max-width:460px;">
        <div class="modal-header">
            <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                <span class="cg-ratio-modal-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                </span>
                <div class="modal-title" id="ratioPolicyTitle">Entry Ratio Policy</div>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('ratioPolicyModal')" aria-label="Close">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:20px 24px;">
            <div class="cg-ratio-policy-pill" id="ratioPolicyBadge"></div>
            <p id="ratioPolicyMessage" style="font-size:14px; color:var(--text-main); line-height:1.6; margin:12px 0 16px;"></p>
            <div class="cg-ratio-stats-box" id="ratioPolicyStats"></div>
            <div style="display:flex; gap:10px; margin-top:20px; flex-wrap:wrap;">
                <button type="button" class="btn btn-primary" id="ratioModalAddCoupleBtn" style="flex:1; min-width:140px;" onclick="addCoupleFromRatioModal()">+ Add 1 Couple</button>
                <button type="button" class="btn btn-secondary" style="flex:1; min-width:120px;" onclick="closeModal('ratioPolicyModal')">Got It</button>
            </div>
        </div>
    </div>
</div>

<?php if (!$isNonBooking && !empty($ticketList)): ?>
<style>
.cg-entry-mode-tabs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
.cg-entry-mode-tab {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    padding: 13px 16px;
    border-radius: 14px;
    border: 1.5px solid var(--border);
    background: #fff;
    cursor: pointer;
    text-align: left;
    transition: all 0.18s ease;
}
.cg-entry-mode-tab:hover {
    border-color: var(--primary);
    background: rgba(233, 30, 99, 0.03);
}
.cg-entry-mode-tab.active {
    border-color: var(--primary);
    background: rgba(233, 30, 99, 0.07);
    box-shadow: 0 4px 12px rgba(233, 30, 99, 0.12);
}
.cg-entry-mode-tab-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    gap: 8px;
}
.cg-entry-mode-tab-title {
    font-size: 14px;
    font-weight: 800;
    color: var(--text-main);
}
.cg-entry-mode-tab.active .cg-entry-mode-tab-title {
    color: var(--primary);
}
.cg-entry-mode-tab-count {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    background: var(--bg-alt);
    color: var(--text-muted);
    white-space: nowrap;
}
.cg-entry-mode-tab.active .cg-entry-mode-tab-count {
    background: var(--primary);
    color: #fff;
}
.cg-entry-mode-tab-sub {
    font-size: 12px;
    color: var(--text-muted);
    line-height: 1.35;
}
@media (max-width: 560px) {
    .cg-entry-mode-tabs {
        grid-template-columns: 1fr;
    }
}
.cg-pill-btn.active:hover,
.cg-pill-btn.active:focus {
    background: var(--primary);
    color: #fff;
    border-color: var(--primary);
}
</style>
<script>
// Exact Mobile App TicketCalculator & Flow State (ported from TicketCalcuatore.dart + ticket.dart)
const CURRENCY = <?php echo json_encode($currency); ?>;
const EVENT_ID = <?php echo (int)$eid; ?>;
const EVENT_SDATE = <?php echo json_encode($ev['sdate']); ?>;
const EVENT_EDATE = <?php echo json_encode($ev['edate'] ?: $ev['sdate']); ?>;
const EVENT_STIME = <?php echo json_encode($ev['stime'] ?? ''); ?>;
const USER_WALLET = <?php echo (float)$userWallet; ?>;
const IS_LOGGED_IN = <?php echo $loggedInUser ? 'true' : 'false'; ?>;
const TICKET_LIST = <?php echo json_encode($ticketList, JSON_UNESCAPED_UNICODE); ?>;

const MONTHS_SHORT = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const DAYS_FULL = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

let availableDates = [];
let timeGroupedTickets = {};
let uniqueTimes = [];

let selectedDateStr = ''; // YYYY-MM-DD
let selectedEntryMode = 'couple'; // 'couple' | 'single'
let selectedTimeStr = ''; // HH:mm:ss
let selectedTicket = null;
let hasCoupleTickets = false;
let hasSingleTickets = false;

// Calculator State (dynamically populated from admin-configured tier ratio)
let calc = {
    couples: 0,
    males: 0,
    females: 0,
    ratioEnabled: false,
    coupleRatio: 0,
    minStagQty: 0,
    maleRatio: 0,
    ratioRaw: '',
    displayRatio: ''
};

// Coupon & Pricing State
let appliedCoupon = null; // { id, code, title, value, min_amt }
let originalSubtotal = 0;
let ticketDiscountSavings = 0;
let subtotal = 0;
let couponAmt = 0;
let walletAmt = 0;
let grandTotal = 0;
let totalTicketCount = 0;

// Shared Discount Price Engine (exact match to include/price_helpers.php)
function parsePriceVal(raw) {
    if (raw === null || raw === undefined || raw === '') return 0;
    const cleaned = String(raw).replace(/[,₹$€£\s]/g, '');
    const n = parseFloat(cleaned);
    if (!Number.isFinite(n) || n <= 0) return 0;
    return Math.round(n * 100) / 100;
}

function resolveUnitPrice(origRaw, discRaw) {
    const original = parsePriceVal(origRaw);
    const rawDiscount = parsePriceVal(discRaw);
    if (original > 0 && rawDiscount > 0 && rawDiscount < original) {
        const savings = Math.round((original - rawDiscount) * 100) / 100;
        const pct = Math.max(1, Math.min(99, Math.round((savings / original) * 100)));
        return { original, discount: rawDiscount, effective: rawDiscount, hasDiscount: true, savings, percentOff: pct };
    }
    return { original, discount: 0, effective: original, hasDiscount: false, savings: 0, percentOff: 0 };
}

function formatPriceNum(n) {
    const val = Math.round((Number(n) || 0) * 100) / 100;
    return Math.abs(val - Math.round(val)) < 0.005
        ? Math.round(val).toLocaleString('en-IN')
        : val.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function renderUnitPriceHtml(unit, showBadge = true) {
    const c = escapeHtml(CURRENCY);
    if (!unit || unit.effective <= 0) {
        return `<span class="cg-price-now" style="color:var(--success);">Free</span>`;
    }
    if (unit.hasDiscount) {
        const badge = (showBadge && unit.percentOff > 0)
            ? `<span class="cg-price-off-badge">${unit.percentOff}% OFF</span>`
            : '';
        return `<span class="cg-price-wrap"><span class="cg-price-orig">${c}${formatPriceNum(unit.original)}</span><span class="cg-price-now">${c}${formatPriceNum(unit.effective)}</span>${badge}</span>`;
    }
    return `<span class="cg-price-now">${c}${formatPriceNum(unit.effective)}</span>`;
}

function showBookingToast(msg, type = 'info') {
    const el = document.getElementById('bookingToast');
    if (!el) return;
    el.className = 'cg-inline-toast cg-toast-' + type;
    el.innerText = msg;
    el.style.display = 'block';
    clearTimeout(window._cgToastTimer);
    window._cgToastTimer = setTimeout(() => { el.style.display = 'none'; }, 4000);
}

function parseYMD(str) {
    if (!str) return null;
    const parts = str.split(' ')[0].split('-');
    if (parts.length !== 3) return null;
    return new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
}

function toYMD(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

function formatDateChip(d) {
    const day = String(d.getDate()).padStart(2, '0');
    return `${day} ${MONTHS_SHORT[d.getMonth()]}, ${DAYS_FULL[d.getDay()]}`;
}

function parseTimeToSeconds(timeStr) {
    const raw = String(timeStr || '').trim();
    if (!raw) return null;

    // Supports both 12-hour ("11:59 AM", "2:00 PM", "6 PM") and 24-hour ("23:59:00", "02:00", "14:30")
    const m = raw.match(/^(\d{1,2})(?::(\d{1,2}))?(?::(\d{1,2}))?\s*([AaPp][Mm])?$/);
    if (!m) return null;

    let h = parseInt(m[1], 10);
    const min = m[2] !== undefined ? parseInt(m[2], 10) : 0;
    const sec = m[3] !== undefined ? parseInt(m[3], 10) : 0;
    const ampm = m[4] ? m[4].toUpperCase() : '';

    if (ampm) {
        if (h < 1 || h > 12 || min > 59 || sec > 59) return null;
        if (ampm === 'AM') {
            h = (h === 12) ? 0 : h;
        } else {
            h = (h === 12) ? 12 : (h + 12);
        }
    } else {
        if (h > 23 || min > 59 || sec > 59) return null;
    }

    return (h * 3600) + (min * 60) + sec;
}

function isOvernightSchedule(timesList, eventStartTime) {
    const evSecs = parseTimeToSeconds(eventStartTime);
    if (evSecs !== null && evSecs >= 18 * 3600) return true;
    return (timesList || []).some(t => {
        const s = parseTimeToSeconds(t);
        return s !== null && s >= 18 * 3600;
    });
}

function getChronologicalSortKey(timeStr, overnight) {
    const secs = parseTimeToSeconds(timeStr);
    if (secs === null) return Number.MAX_SAFE_INTEGER;
    // For overnight/nightlife schedules, 00:00–05:59 follow after 11:59 PM
    return (overnight && secs < 6 * 3600) ? (secs + 24 * 3600) : secs;
}

function sortTimesChronologically(timesList, eventStartTime) {
    const list = Array.from(timesList || []);
    const overnight = isOvernightSchedule(list, eventStartTime);
    return list.sort((a, b) => {
        const ka = getChronologicalSortKey(a, overnight);
        const kb = getChronologicalSortKey(b, overnight);
        if (ka !== kb) return ka - kb;
        return String(a).localeCompare(String(b));
    });
}

function formatTime12(timeRaw) {
    const secs = parseTimeToSeconds(timeRaw);
    if (secs === null) return String(timeRaw || '');
    const h24 = Math.floor(secs / 3600) % 24;
    const m = String(Math.floor((secs % 3600) / 60)).padStart(2, '0');
    const period = h24 >= 12 ? 'PM' : 'AM';
    let h12 = h24 % 12;
    if (h12 === 0) h12 = 12;
    return `${h12}:${m} ${period}`;
}

function parseRatio(ticketOrStr) {
    if (ticketOrStr && typeof ticketOrStr === 'object') {
        if (ticketOrStr.ratio_enabled && Number(ticketOrStr.couple_ratio_couples) > 0) {
            const cr = parseInt(ticketOrStr.couple_ratio_couples, 10);
            const maxQ = parseInt(
                ticketOrStr.max_stag_qty !== undefined && ticketOrStr.max_stag_qty !== null
                    ? ticketOrStr.max_stag_qty
                    : ticketOrStr.couple_ratio_males,
                10
            );
            let minQ = parseInt(ticketOrStr.min_stag_qty || 0, 10);
            if (!Number.isFinite(minQ) || minQ < 0) minQ = 0;
            if (Number.isFinite(maxQ) && maxQ >= 0) {
                if (minQ > maxQ) minQ = maxQ;
                const display = (minQ > 0 && minQ < maxQ) ? `${cr}:${minQ}-${maxQ}` : `${cr}:${maxQ}`;
                return { enabled: true, cr, minQ, mr: maxQ, raw: `${cr}:${maxQ}`, display };
            }
        }
        return parseRatio(ticketOrStr.couple_ratio || '');
    }
    const raw = String(ticketOrStr || '').trim();
    let m = raw.match(/^(\d+)\s*:\s*(\d+)\s*-\s*(\d+)$/);
    if (m) {
        const cr = parseInt(m[1], 10);
        let minQ = parseInt(m[2], 10);
        const mr = parseInt(m[3], 10);
        if (cr > 0 && minQ >= 0 && mr >= 0) {
            if (minQ > mr) minQ = mr;
            const display = (minQ > 0 && minQ < mr) ? `${cr}:${minQ}-${mr}` : `${cr}:${mr}`;
            return { enabled: true, cr, minQ, mr, raw: `${cr}:${mr}`, display };
        }
    }
    m = raw.match(/^(\d+)\s*:\s*(\d+)$/);
    if (!m) {
        return { enabled: false, cr: 0, minQ: 0, mr: 0, raw: '', display: '' };
    }
    const cr = parseInt(m[1], 10);
    const mr = parseInt(m[2], 10);
    if (cr <= 0 || mr < 0) {
        return { enabled: false, cr: 0, minQ: 0, mr: 0, raw: '', display: '' };
    }
    return { enabled: true, cr, minQ: 0, mr, raw: `${cr}:${mr}`, display: `${cr}:${mr}` };
}

function formatStagRangeText(minQ, maxQ) {
    if (maxQ <= 0) return 'no single males';
    if (minQ > 0 && minQ < maxQ) return `${minQ} to ${maxQ} single male entries`;
    if (minQ > 0 && minQ === maxQ) return `${maxQ} single ${maxQ === 1 ? 'male entry' : 'male entries'}`;
    return `up to ${maxQ} single ${maxQ === 1 ? 'male entry' : 'male entries'}`;
}

function formatStagShortText(minQ, maxQ) {
    if (maxQ <= 0) return 'Couples & Females Only';
    if (minQ > 0 && minQ < maxQ) return `${minQ} to ${maxQ} Single Males`;
    if (minQ > 0 && minQ === maxQ) return `${maxQ} Single ${maxQ === 1 ? 'Male' : 'Males'}`;
    return `up to ${maxQ} Single ${maxQ === 1 ? 'Male' : 'Males'}`;
}

function getMaxAllowedMales(couplesCount, ratioState) {
    if (!ratioState || !ratioState.ratioEnabled || ratioState.coupleRatio <= 0) {
        return Infinity;
    }
    const couples = Math.max(0, parseInt(couplesCount, 10) || 0);
    const cr = ratioState.coupleRatio;
    const mr = ratioState.maleRatio;
    if (mr <= 0 || couples < cr) {
        return 0;
    }
    return Math.floor((couples * mr) / cr);
}

function validateRatioSelection(couplesCount, malesCount, ratioState, isAddingAttempt = false) {
    const couples = Math.max(0, parseInt(couplesCount, 10) || 0);
    const males = Math.max(0, parseInt(malesCount, 10) || 0);
    if (!ratioState || !ratioState.ratioEnabled || ratioState.coupleRatio <= 0) {
        return { valid: true, scenario: 'ok', minMales: 0, maxMales: Infinity, title: '', message: '' };
    }
    const cr = ratioState.coupleRatio;
    const minQ = Math.max(0, parseInt(ratioState.minStagQty, 10) || 0);
    const mr = ratioState.maleRatio;
    const display = ratioState.displayRatio || `${cr}:${mr}`;
    const maxMales = getMaxAllowedMales(couples, ratioState);

    // Couple-only or female-only booking (0 male stags) is always permitted
    if (males === 0) {
        return { valid: true, scenario: 'ok', minMales: minQ, maxMales, title: '', message: '' };
    }

    const cWord = cr === 1 ? 'Couple' : 'Couples';
    const rangeText = formatStagRangeText(minQ, mr);

    if (mr === 0) {
        return {
            valid: false,
            scenario: 'no_stags',
            minMales: 0,
            maxMales: 0,
            title: 'Couples & Females Only',
            message: 'Single male entry is not available for this ticket. Please select a Couple or Female pass instead.'
        };
    }

    if (couples < cr) {
        return {
            valid: false,
            scenario: 'no_couple',
            minMales: minQ,
            maxMales: 0,
            title: 'Couple Entry Required',
            message: `Single male entry is allowed with couples only. Please select at least ${cr} ${cWord} to add ${rangeText}.`
        };
    }

    if (males > maxMales) {
        const selCWord = couples === 1 ? 'Couple' : 'Couples';
        const maxMWord = maxMales === 1 ? 'male entry' : 'male entries';
        return {
            valid: false,
            scenario: 'ratio_exceeded',
            minMales: minQ,
            maxMales,
            title: 'Single Male Limit Reached',
            message: `With ${couples} ${selCWord} selected, you can add up to ${maxMales} single ${maxMWord}. Please add another Couple to include more single males.`
        };
    }

    // Enforce minimum stag qty on checkout / final check (allow stepping +1 up toward minQ)
    if (!isAddingAttempt && minQ > 0 && males < minQ) {
        const selCWord = couples === 1 ? 'Couple' : 'Couples';
        const minMWord = minQ === 1 ? 'male entry' : 'male entries';
        return {
            valid: false,
            scenario: 'below_min',
            minMales: minQ,
            maxMales,
            title: 'Minimum Male Entries Needed',
            message: `With ${couples} ${selCWord} selected, please add at least ${minQ} single ${minMWord} (up to ${maxMales} allowed), or keep single males at 0.`
        };
    }

    return { valid: true, scenario: 'ok', minMales: minQ, maxMales, title: '', message: '' };
}

function openRatioPolicyModal(check, serverOverrideMsg = '') {
    const titleEl = document.getElementById('ratioPolicyTitle');
    const badgeEl = document.getElementById('ratioPolicyBadge');
    const msgEl = document.getElementById('ratioPolicyMessage');
    const statsEl = document.getElementById('ratioPolicyStats');
    const addCoupleBtn = document.getElementById('ratioModalAddCoupleBtn');

    const cr = calc.coupleRatio;
    const minQ = calc.minStagQty;
    const mr = calc.maleRatio;
    const cWord = cr === 1 ? 'Couple' : 'Couples';

    titleEl.innerText = (check && check.title) ? check.title : 'Couple Entry Policy';
    if (calc.ratioEnabled) {
        badgeEl.style.display = 'inline-flex';
        badgeEl.innerText = mr === 0
            ? 'Couples & Females Only'
            : `${cr} ${cWord} allows ${formatStagShortText(minQ, mr)}`;
    } else {
        badgeEl.style.display = 'none';
    }

    msgEl.innerText = serverOverrideMsg || (check ? check.message : 'Single male entry is allowed with couples only. Please select a Couple pass first.');

    const currentMax = getMaxAllowedMales(calc.couples, calc);
    const maxLabel = Number.isFinite(currentMax) ? `${currentMax}` : 'Unlimited';
    const minRowHtml = (minQ > 0)
        ? `<div class="cg-ratio-stat-row"><span>Minimum Single Males</span><strong>${minQ}</strong></div>`
        : '';
    statsEl.innerHTML = `
        <div class="cg-ratio-stat-row"><span>Couples Selected</span><strong>${calc.couples}</strong></div>
        <div class="cg-ratio-stat-row"><span>Single Males Selected</span><strong>${calc.males}</strong></div>
        ${minRowHtml}
        <div class="cg-ratio-stat-row"><span>Allowed Single Males</span><strong>${maxLabel}</strong></div>
    `;

    const showAddCouple = calc.ratioEnabled && mr > 0 && (!check || check.scenario !== 'below_min');
    addCoupleBtn.style.display = showAddCouple ? 'inline-flex' : 'none';
    openModal('ratioPolicyModal');
}

function addCoupleFromRatioModal() {
    closeModal('ratioPolicyModal');
    handleCounter('couple', 1);
}

function isSingleEntrySelected() {
    return !!(selectedTicket && String(selectedTicket.entry_type || '').trim().toLowerCase() === 'single');
}

function getSingleTicketLabel() {
    if (!selectedTicket) return 'Single Entry';
    const sName = String(selectedTicket.ticket_singlename || '').trim();
    if (sName) return sName;
    const tName = String(selectedTicket.ticket_name || '').trim();
    return tName || 'Single Entry';
}

function updateRatioHintUI() {
    const hintEl = document.getElementById('ratioHintNote');
    if (!hintEl) return;

    if (isSingleEntrySelected()) {
        hintEl.style.display = 'none';
        return;
    }

    hintEl.style.display = 'block';
    if (!selectedTicket || !calc.ratioEnabled) {
        hintEl.className = 'cg-ratio-hint';
        hintEl.innerText = '1 Male + 1 Female automatically pair into 1 Couple pass.';
        return;
    }

    const cr = calc.coupleRatio;
    const minQ = calc.minStagQty;
    const mr = calc.maleRatio;
    const cWord = cr === 1 ? 'Couple' : 'Couples';
    const maxMales = getMaxAllowedMales(calc.couples, calc);
    const currentCheck = validateRatioSelection(calc.couples, calc.males, calc, false);

    if (!currentCheck.valid) {
        hintEl.className = currentCheck.scenario === 'below_min'
            ? 'cg-ratio-hint cg-ratio-hint-warn'
            : 'cg-ratio-hint cg-ratio-hint-error';
        hintEl.innerText = currentCheck.message;
    } else if (mr === 0) {
        hintEl.className = 'cg-ratio-hint';
        hintEl.innerText = 'Couples & females only — single male entry is not available for this ticket.';
    } else if (calc.couples < cr) {
        hintEl.className = 'cg-ratio-hint';
        hintEl.innerText = `Single male entry is allowed with couples only. Select at least ${cr} ${cWord} to add ${formatStagRangeText(minQ, mr)}.`;
    } else if (calc.males >= maxMales) {
        hintEl.className = 'cg-ratio-hint cg-ratio-hint-warn';
        hintEl.innerText = `${calc.couples} ${calc.couples === 1 ? 'Couple' : 'Couples'} selected — single male limit reached (${calc.males}/${maxMales}). Add another Couple to include more.`;
    } else if (minQ > 0) {
        hintEl.className = 'cg-ratio-hint cg-ratio-hint-ok';
        hintEl.innerText = `${calc.couples} ${calc.couples === 1 ? 'Couple' : 'Couples'} selected — you can add ${minQ} to ${maxMales} single males (${calc.males}/${maxMales} added).`;
    } else {
        hintEl.className = 'cg-ratio-hint cg-ratio-hint-ok';
        hintEl.innerText = `${calc.couples} ${calc.couples === 1 ? 'Couple' : 'Couples'} selected — you can add up to ${maxMales} single ${maxMales === 1 ? 'male' : 'males'} (${calc.males}/${maxMales} added).`;
    }
}

function getTicketEntryMode(t) {
    return (String((t && t.entry_type) || 'couple').trim().toLowerCase() === 'single') ? 'single' : 'couple';
}

function getTicketMinEffectivePrice(t) {
    if (!t) return 0;
    if (getTicketEntryMode(t) === 'single') {
        return resolveUnitPrice(t.ticket_price, t.ticket_discount).effective;
    }
    const vals = [
        resolveUnitPrice(t.ticket_cprice, t.ticket_cdiscount).effective,
        resolveUnitPrice(t.ticket_fprice, t.ticket_fdiscount).effective,
        resolveUnitPrice(t.ticket_mprice, t.ticket_mdiscount).effective
    ];
    return Math.min(...vals);
}

function renderEntryModeTabs() {
    const card = document.getElementById('entryModeCard');
    const container = document.getElementById('entryModeTabsContainer');
    const secLabel = document.getElementById('ticketsSectionLabel');
    if (secLabel) {
        secLabel.innerText = selectedEntryMode === 'single'
            ? 'SINGLE / SOLO TICKETS'
            : 'COUPLE & GROUP TICKETS';
    }
    if (!card || !container) return;

    const coupleCount = TICKET_LIST.filter(t => getTicketEntryMode(t) === 'couple').length;
    const singleCount = TICKET_LIST.filter(t => getTicketEntryMode(t) === 'single').length;
    hasCoupleTickets = coupleCount > 0;
    hasSingleTickets = singleCount > 0;

    if (!hasCoupleTickets || !hasSingleTickets) {
        card.style.display = 'none';
        return;
    }

    card.style.display = 'block';
    container.innerHTML = `
        <button type="button" class="cg-entry-mode-tab ${selectedEntryMode === 'couple' ? 'active' : ''}" onclick="onSelectEntryMode('couple')">
            <div class="cg-entry-mode-tab-top">
                <span class="cg-entry-mode-tab-title">Couple &amp; Group Tickets</span>
                <span class="cg-entry-mode-tab-count">${coupleCount} ${coupleCount === 1 ? 'Pass' : 'Passes'}</span>
            </div>
            <span class="cg-entry-mode-tab-sub">Guestlist, VIP &amp; couple/female passes</span>
        </button>
        <button type="button" class="cg-entry-mode-tab ${selectedEntryMode === 'single' ? 'active' : ''}" onclick="onSelectEntryMode('single')">
            <div class="cg-entry-mode-tab-top">
                <span class="cg-entry-mode-tab-title">Single / Solo Tickets</span>
                <span class="cg-entry-mode-tab-count">${singleCount} ${singleCount === 1 ? 'Pass' : 'Passes'}</span>
            </div>
            <span class="cg-entry-mode-tab-sub">Standalone single entry — no couple required</span>
        </button>
    `;
}

function onSelectEntryMode(mode) {
    const norm = (mode === 'single') ? 'single' : 'couple';
    if (norm === 'single' && !hasSingleTickets) return;
    if (norm === 'couple' && !hasCoupleTickets) return;
    selectedEntryMode = norm;
    selectedTicket = null;
    resetCounters();
    renderEntryModeTabs();
    rebuildSortedTimesForDate(selectedDateStr);
    selectedTimeStr = findFirstAvailableTime(selectedDateStr);
    renderTimes();
    renderTickets();
    if (selectedTimeStr && timeGroupedTickets[selectedTimeStr] && timeGroupedTickets[selectedTimeStr].length > 0) {
        selectTicketTier(timeGroupedTickets[selectedTimeStr][0]);
    }
}

// 1. Generate Dates (mirrors generateDateList in ticket.dart)
function initDatesAndTimes() {
    const start = parseYMD(EVENT_SDATE);
    const end = parseYMD(EVENT_EDATE);
    availableDates = [];

    if (start) {
        if (!end || end <= start) {
            availableDates.push(start);
        } else {
            let cur = new Date(start.getTime());
            let guard = 0;
            while (cur < end && guard < 60) {
                availableDates.push(new Date(cur.getTime()));
                cur.setDate(cur.getDate() + 1);
                guard++;
            }
            if (availableDates.length === 0) availableDates.push(start);
        }
    }

    // Determine initial entry mode (respect ?mode=single|couple and ?tid=...)
    const params = new URLSearchParams(window.location.search);
    const urlMode = String(params.get('mode') || '').trim().toLowerCase();
    const urlTid = String(params.get('tid') || '').trim();
    const coupleList = TICKET_LIST.filter(t => getTicketEntryMode(t) === 'couple');
    const singleList = TICKET_LIST.filter(t => getTicketEntryMode(t) === 'single');
    hasCoupleTickets = coupleList.length > 0;
    hasSingleTickets = singleList.length > 0;

    let preselectedTicket = null;
    if (urlTid) {
        preselectedTicket = TICKET_LIST.find(t => String(t.typeid) === urlTid) || null;
    }
    if (preselectedTicket) {
        selectedEntryMode = getTicketEntryMode(preselectedTicket);
    } else if (urlMode === 'single' && hasSingleTickets) {
        selectedEntryMode = 'single';
    } else if (urlMode === 'couple' && hasCoupleTickets) {
        selectedEntryMode = 'couple';
    } else {
        selectedEntryMode = hasCoupleTickets ? 'couple' : 'single';
    }

    // Auto-select today if present, else first non-past date
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    let defaultDate = null;
    for (const d of availableDates) {
        if (d.getTime() === today.getTime()) {
            defaultDate = d;
            break;
        }
    }
    if (!defaultDate) {
        defaultDate = availableDates.find(d => d >= today) || availableDates[0];
    }
    if (defaultDate) {
        selectedDateStr = toYMD(defaultDate);
    }

    renderDates();
    renderEntryModeTabs();
    if (selectedDateStr) {
        rebuildSortedTimesForDate(selectedDateStr);
        if (preselectedTicket && preselectedTicket.ticket_stime && timeGroupedTickets[preselectedTicket.ticket_stime]) {
            selectedTimeStr = preselectedTicket.ticket_stime;
        } else {
            const firstValidTime = findFirstAvailableTime(selectedDateStr);
            selectedTimeStr = firstValidTime || '';
        }
        renderTimes();
        renderTickets();
        const slotList = (selectedTimeStr && timeGroupedTickets[selectedTimeStr]) ? timeGroupedTickets[selectedTimeStr] : [];
        if (preselectedTicket && slotList.some(t => String(t.typeid) === String(preselectedTicket.typeid))) {
            selectTicketTier(slotList.find(t => String(t.typeid) === String(preselectedTicket.typeid)));
        } else if (slotList.length > 0) {
            selectTicketTier(slotList[0]);
        }
    }
}

function rebuildSortedTimesForDate(dateYmd) {
    timeGroupedTickets = {};
    const rawTimes = [];
    TICKET_LIST.forEach(t => {
        // Strictly separate Single / Solo tickets from Couple & Group tickets
        if (getTicketEntryMode(t) !== selectedEntryMode) {
            return;
        }
        // If individual tickets carry a specific date, scope them to the selected date
        if (dateYmd && t.ticket_date && String(t.ticket_date).split(' ')[0] !== dateYmd) {
            return;
        }
        const tm = t.ticket_stime || '00:00:00';
        if (!timeGroupedTickets[tm]) {
            timeGroupedTickets[tm] = [];
            rawTimes.push(tm);
        }
        timeGroupedTickets[tm].push(t);
    });
    uniqueTimes = sortTimesChronologically(rawTimes, EVENT_STIME);
    Object.keys(timeGroupedTickets).forEach(tm => {
        timeGroupedTickets[tm].sort((a, b) => {
            const pa = getTicketMinEffectivePrice(a);
            const pb = getTicketMinEffectivePrice(b);
            if (pa !== pb) return pa - pb;
            return (parseInt(a.typeid, 10) || 0) - (parseInt(b.typeid, 10) || 0);
        });
    });
}

function isTimePastForDate(dateYmd, timeStr) {
    const today = new Date();
    const sel = parseYMD(dateYmd);
    if (!sel) return false;
    const isToday = (sel.getFullYear() === today.getFullYear() && sel.getMonth() === today.getMonth() && sel.getDate() === today.getDate());
    if (!isToday) return false;

    const secs = parseTimeToSeconds(timeStr);
    if (secs === null) return false;

    const hour = Math.floor(secs / 3600);
    const minute = Math.floor((secs % 3600) / 60);
    const overnight = isOvernightSchedule(uniqueTimes, EVENT_STIME);

    // Post-midnight slots (00:00–05:59) in overnight schedules roll over to next morning
    const dayOffset = (overnight && hour < 6) ? 1 : 0;
    const checkDate = new Date(today.getFullYear(), today.getMonth(), today.getDate() + dayOffset, hour, minute, 0);
    return checkDate < today;
}

function findFirstAvailableTime(dateYmd) {
    for (const tm of uniqueTimes) {
        if (!isTimePastForDate(dateYmd, tm)) return tm;
    }
    return uniqueTimes[0] || '';
}

function renderDates() {
    const container = document.getElementById('dateChipsContainer');
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    container.innerHTML = availableDates.map(d => {
        const ymd = toYMD(d);
        const isPast = d < today;
        const isSelected = (ymd === selectedDateStr);
        return `<button type="button" class="cg-select-chip ${isSelected ? 'active' : ''} ${isPast ? 'disabled' : ''}"
                    ${isPast ? 'disabled' : `onclick="onSelectDate('${ymd}')"`}>
                    ${formatDateChip(d)}
                </button>`;
    }).join('');

    const selDateObj = parseYMD(selectedDateStr);
    document.getElementById('sidebarDateVal').innerText = selDateObj ? formatDateChip(selDateObj) : '—';
}

function onSelectDate(ymd) {
    selectedDateStr = ymd;
    rebuildSortedTimesForDate(ymd);
    selectedTimeStr = findFirstAvailableTime(ymd);
    selectedTicket = null;
    resetCounters();
    renderDates();
    renderTimes();
    renderTickets();
    if (selectedTimeStr && timeGroupedTickets[selectedTimeStr] && timeGroupedTickets[selectedTimeStr].length > 0) {
        selectTicketTier(timeGroupedTickets[selectedTimeStr][0]);
    }
}

function renderTimes() {
    const container = document.getElementById('timeChipsContainer');
    if (!selectedDateStr) {
        container.innerHTML = '<div class="cg-empty-hint">Please Select Date First</div>';
        document.getElementById('sidebarTimeVal').innerText = '—';
        return;
    }

    container.innerHTML = uniqueTimes.map(tm => {
        const isPast = isTimePastForDate(selectedDateStr, tm);
        const isSelected = (tm === selectedTimeStr);
        return `<button type="button" class="cg-select-chip ${isSelected ? 'active' : ''} ${isPast ? 'disabled' : ''}"
                    ${isPast ? 'disabled' : `onclick="onSelectTime('${tm}')"`}>
                    ${formatTime12(tm)}
                </button>`;
    }).join('');

    document.getElementById('sidebarTimeVal').innerText = selectedTimeStr ? formatTime12(selectedTimeStr) : '—';
}

function onSelectTime(tm) {
    selectedTimeStr = tm;
    selectedTicket = null;
    resetCounters();
    renderTimes();
    renderTickets();
    if (timeGroupedTickets[tm] && timeGroupedTickets[tm].length > 0) {
        selectTicketTier(timeGroupedTickets[tm][0]);
    }
}

function renderTickets() {
    const container = document.getElementById('ticketCardsContainer');
    if (!selectedTimeStr || !timeGroupedTickets[selectedTimeStr]) {
        container.innerHTML = '<div class="cg-empty-hint">No tickets available for this time</div>';
        document.getElementById('guestCounterCard').style.display = 'none';
        document.getElementById('sidebarTicketVal').innerText = 'Not selected';
        return;
    }

    const list = timeGroupedTickets[selectedTimeStr];
    container.innerHTML = list.map((t, idx) => {
        const isSelected = selectedTicket && selectedTicket.typeid === t.typeid;
        const soldOut = (t.tlimit > 0 && t.ticket_limit <= 0);
        const offerBadge = t.has_discount ? '<span class="cg-ticket-discount-tag">Discount</span>' : '';
        return `<button type="button" class="cg-ticket-pill-card ${isSelected ? 'active' : ''} ${soldOut ? 'disabled' : ''}"
                    ${soldOut ? 'disabled' : `onclick="onSelectTicketIndex(${idx})"`}>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                        <div class="cg-ticket-pill-name">${escapeHtml(t.ticket_name)}</div>
                        ${offerBadge}
                    </div>
                    ${t.ticket_details ? `<div class="cg-ticket-pill-sub">${escapeHtml(t.ticket_details)}</div>` : ''}
                    ${soldOut ? '<div class="cg-ticket-pill-meta"><span style="color:var(--danger);font-weight:700;">Sold Out</span></div>' : ''}
                </button>`;
    }).join('');
}

function onSelectTicketIndex(idx) {
    const list = timeGroupedTickets[selectedTimeStr] || [];
    if (list[idx]) {
        selectTicketTier(list[idx]);
    }
}

function selectTicketTier(ticket) {
    selectedTicket = ticket;
    const isSingle = (String(ticket.entry_type || '').trim().toLowerCase() === 'single');
    const parsedRatio = isSingle ? { enabled: false, cr: 0, minQ: 0, mr: 0, raw: '', display: '' } : parseRatio(ticket);
    calc = {
        singleQty: 0,
        couples: 0,
        males: 0,
        females: 0,
        ratioEnabled: parsedRatio.enabled,
        coupleRatio: parsedRatio.cr,
        minStagQty: parsedRatio.minQ,
        maleRatio: parsedRatio.mr,
        ratioRaw: parsedRatio.raw,
        displayRatio: parsedRatio.display
    };

    // Remove coupon on ticket switch
    appliedCoupon = null;
    updateCouponUI();

    const singleBox = document.getElementById('singleGuestContainer');
    const coupleBox = document.getElementById('coupleGuestContainer');
    const headingEl = document.getElementById('guestCardHeading');

    // Update guest price & description labels based on entry_type (Single vs Couple)
    if (isSingle) {
        const singleUnit = resolveUnitPrice(ticket.ticket_price, ticket.ticket_discount);
        document.getElementById('singleGuestNameLabel').innerText = getSingleTicketLabel();
        document.getElementById('singlePriceLabel').innerHTML = renderUnitPriceHtml(singleUnit, true);
        document.getElementById('singleDescLabel').innerText = ticket.ticket_desc || ticket.ticket_details || '';
        if (singleBox) singleBox.style.display = 'block';
        if (coupleBox) coupleBox.style.display = 'none';
        if (headingEl) headingEl.innerText = 'SELECT TICKET QUANTITY';
    } else {
        const coupleUnit = resolveUnitPrice(ticket.ticket_cprice, ticket.ticket_cdiscount);
        const maleUnit = resolveUnitPrice(ticket.ticket_mprice, ticket.ticket_mdiscount);
        const femaleUnit = resolveUnitPrice(ticket.ticket_fprice, ticket.ticket_fdiscount);
        document.getElementById('couplePriceLabel').innerHTML = renderUnitPriceHtml(coupleUnit, true);
        document.getElementById('malePriceLabel').innerHTML = renderUnitPriceHtml(maleUnit, true);
        document.getElementById('femalePriceLabel').innerHTML = renderUnitPriceHtml(femaleUnit, true);
        document.getElementById('coupleDescLabel').innerText = ticket.ticket_cdesc || '';
        document.getElementById('maleDescLabel').innerText = ticket.ticket_mdesc || '';
        document.getElementById('femaleDescLabel').innerText = ticket.ticket_fdesc || '';
        if (singleBox) singleBox.style.display = 'none';
        if (coupleBox) coupleBox.style.display = 'block';
        if (headingEl) headingEl.innerText = 'SELECT GUESTS';
    }

    document.getElementById('guestCounterCard').style.display = 'block';
    document.getElementById('sidebarTicketVal').innerText = ticket.ticket_name;

    renderTickets();
    updateCounterDisplay();
    updateRatioHintUI();
    recalcPricing();
}

function resetCounters() {
    calc.singleQty = 0;
    calc.couples = 0;
    calc.males = 0;
    calc.females = 0;
    appliedCoupon = null;
    updateCouponUI();
    updateCounterDisplay();
    updateRatioHintUI();
    recalcPricing();
}

// Dynamic Single Qty OR Couple & Male Stag Ratio Counter Logic
function handleCounter(kind, delta) {
    if (!selectedTicket) {
        showBookingToast('Please select a ticket first.', 'error');
        return;
    }

    if (kind === 'single') {
        if (delta > 0) {
            calc.singleQty = (calc.singleQty || 0) + 1;
        } else if ((calc.singleQty || 0) > 0) {
            calc.singleQty--;
        }
        updateCounterDisplay();
        recalcPricing();
        return;
    }

    if (isSingleEntrySelected()) {
        return;
    }

    if (kind === 'couple') {
        if (delta > 0) {
            calc.couples++;
        } else if (calc.couples > 0) {
            calc.couples--;
            // Recalculate ratio immediately when couple quantity decreases
            const afterRemoveCheck = validateRatioSelection(calc.couples, calc.males, calc, false);
            if (!afterRemoveCheck.valid) {
                updateCounterDisplay();
                updateRatioHintUI();
                recalcPricing();
                openRatioPolicyModal(afterRemoveCheck);
                return;
            }
        }
    } else if (kind === 'male') {
        if (delta > 0) {
            if (calc.females > 0) {
                calc.females--;
                calc.couples++;
                showBookingToast('1 Male + 1 Female automatically paired into 1 Couple!', 'info');
            } else {
                const addCheck = validateRatioSelection(calc.couples, calc.males + 1, calc, true);
                if (addCheck.valid) {
                    calc.males++;
                } else {
                    openRatioPolicyModal(addCheck);
                    return;
                }
            }
        } else if (calc.males > 0) {
            calc.males--;
        }
    } else if (kind === 'female') {
        if (delta > 0) {
            if (calc.males > 0) {
                calc.males--;
                calc.couples++;
                showBookingToast('1 Female + 1 Male automatically paired into 1 Couple!', 'info');
            } else {
                calc.females++;
            }
        } else if (calc.females > 0) {
            calc.females--;
        }
    }

    updateCounterDisplay();
    updateRatioHintUI();
    recalcPricing();
}

function pad2(n) {
    return n > 9 ? String(n) : ('0' + n);
}

function updateCounterDisplay() {
    const sQty = calc.singleQty || 0;
    const singleCounterEl = document.getElementById('singleCounterVal');
    if (singleCounterEl) singleCounterEl.innerText = pad2(sQty);
    document.getElementById('coupleCounterVal').innerText = pad2(calc.couples);
    document.getElementById('maleCounterVal').innerText = pad2(calc.males);
    document.getElementById('femaleCounterVal').innerText = pad2(calc.females);
    if (isSingleEntrySelected()) {
        document.getElementById('sidebarGuestsVal').innerText = sQty > 0
            ? `${sQty} × ${getSingleTicketLabel()}`
            : `0 × ${getSingleTicketLabel()}`;
    } else {
        document.getElementById('sidebarGuestsVal').innerText = `${calc.couples} Couples + ${calc.males} Male + ${calc.females} Female`;
    }
}

function recalcPricing() {
    if (!selectedTicket) {
        originalSubtotal = 0;
        ticketDiscountSavings = 0;
        subtotal = 0;
        totalTicketCount = 0;
    } else if (isSingleEntrySelected()) {
        const singleUnit = resolveUnitPrice(selectedTicket.ticket_price, selectedTicket.ticket_discount);
        totalTicketCount = calc.singleQty || 0;
        originalSubtotal = Math.round(totalTicketCount * singleUnit.original * 100) / 100;
        subtotal = Math.round(totalTicketCount * singleUnit.effective * 100) / 100;
        ticketDiscountSavings = Math.max(0, Math.round((originalSubtotal - subtotal) * 100) / 100);
    } else {
        const coupleUnit = resolveUnitPrice(selectedTicket.ticket_cprice, selectedTicket.ticket_cdiscount);
        const maleUnit = resolveUnitPrice(selectedTicket.ticket_mprice, selectedTicket.ticket_mdiscount);
        const femaleUnit = resolveUnitPrice(selectedTicket.ticket_fprice, selectedTicket.ticket_fdiscount);
        totalTicketCount = calc.couples + calc.males + calc.females;
        originalSubtotal = Math.round(
            ((calc.couples * coupleUnit.original) + (calc.males * maleUnit.original) + (calc.females * femaleUnit.original)) * 100
        ) / 100;
        subtotal = Math.round(
            ((calc.couples * coupleUnit.effective) + (calc.males * maleUnit.effective) + (calc.females * femaleUnit.effective)) * 100
        ) / 100;
        ticketDiscountSavings = Math.max(0, Math.round((originalSubtotal - subtotal) * 100) / 100);
    }

    // Re-check coupon minimum bill against discounted subtotal (prevents duplicate/invalid discount)
    if (appliedCoupon && subtotal < appliedCoupon.min_amt) {
        appliedCoupon = null;
        updateCouponUI();
    }
    couponAmt = appliedCoupon ? Math.min(subtotal, Math.max(0, appliedCoupon.value)) : 0;

    const afterCoupon = Math.max(0, Math.round((subtotal - couponAmt) * 100) / 100);

    // Wallet toggle
    const walletSwitch = document.getElementById('walletToggleSwitch');
    if (walletSwitch && walletSwitch.checked && USER_WALLET > 0 && afterCoupon > 0) {
        walletAmt = Math.min(USER_WALLET, afterCoupon);
    } else {
        walletAmt = 0;
    }

    grandTotal = Math.max(0, Math.round((afterCoupon - walletAmt) * 100) / 100);

    const origRow = document.getElementById('priceOriginalRow');
    const discRow = document.getElementById('priceDiscountRow');
    if (ticketDiscountSavings > 0) {
        origRow.style.display = 'flex';
        discRow.style.display = 'flex';
        document.getElementById('priceOriginalVal').innerText = CURRENCY + originalSubtotal.toFixed(2);
        document.getElementById('priceDiscountVal').innerText = '- ' + CURRENCY + ticketDiscountSavings.toFixed(2);
    } else {
        origRow.style.display = 'none';
        discRow.style.display = 'none';
    }

    document.getElementById('priceSubtotal').innerText = CURRENCY + subtotal.toFixed(2);

    const cRow = document.getElementById('priceCouponRow');
    if (couponAmt > 0) {
        cRow.style.display = 'flex';
        document.getElementById('priceCouponVal').innerText = '- ' + CURRENCY + couponAmt.toFixed(2);
    } else {
        cRow.style.display = 'none';
    }

    const wRow = document.getElementById('priceWalletRow');
    if (walletAmt > 0) {
        wRow.style.display = 'flex';
        document.getElementById('priceWalletVal').innerText = '- ' + CURRENCY + walletAmt.toFixed(2);
    } else {
        wRow.style.display = 'none';
    }

    document.getElementById('priceGrandTotal').innerText = CURRENCY + grandTotal.toFixed(2);
}

// Coupon Modal Logic
function openCouponModal() {
    document.getElementById('manualCouponMsg').innerHTML = '';
    document.querySelectorAll('.cg-coupon-apply-btn').forEach(btn => {
        const minAmt = parseFloat(btn.dataset.min) || 0;
        if (subtotal >= minAmt && subtotal > 0) {
            btn.disabled = false;
            btn.style.opacity = '1';
        } else {
            btn.disabled = true;
            btn.style.opacity = '0.45';
        }
    });
    openModal('couponModal');
}

function applyCouponFromList(btn) {
    const cid = parseInt(btn.dataset.cid, 10);
    fetch('auth_handler.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'check_coupon', cid, amount: subtotal })
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            appliedCoupon = {
                id: res.coupon_id,
                code: res.coupon_code,
                title: res.title,
                value: parseFloat(res.discount) || 0,
                min_amt: parseFloat(res.min_amt) || 0
            };
            updateCouponUI();
            recalcPricing();
            closeModal('couponModal');
            showBookingToast(res.message, 'success');
        } else {
            document.getElementById('manualCouponMsg').innerHTML = `<span style="color:var(--danger);font-weight:600;">${escapeHtml(res.message)}</span>`;
        }
    });
}

function applyManualCoupon() {
    const code = document.getElementById('manualCouponInput').value.trim();
    const msgEl = document.getElementById('manualCouponMsg');
    if (!code) {
        msgEl.innerHTML = '<span style="color:var(--danger);">Please enter a voucher code.</span>';
        return;
    }
    fetch('auth_handler.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'check_coupon', code, amount: subtotal })
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            appliedCoupon = {
                id: res.coupon_id,
                code: res.coupon_code,
                title: res.title,
                value: parseFloat(res.discount) || 0,
                min_amt: parseFloat(res.min_amt) || 0
            };
            updateCouponUI();
            recalcPricing();
            closeModal('couponModal');
            showBookingToast(res.message, 'success');
        } else {
            msgEl.innerHTML = `<span style="color:var(--danger);font-weight:600;">${escapeHtml(res.message)}</span>`;
        }
    });
}

function removeAppliedCoupon() {
    appliedCoupon = null;
    updateCouponUI();
    recalcPricing();
}

function updateCouponUI() {
    const titleEl = document.getElementById('couponTriggerTitle');
    const cardEl = document.getElementById('appliedVoucherCard');
    if (appliedCoupon) {
        titleEl.innerText = 'Coupon applied!';
        titleEl.style.color = 'var(--success)';
        cardEl.style.display = 'flex';
        document.getElementById('appliedVoucherCode').innerText = appliedCoupon.code;
        document.getElementById('appliedVoucherTitle').innerText = appliedCoupon.title;
    } else {
        titleEl.innerText = 'Apply Coupon';
        titleEl.style.color = 'var(--text-main)';
        cardEl.style.display = 'none';
    }
}

// Step 6: Open Booking Summary Modal (exact validation from ticket.dart lines 340-362)
function openBookingSummaryModal() {
    if (!selectedDateStr) {
        showBookingToast('Please select a date first.', 'error');
        return;
    }
    if (!selectedTimeStr || !selectedTicket) {
        showBookingToast('Please select a time slot and ticket tier.', 'error');
        return;
    }
    const isSingle = isSingleEntrySelected();
    if (isSingle) {
        if ((calc.singleQty || 0) <= 0) {
            showBookingToast('Please Select At Least One Ticket', 'error');
            return;
        }
    } else {
        if (calc.couples === 0 && calc.males === 0 && calc.females === 0) {
            showBookingToast('Please Select At Least One Ticket', 'error');
            return;
        }
        const ratioCheck = validateRatioSelection(calc.couples, calc.males, calc, false);
        if (!ratioCheck.valid) {
            openRatioPolicyModal(ratioCheck);
            return;
        }
    }
    if (selectedTicket.tlimit > 0 && totalTicketCount > selectedTicket.ticket_limit) {
        showBookingToast(`Only ${selectedTicket.ticket_limit} pass(es) remaining for this tier.`, 'error');
        return;
    }

    const selDateObj = parseYMD(selectedDateStr);
    document.getElementById('modalTicketType').innerText = selectedTicket.ticket_name;
    document.getElementById('modalGuestsSummary').innerText = isSingle
        ? `${calc.singleQty} × ${getSingleTicketLabel()}`
        : `${calc.couples} Couples + ${calc.males} Male + ${calc.females} Female`;
    document.getElementById('modalSelectedDate').innerText = selDateObj ? formatDateChip(selDateObj) : selectedDateStr;
    document.getElementById('modalSelectedTime').innerText = formatTime12(selectedTimeStr);
    document.getElementById('modalLastEntryTime').innerText = formatTime12(selectedTicket.ticket_etime);

    const totalSavings = Math.round((ticketDiscountSavings + couponAmt) * 100) / 100;
    const payEl = document.getElementById('modalPayAtVenue');
    if (totalSavings > 0 && originalSubtotal > grandTotal) {
        payEl.innerHTML = `<span class="cg-price-orig" style="font-size:13px; margin-right:6px;">${escapeHtml(CURRENCY)}${originalSubtotal.toFixed(2)}</span><span>${escapeHtml(CURRENCY)}${grandTotal.toFixed(2)}</span>`;
    } else {
        payEl.innerText = CURRENCY + grandTotal.toFixed(2);
    }

    const savBanner = document.getElementById('modalSavingsBanner');
    if (totalSavings > 0) {
        savBanner.style.display = 'flex';
        document.getElementById('modalSavingsText').innerText = `You save ${CURRENCY}${totalSavings.toFixed(2)}`;
    } else {
        savBanner.style.display = 'none';
    }

    document.getElementById('summaryErrorBox').style.display = 'none';
    document.getElementById('acceptTermsCheckbox').checked = false;

    openModal('bookingSummaryModal');
}

function submitFinalBooking() {
    const errBox = document.getElementById('summaryErrorBox');
    errBox.style.display = 'none';

    if (!document.getElementById('acceptTermsCheckbox').checked) {
        errBox.innerText = 'Accept terms & Condition is required.';
        errBox.style.display = 'block';
        return;
    }

    const isSingle = isSingleEntrySelected();
    const payload = {
        action: 'book_ticket',
        eid: EVENT_ID,
        typeid: selectedTicket.typeid,
        select_date: selectedDateStr,
        arrival_time: selectedTimeStr,
        single_qty: isSingle ? (calc.singleQty || 0) : 0,
        guests_couple: isSingle ? 0 : calc.couples,
        guests_male: isSingle ? 0 : calc.males,
        guests_female: isSingle ? 0 : calc.females,
        coupon_id: appliedCoupon ? appliedCoupon.id : 0,
        use_wallet: !!(document.getElementById('walletToggleSwitch')?.checked)
    };

    if (!IS_LOGGED_IN) {
        const gName = (document.getElementById('summaryGuestName')?.value || '').trim();
        const gMobile = (document.getElementById('summaryGuestMobile')?.value || '').replace(/\D+/g, '');
        const gEmail = (document.getElementById('summaryGuestEmail')?.value || '').trim();
        if (!gName || gMobile.length < 10) {
            errBox.innerText = 'Please enter your Full Name and valid 10-digit Mobile Number.';
            errBox.style.display = 'block';
            return;
        }
        payload.guest_name = gName;
        payload.guest_mobile = gMobile;
        payload.guest_email = gEmail;
    }

    const btn = document.getElementById('finalConfirmBookingBtn');
    btn.disabled = true;
    btn.innerText = 'Confirming Booking...';

    fetch('auth_handler.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success' && res.order_id) {
            window.location.href = 'ticket/' + res.order_id + '?confirmed=1';
        } else {
            btn.disabled = false;
            btn.innerText = 'CONTINUE & CONFIRM BOOKING';
            if (res.ratio_error) {
                closeModal('bookingSummaryModal');
                openRatioPolicyModal({ title: res.ratio_title || 'Entry Ratio Policy', message: res.message }, res.message);
                return;
            }
            errBox.innerText = res.message || 'Could not complete booking. Please try again.';
            errBox.style.display = 'block';
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerText = 'CONTINUE & CONFIRM BOOKING';
        errBox.innerText = 'Network error. Please try again.';
        errBox.style.display = 'block';
    });
}

function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

document.addEventListener('DOMContentLoaded', initDatesAndTimes);
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
