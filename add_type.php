<?php
include 'include/top.php';
include 'include/sidebar.php';
cg_ensure_ratio_columns($event);
?>
<div class="content-body">
    <!-- row -->
    <div class="container-fluid">
        <div class="form-head mb-4 d-flex flex-wrap align-items-center">
            <div class="me-auto">
                <h2 class="font-w600 mb-0">Type & Price Management</h2>

            </div>

        </div>
        <div class="row">

            <div class="col-xl-12 col-lg-12">
                <?php
                if (isset($_GET['id'])) {
                    $data = $event->query("select * from  tbl_type_price where id=" . (int)$_GET['id'] . "")->fetch_assoc();
                    $editEntryType = strtolower(trim((string)($data['entry_type'] ?? 'single')));
                    $isEditCouple = ($editEntryType === 'couple');
                    $editRatio = cg_parse_couple_ratio($data ?: []);
                    $editStartTimeVal = !empty($data['start_time']) ? substr((string)$data['start_time'], 0, 5) : '';
                    $editEndTimeVal = !empty($data['end_time']) ? substr((string)$data['end_time'], 0, 5) : '';
                    ?>
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0">Edit Type &amp; Price</h4>
                            <a href="list_type.php" class="btn btn-outline-secondary btn-sm">Back to List</a>
                        </div>
                        <div class="card-body">
                            <form method="post" enctype="multipart/form-data">

                                <div class="adm-form-section">
                                    <div class="adm-section-head">
                                        <i class="fas fa-ticket-alt"></i>
                                        <span>1. Event &amp; Ticket Tier</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Ticket Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="name"
                                                    value="<?php echo htmlspecialchars($data['name'] ?? '', ENT_QUOTES); ?>" placeholder="e.g. Guestlist, VIP Table, Early Bird"
                                                    required="">
                                                    <input type="hidden" name="id" value="<?php echo (int)$_GET['id']; ?>" />
                                                    <input type="hidden" name="type" value="edit_type" />
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Short Subtitle / Area <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="detail"
                                                    value="<?php echo htmlspecialchars($data['details'] ?? '', ENT_QUOTES); ?>" placeholder="e.g. VIP Standing Area Only"
                                                    required="">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Select Event <span class="text-danger">*</span></label>
                                                <select name="eid" class="form-control select2-single" required>
                                                    <option value="" disabled selected>Select Event</option>
                                                    <?php
                                                    $cat = $event->query("SELECT id, title FROM tbl_event ORDER BY id DESC");
                                                    while ($row = $cat->fetch_assoc()) {
                                                        ?>
                                                        <option value="<?php echo (int)$row['id']; ?>" <?php if ($data['eid'] == $row['id']) {
                                                               echo 'selected';
                                                           } ?>>
                                                            <?php echo htmlspecialchars($row['title']); ?>
                                                        </option>
                                                        <?php
                                                    }
                                                    ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Entry Type <span class="text-danger">*</span></label>
                                                <select id="entryType" name="entrytype" class="form-control select2-single" required>
                                                    <option value="single" <?php echo ($data['entry_type'] ?? '') == 'single' ? 'selected' : ''; ?>>Single / Solo Entry</option>
                                                    <option value="couple" <?php echo ($data['entry_type'] ?? '') == 'couple' ? 'selected' : ''; ?>>Couple &amp; Group Entry</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="adm-form-section">
                                    <div class="adm-section-head">
                                        <i class="fas fa-rupee-sign"></i>
                                        <span>2. Pricing &amp; Inclusions</span>
                                    </div>

                                <div id="ticketDetailsSingle">
                                    <div class="cg-ticket-subcard">
                                        <div class="cg-ticket-subcard-head"><i class="fas fa-user text-primary"></i> Single / Solo Pass</div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Ticket Price</label>
                                                    <input type="text" class="form-control numberonly"
                                                        value="<?php echo htmlspecialchars($data['price'] ?? '', ENT_QUOTES); ?>" name="price"
                                                        placeholder="Enter Ticket Price (0 for Free)">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Discount Price</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input" name="discount_price"
                                                        data-orig-field="price"
                                                        value="<?php echo htmlspecialchars($data['discount_price'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="Optional discounted price">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted selling price (must be less than Ticket Price)</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Single Pass Label</label>
                                                    <input type="text" class="form-control" name="single_name"
                                                    value="<?php echo htmlspecialchars($data['single_name'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="e.g. Solo Guy, Stag Entry">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Inclusions / Description</label>
                                                    <input type="text" class="form-control" name="ticket_description"
                                                    value="<?php echo htmlspecialchars($data['description'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="e.g. Full Cover Charges (Redeemable in Drinks &amp; Food)">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="ticketDetailsCouple" style="display: none;">

                                    <div id="couplerow" class="cg-ticket-subcard">
                                        <div class="cg-ticket-subcard-head"><i class="fas fa-user-friends text-danger"></i> Couple Pass (2 Guests)</div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Couple Price</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_c"
                                                    value="<?php echo htmlspecialchars($data['couple_price'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="0 for Free">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Couple Discount Price</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_c"
                                                        data-orig-field="t_price_c"
                                                        value="<?php echo htmlspecialchars($data['discount_couple_price'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="Optional discounted price">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Couple Ticket Price)</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Couple Inclusions / Description</label>
                                                    <input type="text" class="form-control" name="ticket_description_c"
                                                    value="<?php echo htmlspecialchars($data['description_couple'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="e.g. Full Cover Charges (Fully Redeemable in Drinks &amp; Food)">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="femalerow" class="cg-ticket-subcard">
                                        <div class="cg-ticket-subcard-head"><i class="fas fa-female text-info"></i> Female Pass (1 Guest)</div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Female Price</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_f"
                                                    value="<?php echo htmlspecialchars($data['female_price'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="0 for Free">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Female Discount Price</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_f"
                                                        data-orig-field="t_price_f"
                                                        value="<?php echo htmlspecialchars($data['discount_female_price'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="Optional discounted price">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Female Ticket Price)</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Female Inclusions / Description</label>
                                                    <input type="text" class="form-control" name="ticket_description_f"
                                                    value="<?php echo htmlspecialchars($data['description_female'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="e.g. Girls Drinks Complimentary">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="malerow" class="cg-ticket-subcard">
                                        <div class="cg-ticket-subcard-head"><i class="fas fa-male text-primary"></i> Male Stag Pass (1 Guest)</div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Male Price</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_m"
                                                    value="<?php echo htmlspecialchars($data['male_price'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="Enter Male Price">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Male Discount Price</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                    value="<?php echo htmlspecialchars($data['discount_male_price'] ?? '', ENT_QUOTES); ?>"
                                                        name="discount_price_m"
                                                        data-orig-field="t_price_m"
                                                        placeholder="Optional discounted price">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Male Ticket Price)</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Male Inclusions / Description</label>
                                                    <input type="text" class="form-control" name="ticket_description_m"
                                                    value="<?php echo htmlspecialchars($data['description_male'] ?? '', ENT_QUOTES); ?>"
                                                        placeholder="e.g. Full Cover Charges — Allowed with Couples Only">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                                </div>

                                <div class="adm-form-section">
                                    <div class="adm-section-head">
                                        <i class="fas fa-clock"></i>
                                        <span>3. Schedule, Capacity &amp; Status</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-3 col-sm-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Ticket Limit <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control numberonly"
                                                    value="<?php echo htmlspecialchars($data['tlimit'] ?? '', ENT_QUOTES); ?>" name="tlimit"
                                                    placeholder="e.g. 100" required="">
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Entry Start Time <span class="text-danger">*</span></label>
                                                <input type="time" class="form-control" name="t_start_time"
                                                value="<?php echo htmlspecialchars($editStartTimeVal, ENT_QUOTES); ?>"
                                                    required="">
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Last Entry Time <span class="text-danger">*</span></label>
                                                <input type="time" class="form-control" name="t_end_time"
                                                value="<?php echo htmlspecialchars($editEndTimeVal, ENT_QUOTES); ?>"
                                                    required="">
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Ticket Status <span class="text-danger">*</span></label>
                                                <select name="status" class="form-control" required>
                                                    <option value="1" <?php if ($data['status'] == 1) echo 'selected'; ?>>Publish</option>
                                                    <option value="0" <?php if ($data['status'] == 0) echo 'selected'; ?>>UnPublish</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="border rounded p-3 mb-3 bg-light cg-ratio-config-box"<?php echo $isEditCouple ? '' : ' style="display: none;"'; ?>>
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                        <h6 class="mb-0 fw-bold">Couple &amp; Male Stag Ratio Policy <span class="text-danger">*</span></h6>
                                        <span class="badge bg-primary">Mandatory for Couple Tickets</span>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group mb-2">
                                                <label>Required Couples <span class="text-danger">*</span></label>
                                                <input type="number" min="1" step="1" class="form-control cg-ratio-input"
                                                    name="ratio_couples"
                                                    value="<?php echo $editRatio['enabled'] ? (int)$editRatio['couple_ratio'] : ''; ?>"
                                                    placeholder="e.g. 1"<?php echo $isEditCouple ? ' required' : ''; ?>>
                                                <small class="text-muted">Minimum couples needed (e.g., 1)</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-2">
                                                <label>Min Male Stags / Couple <span class="text-danger">*</span></label>
                                                <input type="number" min="0" step="1" class="form-control cg-ratio-input"
                                                    name="min_stag_qty"
                                                    value="<?php echo $editRatio['enabled'] ? (int)$editRatio['min_stag_qty'] : ''; ?>"
                                                    placeholder="e.g. 0 or 2"<?php echo $isEditCouple ? ' required' : ''; ?>>
                                                <small class="text-muted">Min stags when stags included (0 = no min)</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-2">
                                                <label>Max Male Stags / Couple <span class="text-danger">*</span></label>
                                                <input type="number" min="0" step="1" class="form-control cg-ratio-input"
                                                    name="max_stag_qty"
                                                    value="<?php echo $editRatio['enabled'] ? (int)$editRatio['max_stag_qty'] : ''; ?>"
                                                    placeholder="e.g. 3"<?php echo $isEditCouple ? ' required' : ''; ?>>
                                                <small class="text-muted">Max stags allowed (0 = stags disallowed)</small>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="hidden" name="couple_ratio" class="cg-couple-ratio-hidden"
                                        value="<?php echo htmlspecialchars($editRatio['enabled'] ? $editRatio['raw'] : ($data['couple_ratio'] ?? '')); ?>">
                                    <div class="small mt-1 cg-ratio-preview text-muted">Configure required couples and allowed min/max male stag quantities.</div>
                                </div>

                                <div class="form-group mt-3">
                                    <button type="submit" class="btn btn-rounded btn-primary">
                                        <span class="btn-icon-start text-primary"><i class="fa fa-check"></i></span>
                                        Update Type &amp; Price
                                    </button>
                                </div>

                            </form>
                        </div>

                    </div>
                    <?php
                } else {
                    $preselectEid = isset($_GET['eid']) ? (int)$_GET['eid'] : 0;
                    ?>
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0">Add Type &amp; Price</h4>
                            <a href="list_type.php" class="btn btn-outline-secondary btn-sm">Back to List</a>
                        </div>
                        <div class="card-body">
                            <form method="post" enctype="multipart/form-data">

                                <div class="adm-form-section">
                                    <div class="adm-section-head">
                                        <i class="fas fa-ticket-alt"></i>
                                        <span>1. Event &amp; Ticket Tier</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Ticket Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="name"
                                                    placeholder="e.g. Guestlist, VIP Table, Early Bird" required="">
                                                    <input type="hidden" name="type" value="add_type" />
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Short Subtitle / Area <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="detail"
                                                    placeholder="e.g. VIP Standing Area Only" required="">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Select Event(s) <span class="text-danger">*</span></label>
                                                <div class="dropdown cg-type-ev-dd" data-bs-auto-close="outside">
                                                    <button class="btn btn-outline-primary dropdown-toggle w-100" type="button" id="typeEvDdBtn"
                                                        data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                                        <?php echo $preselectEid > 0 ? '1 Event Selected' : 'Select Event'; ?>
                                                    </button>
                                                    <ul class="dropdown-menu p-3" style="max-height: 240px; overflow-y: auto; width: 100%;">
                                                        <?php
                                                        $cat = $event->query("SELECT id, title FROM `tbl_event` ORDER BY id DESC");
                                                        while ($row = $cat->fetch_assoc()) {
                                                            $isPre = ($preselectEid > 0 && (int)$row['id'] === $preselectEid);
                                                            ?>
                                                            <li>
                                                                <label class="dropdown-item">
                                                                    <input type="checkbox" class="cg-type-ev-chk" name="eid[]"
                                                                        value="<?= (int)$row['id']; ?>" <?php echo $isPre ? 'checked' : ''; ?>>
                                                                    <?= htmlspecialchars($row['title']); ?>
                                                                </label>
                                                            </li>
                                                        <?php } ?>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Entry Type <span class="text-danger">*</span></label>
                                                <select id="entryType" name="entrytype" class="form-control select2-single" required>
                                                    <option value="single" selected>Single / Solo Entry</option>
                                                    <option value="couple">Couple &amp; Group Entry</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="adm-form-section">
                                    <div class="adm-section-head">
                                        <i class="fas fa-rupee-sign"></i>
                                        <span>2. Pricing &amp; Inclusions</span>
                                    </div>

                                <div id="ticketDetailsSingle">
                                    <div class="cg-ticket-subcard">
                                        <div class="cg-ticket-subcard-head"><i class="fas fa-user text-primary"></i> Single / Solo Pass</div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Ticket Price</label>
                                                    <input type="text" class="form-control numberonly" name="price"
                                                        placeholder="Enter Ticket Price (0 for Free)">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Discount Price</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input" name="discount_price"
                                                        data-orig-field="price"
                                                        placeholder="Optional discounted price">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted selling price (must be less than Ticket Price)</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Single Pass Label</label>
                                                    <input type="text" class="form-control" name="single_name"
                                                        placeholder="e.g. Solo Guy, Stag Entry">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Inclusions / Description</label>
                                                    <input type="text" class="form-control" name="ticket_description"
                                                        placeholder="e.g. Full Cover Charges (Redeemable in Drinks &amp; Food)">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="ticketDetailsCouple" style="display: none;">

                                    <div id="couplerow" class="cg-ticket-subcard">
                                        <div class="cg-ticket-subcard-head"><i class="fas fa-user-friends text-danger"></i> Couple Pass (2 Guests)</div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Couple Price</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_c"
                                                        placeholder="0 for Free">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Couple Discount Price</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_c"
                                                        data-orig-field="t_price_c"
                                                        placeholder="Optional discounted price">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Couple Ticket Price)</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Couple Inclusions / Description</label>
                                                    <input type="text" class="form-control" name="ticket_description_c"
                                                        placeholder="e.g. Full Cover Charges (Fully Redeemable in Drinks &amp; Food)">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="femalerow" class="cg-ticket-subcard">
                                        <div class="cg-ticket-subcard-head"><i class="fas fa-female text-info"></i> Female Pass (1 Guest)</div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Female Price</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_f"
                                                        placeholder="0 for Free">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Female Discount Price</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_f"
                                                        data-orig-field="t_price_f"
                                                        placeholder="Optional discounted price">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Female Ticket Price)</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Female Inclusions / Description</label>
                                                    <input type="text" class="form-control" name="ticket_description_f"
                                                        placeholder="e.g. Girls Drinks Complimentary">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="malerow" class="cg-ticket-subcard">
                                        <div class="cg-ticket-subcard-head"><i class="fas fa-male text-primary"></i> Male Stag Pass (1 Guest)</div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Male Price</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_m"
                                                        placeholder="Enter Male Price">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Male Discount Price</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_m"
                                                        data-orig-field="t_price_m"
                                                        placeholder="Optional discounted price">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Male Ticket Price)</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Male Inclusions / Description</label>
                                                    <input type="text" class="form-control" name="ticket_description_m"
                                                        placeholder="e.g. Full Cover Charges — Allowed with Couples Only">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                                </div>

                                <div class="adm-form-section">
                                    <div class="adm-section-head">
                                        <i class="fas fa-clock"></i>
                                        <span>3. Schedule, Capacity &amp; Status</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-3 col-sm-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Ticket Limit <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control numberonly" name="tlimit"
                                                    value="100" placeholder="e.g. 100" required="">
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Entry Start Time <span class="text-danger">*</span></label>
                                                <input type="time" class="form-control" name="t_start_time" value="22:00"
                                                    required="">
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Last Entry Time <span class="text-danger">*</span></label>
                                                <input type="time" class="form-control" name="t_end_time" value="03:00"
                                                    required="">
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Ticket Status <span class="text-danger">*</span></label>
                                                <select name="status" class="form-control" required>
                                                    <option value="1" selected>Publish</option>
                                                    <option value="0">UnPublish</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="border rounded p-3 mb-3 bg-light cg-ratio-config-box" style="display: none;">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                        <h6 class="mb-0 fw-bold">Couple &amp; Male Stag Ratio Policy <span class="text-danger">*</span></h6>
                                        <span class="badge bg-primary">Mandatory for Couple Tickets</span>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group mb-2">
                                                <label>Required Couples <span class="text-danger">*</span></label>
                                                <input type="number" min="1" step="1" class="form-control cg-ratio-input"
                                                    name="ratio_couples" placeholder="e.g. 1">
                                                <small class="text-muted">Minimum couples needed (e.g., 1)</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-2">
                                                <label>Min Male Stags / Couple <span class="text-danger">*</span></label>
                                                <input type="number" min="0" step="1" class="form-control cg-ratio-input"
                                                    name="min_stag_qty" placeholder="e.g. 0 or 2">
                                                <small class="text-muted">Min stags when stags included (0 = no min)</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-2">
                                                <label>Max Male Stags / Couple <span class="text-danger">*</span></label>
                                                <input type="number" min="0" step="1" class="form-control cg-ratio-input"
                                                    name="max_stag_qty" placeholder="e.g. 3">
                                                <small class="text-muted">Max stags allowed (0 = stags disallowed)</small>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="hidden" name="couple_ratio" class="cg-couple-ratio-hidden" value="">
                                    <div class="small mt-1 cg-ratio-preview text-muted">Configure required couples and allowed min/max male stag quantities.</div>
                                </div>

                                <div class="form-group mt-3">
                                    <button type="submit" class="btn btn-rounded btn-primary">
                                        <span class="btn-icon-start text-primary"><i class="fa fa-plus"></i></span>
                                        Add Type &amp; Price
                                    </button>
                                </div>
                            </form>
                        </div>

                    </div>
                <?php } ?>
            </div>




        </div>
    </div>

