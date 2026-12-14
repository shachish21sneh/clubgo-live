<?php 
include 'include/top.php';
include 'include/sidebar.php';
cg_ensure_ratio_columns($event);

// Server-side pagination & search (cuts page size from 401 KB -> ~22 KB)
$records_per_page = isset($_GET['size']) ? (int)$_GET['size'] : 10;
$records_per_page = in_array($records_per_page, [10, 25, 50, 100]) ? $records_per_page : 10;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_eid = isset($_GET['eid']) ? (int)$_GET['eid'] : 0;
$whereParts = [];
$paramParts = [];

if ($filter_eid > 0) {
    $whereParts[] = "tp.eid = $filter_eid";
    $paramParts[] = 'eid=' . $filter_eid;
}
if ($search !== '') {
    $esc = $event->real_escape_string($search);
    $whereParts[] = "(tp.name LIKE '%$esc%' OR e.title LIKE '%$esc%' OR tp.id = '" . (int)$search . "')";
    $paramParts[] = 'search=' . urlencode($search);
}

$search_condition = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : '';
$search_params = !empty($paramParts) ? ('&' . implode('&', $paramParts)) : '';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $records_per_page;

if ($search === '' && $filter_eid <= 0) {
    $total_records = (int)$event->query("SELECT COUNT(id) FROM tbl_type_price")->fetch_row()[0];
} else {
    $total_records = (int)$event->query("SELECT COUNT(tp.id) FROM tbl_type_price tp LEFT JOIN tbl_event e ON tp.eid = e.id $search_condition")->fetch_row()[0];
}
$total_pages = ($total_records > 0) ? (int)ceil($total_records / $records_per_page) : 0;

$main_query = "SELECT tp.id, tp.name, tp.price, tp.discount_price, tp.couple_price, tp.discount_couple_price, tp.female_price, tp.discount_female_price, tp.male_price, tp.discount_male_price, tp.entry_type, tp.couple_ratio, tp.min_stag_qty, tp.max_stag_qty, tp.tlimit, tp.status, e.title AS event_title
               FROM tbl_type_price tp
               LEFT JOIN tbl_event e ON tp.eid = e.id
               $search_condition
               ORDER BY tp.id DESC
               LIMIT $records_per_page OFFSET $offset";
