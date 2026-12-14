<?php
include 'include/top.php';
include 'include/sidebar.php';
cg_ensure_venue_menu_column($event);
cg_ensure_venue_location_columns($event);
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
                                    <div class="col-md-8">
                                        <div class="form-group mb-3">
                                            <label>Title</label>
                                            <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($venue['loc_title']); ?>" required>
                                            <input type="hidden" name="type" value="edit_venue" />
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label>Priority <small class="text-muted">(1 = Top)</small></label>
                                            <input type="number" min="1" class="form-control" name="priority" value="<?= (int)($venue['priority'] ?? 1); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="form-group mb-3">
                                            <label>Description</label>
                                            <textarea id="vdesc" class="form-control cg-rich-editor" data-editor-height="220" rows="5" name="vdesc" placeholder="Describe venue ambiance, music, crowd, highlights..."><?= htmlspecialchars($venue['loc_description'] ?? ''); ?></textarea>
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

                                <!-- Row 2B: Venue Place Name, Coordinates & Auto-Fetched Full Address (Before Select City) -->
                                <?php
                                $editVenueLoc = cg_resolve_venue_location($venue);
                                $editPlaceVal = trim((string)($venue['place_name'] ?? '')) !== '' ? $venue['place_name'] : ($venue['loc_title'] ?? '');
                                $editAddrVal  = $editVenueLoc['address'];
                                $editLatVal   = trim((string)($venue['latitude'] ?? ''));
                                $editLngVal   = trim((string)($venue['longtitude'] ?? ''));
                                ?>
                                <div class="row g-3 align-items-start mb-2">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3 position-relative">
                                            <label class="form-label">Place Name <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="pname" id="venuePlaceName"
                                                    value="<?= htmlspecialchars($editPlaceVal, ENT_QUOTES); ?>"
                                                    placeholder="Enter Place Name or search &amp; click Find Place" autocomplete="off" required>
                                                <button type="button" id="searchPlaceBtn" class="btn btn-outline-secondary"
                                                    style="border-color:#cbd5e1; color:#0f172a; background:#f8fafc; font-weight:600; white-space:nowrap;"
                                                    title="Search place to auto-fill Latitude, Longitude &amp; Full Address">
                                                    <i class="fa fa-search me-1"></i> Find Place
                                                </button>
                                            </div>
                                            <div id="placeSearchResults"
                                                style="display:none; position:absolute; left:0; right:0; top:100%; z-index:1060; background:#ffffff; border:1px solid #cbd5e1; border-radius:10px; box-shadow:0 12px 28px rgba(15,23,42,0.14); max-height:260px; overflow-y:auto; margin-top:4px;">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Latitude <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="latitude" id="venueLatitude"
                                                value="<?= htmlspecialchars($editLatVal, ENT_QUOTES); ?>"
                                                placeholder="e.g. 28.5494" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Longitude <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="longtitude" id="venueLongitude"
                                                value="<?= htmlspecialchars($editLngVal, ENT_QUOTES); ?>"
                                                placeholder="e.g. 77.2515" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2 col-sm-12 d-flex align-items-end">
                                        <div class="form-group mb-3 w-100">
                                            <label class="form-label d-none d-md-block" style="visibility:hidden;">Fetch</label>
                                            <button type="button" id="fetchAddressBtn" class="btn btn-outline-primary w-100" style="height:40px; border-radius:8px; font-weight:600; white-space:nowrap;">
                                                <i class="fa fa-map-pin me-1"></i> Fetch Address
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-12" id="geocodeFeedbackWrap" style="display:none; margin-top:-6px;">
                                        <div id="geocodeStatusBox" class="alert py-2 px-3 mb-2" style="font-size:12.5px; border-radius:8px;"></div>
                                        <div id="geocodeBreakdownBox" style="display:none; background:#f8fafc; border:1px solid #cbd5e1; color:#0f172a; border-radius:10px; padding:12px 14px; font-size:12.5px; margin-bottom:10px;"></div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group mb-3">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                                <label class="form-label mb-0">Full Address <span class="text-danger">*</span></label>
                                                <small class="text-muted">Auto-filled from Latitude &amp; Longitude (you can edit manually anytime)</small>
                                            </div>
                                            <textarea class="form-control" rows="2" name="loc_address" id="venueAddress" placeholder="Enter Latitude &amp; Longitude to auto-fetch complete venue address, or type manually" required><?= htmlspecialchars($editAddrVal); ?></textarea>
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
                                            <label>Venue Categories</label>
                                            <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Categories">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">Select Categories</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                            <label>Venue Cuisines</label>
                                            <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Cuisines">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">Select Cuisines</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                            <label>Venue Facilities</label>
                                            <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Facilities">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">Select Facilities</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                            <label>Known For</label>
                                            <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Known For">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">Select Known For</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                            <label>Venue Packages</label>
                                            <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Packages">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">Select Packages</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                            <label>Opening Days &amp; Hours</label>
                                            <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Opening Days">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                                    Select Opening Days
                                                </button>
                                                <ul class="dropdown-menu p-3" style="max-height: 320px; overflow-y: auto; width: 100%;">
                                                    <?php
                                                    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                                    $selected_days = [];

                                                    if (!empty($venue['loc_days_json'])) {
                                                        $selected_days = json_decode($venue['loc_days_json'], true);
                                                    }

                                                    foreach ($days as $day):
                                                        $is_checked = isset($selected_days[$day]);
                                                        $start_time = $is_checked ? $selected_days[$day]['start'] : '20:00';
                                                        $end_time = $is_checked ? $selected_days[$day]['end'] : '04:00';
                                                    ?>
                                                        <li class="mb-2 pb-2 border-bottom">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <input type="checkbox" id="chk-<?= $day ?>"
                                                                    onchange="toggleTimeInputs(this, '<?= $day ?>')"
                                                                    name="days[<?= $day ?>][open]"
                                                                    <?= $is_checked ? 'checked' : '' ?>>
                                                                <label for="chk-<?= $day ?>" class="mb-0 fw-semibold" style="cursor:pointer;"><?= $day ?></label>
                                                            </div>
                                                            <div id="inputs-<?= $day ?>" style="<?= $is_checked ? '' : 'display:none;' ?> margin-top: 6px;">
                                                                <div class="row g-2">
                                                                    <div class="col-6">
                                                                        <label class="form-label mb-1" style="font-size:11px;">Open</label>
                                                                        <input type="time" name="days[<?= $day ?>][start]" class="form-control form-control-sm" value="<?= htmlspecialchars($start_time) ?>">
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <label class="form-label mb-1" style="font-size:11px;">Close</label>
                                                                        <input type="time" name="days[<?= $day ?>][end]" class="form-control form-control-sm" value="<?= htmlspecialchars($end_time) ?>">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>


                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Similar Venues</label>
                                            <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Similar Venues">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">Select Similar Venues</button>
                                                <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                            <label>Featured Order <small class="text-muted">(optional)</small></label>
                                            <input type="number" class="form-control" name="featuredorder" value="<?= ($venue['is_featured'] !== null && $venue['is_featured'] !== '') ? (int)$venue['is_featured'] : 0; ?>">
                                        </div>
                                    </div>
                                </div>

                                <!-- Row 6: Multi-Photo Venue Images -->
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group mb-3">
                                            <div class="cg-ven-img-card" data-ven-img-card="edit" data-venue-id="<?= (int)$venue['loc_id']; ?>">
                                                <div class="cg-ven-img-head">
                                                    <label class="form-label mb-0 fw-bold">Venue Images</label>
                                                    <span class="badge bg-secondary cg-ven-img-badge" style="font-size:10.5px;">Multi-photo</span>
                                                </div>
                                                <div class="cg-ven-img-grid" id="grid_venue_img" data-empty-text="Select 1 or multiple venue images">
                                                    <?php if (!empty($venue['loc_image'])): ?>
                                                    <div class="cg-ven-img-tile cg-ven-img-existing cg-adm-thumb-tile cg-ven-main-tile" id="venueMainPhotoTile">
                                                        <img src="<?= htmlspecialchars($venue['loc_image']); ?>" alt="Main Venue Image"
                                                            onclick='cgPreviewAlbumImage(<?= json_encode($venue["loc_image"]); ?>, "Main Venue Image")'>
                                                        <span class="cg-ven-main-tag">Main</span>
                                                        <button type="button" class="cg-ven-tile-del" title="Delete main photo"
                                                            onclick="cgDeleteExistingAlbumPhoto(this, 'venue_main', 0, <?= (int)$venue['loc_id']; ?>)">&times;</button>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php foreach ($existingVenueGalleryItems as $vgIt): ?>
                                                    <div class="cg-ven-img-tile cg-ven-img-existing cg-adm-thumb-tile" data-gal-id="<?= (int)$vgIt['id']; ?>" data-item-id="<?= (int)$vgIt['id']; ?>">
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
                            <div class="col-md-8">
                                <div class="form-group mb-3">
                                    <label>Title</label>
                                    <input type="text" class="form-control" name="title" placeholder="Enter Title" required>
                                    <input type="hidden" name="type" value="add_venue" />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label>Priority <small class="text-muted">(1 = Top)</small></label>
                                    <input type="number" min="1" class="form-control" name="priority" value="<?= $nextVenuePriority; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group mb-3">
                                    <label>Description <span class="text-danger">*</span></label>
                                    <textarea id="vdesc" class="form-control cg-rich-editor" data-editor-height="220" data-label="Venue Description" rows="5" name="vdesc" placeholder="Describe venue ambiance, music, crowd, highlights..." required></textarea>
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

                        <!-- Row 2B: Venue Place Name, Coordinates & Auto-Fetched Full Address (Before Select City) -->
                        <div class="row g-3 align-items-start mb-2">
                            <div class="col-md-6">
                                <div class="form-group mb-3 position-relative">
                                    <label class="form-label">Place Name <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="pname" id="venuePlaceName"
                                            value=""
                                            placeholder="Enter Place Name or search &amp; click Find Place" autocomplete="off" required>
                                        <button type="button" id="searchPlaceBtn" class="btn btn-outline-secondary"
                                            style="border-color:#cbd5e1; color:#0f172a; background:#f8fafc; font-weight:600; white-space:nowrap;"
                                            title="Search place to auto-fill Latitude, Longitude &amp; Full Address">
                                            <i class="fa fa-search me-1"></i> Find Place
                                        </button>
                                    </div>
                                    <div id="placeSearchResults"
                                        style="display:none; position:absolute; left:0; right:0; top:100%; z-index:1060; background:#ffffff; border:1px solid #cbd5e1; border-radius:10px; box-shadow:0 12px 28px rgba(15,23,42,0.14); max-height:260px; overflow-y:auto; margin-top:4px;">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <div class="form-group mb-3">
                                    <label class="form-label">Latitude <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="latitude" id="venueLatitude"
                                        value=""
                                        placeholder="e.g. 28.5494" required>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <div class="form-group mb-3">
                                    <label class="form-label">Longitude <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="longtitude" id="venueLongitude"
                                        value=""
                                        placeholder="e.g. 77.2515" required>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-12 d-flex align-items-end">
                                <div class="form-group mb-3 w-100">
                                    <label class="form-label d-none d-md-block" style="visibility:hidden;">Fetch</label>
                                    <button type="button" id="fetchAddressBtn" class="btn btn-outline-primary w-100" style="height:40px; border-radius:8px; font-weight:600; white-space:nowrap;">
                                        <i class="fa fa-map-pin me-1"></i> Fetch Address
                                    </button>
                                </div>
                            </div>
                            <div class="col-12" id="geocodeFeedbackWrap" style="display:none; margin-top:-6px;">
                                <div id="geocodeStatusBox" class="alert py-2 px-3 mb-2" style="font-size:12.5px; border-radius:8px;"></div>
                                <div id="geocodeBreakdownBox" style="display:none; background:#f8fafc; border:1px solid #cbd5e1; color:#0f172a; border-radius:10px; padding:12px 14px; font-size:12.5px; margin-bottom:10px;"></div>
                            </div>
                            <div class="col-12">
                                <div class="form-group mb-3">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                        <label class="form-label mb-0">Full Address <span class="text-danger">*</span></label>
                                        <small class="text-muted">Auto-filled from Latitude &amp; Longitude (you can edit manually anytime)</small>
                                    </div>
                                    <textarea class="form-control" rows="2" name="loc_address" id="venueAddress" placeholder="Enter Latitude &amp; Longitude to auto-fetch complete venue address, or type manually" required></textarea>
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
                                    <label>Venue Categories</label>
                                    <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Categories">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            Select Categories
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
                                            <?php
                                            $cat = $event->query("SELECT * FROM tbl_venue_category WHERE status='A'");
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
                                    <label>Venue Cuisines</label>
                                    <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Cuisines">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            Select Cuisines
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                    <label>Venue Facilities</label>
                                    <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Facilities">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            Select Facilities
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                    <label>Known For</label>
                                    <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Known For">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            Select Known For
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                    <label>Venue Packages</label>
                                    <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Packages">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            Select Packages
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Opening Days &amp; Hours</label>
                                    <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Opening Days">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                            Select Opening Days
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 320px; overflow-y: auto; width: 100%;">
                                            <?php
                                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                            foreach ($days as $day): ?>
                                                <li class="mb-2 pb-2 border-bottom">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <input type="checkbox" id="chk-add-<?= $day ?>" onchange="toggleTimeInputs(this, '<?= $day ?>')" name="days[<?= $day ?>][open]">
                                                        <label for="chk-add-<?= $day ?>" class="mb-0 fw-semibold" style="cursor:pointer;"><?= $day ?></label>
                                                    </div>
                                                    <div id="inputs-<?= $day ?>" style="display:none; margin-top: 6px;">
                                                        <div class="row g-2">
                                                            <div class="col-6">
                                                                <label class="form-label mb-1" style="font-size:11px;">Open</label>
                                                                <input type="time" name="days[<?= $day ?>][start]" class="form-control form-control-sm" value="20:00">
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="form-label mb-1" style="font-size:11px;">Close</label>
                                                                <input type="time" name="days[<?= $day ?>][end]" class="form-control form-control-sm" value="04:00">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Similar Venues</label>
                                    <div class="dropdown cg-ven-multi-dd" data-bs-auto-close="outside" data-placeholder="Select Similar Venues">
                                        <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            Select Similar Venues
                                        </button>
                                        <ul class="dropdown-menu p-3" style="max-height: 220px; overflow-y: auto; width: 100%;">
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
                                    <label>Featured Order <small class="text-muted">(optional)</small></label>
                                    <input type="number" class="form-control" name="featuredorder" value="0" placeholder="0">
                                </div>
                            </div>
                        </div>

                        <!-- Row 7: Multi-Photo Venue Images -->
                        <div class="row">
                            <div class="col-md-12">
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

