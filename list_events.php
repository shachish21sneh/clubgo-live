<?php 
include 'include/top.php';
include 'include/sidebar.php';

$venue_table = 'tbl_veneu';

// Page size handling
$records_per_page = isset($_GET['size']) ? (int)$_GET['size'] : 10;
$records_per_page = in_array($records_per_page, [10, 25, 50, 100]) ? $records_per_page : 10;

$today = date('Y-m-d');

// Sync event_status at most once every 5 minutes per session (avoids write locks on every page view)
if (empty($_SESSION['_cg_ev_status_sync']) || (time() - (int)$_SESSION['_cg_ev_status_sync']) > 300) {
    $event->query("UPDATE tbl_event SET event_status='Completed' WHERE event_status='Pending' AND sdate < '$today'");
    $event->query("UPDATE tbl_event SET event_status='Pending' WHERE event_status='Completed' AND sdate >= '$today'");
    $_SESSION['_cg_ev_status_sync'] = time();
}

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clauses = [];
$search_params = '';

if ($search !== '') {
    $search_escaped = $event->real_escape_string($search);
    $where_clauses[] = "(tbl_event.title LIKE '%$search_escaped%' 
                            OR tbl_event.id = '" . (int)$search . "' 
                            OR tbl_event.event_status LIKE '%$search_escaped%' 
                            OR tbl_event.sdate LIKE '%$search_escaped%'
                            OR {$venue_table}.loc_title LIKE '%$search_escaped%')";
    $search_params = '&search=' . urlencode($search);
}

$search_condition = !empty($where_clauses) ? ('WHERE ' . implode(' AND ', $where_clauses)) : '';

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $records_per_page;

// Fast total count (skip JOIN when no search active)
if ($search === '') {
    $total_row = $event->query("SELECT COUNT(id) as total FROM tbl_event")->fetch_assoc();
} else {
    $total_row = $event->query("SELECT COUNT(tbl_event.id) as total FROM tbl_event LEFT JOIN {$venue_table} ON tbl_event.loc_id = {$venue_table}.loc_id $search_condition")->fetch_assoc();
}
$total_records = isset($total_row['total']) ? (int)$total_row['total'] : 0;
$total_pages = ($total_records > 0) ? ceil($total_records / $records_per_page) : 0;

// Main query: order by Priority ASC (1 at top, 2 second...) and select ONLY rendered columns
$main_query = "SELECT tbl_event.id, tbl_event.priority, tbl_event.title, tbl_event.sdate, tbl_event.stime, tbl_event.etime, tbl_event.status, tbl_event.event_status, {$venue_table}.loc_title as venue_name 
               FROM tbl_event 
               LEFT JOIN {$venue_table} ON tbl_event.loc_id = {$venue_table}.loc_id 
               $search_condition 
               ORDER BY CASE WHEN tbl_event.priority > 0 THEN 0 ELSE 1 END ASC, tbl_event.priority ASC, tbl_event.updated_at DESC, tbl_event.id DESC 
               LIMIT " . (int)$records_per_page . " OFFSET " . (int)$offset;

