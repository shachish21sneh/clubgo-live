<?php
include 'include/top.php';
include 'include/sidebar.php';

$isEdit = isset($_GET['id']) && (int)$_GET['id'] > 0;
$editId = $isEdit ? (int)$_GET['id'] : 0;
$data = [];
if ($isEdit) {
    $res = $event->query("SELECT * FROM tbl_event WHERE id = $editId LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $data = $res->fetch_assoc();
    } else {
        $isEdit = false;
        $editId = 0;
    }
}

$selectedVenId = (int)($data['loc_id'] ?? 0);
$selectedSimIds = !empty($data['similer_event']) ? array_filter(array_map('trim', explode(',', (string)$data['similer_event']))) : [];
$selectedCatIds = !empty($data['cid']) ? array_filter(array_map('trim', explode(',', (string)$data['cid']))) : [];

cg_ensure_venue_location_columns($event);
$venuesList = [];
$vRes = $event->query("SELECT loc_id, loc_title, place_name, loc_address, latitude, longtitude, loc_open_close FROM tbl_veneu ORDER BY loc_title ASC");
if ($vRes) while ($v = $vRes->fetch_assoc()) $venuesList[] = $v;

$evLocInit = $isEdit ? cg_resolve_event_location($event, $data) : [
    'place_name' => '',
    'address'    => '',
    'latitude'   => '',
    'longtitude' => '',
];

$similarList = [];
$simSql = $isEdit
    ? "SELECT id, title FROM tbl_event WHERE status=1 AND id != $editId ORDER BY id DESC"
    : "SELECT id, title FROM tbl_event WHERE status=1 ORDER BY id DESC";
$sRes = $event->query($simSql);
if ($sRes) while ($sr = $sRes->fetch_assoc()) $similarList[] = $sr;

$categoriesList = [];
$cRes = $event->query("SELECT id, title FROM tbl_cat ORDER BY id ASC");
if ($cRes) while ($cr = $cRes->fetch_assoc()) $categoriesList[] = $cr;

$priceStatusVal = $isEdit ? (string)($data['payment_type'] ?? 'F') : 'F';
$nonBookingVal = $isEdit ? strtoupper(trim((string)($data['non_booking'] ?? 'FALSE'))) : 'FALSE';
$isNonBookingYes = ($nonBookingVal === 'TRUE');
$statusVal = $isEdit ? (int)($data['status'] ?? 1) : 1;
$priorityVal = $isEdit
    ? max(1, (int)($data['priority'] ?? 1))
    : ((int)$event->query("SELECT COALESCE(MAX(priority), 0) + 1 FROM tbl_event")->fetch_row()[0]);