$city = $event->query($main_query);
?>
        <div class="content-body">
			<div class="container-fluid">
				<div class="form-head mb-3 d-flex flex-wrap align-items-center gap-2">
					<div class="me-auto">
						<h2 class="font-w600 mb-0">Type &amp; Price Management</h2>
					</div>
					<a href="add_type.php<?php echo $filter_eid > 0 ? ('?eid=' . $filter_eid) : ''; ?>" class="btn btn-primary btn-sm adm-add-btn">
						<i class="fa fa-plus me-1"></i> Add Ticket Tier
					</a>
				</div>
				<div class="row">
					<div class="col-xl-12 col-lg-12">
					     <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <h4 class="card-title">Type &amp; Price List</h4>
                                <div class="d-flex me-2">
                                    <input type="hidden" id="pageSize" value="<?php echo $records_per_page; ?>">
                                    <input type="text" id="searchBox" class="form-control me-2"
                                        placeholder="Search by event or ticket name..."
                                        value="<?php echo htmlspecialchars($search); ?>"
                                        style="width: 280px;">
                                    <a href="javascript:void(0);" class="btn btn-primary btn-sm" onclick="doSearch()">
                                        <i class="fa fa-search"></i> Search
                                    </a>
                                    <?php if ($search !== '' || $filter_eid > 0) { ?>
                                        <a href="?size=<?php echo $records_per_page; ?>" class="btn btn-secondary btn-sm ms-2">
                                            <i class="fa fa-times"></i> Clear
                                        </a>
                                    <?php } ?>
                                </div>
                                <script>
                                function doSearch() {
                                    var search = document.getElementById("searchBox").value.trim();
                                    var size = document.getElementById("pageSize").value;
                                    var url = "?page=1&size=" + encodeURIComponent(size);
                                    if (search !== "") url += "&search=" + encodeURIComponent(search);
                                    window.location.href = url;
                                }
                                document.getElementById("searchBox").addEventListener("keypress", function(e) {
                                    if (e.key === "Enter") { e.preventDefault(); doSearch(); }
                                });
                                </script>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="dataTables_info">
                                        <?php if ($total_records > 0): ?>
                                            Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $records_per_page, $total_records); ?> of <?php echo $total_records; ?> entries
                                        <?php else: ?>
                                            Showing 0 to 0 of 0 entries
                                        <?php endif; ?>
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
                                                <th>Event</th>
                                                <th>Ticket</th>
                                                <th class="adm-nowrap">Price</th>
                                                <th class="adm-nowrap">Ratio</th>
                                                <th class="adm-nowrap">Limit</th>
                                                <th class="adm-col-tight">Status</th>
                                                <th class="adm-col-tight">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php 
										$i = $offset;
                                        $curr = $set['currency'] ?? '₹';
                                        if ($city && $city->num_rows > 0) {
                                            while ($row = $city->fetch_assoc()) {
                                                $i++;
                                                $tierMin = cg_tier_min_display_price($row);
										?>
											<tr>
                                                <td class="adm-col-tight"><?php echo $i; ?></td>
												<td class="adm-col-title"><div class="adm-clamp-2" title="<?php echo htmlspecialchars($row['event_title'] ?? ''); ?>"><?php echo htmlspecialchars($row['event_title'] ?? ''); ?></div></td>
												<td><strong><?php echo htmlspecialchars($row['name'] ?? ''); ?></strong></td>
												<td class="adm-nowrap">
                                                    <?php if ($tierMin === null || !empty($tierMin['is_free']) || $tierMin['effective'] <= 0): ?>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo htmlspecialchars(!empty($tierMin['free_label']) ? $tierMin['free_label'] : 'Free'); ?></span>
                                                        <?php if (!empty($tierMin['min_paid']) && $tierMin['min_paid']['effective'] > 0): ?>
                                                            <div class="small text-muted mt-1">
                                                                Paid:
                                                                <?php if (!empty($tierMin['min_paid']['has_discount'])): ?>
                                                                    <del class="me-1"><?php echo htmlspecialchars(cg_format_money($tierMin['min_paid']['original'], $curr)); ?></del>
                                                                    <strong class="text-success"><?php echo htmlspecialchars(cg_format_money($tierMin['min_paid']['effective'], $curr)); ?></strong>
                                                                <?php else: ?>
                                                                    <strong><?php echo htmlspecialchars(cg_format_money($tierMin['min_paid']['effective'], $curr)); ?></strong>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php elseif ($tierMin['has_discount']): ?>
                                                        <del class="text-muted me-1"><?php echo htmlspecialchars(cg_format_money($tierMin['original'], $curr)); ?></del>
                                                        <strong class="text-success"><?php echo htmlspecialchars(cg_format_money($tierMin['effective'], $curr)); ?></strong>
                                                        <span class="badge bg-success ms-1" style="font-size:10px;"><?php echo (int)$tierMin['percent_off']; ?>% OFF</span>
                                                    <?php else: ?>
                                                        <strong><?php echo htmlspecialchars(cg_format_money($tierMin['effective'], $curr)); ?></strong>
                                                    <?php endif; ?>
                                                </td>
												<td class="adm-nowrap">
                                                    <?php
                                                    $rInfo = cg_parse_couple_ratio($row);
                                                    if ($rInfo['enabled']):
                                                        $tip = $rInfo['couple_ratio'] . ' Couple : ' . cg_ratio_stag_range_text($rInfo);
                                                    ?>
                                                        <span class="badge bg-light text-dark border" title="<?php echo htmlspecialchars($tip); ?>"><?php echo htmlspecialchars($rInfo['display_ratio']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
												<td class="adm-nowrap"><?php echo (int)$row['tlimit']; ?></td>
												<td class="adm-col-tight">
												<?php if ($row['status'] == 1) { ?>
                                                <a href="javascript:void(0)" class="adm-icon-badge adm-badge-pub drop" data-id="<?php echo (int)$row['id']; ?>" data-status="0" data-type="update_status" coll-type="type" title="Published — Click to Unpublish" data-tip="Published (Click to Unpublish)"><i class="fa fa-check"></i></a>
												<?php } else { ?>
												<a href="javascript:void(0)" class="adm-icon-badge adm-badge-unpub drop" data-id="<?php echo (int)$row['id']; ?>" data-status="1" data-type="update_status" coll-type="type" title="Unpublished — Click to Publish" data-tip="Unpublished (Click to Publish)"><i class="fa fa-eye-slash"></i></a>
												<?php } ?>
												</td>
                                                <td class="adm-col-tight">
													<div class="d-flex justify-content-center">
														<a href="add_type.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-primary shadow btn-xs sharp" title="Edit"><i class="fa fa-pencil"></i></a>
														<a href="javascript:void(0)" data-id="<?php echo (int)$row['id']; ?>" class="btn btn-danger shadow btn-xs sharp del" data-type="type_delete" title="Delete"><i class="fa fa-trash"></i></a>
													</div>
												</td>
                                            </tr>
										<?php }
                                        } else {
                                            echo '<tr><td colspan="8" class="text-center py-4">No ticket types found.</td></tr>';
                                        } ?>
                                        </tbody>
                                    </table>
                                </div>

                                <?php if ($total_pages > 1) { ?>
                                <nav aria-label="Type pagination">
                                    <ul class="pagination justify-content-center mt-4">
                                        <?php if ($page > 1) { ?>
                                        <li class="page-item"><a class="page-link" href="?page=<?php echo $page - 1; ?>&size=<?php echo $records_per_page; ?><?php echo $search_params; ?>">Previous</a></li>
                                        <?php } ?>
                                        <?php
                                        $start_page = max(1, $page - 2);
                                        $end_page = min($total_pages, $page + 2);
                                        if ($start_page > 1) {
                                            echo '<li class="page-item"><a class="page-link" href="?page=1&size=' . $records_per_page . $search_params . '">1</a></li>';
                                            if ($start_page > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                        for ($p = $start_page; $p <= $end_page; $p++) {
                                            echo '<li class="page-item ' . ($p == $page ? 'active' : '') . '"><a class="page-link" href="?page=' . $p . '&size=' . $records_per_page . $search_params . '">' . $p . '</a></li>';
                                        }
                                        if ($end_page < $total_pages) {
                                            if ($end_page < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                            echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '&size=' . $records_per_page . $search_params . '">' . $total_pages . '</a></li>';
                                        }
                                        ?>
                                        <?php if ($page < $total_pages) { ?>
                                        <li class="page-item"><a class="page-link" href="?page=<?php echo $page + 1; ?>&size=<?php echo $records_per_page; ?><?php echo $search_params; ?>">Next</a></li>
                                        <?php } ?>
                                    </ul>
                                </nav>
                                <?php } ?>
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
