<?php 
include 'include/top.php';
include 'include/sidebar.php';

// Page size handling
$records_per_page = isset($_GET['size']) ? (int)$_GET['size'] : 10;
$records_per_page = in_array($records_per_page, [10, 25, 50, 100]) ? $records_per_page : 10;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_condition = '';
$search_params = '';

if (!empty($search)) {
    $search_escaped = $event->real_escape_string($search);
    $search_condition = "WHERE (tbl_veneu.loc_title LIKE '%$search_escaped%' OR tbl_veneu.loc_description LIKE '%$search_escaped%' OR tbl_city.name LIKE '%$search_escaped%' OR tbl_veneu.loc_id LIKE '%$search_escaped%')";
    $search_params = '&search=' . urlencode($search);
}

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $records_per_page;

// Fast total count (skip JOIN when unfiltered)
if (empty($search)) {
    $total_records = (int)$event->query("SELECT COUNT(loc_id) FROM `tbl_veneu`")->fetch_row()[0];
} else {
    $total_query = "SELECT COUNT(tbl_veneu.loc_id) as total FROM `tbl_veneu` LEFT JOIN tbl_city ON tbl_veneu.loc_city_id=tbl_city.id $search_condition";
    $total_stmt = $event->query($total_query);
    $total_records = (int)$total_stmt->fetch_assoc()['total'];
}
$total_pages = ceil($total_records / $records_per_page);
?>