<script>
    function toggleTimeInputs(checkbox, day) {
        const el = document.getElementById('inputs-' + day);
        if (el) el.style.display = checkbox.checked ? 'block' : 'none';
    }

    (function () {
        function syncVenueMultiDdLabels() {
            document.querySelectorAll('.cg-ven-multi-dd').forEach(function (dd) {
                var btn = dd.querySelector('button.dropdown-toggle');
                if (!btn) return;
                var placeholder = dd.getAttribute('data-placeholder') || 'Select';
                var checked = dd.querySelectorAll('input[type="checkbox"]:checked').length;
                btn.textContent = checked > 0 ? (checked + ' Selected') : placeholder;
            });
        }
        document.addEventListener('DOMContentLoaded', syncVenueMultiDdLabels);
        document.addEventListener('change', function (e) {
            if (e.target && e.target.closest && e.target.closest('.cg-ven-multi-dd')) {
                syncVenueMultiDdLabels();
            }
        });

        function escHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function (m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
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
                return true;
            };

            // =====================================================================
            // Venue Place Search & Latitude/Longitude Reverse Geocoding Controller
            // =====================================================================
            (function initVenueGeocoder() {
                var $placeInput = $("#venuePlaceName");
                var $searchPlaceBtn = $("#searchPlaceBtn");
                var $placeSearchResults = $("#placeSearchResults");
                var $latInput = $("#venueLatitude");
                var $lngInput = $("#venueLongitude");
                var $addrInput = $("#venueAddress");
                var $fetchBtn = $("#fetchAddressBtn");
                var $feedbackWrap = $("#geocodeFeedbackWrap");
                var $statusBox = $("#geocodeStatusBox");
                var $breakdownBox = $("#geocodeBreakdownBox");
                if (!$placeInput.length || !$latInput.length || !$lngInput.length || !$addrInput.length) return;

                var geocodeTimer = null;
                var activeController = null;
                var searchController = null;
                var lastFetchedKey = "";

                function hidePlaceResults() {
                    $placeSearchResults.hide().empty();
                }

                function showGeoStatus(type, html) {
                    var clsMap = {
                        loading: "alert-info",
                        info: "alert-info",
                        success: "alert-success",
                        warning: "alert-warning",
                        error: "alert-danger"
                    };
                    $feedbackWrap.show();
                    $statusBox.removeClass("alert-info alert-success alert-warning alert-danger")
                        .addClass(clsMap[type] || "alert-info")
                        .html(html);
                }

                function computeSuggestedPlace(addr) {
                    if (!addr) return "";
                    if (addr.place_name && String(addr.place_name).trim() !== "") {
                        return String(addr.place_name).trim();
                    }
                    var venue = String(addr.venue_name || "").trim();
                    var area = String(addr.area || "").trim();
                    var street = String(addr.street_address || "").trim();
                    var city = String(addr.city || "").trim();
                    if (venue) {
                        if (area && venue.toLowerCase().indexOf(area.toLowerCase()) === -1) {
                            return venue + ", " + area;
                        }
                        return venue;
                    }
                    if (area && city && area.toLowerCase() !== city.toLowerCase()) {
                        return area + ", " + city;
                    }
                    if (street && city && street.toLowerCase() !== city.toLowerCase()) {
                        return street + ", " + city;
                    }
                    return area || street || city || "";
                }

                function providerBadgeHtml(provider) {
                    if (provider === "google") {
                        return '<span class="badge ms-1" style="background:#15803d; color:#fff;">Google Maps</span>';
                    }
                    if (provider === "openstreetmap") {
                        return '<span class="badge ms-1" style="background:#334155; color:#fff;">OpenStreetMap</span>';
                    }
                    return '<span class="badge ms-1" style="background:#475569; color:#fff;">Location Service</span>';
                }

                function renderGeoBreakdown(addr, previousPlaceName, appliedPlaceName) {
                    var fields = [
                        { label: "Venue / Building", val: addr.venue_name },
                        { label: "Street Address", val: addr.street_address },
                        { label: "Area / Locality", val: addr.area },
                        { label: "City", val: addr.city },
                        { label: "State", val: addr.state },
                        { label: "Country", val: addr.country },
                        { label: "Postal Code", val: addr.postal_code }
                    ];
                    var html = '<div class="row g-2">';
                    var any = false;
                    fields.forEach(function (f) {
                        if (f.val && String(f.val).trim() !== "") {
                            any = true;
                            html += '<div class="col-md-4 col-sm-6">'
                                + '<span style="color:#475569; font-weight:500;">' + escHtml(f.label) + ':</span> '
                                + '<strong style="color:#0f172a;">' + escHtml(f.val) + '</strong>'
                                + '</div>';
                        }
                    });
                    html += '</div>';

                    if (previousPlaceName && appliedPlaceName && previousPlaceName !== appliedPlaceName) {
                        html += '<div id="restorePlaceRow" class="mt-2 pt-2 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-top:1px solid #cbd5e1;">'
                            + '<span style="color:#334155;">Place Name updated to <strong style="color:#0f172a;">' + escHtml(appliedPlaceName) + '</strong> '
                            + '<span style="color:#64748b;">(was: ' + escHtml(previousPlaceName) + ')</span></span>'
                            + '<button type="button" class="btn btn-sm" id="restorePrevPlaceBtn" style="background:#ffffff; border:1px solid #94a3b8; color:#0f172a; font-weight:600; padding:2px 10px; font-size:12px;">Keep Previous Place Name</button>'
                            + '</div>';
                    }

                    if (any) {
                        $breakdownBox.html(html).show();
                        $("#restorePrevPlaceBtn").off("click").on("click", function () {
                            $placeInput.val(previousPlaceName);
                            $("#restorePlaceRow").remove();
                        });
                    } else {
                        $breakdownBox.hide().empty();
                    }
                }

                function maybeSplitLatLngPair($source) {
                    var val = ($source.val() || "").trim();
                    if (!val) return false;
                    var m = val.match(/^(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)$/);
                    if (m) {
                        $latInput.val(m[1]);
                        $lngInput.val(m[2]);
                        return true;
                    }
                    var d = val.match(/^(\d+(?:\.\d+)?)\s*°?\s*([NS])\s*[,;\s]\s*(\d+(?:\.\d+)?)\s*°?\s*([EW])$/i);
                    if (d) {
                        var latV = parseFloat(d[1]) * (d[2].toUpperCase() === "S" ? -1 : 1);
                        var lngV = parseFloat(d[3]) * (d[4].toUpperCase() === "W" ? -1 : 1);
                        $latInput.val(latV.toFixed(6));
                        $lngInput.val(lngV.toFixed(6));
                        return true;
                    }
                    var g = val.match(/(?:@|[?&](?:q|ll|query)=)(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/i);
                    if (g) {
                        $latInput.val(g[1]);
                        $lngInput.val(g[2]);
                        return true;
                    }
                    return false;
                }

                function maybeAutoSelectCity(addr) {
                    var $citySel = $('select[name="cityid"]');
                    if (!$citySel.length || ($citySel.val() && String($citySel.val()).trim() !== "")) return;
                    var cityRaw = String((addr && (addr.city || addr.state)) || "").trim().toLowerCase();
                    if (!cityRaw) return;
                    var ncrAliases = ["delhi", "new delhi", "gurugram", "gurgaon", "noida", "greater noida", "faridabad", "ghaziabad"];
                    var matchedVal = "";
                    $citySel.find("option").each(function () {
                        var optVal = $(this).val();
                        var optTxt = ($(this).text() || "").trim().toLowerCase();
                        if (!optVal) return;
                        if (optTxt === cityRaw || optTxt.indexOf(cityRaw) !== -1 || cityRaw.indexOf(optTxt) !== -1) {
                            matchedVal = optVal;
                            return false;
                        }
                        if (optTxt.indexOf("delhi") !== -1 && ncrAliases.indexOf(cityRaw) !== -1) {
                            matchedVal = optVal;
                        }
                    });
                    if (matchedVal) {
                        $citySel.val(matchedVal).trigger("change");
                    }
                }

                function applyResolvedLocation(addr, provider, statusPrefix) {
                    var prevPlace = ($placeInput.val() || "").trim();
                    var suggestedPlace = computeSuggestedPlace(addr);
                    if (addr.formatted_address) {
                        $addrInput.val(addr.formatted_address);
                    }
                    if (suggestedPlace) {
                        $placeInput.val(suggestedPlace);
                    }
                    maybeAutoSelectCity(addr);
                    showGeoStatus(
                        "success",
                        '<i class="fa fa-check-circle me-1"></i>' + escHtml(statusPrefix) + ' ' + providerBadgeHtml(provider) + ' — you may refine Place Name or Full Address manually below.'
                    );
                    renderGeoBreakdown(addr, prevPlace, suggestedPlace);
                }

                function fetchAddressFromCoords(forceRefresh) {
                    var latStr = ($latInput.val() || "").trim();
                    var lngStr = ($lngInput.val() || "").trim();
                    if (latStr === "" || lngStr === "") {
                        if (forceRefresh) {
                            $breakdownBox.hide().empty();
                            showGeoStatus("error", '<i class="fa fa-exclamation-circle me-1"></i>Please enter both Latitude and Longitude to fetch the place &amp; address.');
                        }
                        return;
                    }
                    var latNum = Number(latStr);
                    var lngNum = Number(lngStr);
                    if (!Number.isFinite(latNum) || !Number.isFinite(lngNum) || latNum < -90 || latNum > 90 || lngNum < -180 || lngNum > 180) {
                        $breakdownBox.hide().empty();
                        showGeoStatus("error", '<i class="fa fa-exclamation-circle me-1"></i>Invalid coordinates. Latitude must be between -90 and 90, and Longitude between -180 and 180.');
                        return;
                    }
                    if (Math.abs(latNum) < 0.00001 && Math.abs(lngNum) < 0.00001) {
                        if (forceRefresh) {
                            $breakdownBox.hide().empty();
                            showGeoStatus("error", '<i class="fa fa-exclamation-circle me-1"></i>Please enter real venue coordinates instead of 0.0, 0.0.');
                        }
                        return;
                    }
                    var coordKey = latNum.toFixed(6) + "," + lngNum.toFixed(6);
                    if (!forceRefresh && coordKey === lastFetchedKey) return;

                    if (activeController && typeof activeController.abort === "function") activeController.abort();
                    activeController = (typeof AbortController !== "undefined") ? new AbortController() : null;

                    hidePlaceResults();
                    $fetchBtn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin me-1"></i> Fetching...');
                    showGeoStatus("loading", '<i class="fa fa-spinner fa-spin me-1"></i>Resolving Place Name &amp; complete venue address for <strong>' + escHtml(latStr + ', ' + lngStr) + '</strong>...');

                    var url = "include/geocode_proxy.php?lat=" + encodeURIComponent(latStr) + "&lng=" + encodeURIComponent(lngStr);
                    fetch(url, {
                        method: "GET",
                        credentials: "same-origin",
                        signal: activeController ? activeController.signal : undefined
                    })
                    .then(function (resp) { return resp.json(); })
                    .then(function (data) {
                        $fetchBtn.prop("disabled", false).html('<i class="fa fa-map-pin me-1"></i> Fetch Address');
                        if (!data || !data.ok || !data.address) {
                            $breakdownBox.hide().empty();
                            showGeoStatus("error", '<i class="fa fa-exclamation-triangle me-1"></i>' + escHtml((data && data.message) || "Unable to resolve address for these coordinates. You can edit the address manually."));
                            return;
                        }
                        lastFetchedKey = coordKey;
                        applyResolvedLocation(data.address, data.provider, "Place Name & Address fetched automatically");
                    })
                    .catch(function (err) {
                        if (err && err.name === "AbortError") return;
                        $fetchBtn.prop("disabled", false).html('<i class="fa fa-map-pin me-1"></i> Fetch Address');
                        $breakdownBox.hide().empty();
                        showGeoStatus("error", '<i class="fa fa-exclamation-triangle me-1"></i>Could not connect to the geocoding service. Please retry or enter the address manually.');
                    });
                }

                function searchPlacesByName() {
                    var q = ($placeInput.val() || "").trim();
                    if (q.length < 2) {
                        hidePlaceResults();
                        showGeoStatus("error", '<i class="fa fa-exclamation-circle me-1"></i>Enter at least 2 characters in Place Name to search for a venue or location.');
                        $placeInput.focus();
                        return;
                    }
                    if (searchController && typeof searchController.abort === "function") searchController.abort();
                    searchController = (typeof AbortController !== "undefined") ? new AbortController() : null;

                    $searchPlaceBtn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin me-1"></i> Searching...');
                    showGeoStatus("loading", '<i class="fa fa-spinner fa-spin me-1"></i>Searching places matching <strong>' + escHtml(q) + '</strong>...');

                    var url = "include/geocode_proxy.php?mode=search&q=" + encodeURIComponent(q);
                    fetch(url, {
                        method: "GET",
                        credentials: "same-origin",
                        signal: searchController ? searchController.signal : undefined
                    })
                    .then(function (resp) { return resp.json(); })
                    .then(function (data) {
                        $searchPlaceBtn.prop("disabled", false).html('<i class="fa fa-search me-1"></i> Find Place');
                        if (!data || !data.ok || !Array.isArray(data.places) || data.places.length === 0) {
                            hidePlaceResults();
                            $breakdownBox.hide().empty();
                            showGeoStatus("error", '<i class="fa fa-exclamation-triangle me-1"></i>' + escHtml((data && data.message) || "No matching places found. Try adding city/area or enter Latitude & Longitude directly."));
                            return;
                        }
                        if (data.places.length === 1) {
                            var only = data.places[0];
                            $latInput.val(only.lat);
                            $lngInput.val(only.lng);
                            lastFetchedKey = Number(only.lat).toFixed(6) + "," + Number(only.lng).toFixed(6);
                            hidePlaceResults();
                            applyResolvedLocation(only.address, data.provider, "Place, Coordinates & Address fetched");
                            return;
                        }
                        showGeoStatus("info", '<i class="fa fa-map-marker-alt me-1"></i>Select a matching place from the list below to auto-fill Latitude, Longitude &amp; Full Address.');
                        var listHtml = "";
                        data.places.forEach(function (item, idx) {
                            var title = item.place_name || (item.address && item.address.venue_name) || q;
                            var subtitle = (item.address && item.address.formatted_address) || "";
                            listHtml += '<button type="button" class="place-search-item w-100 text-start border-0 bg-white px-3 py-2" data-idx="' + idx + '" '
                                + 'style="display:block; border-bottom:1px solid #e2e8f0 !important; cursor:pointer;">'
                                + '<div style="font-weight:600; color:#0f172a; font-size:13px;"><i class="fa fa-map-marker-alt text-danger me-1"></i>' + escHtml(title) + '</div>'
                                + '<div style="color:#475569; font-size:12px;">' + escHtml(subtitle) + '</div>'
                                + '<div style="color:#64748b; font-size:11px;">Lat: ' + escHtml(item.lat) + ' · Lng: ' + escHtml(item.lng) + '</div>'
                                + '</button>';
                        });
                        $placeSearchResults.html(listHtml).show();
                        $placeSearchResults.find(".place-search-item").on("mouseenter", function () {
                            $(this).css("background", "#f1f5f9");
                        }).on("mouseleave", function () {
                            $(this).css("background", "#ffffff");
                        }).on("click", function () {
                            var idx = parseInt($(this).attr("data-idx"), 10);
                            var chosen = data.places[idx];
                            if (!chosen) return;
                            $latInput.val(chosen.lat);
                            $lngInput.val(chosen.lng);
                            lastFetchedKey = Number(chosen.lat).toFixed(6) + "," + Number(chosen.lng).toFixed(6);
                            hidePlaceResults();
                            applyResolvedLocation(chosen.address, data.provider, "Place, Coordinates & Address fetched");
                        });
                    })
                    .catch(function (err) {
                        if (err && err.name === "AbortError") return;
                        $searchPlaceBtn.prop("disabled", false).html('<i class="fa fa-search me-1"></i> Find Place');
                        hidePlaceResults();
                        showGeoStatus("error", '<i class="fa fa-exclamation-triangle me-1"></i>Could not search places right now. Please try again or enter Latitude &amp; Longitude.');
                    });
                }

                function scheduleGeocode() {
                    clearTimeout(geocodeTimer);
                    geocodeTimer = setTimeout(function () {
                        fetchAddressFromCoords(false);
                    }, 650);
                }

                $latInput.on("input", function () {
                    if (maybeSplitLatLngPair($latInput)) {
                        fetchAddressFromCoords(true);
                        return;
                    }
                    scheduleGeocode();
                });
                $lngInput.on("input", function () {
                    if (maybeSplitLatLngPair($lngInput)) {
                        fetchAddressFromCoords(true);
                        return;
                    }
                    scheduleGeocode();
                });
                $latInput.on("change blur", function () {
                    clearTimeout(geocodeTimer);
                    if (maybeSplitLatLngPair($latInput)) {
                        fetchAddressFromCoords(true);
                        return;
                    }
                    fetchAddressFromCoords(false);
                });
                $lngInput.on("change blur", function () {
                    clearTimeout(geocodeTimer);
                    if (maybeSplitLatLngPair($lngInput)) {
                        fetchAddressFromCoords(true);
                        return;
                    }
                    fetchAddressFromCoords(false);
                });
                $fetchBtn.on("click", function () {
                    clearTimeout(geocodeTimer);
                    fetchAddressFromCoords(true);
                });
                $searchPlaceBtn.on("click", function () {
                    searchPlacesByName();
                });
                $placeInput.on("keydown", function (e) {
                    if (e.key === "Enter") {
                        e.preventDefault();
                        searchPlacesByName();
                    } else if (e.key === "Escape") {
                        hidePlaceResults();
                    }
                });
                $(document).on("click", function (e) {
                    if (!$(e.target).closest("#venuePlaceName, #searchPlaceBtn, #placeSearchResults").length) {
                        hidePlaceResults();
                    }
                });
            })();
        });
    })();
</script>
</body>
</html>