$city = $event->query($main_query);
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
                            <input type="text" id="searchBox" class="form-control me-2" 
                                placeholder="Search by event name, ID, status, venue..." 
                                value="<?php echo htmlspecialchars($search); ?>" 
                                style="width: 300px;">

                            <!-- Search A Tag -->
                            <a href="javascript:void(0);" class="btn btn-primary btn-sm" onclick="doSearch()">
                                <i class="fa fa-search"></i> Search
                            </a>

                            <!-- Clear A Tag -->
                            <?php if (!empty($search)) { ?>
                                <a href="?size=<?php echo $records_per_page; ?>" class="btn btn-secondary btn-sm ms-2">
                                    <i class="fa fa-times"></i> Clear
                                </a>
                            <?php } ?>
                        </div>

                        <script>
                        function doSearch() {
                            let search = document.getElementById("searchBox").value.trim();
                            let size   = document.getElementById("pageSize").value;

                            // हमेशा page 1 से शुरू करें
                            let url = "?page=1&size=" + encodeURIComponent(size);
                            if (search !== "") {
                                url += "&search=" + encodeURIComponent(search);
                            }
                            window.location.href = url;
                        }

                        // Enter दबाने पर भी redirect हो
                        document.getElementById("searchBox").addEventListener("keypress", function(e) {
                            if (e.key === "Enter") {
                                e.preventDefault();
                                doSearch();
                            }
                        });
                        </script>

                    </div>
                    
                    <div class="card-body">
                        <!-- Records Info -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="dataTables_info">
                                <?php
                                if ($total_records > 0) {
                                    echo "Showing " . ($offset + 1) . " to " . min($offset + $records_per_page, $total_records) . " of " . $total_records . " entries";
                                } else {
                                    echo "Showing 0 to 0 of 0 entries";
                                }
                                if (!empty($search)) echo " (filtered from total entries)";
                                ?>
                            </div>
                            <div class="dataTables_length">
                                <label>Show 
                                    <form method="GET" class="d-inline">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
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
                                        <th class="adm-col-tight">ID</th>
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
                                    if ($city && $city->num_rows > 0) {
                                        while($row = $city->fetch_assoc()) {
                                            $i++;
                                            $evDateFmt = !empty($row['sdate']) ? date('d M Y', strtotime($row['sdate'])) : '—';
                                            $evTimeFmt = date('g:i A', strtotime($row['stime'])) . ' – ' . date('g:i A', strtotime($row['etime']));
                                            $evStatus = trim((string)($row['event_status'] ?? 'Pending'));
                                            $isEvDone = (strcasecmp($evStatus, 'Completed') === 0);
                                    ?>
                                    <tr>
                                        <td class="adm-col-tight"><?php echo $i; ?></td>
                                        <td class="adm-col-tight"><strong><?php echo (int)$row['id']; ?></strong></td>
                                        <td class="adm-col-tight">
                                            <div class="adm-priority-wrap">
                                                <input type="number" min="1" class="adm-priority-input" value="<?php echo (int)($row['priority'] ?? 0); ?>" data-id="<?php echo (int)$row['id']; ?>" title="Enter priority number (1 = top)" aria-label="Priority for event <?php echo (int)$row['id']; ?>">
                                                <button type="button" class="btn btn-primary btn-xs sharp adm-priority-save" data-id="<?php echo (int)$row['id']; ?>" title="Update Priority"><i class="fa fa-check"></i></button>
                                            </div>
                                        </td>
                                        <td class="adm-col-title">
                                            <div class="adm-clamp-2" title="<?php echo htmlspecialchars($row['title']); ?>"><?php echo htmlspecialchars($row['title']); ?></div>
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
                                            <div class="d-flex justify-content-center">
                                                <a href="add_events.php?id=<?php echo (int)$row['id'];?>" class="btn btn-primary shadow btn-xs sharp" title="Edit Event">
                                                    <i class="fa fa-pencil"></i>
                                                </a>
                                                <a href="list_tickets.php?id=<?php echo (int)$row['id'];?>" class="btn btn-info shadow btn-xs sharp" title="Show Tickets">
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
                                        $no_results_message = !empty($search) ? 'No events found matching your search.' : 'No events found.';
                                        echo '<tr><td colspan="10" class="text-center py-4">' . htmlspecialchars($no_results_message) . '</td></tr>';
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&size=<?php echo $records_per_page; ?><?php echo $search_params; ?>">
                                        Previous
                                    </a>
                                </li>
                                <?php } ?>
                                
                                <!-- Page Numbers -->
                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                
                                if ($start_page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="?page=1&size=' . $records_per_page . $search_params . '">1</a></li>';
                                    if ($start_page > 2) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                }
                                
                                for ($p = $start_page; $p <= $end_page; $p++) {
                                    $active = ($p == $page) ? 'active' : '';
                                    echo '<li class="page-item ' . $active . '">';
                                    echo '<a class="page-link" href="?page=' . $p . '&size=' . $records_per_page . $search_params . '">' . $p . '</a>';
                                    echo '</li>';
                                }
                                
                                if ($end_page < $total_pages) {
                                    if ($end_page < $total_pages - 1) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                    echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '&size=' . $records_per_page . $search_params . '">' . $total_pages . '</a></li>';
                                }
                                ?>
                                
                                <!-- Next Button -->
                                <?php if ($page < $total_pages) { ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&size=<?php echo $records_per_page; ?><?php echo $search_params; ?>">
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

<script>
console.log('Event Management with Pagination + Venue Join loaded');
</script>

<?php include 'include/footer.php';?>

</body>
</html>
