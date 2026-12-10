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

$venuesList = [];
$vRes = $event->query("SELECT loc_id, loc_title, loc_open_close FROM tbl_veneu ORDER BY loc_title ASC");
if ($vRes) while ($v = $vRes->fetch_assoc()) $venuesList[] = $v;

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
                                                    $vAddr = !empty(trim((string)($venue['loc_open_close'] ?? ''))) ? $venue['loc_open_close'] : $venue['loc_title'];
                                                ?>
                                                <option value="<?php echo (int)$venue['loc_id']; ?>"
                                                    data-address="<?php echo htmlspecialchars($vAddr, ENT_QUOTES); ?>"
                                                    data-place-name="<?php echo htmlspecialchars($venue['loc_title'], ENT_QUOTES); ?>" <?php echo $isSel; ?>>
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
                                        <div class="form-group mb-3">
                                            <label class="form-label">Place Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="pname" id="eventPlaceName"
                                                value="<?php echo htmlspecialchars($data['place_name'] ?? '', ENT_QUOTES); ?>"
                                                placeholder="Enter Place Name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Latitude <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="latitude" id="eventLatitude"
                                                value="<?php echo htmlspecialchars($data['latitude'] ?? '', ENT_QUOTES); ?>"
                                                placeholder="e.g. 28.5494" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Longitude <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="longtitude" id="eventLongitude"
                                                value="<?php echo htmlspecialchars($data['longtitude'] ?? '', ENT_QUOTES); ?>"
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
                                    <div class="col-12" id="geocodeFeedbackWrap" style="display:none; margin-top:-8px;">
                                        <div id="geocodeStatusBox" class="alert py-2 px-3 mb-2" style="font-size:12.5px; border-radius:8px;"></div>
                                        <div id="geocodeBreakdownBox" class="border rounded p-2 bg-light mb-2" style="display:none; font-size:12px;"></div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group mb-3">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                                <label class="form-label mb-0">Full Address <span class="text-danger">*</span></label>
                                                <small class="text-muted">Auto-filled from Latitude &amp; Longitude (you can edit manually anytime)</small>
                                            </div>
                                            <textarea class="form-control" rows="2" name="address" id="eventAddress" placeholder="Enter Latitude & Longitude to auto-fetch complete venue address, or type manually" required><?php echo htmlspecialchars($data['address'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 4: Event Media Uploads (Clean 4-column card grid) -->
                            <div class="adm-form-section">
                                <div class="adm-section-head">
                                    <i class="fa fa-images"></i>
                                    <span>Event Media</span>
                                </div>
                                <div class="row g-3 mb-2">
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="adm-upload-card">
                                            <label class="form-label mb-0">Event Image <?php echo !$isEdit ? '<span class="text-danger">*</span>' : ''; ?></label>
                                            <div class="adm-upload-preview" id="prev_cat_img">
                                                <?php if (!empty($data['img'])): ?>
                                                    <img src="<?php echo htmlspecialchars($data['img']); ?>" alt="Event Image">
                                                <?php else: ?>
                                                    <span class="adm-upload-empty">No image uploaded</span>
                                                <?php endif; ?>
                                            </div>
                                            <input type="file" name="cat_img" accept="image/*" onchange="previewUpload(this, 'prev_cat_img')" <?php echo !$isEdit ? 'required' : ''; ?>>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="adm-upload-card">
                                            <label class="form-label mb-0">Cover Image <?php echo !$isEdit ? '<span class="text-danger">*</span>' : ''; ?></label>
                                            <div class="adm-upload-preview" id="prev_cover_img">
                                                <?php if (!empty($data['cover_img'])): ?>
                                                    <img src="<?php echo htmlspecialchars($data['cover_img']); ?>" alt="Cover Image">
                                                <?php else: ?>
                                                    <span class="adm-upload-empty">No cover uploaded</span>
                                                <?php endif; ?>
                                            </div>
                                            <input type="file" name="cover_img" accept="image/*" onchange="previewUpload(this, 'prev_cover_img')" <?php echo !$isEdit ? 'required' : ''; ?>>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="adm-upload-card">
                                            <label class="form-label mb-0">Dress Code (Optional)</label>
                                            <div class="adm-upload-preview" id="prev_dress_img">
                                                <?php if (!empty($data['dress_img'])): ?>
                                                    <img src="<?php echo htmlspecialchars($data['dress_img']); ?>" alt="Dress Code">
                                                <?php else: ?>
                                                    <span class="adm-upload-empty">Optional image</span>
                                                <?php endif; ?>
                                            </div>
                                            <input type="file" name="dress_img" accept="image/*" onchange="previewUpload(this, 'prev_dress_img')">
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="adm-upload-card">
                                            <label class="form-label mb-0">Floor Plan (Optional)</label>
                                            <div class="adm-upload-preview" id="prev_floor_img">
                                                <?php if (!empty($data['floor_img'])): ?>
                                                    <img src="<?php echo htmlspecialchars($data['floor_img']); ?>" alt="Floor Plan">
                                                <?php else: ?>
                                                    <span class="adm-upload-empty">Optional image</span>
                                                <?php endif; ?>
                                            </div>
                                            <input type="file" name="floor_img" accept="image/*" onchange="previewUpload(this, 'prev_floor_img')">
                                        </div>
                                    </div>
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
                                            <textarea class="form-control" rows="5" id="cdesc" name="cdesc"><?php echo $data['description'] ?? ''; ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Event Disclaimer</label>
                                            <textarea class="form-control" rows="5" id="disclaimer" name="disclaimer"><?php echo $data['disclaimer'] ?? ''; ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Menu Description</label>
                                            <textarea class="form-control" rows="4" id="menudesc" name="menudesc" placeholder="Highlight drinks, food packages, VIP tables..."><?php echo htmlspecialchars($data['menu_description'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Terms &amp; Conditions</label>
                                            <textarea class="form-control" rows="4" id="terms" name="terms" placeholder="Club rules, age limit (21+), entry guidelines..."><?php echo htmlspecialchars($data['term_and_condition'] ?? ''); ?></textarea>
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
                                'url_prefix'    => 'https://www.clubgo.in/v2/event/',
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
    });
</script>

<?php include 'include/footer.php'; ?>
<script>
    $(document).ready(function () {
        var $placeInput = $("#eventPlaceName");
        var $latInput = $("#eventLatitude");
        var $lngInput = $("#eventLongitude");
        var $addrInput = $("#eventAddress");
        var $fetchBtn = $("#fetchAddressBtn");
        var $feedbackWrap = $("#geocodeFeedbackWrap");
        var $statusBox = $("#geocodeStatusBox");
        var $breakdownBox = $("#geocodeBreakdownBox");

        var geocodeTimer = null;
        var activeController = null;
        var lastFetchedKey = "";
        var placeAutoFilled = false;

        $placeInput.on("input", function () {
            placeAutoFilled = false;
        });

        $("#venueDropdown").change(function () {
            var selectedOption = $(this).find(":selected");
            var placeName = selectedOption.data("place-name") || "";
            var address = selectedOption.data("address") || placeName;
            if (selectedOption.val()) {
                $placeInput.val(placeName).prop("readonly", false);
                $addrInput.val(address).prop("readonly", false);
                placeAutoFilled = false;
            } else {
                $placeInput.val("").prop("readonly", false);
                $addrInput.val("").prop("readonly", false);
                placeAutoFilled = false;
            }
        });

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

        function renderGeoBreakdown(addr) {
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
                        + '<span class="text-muted">' + escapeHtml(f.label) + ':</span> '
                        + '<strong>' + escapeHtml(f.val) + '</strong>'
                        + '</div>';
                }
            });
            html += '</div>';

            if (addr.venue_name && $placeInput.val().trim() !== "" && $placeInput.val().trim() !== addr.venue_name) {
                html += '<div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">'
                    + '<span class="text-muted">Detected Venue/Building: <strong>' + escapeHtml(addr.venue_name) + '</strong></span>'
                    + '<button type="button" class="btn btn-outline-secondary btn-xs" id="applyDetectedPlaceBtn">Use as Place Name</button>'
                    + '</div>';
            }

            if (any) {
                $breakdownBox.html(html).show();
                $("#applyDetectedPlaceBtn").off("click").on("click", function () {
                    $placeInput.val(addr.venue_name);
                    placeAutoFilled = true;
                    $(this).closest("div").remove();
                });
            } else {
                $breakdownBox.hide().empty();
            }
        }

        function maybeSplitLatLngPair($source) {
            var val = ($source.val() || "").trim();
            var m = val.match(/^(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)$/);
            if (m) {
                $latInput.val(m[1]);
                $lngInput.val(m[2]);
                return true;
            }
            return false;
        }

        function fetchAddressFromCoords(forceRefresh) {
            var latStr = ($latInput.val() || "").trim();
            var lngStr = ($lngInput.val() || "").trim();

            if (latStr === "" || lngStr === "") {
                if (forceRefresh) {
                    $breakdownBox.hide().empty();
                    showGeoStatus("error", '<i class="fa fa-exclamation-circle me-1"></i>Please enter both Latitude and Longitude to fetch the address.');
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

            $fetchBtn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin me-1"></i> Fetching...');
            showGeoStatus("loading", '<i class="fa fa-spinner fa-spin me-1"></i>Resolving complete venue address for <strong>' + escapeHtml(latStr + ', ' + lngStr) + '</strong>...');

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
                var addr = data.address;
                if (addr.formatted_address) {
                    $addrInput.val(addr.formatted_address);
                }

                // Auto-fill Place Name if empty or previously auto-filled
                var suggestedPlace = addr.venue_name || addr.area || addr.city || "";
                if (suggestedPlace && ($placeInput.val().trim() === "" || placeAutoFilled)) {
                    $placeInput.val(suggestedPlace);
                    placeAutoFilled = true;
                }

                var providerBadge = data.provider === "google"
                    ? '<span class="badge bg-success ms-1">Google Maps</span>'
                    : (data.provider === "openstreetmap"
                        ? '<span class="badge bg-secondary ms-1">OpenStreetMap</span>'
                        : '<span class="badge bg-secondary ms-1">Location Service</span>');

                showGeoStatus("success", '<i class="fa fa-check-circle me-1"></i>Address fetched automatically ' + providerBadge + ' — you may refine it manually below.');
                renderGeoBreakdown(addr);
            })
            .catch(function (err) {
                if (err && err.name === "AbortError") return;
                $fetchBtn.prop("disabled", false).html('<i class="fa fa-map-pin me-1"></i> Fetch Address');
                $breakdownBox.hide().empty();
                showGeoStatus("error", '<i class="fa fa-exclamation-triangle me-1"></i>Could not connect to the geocoding service. Please retry or enter the address manually.');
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
            fetchAddressFromCoords(false);
        });

        $lngInput.on("change blur", function () {
            clearTimeout(geocodeTimer);
            fetchAddressFromCoords(false);
        });

        $fetchBtn.on("click", function () {
            clearTimeout(geocodeTimer);
            fetchAddressFromCoords(true);
        });
    });
</script>
</body>
</html>
