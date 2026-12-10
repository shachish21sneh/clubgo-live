<?php
include 'include/top.php';
include 'include/sidebar.php';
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
                    $data = $event->query("select * from  tbl_type_price where id=" . $_GET['id'] . "")->fetch_assoc();
                    ?>
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Edit Type & Price</h4>
                        </div>
                        <div class="card-body">
                            <form method="post" enctype="multipart/form-data">


                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Name</label>
                                            <input type="text" class="form-control" name="name"
                                                value="<?php echo $data['name']; ?>" placeholder="Enter ticket name Type"
                                                required="">
                                                <input type="hidden" name="id" value="<?php echo $_GET['id']; ?>" />
                                                <input type="hidden" name="type" value="edit_type" />
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Detail</label>
                                            <input type="text" class="form-control" name="detail"
                                                value="<?php echo $data['details']; ?>" placeholder="Enter Ticket Detail"
                                                required="">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select Event</label>
                                            <select name="eid" class="form-control select2-single" required>
                                                <option value="" disabled selected>Select Event</option>
                                                <?php
                                                $cat = $event->query("SELECT id, title FROM tbl_event ORDER BY id DESC");
                                                while ($row = $cat->fetch_assoc()) {
                                                    ?>
                                                    <option value="<?php echo $row['id']; ?>" <?php if ($data['eid'] == $row['id']) {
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
                                            <label>Select Entry Type</label>
                                            <select id="entryType" name="entrytype" class="form-control select2-single" required>
                                                <option value="single" <?php echo ($data['entry_type'] ?? '') == 'single' ? 'selected' : ''; ?>>Single</option>
                                                <option value="couple" <?php echo ($data['entry_type'] ?? '') == 'couple' ? 'selected' : ''; ?>>Couple</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div id="ticketDetailsSingle">
                                    <div class="row">

                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label>Ticket Price</label>
                                                <input type="text" class="form-control numberonly"
                                                    value="<?php echo $data['price']; ?>" name="price"
                                                    placeholder="Enter Ticket Price">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label>Discount Price</label>
                                                <input type="text" class="form-control numberonly cg-discount-input" name="discount_price"
                                                    data-orig-field="price"
                                                    value="<?php echo $data['discount_price']; ?>"
                                                    placeholder="Enter Discount Price">
                                                <small class="text-muted cg-discount-hint">Optional final discounted selling price (must be less than Ticket Price)</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label>Ticket Description</label>
                                                <input type="text" class="form-control" name="ticket_description"
                                                value="<?php echo $data['description']; ?>"
                                                    placeholder="Enter Ticket Description">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label>Single Name</label>
                                                <input type="text" class="form-control" name="single_name"
                                                value="<?php echo $data['single_name']; ?>"
                                                    placeholder="Single Name">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="ticketDetailsCouple" style="display: none;">

                                    <div id="couplerow">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Ticket Price for Couple</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_c"
                                                    value="<?php echo $data['couple_price']; ?>"
                                                        placeholder="Enter Ticket Price for Couple">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Discount Price for Couple</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_c"
                                                        data-orig-field="t_price_c"
                                                        value="<?php echo $data['discount_couple_price']; ?>"
                                                        placeholder="Enter Discount Price for Couple">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Couple Ticket Price)</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group mb-3">
                                                <label>Ticket Description for Couple</label>
                                                <input type="text" class="form-control" name="ticket_description_c"
                                                value="<?php echo $data['description_couple']; ?>"
                                                    placeholder="Enter Ticket Description for Couple">
                                            </div>
                                        </div>

                                    </div>

                                    <div id="femalerow">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Ticket Price for Female</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_f"
                                                    value="<?php echo $data['female_price']; ?>"
                                                        placeholder="Enter Ticket Price for Female">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Discount Price for Female</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_f"
                                                        data-orig-field="t_price_f"
                                                        value="<?php echo $data['discount_female_price']; ?>"
                                                        placeholder="Enter Discount Price for Female">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Female Ticket Price)</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group mb-3">
                                                <label>Ticket Description for Female</label>
                                                <input type="text" class="form-control" name="ticket_description_f"
                                                value="<?php echo $data['description_female']; ?>"
                                                    placeholder="Enter Ticket Description for Female">
                                            </div>
                                        </div>

                                    </div>


                                    <div id="malerow">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Ticket Price for Male</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_m"
                                                    value="<?php echo $data['male_price']; ?>"
                                                        placeholder="Enter Ticket Price for Male">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Discount Price for Male</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                    value="<?php echo $data['discount_male_price']; ?>"
                                                        name="discount_price_m"
                                                        data-orig-field="t_price_m"
                                                        placeholder="Enter Discount Price for Male">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Male Ticket Price)</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group mb-3">
                                                <label>Ticket Description for Male</label>
                                                <input type="text" class="form-control" name="ticket_description_m"
                                                value="<?php echo $data['description_male']; ?>"
                                                    placeholder="Enter Ticket Description for Male">
                                            </div>
                                        </div>

                                    </div>

                                </div>
                                </br></br>

                                <div class="row">
                                    <!-- <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Event Type</label>
                                            <input type="text" class="form-control" name="etype"
                                                value="<?php echo $data['type']; ?>" placeholder="Enter Event Type"
                                                required="">
                                            <input type="hidden" name="type" value="edit_type" />
                                           
                                        </div>
                                    </div> -->
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Event Ticket Limit</label>
                                            <input type="text" class="form-control numberonly"
                                                value="<?php echo $data['tlimit']; ?>" name="tlimit"
                                                placeholder="Enter Ticket Limit" required="">
                                        </div>
                                    </div>

                                </div>

                                <div class="row">

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Ticket Start Time</label>
                                            <input type="text" class="form-control" name="t_start_time" 
                                            value="<?php echo $data['start_time']; ?>"
                                            placeholder="12:10"
                                                required="">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Ticket End Time</label>
                                            <input type="text" class="form-control" name="t_end_time"
                                            value="<?php echo $data['end_time']; ?>"
                                             placeholder="12:10"
                                                required="">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Couple Ratio (Couples : Male Stags)</label>
                                            <input type="text" class="form-control"
                                                value="<?php echo htmlspecialchars($data['couple_ratio'] ?? ''); ?>" name="couple_ratio"
                                                placeholder="e.g. 1:3" required="">
                                            <small class="text-muted">Format: Couples:Males (e.g., 1:3 allows up to 3 male stags per 1 couple; 1:0 disallows male stags)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Ticket Status</label>
                                            <select name="status" class="form-control" required>
                                                <option value="">Select Status</option>
                                                <option value="1" <?php if ($data['status'] == 1) {
                                                    echo 'selected';
                                                } ?>>
                                                    Publish</option>
                                                <option value="0" <?php if ($data['status'] == 0) {
                                                    echo 'selected';
                                                } ?>>
                                                    UnPublish</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <button type="submit" class="btn btn-rounded btn-primary">
                                        <span class="btn-icon-start text-primary"><i class="fa fa-list"></i></span>
                                        Edit Type & Price
                                    </button>
                                </div>

                            </form>
                        </div>

                    </div>
                    <?php
                } else {
                    ?>
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Add Type & Price</h4>
                        </div>
                        <div class="card-body">
                            <form method="post" enctype="multipart/form-data">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Name</label>
                                            <input type="text" class="form-control" name="name"
                                                placeholder="Enter ticket name Type" required="">
                                                <input type="hidden" name="type" value="add_type" />
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Detail</label>
                                            <input type="text" class="form-control" name="detail"
                                                placeholder="Enter Ticket Detail" required="">
                                        </div>
                                    </div>
                                </div>


                            

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Select Event</label>
                                            <div class="dropdown" data-bs-auto-close="outside">
                                                <button class="btn btn-outline-primary dropdown-toggle w-100" type="button"
                                                    data-bs-toggle="dropdown">
                                                    Select Event
                                                </button>
                                                <ul class="dropdown-menu p-3" style="max-height: 200px; overflow-y: auto;">
                                                    <?php
                                                    $cat = $event->query("SELECT id, title FROM `tbl_event` ORDER BY id DESC");
                                                    while ($row = $cat->fetch_assoc()) { ?>
                                                        <li>
                                                            <label class="dropdown-item">
                                                                <input type="checkbox" name="eid[]"
                                                                    value="<?= $row['id']; ?>">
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
                                            <label>Select Entry Type</label>
                                            <select id="entryType" name="entrytype" class="form-control select2-single" required>
                                                <option value="single" selected>Single</option>
                                                <option value="couple">Couple</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div id="ticketDetailsSingle">
                                    <div class="row">

                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label>Ticket Price</label>
                                                <input type="text" class="form-control numberonly" name="price"
                                                    placeholder="Enter Ticket Price">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label>Discount Price</label>
                                                <input type="text" class="form-control numberonly cg-discount-input" name="discount_price"
                                                    data-orig-field="price"
                                                    placeholder="Enter Discount Price">
                                                <small class="text-muted cg-discount-hint">Optional final discounted selling price (must be less than Ticket Price)</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label>Ticket Description</label>
                                                <input type="text" class="form-control" name="ticket_description"
                                                    placeholder="Enter Ticket Description">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label>Single Name</label>
                                                <input type="text" class="form-control" name="single_name"
                                                    placeholder="Single Name">
                                            </div>
                                        </div>
                                    </div>
                                </div>


                                <div id="ticketDetailsCouple" style="display: none;">

                                    <div id="couplerow">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Ticket Price for Couple</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_c"
                                                        placeholder="Enter Ticket Price for Couple">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Discount Price for Couple</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_c"
                                                        data-orig-field="t_price_c"
                                                        placeholder="Enter Discount Price for Couple">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Couple Ticket Price)</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group mb-3">
                                                <label>Ticket Description for Couple</label>
                                                <input type="text" class="form-control" name="ticket_description_c"
                                                    placeholder="Enter Ticket Description for Couple">
                                            </div>
                                        </div>

                                    </div>

                                    <div id="femalerow">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Ticket Price for Female</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_f"
                                                        placeholder="Enter Ticket Price for Female">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Discount Price for Female</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_f"
                                                        data-orig-field="t_price_f"
                                                        placeholder="Enter Discount Price for Female">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Female Ticket Price)</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group mb-3">
                                                <label>Ticket Description for Female</label>
                                                <input type="text" class="form-control" name="ticket_description_f"
                                                    placeholder="Enter Ticket Description for Female">
                                            </div>
                                        </div>

                                    </div>


                                    <div id="malerow">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Ticket Price for Male</label>
                                                    <input type="text" class="form-control numberonly" name="t_price_m"
                                                        placeholder="Enter Ticket Price for Male">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label>Discount Price for Male</label>
                                                    <input type="text" class="form-control numberonly cg-discount-input"
                                                        name="discount_price_m"
                                                        data-orig-field="t_price_m"
                                                        placeholder="Enter Discount Price for Male">
                                                    <small class="text-muted cg-discount-hint">Optional final discounted price (must be less than Male Ticket Price)</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group mb-3">
                                                <label>Ticket Description for Male</label>
                                                <input type="text" class="form-control" name="ticket_description_m"
                                                    placeholder="Enter Ticket Description for Male">
                                            </div>
                                        </div>

                                    </div>

                                </div>
                                </br></br>

                                <div class="row">
                                    <!-- <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Event Type</label>
                                            <input type="text" class="form-control" name="etype"
                                                placeholder="Enter Event Type" required="">
                                            <input type="hidden" name="type" value="add_type" />
                                        </div>
                                    </div> -->
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Event Ticket Limit</label>
                                            <input type="text" class="form-control numberonly" name="tlimit"
                                                placeholder="Enter Ticket Limit" required="">
                                        </div>
                                    </div>

                                </div>


                                <div class="row">

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Ticket Start Time</label>
                                            <input type="text" class="form-control" name="t_start_time" placeholder="12:10"
                                                required="">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Ticket End Time</label>
                                            <input type="text" class="form-control" name="t_end_time" placeholder="12:10"
                                                required="">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Couple Ratio (Couples : Male Stags)</label>
                                            <input type="text" class="form-control" name="couple_ratio" placeholder="e.g. 1:3"
                                                required="">
                                            <small class="text-muted">Format: Couples:Males (e.g., 1:3 allows up to 3 male stags per 1 couple; 1:0 disallows male stags)</small>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Ticket Status</label>
                                            <select name="status" class="form-control" required>
                                                <option value="">Select Status</option>
                                                <option value="1">Publish</option>
                                                <option value="0">UnPublish</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <button type="submit" class="btn btn-rounded btn-primary">
                                        <span class="btn-icon-start text-primary"><i class="fa fa-list"></i></span>
                                        Add Type & Price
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

        // Listen for changes in the select dropdown
        $("select[name='entrytype']").change(function () {
            var selectedValue = $(this).val();
            if (selectedValue === "couple") {
                $("#ticketDetailsSingle").hide();
                $("#ticketDetailsCouple").show();
                $("#ticketDetailsSingle input[name='price']").prop("required", false);
            } else {
                $("#ticketDetailsSingle").show();
                $("#ticketDetailsCouple").hide();
                $("#ticketDetailsSingle input[name='price']").prop("required", true);
            }
        }).trigger("change"); // Trigger change to apply default behavior
    });
</script>

</body>

</html>