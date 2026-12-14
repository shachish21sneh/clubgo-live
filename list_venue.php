<?php 
include 'include/top.php';
include 'include/sidebar.php';
cg_ensure_venue_menu_column($event);

// Page size handling
$records_per_page = isset($_GET['size']) ? (int)$_GET['size'] : 10;
$records_per_page = in_array($records_per_page, [10, 25, 50, 100]) ? $records_per_page : 10;

// City & Search filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$city_id = isset($_GET['city']) ? (int)$_GET['city'] : 0;

// Load cities with venue counts in 1 fast query
$cities = [];
$allVenueCount = 0;
$cityRes = $event->query("SELECT c.id, c.name, COUNT(v.loc_id) AS venue_count
                          FROM tbl_city c
                          LEFT JOIN tbl_veneu v ON v.loc_city_id = c.id
                          GROUP BY c.id, c.name
                          ORDER BY venue_count DESC, c.name ASC");
if ($cityRes) {
    while ($cr = $cityRes->fetch_assoc()) {
        $cities[] = $cr;
    }
}
$allVenueCount = (int)$event->query("SELECT COUNT(loc_id) FROM tbl_veneu")->fetch_row()[0];

$where_clauses = [];
$param_parts = [];

if ($city_id > 0) {
    $where_clauses[] = "tbl_veneu.loc_city_id = $city_id";
    $param_parts[] = 'city=' . $city_id;
}

if ($search !== '') {
    $search_escaped = $event->real_escape_string($search);
    $where_clauses[] = "(tbl_veneu.loc_title LIKE '%$search_escaped%' OR tbl_veneu.loc_description LIKE '%$search_escaped%' OR tbl_city.name LIKE '%$search_escaped%' OR tbl_veneu.loc_id = '" . (int)$search . "')";
    $param_parts[] = 'search=' . urlencode($search);
}

$search_condition = !empty($where_clauses) ? ('WHERE ' . implode(' AND ', $where_clauses)) : '';
$filter_params = !empty($param_parts) ? ('&' . implode('&', $param_parts)) : '';
$isFiltered = ($search !== '' || $city_id > 0);

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $records_per_page;

// Fast total count (skip JOIN when no text search active)
if ($search === '' && $city_id === 0) {
    $total_records = $allVenueCount;
} elseif ($search === '') {
    $total_records = (int)$event->query("SELECT COUNT(loc_id) FROM `tbl_veneu` $search_condition")->fetch_row()[0];
} else {
    $total_query = "SELECT COUNT(tbl_veneu.loc_id) as total FROM `tbl_veneu` LEFT JOIN tbl_city ON tbl_veneu.loc_city_id=tbl_city.id $search_condition";
    $total_stmt = $event->query($total_query);
    $total_records = (int)$total_stmt->fetch_assoc()['total'];
}
$total_pages = ($total_records > 0) ? ceil($total_records / $records_per_page) : 0;

$cityTabBase = '?page=1&size=' . $records_per_page . ($search !== '' ? '&search=' . urlencode($search) : '');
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
                            <input type="hidden" id="activeCityId" value="<?php echo (int)$city_id; ?>">
                            <input type="text" id="searchBox" class="form-control me-2" 
                                placeholder="Search by title, city, description..." 
                                value="<?php echo htmlspecialchars($search); ?>" 
                                style="width: 300px;">

                            <!-- Search as A Tag -->
                            <a href="javascript:void(0);" class="btn btn-primary btn-sm" onclick="doSearch()">
                                <i class="fa fa-search"></i> Search
                            </a>

                            <!-- Clear -->
                            <?php if ($isFiltered) { ?>
                                <a href="?size=<?php echo $records_per_page; ?>" class="btn btn-secondary btn-sm ms-2">
                                    <i class="fa fa-times"></i> Reset
                                </a>
                            <?php } ?>
                        </div>

                        <script>
                        function doSearch() {
                            let search = document.getElementById("searchBox").value.trim();
                            let size   = document.getElementById("pageSize").value;
                            let city   = document.getElementById("activeCityId").value;
                            let url    = "?page=1&size=" + encodeURIComponent(size);
                            if (city && parseInt(city, 10) > 0) {
                                url += "&city=" + encodeURIComponent(city);
                            }
                            if (search !== "") {
                                url += "&search=" + encodeURIComponent(search);
                            }
                            window.location.href = url;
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
                        <!-- City Filter Bar (Quick City Pills + City Dropdown) -->
                        <div class="adm-filter-bar">
                            <div class="adm-filter-pills" role="tablist" aria-label="Filter venues by city">
                                <a href="<?php echo $cityTabBase; ?>" class="adm-filter-pill <?php echo ($city_id === 0) ? 'active' : ''; ?>">
                                    All Cities <span class="adm-pill-cnt"><?php echo $allVenueCount; ?></span>
                                </a>
                                <?php
                                $pillShown = 0;
                                foreach ($cities as $cRow) {
                                    if ((int)$cRow['venue_count'] <= 0 && (int)$cRow['id'] !== $city_id) continue;
                                    if ($pillShown >= 6 && (int)$cRow['id'] !== $city_id) continue;
                                    $pillShown++;
                                ?>
                                <a href="<?php echo $cityTabBase . '&city=' . (int)$cRow['id']; ?>" class="adm-filter-pill <?php echo ($city_id === (int)$cRow['id']) ? 'active' : ''; ?>">
                                    <?php echo htmlspecialchars($cRow['name']); ?> <span class="adm-pill-cnt"><?php echo (int)$cRow['venue_count']; ?></span>
                                </a>
                                <?php } ?>
                            </div>

                            <form method="GET" class="adm-date-range">
                                <input type="hidden" name="page" value="1">
                                <input type="hidden" name="size" value="<?php echo (int)$records_per_page; ?>">
                                <?php if ($search !== ''): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                <?php endif; ?>
                                <label class="adm-range-lbl" for="cityFilterSelect"><i class="fas fa-map-marker-alt me-1"></i>City</label>
                                <select id="cityFilterSelect" name="city" class="adm-city-select" onchange="this.form.submit()">
                                    <option value="0">All Cities (<?php echo $allVenueCount; ?>)</option>
                                    <?php foreach ($cities as $cRow): ?>
                                    <option value="<?php echo (int)$cRow['id']; ?>" <?php echo ($city_id === (int)$cRow['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cRow['name']); ?> (<?php echo (int)$cRow['venue_count']; ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($city_id > 0): ?>
                                <a href="<?php echo $cityTabBase; ?>" class="btn btn-outline-secondary btn-sm adm-filter-clear" title="Clear city filter">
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
                                        <?php if ($city_id > 0): ?>
                                        <input type="hidden" name="city" value="<?php echo (int)$city_id; ?>">
                                        <?php endif; ?>
                                        <?php if ($search !== ''): ?>
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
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
                                    $main_query = "SELECT tbl_veneu.loc_id, tbl_veneu.priority, tbl_veneu.loc_title, tbl_veneu.loc_image, LEFT(tbl_veneu.loc_description, 300) AS loc_description, tbl_veneu.loc_created_on, tbl_veneu.loc_status, tbl_city.name as cityname FROM `tbl_veneu` 
                                                  LEFT JOIN tbl_city ON tbl_veneu.loc_city_id=tbl_city.id 
                                                  $search_condition 
                                                  ORDER BY CASE WHEN tbl_veneu.priority > 0 THEN 0 ELSE 1 END ASC, tbl_veneu.priority ASC, tbl_veneu.loc_updated_on DESC, tbl_veneu.loc_id DESC 
                                                  LIMIT $records_per_page OFFSET $offset";
                                    $venue = $event->query($main_query);
                                    $venRows = [];
                                    $venIds = [];
                                    if ($venue && $venue->num_rows > 0) {
                                        while ($vr = $venue->fetch_assoc()) {
                                            $venRows[] = $vr;
                                            $venIds[] = (int)$vr['loc_id'];
                                        }
                                    }
                                    $venMenuCounts = [];
                                    if (!empty($venIds)) {
                                        $vIdList = implode(',', $venIds);
                                        $vmRes = $event->query("SELECT vid, COUNT(id) AS cnt FROM tbl_venue_menu WHERE vid IN ($vIdList) AND status = 1 GROUP BY vid");
                                        if ($vmRes) {
                                            while ($vmr = $vmRes->fetch_assoc()) {
                                                $venMenuCounts[(int)$vmr['vid']] = (int)$vmr['cnt'];
                                            }
                                        }
                                    }
                                    $i = $offset;
                                    
                                    if (!empty($venRows)) {
                                        foreach($venRows as $row) {
                                            $i = $i + 1;
                                            $cleanDesc = trim(strip_tags((string)($row['loc_description'] ?? '')));
                                            $menuCnt = (int)($venMenuCounts[(int)$row['loc_id']] ?? 0);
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
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if (!empty($row['loc_image'])): ?>
                                                <img src="<?php echo htmlspecialchars($row['loc_image']); ?>" alt="" class="cg-list-thumb" loading="lazy">
                                                <?php endif; ?>
                                                <div style="min-width:0;">
                                                    <div class="adm-clamp-2 fw-semibold" title="<?php echo htmlspecialchars($row['loc_title']); ?>"><?php echo htmlspecialchars($row['loc_title']); ?></div>
                                                    <?php if ($menuCnt > 0): ?>
                                                    <span class="badge bg-info-subtle text-info border border-info-subtle mt-1" style="font-size:10px;">
                                                        <i class="fas fa-utensils me-1"></i><?php echo $menuCnt; ?> Menu <?php echo $menuCnt === 1 ? 'Photo' : 'Photos'; ?>
                                                    </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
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
                                        $no_results_message = $isFiltered ? 'No venues found matching the selected filter.' : 'No venues found.';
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
