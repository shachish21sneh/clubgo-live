<?php 
include 'include/top.php';
include 'include/sidebar.php';

$venue_table = 'tbl_veneu';

// Page size handling
$records_per_page = isset($_GET['size']) ? (int)$_GET['size'] : 10;
$records_per_page = in_array($records_per_page, [10, 25, 50, 100]) ? $records_per_page : 10;

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// Sync event_status at most once every 5 minutes per session (avoids write locks on every page view)
if (empty($_SESSION['_cg_ev_status_sync']) || (time() - (int)$_SESSION['_cg_ev_status_sync']) > 300) {
    $event->query("UPDATE tbl_event SET event_status='Completed' WHERE event_status='Pending' AND sdate < '$today'");
    $event->query("UPDATE tbl_event SET event_status='Pending' WHERE event_status='Completed' AND sdate >= '$today'");
    $_SESSION['_cg_ev_status_sync'] = time();
}

// Date & Search Filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_filter = isset($_GET['date_filter']) ? strtolower(trim($_GET['date_filter'])) : 'all';
if (!in_array($date_filter, ['all', 'today', 'tomorrow', 'upcoming', 'past'], true)) {
    $date_filter = 'all';
}

$from_date = (isset($_GET['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_GET['from_date']))) ? trim($_GET['from_date']) : '';
$to_date   = (isset($_GET['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_GET['to_date']))) ? trim($_GET['to_date']) : '';
if ($from_date !== '' && $to_date !== '' && $from_date > $to_date) {
    $tmpDate = $from_date;
    $from_date = $to_date;
    $to_date = $tmpDate;
}

$hasDateRange = ($from_date !== '' || $to_date !== '');
if ($hasDateRange) {
    $date_filter = 'custom';
}

$where_clauses = [];
$param_parts = [];

if ($hasDateRange) {
    if ($from_date !== '' && $to_date !== '') {
        $where_clauses[] = "(tbl_event.sdate BETWEEN '" . $event->real_escape_string($from_date) . "' AND '" . $event->real_escape_string($to_date) . "')";
    } elseif ($from_date !== '') {
        $where_clauses[] = "tbl_event.sdate >= '" . $event->real_escape_string($from_date) . "'";
    } else {
        $where_clauses[] = "tbl_event.sdate <= '" . $event->real_escape_string($to_date) . "'";
    }
    if ($from_date !== '') $param_parts[] = 'from_date=' . urlencode($from_date);
    if ($to_date !== '')   $param_parts[] = 'to_date=' . urlencode($to_date);
} else {
    if ($date_filter === 'today') {
        $where_clauses[] = "tbl_event.sdate = '$today'";
        $param_parts[] = 'date_filter=today';
    } elseif ($date_filter === 'tomorrow') {
        $where_clauses[] = "tbl_event.sdate = '$tomorrow'";
        $param_parts[] = 'date_filter=tomorrow';
    } elseif ($date_filter === 'upcoming') {
        $where_clauses[] = "tbl_event.sdate >= '$today'";
        $param_parts[] = 'date_filter=upcoming';
    } elseif ($date_filter === 'past') {
        $where_clauses[] = "tbl_event.sdate < '$today'";
        $param_parts[] = 'date_filter=past';
    }
}

if ($search !== '') {
    $search_escaped = $event->real_escape_string($search);
    $where_clauses[] = "(tbl_event.title LIKE '%$search_escaped%' 
                            OR tbl_event.id = '" . (int)$search . "' 
                            OR tbl_event.event_status LIKE '%$search_escaped%' 
                            OR tbl_event.sdate LIKE '%$search_escaped%'
                            OR {$venue_table}.loc_title LIKE '%$search_escaped%')";
    $param_parts[] = 'search=' . urlencode($search);
}

$search_condition = !empty($where_clauses) ? ('WHERE ' . implode(' AND ', $where_clauses)) : '';
$filter_params = !empty($param_parts) ? ('&' . implode('&', $param_parts)) : '';
$isFiltered = ($search !== '' || $date_filter !== 'all' || $hasDateRange);

// Single fast query for quick-tab counts
$evCounts = $event->query("SELECT
    COUNT(id) AS cnt_all,
    SUM(CASE WHEN sdate = '$today' THEN 1 ELSE 0 END) AS cnt_today,
    SUM(CASE WHEN sdate = '$tomorrow' THEN 1 ELSE 0 END) AS cnt_tomorrow,
    SUM(CASE WHEN sdate >= '$today' THEN 1 ELSE 0 END) AS cnt_upcoming,
    SUM(CASE WHEN sdate < '$today' THEN 1 ELSE 0 END) AS cnt_past
    FROM tbl_event")->fetch_assoc();

// Helper for quick tab URLs (preserves search + page size, resets page to 1 and clears custom date range)
$evTabBase = '?page=1&size=' . $records_per_page . ($search !== '' ? '&search=' . urlencode($search) : '');

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $records_per_page;

// Fast total count (skip JOIN when no text search active)
if ($search === '') {
    $total_row = $event->query("SELECT COUNT(tbl_event.id) as total FROM tbl_event $search_condition")->fetch_assoc();
} else {
    $total_row = $event->query("SELECT COUNT(tbl_event.id) as total FROM tbl_event LEFT JOIN {$venue_table} ON tbl_event.loc_id = {$venue_table}.loc_id $search_condition")->fetch_assoc();
}
$total_records = isset($total_row['total']) ? (int)$total_row['total'] : 0;
$total_pages = ($total_records > 0) ? ceil($total_records / $records_per_page) : 0;

// Main query: order by Priority ASC (1 at top, 2 second...) and select ONLY rendered columns
$main_query = "SELECT tbl_event.id, tbl_event.priority, tbl_event.title, tbl_event.img, tbl_event.sdate, tbl_event.stime, tbl_event.etime, tbl_event.status, tbl_event.event_status, tbl_event.non_booking, {$venue_table}.loc_title as venue_name 
               FROM tbl_event 
               LEFT JOIN {$venue_table} ON tbl_event.loc_id = {$venue_table}.loc_id 
               $search_condition 
               ORDER BY CASE WHEN tbl_event.priority > 0 THEN 0 ELSE 1 END ASC, tbl_event.priority ASC, tbl_event.updated_at DESC, tbl_event.id DESC 
               LIMIT " . (int)$records_per_page . " OFFSET " . (int)$offset;

$city = $event->query($main_query);
$evRows = [];
$evIds = [];
if ($city && $city->num_rows > 0) {
    while ($r = $city->fetch_assoc()) {
        $evRows[] = $r;
        $evIds[] = (int)$r['id'];
    }
}
$evTierCounts = [];
if (!empty($evIds)) {
    $idList = implode(',', $evIds);
    $tcRes = $event->query("SELECT eid, COUNT(id) AS cnt FROM tbl_type_price WHERE eid IN ($idList) AND status = 1 GROUP BY eid");
    if ($tcRes) {
        while ($tcr = $tcRes->fetch_assoc()) {
            $evTierCounts[(int)$tcr['eid']] = (int)$tcr['cnt'];
        }
    }
}
$i = $offset;
?>

<div class="content-body">
    <!-- row -->
    <div class="container-fluid">
        <div class="form-head mb-4 d-flex flex-wrap align-items-center">
            <div class="me-auto">
                <h2 class="font-w600 mb-0">Event Management</h2>
            </div>	
        </div>
        
        <div class="row">
            <div class="col-xl-12 col-lg-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="card-title">Event List</h4>
                        <!-- Search Box -->
                        <div class="d-flex me-2">
                            <input type="hidden" id="pageSize" value="<?php echo (int)$records_per_page; ?>">
                            <input type="hidden" id="activeDateFilter" value="<?php echo htmlspecialchars($date_filter); ?>">
                            <input type="text" id="searchBox" class="form-control me-2" 
                                placeholder="Search by event name, ID, status, venue..." 
                                value="<?php echo htmlspecialchars($search); ?>" 
                                style="width: 290px;">

                            <!-- Search A Tag -->
                            <a href="javascript:void(0);" class="btn btn-primary btn-sm" onclick="doSearch()">
                                <i class="fa fa-search"></i> Search
                            </a>

                            <!-- Clear A Tag -->
                            <?php if ($isFiltered) { ?>
                                <a href="?size=<?php echo $records_per_page; ?>" class="btn btn-secondary btn-sm ms-2">
                                    <i class="fa fa-times"></i> Reset
                                </a>
                            <?php } ?>
                        </div>

                        <script>
                        function buildEventFilterUrl(overrideFilter) {
                            let search = document.getElementById("searchBox").value.trim();
                            let size   = document.getElementById("pageSize").value;
                            let dfEl   = document.getElementById("dateFilterSelect");
                            let fromEl = document.getElementById("fromDate");
                            let toEl   = document.getElementById("toDate");

                            let df    = (overrideFilter !== undefined) ? overrideFilter : (dfEl ? dfEl.value : "all");
                            let fromD = (overrideFilter !== undefined) ? "" : (fromEl ? fromEl.value.trim() : "");
                            let toD   = (overrideFilter !== undefined) ? "" : (toEl ? toEl.value.trim() : "");

                            let url = "?page=1&size=" + encodeURIComponent(size);
                            if (fromD !== "" || toD !== "") {
                                if (fromD !== "") url += "&from_date=" + encodeURIComponent(fromD);
                                if (toD !== "")   url += "&to_date=" + encodeURIComponent(toD);
                            } else if (df && df !== "all" && df !== "custom") {
                                url += "&date_filter=" + encodeURIComponent(df);
                            }
                            if (search !== "") {
                                url += "&search=" + encodeURIComponent(search);
                            }
                            return url;
                        }

                        function doSearch() {
                            window.location.href = buildEventFilterUrl();
                        }

                        function onEventDateFilterChange(val) {
                            window.location.href = buildEventFilterUrl(val);
                        }

                        document.getElementById("searchBox").addEventListener("keypress", function(e) {
                            if (e.key === "Enter") {
                                e.preventDefault();
                                doSearch();
                            }
                        });
                        </script>

                    </div>
                    
                    <div class="card-body">
                        <!-- Event Date Dropdown + Custom From/To Date Range (Single Row) -->
                        <div class="adm-filter-bar">
                            <div class="adm-date-range">
                                <label class="adm-range-lbl" for="dateFilterSelect"><i class="fas fa-calendar-alt me-1"></i>Filter</label>
                                <select id="dateFilterSelect" class="adm-city-select" onchange="onEventDateFilterChange(this.value)" aria-label="Filter events by date">
                                    <?php if ($hasDateRange): ?>
                                    <option value="custom" selected disabled>Custom Date Range</option>
                                    <?php endif; ?>
                                    <option value="all" <?php echo ($date_filter === 'all') ? 'selected' : ''; ?>>All Events (<?php echo (int)($evCounts['cnt_all'] ?? 0); ?>)</option>
                                    <option value="today" <?php echo ($date_filter === 'today') ? 'selected' : ''; ?>>Today (<?php echo (int)($evCounts['cnt_today'] ?? 0); ?>)</option>
                                    <option value="tomorrow" <?php echo ($date_filter === 'tomorrow') ? 'selected' : ''; ?>>Tomorrow (<?php echo (int)($evCounts['cnt_tomorrow'] ?? 0); ?>)</option>
                                    <option value="upcoming" <?php echo ($date_filter === 'upcoming') ? 'selected' : ''; ?>>Upcoming (<?php echo (int)($evCounts['cnt_upcoming'] ?? 0); ?>)</option>
                                    <option value="past" <?php echo ($date_filter === 'past') ? 'selected' : ''; ?>>Past (<?php echo (int)($evCounts['cnt_past'] ?? 0); ?>)</option>
                                </select>
                            </div>

                            <form method="GET" class="adm-date-range">
                                <input type="hidden" name="page" value="1">
                                <input type="hidden" name="size" value="<?php echo (int)$records_per_page; ?>">
                                <?php if ($search !== ''): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                <?php endif; ?>
                                <label class="adm-range-lbl" for="fromDate">From</label>
                                <input type="date" id="fromDate" name="from_date" class="adm-date-input" value="<?php echo htmlspecialchars($from_date); ?>">
                                <label class="adm-range-lbl" for="toDate">To</label>
                                <input type="date" id="toDate" name="to_date" class="adm-date-input" value="<?php echo htmlspecialchars($to_date); ?>">
                                <button type="submit" class="btn btn-primary btn-sm adm-filter-apply">
                                    <i class="fas fa-filter"></i> Apply
                                </button>
                                <?php if ($hasDateRange || $date_filter !== 'all'): ?>
                                <a href="<?php echo $evTabBase; ?>" class="btn btn-outline-secondary btn-sm adm-filter-clear" title="Clear date filter">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                            </form>
                        </div>

                        <!-- Records Info -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="dataTables_info">
                                <?php
                                if ($total_records > 0) {
                                    echo "Showing " . ($offset + 1) . " to " . min($offset + $records_per_page, $total_records) . " of " . $total_records . " entries";
                                } else {
                                    echo "Showing 0 to 0 of 0 entries";
                                }
                                if ($isFiltered) echo " (filtered)";
                                ?>
                            </div>
                            <div class="dataTables_length">
                                <label>Show 
                                    <form method="GET" class="d-inline">
                                        <?php if ($search !== ''): ?>
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <?php endif; ?>
                                        <?php if ($hasDateRange): ?>
                                            <?php if ($from_date !== ''): ?><input type="hidden" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>"><?php endif; ?>
                                            <?php if ($to_date !== ''): ?><input type="hidden" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>"><?php endif; ?>
                                        <?php elseif ($date_filter !== 'all'): ?>
                                        <input type="hidden" name="date_filter" value="<?php echo htmlspecialchars($date_filter); ?>">
                                        <?php endif; ?>
                                        <input type="hidden" name="page" value="1">
                                        <select name="size" onchange="this.form.submit()" class="form-select d-inline" style="width: auto;">
                                            <option value="10" <?php echo $records_per_page == 10 ? 'selected' : ''; ?>>10</option>
                                            <option value="25" <?php echo $records_per_page == 25 ? 'selected' : ''; ?>>25</option>
                                            <option value="50" <?php echo $records_per_page == 50 ? 'selected' : ''; ?>>50</option>
                                            <option value="100" <?php echo $records_per_page == 100 ? 'selected' : ''; ?>>100</option>
                                        </select>
                                    </form> entries
                                </label>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th class="adm-col-tight">#</th>
                                        <th class="adm-col-tight">Priority</th>
                                        <th>Event</th>
                                        <th>Venue</th>
                                        <th class="adm-nowrap">Date</th>
                                        <th class="adm-nowrap">Time</th>
                                        <th class="adm-col-tight">Publish</th>
                                        <th class="adm-col-tight">Status</th>
                                        <th class="adm-col-tight">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if (!empty($evRows)) {
                                        foreach($evRows as $row) {
                                            $i++;
                                            $evDateFmt = !empty($row['sdate']) ? date('d M Y', strtotime($row['sdate'])) : '—';
                                            $evTimeFmt = date('g:i A', strtotime($row['stime'])) . ' – ' . date('g:i A', strtotime($row['etime']));
                                            $evStatus = trim((string)($row['event_status'] ?? 'Pending'));
                                            $isEvDone = (strcasecmp($evStatus, 'Completed') === 0);
                                            $tierCnt = (int)($evTierCounts[(int)$row['id']] ?? 0);
                                            $isRsvpEv = strtoupper(trim((string)($row['non_booking'] ?? ''))) === 'TRUE';
                                    ?>
                                    <tr>
                                        <td class="adm-col-tight"><?php echo $i; ?></td>
                                        <td class="adm-col-tight">
                                            <div class="adm-priority-wrap">
                                                <input type="number" min="1" class="adm-priority-input" value="<?php echo (int)($row['priority'] ?? 0); ?>" data-id="<?php echo (int)$row['id']; ?>" title="Enter priority number (1 = top)" aria-label="Priority for event <?php echo (int)$row['id']; ?>">
                                                <button type="button" class="btn btn-primary btn-xs sharp adm-priority-save" data-id="<?php echo (int)$row['id']; ?>" title="Update Priority"><i class="fa fa-check"></i></button>
                                            </div>
                                        </td>
                                        <td class="adm-col-title">
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if (!empty($row['img'])): ?>
                                                <img src="<?php echo htmlspecialchars($row['img']); ?>" alt="" class="cg-list-thumb" loading="lazy">
                                                <?php endif; ?>
                                                <div style="min-width:0;">
                                                    <div class="adm-clamp-2 fw-semibold" title="<?php echo htmlspecialchars($row['title']); ?>"><?php echo htmlspecialchars($row['title']); ?></div>
                                                    <div class="mt-1 d-flex flex-wrap align-items-center gap-1">
                                                        <?php if ($isRsvpEv): ?>
                                                            <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size:10px;">RSVP</span>
                                                        <?php else: ?>
                                                            <a href="list_type.php?eid=<?php echo (int)$row['id']; ?>" class="badge <?php echo $tierCnt > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle'; ?>" style="font-size:10px; text-decoration:none;" title="View ticket tiers">
                                                                <i class="fas fa-tags me-1"></i><?php echo $tierCnt; ?> <?php echo $tierCnt === 1 ? 'Tier' : 'Tiers'; ?>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="adm-col-venue">
                                            <div class="adm-clamp-2" title="<?php echo htmlspecialchars($row['venue_name'] ?? ''); ?>"><?php echo htmlspecialchars($row['venue_name'] ?? '—'); ?></div>
                                        </td>
                                        <td class="adm-nowrap"><?php echo htmlspecialchars($evDateFmt); ?></td>
                                        <td class="adm-nowrap" style="font-size:12px;"><?php echo htmlspecialchars($evTimeFmt); ?></td>
                                        <td class="adm-col-tight">
                                        <?php if($row['status'] == 1) { ?>
                                            <a href="javascript:void(0)" class="adm-icon-badge adm-badge-pub drop" data-id="<?php echo (int)$row['id'];?>" data-status="0" data-type="update_status" coll-type="event" title="Published — Click to Unpublish" data-tip="Published (Click to Unpublish)"><i class="fa fa-check"></i></a>
                                        <?php } else { ?>
                                            <a href="javascript:void(0)" class="adm-icon-badge adm-badge-unpub drop" data-id="<?php echo (int)$row['id'];?>" data-status="1" data-type="update_status" coll-type="event" title="Unpublished — Click to Publish" data-tip="Unpublished (Click to Publish)"><i class="fa fa-eye-slash"></i></a>
                                        <?php } ?>
                                        </td>
                                        <td class="adm-col-tight">
                                        <?php if ($isEvDone) { ?>
                                            <span class="adm-icon-badge adm-badge-done" title="Completed" data-tip="Completed"><i class="fa fa-check-double"></i></span>
                                        <?php } else { ?>
                                            <span class="adm-icon-badge adm-badge-pending" title="<?php echo htmlspecialchars($evStatus); ?>" data-tip="<?php echo htmlspecialchars($evStatus); ?>"><i class="fa fa-clock"></i></span>
                                        <?php } ?>
                                        </td>
                                        <td class="adm-col-tight">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="add_events.php?id=<?php echo (int)$row['id'];?>" class="btn btn-primary shadow btn-xs sharp" title="Edit Event">
                                                    <i class="fa fa-pencil"></i>
                                                </a>
                                                <a href="add_type.php?eid=<?php echo (int)$row['id'];?>" class="btn btn-success shadow btn-xs sharp" title="Add Ticket Price Tier">
                                                    <i class="fa fa-plus"></i>
                                                </a>
                                                <a href="list_tickets.php?id=<?php echo (int)$row['id'];?>" class="btn btn-info shadow btn-xs sharp" title="Show Bookings">
                                                    <i class="fa fa-ticket"></i>
                                                </a>
                                                <a href="javascript:void(0)" data-id="<?php echo (int)$row['id'];?>" class="btn btn-danger shadow btn-xs sharp del" data-type="event_delete" title="Delete Event">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                        $no_results_message = $isFiltered ? 'No events found matching the selected filter.' : 'No events found.';
                                        echo '<tr><td colspan="9" class="text-center py-4">' . htmlspecialchars($no_results_message) . '</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1) { ?>
                        <nav aria-label="Event pagination">
                            <ul class="pagination justify-content-center mt-4">
                                <!-- Previous Button -->
                                <?php if ($page > 1) { ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&size=<?php echo $records_per_page; ?><?php echo $filter_params; ?>">
                                        Previous
                                    </a>
                                </li>
                                <?php } ?>
                                
                                <!-- Page Numbers -->
                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                
                                if ($start_page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="?page=1&size=' . $records_per_page . $filter_params . '">1</a></li>';
                                    if ($start_page > 2) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                }
                                
                                for ($p = $start_page; $p <= $end_page; $p++) {
                                    $active = ($p == $page) ? 'active' : '';
                                    echo '<li class="page-item ' . $active . '">';
                                    echo '<a class="page-link" href="?page=' . $p . '&size=' . $records_per_page . $filter_params . '">' . $p . '</a>';
                                    echo '</li>';
                                }
                                
                                if ($end_page < $total_pages) {
                                    if ($end_page < $total_pages - 1) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                    echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '&size=' . $records_per_page . $filter_params . '">' . $total_pages . '</a></li>';
                                }
                                ?>
                                
                                <!-- Next Button -->
                                <?php if ($page < $total_pages) { ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&size=<?php echo $records_per_page; ?><?php echo $filter_params; ?>">
                                        Next
                                    </a>
                                </li>
                                <?php } ?>
                            </ul>
                        </nav>
                        
                        <!-- Page Info -->
                        <div class="text-center mt-2">
                            <small class="text-muted">
                                Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                            </small>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'include/footer.php';?>

</body>
</html>
