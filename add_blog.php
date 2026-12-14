<?php
include 'include/top.php';
include 'include/sidebar.php';

$isEdit = isset($_GET['id']) && (int)$_GET['id'] > 0;
$blogId = $isEdit ? (int)$_GET['id'] : 0;
$blog = null;

if ($isEdit) {
    $res = $event->query("SELECT * FROM tbl_blog WHERE id = $blogId LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $blog = $res->fetch_assoc();
    } else {
        $isEdit = false;
        $blogId = 0;
    }
}

$defaultCats = [
    'Nightlife Guide',
    'Club Spotlight',
    'Party Tips',
    'Music & DJs',
    'Weekend Plans',
    'Event Recaps'
];
$curCat = $blog['category'] ?? 'Nightlife Guide';
if ($curCat !== '' && !in_array($curCat, $defaultCats, true)) {
    array_unshift($defaultCats, $curCat);
}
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
                    <div class="card-header">
                        <h4 class="card-title"><?php echo $isEdit ? 'Edit Blog Post' : 'Add New Blog Post'; ?></h4>
                        <?php if ($isEdit && !empty($blog['slug'])): ?>
                            <a href="<?php echo htmlspecialchars(cg_blog_url($blog)); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-external-link-alt"></i> View Live
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="type" value="<?php echo $isEdit ? 'edit_blog' : 'add_blog'; ?>" />
                            <?php if ($isEdit): ?>
                                <input type="hidden" name="id" value="<?php echo $blogId; ?>" />
                            <?php endif; ?>

                            <!-- Section 1: Basic Article Info -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fas fa-newspaper"></i>
                                    <span>Article Details</span>
                                </div>
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="form-group mb-3">
                                            <label>Blog Title <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="title" placeholder="e.g., Top 7 Nightlife Clubs in Delhi NCR This Weekend" value="<?php echo htmlspecialchars($blog['title'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label>Category <span class="text-danger">*</span></label>
                                            <select name="category" class="form-control" required>
                                                <?php foreach ($defaultCats as $catOpt): ?>
                                                    <option value="<?php echo htmlspecialchars($catOpt); ?>" <?php echo ($curCat === $catOpt) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($catOpt); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-3">
                                            <label>Author Name</label>
                                            <input type="text" class="form-control" name="author" placeholder="ClubGo Editorial" value="<?php echo htmlspecialchars($blog['author'] ?? 'ClubGo Editorial'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-3">
                                            <label>Read Time</label>
                                            <input type="text" class="form-control" name="read_time" placeholder="Auto (e.g., 4 min read)" value="<?php echo htmlspecialchars($blog['read_time'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-3">
                                            <label>Publish Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="published_at" value="<?php echo htmlspecialchars($blog['published_at'] ?? date('Y-m-d')); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-3">
                                            <label>Publish Status</label>
                                            <select name="status" class="form-control">
                                                <option value="1" <?php echo ((int)($blog['status'] ?? 1) === 1) ? 'selected' : ''; ?>>Publish</option>
                                                <option value="0" <?php echo (isset($blog['status']) && (int)$blog['status'] === 0) ? 'selected' : ''; ?>>Draft</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-3">
                                            <label>Featured Post</label>
                                            <select name="is_featured" class="form-control">
                                                <option value="0" <?php echo ((int)($blog['is_featured'] ?? 0) === 0) ? 'selected' : ''; ?>>No</option>
                                                <option value="1" <?php echo ((int)($blog['is_featured'] ?? 0) === 1) ? 'selected' : ''; ?>>Yes (Top Banner)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 2: Cover Image, Excerpt & Tags -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fas fa-image"></i>
                                    <span>Cover Image &amp; SEO Summary</span>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <div class="adm-upload-card">
                                            <label class="mb-0">Cover Image <?php echo $isEdit ? '(Optional to replace)' : ''; ?></label>
                                            <div class="adm-upload-preview" id="blogCoverPreview" style="position:relative;">
                                                <?php if (!empty($blog['cover_img'])): ?>
                                                    <img src="<?php echo htmlspecialchars(get_image_url($blog['cover_img'])); ?>" alt="Blog Cover">
                                                    <button type="button" title="Delete cover image"
                                                        onclick="deleteBlogCover(this, <?php echo (int)($blog['id'] ?? 0); ?>)"
                                                        style="position:absolute; top:6px; right:6px; width:24px; height:24px; border-radius:50%; border:none; background:rgba(220,38,38,0.92); color:#fff; font-size:14px; line-height:24px; text-align:center; padding:0; cursor:pointer; z-index:4;">&times;</button>
                                                <?php else: ?>
                                                    <span class="adm-upload-empty"><i class="fas fa-image me-1"></i>Recommended 1200×675</span>
                                                <?php endif; ?>
                                            </div>
                                            <input type="file" id="blogCoverInput" name="cover_img" accept="image/*" onchange="previewBlogCover(this)">
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="form-group mb-3">
                                            <label>Short Excerpt / Meta Description <span class="text-danger">*</span></label>
                                            <textarea class="form-control" name="excerpt" rows="3" placeholder="Write a compelling 1-2 sentence summary shown on blog cards and Google search results..." required><?php echo htmlspecialchars($blog['excerpt'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>Tags <small class="text-muted">(comma-separated)</small></label>
                                            <input type="text" class="form-control" name="tags" placeholder="Delhi Nightlife, VIP Tables, Bollywood Night, Ladies Night" value="<?php echo htmlspecialchars($blog['tags'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 3: Full Article Content -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fas fa-align-left"></i>
                                    <span>Article Content</span>
                                </div>
                                <div class="form-group mb-3">
                                    <label>Full Story <span class="text-danger">*</span></label>
                                    <textarea id="blog_content" name="content" class="form-control summernote cg-rich-editor" data-editor-height="320" data-label="Full Story" rows="10" required><?php echo htmlspecialchars($blog['content'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <!-- Section 4: SEO & Social Meta -->
                            <?php
                            $seoRow = $blog ?? [];
                            $seoConfig = [
                                'show_slug'     => true,
                                'url_prefix'    => cg_absolute_url('news/'),
                                'default_title' => !empty($blog['title']) ? ($blog['title'] . ' - ClubGo Blog') : 'Blog Article Title - ClubGo Blog',
                                'default_desc'  => !empty($blog['excerpt']) ? $blog['excerpt'] : 'Nightlife guides, party tips & club spotlights on ClubGo.',
                            ];
                            include 'include/seo_form_fields.php';
                            ?>

                            <div class="adm-form-footer">
                                <a href="list_blog.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> <?php echo $isEdit ? 'Update Blog Post' : 'Publish Blog Post'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewBlogCover(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            var box = document.getElementById('blogCoverPreview');
            if (box) {
                box.innerHTML = '<img src="' + e.target.result + '" alt="Preview">'
                    + '<button type="button" title="Remove selected image" onclick="clearBlogCoverSelection()" '
                    + 'style="position:absolute; top:6px; right:6px; width:24px; height:24px; border-radius:50%; border:none; background:rgba(220,38,38,0.92); color:#fff; font-size:14px; line-height:24px; text-align:center; padding:0; cursor:pointer; z-index:4;">&times;</button>';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function clearBlogCoverSelection() {
    var inp = document.getElementById('blogCoverInput');
    if (inp) inp.value = '';
    var box = document.getElementById('blogCoverPreview');
    if (box) box.innerHTML = '<span class="adm-upload-empty"><i class="fas fa-image me-1"></i>Recommended 1200×675</span>';
}

function deleteBlogCover(btn, blogId) {
    if (!blogId) { clearBlogCoverSelection(); return; }
    if (!confirm('Delete this cover image?')) return;
    btn.disabled = true;
    $.ajax({
        type: 'POST',
        url: 'include/event.php',
        data: { type: 'delete_album_photo', entity_type: 'blog_cover', item_id: 0, entity_id: blogId },
        success: function (data) {
            var res = (typeof data === 'object' && data !== null) ? data : (function () { try { return JSON.parse(data); } catch (e) { return null; } })();
            if (res && res.Result === 'true') {
                clearBlogCoverSelection();
                if (window.notifyAdmin) window.notifyAdmin('success', 'Photo Removed', res.message || 'Cover image deleted.');
            } else {
                btn.disabled = false;
                if (window.notifyAdmin) window.notifyAdmin('error', 'Error', (res && res.message) || 'Could not delete cover image.');
            }
        },
        error: function () {
            btn.disabled = false;
            if (window.notifyAdmin) window.notifyAdmin('error', 'Request Failed', 'Could not delete cover image.');
        }
    });
}
</script>

<?php include 'include/footer.php'; ?>
</body>
</html>
