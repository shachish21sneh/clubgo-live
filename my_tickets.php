<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

if (cg_is_legacy_php_request('my_tickets.php')) {
    $tabParam = isset($_GET['tab']) ? ('?tab=' . urlencode($_GET['tab'])) : '';
    cg_redirect_301('my-tickets' . $tabParam);
}

$pageTitle = 'My Tickets & Bookings - ' . ($set['webname'] ?? 'ClubGo');
$canonicalUrl = cg_absolute_url('my-tickets');
require_once 'includes/header.php';

$currency = $set['currency'] ?? '₹';
$uid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$activeTab = $_GET['tab'] ?? 'upcoming';
if (!in_array($activeTab, ['upcoming', 'completed', 'cancelled'], true)) {
    $activeTab = 'upcoming';
}

$upcomingTickets = [];
$completedTickets = [];
$cancelledTickets = [];

if ($uid > 0) {
    $tRes = $event->query("SELECT t.*, e.title as event_title, e.img as event_img, e.cover_img as event_cover_img, e.sdate, e.stime, e.etime, e.place_name, e.address, tp.end_time as tier_end_time, tp.entry_type as tier_entry_type, tp.single_name as tier_single_name
                           FROM tbl_ticket t
                           LEFT JOIN tbl_event e ON t.eid = e.id
                           LEFT JOIN tbl_type_price tp ON t.typeid = tp.id
                           WHERE t.uid = $uid
                           ORDER BY t.id DESC");
    if ($tRes) {
        while ($row = $tRes->fetch_assoc()) {
            $status = $row['ticket_type'] ?: 'Booked';
            if ($status === 'Cancelled') {
                $cancelledTickets[] = $row;
            } elseif ($status === 'Completed') {
                $completedTickets[] = $row;
            } else {
                $upcomingTickets[] = $row;
            }
        }
    }
}

function renderTicketCard($t, $tabKind, $currency) {
    $rawDate = !empty($t['select_date']) ? explode(' ', $t['select_date'])[0] : ($t['sdate'] ?? '');
    $dateObj = $rawDate ? date_create($rawDate) : false;
    $displayDate = $dateObj ? date_format($dateObj, 'd F, l') : $rawDate;
    $displayTime = !empty($t['arrival_time']) ? date('g:i A', strtotime($t['arrival_time'])) : (!empty($t['stime']) ? date('g:i A', strtotime($t['stime'])) : '');
    $passImg = !empty($t['event_img']) ? $t['event_img'] : ($t['event_cover_img'] ?? 'placeholder-image.jpg');

    $gc = (int)($t['guests_couple'] ?? 0);
    $gm = (int)($t['guests_male'] ?? 0);
    $gf = (int)($t['guests_female'] ?? 0);
    $isSingleT = (strtolower(trim((string)($t['tier_entry_type'] ?? ''))) === 'single')
        || ($gc === 0 && $gm === 0 && $gf === 0);
    if ($isSingleT) {
        $singleLbl = trim((string)($t['tier_single_name'] ?? '')) ?: (trim((string)($t['type'] ?? '')) ?: 'Guest(s)');
        $guestStr = (int)$t['total_ticket'] . ' × ' . $singleLbl;
    } else {
        $guestStr = $gc . ' Couples + ' . $gm . ' Male + ' . $gf . ' Female';
    }
    ?>
    <div class="cg-ticket-list-card">
        <div class="cg-ticket-list-top">
            <a href="ticket/<?php echo (int)$t['id']; ?>" class="cg-ticket-thumb">
                <img src="<?php echo htmlspecialchars(get_image_url($passImg)); ?>" alt="<?php echo htmlspecialchars($t['event_title'] ?? 'Event'); ?>">
            </a>
            <div class="cg-ticket-list-info">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap;">
                    <div>
                        <span class="badge <?php echo $tabKind === 'cancelled' ? 'badge-danger' : ($tabKind === 'completed' ? 'badge-dark' : 'badge-success'); ?>" style="margin-bottom:6px;">
                            <?php echo $tabKind === 'cancelled' ? 'Cancelled' : ($tabKind === 'completed' ? 'Completed' : 'Confirmed'); ?>
                        </span>
                        <h3 style="font-size:17px; font-weight:800; margin-bottom:4px; line-height:1.3;">
                            <a href="ticket/<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['event_title'] ?: 'ClubGo Event'); ?></a>
                        </h3>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:11px; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Booking #<?php echo (int)$t['id']; ?></div>
                        <div style="font-size:16px; font-weight:800; color:var(--primary);">
                            <?php echo ((float)$t['total_amt'] > 0) ? (htmlspecialchars($currency) . number_format((float)$t['total_amt'], 2)) : '<span style="color:var(--success);">Free</span>'; ?>
                        </div>
                        <div style="font-size:11px; color:var(--text-muted);">Pay At Venue</div>
                    </div>
                </div>

                <div style="font-size:13px; font-weight:600; color:var(--primary); margin-bottom:4px;">
                    <?php echo htmlspecialchars($displayDate); ?><?php echo $displayTime ? ' • ' . htmlspecialchars($displayTime) . ' onwards' : ''; ?>
                </div>
                <div style="font-size:12px; color:var(--text-muted); display:flex; align-items:center; gap:5px; margin-bottom:8px;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span><?php echo htmlspecialchars($t['address'] ?: ($t['place_name'] ?: 'Venue')); ?></span>
                </div>

                <div style="display:flex; flex-wrap:wrap; gap:8px; font-size:12px; color:var(--text-secondary);">
                    <span class="badge badge-primary"><?php echo htmlspecialchars($t['type'] ?: 'Entry Pass'); ?></span>
                    <span style="background:var(--bg-alt); padding:4px 10px; border-radius:var(--radius-pill); font-weight:600;"><?php echo htmlspecialchars($guestStr); ?></span>
                    <?php if ($tabKind === 'completed' && (int)$t['is_review'] === 1): ?>
                        <span class="badge badge-accent">★ <?php echo (int)$t['total_star']; ?>/5 Reviewed</span>
                    <?php endif; ?>
                </div>

                <?php if ($tabKind === 'cancelled' && !empty($t['cancle_comment'])): ?>
                <div style="margin-top:8px; font-size:12px; color:var(--danger); background:var(--danger-subtle); padding:6px 10px; border-radius:var(--radius-xs);">
                    <strong>Reason:</strong> <?php echo htmlspecialchars($t['cancle_comment']); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bottom Action Bar (mirrors UpcomingTicket, CompletedTicket, CancelledTicket buttons) -->
        <div class="cg-ticket-list-actions">
            <?php if ($tabKind === 'upcoming'): ?>
                <button type="button" class="btn btn-outline btn-sm btn-pill" style="flex:1;" onclick="openCancelModal(<?php echo (int)$t['id']; ?>)">
                    Cancel Booking
                </button>
                <a href="ticket/<?php echo (int)$t['id']; ?>" class="btn btn-primary btn-sm btn-pill" style="flex:1;">
                    View E-Ticket
                </a>
            <?php elseif ($tabKind === 'completed'): ?>
                <?php if ((int)$t['is_review'] !== 1): ?>
                <button type="button" class="btn btn-outline btn-sm btn-pill" style="flex:1;" onclick="openReviewModal(<?php echo (int)$t['id']; ?>, <?php echo htmlspecialchars(json_encode($t['event_title'] ?? 'this event'), ENT_QUOTES); ?>)">
                    Review
                </button>
                <?php endif; ?>
                <a href="ticket/<?php echo (int)$t['id']; ?>" class="btn btn-primary btn-sm btn-pill" style="flex:1;">
                    View E-Ticket
                </a>
            <?php else: ?>
                <a href="ticket/<?php echo (int)$t['id']; ?>" class="btn btn-primary btn-sm btn-pill" style="flex:1; max-width:260px; margin:0 auto;">
                    View E-Ticket
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
?>

<main style="padding: 32px 0 64px;">
    <div class="container">
        
        <div class="section-header" style="margin-bottom:20px;">
            <div class="section-title-wrap">
                <span class="section-tag">My Bookings</span>
                <h1 class="section-title">Tickets</h1>
            </div>
            <a href="events" class="btn btn-primary btn-sm btn-pill">Book New Event</a>
        </div>

        <?php if ($uid <= 0): ?>
            <div style="text-align:center; padding:60px 20px; background:var(--surface); border-radius:var(--radius-lg); border:1px solid var(--border); max-width:600px; margin:0 auto;">
                <svg width="48" height="48" fill="none" stroke="var(--primary)" viewBox="0 0 24 24" style="margin:0 auto 16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                <h2 style="font-size:20px; font-weight:800; margin-bottom:8px;">Sign in to view your tickets</h2>
                <p style="color:var(--text-muted); font-size:14px; margin-bottom:24px;">Log in with your mobile number (OTP or password) to access all your ClubGo app & web tickets.</p>
                <button type="button" class="btn btn-primary" onclick="openModal('authModal')">Sign In / OTP Login</button>
            </div>
        <?php else: ?>
            <div style="max-width:860px; margin:0 auto;">
                <!-- 3-Tab Switcher (exact mirror of TicketStatus.dart: Upcoming / Completed / Cancelled) -->
                <div class="cg-status-tabs">
                    <button type="button" class="cg-status-tab <?php echo $activeTab === 'upcoming' ? 'active' : ''; ?>" data-tab="upcoming" onclick="switchTicketTab('upcoming')">
                        Upcoming <span class="cg-tab-count"><?php echo count($upcomingTickets); ?></span>
                    </button>
                    <button type="button" class="cg-status-tab <?php echo $activeTab === 'completed' ? 'active' : ''; ?>" data-tab="completed" onclick="switchTicketTab('completed')">
                        Completed <span class="cg-tab-count"><?php echo count($completedTickets); ?></span>
                    </button>
                    <button type="button" class="cg-status-tab <?php echo $activeTab === 'cancelled' ? 'active' : ''; ?>" data-tab="cancelled" onclick="switchTicketTab('cancelled')">
                        Cancelled <span class="cg-tab-count"><?php echo count($cancelledTickets); ?></span>
                    </button>
                </div>

                <!-- Tab 1: Upcoming (Booked) -->
                <div class="cg-ticket-tab-panel" id="panel-upcoming" style="display:<?php echo $activeTab === 'upcoming' ? 'block' : 'none'; ?>;">
                    <?php if (!empty($upcomingTickets)): ?>
                        <div style="display:flex; flex-direction:column; gap:16px;">
                            <?php foreach ($upcomingTickets as $t) renderTicketCard($t, 'upcoming', $currency); ?>
                        </div>
                    <?php else: ?>
                        <div class="cg-empty-tickets">
                            <svg width="48" height="48" fill="none" stroke="var(--text-muted)" viewBox="0 0 24 24" style="margin:0 auto 14px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                            <h3 style="font-size:18px; margin-bottom:6px;">Looks like you haven't booked yet</h3>
                            <p style="color:var(--text-muted); font-size:14px; margin-bottom:20px;">Explore upcoming parties, club nights, and guestlist passes.</p>
                            <a href="events" class="btn btn-primary">Explore Events</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 2: Completed -->
                <div class="cg-ticket-tab-panel" id="panel-completed" style="display:<?php echo $activeTab === 'completed' ? 'block' : 'none'; ?>;">
                    <?php if (!empty($completedTickets)): ?>
                        <div style="display:flex; flex-direction:column; gap:16px;">
                            <?php foreach ($completedTickets as $t) renderTicketCard($t, 'completed', $currency); ?>
                        </div>
                    <?php else: ?>
                        <div class="cg-empty-tickets">
                            <svg width="48" height="48" fill="none" stroke="var(--text-muted)" viewBox="0 0 24 24" style="margin:0 auto 14px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <h3 style="font-size:18px; margin-bottom:6px;">No completed tickets yet</h3>
                            <p style="color:var(--text-muted); font-size:14px;">Your past attended event tickets will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 3: Cancelled -->
                <div class="cg-ticket-tab-panel" id="panel-cancelled" style="display:<?php echo $activeTab === 'cancelled' ? 'block' : 'none'; ?>;">
                    <?php if (!empty($cancelledTickets)): ?>
                        <div style="display:flex; flex-direction:column; gap:16px;">
                            <?php foreach ($cancelledTickets as $t) renderTicketCard($t, 'cancelled', $currency); ?>
                        </div>
                    <?php else: ?>
                        <div class="cg-empty-tickets">
                            <svg width="48" height="48" fill="none" stroke="var(--text-muted)" viewBox="0 0 24 24" style="margin:0 auto 14px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <h3 style="font-size:18px; margin-bottom:6px;">No cancelled tickets</h3>
                            <p style="color:var(--text-muted); font-size:14px;">Cancelled bookings will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Cancel Booking Modal (exact mirror of UpcomingTicket.dart ticketCancell) -->
<div class="modal-backdrop" id="cancelTicketModal">
    <div class="modal-box" style="max-width:480px;">
        <div class="modal-header">
            <div class="modal-title" style="color:var(--danger);">Cancel Booking</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('cancelTicketModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <p style="font-size:14px; font-weight:600; margin-bottom:14px;">Please select the reason for cancellation:</p>
            <div id="cancelErrorMsg" style="display:none; padding:10px 12px; background:var(--danger-subtle); color:var(--danger); border-radius:var(--radius-sm); font-size:13px; font-weight:600; margin-bottom:12px;"></div>

            <div class="cg-radio-list">
                <?php
                $cancelReasons = [
                    "I have another event, so it collides",
                    "I am sick, can't come",
                    "I have an urgent need",
                    "I have no transportation to come",
                    "I have no friends to come",
                    "Want to book another event",
                    "Just want to cancel",
                    "Others"
                ];
                foreach ($cancelReasons as $idx => $reason):
                ?>
                <label class="cg-radio-option">
                    <input type="radio" name="cancelReasonRadio" value="<?php echo htmlspecialchars($reason); ?>" onchange="onCancelReasonChange(this.value)">
                    <span><?php echo htmlspecialchars($reason); ?></span>
                </label>
                <?php endforeach; ?>
            </div>

            <div id="cancelOtherInputWrap" style="display:none; margin-top:12px;">
                <input type="text" id="cancelOtherReasonInput" class="form-control" placeholder="Enter reason">
            </div>

            <div style="display:flex; gap:12px; margin-top:20px;">
                <button type="button" class="btn btn-secondary" style="flex:1;" onclick="closeModal('cancelTicketModal')">Cancel</button>
                <button type="button" id="confirmCancelBtn" class="btn btn-primary" style="flex:1; background:var(--danger); box-shadow:none;" onclick="confirmCancelBooking()">Confirm</button>
            </div>
        </div>
    </div>
</div>

<!-- Review Completed Event Modal (exact mirror of CompletedTicket.dart reviewRider) -->
<div class="modal-backdrop" id="reviewTicketModal">
    <div class="modal-box" style="max-width:460px;">
        <div class="modal-header">
            <div class="modal-title">Rate Your Experience</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('reviewTicketModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body" style="text-align:center;">
            <h3 id="reviewEventTitleHeading" style="font-size:17px; font-weight:700; margin-bottom:16px;">How was your experience?</h3>
            <div id="reviewErrorMsg" style="display:none; padding:10px 12px; background:var(--danger-subtle); color:var(--danger); border-radius:var(--radius-sm); font-size:13px; font-weight:600; margin-bottom:12px;"></div>

            <div class="cg-star-picker" id="starPickerRow">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                <button type="button" class="cg-star-btn <?php echo $s <= 5 ? 'active' : ''; ?>" data-star="<?php echo $s; ?>" onclick="setRatingStars(<?php echo $s; ?>)">★</button>
                <?php endfor; ?>
            </div>

            <div class="form-group" style="text-align:left; margin-top:16px;">
                <label class="form-label">Comment</label>
                <textarea id="reviewCommentInput" class="form-control" rows="3" style="height:auto;" placeholder="Enter comment"></textarea>
            </div>

            <button type="button" id="submitReviewBtn" class="btn btn-primary btn-lg w-100" onclick="submitTicketReview()">Submit</button>
        </div>
    </div>
</div>

<script>
let cancelTargetTicketId = 0;
let selectedCancelReason = '';
let reviewTargetTicketId = 0;
let selectedStars = 5;

function switchTicketTab(tabName) {
    document.querySelectorAll('.cg-status-tab').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    document.querySelectorAll('.cg-ticket-tab-panel').forEach(panel => {
        panel.style.display = (panel.id === 'panel-' + tabName) ? 'block' : 'none';
    });
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tabName);
    window.history.replaceState({}, '', url.toString());
}

function openCancelModal(tid) {
    cancelTargetTicketId = tid;
    selectedCancelReason = '';
    document.querySelectorAll('input[name="cancelReasonRadio"]').forEach(r => r.checked = false);
    document.getElementById('cancelOtherInputWrap').style.display = 'none';
    document.getElementById('cancelOtherReasonInput').value = '';
    document.getElementById('cancelErrorMsg').style.display = 'none';
    openModal('cancelTicketModal');
}

function onCancelReasonChange(val) {
    selectedCancelReason = val;
    document.getElementById('cancelOtherInputWrap').style.display = (val === 'Others') ? 'block' : 'none';
}

function confirmCancelBooking() {
    const errEl = document.getElementById('cancelErrorMsg');
    errEl.style.display = 'none';

    let finalReason = selectedCancelReason;
    if (!finalReason) {
        errEl.innerText = 'Please select a reason for cancellation.';
        errEl.style.display = 'block';
        return;
    }
    if (finalReason === 'Others') {
        const custom = document.getElementById('cancelOtherReasonInput').value.trim();
        if (!custom) {
            errEl.innerText = 'Please enter your cancellation reason.';
            errEl.style.display = 'block';
            return;
        }
        finalReason = custom;
    }

    const btn = document.getElementById('confirmCancelBtn');
    btn.disabled = true;
    btn.innerText = 'Cancelling...';

    fetch('auth_handler.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'cancel_ticket', tid: cancelTargetTicketId, cancle_comment: finalReason })
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            window.location.href = 'my-tickets?tab=cancelled';
        } else {
            btn.disabled = false;
            btn.innerText = 'Confirm';
            errEl.innerText = res.message || 'Could not cancel booking.';
            errEl.style.display = 'block';
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerText = 'Confirm';
        errEl.innerText = 'Network error. Please try again.';
        errEl.style.display = 'block';
    });
}

function openReviewModal(tid, eventTitle) {
    reviewTargetTicketId = tid;
    document.getElementById('reviewEventTitleHeading').innerText = 'How was your experience with ' + eventTitle + '?';
    document.getElementById('reviewCommentInput').value = '';
    document.getElementById('reviewErrorMsg').style.display = 'none';
    setRatingStars(5);
    openModal('reviewTicketModal');
}

function setRatingStars(count) {
    selectedStars = count;
    document.querySelectorAll('#starPickerRow .cg-star-btn').forEach(btn => {
        const s = parseInt(btn.dataset.star, 10);
        btn.classList.toggle('active', s <= count);
    });
}

function submitTicketReview() {
    const errEl = document.getElementById('reviewErrorMsg');
    errEl.style.display = 'none';
    const comment = document.getElementById('reviewCommentInput').value.trim();

    const btn = document.getElementById('submitReviewBtn');
    btn.disabled = true;
    btn.innerText = 'Submitting...';

    fetch('auth_handler.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'rate_ticket', tid: reviewTargetTicketId, total_star: selectedStars, review_comment: comment })
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            window.location.href = 'my-tickets?tab=completed';
        } else {
            btn.disabled = false;
            btn.innerText = 'Submit';
            errEl.innerText = res.message || 'Could not submit review.';
            errEl.style.display = 'block';
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerText = 'Submit';
        errEl.innerText = 'Network error. Please try again.';
        errEl.style.display = 'block';
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