</div>

</div>
<?php include 'include/footer.php'; ?>
<script>
    $(document).ready(function () {
        // Initially hide the Couple Ticket section
        $("#ticketDetailsCouple").hide();

        $(document).on("change", ".cg-type-ev-chk", function () {
            var cnt = $(".cg-type-ev-chk:checked").length;
            $("#typeEvDdBtn").text(cnt > 0 ? (cnt + (cnt === 1 ? " Event Selected" : " Events Selected")) : "Select Event");
        });

        function updateDiscountHint($discInput) {
            var origName = $discInput.data("orig-field");
            var $form = $discInput.closest("form");
            var origVal = parseFloat(($form.find("input[name='" + origName + "']").val() || "").replace(/,/g, "")) || 0;
            var discRaw = ($discInput.val() || "").trim();
            var $hint = $discInput.siblings(".cg-discount-hint");
            if (!discRaw || parseFloat(discRaw) === 0) {
                $discInput.removeClass("is-invalid is-valid");
                $hint.removeClass("text-danger text-success").addClass("text-muted")
                    .text("Optional final discounted selling price (must be less than Ticket Price)");
                return true;
            }
            var discVal = parseFloat(discRaw.replace(/,/g, ""));
            if (isNaN(discVal) || discVal < 0 || origVal <= 0 || discVal >= origVal) {
                $discInput.removeClass("is-valid").addClass("is-invalid");
                $hint.removeClass("text-muted text-success").addClass("text-danger")
                    .text(origVal <= 0
                        ? "Enter a positive original Ticket Price before setting a Discount Price."
                        : "Discount Price must be less than original Ticket Price (" + origVal + ").");
                return false;
            }
            var savings = origVal - discVal;
            var pct = Math.max(1, Math.min(99, Math.round((savings / origVal) * 100)));
            $discInput.removeClass("is-invalid").addClass("is-valid");
            $hint.removeClass("text-muted text-danger").addClass("text-success")
                .text("Valid discount: Customer pays " + discVal + " instead of " + origVal + " (" + pct + "% OFF, saves " + savings + ").");
            return true;
        }

        $(".cg-discount-input").each(function () {
            updateDiscountHint($(this));
        });

        $(document).on("input blur", ".cg-discount-input", function () {
            updateDiscountHint($(this));
        });

        $(document).on("input blur", "input[name='price'], input[name='t_price_c'], input[name='t_price_f'], input[name='t_price_m']", function () {
            var origName = $(this).attr("name");
            var $disc = $(this).closest("form").find(".cg-discount-input[data-orig-field='" + origName + "']");
            if ($disc.length) updateDiscountHint($disc);
        });

        function isCoupleEntry($form) {
            return (($form.find("select[name='entrytype']").val() || "single").toLowerCase() === "couple");
        }

        function validateRatioBox($form, markEmptyInvalid) {
            var $cIn = $form.find("input[name='ratio_couples']");
            var $minIn = $form.find("input[name='min_stag_qty']");
            var $maxIn = $form.find("input[name='max_stag_qty']");
            var $hid = $form.find(".cg-couple-ratio-hidden");
            var $preview = $form.find(".cg-ratio-preview");
            if (!$cIn.length) return { valid: true };

            if (!isCoupleEntry($form)) {
                $cIn.removeClass("is-invalid is-valid");
                $minIn.removeClass("is-invalid is-valid");
                $maxIn.removeClass("is-invalid is-valid");
                $hid.val("");
                $preview.removeClass("text-danger text-success").addClass("text-muted")
                    .text("Configure required couples and allowed min/max male stag quantities.");
                return { valid: true };
            }

            var cStr = ($cIn.val() || "").trim();
            var minStr = ($minIn.val() || "").trim();
            var maxStr = ($maxIn.val() || "").trim();

            $cIn.removeClass("is-invalid is-valid");
            $minIn.removeClass("is-invalid is-valid");
            $maxIn.removeClass("is-invalid is-valid");

            if (!markEmptyInvalid && cStr === "" && minStr === "" && maxStr === "") {
                $hid.val("");
                $preview.removeClass("text-danger text-success").addClass("text-muted")
                    .text("Required for Couple ticket pricing: enter Couples, Min Male Stags, and Max Male Stags.");
                return { valid: false, message: "Couple Ratio configuration is mandatory for Couple tickets. Please fill in Required Couples, Min Male Stags, and Max Male Stags." };
            }

            var intRe = /^\d+$/;
            if (!intRe.test(cStr) || parseInt(cStr, 10) < 1) {
                $cIn.addClass("is-invalid");
                var msgC = "Required Couples is mandatory and must be a whole number of at least 1.";
                $preview.removeClass("text-muted text-success").addClass("text-danger").text(msgC);
                return { valid: false, field: $cIn, message: msgC };
            }
            if (!intRe.test(minStr)) {
                $minIn.addClass("is-invalid");
                var msgMin = "Min Male Stags per Couple is mandatory and must be 0 or a positive whole number.";
                $preview.removeClass("text-muted text-success").addClass("text-danger").text(msgMin);
                return { valid: false, field: $minIn, message: msgMin };
            }
            if (!intRe.test(maxStr)) {
                $maxIn.addClass("is-invalid");
                var msgMax = "Max Male Stags per Couple is mandatory and must be 0 or a positive whole number.";
                $preview.removeClass("text-muted text-success").addClass("text-danger").text(msgMax);
                return { valid: false, field: $maxIn, message: msgMax };
            }

            var cr = parseInt(cStr, 10);
            var minQ = parseInt(minStr, 10);
            var maxQ = parseInt(maxStr, 10);

            if (minQ > maxQ) {
                $minIn.addClass("is-invalid");
                $maxIn.addClass("is-invalid");
                var msgOrder = "Min Male Stags (" + minQ + ") cannot be greater than Max Male Stags (" + maxQ + ").";
                $preview.removeClass("text-muted text-success").addClass("text-danger").text(msgOrder);
                return { valid: false, field: $minIn, message: msgOrder };
            }

            $cIn.addClass("is-valid");
            $minIn.addClass("is-valid");
            $maxIn.addClass("is-valid");
            $hid.val(cr + ":" + maxQ);

            var cWord = cr === 1 ? "Couple" : "Couples";
            var summary = "";
            if (maxQ === 0) {
                summary = "Valid policy (" + cr + ":0): Male stag entry is not permitted for this ticket.";
            } else if (minQ > 0 && minQ < maxQ) {
                summary = "Valid policy (" + cr + ":" + minQ + "-" + maxQ + "): " + cr + " " + cWord + " allows " + minQ + " to " + maxQ + " Male Stags.";
            } else if (minQ > 0 && minQ === maxQ) {
                summary = "Valid policy (" + cr + ":" + maxQ + "): " + cr + " " + cWord + " allows exactly " + maxQ + " " + (maxQ === 1 ? "Male Stag." : "Male Stags.");
            } else {
                summary = "Valid policy (" + cr + ":" + maxQ + "): " + cr + " " + cWord + " allows up to " + maxQ + " " + (maxQ === 1 ? "Male Stag" : "Male Stags") + " (0-" + maxQ + ").";
            }
            $preview.removeClass("text-muted text-danger").addClass("text-success").text(summary);
            return { valid: true };
        }

        $("form").each(function () {
            if ($(this).find(".cg-ratio-input").length) {
                validateRatioBox($(this), false);
            }
        });

        $(document).on("input blur", ".cg-ratio-input", function () {
            validateRatioBox($(this).closest("form"), true);
        });

        // Pre-submit validation hook called by js/admin-core.js before AJAX POST
        window.beforeAdminFormSubmit = function ($form) {
            if ($form.find("input[name='eid[]']").length && $form.find("input[name='eid[]']:checked").length === 0) {
                if (window.notifyAdmin) {
                    window.notifyAdmin("error", "Event Required", "Please select at least one event.");
                }
                return false;
            }

            if (isCoupleEntry($form)) {
                var ratioRes = validateRatioBox($form, true);
                if (!ratioRes.valid) {
                    if (ratioRes.field && ratioRes.field.length) {
                        ratioRes.field.focus();
                    }
                    if (window.notifyAdmin) {
                        window.notifyAdmin("error", "Invalid Couple Ratio", ratioRes.message);
                    }
                    return false;
                }
            }

            var discountValid = true;
            var entryType = ($form.find("select[name='entrytype']").val() || "single").toLowerCase();
            var $activeSection = entryType === "couple" ? $form.find("#ticketDetailsCouple") : $form.find("#ticketDetailsSingle");
            $activeSection.find(".cg-discount-input").each(function () {
                if (!updateDiscountHint($(this))) {
                    discountValid = false;
                }
            });
            if (!discountValid) {
                if (window.notifyAdmin) {
                    window.notifyAdmin("error", "Invalid Discount Price", "Discount Price must be less than the original Ticket Price.");
                }
                return false;
            }
            return true;
        };

        // Listen for changes in the Entry Type dropdown: show & require ratio only for Couple entry type
        $("select[name='entrytype']").on("change", function () {
            var $form = $(this).closest("form");
            var selectedValue = ($(this).val() || "single").toLowerCase();
            var $ratioBox = $form.find(".cg-ratio-config-box");
            var $ratioInputs = $ratioBox.find(".cg-ratio-input");
            if (selectedValue === "couple") {
                $("#ticketDetailsSingle").hide();
                $("#ticketDetailsCouple").show();
                $("#ticketDetailsSingle input[name='price']").prop("required", false);
                $ratioBox.show();
                $ratioInputs.prop("required", true);
            } else {
                $("#ticketDetailsSingle").show();
                $("#ticketDetailsCouple").hide();
                $("#ticketDetailsSingle input[name='price']").prop("required", true);
                $ratioBox.hide();
                $ratioInputs.prop("required", false).removeClass("is-invalid is-valid");
            }
            validateRatioBox($form, false);
        }).trigger("change"); // Trigger change to apply default behavior
    });
</script>

</body>

</html>