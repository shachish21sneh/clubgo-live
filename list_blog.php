<?php
include 'include/top.php';
include 'include/sidebar.php';

$records_per_page = isset($_GET['size']) ? (int)$_GET['size'] : 10;
$records_per_page = in_array($records_per_page, [10, 25, 50, 100]) ? $records_per_page : 10;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$catFilter = isset($_GET['category']) ? trim($_GET['category']) : '';
$statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? trim($_GET['status']) : '';

// Load distinct categories with counts
$blogCats = [];
$cRes = $event->query("SELECT category, COUNT(id) AS cnt FROM tbl_blog GROUP BY category ORDER BY cnt DESC, category ASC");
if ($cRes) {
    while ($cr = $cRes->fetch_assoc()) {
        $blogCats[] = $cr;
    }
}
$allBlogCount = (int)$event->query("SELECT COUNT(id) FROM tbl_blog")->fetch_row()[0];

$where = [];
$params = [];

if ($catFilter !== '') {
    $where[] = "category = '" . $event->real_escape_string($catFilter) . "'";
    $params[] = 'category=' . urlencode($catFilter);
}
if ($statusFilter === '1' || $statusFilter === '0') {
    $where[] = "status = " . (int)$statusFilter;
    $params[] = 'status=' . (int)$statusFilter;
}
if ($search !== '') {
    $esc = $event->real_escape_string($search);
    $where[] = "(title LIKE '%$esc%' OR category LIKE '%$esc%' OR author LIKE '%$esc%' OR tags LIKE '%$esc%' OR excerpt LIKE '%$esc%')";
    $params[] = 'search=' . urlencode($search);
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';
$filter_params = !empty($params) ? ('&' . implode('&', $params)) : '';
$isFiltered = ($search !== '' || $catFilter !== '' || $statusFilter !== '');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $records_per_page;

$total_records = (int)$event->query("SELECT COUNT(id) FROM tbl_blog $whereSql")->fetch_row()[0];
$total_pages = ($total_records > 0) ? ceil($total_records / $records_per_page) : 0;

$blogsRes = $event->query("SELECT id, title, slug, category, cover_img, author, read_time, is_featured, views, status, published_at
                           FROM tbl_blog
                           $whereSql
                           ORDER BY is_featured DESC, published_at DESC, id DESC
                           LIMIT $records_per_page OFFSET $offset");
$i = $offset;
?>

<div class="content-body">
    <div class="container-fluid">
        <div class="form-head mb-4 d-flex flex-wrap align-items-center">
            <div class="me-auto">
                <h2 class="font-w600 mb-0">Blog Management</h2>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12 col-lg-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="card-title">Blog List</h4>
                        <div class="d-flex me-2">
                            <input type="hidden" id="pageSize" value="<?php echo $records_per_page; ?>">
                            <input type="text" id="searchBox" class="form-control me-2"
                                placeholder="Search by title, category, author, tag..."
                                value="<?php echo htmlspecialchars($search); ?>"
                                style="width: 300px;">
                            <a href="javascript:void(0);" class="btn btn-primary btn-sm" onclick="doBlogSearch()">
                                <i class="fa fa-search"></i> Search
                            </a>
                            <?php if ($isFiltered): ?>
                                <a href="?size=<?php echo $records_per_page; ?>" class="btn btn-secondary btn-sm ms-2">
                                    <i class="fa fa-times"></i> Reset
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <script>
                    function buildBlogFilterUrl() {
                        let search = document.getElementById("searchBox").value.trim();
                        let size   = document.getElementById("pageSize").value;
                        let cat    = document.getElementById("blogCatSelect").value;
                        let st     = document.getElementById("blogStatusSelect").value;
                        let url    = "?page=1&size=" + encodeURIComponent(size);
                        if (cat !== "") url += "&category=" + encodeURIComponent(cat);
                        if (st !== "")  url += "&status=" + encodeURIComponent(st);
                        if (search !== "") url += "&search=" + encodeURIComponent(search);
                        return url;
                    }
                    function doBlogSearch() {
                        window.location.href = buildBlogFilterUrl();
                    }
                    document.getElementById("searchBox").addEventListener("keypress", function (e) {
                        if (e.key === "Enter") {
                            e.preventDefault();
                            doBlogSearch();
                        }
                    });
                    </script>

                    <div class="card-body">
                        <!-- Single-Row Category & Status Filter Bar -->
                        <div class="adm-filter-bar">
                            <div class="adm-date-range">
                                <label class="adm-range-lbl" for="blogCatSelect"><i class="fas fa-folder me-1"></i>Category</label>
                                <select id="blogCatSelect" class="adm-city-select" onchange="doBlogSearch()">
                                    <option value="">All Categories (<?php echo $allBlogCount; ?>)</option>
                                    <?php foreach ($blogCats as $bc): ?>
                                        <option value="<?php echo htmlspecialchars($bc['category']); ?>" <?php echo ($catFilter === $bc['category']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($bc['category']); ?> (<?php echo (int)$bc['cnt']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <label class="adm-range-lbl ms-2" for="blogStatusSelect">Status</label>
                                <select id="blogStatusSelect" class="adm-city-select" style="min-width:130px;" onchange="doBlogSearch()">
                                    <option value="">All Status</option>
                                    <option value="1" <?php echo ($statusFilter === '1') ? 'selected' : ''; ?>>Published</option>
                                    <option value="0" <?php echo ($statusFilter === '0') ? 'selected' : ''; ?>>Draft</option>
                                </select>
                            </div>

                            <a href="news" target="_blank" class="btn btn-outline-primary btn-sm adm-filter-apply">
                                <i class="fas fa-external-link-alt"></i> Open Public Blog
                            </a>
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
                                        <?php if ($catFilter !== ''): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($catFilter); ?>"><?php endif; ?>
                                        <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>"><?php endif; ?>
                                        <?php if ($search !== ''): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>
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
                                        <th class="adm-col-tight">Cover</th>
                                        <th>Article</th>
                                        <th class="adm-nowrap">Category</th>
                                        <th class="adm-nowrap">Author</th>
                                        <th class="adm-nowrap">Published</th>
                                        <th class="adm-col-tight">Views</th>
                                        <th class="adm-col-tight">Status</th>
                                        <th class="adm-col-tight">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if ($blogsRes && $blogsRes->num_rows > 0) {
                                        while ($row = $blogsRes->fetch_assoc()) {
                                            $i++;
                                            $pubFmt = !empty($row['published_at']) ? date('d M Y', strtotime($row['published_at'])) : '—';
                                            $coverSrc = get_image_url($row['cover_img'] ?? '');
                                    ?>
                                    <tr>
                                        <td class="adm-col-tight"><?php echo $i; ?></td>
                                        <td class="adm-col-tight">
                                            <img src="<?php echo htmlspecialchars($coverSrc); ?>" alt="Cover" loading="lazy">
                                        </td>
                                        <td class="adm-col-title" style="max-width: 280px;">
                                            <div class="adm-clamp-2" title="<?php echo htmlspecialchars($row['title']); ?>">
                                                <?php if ((int)$row['is_featured'] === 1): ?>
                                                    <span class="badge bg-warning text-dark me-1" style="font-size:10px; padding:2px 6px;">Featured</span>
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($row['title']); ?>
                                            </div>
                                        </td>
                                        <td class="adm-nowrap">
                                            <span class="badge badge-info"><?php echo htmlspecialchars($row['category']); ?></span>
                                        </td>
                                        <td class="adm-nowrap"><?php echo htmlspecialchars($row['author']); ?></td>
                                        <td class="adm-nowrap"><?php echo htmlspecialchars($pubFmt); ?></td>
                                        <td class="adm-col-tight"><?php echo number_format((int)$row['views']); ?></td>
                                        <td class="adm-col-tight">
                                            <?php if ((int)$row['status'] === 1): ?>
                                                <a href="javascript:void(0)" class="adm-icon-badge adm-badge-pub drop" data-id="<?php echo (int)$row['id']; ?>" data-status="0" data-type="update_status" coll-type="blog" title="Published — Click to move to Draft" data-tip="Published (Click for Draft)"><i class="fa fa-check"></i></a>
                                            <?php else: ?>
                                                <a href="javascript:void(0)" class="adm-icon-badge adm-badge-unpub drop" data-id="<?php echo (int)$row['id']; ?>" data-status="1" data-type="update_status" coll-type="blog" title="Draft — Click to Publish" data-tip="Draft (Click to Publish)"><i class="fa fa-eye-slash"></i></a>
                                            <?php endif; ?>
                                        </td>
                                        <td class="adm-col-tight">
                                            <div class="d-flex justify-content-center">
                                                <a href="<?php echo htmlspecialchars(cg_blog_url($row)); ?>" target="_blank" class="btn btn-info shadow btn-xs sharp" title="View Live Article">
                                                    <i class="fa fa-external-link-alt"></i>
                                                </a>
                                                <a href="add_blog.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-primary shadow btn-xs sharp" title="Edit Blog">
                                                    <i class="fa fa-pencil"></i>
                                                </a>
                                                <a href="javascript:void(0)" data-id="<?php echo (int)$row['id']; ?>" class="btn btn-danger shadow btn-xs sharp del" data-type="blog_delete" title="Delete Blog">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                        }
                                    } else {
                                        $msg = $isFiltered ? 'No blog posts found matching the selected filter.' : 'No blog posts yet. Click "+ Add Blog" to publish your first article.';
                                        echo '<tr><td colspan="9" class="text-center py-4">' . htmlspecialchars($msg) . '</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($total_pages > 1): ?>
                        <nav aria-label="Blog pagination">
                            <ul class="pagination justify-content-center mt-4">
                                <?php if ($page > 1): ?>
                                    <li class="page-item"><a class="page-link" href="?page=<?php echo $page - 1; ?>&size=<?php echo $records_per_page; ?><?php echo $filter_params; ?>">Previous</a></li>
                                <?php endif; ?>
                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                for ($p = $start_page; $p <= $end_page; $p++) {
                                    $active = ($p == $page) ? 'active' : '';
                                    echo '<li class="page-item ' . $active . '"><a class="page-link" href="?page=' . $p . '&size=' . $records_per_page . $filter_params . '">' . $p . '</a></li>';
                                }
                                ?>
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item"><a class="page-link" href="?page=<?php echo $page + 1; ?>&size=<?php echo $records_per_page; ?><?php echo $filter_params; ?>">Next</a></li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>
