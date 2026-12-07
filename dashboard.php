<?php 
include 'include/top.php';
include 'include/sidebar.php';

$currency = $set['currency'] ?? '₹';
$today = date('Y-m-d');

// 1. Batched lightweight counts (single round-trip)
$statsRow = $event->query("SELECT
    (SELECT COUNT(id) FROM tbl_cat) AS total_cat,
    (SELECT COUNT(id) FROM tbl_event) AS total_event,
    (SELECT COUNT(id) FROM tbl_event WHERE status=1) AS active_event,
    (SELECT COUNT(loc_id) FROM tbl_veneu) AS total_venue,
    (SELECT COUNT(loc_id) FROM tbl_veneu WHERE loc_status='A') AS active_venue,
    (SELECT COUNT(id) FROM tbl_type_price) AS total_tiers,
    (SELECT COUNT(id) FROM tbl_page) AS total_page,
    (SELECT COUNT(id) FROM faq_cat) AS total_fcat,
    (SELECT COUNT(id) FROM tbl_faq) AS total_faq,
    (SELECT COUNT(id) FROM tbl_gallery) AS total_gallery,
    (SELECT COUNT(id) FROM tbl_venue_gallery) AS total_vgallery,
    (SELECT COUNT(id) FROM tbl_coupon) AS total_coupon
")->fetch_assoc();

// 2. Indexed Ticket & Revenue Breakdown (uses idx_ticket_type_amt)
$ticketBreakdown = ['Booked' => 0, 'Completed' => 0, 'Cancelled' => 0];
$revenueByStatus = ['Booked' => 0.0, 'Completed' => 0.0, 'Cancelled' => 0.0];
$tbRes = $event->query("SELECT ticket_type, COUNT(id) AS cnt, COALESCE(SUM(total_amt), 0) AS amt FROM tbl_ticket GROUP BY ticket_type");
if ($tbRes) {
    while ($tr = $tbRes->fetch_assoc()) {
        $k = $tr['ticket_type'] ?: 'Booked';
        $ticketBreakdown[$k] = (int)$tr['cnt'];
        $revenueByStatus[$k] = (float)$tr['amt'];
    }
}
$totalBookings = array_sum($ticketBreakdown);
$completedTickets = (int)($ticketBreakdown['Completed'] ?? 0);
$bookedTickets = (int)($ticketBreakdown['Booked'] ?? 0);
$cancelledTickets = (int)($ticketBreakdown['Cancelled'] ?? 0);
$completedRevenue = (float)($revenueByStatus['Completed'] ?? 0);
$activeRevenue = (float)($revenueByStatus['Completed'] ?? 0) + (float)($revenueByStatus['Booked'] ?? 0);

// 3. Cached 95k+ user count (60s session TTL)
if (!isset($_SESSION['_cg_user_cnt']) || !isset($_SESSION['_cg_user_cnt_ts']) || (time() - (int)$_SESSION['_cg_user_cnt_ts']) > 60) {
    $_SESSION['_cg_user_cnt'] = (int)$event->query("SELECT COUNT(id) FROM tbl_user")->fetch_row()[0];
    $_SESSION['_cg_user_cnt_ts'] = time();
}
$totalUsers = (int)$_SESSION['_cg_user_cnt'];

// 4. Recent 6 Bookings (fast indexed PK DESC + PK joins)
$recentBookings = [];
$rbRes = $event->query("SELECT t.id, t.total_ticket, t.total_amt, t.ticket_type, t.select_date,
        u.name AS user_name, e.title AS event_title, e.sdate AS event_date
    FROM tbl_ticket t
    LEFT JOIN tbl_user u ON t.uid = u.id
    LEFT JOIN tbl_event e ON t.eid = e.id
    ORDER BY t.id DESC LIMIT 6");
if ($rbRes) {
    while ($rb = $rbRes->fetch_assoc()) {
        $recentBookings[] = $rb;
    }
}

// 5. Latest 5 Events (lean column selection)
$recentEvents = [];
$reRes = $event->query("SELECT e.id, e.title, e.sdate, e.status, v.loc_title AS venue_name
    FROM tbl_event e
    LEFT JOIN tbl_veneu v ON e.loc_id = v.loc_id
    ORDER BY e.id DESC LIMIT 5");
if ($reRes) {
    while ($re = $reRes->fetch_assoc()) {
        $recentEvents[] = $re;
    }
}

$pctBooked = $totalBookings > 0 ? round(($bookedTickets / $totalBookings) * 100) : 0;
$pctCompleted = $totalBookings > 0 ? round(($completedTickets / $totalBookings) * 100) : 0;
$pctCancelled = $totalBookings > 0 ? round(($cancelledTickets / $totalBookings) * 100) : 0;
?>
        <div class="content-body">
            <div class="container-fluid">

                <!-- Top Header Bar with Quick Actions -->
                <div class="form-head flex-wrap">
                    <div>
                        <h2 class="font-w600 mb-0">Dashboard Overview</h2>
                        <small style="color:#64748b; font-size:12.5px;"><?php echo date('l, d F Y'); ?> &bull; Real-time platform metrics</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="add_events.php" class="btn btn-primary btn-sm adm-add-btn"><i class="fa fa-plus"></i> Add Event</a>
                        <a href="add_venue.php" class="btn btn-outline-primary btn-sm adm-add-btn"><i class="fa fa-plus"></i> Add Venue</a>
                        <a href="bookingList.php" class="btn btn-outline-secondary btn-sm adm-add-btn"><i class="fa fa-ticket"></i> Bookings</a>
                    </div>
                </div>

                <!-- Row 1: 4 Primary Executive KPI Cards -->
                <div class="row g-3 mb-3">
                    <div class="col-xl-3 col-sm-6">
                        <a href="userlist.php" class="dash-kpi-card">
                            <div>
                                <div class="dash-kpi-label">Total Users</div>
                                <div class="dash-kpi-value"><?php echo number_format($totalUsers); ?></div>
                                <div class="dash-kpi-sub">Registered app &amp; web members</div>
                            </div>
                            <div class="dash-kpi-icon dash-ic-emerald"><i class="fa fa-users"></i></div>
                        </a>
                    </div>

                    <div class="col-xl-3 col-sm-6">
                        <a href="list_events.php" class="dash-kpi-card">
                            <div>
                                <div class="dash-kpi-label">Total Events</div>
                                <div class="dash-kpi-value"><?php echo number_format((int)($statsRow['total_event'] ?? 0)); ?></div>
                                <div class="dash-kpi-sub"><?php echo (int)($statsRow['active_event'] ?? 0); ?> published live</div>
                            </div>
                            <div class="dash-kpi-icon dash-ic-indigo"><i class="fa fa-calendar-alt"></i></div>
                        </a>
                    </div>

                    <div class="col-xl-3 col-sm-6">
                        <a href="bookingList.php" class="dash-kpi-card">
                            <div>
                                <div class="dash-kpi-label">Total Bookings</div>
                                <div class="dash-kpi-value"><?php echo number_format($totalBookings); ?></div>
                                <div class="dash-kpi-sub"><?php echo $bookedTickets; ?> booked &bull; <?php echo $completedTickets; ?> completed</div>
                            </div>
                            <div class="dash-kpi-icon dash-ic-sky"><i class="fa fa-ticket"></i></div>
                        </a>
                    </div>

                    <div class="col-xl-3 col-sm-6">
                        <a href="bookingList.php" class="dash-kpi-card">
                            <div>
                                <div class="dash-kpi-label">Total Sales</div>
                                <div class="dash-kpi-value"><?php echo htmlspecialchars($currency) . number_format($activeRevenue, 0); ?></div>
                                <div class="dash-kpi-sub">Completed: <?php echo htmlspecialchars($currency) . number_format($completedRevenue, 0); ?></div>
                            </div>
                            <div class="dash-kpi-icon dash-ic-amber"><i class="fa fa-wallet"></i></div>
                        </a>
                    </div>
                </div>

                <!-- Row 2: 6 Secondary Module Quick-Stats -->
                <div class="row g-3 mb-3">
                    <div class="col-xl-2 col-md-4 col-6">
                        <a href="list_venue.php" class="dash-mini-card">
                            <div class="dash-mini-icon dash-ic-violet"><i class="fa fa-map-marker-alt"></i></div>
                            <div>
                                <div class="dash-mini-val"><?php echo (int)($statsRow['total_venue'] ?? 0); ?></div>
                                <div class="dash-mini-lbl">Venues (<?php echo (int)($statsRow['active_venue'] ?? 0); ?> live)</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <a href="list_category.php" class="dash-mini-card">
                            <div class="dash-mini-icon dash-ic-amber"><i class="fa fa-layer-group"></i></div>
                            <div>
                                <div class="dash-mini-val"><?php echo (int)($statsRow['total_cat'] ?? 0); ?></div>
                                <div class="dash-mini-lbl">Categories</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <a href="list_type.php" class="dash-mini-card">
                            <div class="dash-mini-icon dash-ic-indigo"><i class="fa fa-tags"></i></div>
                            <div>
                                <div class="dash-mini-val"><?php echo (int)($statsRow['total_tiers'] ?? 0); ?></div>
                                <div class="dash-mini-lbl">Ticket Tiers</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <a href="list_ccode.php" class="dash-mini-card">
                            <div class="dash-mini-icon dash-ic-rose"><i class="fa fa-gift"></i></div>
                            <div>
                                <div class="dash-mini-val"><?php echo (int)($statsRow['total_coupon'] ?? 0); ?></div>
                                <div class="dash-mini-lbl">Offers / Coupons</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <a href="list_gallery.php" class="dash-mini-card">
                            <div class="dash-mini-icon dash-ic-sky"><i class="fa fa-images"></i></div>
                            <div>
                                <div class="dash-mini-val"><?php echo (int)($statsRow['total_gallery'] ?? 0) + (int)($statsRow['total_vgallery'] ?? 0); ?></div>
                                <div class="dash-mini-lbl">Gallery Photos</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <a href="list_faq.php" class="dash-mini-card">
                            <div class="dash-mini-icon dash-ic-emerald"><i class="fa fa-question-circle"></i></div>
                            <div>
                                <div class="dash-mini-val"><?php echo (int)($statsRow['total_faq'] ?? 0); ?> / <?php echo (int)($statsRow['total_page'] ?? 0); ?></div>
                                <div class="dash-mini-lbl">FAQs / Pages</div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Row 3: Live Recent Bookings + Booking Status & Latest Events -->
                <div class="row g-3">
                    <!-- Recent Bookings Table -->
                    <div class="col-xl-7 col-lg-12">
                        <div class="card h-100 mb-0">
                            <div class="card-header">
                                <h4 class="card-title">Recent Bookings</h4>
                                <a href="bookingList.php" class="btn btn-outline-primary btn-sm adm-add-btn">View All <i class="fa fa-arrow-right"></i></a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th class="adm-col-tight">ID</th>
                                                <th>Guest</th>
                                                <th>Event</th>
                                                <th class="adm-col-tight">Qty</th>
                                                <th class="adm-nowrap">Amount</th>
                                                <th class="adm-col-tight">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($recentBookings)): ?>
                                                <?php foreach ($recentBookings as $rb):
                                                    $bStatus = trim((string)($rb['ticket_type'] ?? 'Booked'));
                                                    if ($bStatus === 'Cancelled') {
                                                        $bCls = 'adm-badge-cancel'; $bIc = 'fa-times-circle';
                                                    } elseif ($bStatus === 'Completed') {
                                                        $bCls = 'adm-badge-done'; $bIc = 'fa-check-double';
                                                    } else {
                                                        $bCls = 'adm-badge-pending'; $bIc = 'fa-clock';
                                                    }
                                                ?>
                                                <tr>
                                                    <td class="adm-col-tight">#<?php echo (int)$rb['id']; ?></td>
                                                    <td><?php echo htmlspecialchars($rb['user_name'] ?: 'Guest'); ?></td>
                                                    <td>
                                                        <div class="adm-clamp-2" style="max-width:210px;" title="<?php echo htmlspecialchars($rb['event_title'] ?? ''); ?>">
                                                            <?php echo htmlspecialchars($rb['event_title'] ?: '—'); ?>
                                                        </div>
                                                    </td>
                                                    <td class="adm-col-tight"><span class="badge badge-info"><?php echo (int)$rb['total_ticket']; ?></span></td>
                                                    <td class="adm-nowrap"><strong><?php echo htmlspecialchars($currency) . number_format((float)$rb['total_amt'], 0); ?></strong></td>
                                                    <td class="adm-col-tight">
                                                        <span class="adm-icon-badge <?php echo $bCls; ?>" title="<?php echo htmlspecialchars($bStatus); ?>" data-tip="<?php echo htmlspecialchars($bStatus); ?>">
                                                            <i class="fa <?php echo $bIc; ?>"></i>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr><td colspan="6" class="text-center py-4 text-muted">No bookings yet.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Booking Status Breakdown + Latest Events -->
                    <div class="col-xl-5 col-lg-12 d-flex flex-column gap-3">
                        <!-- Booking Status Overview -->
                        <div class="card mb-0">
                            <div class="card-header">
                                <h4 class="card-title">Booking Status Breakdown</h4>
                                <span style="font-size:12px; font-weight:700; color:#64748b;"><?php echo number_format($totalBookings); ?> Total</span>
                            </div>
                            <div class="card-body">
                                <div class="dash-prog-row">
                                    <div class="dash-prog-head">
                                        <span><i class="fa fa-clock text-primary me-1"></i> Booked / Upcoming</span>
                                        <span><?php echo $bookedTickets; ?> (<?php echo $pctBooked; ?>%)</span>
                                    </div>
                                    <div class="dash-prog-track">
                                        <div class="dash-prog-fill" style="width:<?php echo $pctBooked; ?>%; background:#2563eb;"></div>
                                    </div>
                                </div>
                                <div class="dash-prog-row">
                                    <div class="dash-prog-head">
                                        <span><i class="fa fa-check-double me-1" style="color:#0d9488;"></i> Completed</span>
                                        <span><?php echo $completedTickets; ?> (<?php echo $pctCompleted; ?>%)</span>
                                    </div>
                                    <div class="dash-prog-track">
                                        <div class="dash-prog-fill" style="width:<?php echo $pctCompleted; ?>%; background:#0d9488;"></div>
                                    </div>
                                </div>
                                <div class="dash-prog-row">
                                    <div class="dash-prog-head">
                                        <span><i class="fa fa-times-circle text-danger me-1"></i> Cancelled</span>
                                        <span><?php echo $cancelledTickets; ?> (<?php echo $pctCancelled; ?>%)</span>
                                    </div>
                                    <div class="dash-prog-track">
                                        <div class="dash-prog-fill" style="width:<?php echo $pctCancelled; ?>%; background:#ef4444;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Latest Events -->
                        <div class="card mb-0 flex-grow-1">
                            <div class="card-header">
                                <h4 class="card-title">Latest Events</h4>
                                <a href="list_events.php" class="btn btn-outline-primary btn-sm adm-add-btn">Manage <i class="fa fa-arrow-right"></i></a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recentEvents)): ?>
                                    <?php foreach ($recentEvents as $re): ?>
                                    <div class="dash-event-item">
                                        <div style="min-width:0; flex:1;">
                                            <div style="font-weight:600; font-size:13px; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?php echo htmlspecialchars($re['title']); ?>">
                                                <?php echo htmlspecialchars($re['title']); ?>
                                            </div>
                                            <div style="font-size:11.5px; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                <?php echo htmlspecialchars($re['venue_name'] ?: 'Venue TBA'); ?> &bull; <?php echo !empty($re['sdate']) ? date('d M Y', strtotime($re['sdate'])) : '—'; ?>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <?php if ((int)$re['status'] === 1): ?>
                                                <span class="adm-icon-badge adm-badge-pub" title="Published" data-tip="Published"><i class="fa fa-check"></i></span>
                                            <?php else: ?>
                                                <span class="adm-icon-badge adm-badge-unpub" title="Unpublished" data-tip="Unpublished"><i class="fa fa-eye-slash"></i></span>
                                            <?php endif; ?>
                                            <a href="add_events.php?id=<?php echo (int)$re['id']; ?>" class="btn btn-primary shadow btn-xs sharp" title="Edit Event"><i class="fa fa-pencil"></i></a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted" style="font-size:13px;">No events created yet.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
	</div>

   <?php include 'include/footer.php';?>
</body>
</html>
