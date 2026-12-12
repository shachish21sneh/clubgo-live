<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

$tid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($tid <= 0) {
    header('Location: ' . cg_base_path() . 'my-tickets');
    exit;
}
if (cg_is_legacy_php_request('ticket_view.php')) {
    cg_redirect_301(cg_ticket_url($tid, isset($_GET['confirmed']) && $_GET['confirmed'] == '1'));
}

$tQuery = $event->query("SELECT t.*, e.title as event_title, e.slug as event_slug, e.img as event_img, e.cover_img as event_cover_img, e.sdate, e.stime, e.etime, e.place_name, e.address, e.latitude, e.longtitude, u.name as user_name, u.mobile as user_mobile, u.email as user_email, tp.end_time as tier_end_time, tp.start_time as tier_start_time, tp.entry_type as tier_entry_type, tp.single_name as tier_single_name
                         FROM tbl_ticket t
                         LEFT JOIN tbl_event e ON t.eid = e.id
                         LEFT JOIN tbl_user u ON t.uid = u.id
                         LEFT JOIN tbl_type_price tp ON t.typeid = tp.id
                         WHERE t.id = $tid LIMIT 1");

if (!$tQuery || $tQuery->num_rows === 0) {
    header('Location: ' . cg_base_path() . 'my-tickets');
    exit;
}

$ticket = $tQuery->fetch_assoc();
$pageTitle = 'E-Ticket #' . $ticket['id'] . ' - ' . ($ticket['event_title'] ?: 'ClubGo');
require_once 'includes/header.php';

$currency = $set['currency'] ?? '₹';
$currentUid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$isOwner = ($currentUid > 0 && $currentUid === (int)$ticket['uid']);
$justConfirmed = isset($_GET['confirmed']) && $_GET['confirmed'] == '1';

$ticketStatus = $ticket['ticket_type'] ?: 'Booked';
$isCancelled = ($ticketStatus === 'Cancelled');
$isCompleted = ($ticketStatus === 'Completed');

// Created at time & date (mirrors formatTimeCurrent / formatDateCurrent in finalticket.dart)
$createdTs = !empty($ticket['created_at']) ? strtotime($ticket['created_at']) : time();
$createdTimeStr = date('h:i A', $createdTs);
$createdDateStr = date('d/m/Y', $createdTs);

// Selected event date (mirrors formatDate in finalticket.dart: "27 September, Sunday")
$rawSelectDate = !empty($ticket['select_date']) ? explode(' ', $ticket['select_date'])[0] : ($ticket['sdate'] ?? '');
$selDateObj = $rawSelectDate ? date_create($rawSelectDate) : false;
$formattedSelectDate = $selDateObj ? date_format($selDateObj, 'j F, l') : $rawSelectDate;

// Start Time & Last Entry Time (mirrors finalticket.dart lines 545-552)
$startTimeRaw = !empty($ticket['arrival_time']) ? $ticket['arrival_time'] : ($ticket['stime'] ?? '');
$startTimeStr = $startTimeRaw ? (date('g:i A', strtotime($startTimeRaw)) . ' onwards') : '—';

$lastEntryRaw = !empty($ticket['tier_end_time']) ? $ticket['tier_end_time'] : ($ticket['etime'] ?? '');
$lastEntryStr = $lastEntryRaw ? date('h:i A', strtotime($lastEntryRaw)) : '—';

// Guests breakdown (Single Pass vs Couple/Male/Female)
$gc = (int)($ticket['guests_couple'] ?? 0);
$gm = (int)($ticket['guests_male'] ?? 0);
$gf = (int)($ticket['guests_female'] ?? 0);
$isSingleBooking = (strtolower(trim((string)($ticket['tier_entry_type'] ?? ''))) === 'single')
    || ($gc === 0 && $gm === 0 && $gf === 0);
if ($isSingleBooking) {
    $singleLbl = trim((string)($ticket['tier_single_name'] ?? '')) ?: (trim((string)($ticket['type'] ?? '')) ?: 'Single Entry');
    $guestsBreakdown = (int)$ticket['total_ticket'] . ' × ' . $singleLbl;
} else {
    $guestsBreakdown = "{$gc} Couples + {$gm} Male + {$gf} Female";
}

// Google Maps Direction link (mirrors DirectionPage in finalticket.dart)
$latVal = trim((string)($ticket['latitude'] ?? ''));
$lngVal = trim((string)($ticket['longtitude'] ?? ''));
$hasCoords = ($latVal !== '' && $lngVal !== '' && (float)$latVal != 0 && (float)$lngVal != 0);
$mapQuery = $hasCoords ? ($latVal . ',' . $lngVal) : ($ticket['address'] ?: $ticket['place_name']);
$mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($mapQuery);

// Real QR payload matching mobile app ticket data
$qrPayload = json_encode([
    'ticket_id' => (int)$ticket['id'],
    'uid' => (int)$ticket['uid'],
    'eid' => (int)$ticket['eid'],
    'event' => $ticket['event_title'] ?? '',
    'type' => $ticket['type'] ?? '',
    'date' => $rawSelectDate,
    'guests' => $guestsBreakdown,
    'total_ticket' => (int)$ticket['total_ticket'],
    'pay_at_venue' => (float)$ticket['total_amt'],
    'status' => $ticketStatus
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>

<main style="padding: 28px 0 64px;">
    <div class="container">
        
        <!-- Top Actions Bar -->
        <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; max-width:560px; margin:0 auto 18px;">
            <a href="my-tickets" style="display:inline-flex; align-items:center; gap:6px; font-size:14px; font-weight:600; color:var(--text-muted);">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                My Bookings
            </a>

            <div style="display:flex; gap:8px;">
                <button type="button" onclick="shareTicketLink()" class="btn btn-secondary btn-sm">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                    Share
                </button>
                <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Download / Print
                </button>
            </div>
        </div>

        <?php if ($justConfirmed): ?>
        <div class="no-print" style="max-width:560px; margin:0 auto 16px; padding:12px 16px; background:var(--success-subtle); border:1px solid var(--success); border-radius:var(--radius-md); color:#065f46; font-weight:700; font-size:14px; text-align:center;">
            🎉 Booking Confirmed! Your ClubGo E-Ticket is ready below.
        </div>
        <?php endif; ?>

        <!-- Mobile-App-Style Final Ticket Card (exact mirror of finalticket.dart + TicketWidgetNew) -->
        <div class="ticket-pass-container" style="max-width:560px; margin:0 auto;">
            <div class="ticket-pass" id="printableTicket">

                <!-- Status Banner (mirrors finalticket.dart Confirmed header) -->
                <div class="ticket-pass-header" style="background:<?php echo $isCancelled ? 'linear-gradient(135deg, #991b1b 0%, #dc2626 100%)' : 'linear-gradient(135deg, #1e1b4b 0%, #4f46e5 100%)'; ?>; padding:18px 24px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:12px; font-weight:700; letter-spacing:0.6px; opacity:0.85;">TICKET #CG-<?php echo str_pad($ticket['id'], 5, '0', STR_PAD_LEFT); ?></span>
                        <span style="display:inline-flex; align-items:center; gap:6px; font-size:14px; font-weight:800; color:#fff;">
                            <span style="width:10px; height:10px; border-radius:50%; background:<?php echo $isCancelled ? '#fca5a5' : '#22c55e'; ?>; display:inline-block;"></span>
                            <?php echo $isCancelled ? 'Cancelled' : ($isCompleted ? 'Completed' : 'Confirmed'); ?>
                        </span>
                    </div>
                </div>

                <div class="ticket-pass-body" style="padding:22px 24px 26px;">

                    <!-- Top Ticket Row: Booking Timestamp (left), ClubGo Brand (center), Share/Pass badge (right) -->
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                        <div style="font-size:12px; font-weight:700; line-height:1.4; color:var(--text-secondary);">
                            <div><?php echo htmlspecialchars($createdTimeStr); ?></div>
                            <div><?php echo htmlspecialchars($createdDateStr); ?></div>
                        </div>
                        <div style="font-size:22px; font-weight:800; letter-spacing:-0.5px; color:var(--primary);">
                            <?php echo htmlspecialchars($set['webname'] ?? 'ClubGo'); ?>
                        </div>
                        <div class="no-print">
                            <button type="button" onclick="shareTicketLink()" title="Share Ticket" style="background:var(--bg-alt); border:none; width:34px; height:34px; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center; color:var(--text-main);">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- User Details Row (mirrors finalticket.dart lines 449-461) -->
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
                        <div style="font-weight:800; font-size:16px; color:var(--text-main);">
                            <?php echo htmlspecialchars($ticket['user_name'] ?: 'Guest'); ?>
                        </div>
                        <div style="text-align:right; font-size:13px; color:var(--text-secondary); line-height:1.5; word-break:break-word;">
                            <div><?php echo htmlspecialchars($ticket['user_mobile'] ?: ''); ?></div>
                            <div><?php echo htmlspecialchars($ticket['user_email'] ?: ''); ?></div>
                        </div>
                    </div>

                    <!-- Perforated Dashed Divider -->
                    <div class="ticket-pass-divider"></div>

                    <!-- Event Title, Venue & Get Direction Button (mirrors finalticket.dart lines 471-500) -->
                    <div style="margin:14px 0 18px;">
                        <h2 style="font-size:20px; font-weight:800; color:var(--text-main); margin-bottom:4px; line-height:1.3;">
                            <?php echo htmlspecialchars($ticket['event_title'] ?: 'Event'); ?>
                        </h2>
                        <div style="font-size:14px; color:var(--text-muted); margin-bottom:10px;">
                            <?php echo htmlspecialchars($ticket['place_name'] ?: ($ticket['address'] ?: 'Venue')); ?>
                        </div>
                        <?php if (!empty($mapQuery)): ?>
                        <a href="<?php echo htmlspecialchars($mapUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm no-print" style="background:#0f172a; color:#fff; border-radius:var(--radius-xs); padding:7px 14px; font-size:12px;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                            Get Direction
                        </a>
                        <?php endif; ?>
                    </div>

                    <!-- Guests Summary (mirrors finalticket.dart lines 502-538) -->
                    <div style="margin-bottom:18px;">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                            <span style="font-size:19px; font-weight:800; color:var(--text-main);"><?php echo (int)$ticket['total_ticket']; ?> Guests</span>
                            <span class="badge badge-primary"><?php echo htmlspecialchars($ticket['type'] ?: 'Entry Pass'); ?></span>
                        </div>
                        <div style="font-size:12px; font-weight:600; color:var(--text-muted); margin-bottom:2px;">Guests</div>
                        <div style="font-size:15px; font-weight:600; color:var(--text-main);">
                            <?php echo htmlspecialchars($guestsBreakdown); ?>
                        </div>
                    </div>

                    <!-- 2x2 Key Info Grid (mirrors finalticket.dart lines 540-556) -->
                    <div class="cg-ticket-info-grid">
                        <div>
                            <div style="font-size:12px; color:var(--text-muted); margin-bottom:2px;">Date</div>
                            <div style="font-size:15px; font-weight:700; color:var(--text-main);"><?php echo htmlspecialchars($formattedSelectDate); ?></div>
                        </div>
                        <div>
                            <div style="font-size:12px; color:var(--text-muted); margin-bottom:2px;">Time</div>
                            <div style="font-size:15px; font-weight:700; color:var(--text-main);"><?php echo htmlspecialchars($startTimeStr); ?></div>
                        </div>
                        <div>
                            <div style="font-size:12px; color:var(--text-muted); margin-bottom:2px;">Last Entry Time</div>
                            <div style="font-size:15px; font-weight:700; color:var(--text-main);"><?php echo htmlspecialchars($lastEntryStr); ?></div>
                        </div>
                        <div>
                            <div style="font-size:12px; color:var(--text-muted); margin-bottom:2px;">Pay At Venue</div>
                            <div style="font-size:16px; font-weight:800; color:var(--primary);">
                                <?php echo htmlspecialchars($currency) . number_format((float)$ticket['total_amt'], 2); ?>
                            </div>
                        </div>
                    </div>

                    <?php if ((float)$ticket['cou_amt'] > 0 || (float)$ticket['wall_amt'] > 0): ?>
                    <div style="padding:10px 14px; background:var(--bg-alt); border-radius:var(--radius-sm); font-size:12px; color:var(--text-secondary); display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
                        <span>Subtotal: <strong><?php echo htmlspecialchars($currency) . number_format((float)$ticket['subtotal'], 2); ?></strong></span>
                        <?php if ((float)$ticket['cou_amt'] > 0): ?>
                            <span style="color:var(--success);">Coupon: <strong>-<?php echo htmlspecialchars($currency) . number_format((float)$ticket['cou_amt'], 2); ?></strong></span>
                        <?php endif; ?>
                        <?php if ((float)$ticket['wall_amt'] > 0): ?>
                            <span style="color:#b45309;">Wallet: <strong>-<?php echo htmlspecialchars($currency) . number_format((float)$ticket['wall_amt'], 2); ?></strong></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($isCancelled && !empty($ticket['cancle_comment'])): ?>
                    <div style="padding:12px 14px; background:var(--danger-subtle); border-radius:var(--radius-sm); font-size:13px; color:var(--danger); margin-bottom:16px;">
                        <strong>Cancellation Reason:</strong> <?php echo htmlspecialchars($ticket['cancle_comment']); ?>
                    </div>
                    <?php endif; ?>

                    <!-- Perforated Dashed Divider -->
                    <div class="ticket-pass-divider"></div>

                    <!-- Real Scannable QR Code -->
                    <div class="ticket-pass-qr" style="margin-top:12px;">
                        <div id="ticketQrCode" style="background:#fff; padding:10px; border-radius:var(--radius-sm); display:inline-block;"></div>
                        <div style="font-size:11px; font-weight:700; color:var(--text-muted); margin-top:10px; letter-spacing:1px;">
                            SCAN AT CLUB ENTRANCE GATE
                        </div>
                    </div>

                    <div style="margin-top:16px; font-size:12px; color:var(--text-muted); line-height:1.6; text-align:center;">
                        Please present this E-Ticket along with a valid physical Govt Photo ID (21+) at the club entrance desk.
                    </div>
                </div>
            </div>

            <!-- Bottom Actions below Ticket Card -->
            <div class="no-print" style="display:flex; flex-wrap:wrap; gap:12px; margin-top:20px;">
                <a href="my-tickets" class="btn btn-outline" style="flex:1; min-width:140px;">My Bookings</a>
                <?php if ($isOwner && !$isCancelled && !$isCompleted): ?>
                <button type="button" class="btn btn-secondary" style="flex:1; min-width:140px; color:var(--danger); border-color:var(--danger);" onclick="openModal('cancelSingleTicketModal')">
                    Cancel Booking
                </button>
                <?php endif; ?>
                <a href="<?php echo htmlspecialchars(cg_event_url(['id' => $ticket['eid'], 'title' => $ticket['event_title'] ?? '', 'slug' => $ticket['event_slug'] ?? ''])); ?>" class="btn btn-primary" style="flex:1; min-width:160px;">Buy More Ticket</a>
            </div>
        </div>
    </div>
</main>

<?php if ($isOwner && !$isCancelled && !$isCompleted): ?>
<!-- Cancel Booking Modal (for this ticket) -->
<div class="modal-backdrop" id="cancelSingleTicketModal">
    <div class="modal-box" style="max-width:480px;">
        <div class="modal-header">
            <div class="modal-title" style="color:var(--danger);">Cancel Booking</div>
            <button type="button" class="modal-close-btn" onclick="closeModal('cancelSingleTicketModal')">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <p style="font-size:14px; font-weight:600; margin-bottom:14px;">Please select the reason for cancellation:</p>
            <div id="singleCancelErr" style="display:none; padding:10px 12px; background:var(--danger-subtle); color:var(--danger); border-radius:var(--radius-sm); font-size:13px; font-weight:600; margin-bottom:12px;"></div>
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
                foreach ($cancelReasons as $reason):
                ?>
                <label class="cg-radio-option">
                    <input type="radio" name="singleCancelRadio" value="<?php echo htmlspecialchars($reason); ?>" onchange="document.getElementById('singleCancelOtherWrap').style.display=(this.value==='Others'?'block':'none');">
                    <span><?php echo htmlspecialchars($reason); ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <div id="singleCancelOtherWrap" style="display:none; margin-top:12px;">
                <input type="text" id="singleCancelOtherText" class="form-control" placeholder="Enter reason">
            </div>
            <div style="display:flex; gap:12px; margin-top:20px;">
                <button type="button" class="btn btn-secondary" style="flex:1;" onclick="closeModal('cancelSingleTicketModal')">Cancel</button>
                <button type="button" id="singleCancelConfirmBtn" class="btn btn-primary" style="flex:1; background:var(--danger); box-shadow:none;" onclick="submitSingleCancel()">Confirm</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- QRCode.js CDN for real scannable QR code -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const qrData = <?php echo json_encode($qrPayload); ?>;
    const qrBox = document.getElementById('ticketQrCode');
    if (qrBox && typeof QRCode !== 'undefined') {
        new QRCode(qrBox, {
            text: qrData,
            width: 150,
            height: 150,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    } else if (qrBox) {
        qrBox.innerHTML = `<img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(qrData)}" alt="Ticket QR Code" width="150" height="150">`;
    }
});

function shareTicketLink() {
    const shareData = {
        title: <?php echo json_encode(($ticket['event_title'] ?: 'ClubGo') . ' - E-Ticket #' . $ticket['id']); ?>,
        text: <?php echo json_encode('My ClubGo booking for ' . ($ticket['event_title'] ?: 'Event') . ' (' . $guestsBreakdown . ')'); ?>,
        url: window.location.href
    };
    if (navigator.share) {
        navigator.share(shareData).catch(() => {});
    } else if (navigator.clipboard) {
        navigator.clipboard.writeText(window.location.href).then(() => alert('Ticket link copied to clipboard!'));
    }
}

function submitSingleCancel() {
    const errEl = document.getElementById('singleCancelErr');
    errEl.style.display = 'none';
    const checked = document.querySelector('input[name="singleCancelRadio"]:checked');
    if (!checked) {
        errEl.innerText = 'Please select a reason for cancellation.';
        errEl.style.display = 'block';
        return;
    }
    let reason = checked.value;
    if (reason === 'Others') {
        reason = (document.getElementById('singleCancelOtherText').value || '').trim();
        if (!reason) {
            errEl.innerText = 'Please enter your cancellation reason.';
            errEl.style.display = 'block';
            return;
        }
    }
    const btn = document.getElementById('singleCancelConfirmBtn');
    btn.disabled = true;
    btn.innerText = 'Cancelling...';
    fetch('auth_handler.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'cancel_ticket', tid: <?php echo (int)$ticket['id']; ?>, cancle_comment: reason })
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            window.location.reload();
        } else {
            btn.disabled = false;
            btn.innerText = 'Confirm';
            errEl.innerText = res.message || 'Could not cancel booking.';
            errEl.style.display = 'block';
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