<div class="content-body">
    <!-- row -->
    <div class="container-fluid">
        <div class="form-head mb-4 d-flex flex-wrap align-items-center">
            <div class="me-auto">
                <h2 class="font-w600 mb-0">Venue Management</h2>
            </div>	
        </div>
        
        <div class="row">
            <div class="col-xl-12 col-lg-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="card-title">Venue List</h4>
                        <!-- Search Box -->
                        <div class="d-flex me-2">
                            <input type="hidden" id="pageSize" value="<?php echo $records_per_page; ?>">
                            <input type="text" id="searchBox" class="form-control me-2" 
                                placeholder="Search by title, city, description..." 
                                value="<?php echo htmlspecialchars($search); ?>" 
                                style="width: 320px;">

                            <!-- Search as A Tag -->
                            <a href="javascript:void(0);" class="btn btn-primary btn-sm" onclick="doSearch()">
                                <i class="fa fa-search"></i> Search
                            </a>

                            <!-- Clear -->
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
                            let url    = "?page=1&size=" + encodeURIComponent(size); // हमेशा page=1 से शुरू
                            if (search !== "") {
                                url += "&search=" + encodeURIComponent(search);
                            }
                            window.location.href = url;
                        }

                        // Enter दबाने पर भी search trigger हो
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
                                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $records_per_page, $total_records); ?> 
                                of <?php echo $total_records; ?> entries
                                <?php if (!empty($search)) echo "(filtered from total entries)"; ?>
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
                                        <th class="adm-col-tight">Priority</th>
                                        <th>Venue</th>
                                        <th>Description</th>
                                        <th class="adm-nowrap">City</th>
                                        <th class="adm-nowrap">Created</th>
                                        <th class="adm-col-tight">Status</th>
                                        <th class="adm-col-tight">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Lean column selection sorted by Priority ASC (1 at top, 2 second...)
                                    $main_query = "SELECT tbl_veneu.loc_id, tbl_veneu.priority, tbl_veneu.loc_title, LEFT(tbl_veneu.loc_description, 300) AS loc_description, tbl_veneu.loc_created_on, tbl_veneu.loc_status, tbl_city.name as cityname FROM `tbl_veneu` 
                                                  LEFT JOIN tbl_city ON tbl_veneu.loc_city_id=tbl_city.id 
                                                  $search_condition 
                                                  ORDER BY CASE WHEN tbl_veneu.priority > 0 THEN 0 ELSE 1 END ASC, tbl_veneu.priority ASC, tbl_veneu.loc_updated_on DESC, tbl_veneu.loc_id DESC 
                                                  LIMIT $records_per_page OFFSET $offset";
                                    $venue = $event->query($main_query);
                                    $i = $offset;
                                    
                                    if ($venue && $venue->num_rows > 0) {
                                        while($row = $venue->fetch_assoc()) {
                                            $i = $i + 1;
                                            $cleanDesc = trim(strip_tags((string)($row['loc_description'] ?? '')));
                                    ?>
                                    <tr>
                                        <td class="adm-col-tight"><?php echo $i; ?></td>
                                        <td class="adm-col-tight">
                                            <div class="adm-priority-wrap">
                                                <input type="number" min="1" class="adm-priority-input" value="<?php echo (int)($row['priority'] ?? 0); ?>" data-id="<?php echo (int)$row['loc_id']; ?>" data-type="update_venue_priority" title="Enter priority number (1 = top)" aria-label="Priority for venue <?php echo (int)$row['loc_id']; ?>">
                                                <button type="button" class="btn btn-primary btn-xs sharp adm-priority-save" data-id="<?php echo (int)$row['loc_id']; ?>" data-type="update_venue_priority" title="Update Priority"><i class="fa fa-check"></i></button>
                                            </div>
                                        </td>
                                        <td class="adm-col-title">
                                            <div class="adm-clamp-2" title="<?php echo htmlspecialchars($row['loc_title']); ?>"><?php echo htmlspecialchars($row['loc_title']); ?></div>
                                        </td>
                                        <td style="max-width: 240px;">
                                            <div class="adm-clamp-2" title="<?php echo htmlspecialchars($cleanDesc); ?>">
                                                <?php echo htmlspecialchars($cleanDesc ?: '—'); ?>
                                            </div>
                                        </td>
                                        <td class="adm-nowrap">
                                            <span class="badge badge-info"><?php echo htmlspecialchars($row['cityname'] ?? '—'); ?></span>
                                        </td>
                                        <td class="adm-nowrap">
                                            <?php echo !empty($row['loc_created_on']) ? date("d M Y", strtotime($row['loc_created_on'])) : '—'; ?>
                                        </td>
                                        <td class="adm-col-tight">
                                        <?php if ($row['loc_status'] == "A") { ?>
                                            <a href="javascript:void(0)" class="adm-icon-badge adm-badge-pub drop" data-id="<?php echo (int)$row['loc_id']; ?>" data-status="I" data-type="update_status" coll-type="venue" title="Published — Click to Unpublish" data-tip="Published (Click to Unpublish)"><i class="fa fa-check"></i></a>
                                        <?php } else { ?>
                                            <a href="javascript:void(0)" class="adm-icon-badge adm-badge-unpub drop" data-id="<?php echo (int)$row['loc_id']; ?>" data-status="A" data-type="update_status" coll-type="venue" title="Unpublished — Click to Publish" data-tip="Unpublished (Click to Publish)"><i class="fa fa-eye-slash"></i></a>
                                        <?php } ?>
                                        </td>
                                        <td class="adm-col-tight">
                                            <div class="d-flex justify-content-center">
                                                <a href="add_venue.php?id=<?php echo (int)$row['loc_id'];?>" class="btn btn-primary shadow btn-xs sharp" title="Edit Venue">
                                                    <i class="fa fa-pencil"></i>
                                                </a>
                                                <a href="javascript:void(0)" data-id="<?php echo (int)$row['loc_id']; ?>" class="btn btn-danger shadow btn-xs sharp del" data-type="venue_delete" title="Delete Venue">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                        $no_results_message = !empty($search) ? 'No venues found matching your search.' : 'No venues found.';
                                        echo '<tr><td colspan="8" class="text-center py-4">' . htmlspecialchars($no_results_message) . '</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1) { ?>
                        <nav aria-label="Venue pagination">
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
                                
                                for ($i = $start_page; $i <= $end_page; $i++) {
                                    $active = ($i == $page) ? 'active' : '';
                                    echo '<li class="page-item ' . $active . '">';
                                    echo '<a class="page-link" href="?page=' . $i . '&size=' . $records_per_page . $search_params . '">' . $i . '</a>';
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
console.log('Venue Management with Pagination loaded');
</script>

<?php include 'include/footer.php';?>

</body>
</html>