cg_ensure_dress_code_tables($event);
cg_ensure_event_floor_plan_table($event);
$eventMenuPresets = cg_get_menu_category_presets($event);
$existingEventMenuAlbums = $isEdit ? cg_fetch_event_menu_albums($event, $editId, false)['albums'] : [];
$initialVenueMenuPayload = ($selectedVenId > 0) ? cg_get_venue_menu_preview_payload($event, $selectedVenId) : null;
$existingEventDressData = $isEdit ? cg_fetch_event_dress_albums($event, $editId, (string)($data['dress_img'] ?? ''), false) : ['albums' => [], 'flat' => []];
$existingEventDressAlbums = $existingEventDressData['albums'];
$existingEventFloorItems = $isEdit ? cg_fetch_event_floor_plans($event, $editId, (string)($data['floor_img'] ?? ''), false)['items'] : [];
$existingEventGalleryItems = $isEdit ? cg_fetch_event_extra_media($event, $editId, 'tbl_gallery') : [];
$existingEventCoverItems = $isEdit ? cg_fetch_event_extra_media($event, $editId, 'tbl_cover') : [];
?>
<div class="content-body">
    <div class="container-fluid">
        <div class="form-head d-flex flex-wrap align-items-center">
            <div class="me-auto">
                <h2 class="font-w600 mb-0"><?php echo $isEdit ? 'Edit Event' : 'Add New Event'; ?></h2>
                <small style="color:#64748b; font-size:12.5px;">
                    <?php echo $isEdit ? ('Updating Event #' . $editId . ' — ' . htmlspecialchars($data['title'] ?? '')) : 'Fill in event details, schedule, venue, media, and booking settings.'; ?>
                </small>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?php echo $isEdit ? 'Event Details (Edit)' : 'Event Details (Create)'; ?></h4>
                        <span class="badge <?php echo $isEdit ? 'badge-info' : 'badge-primary'; ?>" style="font-size:11.5px; padding:5px 10px;">
                            <?php echo $isEdit ? ('ID #' . $editId) : 'New Event'; ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="type" value="<?php echo $isEdit ? 'edit_event' : 'add_events'; ?>" />
                            <?php if ($isEdit): ?>
                                <input type="hidden" name="id" value="<?php echo $editId; ?>" />
                            <?php endif; ?>

                            <!-- Section 1: Basic Information -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fa fa-info-circle"></i>
                                    <span>Basic Information</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Event Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="title"
                                                value="<?php echo htmlspecialchars($data['title'] ?? '', ENT_QUOTES); ?>"
                                                placeholder="e.g. Friday Bollywood Night" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Priority <span class="text-danger">*</span></label>
                                            <input type="number" min="1" class="form-control" name="priority"
                                                value="<?php echo $priorityVal; ?>" placeholder="1" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Publish Status <span class="text-danger">*</span></label>
                                            <select name="status" class="form-control" required>
                                                <option value="1" <?php echo ($statusVal === 1) ? 'selected' : ''; ?>>Publish</option>
                                                <option value="0" <?php echo ($statusVal === 0) ? 'selected' : ''; ?>>Unpublish</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Event Category</label>
                                            <div class="dropdown" data-bs-auto-close="outside">
                                                <button class="btn dropdown-toggle w-100" type="button" id="catDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <span class="dd-label"><?php echo count($selectedCatIds) > 0 ? (count($selectedCatIds) . ' Selected') : 'Select Category'; ?></span>
                                                </button>
                                                <ul class="dropdown-menu" style="max-height: 220px; overflow-y: auto;">
                                                    <?php foreach ($categoriesList as $cat):
                                                        $checked = in_array((string)$cat['id'], $selectedCatIds, true) ? 'checked' : '';
                                                    ?>
                                                    <li>
                                                        <label class="dropdown-item">
                                                            <input type="checkbox" class="cat-chk" name="cid[]" value="<?php echo (int)$cat['id']; ?>" <?php echo $checked; ?>>
                                                            <span><?php echo htmlspecialchars($cat['title']); ?></span>
                                                        </label>
                                                    </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 2: Date & Time Schedule (Clean 4-column single row) -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fa fa-calendar-alt"></i>
                                    <span>Schedule (Date &amp; Time)</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-3 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                            <input type="date" name="sdate" class="form-control"
                                                value="<?php echo htmlspecialchars($data['sdate'] ?? '', ENT_QUOTES); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">End Date <span class="text-danger">*</span></label>
                                            <input type="date" name="edate" class="form-control"
                                                value="<?php echo htmlspecialchars($data['edate'] ?? '', ENT_QUOTES); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Start Time <span class="text-danger">*</span></label>
                                            <input type="time" name="stime" class="form-control"
                                                value="<?php echo htmlspecialchars($data['stime'] ?? '', ENT_QUOTES); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">End Time <span class="text-danger">*</span></label>
                                            <input type="time" name="etime" class="form-control"
                                                value="<?php echo htmlspecialchars($data['etime'] ?? '', ENT_QUOTES); ?>" required>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 3: Venue & Location -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fa fa-map-marker-alt"></i>
                                    <span>Venue &amp; Location</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Select Venue</label>
                                            <select id="venueDropdown" name="loc_id" class="form-control select2-single">
                                                <option value="">Select Venue</option>
                                                <?php foreach ($venuesList as $venue):
                                                    $isSel = ((int)$venue['loc_id'] === $selectedVenId) ? 'selected' : '';
                                                    $vLoc = cg_resolve_venue_location($venue);
                                                ?>
                                                <option value="<?php echo (int)$venue['loc_id']; ?>"
                                                    data-venue-title="<?php echo htmlspecialchars($venue['loc_title'], ENT_QUOTES); ?>"
                                                    data-place-name="<?php echo htmlspecialchars($vLoc['place_name'], ENT_QUOTES); ?>"
                                                    data-address="<?php echo htmlspecialchars($vLoc['address'], ENT_QUOTES); ?>"
                                                    data-lat="<?php echo htmlspecialchars($vLoc['latitude'], ENT_QUOTES); ?>"
                                                    data-lng="<?php echo htmlspecialchars($vLoc['longtitude'], ENT_QUOTES); ?>" <?php echo $isSel; ?>>
                                                    <?php echo htmlspecialchars($venue['loc_title']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Similar Events</label>
                                            <div class="dropdown" data-bs-auto-close="outside">
                                                <button class="btn dropdown-toggle w-100" type="button" id="simDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <span class="dd-label"><?php echo count($selectedSimIds) > 0 ? (count($selectedSimIds) . ' Event(s) Selected') : 'Select Similar Events'; ?></span>
                                                </button>
                                                <ul class="dropdown-menu" style="max-height: 220px; overflow-y: auto;">
                                                    <?php foreach ($similarList as $sim):
                                                        $checked = in_array((string)$sim['id'], $selectedSimIds, true) ? 'checked' : '';
                                                    ?>
                                                    <li>
                                                        <label class="dropdown-item">
                                                            <input type="checkbox" class="sim-chk" name="smiler_event_id[]" value="<?php echo (int)$sim['id']; ?>" <?php echo $checked; ?>>
                                                            <span><?php echo htmlspecialchars($sim['title']); ?></span>
                                                        </label>
                                                    </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3 position-relative">
                                            <label class="form-label">Place Name <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="pname" id="eventPlaceName"
                                                    value="<?php echo htmlspecialchars($evLocInit['place_name'] ?? '', ENT_QUOTES); ?>"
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
                                            <input type="text" class="form-control" name="latitude" id="eventLatitude"
                                                value="<?php echo htmlspecialchars($evLocInit['latitude'] ?? '', ENT_QUOTES); ?>"
                                                placeholder="e.g. 28.5494" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Longitude <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="longtitude" id="eventLongitude"
                                                value="<?php echo htmlspecialchars($evLocInit['longtitude'] ?? '', ENT_QUOTES); ?>"
                                                placeholder="e.g. 77.2515" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2 col-sm-12 d-flex align-items-end">
                                        <div class="form-group mb-3 w-100">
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
                                            <textarea class="form-control" rows="2" name="address" id="eventAddress" placeholder="Enter Latitude & Longitude to auto-fetch complete venue address, or type manually" required><?php echo htmlspecialchars($evLocInit['address'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 4: Event Media Uploads (Multi-Photo 4-column card grid) -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fa fa-images"></i>
                                    <span>Event Media</span>
                                </div>
                                <style>
                                    .cg-em-card {
                                        height: 100%;
                                        display: flex;
                                        flex-direction: column;
                                        justify-content: space-between;
                                        gap: 8px;
                                    }
                                    .cg-em-head {
                                        display: flex;
                                        align-items: center;
                                        justify-content: space-between;
                                        gap: 6px;
                                        flex-wrap: wrap;
                                    }
                                    .cg-em-multi-grid {
                                        display: flex;
                                        flex-wrap: wrap;
                                        gap: 6px;
                                        min-height: 82px;
                                        max-height: 180px;
                                        overflow-y: auto;
                                        padding: 6px;
                                        background: #f8fafc;
                                        border: 1px dashed #cbd5e1;
                                        border-radius: 8px;
                                        align-content: flex-start;
                                    }
                                    .cg-em-tile {
                                        position: relative;
                                        width: 58px;
                                        height: 68px;
                                        border-radius: 6px;
                                        overflow: hidden;
                                        border: 1px solid #cbd5e1;
                                        background: #fff;
                                        flex-shrink: 0;
                                    }
                                    .cg-em-tile img {
                                        width: 100%;
                                        height: 100%;
                                        object-fit: cover;
                                        display: block;
                                        cursor: pointer;
                                    }
                                    .cg-em-tile-del {
                                        position: absolute;
                                        top: 2px;
                                        right: 2px;
                                        width: 18px;
                                        height: 18px;
                                        border-radius: 50%;
                                        border: none;
                                        background: rgba(220, 38, 38, 0.92);
                                        color: #fff;
                                        font-size: 11px;
                                        line-height: 18px;
                                        text-align: center;
                                        padding: 0;
                                        cursor: pointer;
                                    }
                                    .cg-em-primary-tag {
                                        position: absolute;
                                        left: 2px;
                                        bottom: 2px;
                                        background: rgba(15, 23, 42, 0.78);
                                        color: #fff;
                                        font-size: 9px;
                                        font-weight: 700;
                                        padding: 1px 4px;
                                        border-radius: 4px;
                                    }
                                    .cg-em-empty {
                                        width: 100%;
                                        min-height: 66px;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        font-size: 12px;
                                        color: #64748b;
                                        text-align: center;
                                    }
                                    .cg-em-picker-btn {
                                        width: 100%;
                                        font-size: 12.5px;
                                        font-weight: 600;
                                        border-radius: 8px;
                                        cursor: pointer;
                                    }
                                    .cg-em-picker-btn:hover,
                                    .cg-adm-cat-card label.btn:hover {
                                        color: #ffffff !important;
                                    }
                                    .cg-ven-menu-inherit-box {
                                        background: #ffffff;
                                        border: 1.5px solid #86efac;
                                        border-radius: 10px;
                                        padding: 13px 14px;
                                        margin-bottom: 12px;
                                    }
                                    .cg-ven-menu-inherit-box.is-override {
                                        border-color: #c7d2fe;
                                        background: #eef2ff;
                                    }
                                    .cg-ven-menu-inherit-box.is-empty {
                                        border-color: #cbd5e1;
                                        border-style: dashed;
                                        background: #ffffff;
                                        padding: 10px 13px;
                                    }
                                    .cg-ven-menu-inherit-head {
                                        display: flex;
                                        align-items: flex-start;
                                        justify-content: space-between;
                                        flex-wrap: wrap;
                                        gap: 10px;
                                        margin-bottom: 10px;
                                    }
                                    .cg-ven-menu-inherit-title {
                                        font-size: 13px;
                                        font-weight: 700;
                                        color: #0f172a;
                                        display: flex;
                                        align-items: center;
                                        flex-wrap: wrap;
                                        gap: 6px;
                                    }
                                    .cg-ven-menu-inherit-sub {
                                        font-size: 12px;
                                        color: #475569;
                                        margin-top: 3px;
                                    }
                                    .cg-ven-menu-pdf-chip {
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 8px;
                                        padding: 7px 12px;
                                        border-radius: 8px;
                                        background: #f8fafc;
                                        border: 1px solid #cbd5e1;
                                        font-size: 12px;
                                        font-weight: 600;
                                        color: #0f172a;
                                        text-decoration: none;
                                        margin-top: 6px;
                                    }
                                    .cg-ven-menu-pdf-chip:hover {
                                        background: #f1f5f9;
                                        color: #e91e63;
                                    }
                                </style>

                                <div class="row g-3 mb-2">
                                    <!-- 1. Event Images (Primary + Multiple Gallery Photos) -->
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="adm-upload-card cg-em-card" data-em-card="cat_img">
                                            <div class="cg-em-head">
                                                <label class="form-label mb-0">Event Images <?php echo !$isEdit ? '<span class="text-danger">*</span>' : ''; ?></label>
                                                <span class="badge bg-secondary cg-em-badge" style="font-size:10px;">Multi-photo</span>
                                            </div>
                                            <div class="cg-em-multi-grid" id="grid_cat_img" data-empty-text="Select 1 or multiple event images">
                                                <?php if (!empty($data['img'])): ?>
                                                <div class="cg-em-tile cg-em-existing cg-adm-thumb-tile" id="eventMainPhotoTile">
                                                    <img src="<?php echo htmlspecialchars($data['img']); ?>" alt="Event Image" onclick='cgPreviewAlbumImage(<?php echo json_encode($data["img"]); ?>, "Event Primary Image")'>
                                                    <span class="cg-em-primary-tag">Main</span>
                                                    <button type="button" class="cg-em-tile-del" title="Delete main event image" onclick="cgDeleteExistingAlbumPhoto(this, 'event_main', 0, <?php echo $editId; ?>)">&times;</button>
                                                </div>
                                                <?php endif; ?>
                                                <?php foreach ($existingEventGalleryItems as $gIt): ?>
                                                <div class="cg-em-tile cg-em-existing cg-adm-thumb-tile" data-item-id="<?php echo (int)$gIt['id']; ?>">
                                                    <img src="<?php echo htmlspecialchars($gIt['img']); ?>" alt="Event Gallery" onclick='cgPreviewAlbumImage(<?php echo json_encode($gIt["img"]); ?>, "Event Image")'>
                                                    <button type="button" class="cg-em-tile-del" title="Delete photo" onclick="cgDeleteExistingAlbumPhoto(this, 'event_gallery', <?php echo (int)$gIt['id']; ?>, <?php echo $editId; ?>)">&times;</button>
                                                </div>
                                                <?php endforeach; ?>
                                                <?php if (empty($data['img']) && empty($existingEventGalleryItems)): ?>
                                                <div class="cg-em-empty">Select 1 or multiple event images</div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <input type="file" id="inp_cat_img" name="cat_img[]" accept=".jpg,.jpeg,.png,.webp,image/*" multiple style="display:none;" <?php echo !$isEdit ? 'data-required-add="1" data-label="Event Image"' : ''; ?>>
                                                <label for="inp_cat_img" class="btn btn-outline-primary btn-sm cg-em-picker-btn mb-0">
                                                    <i class="fa fa-plus-circle me-1"></i> Select Photos
                                                </label>
                                                <small class="text-muted d-block mt-1" style="font-size:11px;">1st photo is main image; extras added to Event Gallery.</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2. Cover Images (Primary + Multiple Cover Photos) -->
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="adm-upload-card cg-em-card" data-em-card="cover_img">
                                            <div class="cg-em-head">
                                                <label class="form-label mb-0">Cover Images <?php echo !$isEdit ? '<span class="text-danger">*</span>' : ''; ?></label>
                                                <span class="badge bg-secondary cg-em-badge" style="font-size:10px;">Multi-photo</span>
                                            </div>
                                            <div class="cg-em-multi-grid" id="grid_cover_img" data-empty-text="Select 1 or multiple cover photos">
                                                <?php if (!empty($data['cover_img'])): ?>
                                                <div class="cg-em-tile cg-em-existing cg-adm-thumb-tile" id="eventCoverMainTile">
                                                    <img src="<?php echo htmlspecialchars($data['cover_img']); ?>" alt="Cover Image" onclick='cgPreviewAlbumImage(<?php echo json_encode($data["cover_img"]); ?>, "Primary Cover Image")'>
                                                    <span class="cg-em-primary-tag">Main</span>
                                                    <button type="button" class="cg-em-tile-del" title="Delete main cover image" onclick="cgDeleteExistingAlbumPhoto(this, 'event_cover_main', 0, <?php echo $editId; ?>)">&times;</button>
                                                </div>
                                                <?php endif; ?>
                                                <?php foreach ($existingEventCoverItems as $cIt): ?>
                                                <div class="cg-em-tile cg-em-existing cg-adm-thumb-tile" data-item-id="<?php echo (int)$cIt['id']; ?>">
                                                    <img src="<?php echo htmlspecialchars($cIt['img']); ?>" alt="Cover Photo" onclick='cgPreviewAlbumImage(<?php echo json_encode($cIt["img"]); ?>, "Cover Image")'>
                                                    <button type="button" class="cg-em-tile-del" title="Delete cover" onclick="cgDeleteExistingAlbumPhoto(this, 'event_cover', <?php echo (int)$cIt['id']; ?>, <?php echo $editId; ?>)">&times;</button>
                                                </div>
                                                <?php endforeach; ?>
                                                <?php if (empty($data['cover_img']) && empty($existingEventCoverItems)): ?>
                                                <div class="cg-em-empty">Select 1 or multiple cover photos</div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <input type="file" id="inp_cover_img" name="cover_img[]" accept=".jpg,.jpeg,.png,.webp,image/*" multiple style="display:none;" <?php echo !$isEdit ? 'data-required-add="1" data-label="Cover Image"' : ''; ?>>
                                                <label for="inp_cover_img" class="btn btn-outline-primary btn-sm cg-em-picker-btn mb-0">
                                                    <i class="fa fa-plus-circle me-1"></i> Select Photos
                                                </label>
                                                <small class="text-muted d-block mt-1" style="font-size:11px;">1st photo is main cover; extras added to Cover Slider.</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 3. Dress Code Images (Multiple Photos) -->
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="adm-upload-card cg-em-card" data-em-card="dress_img">
                                            <div class="cg-em-head">
                                                <label class="form-label mb-0">Dress Code (Optional)</label>
                                                <span class="badge bg-secondary cg-em-badge" style="font-size:10px;">Multi-photo</span>
                                            </div>
                                            <div class="cg-em-multi-grid" id="grid_dress_img" data-empty-text="Optional: select multiple dress code photos">
                                                <?php if (!empty($existingEventDressData['flat'])): ?>
                                                    <?php foreach ($existingEventDressData['flat'] as $dIt): ?>
                                                    <div class="cg-em-tile cg-em-existing cg-adm-thumb-tile" data-dress-id="<?php echo (int)$dIt['id']; ?>">
                                                        <img src="<?php echo htmlspecialchars($dIt['dress_img']); ?>" alt="Dress Code" onclick='cgPreviewAlbumImage(<?php echo json_encode($dIt["dress_img"]); ?>, <?php echo json_encode("Dress Code — " . ($dIt["dress_title"] ?? "")); ?>)'>
                                                        <button type="button" class="cg-em-tile-del" title="Delete photo" onclick="cgDeleteExistingAlbumPhoto(this, 'event_dress', <?php echo (int)$dIt['id']; ?>, <?php echo $editId; ?>)">&times;</button>
                                                    </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                <div class="cg-em-empty">Optional: select multiple dress code photos</div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <input type="file" id="inp_dress_img" name="dress_img[]" accept=".jpg,.jpeg,.png,.webp,image/*" multiple style="display:none;">
                                                <label for="inp_dress_img" class="btn btn-outline-primary btn-sm cg-em-picker-btn mb-0">
                                                    <i class="fa fa-plus-circle me-1"></i> Select Photos
                                                </label>
                                                <small class="text-muted d-block mt-1" style="font-size:11px;">Upload multiple general photos here or by Men/Women below.</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 4. Floor Plan Images (Multiple Photos) -->
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="adm-upload-card cg-em-card" data-em-card="floor_img">
                                            <div class="cg-em-head">
                                                <label class="form-label mb-0">Floor Plan (Optional)</label>
                                                <span class="badge bg-secondary cg-em-badge" style="font-size:10px;">Multi-photo</span>
                                            </div>
                                            <div class="cg-em-multi-grid" id="grid_floor_img" data-empty-text="Optional: select multiple floor plan photos">
                                                <?php if (!empty($existingEventFloorItems)): ?>
                                                    <?php foreach ($existingEventFloorItems as $fIt): ?>
                                                    <div class="cg-em-tile cg-em-existing cg-adm-thumb-tile" data-item-id="<?php echo (int)$fIt['id']; ?>">
                                                        <img src="<?php echo htmlspecialchars($fIt['img']); ?>" alt="Floor Plan" onclick='cgPreviewAlbumImage(<?php echo json_encode($fIt["img"]); ?>, "Floor Plan")'>
                                                        <button type="button" class="cg-em-tile-del" title="Delete floor plan" onclick="cgDeleteExistingAlbumPhoto(this, 'event_floor', <?php echo (int)$fIt['id']; ?>, <?php echo $editId; ?>)">&times;</button>
                                                    </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                <div class="cg-em-empty">Optional: select multiple floor plan photos</div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <input type="file" id="inp_floor_img" name="floor_img[]" accept=".jpg,.jpeg,.png,.webp,image/*" multiple style="display:none;">
                                                <label for="inp_floor_img" class="btn btn-outline-primary btn-sm cg-em-picker-btn mb-0">
                                                    <i class="fa fa-plus-circle me-1"></i> Select Photos
                                                </label>
                                                <small class="text-muted d-block mt-1" style="font-size:11px;">Upload multiple floor layouts, VIP table maps, or levels.</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Categorized Multi-Photo Event Menu Albums (Food, Bar, Drinks, etc.) -->
                                <div class="mt-3">
                                <?php
                                $albumWidgetConfig = [
                                    'widget_id'       => 'eventMenuAlbums',
                                    'field_prefix'    => 'menu_album',
                                    'entity_type'     => 'event_menu',
                                    'entity_id'       => $editId,
                                    'title'           => 'Event Menu Photos (Food, Bar, Drinks, etc.)',
                                    'subtitle'        => 'Upload multiple menu photos per category. Displayed as stacked albums on Website & Mobile App.',
                                    'icon'            => 'fa-cutlery',
                                    'default_cats'    => ['Food', 'Bar', 'Drinks'],
                                    'quick_cats'      => $eventMenuPresets,
                                    'existing_albums' => $existingEventMenuAlbums,
                                    'item_unit'       => 'page',
                                ];
                                include 'include/album_uploader_widget.php';
                                ?>
                                </div>

                                <!-- Categorized Multi-Photo Dress Code Albums (Men, Women, etc.) -->
                                <div>
                                <?php
                                $albumWidgetConfig = [
                                    'widget_id'       => 'eventDressAlbums',
                                    'field_prefix'    => 'dress_album',
                                    'entity_type'     => 'event_dress',
                                    'entity_id'       => $editId,
                                    'title'           => 'Dress Code Photos (Men, Women, etc.)',
                                    'subtitle'        => 'Upload multiple dress code photos per category (e.g. Men, Women, Couple). Displayed on Website & Mobile App.',
                                    'icon'            => 'fa-users',
                                    'default_cats'    => ['Men', 'Women'],
                                    'quick_cats'      => ['Men', 'Women', 'Couple', 'Smart Casual'],
                                    'existing_albums' => $existingEventDressAlbums,
                                    'item_unit'       => 'photo',
                                ];
                                include 'include/album_uploader_widget.php';
                                ?>
                                </div>
                            </div>

                            <!-- Section 5: Pricing & Booking / RSVP Settings -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fa fa-ticket"></i>
                                    <span>Pricing &amp; Booking Mode</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Price Type <span class="text-danger">*</span></label>
                                            <div class="adm-radio-group">
                                                <label class="adm-radio-pill" for="price_free">
                                                    <input type="radio" id="price_free" name="price_status" value="F" <?php echo ($priceStatusVal === 'F') ? 'checked' : ''; ?> required>
                                                    <span>Free / Guestlist</span>
                                                </label>
                                                <label class="adm-radio-pill" for="price_paid">
                                                    <input type="radio" id="price_paid" name="price_status" value="P" <?php echo ($priceStatusVal === 'P') ? 'checked' : ''; ?>>
                                                    <span>Paid Event</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Non-Booking (Direct RSVP) <span class="text-danger">*</span></label>
                                            <div class="adm-radio-group">
                                                <label class="adm-radio-pill" for="nonbooking_no">
                                                    <input type="radio" id="nonbooking_no" name="non_booking" value="FALSE" <?php echo !$isNonBookingYes ? 'checked' : ''; ?> onclick="toggleDiv(false)" required>
                                                    <span>No (Ticket Booking)</span>
                                                </label>
                                                <label class="adm-radio-pill" for="nonbooking_yes">
                                                    <input type="radio" id="nonbooking_yes" name="non_booking" value="TRUE" <?php echo $isNonBookingYes ? 'checked' : ''; ?> onclick="toggleDiv(true)">
                                                    <span>Yes (RSVP Call / Link)</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- RSVP Contact Details (Shown immediately right here when Non-Booking = Yes) -->
                                <div id="extraFields" style="display: <?php echo $isNonBookingYes ? 'block' : 'none'; ?>; padding-top:8px; border-top:1px dashed #e2e8f0; margin-top:4px;">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">RSVP Phone Number</label>
                                                <input type="text" class="form-control clear-on-hide" name="user_number"
                                                    value="<?php echo htmlspecialchars($data['user_number'] ?? '', ENT_QUOTES); ?>"
                                                    placeholder="e.g. 9999030363">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">RSVP WhatsApp / Booking Link</label>
                                                <input type="text" class="form-control clear-on-hide" name="user_link"
                                                    value="<?php echo htmlspecialchars($data['user_link'] ?? '', ENT_QUOTES); ?>"
                                                    placeholder="e.g. https://wa.me/919999030363">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 6: Description, Disclaimer, Menu & Terms -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fa fa-align-left"></i>
                                    <span>Content, Menu &amp; Policies</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Event Description</label>
                                            <textarea class="form-control cg-rich-editor" data-editor-height="210" rows="5" id="cdesc" name="cdesc" placeholder="Describe the event vibe, artists, music & highlights..."><?php echo htmlspecialchars($data['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Event Disclaimer</label>
                                            <textarea class="form-control cg-rich-editor" data-editor-height="210" rows="5" id="disclaimer" name="disclaimer" placeholder="Important guest advisory or venue disclaimer..."><?php echo htmlspecialchars($data['disclaimer'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Menu Description</label>
                                            <textarea class="form-control cg-rich-editor" data-editor-height="210" rows="4" id="menudesc" name="menudesc" placeholder="Highlight drinks, food packages, VIP tables..."><?php echo htmlspecialchars($data['menu_description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Terms &amp; Conditions</label>
                                            <textarea class="form-control cg-rich-editor" data-editor-height="210" rows="4" id="terms" name="terms" placeholder="Club rules, age limit (21+), entry guidelines..."><?php echo htmlspecialchars($data['term_and_condition'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 7: Custom Headlines -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fa fa-bullhorn"></i>
                                    <span>Custom Headlines</span>
                                </div>
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-5">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Headline Title</label>
                                            <input type="text" class="form-control" name="headline_title" id="headline_title" placeholder="e.g. Entry Detail">
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Headline Description</label>
                                            <input type="text" class="form-control" name="headline_desc" id="headline_desc" placeholder="e.g. Free entry for couples till 11 PM">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-3">
                                            <button type="button" class="btn btn-secondary w-100" style="height:40px; border-radius:8px; font-weight:600;" onclick="addHeadline()">
                                                <i class="fa fa-plus me-1"></i> Add
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div id="headlineListHeading" style="display:none; font-size:12px; font-weight:700; text-transform:uppercase; color:#64748b; margin-top:4px;">Added Headlines</div>
                                <div id="headlineList" class="adm-headline-grid"></div>
                                <input type="hidden" name="headline_list_json" id="headline_list_json" value="<?php echo htmlspecialchars($data['headline_json'] ?? '', ENT_QUOTES); ?>">
                            </div>

                            <!-- Section 8: SEO & Social Meta -->
                            <?php
                            $seoRow = $data ?? [];
                            $seoConfig = [
                                'show_slug'     => true,
                                'url_prefix'    => cg_absolute_url('event/'),
                                'default_title' => !empty($data['title']) ? ($data['title'] . ' - ClubGo') : 'Event Name - ClubGo',
                                'default_desc'  => !empty($data['description']) ? mb_substr(trim(strip_tags((string)$data['description'])), 0, 155) : 'Book passes, VIP tables & free guestlist on ClubGo.',
                            ];
                            include 'include/seo_form_fields.php';
                            ?>

                            <!-- Action Footer Bar -->
                            <div class="adm-form-footer">
                                <a href="list_events.php" class="btn btn-outline-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-check"></i>
                                    <span><?php echo $isEdit ? 'Update Event' : 'Add Event'; ?></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
    var isEdit = <?php echo $isEdit ? 'true' : 'false'; ?>;

    function toggleDiv(show) {
        var box = document.getElementById("extraFields");
        if (box) box.style.display = show ? "block" : "none";
        if (!show && !isEdit) {
            document.querySelectorAll(".clear-on-hide").forEach(function (input) { input.value = ""; });
        }
    }

    function previewUpload(input, previewId) {
        var container = document.getElementById(previewId);
        if (!container || !input.files || !input.files[0]) return;
        var reader = new FileReader();
        reader.onload = function (e) {
            container.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
        };
        reader.readAsDataURL(input.files[0]);
    }

    var headlines = [];

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function addHeadline() {
        var titleEl = document.getElementById("headline_title");
        var descEl = document.getElementById("headline_desc");
        var title = titleEl.value.trim();
        var desc = descEl.value.trim();
        if (title && desc) {
            headlines.push({ title: title, description: desc });
            updateHeadlineList();
            titleEl.value = '';
            descEl.value = '';
            titleEl.focus();
        }
    }

    function removeHeadline(index) {
        headlines.splice(index, 1);
        updateHeadlineList();
    }

    function updateHeadlineList() {
        var container = document.getElementById("headlineList");
        var heading = document.getElementById("headlineListHeading");
        container.innerHTML = "";

        headlines.forEach(function (h, index) {
            container.innerHTML +=
                '<div class="adm-headline-chip">' +
                    '<div><h6>' + escapeHtml(h.title) + '</h6><p>' + escapeHtml(h.description) + '</p></div>' +
                    '<button type="button" class="btn btn-danger btn-xs sharp flex-shrink-0" onclick="removeHeadline(' + index + ')" title="Remove">' +
                        '<i class="fa fa-trash"></i>' +
                    '</button>' +
                '</div>';
        });

        heading.style.display = headlines.length > 0 ? 'block' : 'none';
        document.getElementById("headline_list_json").value = JSON.stringify(headlines);
    }

    window.addEventListener('DOMContentLoaded', function () {
        var dbValue = document.getElementById("headline_list_json").value;
        if (dbValue) {
            try {
                var parsed = JSON.parse(dbValue);
                if (Array.isArray(parsed)) {
                    headlines = parsed;
                    updateHeadlineList();
                }
            } catch (e) {}
        }

        // Update multi-checkbox dropdown button counts live
        function syncDropCount(chkSel, btnId, emptyText, suffix) {
            var count = document.querySelectorAll(chkSel + ':checked').length;
            var btn = document.getElementById(btnId);
            if (btn) {
                var span = btn.querySelector('.dd-label');
                if (span) span.textContent = count > 0 ? (count + ' ' + suffix) : emptyText;
            }
        }
        document.querySelectorAll('.cat-chk').forEach(function (el) {
            el.addEventListener('change', function () { syncDropCount('.cat-chk', 'catDropdownBtn', 'Select Category', 'Selected'); });
        });
        document.querySelectorAll('.sim-chk').forEach(function (el) {
            el.addEventListener('change', function () { syncDropCount('.sim-chk', 'simDropdownBtn', 'Select Similar Events', 'Event(s) Selected'); });
        });

        // Multi-photo cumulative uploader for the 4 Event Media cards
        (function initEventMediaMultiCards() {
            var MAX_BYTES = 10 * 1024 * 1024;
            var ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp'];
            var cards = document.querySelectorAll('.cg-em-card[data-em-card]');

            cards.forEach(function (card) {
                var key = card.getAttribute('data-em-card');
                var input = document.getElementById('inp_' + key);
                var grid = document.getElementById('grid_' + key);
                var badge = card.querySelector('.cg-em-badge');
                if (!input || !grid) return;

                var pendingFiles = [];
                var pendingUrls = [];

                function syncInput() {
                    if (typeof DataTransfer !== 'undefined') {
                        var dt = new DataTransfer();
                        pendingFiles.forEach(function (f) { dt.items.add(f); });
                        input.files = dt.files;
                    }
                }

                function renderPending() {
                    pendingUrls.forEach(function (u) { try { URL.revokeObjectURL(u); } catch (e) {} });
                    pendingUrls = [];
                    grid.querySelectorAll('.cg-em-pending').forEach(function (n) { n.remove(); });

                    var existingCount = grid.querySelectorAll('.cg-em-existing').length;
                    var emptyEl = grid.querySelector('.cg-em-empty');
                    if (pendingFiles.length > 0 || existingCount > 0) {
                        if (emptyEl) emptyEl.style.display = 'none';
                    } else if (emptyEl) {
                        emptyEl.style.display = 'flex';
                    }

                    if (badge) {
                        if (pendingFiles.length > 0) {
                            badge.textContent = pendingFiles.length + ' selected';
                            badge.className = 'badge bg-success cg-em-badge';
                        } else {
                            badge.textContent = 'Multi-photo';
                            badge.className = 'badge bg-secondary cg-em-badge';
                        }
                    }

                    pendingFiles.forEach(function (file, idx) {
                        var url = URL.createObjectURL(file);
                        pendingUrls.push(url);
                        var tile = document.createElement('div');
                        tile.className = 'cg-em-tile cg-em-pending';
                        tile.innerHTML = '<img src="' + escapeHtml(url) + '" alt="' + escapeHtml(file.name) + '">'
                            + '<button type="button" class="cg-em-tile-del" title="Remove">&times;</button>';
                        tile.querySelector('img').addEventListener('click', function () {
                            if (window.cgPreviewAlbumImage) {
                                window.cgPreviewAlbumImage(url, file.name);
                            }
                        });
                        tile.querySelector('.cg-em-tile-del').addEventListener('click', function () {
                            pendingFiles.splice(idx, 1);
                            syncInput();
                            renderPending();
                        });
                        grid.appendChild(tile);
                    });
                }

                input.addEventListener('change', function () {
                    var picked = Array.prototype.slice.call(input.files || []);
                    var skipped = [];
                    picked.forEach(function (f) {
                        var ext = (f.name && f.name.indexOf('.') !== -1) ? f.name.split('.').pop().toLowerCase() : '';
                        if (ALLOWED_EXTS.indexOf(ext) === -1) {
                            skipped.push(f.name + ' (unsupported format)');
                            return;
                        }
                        if (f.size > MAX_BYTES) {
                            skipped.push(f.name + ' (>10 MB)');
                            return;
                        }
                        pendingFiles.push(f);
                    });
                    syncInput();
                    renderPending();
                    if (skipped.length > 0 && window.notifyAdmin) {
                        window.notifyAdmin('error', 'Some Files Skipped', skipped.join(', '));
                    }
                });
            });

            window.beforeAdminFormSubmit = function ($form) {
                var missing = [];
                $form.find('input[type="file"][data-required-add="1"]').each(function () {
                    if (!this.files || this.files.length === 0) {
                        missing.push($(this).attr('data-label') || 'Required Image');
                    }
                });
                if (missing.length > 0) {
                    if (window.notifyAdmin) {
                        window.notifyAdmin('error', 'Images Required', 'Please select at least one image for: ' + missing.join(', '));
                    }
                    return false;
                }
                return true;
            };
        })();
    });
</script>

<?php include 'include/footer.php'; ?>
<script>
    $(document).ready(function () {
        var $placeInput = $("#eventPlaceName");
        var $searchPlaceBtn = $("#searchPlaceBtn");
        var $placeSearchResults = $("#placeSearchResults");
        var $latInput = $("#eventLatitude");
        var $lngInput = $("#eventLongitude");
        var $addrInput = $("#eventAddress");
        var $fetchBtn = $("#fetchAddressBtn");
        var $feedbackWrap = $("#geocodeFeedbackWrap");
        var $statusBox = $("#geocodeStatusBox");
        var $breakdownBox = $("#geocodeBreakdownBox");

        var geocodeTimer = null;
        var activeController = null;
        var searchController = null;
        var lastFetchedKey = "";

        function hidePlaceResults() {
            $placeSearchResults.hide().empty();
        }

        function resetGeoFeedback() {
            $feedbackWrap.hide();
            $statusBox.empty();
            $breakdownBox.hide().empty();
            hidePlaceResults();
        }

        $("#venueDropdown").change(function () {
            var selectedOption = $(this).find(":selected");
            var vid = (selectedOption.val() || "").trim();
            var venueTitle = (selectedOption.attr("data-venue-title") || "").trim();
            var placeName = (selectedOption.attr("data-place-name") || venueTitle).trim();
            var address = (selectedOption.attr("data-address") || "").trim();
            var lat = (selectedOption.attr("data-lat") || "").trim();
            var lng = (selectedOption.attr("data-lng") || "").trim();

            clearTimeout(geocodeTimer);
            resetGeoFeedback();

            if (vid) {
                $placeInput.val(placeName).prop("readonly", false);
                $latInput.val(lat).prop("readonly", false);
                $lngInput.val(lng).prop("readonly", false);
                $addrInput.val(address).prop("readonly", false);

                if (lat !== "" && lng !== "" && Number.isFinite(Number(lat)) && Number.isFinite(Number(lng))) {
                    lastFetchedKey = Number(lat).toFixed(6) + "," + Number(lng).toFixed(6);
                    if (address !== "") {
                        showGeoStatus(
                            "success",
                            '<i class="fa fa-check-circle me-1"></i>Loaded Place Name, Coordinates &amp; Full Address from <strong>' + escapeHtml(venueTitle || placeName) + '</strong> — you can edit any field below if needed for this event.'
                        );
                    } else {
                        fetchAddressFromCoords(false);
                    }
                } else if (address !== "") {
                    lastFetchedKey = "";
                    showGeoStatus(
                        "success",
                        '<i class="fa fa-check-circle me-1"></i>Loaded Place Name &amp; Address from <strong>' + escapeHtml(venueTitle || placeName) + '</strong> — you can edit or click <strong>Find Place</strong> to add coordinates.'
                    );
                } else {
                    lastFetchedKey = "";
                    showGeoStatus(
                        "warning",
                        '<i class="fa fa-info-circle me-1"></i><strong>' + escapeHtml(venueTitle || placeName) + '</strong> does not have a saved address/coordinates yet. Click <strong>Find Place</strong> or enter Latitude &amp; Longitude below (or save the address in Venue Management).'
                    );
                }
            } else {
                $placeInput.val("").prop("readonly", false);
                $latInput.val("").prop("readonly", false);
                $lngInput.val("").prop("readonly", false);
                $addrInput.val("").prop("readonly", false);
                lastFetchedKey = "";
            }
            loadVenueMenuForEvent(vid);
        });

        // =====================================================================
        // Automatic Venue -> Event Menu Images Inheritance & Override Controller
        // Priority: Event Menu Images -> Venue Menu Images -> Upload Option
        // =====================================================================
        var venueMenuWidgetRoot = document.getElementById("eventMenuAlbums");
        var venueMenuSlot = venueMenuWidgetRoot ? venueMenuWidgetRoot.querySelector(".cg-adm-inherited-slot") : null;
        var venueMenuUploadControls = venueMenuWidgetRoot ? venueMenuWidgetRoot.querySelector(".cg-adm-upload-controls") : null;
        var venueMenuAddCatBtn = venueMenuWidgetRoot ? venueMenuWidgetRoot.querySelector(".cg-add-custom-cat-btn") : null;
        var currentVenueMenuData = <?php echo json_encode($initialVenueMenuPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        var venueMenuReplaceMode = false;
        var venueMenuFetchController = null;
        var showVenueMenuWhileOverridden = false;

        function hasExistingEventMenuPhotos() {
            if (!venueMenuWidgetRoot) return false;
            return venueMenuWidgetRoot.querySelectorAll(".cg-adm-existing-box .cg-adm-thumb-tile").length > 0;
        }

        function getPendingEventMenuPhotosCount() {
            if (!venueMenuWidgetRoot || typeof venueMenuWidgetRoot._cgGetPendingCount !== "function") return 0;
            return venueMenuWidgetRoot._cgGetPendingCount();
        }

        function buildVenueMenuAlbumsPreviewHtml(data) {
            var html = "";
            var albums = (data && Array.isArray(data.albums)) ? data.albums : [];
            albums.forEach(function (alb) {
                var cnt = alb.count || (alb.items ? alb.items.length : 0);
                html += '<div class="cg-adm-existing-cat">'
                    + '<div class="cg-adm-existing-cat-title">'
                    + '<span>' + escapeHtml(alb.category || "Menu") + '</span>'
                    + '<span class="badge bg-success" style="font-size:10.5px;">' + cnt + ' page' + (cnt === 1 ? '' : 's') + '</span>'
                    + '</div>'
                    + '<div class="cg-adm-thumb-grid">';
                (alb.items || []).forEach(function (it) {
                    var url = it.url || it.img || "";
                    if (!url) return;
                    html += '<div class="cg-adm-thumb-tile">'
                        + '<img src="' + escapeHtml(url) + '" alt="' + escapeHtml(alb.category || "Venue Menu") + '" '
                        + 'data-preview-url="' + escapeHtml(url) + '" data-preview-title="' + escapeHtml((data.venue_name || "Venue") + " — " + (alb.category || "Menu")) + '">'
                        + '</div>';
                });
                html += '</div></div>';
            });

            if (data && data.menu_file && data.menu_file.exists && data.menu_file.is_pdf && data.menu_file.url) {
                html += '<a href="' + escapeHtml(data.menu_file.url) + '" target="_blank" rel="noopener" class="cg-ven-menu-pdf-chip">'
                    + '<i class="fa fa-file-pdf text-danger"></i>'
                    + '<span>Venue Menu PDF: ' + escapeHtml(data.menu_file.filename || "Menu.pdf") + '</span>'
                    + '<i class="fa fa-external-link-alt" style="font-size:11px; color:#64748b;"></i>'
                    + '</a>';
            }
            return html;
        }

        function bindVenueMenuPreviewClicks() {
            if (!venueMenuSlot) return;
            venueMenuSlot.querySelectorAll("img[data-preview-url]").forEach(function (imgEl) {
                imgEl.addEventListener("click", function () {
                    if (window.cgPreviewAlbumImage) {
                        window.cgPreviewAlbumImage(
                            imgEl.getAttribute("data-preview-url"),
                            imgEl.getAttribute("data-preview-title") || "Venue Menu Photo"
                        );
                    }
                });
            });
        }

        function renderVenueMenuInheritanceUI() {
            if (!venueMenuWidgetRoot || !venueMenuSlot) return;

            var hasEventOwn = hasExistingEventMenuPhotos();
            var pendingCnt = getPendingEventMenuPhotosCount();
            var selectedVid = parseInt($("#venueDropdown").val() || "0", 10) || 0;
            var venueHasMenu = !!(currentVenueMenuData && currentVenueMenuData.has_menu && selectedVid > 0 && parseInt(currentVenueMenuData.venue_id, 10) === selectedVid);

            // Priority 1: Event already has saved Event-Specific Menu Images (Overrides Venue Menu)
            if (hasEventOwn) {
                if (venueMenuUploadControls) venueMenuUploadControls.style.display = "";
                if (venueMenuAddCatBtn) venueMenuAddCatBtn.style.display = "";

                var overrideHtml = '<div class="cg-ven-menu-inherit-box is-override">'
                    + '<div class="cg-ven-menu-inherit-head" style="margin-bottom:' + (venueHasMenu && showVenueMenuWhileOverridden ? '10px' : '0') + ';">'
                    + '  <div>'
                    + '    <div class="cg-ven-menu-inherit-title">'
                    + '      <i class="fa fa-check-circle" style="color:#4f46e5;"></i>'
                    + '      <span>Using Event-Specific Menu Images</span>'
                    + '      <span class="badge" style="background:#4f46e5; color:#fff; font-size:10.5px;">Override Active</span>'
                    + '    </div>'
                    + '    <div class="cg-ven-menu-inherit-sub">These event menu photos override the venue menu for this event only. Delete all event menu photos below to automatically revert to the venue\'s menu.</div>'
                    + '  </div>';

                if (venueHasMenu) {
                    var vTotal = currentVenueMenuData.total_photos || 0;
                    overrideHtml += '  <button type="button" class="btn btn-outline-secondary btn-xs" id="toggleVenueMenuRefBtn" style="font-weight:600; white-space:nowrap;">'
                        + '<i class="fa fa-eye me-1"></i>' + (showVenueMenuWhileOverridden ? 'Hide' : 'Preview') + ' Venue Menu (' + vTotal + ')'
                        + '</button>';
                }
                overrideHtml += '</div>';
                if (venueHasMenu && showVenueMenuWhileOverridden) {
                    overrideHtml += '<div style="padding-top:10px; border-top:1px dashed #c7d2fe;">'
                        + '<div style="font-size:11.5px; font-weight:700; color:#475569; margin-bottom:8px;">Venue Menu (' + escapeHtml(currentVenueMenuData.venue_name || "Selected Venue") + ') — Currently Overridden</div>'
                        + buildVenueMenuAlbumsPreviewHtml(currentVenueMenuData)
                        + '</div>';
                }
                overrideHtml += '</div>';

                venueMenuSlot.innerHTML = overrideHtml;
                bindVenueMenuPreviewClicks();
                var refBtn = document.getElementById("toggleVenueMenuRefBtn");
                if (refBtn) {
                    refBtn.addEventListener("click", function () {
                        showVenueMenuWhileOverridden = !showVenueMenuWhileOverridden;
                        renderVenueMenuInheritanceUI();
                    });
                }
                return;
            }

            // Priority 2: No Event Menu Images yet, and Selected Venue HAS Menu Images -> Auto-Display Venue Menu!
            if (venueHasMenu) {
                var showUploader = venueMenuReplaceMode || pendingCnt > 0;
                if (venueMenuUploadControls) venueMenuUploadControls.style.display = showUploader ? "" : "none";
                if (venueMenuAddCatBtn) venueMenuAddCatBtn.style.display = showUploader ? "" : "none";

                var totalPages = currentVenueMenuData.total_photos || 0;
                var countBadgeLabel = totalPages > 0
                    ? (totalPages + ' page' + (totalPages === 1 ? '' : 's'))
                    : 'PDF Menu';

                var boxHtml = '<div class="cg-ven-menu-inherit-box">'
                    + '<div class="cg-ven-menu-inherit-head">'
                    + '  <div>'
                    + '    <div class="cg-ven-menu-inherit-title">'
                    + '      <i class="fa fa-magic" style="color:#16a34a;"></i>'
                    + '      <span>Auto-Loaded Venue Menu: ' + escapeHtml(currentVenueMenuData.venue_name || "Selected Venue") + '</span>'
                    + '      <span class="badge bg-success" style="font-size:10.5px;">' + escapeHtml(countBadgeLabel) + '</span>'
                    + '    </div>'
                    + '    <div class="cg-ven-menu-inherit-sub">No manual upload required — these menu images from the venue will automatically display on the Website, Android &amp; iOS apps for this event.</div>'
                    + '  </div>'
                    + '  <div class="d-flex align-items-center gap-2">'
                    + (showUploader
                        ? '<button type="button" class="btn btn-outline-secondary btn-xs" id="cancelReplaceVenueMenuBtn" style="font-weight:600; white-space:nowrap;"><i class="fa fa-undo me-1"></i>Keep Venue Menu</button>'
                        : '<button type="button" class="btn btn-outline-primary btn-xs" id="replaceVenueMenuBtn" style="font-weight:600; white-space:nowrap;"><i class="fa fa-upload me-1"></i>Replace / Upload New Images</button>')
                    + '  </div>'
                    + '</div>';

                if (pendingCnt > 0) {
                    boxHtml += '<div class="alert alert-info py-2 px-3 mb-2" style="font-size:12px; border-radius:8px;">'
                        + '<i class="fa fa-info-circle me-1"></i><strong>' + pendingCnt + ' custom menu photo' + (pendingCnt === 1 ? '' : 's') + ' selected</strong> — saving this event will override the venue menu for this event only.'
                        + '</div>';
                }

                boxHtml += buildVenueMenuAlbumsPreviewHtml(currentVenueMenuData) + '</div>';
                venueMenuSlot.innerHTML = boxHtml;
                bindVenueMenuPreviewClicks();

                var repBtn = document.getElementById("replaceVenueMenuBtn");
                if (repBtn) {
                    repBtn.addEventListener("click", function () {
                        venueMenuReplaceMode = true;
                        renderVenueMenuInheritanceUI();
                    });
                }
                var cancelBtn = document.getElementById("cancelReplaceVenueMenuBtn");
                if (cancelBtn) {
                    cancelBtn.addEventListener("click", function () {
                        venueMenuReplaceMode = false;
                        if (venueMenuWidgetRoot && typeof venueMenuWidgetRoot._cgResetPending === "function") {
                            venueMenuWidgetRoot._cgResetPending();
                        } else {
                            renderVenueMenuInheritanceUI();
                        }
                    });
                }
                return;
            }

            // Priority 3: Venue has no menu images (or no venue selected) -> Show normal Upload Option
            venueMenuReplaceMode = false;
            if (venueMenuUploadControls) venueMenuUploadControls.style.display = "";
            if (venueMenuAddCatBtn) venueMenuAddCatBtn.style.display = "";

            if (selectedVid > 0) {
                var vLabel = (currentVenueMenuData && currentVenueMenuData.venue_name)
                    ? currentVenueMenuData.venue_name
                    : ($("#venueDropdown option:selected").data("place-name") || $("#venueDropdown option:selected").text() || "Selected Venue").trim();
                venueMenuSlot.innerHTML = '<div class="cg-ven-menu-inherit-box is-empty">'
                    + '<div class="cg-ven-menu-inherit-sub" style="margin-top:0; display:flex; align-items:center; gap:7px;">'
                    + '<i class="fa fa-info-circle" style="color:#64748b;"></i>'
                    + '<span>Selected venue (<strong>' + escapeHtml(vLabel) + '</strong>) has no menu images uploaded yet — upload event-specific menu photos below.</span>'
                    + '</div></div>';
            } else {
                venueMenuSlot.innerHTML = '<div class="cg-ven-menu-inherit-box is-empty">'
                    + '<div class="cg-ven-menu-inherit-sub" style="margin-top:0; display:flex; align-items:center; gap:7px;">'
                    + '<i class="fa fa-lightbulb" style="color:#e91e63;"></i>'
                    + '<span>Select a Venue above to automatically load its menu images here, or upload event-specific menu photos below.</span>'
                    + '</div></div>';
            }
        }

        function loadVenueMenuForEvent(rawVid) {
            var vid = parseInt(rawVid || "0", 10) || 0;
            if (venueMenuFetchController && typeof venueMenuFetchController.abort === "function") {
                venueMenuFetchController.abort();
            }
            if (vid <= 0) {
                currentVenueMenuData = null;
                venueMenuReplaceMode = false;
                renderVenueMenuInheritanceUI();
                return;
            }
            if (venueMenuSlot && !hasExistingEventMenuPhotos()) {
                venueMenuSlot.innerHTML = '<div class="cg-ven-menu-inherit-box is-empty">'
                    + '<div class="cg-ven-menu-inherit-sub" style="margin-top:0;"><i class="fa fa-spinner fa-spin me-1"></i>Loading menu images for selected venue...</div>'
                    + '</div>';
            }

            venueMenuFetchController = (typeof AbortController !== "undefined") ? new AbortController() : null;
            var fd = new FormData();
            fd.append("type", "get_venue_menu_preview");
            fd.append("vid", String(vid));

            fetch("include/event.php", {
                method: "POST",
                body: fd,
                credentials: "same-origin",
                signal: venueMenuFetchController ? venueMenuFetchController.signal : undefined
            })
            .then(function (resp) { return resp.json(); })
            .then(function (data) {
                if (data && data.Result === "true") {
                    currentVenueMenuData = data;
                    if (getPendingEventMenuPhotosCount() === 0) {
                        venueMenuReplaceMode = false;
                    }
                    renderVenueMenuInheritanceUI();
                } else {
                    currentVenueMenuData = null;
                    renderVenueMenuInheritanceUI();
                }
            })
            .catch(function (err) {
                if (err && err.name === "AbortError") return;
                currentVenueMenuData = null;
                renderVenueMenuInheritanceUI();
            });
        }

        if (venueMenuWidgetRoot) {
            venueMenuWidgetRoot.addEventListener("cg:album-updated", function () {
                renderVenueMenuInheritanceUI();
            });
        }

        // Initial render (uses PHP-preloaded venue menu immediately on Edit Event, zero flicker)
        renderVenueMenuInheritanceUI();

        function showGeoStatus(type, html) {
            var clsMap = {
                loading: "alert-info",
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
                        + '<span style="color:#475569; font-weight:500;">' + escapeHtml(f.label) + ':</span> '
                        + '<strong style="color:#0f172a;">' + escapeHtml(f.val) + '</strong>'
                        + '</div>';
                }
            });
            html += '</div>';

            if (previousPlaceName && appliedPlaceName && previousPlaceName !== appliedPlaceName) {
                html += '<div id="restorePlaceRow" class="mt-2 pt-2 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-top:1px solid #cbd5e1;">'
                    + '<span style="color:#334155;">Place Name updated to <strong style="color:#0f172a;">' + escapeHtml(appliedPlaceName) + '</strong> '
                    + '<span style="color:#64748b;">(was: ' + escapeHtml(previousPlaceName) + ')</span></span>'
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

            // 1. Plain "lat, lng" or "lat; lng" or "lat lng"
            var m = val.match(/^(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)$/);
            if (m) {
                $latInput.val(m[1]);
                $lngInput.val(m[2]);
                return true;
            }

            // 2. Compass format e.g. "28.5503° N, 77.2500° E"
            var d = val.match(/^(\d+(?:\.\d+)?)\s*°?\s*([NS])\s*[,;\s]\s*(\d+(?:\.\d+)?)\s*°?\s*([EW])$/i);
            if (d) {
                var latV = parseFloat(d[1]) * (d[2].toUpperCase() === "S" ? -1 : 1);
                var lngV = parseFloat(d[3]) * (d[4].toUpperCase() === "W" ? -1 : 1);
                $latInput.val(latV.toFixed(6));
                $lngInput.val(lngV.toFixed(6));
                return true;
            }

            // 3. Google Maps URL with @lat,lng or q=lat,lng
            var g = val.match(/(?:@|[?&](?:q|ll|query)=)(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/i);
            if (g) {
                $latInput.val(g[1]);
                $lngInput.val(g[2]);
                return true;
            }

            return false;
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

            showGeoStatus(
                "success",
                '<i class="fa fa-check-circle me-1"></i>' + escapeHtml(statusPrefix) + ' ' + providerBadgeHtml(provider) + ' — you may refine Place Name or Full Address manually below.'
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
            if (!forceRefresh && coordKey === lastFetchedKey) {
                return;
            }

            if (activeController && typeof activeController.abort === "function") {
                activeController.abort();
            }
            activeController = (typeof AbortController !== "undefined") ? new AbortController() : null;

            hidePlaceResults();
            $fetchBtn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin me-1"></i> Fetching...');
            showGeoStatus("loading", '<i class="fa fa-spinner fa-spin me-1"></i>Resolving Place Name &amp; complete venue address for <strong>' + escapeHtml(latStr + ', ' + lngStr) + '</strong>...');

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
                    showGeoStatus("error", '<i class="fa fa-exclamation-triangle me-1"></i>' + escapeHtml((data && data.message) || "Unable to resolve address for these coordinates. You can edit the address manually."));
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

            if (searchController && typeof searchController.abort === "function") {
                searchController.abort();
            }
            searchController = (typeof AbortController !== "undefined") ? new AbortController() : null;

            $searchPlaceBtn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin me-1"></i> Searching...');
            showGeoStatus("loading", '<i class="fa fa-spinner fa-spin me-1"></i>Searching places matching <strong>' + escapeHtml(q) + '</strong>...');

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
                    showGeoStatus("error", '<i class="fa fa-exclamation-triangle me-1"></i>' + escapeHtml((data && data.message) || "No matching places found. Try adding city/area or enter Latitude & Longitude directly."));
                    return;
                }

                // If exactly 1 match, apply immediately; otherwise show clean selectable dropdown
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
                        + '<div style="font-weight:600; color:#0f172a; font-size:13px;"><i class="fa fa-map-marker-alt text-danger me-1"></i>' + escapeHtml(title) + '</div>'
                        + '<div style="color:#475569; font-size:12px;">' + escapeHtml(subtitle) + '</div>'
                        + '<div style="color:#64748b; font-size:11px;">Lat: ' + escapeHtml(item.lat) + ' · Lng: ' + escapeHtml(item.lng) + '</div>'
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
            if (!$(e.target).closest("#eventPlaceName, #searchPlaceBtn, #placeSearchResults").length) {
                hidePlaceResults();
            }
        });
    });
</script>
</body>
</html>
