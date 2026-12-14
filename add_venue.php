<?php
include 'include/top.php';
include 'include/sidebar.php';
cg_ensure_venue_menu_column($event);
cg_ensure_dress_code_tables($event);
$menuCatPresets = cg_get_menu_category_presets($event);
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
                <?php
                if (isset($_GET['id'])) {
                    $venue = $event->query("select * from tbl_veneu where loc_id=" . (int)$_GET['id'] . "")->fetch_assoc();
                    $existingMenu = cg_venue_menu_info($venue['menu_file'] ?? '');
                    $existingVenueMenuAlbums = cg_fetch_venue_menu_albums($event, (int)$venue['loc_id'], false)['albums'];
                    $existingVenueGalleryItems = cg_fetch_venue_gallery_items($event, (int)$venue['loc_id'], false);
                ?>

                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Edit Venue</h4>
                        </div>
                        <div class="card-body">
                            <form method="post" enctype="multipart/form-data">

                                <!-- Hidden Field for Venue ID -->
                                <input type="hidden" name="venue_id" value="<?= $venue['loc_id']; ?>">

                                <!-- Row 1 -->
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label>Title</label>
                                            <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($venue['loc_title']); ?>" required>
                                            <input type="hidden" name="type" value="edit_venue" />
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-3">
                                            <label>Priority <small class="text-muted">(1 = Top)</small></label>
                                            <input type="number" min="1" class="form-control" name="priority" value="<?= (int)($venue['priority'] ?? 1); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Description</label>
                                            <textarea class="form-control" rows="3" name="vdesc"><?= htmlspecialchars($venue['loc_description']); ?></textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- Row 2 -->
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group mb-3">
                                            <label>Location Customer Headlines</label>
                                            <textarea class="form-control" rows="2" name="loc_cus_headline"><?= htmlspecialchars($venue['loc_customer_headlines']); ?></textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- Row 3: Select City -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select City</label>
                                            <select name="cityid" class="form-control select2-single" required>
                                                <option value="" disabled>Select City</option>
                                                <?php
                                                $loc_city_id = $venue['loc_city_id'];
                                                $cat = $event->query("SELECT * FROM tbl_city");

                                                while ($row = $cat->fetch_assoc()) { ?>
                                                    <option value="<?= $row['id']; ?>" <?= ($row['id'] == $loc_city_id) ? 'selected' : ''; ?>>
                                                        <?= htmlspecialchars($row['name']); ?>
                                                    </option>
                                                <?php } ?>

                                            </select>
                                        </div>
                                    </div>

                                    <!-- Multi-Select Dropdowns for Categories, Cuisines, Facilities, Known For, and Package Items -->
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select Location categories</label>
                                            <div class="dropdown">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">Select Categories</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                                    <?php
                                                    $selected_cuisines = explode(',', $venue['loc_category_id']);
                                                    $cuisines = $event->query("SELECT * FROM tbl_venue_category WHERE status='A'");
                                                    while ($row = $cuisines->fetch_assoc()) {
                                                        $checked = in_array($row['id'], $selected_cuisines) ? 'checked' : '';
                                                        echo "<li><label class='dropdown-item'><input type='checkbox' name='cid[]' value='{$row['id']}' $checked> " . htmlspecialchars($row['name']) . "</label></li>";
                                                    }
                                                    ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Row - Cuisines and Facilities -->
                                <div class="row">
                                    <!-- Location Cuisines -->
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select Location Cuisines</label>
                                            <div class="dropdown">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">Select Location Cuisines</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                                    <?php
                                                    $selected_cuisines = explode(',', $venue['loc_cuisines_id']);
                                                    $cuisines = $event->query("SELECT * FROM tbl_cuisines WHERE status='ACTIVE'");
                                                    while ($row = $cuisines->fetch_assoc()) {
                                                        $checked = in_array($row['id'], $selected_cuisines) ? 'checked' : '';
                                                        echo "<li><label class='dropdown-item'><input type='checkbox' name='cusid[]' value='{$row['id']}' $checked> " . htmlspecialchars($row['name']) . "</label></li>";
                                                    }
                                                    ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Location Facilities -->
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select Location Facilities</label>
                                            <div class="dropdown">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">Select Facilities</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                                    <?php
                                                    $selected_facilities = explode(',', $venue['loc_facilities_id']);
                                                    $facilities = $event->query("SELECT * FROM tbl_facilities WHERE status='ACTIVE'");
                                                    while ($row = $facilities->fetch_assoc()) {
                                                        $checked = in_array($row['id'], $selected_facilities) ? 'checked' : '';
                                                        echo "<li><label class='dropdown-item'><input type='checkbox' name='facid[]' value='{$row['id']}' $checked> " . htmlspecialchars($row['name']) . "</label></li>";
                                                    }
                                                    ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Row - know for and package -->
                                <div class="row">

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select Known for</label>
                                            <div class="dropdown">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">Select Known for</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                                    <?php
                                                    $selected_cuisines = explode(',', $venue['loc_known_for']);
                                                    $cuisines = $event->query("SELECT * FROM tbl_known_for WHERE status='ACTIVE'");
                                                    while ($row = $cuisines->fetch_assoc()) {
                                                        $checked = in_array($row['id'], $selected_cuisines) ? 'checked' : '';
                                                        echo "<li><label class='dropdown-item'><input type='checkbox' name='knowforid[]' value='{$row['id']}' $checked> " . htmlspecialchars($row['name']) . "</label></li>";
                                                    }
                                                    ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>


                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select Location Package</label>
                                            <div class="dropdown">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">Select Package</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                                    <?php
                                                    $selected_facilities = explode(',', $venue['loc_package_id']);
                                                    $facilities = $event->query("SELECT * FROM tbl_package_items WHERE status='ACTIVE'");
                                                    while ($row = $facilities->fetch_assoc()) {
                                                        $checked = in_array($row['id'], $selected_facilities) ? 'checked' : '';
                                                        echo "<li><label class='dropdown-item'><input type='checkbox' name='pkgitemid[]' value='{$row['id']}' $checked> " . htmlspecialchars($row['name']) . "</label></li>";
                                                    }
                                                    ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Row - days and silier venue -->
                                <div class="row">

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select days</label>
                                            <div class="dropdown">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                    Select days
                                                </button>
                                                <ul class="dropdown-menu p-3" style="max-height: 300px; overflow-y: auto; width: 100%;">
                                                    <?php
                                                    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                                    $selected_days = [];

                                                    if (!empty($venue['loc_days_json'])) {
                                                        $selected_days = json_decode($venue['loc_days_json'], true);
                                                    }

                                                    foreach ($days as $day):
                                                        $is_checked = isset($selected_days[$day]);
                                                        $start_time = $is_checked ? $selected_days[$day]['start'] : '00:00';
                                                        $end_time = $is_checked ? $selected_days[$day]['end'] : '12:00';
                                                    ?>
                                                        <li>
                                                            <label class="dropdown-item d-flex flex-column align-items-start">
                                                                <div>
                                                                    <input type="checkbox"
                                                                        onchange="toggleTimeInputs(this, '<?= $day ?>')"
                                                                        name="days[<?= $day ?>][open]"
                                                                        <?= $is_checked ? 'checked' : '' ?>>
                                                                    <?= $day ?>
                                                                </div>
                                                                <div id="inputs-<?= $day ?>" style="<?= $is_checked ? '' : 'display:none;' ?> margin-top: 5px;">
                                                                    <div class="mb-2">
                                                                        <label class="form-label">Opening Time</label>
                                                                        <input type="time" name="days[<?= $day ?>][start]" class="form-control" value="<?= $start_time ?>">
                                                                    </div>
                                                                    <div>
                                                                        <label class="form-label">Closing Time</label>
                                                                        <input type="time" name="days[<?= $day ?>][end]" class="form-control" value="<?= $end_time ?>">
                                                                    </div>
                                                                </div>
                                                            </label>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>


                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select Similer venue</label>
                                            <div class="dropdown">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">Select Similer venue</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                                    <?php
                                                    $selected_facilities = explode(',', $venue['loc_similer_venue']);
                                                    $facilities = $event->query("SELECT loc_id, loc_title FROM tbl_veneu ORDER BY loc_title ASC");

                                                    while ($row = $facilities->fetch_assoc()) {
                                                        $checked = in_array($row['loc_id'], $selected_facilities) ? 'checked' : '';
                                                        echo "<li><label class='dropdown-item'><input type='checkbox' name='similar_venue[]' value='{$row['loc_id']}' $checked> " . htmlspecialchars($row['loc_title']) . "</label></li>";
                                                    }
                                                    ?>

                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Row 4: Dates & Time -->
                                <!-- <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Venue Starting Date</label>
                                            <input type="date" name="sdate" class="form-control" value="<?= $venue['loc_from_date']; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Venue Ending Date</label>
                                            <input type="date" name="edate" class="form-control" value="<?= $venue['loc_to_date']; ?>" required>
                                        </div>
                                    </div>
                                </div> -->

                                <!-- <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Start Time</label>
                                            <input type="time" name="stime" class="form-control" value="<?= $venue['loc_start_time']; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>End Time</label>
                                            <input type="time" name="etime" class="form-control" value="<?= $venue['loc_end_time']; ?>" required>
                                        </div>
                                    </div>
                                </div> -->

                                <!-- Row 5: Status & Featured Order -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Venue Status</label>
                                            <select name="status" class="form-control select2-single" required>
                                                <option value="">Select Status</option>
                                                <option value="A" <?= $venue['loc_status'] == 'A' ? 'selected' : ''; ?>>Publish</option>
                                                <option value="I" <?= $venue['loc_status'] == 'I' ? 'selected' : ''; ?>>Unpublish</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Featured Order</label>
                                            <input type="number" class="form-control" name="featuredorder" value="<?= ($venue['is_featured'] !== null && $venue['is_featured'] !== '') ? $venue['is_featured'] : 0; ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <!-- Row 6: Multi-Photo Venue Images & Menu Upload -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <div class="cg-ven-img-card" data-ven-img-card="edit" data-venue-id="<?= (int)$venue['loc_id']; ?>">
                                                <div class="cg-ven-img-head">
                                                    <label class="form-label mb-0 fw-bold">Venue Images</label>
                                                    <span class="badge bg-secondary cg-ven-img-badge" style="font-size:10.5px;">Multi-photo</span>
                                                </div>
                                                <div class="cg-ven-img-grid" id="grid_venue_img">
                                                    <?php if (!empty($venue['loc_image'])): ?>
                                                    <div class="cg-ven-img-tile cg-ven-img-existing cg-ven-main-tile" id="venueMainPhotoTile">
                                                        <img src="<?= htmlspecialchars($venue['loc_image']); ?>" alt="Main Venue Image"
                                                            onclick='cgPreviewAlbumImage(<?= json_encode($venue["loc_image"]); ?>, "Main Venue Image")'>
                                                        <span class="cg-ven-main-tag">Main</span>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php foreach ($existingVenueGalleryItems as $vgIt): ?>
                                                    <div class="cg-ven-img-tile cg-ven-img-existing cg-adm-thumb-tile" data-gal-id="<?= (int)$vgIt['id']; ?>">
                                                        <img src="<?= htmlspecialchars($vgIt['img']); ?>" alt="Venue Gallery Photo"
                                                            onclick='cgPreviewAlbumImage(<?= json_encode($vgIt["img"]); ?>, "Venue Photo")'>
                                                        <button type="button" class="cg-ven-tile-star" title="Set as Main venue image"
                                                            onclick="cgSetVenueMainImage(this, <?= (int)$venue['loc_id']; ?>, <?= (int)$vgIt['id']; ?>)">&#9733;</button>
                                                        <button type="button" class="cg-ven-tile-del" title="Delete photo"
                                                            onclick="cgDeleteExistingAlbumPhoto(this, 'venue_gallery', <?= (int)$vgIt['id']; ?>, <?= (int)$venue['loc_id']; ?>)">&times;</button>
                                                    </div>
                                                    <?php endforeach; ?>
                                                    <?php if (empty($venue['loc_image']) && empty($existingVenueGalleryItems)): ?>
                                                    <div class="cg-ven-img-empty">Select 1 or multiple venue images</div>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <input type="file" id="inp_venue_img" name="v_img[]" accept=".jpg,.jpeg,.png,.webp,image/*" multiple style="display:none;">
                                                    <label for="inp_venue_img" class="btn btn-outline-primary btn-sm cg-ven-picker-btn mb-0">
                                                        <i class="fa fa-plus-circle me-1"></i> Select Photos
                                                    </label>
                                                    <small class="text-muted d-block mt-1" style="font-size:11.5px;">Select 1 or multiple photos (JPG, PNG, WEBP). Click &#9733; on any gallery photo to make it the Main cover.</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Upload Menu <small class="text-muted">(PDF, JPG, JPEG, PNG • Max 10 MB)</small></label>
                                            <input type="file" name="venue_menu_file" id="venueMenuFileInput" class="form-control"
                                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                                            <input type="hidden" name="remove_menu_file" id="removeMenuFileFlag" value="0">
                                            <small class="text-muted d-block mt-1">Upload a new menu file to add or replace the existing menu.</small>

                                            <?php if (!empty($existingMenu['exists'])): ?>
                                            <div id="existingVenueMenuCard" class="border rounded p-2 mt-2 bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                <div class="d-flex align-items-center gap-2" style="min-width:0; flex:1;">
                                                    <?php if ($existingMenu['is_pdf']): ?>
                                                        <div class="d-flex align-items-center justify-content-center rounded bg-danger text-white flex-shrink-0" style="width:46px; height:46px; font-weight:700; font-size:12px;">
                                                            <i class="fa fa-file-pdf-o me-1"></i>PDF
                                                        </div>
                                                    <?php else: ?>
                                                        <img src="<?= htmlspecialchars($existingMenu['url']); ?>" alt="Uploaded Menu" class="rounded border flex-shrink-0"
                                                            style="width:46px; height:46px; object-fit:cover; cursor:pointer;"
                                                            onclick='openAdminMenuPreview(<?= json_encode($existingMenu["url"]); ?>, false, <?= json_encode($existingMenu["filename"]); ?>)'>
                                                    <?php endif; ?>
                                                    <div style="min-width:0;">
                                                        <div class="fw-bold text-truncate" style="max-width:220px; font-size:13px;" title="<?= htmlspecialchars($existingMenu['filename']); ?>">
                                                            <?= htmlspecialchars($existingMenu['filename']); ?>
                                                        </div>
                                                        <span class="badge <?= $existingMenu['is_pdf'] ? 'bg-danger' : 'bg-info'; ?>" style="font-size:10px;">
                                                            <?= strtoupper(htmlspecialchars($existingMenu['ext'])); ?> Menu
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <button type="button" class="btn btn-outline-info btn-xs"
                                                        onclick='openAdminMenuPreview(<?= json_encode($existingMenu["url"]); ?>, <?= $existingMenu["is_pdf"] ? "true" : "false"; ?>, <?= json_encode($existingMenu["filename"]); ?>)'>
                                                        <i class="fa fa-eye"></i> Preview
                                                    </button>
                                                    <a href="<?= htmlspecialchars($existingMenu['url']); ?>" download="<?= htmlspecialchars($existingMenu['filename']); ?>" class="btn btn-outline-success btn-xs">
                                                        <i class="fa fa-download"></i> Download
                                                    </a>
                                                    <button type="button" class="btn btn-outline-primary btn-xs" onclick="document.getElementById('venueMenuFileInput').click()">
                                                        <i class="fa fa-refresh"></i> Replace
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger btn-xs" id="deleteVenueMenuBtn" onclick="deleteExistingVenueMenu(<?= (int)$venue['loc_id']; ?>)">
                                                        <i class="fa fa-trash"></i> Delete
                                                    </button>
                                                </div>
                                            </div>
                                            <?php endif; ?>

                                            <div id="selectedMenuPreviewBox" class="border rounded p-2 mt-2 bg-white" style="display:none;"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Categorized Multi-Photo Venue Menu Albums (Food, Bar, Drinks, etc.) -->
                                <?php
                                $albumWidgetConfig = [
                                    'widget_id'       => 'editVenueMenuAlbums',
                                    'field_prefix'    => 'menu_album',
                                    'entity_type'     => 'venue_menu',
                                    'entity_id'       => (int)$venue['loc_id'],
                                    'title'           => 'Menu Photos by Category (Food, Bar, Drinks, etc.)',
                                    'subtitle'        => 'Upload multiple menu pages per category. Shown as stacked albums (e.g., Food · 15 pages, Bar · 9 pages) on Website & Mobile App.',
                                    'icon'            => 'fa-cutlery',
                                    'default_cats'    => ['Food', 'Bar', 'Drinks'],
                                    'quick_cats'      => $menuCatPresets,
                                    'existing_albums' => $existingVenueMenuAlbums,
                                    'item_unit'       => 'page',
                                ];
                                include 'include/album_uploader_widget.php';
                                ?>

                                <!-- SEO & Social Meta (Edit Venue) -->
                                <?php
                                $seoRow = $venue ?? [];
                                $seoConfig = [
                                    'show_slug'     => true,
                                    'url_prefix'    => cg_absolute_url('venue/'),
                                    'default_title' => !empty($venue['loc_title']) ? ($venue['loc_title'] . ' - ClubGo') : 'Venue Name - ClubGo',
                                    'default_desc'  => !empty($venue['loc_description']) ? mb_substr(trim(strip_tags((string)$venue['loc_description'])), 0, 155) : 'Explore club timings, menu, gallery & upcoming parties on ClubGo.',
                                ];
                                include 'include/seo_form_fields.php';
                                ?>

                                <!-- Submit Button -->
                                <div class="form-group text-center mt-4">
                                    <button type="submit" class="btn btn-primary btn-rounded">
                                        <i class="flaticon-381-edit"></i> Update Venue
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>




            </div>
        <?php
                } else {
        ?>
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Add Venue</h4>
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data">

                        <?php $nextVenuePriority = (int)$event->query("SELECT COALESCE(MAX(priority), 0) + 1 FROM tbl_veneu")->fetch_row()[0]; ?>
                        <!-- Row 1 -->
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label>Title</label>
                                    <input type="text" class="form-control" name="title" placeholder="Enter Title" required>
                                    <input type="hidden" name="type" value="add_venue" />
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group mb-3">
                                    <label>Priority <small class="text-muted">(1 = Top)</small></label>
                                    <input type="number" min="1" class="form-control" name="priority" value="<?= $nextVenuePriority; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Description</label>
                                    <textarea class="form-control" rows="3" name="vdesc" required></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Row 2 -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group mb-3">
                                    <label>Location Customer Headlines</label>
                                    <textarea class="form-control" rows="2" name="loc_cus_headline" required></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Row 3 -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Select City</label>
                                    <select name="cityid" class="form-control select2-single" required>
                                        <option value="" disabled selected>Select City</option>
                                        <?php
                                        $cat = $event->query("SELECT * FROM tbl_city");
                                        while ($row = $cat->fetch_assoc()) { ?>
                                            <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['name']); ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Select Location Categories</label>
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                            Select Categories
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php
                                            $cat = $event->query("SELECT * FROM tbl_venue_category");
                                            while ($row = $cat->fetch_assoc()) { ?>
                                                <li>
                                                    <label class="dropdown-item">
                                                        <input type="checkbox" name="cid[]" value="<?= $row['id']; ?>"> <?= htmlspecialchars($row['name']); ?>
                                                    </label>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>



                        <!-- Row cus fac -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>select location cuisines</label>
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                            Select location cuisines
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php
                                            $cat = $event->query("SELECT * FROM `tbl_cuisines` WHERE `status`='ACTIVE'");
                                            while ($row = $cat->fetch_assoc()) { ?>
                                                <li>
                                                    <label class="dropdown-item">
                                                        <input type="checkbox" name="cusid[]" value="<?= $row['id']; ?>"> <?= htmlspecialchars($row['name']); ?>
                                                    </label>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Select Location Facilities</label>
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                            Select Facilities
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php
                                            $cat = $event->query("SELECT * FROM `tbl_facilities` WHERE `status`='ACTIVE'");
                                            while ($row = $cat->fetch_assoc()) { ?>
                                                <li>
                                                    <label class="dropdown-item">
                                                        <input type="checkbox" name="facid[]" value="<?= $row['id']; ?>"> <?= htmlspecialchars($row['name']); ?>
                                                    </label>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Row pack -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Select Location Known For</label>
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                            Select Known For
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php
                                            $cat = $event->query("SELECT * FROM `tbl_known_for` WHERE `status`='ACTIVE'");
                                            while ($row = $cat->fetch_assoc()) { ?>
                                                <li>
                                                    <label class="dropdown-item">
                                                        <input type="checkbox" name="knowforid[]" value="<?= $row['id']; ?>"> <?= htmlspecialchars($row['name']); ?>
                                                    </label>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Select Location Package</label>
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                            Select Package
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php
                                            $cat = $event->query("SELECT * FROM `tbl_package_items` WHERE `status`='ACTIVE'");
                                            while ($row = $cat->fetch_assoc()) { ?>
                                                <li>
                                                    <label class="dropdown-item">
                                                        <input type="checkbox" name="pkgitemid[]" value="<?= $row['id']; ?>"> <?= htmlspecialchars($row['name']); ?>
                                                    </label>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Row days -->
                        <div class="row">

                            <!-- <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Select days</label>
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                            Select days
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php
                                            $cat = $event->query("SELECT * FROM tbl_days");
                                            while ($row = $cat->fetch_assoc()) { ?>
                                                <li>
                                                    <label class="dropdown-item">
                                                        <input type="checkbox" name="daysid[]" value="<?= $row['id']; ?>"> <?= htmlspecialchars($row['name']); ?>
                                                    </label>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    </div>
                                </div>
                            </div> -->

                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Select days</label>
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            Select days
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 300px; overflow-y: auto; width: 100%;">
                                            <?php
                                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                            foreach ($days as $day): ?>
                                                <li>
                                                    <label class="dropdown-item d-flex flex-column align-items-start">
                                                        <div>
                                                            <input type="checkbox" onchange="toggleTimeInputs(this, '<?= $day ?>')" name="days[<?= $day ?>][open]">
                                                            <?= $day ?>
                                                        </div>
                                                        <div id="inputs-<?= $day ?>" style="display:none; margin-top: 5px;">
                                                            <div class="mb-2">
                                                                <label class="form-label">Opening Time</label>
                                                                <input type="time" name="days[<?= $day ?>][start]" class="form-control" value="00:00">
                                                            </div>
                                                            <div>
                                                                <label class="form-label">Closing Time</label>
                                                                <input type="time" name="days[<?= $day ?>][end]" class="form-control" value="12:00">
                                                            </div>
                                                        </div>
                                                    </label>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>



                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Select Similar Venue</label>
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                            Select Similar Venue
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php
                                            $venues = $event->query("SELECT loc_id, loc_title FROM tbl_veneu ORDER BY loc_title ASC");
                                            while ($row = $venues->fetch_assoc()) { ?>
                                                <li>
                                                    <label class="dropdown-item">
                                                        <input type="checkbox" name="similar_venue[]" value="<?= $row['loc_id']; ?>"> <?= htmlspecialchars($row['loc_title']); ?>
                                                    </label>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Row 4 -->
                        <!-- <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Venue Starting Date</label>
                                    <input type="date" name="sdate" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Venue Ending Date</label>
                                    <input type="date" name="edate" class="form-control" required>
                                </div>
                            </div>
                        </div> -->

                        <!-- Row 5 -->
                        <!-- <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Start Time</label>
                                    <input type="time" name="stime" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>End Time</label>
                                    <input type="time" name="etime" class="form-control" required>
                                </div>
                            </div>
                        </div> -->

                        <!-- Row 6 -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Venue Status</label>
                                    <select name="status" class="form-control select2-single" required>
                                        <option value="">Select Status</option>
                                        <option value="A">Publish</option>
                                        <option value="I">Unpublish</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Featured Order</label>
                                    <input type="number" class="form-control" name="featuredorder" placeholder="Enter value" required>
                                </div>
                            </div>
                        </div>

                        <!-- Row 7: Multi-Photo Venue Images & Upload Menu -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <div class="cg-ven-img-card" data-ven-img-card="add" data-venue-id="0">
                                        <div class="cg-ven-img-head">
                                            <label class="form-label mb-0 fw-bold">Venue Images <span class="text-danger">*</span></label>
                                            <span class="badge bg-secondary cg-ven-img-badge" style="font-size:10.5px;">Multi-photo</span>
                                        </div>
                                        <div class="cg-ven-img-grid" id="grid_venue_img">
                                            <div class="cg-ven-img-empty">Select 1 or multiple venue images</div>
                                        </div>
                                        <div>
                                            <input type="file" id="inp_venue_img" name="v_img[]" accept=".jpg,.jpeg,.png,.webp,image/*" multiple style="display:none;" data-required-add="1">
                                            <label for="inp_venue_img" class="btn btn-outline-primary btn-sm cg-ven-picker-btn mb-0">
                                                <i class="fa fa-plus-circle me-1"></i> Select Photos
                                            </label>
                                            <small class="text-muted d-block mt-1" style="font-size:11.5px;">1st photo becomes Main venue cover; extra photos are added to Venue Gallery (Website &amp; App).</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Upload Menu <small class="text-muted">(PDF, JPG, JPEG, PNG • Max 10 MB)</small></label>
                                    <input type="file" name="venue_menu_file" id="venueMenuFileInput" class="form-control"
                                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                                    <small class="text-muted d-block mt-1">Optional official venue menu document or image.</small>
                                    <div id="selectedMenuPreviewBox" class="border rounded p-2 mt-2 bg-white" style="display:none;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Categorized Multi-Photo Venue Menu Albums (Food, Bar, Drinks, etc.) -->
                        <?php
                        $albumWidgetConfig = [
                            'widget_id'       => 'addVenueMenuAlbums',
                            'field_prefix'    => 'menu_album',
                            'entity_type'     => 'venue_menu',
                            'entity_id'       => 0,
                            'title'           => 'Menu Photos by Category (Food, Bar, Drinks, etc.)',
                            'subtitle'        => 'Upload multiple menu pages per category. Shown as stacked albums (e.g., Food · 15 pages, Bar · 9 pages) on Website & Mobile App.',
                            'icon'            => 'fa-cutlery',
                            'default_cats'    => ['Food', 'Bar', 'Drinks'],
                            'quick_cats'      => $menuCatPresets,
                            'existing_albums' => [],
                            'item_unit'       => 'page',
                        ];
                        include 'include/album_uploader_widget.php';
                        ?>

                        <!-- SEO & Social Meta (Add Venue) -->
                        <?php
                        $seoRow = [];
                        $seoConfig = [
                            'show_slug'     => true,
                            'url_prefix'    => cg_absolute_url('venue/'),
                            'default_title' => 'Club & Venue Name - ClubGo',
                            'default_desc'  => 'Explore club timings, menu, gallery & upcoming parties on ClubGo.',
                        ];
                        include 'include/seo_form_fields.php';
                        ?>

                        <!-- Submit Button -->
                        <div class="form-group text-center mt-4">
                            <button type="submit" class="btn btn-primary btn-rounded">
                                <i class="flaticon-381-speaker"></i> Add Venue
                            </button>
                        </div>

                    </form>
                </div>
            </div>


        </div>
    </div>
<?php } ?>
</div>




</div>
</div>

</div>

</div>

<?php include 'include/footer.php'; ?>

<style>
.cg-ven-img-card {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    padding: 13px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.cg-ven-img-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.cg-ven-img-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    min-height: 76px;
    padding: 8px;
    background: #ffffff;
    border: 1px dashed #cbd5e1;
    border-radius: 8px;
}
.cg-ven-img-tile {
    position: relative;
    width: 72px;
    height: 72px;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    background: #f1f5f9;
}
.cg-ven-img-tile img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    cursor: pointer;
}
.cg-ven-tile-del {
    position: absolute;
    top: 2px;
    right: 2px;
    width: 19px;
    height: 19px;
    border-radius: 50%;
    border: none;
    background: rgba(220, 38, 38, 0.92);
    color: #fff;
    font-size: 11px;
    line-height: 19px;
    text-align: center;
    padding: 0;
    cursor: pointer;
}
.cg-ven-tile-star {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 19px;
    height: 19px;
    border-radius: 50%;
    border: none;
    background: rgba(15, 23, 42, 0.78);
    color: #fbbf24;
    font-size: 11px;
    line-height: 19px;
    text-align: center;
    padding: 0;
    cursor: pointer;
}
.cg-ven-tile-star:hover {
    background: #e91e63;
    color: #ffffff;
}
.cg-ven-main-tag {
    position: absolute;
    left: 2px;
    bottom: 2px;
    background: rgba(233, 30, 99, 0.9);
    color: #fff;
    font-size: 9px;
    font-weight: 700;
    padding: 1px 5px;
    border-radius: 4px;
}
.cg-ven-img-empty {
    width: 100%;
    min-height: 58px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    color: #64748b;
    text-align: center;
}
.cg-ven-picker-btn {
    width: 100%;
    font-size: 12.5px;
    font-weight: 600;
    border-radius: 8px;
    cursor: pointer;
}
.cg-ven-picker-btn:hover {
    color: #ffffff !important;
}
</style>

<!-- Admin Venue Menu Preview Modal -->
<div class="modal fade" id="adminVenueMenuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="adminVenueMenuModalTitle">Menu Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center" id="adminVenueMenuModalBody" style="max-height:75vh; overflow:auto;"></div>
            <div class="modal-footer">
                <a href="#" id="adminVenueMenuOpenTab" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-external-link"></i> Open in New Tab
                </a>
                <a href="#" id="adminVenueMenuDownload" download class="btn btn-success btn-sm">
                    <i class="fa fa-download"></i> Download
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

</body>

<script>
    function toggleTimeInputs(checkbox, day) {
        const el = document.getElementById('inputs-' + day);
        el.style.display = checkbox.checked ? 'block' : 'none';
    }

    (function () {
        var MAX_MENU_BYTES = 10 * 1024 * 1024; // 10 MB
        var ALLOWED_EXTS = ['pdf', 'jpg', 'jpeg', 'png'];
        var currentPreviewObjUrl = null;

        function validateSelectedMenuFile(file) {
            if (!file) return { valid: true };
            var name = file.name || '';
            var ext = name.indexOf('.') !== -1 ? name.split('.').pop().toLowerCase() : '';
            if (ALLOWED_EXTS.indexOf(ext) === -1) {
                return { valid: false, message: 'Unsupported menu format. Please upload a PDF, JPG, JPEG, or PNG file.' };
            }
            if (file.size > MAX_MENU_BYTES) {
                return { valid: false, message: 'Menu file exceeds the 10 MB limit. Please choose a smaller file.' };
            }
            return { valid: true, ext: ext };
        }

        function formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        function escHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function (m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
            });
        }

        window.openAdminMenuPreview = function (url, isPdf, filename) {
            var titleEl = document.getElementById('adminVenueMenuModalTitle');
            var bodyEl = document.getElementById('adminVenueMenuModalBody');
            var openTabEl = document.getElementById('adminVenueMenuOpenTab');
            var dlEl = document.getElementById('adminVenueMenuDownload');

            titleEl.textContent = filename || 'Venue Menu Preview';
            openTabEl.href = url;
            dlEl.href = url;
            dlEl.setAttribute('download', filename || 'venue-menu');

            if (isPdf) {
                bodyEl.innerHTML = '<iframe src="' + escHtml(url) + '" style="width:100%; height:65vh; border:1px solid #dee2e6; border-radius:6px;" title="PDF Menu Preview"></iframe>';
            } else {
                bodyEl.innerHTML = '<img src="' + escHtml(url) + '" alt="Menu Preview" style="max-width:100%; max-height:68vh; border-radius:6px; object-fit:contain;">';
            }

            var modalEl = document.getElementById('adminVenueMenuModal');
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } else if (window.$ && $.fn && $.fn.modal) {
                $(modalEl).modal('show');
            } else {
                window.open(url, '_blank');
            }
        };

        window.clearSelectedMenuInput = function () {
            var input = document.getElementById('venueMenuFileInput');
            var box = document.getElementById('selectedMenuPreviewBox');
            if (input) input.value = '';
            if (box) {
                box.style.display = 'none';
                box.innerHTML = '';
            }
            if (currentPreviewObjUrl) {
                URL.revokeObjectURL(currentPreviewObjUrl);
                currentPreviewObjUrl = null;
            }
        };

        window.deleteExistingVenueMenu = function (venueId) {
            if (!venueId) return;
            if (!confirm('Are you sure you want to permanently delete the uploaded menu file for this venue?')) {
                return;
            }
            var btn = document.getElementById('deleteVenueMenuBtn');
            if (btn) btn.disabled = true;

            $.ajax({
                type: 'POST',
                url: 'include/event.php',
                data: { type: 'delete_venue_menu', venue_id: venueId },
                success: function (data) {
                    var res = (typeof data === 'object' && data !== null) ? data : (function () { try { return JSON.parse(data); } catch (e) { return null; } })();
                    if (res && res.Result === 'true') {
                        var card = document.getElementById('existingVenueMenuCard');
                        if (card) card.remove();
                        var rmFlag = document.getElementById('removeMenuFileFlag');
                        if (rmFlag) rmFlag.value = '0';
                        if (window.notifyAdmin) {
                            window.notifyAdmin('success', res.title || 'Menu Deleted', res.message || 'Venue menu removed.');
                        }
                    } else {
                        if (btn) btn.disabled = false;
                        if (window.notifyAdmin) {
                            window.notifyAdmin('error', (res && res.title) || 'Error', (res && res.message) || 'Could not delete venue menu.');
                        }
                    }
                },
                error: function () {
                    if (btn) btn.disabled = false;
                    if (window.notifyAdmin) {
                        window.notifyAdmin('error', 'Request Failed', 'Could not delete venue menu. Please try again.');
                    }
                }
            });
        };

        document.addEventListener('DOMContentLoaded', function () {
            var input = document.getElementById('venueMenuFileInput');
            var box = document.getElementById('selectedMenuPreviewBox');
            if (!input || !box) return;

            input.addEventListener('change', function () {
                if (currentPreviewObjUrl) {
                    URL.revokeObjectURL(currentPreviewObjUrl);
                    currentPreviewObjUrl = null;
                }
                var file = input.files && input.files[0];
                if (!file) {
                    box.style.display = 'none';
                    box.innerHTML = '';
                    return;
                }

                var check = validateSelectedMenuFile(file);
                if (!check.valid) {
                    input.value = '';
                    box.style.display = 'block';
                    box.innerHTML = '<div class="text-danger small fw-bold"><i class="fa fa-exclamation-triangle me-1"></i>' + escHtml(check.message) + '</div>';
                    if (window.notifyAdmin) {
                        window.notifyAdmin('error', 'Invalid Menu File', check.message);
                    }
                    return;
                }

                var rmFlag = document.getElementById('removeMenuFileFlag');
                if (rmFlag) rmFlag.value = '0';

                var isPdf = check.ext === 'pdf';
                currentPreviewObjUrl = URL.createObjectURL(file);
                var thumbHtml = isPdf
                    ? '<div class="d-flex align-items-center justify-content-center rounded bg-danger text-white flex-shrink-0" style="width:42px; height:42px; font-weight:700; font-size:11px;">PDF</div>'
                    : '<img src="' + escHtml(currentPreviewObjUrl) + '" alt="Selected Menu" class="rounded border flex-shrink-0" style="width:42px; height:42px; object-fit:cover;">';

                box.style.display = 'block';
                box.innerHTML = ''
                    + '<div class="d-flex align-items-center justify-content-between flex-wrap gap-2">'
                    + '  <div class="d-flex align-items-center gap-2" style="min-width:0; flex:1;">'
                    +      thumbHtml
                    + '    <div style="min-width:0;">'
                    + '      <div class="fw-bold text-truncate" style="max-width:220px; font-size:12.5px;">' + escHtml(file.name) + '</div>'
                    + '      <div class="small text-success">Ready to upload • ' + escHtml(check.ext.toUpperCase()) + ' • ' + escHtml(formatFileSize(file.size)) + '</div>'
                    + '    </div>'
                    + '  </div>'
                    + '  <div class="d-flex gap-1">'
                    + '    <button type="button" class="btn btn-outline-info btn-xs" id="previewSelectedMenuBtn"><i class="fa fa-eye"></i> Preview</button>'
                    + '    <button type="button" class="btn btn-outline-secondary btn-xs" onclick="clearSelectedMenuInput()"><i class="fa fa-times"></i> Clear</button>'
                    + '  </div>'
                    + '</div>';

                var pvBtn = document.getElementById('previewSelectedMenuBtn');
                if (pvBtn) {
                    pvBtn.addEventListener('click', function () {
                        openAdminMenuPreview(currentPreviewObjUrl, isPdf, file.name);
                    });
                }
            });

            window.cgSetVenueMainImage = function (btn, venueId, itemId) {
                if (!venueId || !itemId) return;
                btn.disabled = true;
                $.ajax({
                    type: 'POST',
                    url: 'include/event.php',
                    data: { type: 'set_venue_main_image', venue_id: venueId, item_id: itemId },
                    success: function (data) {
                        var res = (typeof data === 'object' && data !== null) ? data : (function () { try { return JSON.parse(data); } catch (e) { return null; } })();
                        if (res && res.Result === 'true') {
                            var mainTile = document.getElementById('venueMainPhotoTile');
                            var galTile = btn.closest('.cg-ven-img-tile');
                            if (mainTile && res.new_main) {
                                var mImg = mainTile.querySelector('img');
                                if (mImg) {
                                    mImg.src = res.new_main;
                                    mImg.onclick = function () { cgPreviewAlbumImage(res.new_main, 'Main Venue Image'); };
                                }
                            }
                            if (galTile) {
                                if (res.old_main && res.old_main !== res.new_main) {
                                    var gImg = galTile.querySelector('img');
                                    if (gImg) {
                                        gImg.src = res.old_main;
                                        gImg.onclick = function () { cgPreviewAlbumImage(res.old_main, 'Venue Photo'); };
                                    }
                                    btn.disabled = false;
                                } else {
                                    galTile.remove();
                                }
                            }
                            if (window.notifyAdmin) {
                                window.notifyAdmin('success', res.title || 'Main Photo Updated', res.message || 'Main venue image updated.');
                            }
                        } else {
                            btn.disabled = false;
                            if (window.notifyAdmin) {
                                window.notifyAdmin('error', 'Error', (res && res.message) || 'Could not update main image.');
                            }
                        }
                    },
                    error: function () {
                        btn.disabled = false;
                        if (window.notifyAdmin) {
                            window.notifyAdmin('error', 'Request Failed', 'Could not update main image.');
                        }
                    }
                });
            };

            // Multi-Photo Venue Images cumulative picker & preview
            (function initVenueMultiImagePicker() {
                var input = document.getElementById('inp_venue_img');
                var grid = document.getElementById('grid_venue_img');
                var card = document.querySelector('.cg-ven-img-card');
                if (!input || !grid || !card) return;

                var badge = card.querySelector('.cg-ven-img-badge');
                var isAddMode = card.getAttribute('data-ven-img-card') === 'add';
                var storedFiles = [];
                var objUrls = [];
                var ALLOWED_IMG = ['jpg', 'jpeg', 'png', 'webp'];
                var MAX_IMG = 10 * 1024 * 1024;

                function syncInput() {
                    if (typeof DataTransfer !== 'undefined') {
                        var dt = new DataTransfer();
                        storedFiles.forEach(function (f) { dt.items.add(f); });
                        input.files = dt.files;
                    }
                }

                function renderNewTiles() {
                    objUrls.forEach(function (u) { try { URL.revokeObjectURL(u); } catch (e) {} });
                    objUrls = [];
                    grid.querySelectorAll('.cg-ven-new-tile').forEach(function (el) { el.remove(); });

                    var existingCount = grid.querySelectorAll('.cg-ven-img-existing').length;
                    var emptyEl = grid.querySelector('.cg-ven-img-empty');
                    if (existingCount === 0 && storedFiles.length === 0) {
                        if (!emptyEl) {
                            var d = document.createElement('div');
                            d.className = 'cg-ven-img-empty';
                            d.textContent = 'Select 1 or multiple venue images';
                            grid.appendChild(d);
                        }
                    } else if (emptyEl) {
                        emptyEl.remove();
                    }

                    storedFiles.forEach(function (file, idx) {
                        var url = URL.createObjectURL(file);
                        objUrls.push(url);
                        var tile = document.createElement('div');
                        tile.className = 'cg-ven-img-tile cg-ven-new-tile';
                        var showMainTag = (isAddMode || existingCount === 0) && idx === 0;
                        tile.innerHTML = '<img src="' + escHtml(url) + '" alt="' + escHtml(file.name) + '">'
                            + (showMainTag ? '<span class="cg-ven-main-tag">Main</span>' : '')
                            + '<button type="button" class="cg-ven-tile-del" title="Remove">&times;</button>';
                        tile.querySelector('img').addEventListener('click', function () {
                            if (window.cgPreviewAlbumImage) {
                                window.cgPreviewAlbumImage(url, 'Venue Image — ' + file.name);
                            }
                        });
                        tile.querySelector('.cg-ven-tile-del').addEventListener('click', function () {
                            storedFiles.splice(idx, 1);
                            syncInput();
                            renderNewTiles();
                        });
                        grid.appendChild(tile);
                    });

                    if (badge) {
                        if (storedFiles.length > 0) {
                            badge.textContent = '+' + storedFiles.length + ' new';
                            badge.className = 'badge bg-success cg-ven-img-badge';
                        } else {
                            var totalEx = grid.querySelectorAll('.cg-ven-img-existing').length;
                            badge.textContent = totalEx > 0 ? (totalEx + ' photo' + (totalEx === 1 ? '' : 's')) : 'Multi-photo';
                            badge.className = 'badge bg-secondary cg-ven-img-badge';
                        }
                    }
                }

                input.addEventListener('change', function () {
                    var picked = Array.prototype.slice.call(input.files || []);
                    var skipped = [];
                    picked.forEach(function (f) {
                        var ext = (f.name && f.name.indexOf('.') !== -1) ? f.name.split('.').pop().toLowerCase() : '';
                        if (ALLOWED_IMG.indexOf(ext) === -1) {
                            skipped.push('"' + f.name + '" (unsupported format)');
                            return;
                        }
                        if (f.size > MAX_IMG) {
                            skipped.push('"' + f.name + '" (exceeds 10 MB)');
                            return;
                        }
                        storedFiles.push(f);
                    });
                    syncInput();
                    renderNewTiles();
                    if (skipped.length > 0 && window.notifyAdmin) {
                        window.notifyAdmin('warning', 'Some files skipped', skipped.join(', '));
                    }
                });

                renderNewTiles();
            })();

            window.beforeAdminFormSubmit = function ($form) {
                var venImgIn = $form.find('#inp_venue_img[data-required-add="1"]')[0];
                if (venImgIn && (!venImgIn.files || venImgIn.files.length === 0)) {
                    if (window.notifyAdmin) {
                        window.notifyAdmin('error', 'Venue Image Required', 'Please select at least one venue image.');
                    }
                    return false;
                }
                var menuIn = $form.find('#venueMenuFileInput')[0];
                if (menuIn && menuIn.files && menuIn.files[0]) {
                    var res = validateSelectedMenuFile(menuIn.files[0]);
                    if (!res.valid) {
                        if (window.notifyAdmin) {
                            window.notifyAdmin('error', 'Invalid Menu File', res.message);
                        }
                        return false;
                    }
                }
                return true;
            };
        });
    })();
</script>

</html>