<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

header('Content-Type: application/json; charset=utf-8');

$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true) ?? [];

$action = $_GET['action'] ?? $data['action'] ?? '';

// 1. User Login
if ($action === 'login') {
    $mobile = trim($data['mobile'] ?? '');
    $password = trim($data['password'] ?? '');

    if (empty($mobile) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Please provide both mobile number and password.']);
        exit;
    }

    $escapedMobile = $event->real_escape_string($mobile);
    $md5Pass = md5($password);

    $check = $event->query("SELECT * FROM tbl_user WHERE (mobile='$escapedMobile' OR email='$escapedMobile') AND status=1");
    if ($check && $check->num_rows > 0) {
        $user = $check->fetch_assoc();
        if ($user['password'] === $md5Pass || $user['password'] === $password) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_mobile'] = $user['mobile'];
            $_SESSION['user_wallet'] = $user['wallet'];
            $_SESSION['user_pic'] = $user['pro_pic'] ?? 'images/profile/pic1.jpg';

            echo json_encode(['status' => 'success', 'message' => 'Logged in successfully!', 'user' => $user]);
            exit;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid password. Please try again.']);
            exit;
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found or account is deactivated.']);
        exit;
    }
}

// 2. User Registration
if ($action === 'register') {
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $mobile = trim($data['mobile'] ?? '');
    $password = trim($data['password'] ?? '');
    $referral = trim($data['referral'] ?? '');

    if (empty($name) || empty($email) || empty($mobile) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }

    $escapedMobile = $event->real_escape_string($mobile);
    $escapedEmail = $event->real_escape_string($email);
    $escapedName = $event->real_escape_string($name);
    $md5Pass = md5($password);

    $exist = $event->query("SELECT id FROM tbl_user WHERE mobile='$escapedMobile' OR email='$escapedEmail'");
    if ($exist && $exist->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Mobile number or email already registered. Please sign in.']);
        exit;
    }

    // Generate user referral code
    $myCode = rand(1000, 9999);
    $initialWallet = (float)($set['scredit'] ?? 0);
    $now = date('Y-m-d H:i:s');

    // Insert user
    $insertSql = "INSERT INTO tbl_user (name, email, mobile, password, ccode, code, refercode, wallet, status, rdate) 
                  VALUES ('$escapedName', '$escapedEmail', '$escapedMobile', '$md5Pass', '+91', $myCode, '$referral', '$initialWallet', 1, '$now')";
    
    if ($event->query($insertSql)) {
        $userId = $event->insert_id;

        // Welcome wallet credit report
        if ($initialWallet > 0) {
            $event->query("INSERT INTO wallet_report (uid, message, status, amt, tdate) VALUES ($userId, 'Welcome SignUp Bonus', 'Credit', '$initialWallet', '$now')");
        }

        // Check if referral code was provided
        if (!empty($referral)) {
            $refCheck = $event->query("SELECT id, wallet FROM tbl_user WHERE code='" . $event->real_escape_string($referral) . "'");
            if ($refCheck && $refCheck->num_rows > 0) {
                $refUser = $refCheck->fetch_assoc();
                $rcredit = (float)($set['rcredit'] ?? 0);
                if ($rcredit > 0) {
                    $newWallet = $refUser['wallet'] + $rcredit;
                    $event->query("UPDATE tbl_user SET wallet=$newWallet WHERE id=" . $refUser['id']);
                    $event->query("INSERT INTO wallet_report (uid, message, status, amt, tdate) VALUES (" . $refUser['id'] . ", 'Referral Bonus for inviting $name', 'Credit', '$rcredit', '$now')");
                }
            }
        }

        $_SESSION['user_id'] = $userId;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_mobile'] = $mobile;
        $_SESSION['user_wallet'] = $initialWallet;
        $_SESSION['user_pic'] = 'images/profile/pic1.jpg';

        echo json_encode(['status' => 'success', 'message' => 'Account created successfully!']);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to create account. Please try again.']);
        exit;
    }
}

// 3. User Logout
if ($action === 'logout') {
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['user_mobile'], $_SESSION['user_wallet'], $_SESSION['user_pic']);
    echo json_encode(['status' => 'success']);
    exit;
}

// 3b. Send OTP (mirrors eapi/e_send_otp.php)
if ($action === 'send_otp') {
    $mobile = preg_replace('/\D+/', '', trim($data['mobile'] ?? ''));
    if (strlen($mobile) !== 10) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid 10-digit mobile number.']);
        exit;
    }

    $escapedMobile = $event->real_escape_string($mobile);
    $otp = rand(100000, 999999);

    $checkExist = $event->query("SELECT id FROM tbl_otp_verification WHERE mobile = '$escapedMobile' ORDER BY id DESC LIMIT 1");
    if ($checkExist && $checkExist->num_rows > 0) {
        $event->query("UPDATE tbl_otp_verification SET otp = '$otp', status = 0, created_at = CURRENT_TIMESTAMP WHERE mobile = '$escapedMobile'");
    } else {
        $event->query("INSERT INTO tbl_otp_verification (mobile, otp) VALUES ('$escapedMobile', '$otp')");
    }

    $userCheck = $event->query("SELECT id, name, status FROM tbl_user WHERE mobile = '$escapedMobile' LIMIT 1");
    $isRegistered = ($userCheck && $userCheck->num_rows > 0);
    if ($isRegistered) {
        $uInfo = $userCheck->fetch_assoc();
        if ((int)$uInfo['status'] !== 1) {
            echo json_encode(['status' => 'error', 'message' => 'Your account has been deactivated. Please contact support.']);
            exit;
        }
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'OTP sent successfully!',
        'otp' => (string)$otp,
        'is_registered' => $isRegistered
    ]);
    exit;
}

// 3c. Verify OTP & Sign In (mirrors eapi/e_verify_otp.php)
if ($action === 'verify_otp') {
    $mobile = preg_replace('/\D+/', '', trim($data['mobile'] ?? ''));
    $otp = trim($data['otp'] ?? '');
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');

    if (strlen($mobile) !== 10 || empty($otp)) {
        echo json_encode(['status' => 'error', 'message' => 'Mobile number and OTP are required.']);
        exit;
    }

    $escapedMobile = $event->real_escape_string($mobile);
    $escapedOtp = $event->real_escape_string($otp);

    $check = $event->query("SELECT * FROM tbl_otp_verification WHERE mobile = '$escapedMobile' AND otp = '$escapedOtp' AND status = 0 ORDER BY created_at DESC LIMIT 1");
    if (!$check || $check->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid OTP or already verified. Please try again.']);
        exit;
    }

    $otpRow = $check->fetch_assoc();
    $event->query("UPDATE tbl_otp_verification SET status = 1 WHERE id = " . (int)$otpRow['id']);

    $uRes = $event->query("SELECT * FROM tbl_user WHERE mobile = '$escapedMobile' LIMIT 1");
    if ($uRes && $uRes->num_rows > 0) {
        $user = $uRes->fetch_assoc();
        if ((int)$user['status'] !== 1) {
            echo json_encode(['status' => 'error', 'message' => 'Your account is deactivated.']);
            exit;
        }
    } else {
        // Quick OTP registration for new user
        $finalName = $name !== '' ? $name : ('Guest ' . substr($mobile, -4));
        $finalEmail = $email !== '' ? $email : ($mobile . '@clubgo.in');
        $escName = $event->real_escape_string($finalName);
        $escEmail = $event->real_escape_string($finalEmail);
        $myCode = rand(1000, 9999);
        $initialWallet = (float)($set['scredit'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $md5Pass = md5('clubgo_' . $mobile);

        $event->query("INSERT INTO tbl_user (name, email, mobile, password, ccode, code, wallet, status, rdate) VALUES ('$escName', '$escEmail', '$escapedMobile', '$md5Pass', '+91', $myCode, '$initialWallet', 1, '$now')");
        $newUid = (int)$event->insert_id;
        if ($initialWallet > 0 && $newUid > 0) {
            $event->query("INSERT INTO wallet_report (uid, message, status, amt, tdate) VALUES ($newUid, 'Welcome SignUp Bonus', 'Credit', '$initialWallet', '$now')");
        }
        $user = $event->query("SELECT * FROM tbl_user WHERE id = $newUid LIMIT 1")->fetch_assoc();
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_mobile'] = $user['mobile'];
    $_SESSION['user_wallet'] = $user['wallet'];
    $_SESSION['user_pic'] = $user['pro_pic'] ?? 'images/profile/pic1.jpg';

    echo json_encode(['status' => 'success', 'message' => 'Logged in successfully!', 'user' => $user]);
    exit;
}

// 4. Toggle Bookmark
if ($action === 'toggle_bookmark') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['status' => 'need_login', 'message' => 'Please sign in to save your favorites.']);
        exit;
    }

    $uid = (int)$_SESSION['user_id'];
    $type = $data['type'] ?? 'event';
    $id = (int)($data['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
        exit;
    }

    if ($type === 'event') {
        $check = $event->query("SELECT id FROM tbl_fav WHERE uid=$uid AND eid=$id");
        if ($check && $check->num_rows > 0) {
            $event->query("DELETE FROM tbl_fav WHERE uid=$uid AND eid=$id");
            echo json_encode(['status' => 'success', 'bookmarked' => false]);
        } else {
            $event->query("INSERT INTO tbl_fav (uid, eid) VALUES ($uid, $id)");
            echo json_encode(['status' => 'success', 'bookmarked' => true]);
        }
        exit;
    } else {
        $check = $event->query("SELECT id FROM tbl_fav_venue WHERE uid=$uid AND vid=$id");
        if ($check && $check->num_rows > 0) {
            $event->query("DELETE FROM tbl_fav_venue WHERE uid=$uid AND vid=$id");
            echo json_encode(['status' => 'success', 'bookmarked' => false]);
        } else {
            $event->query("INSERT INTO tbl_fav_venue (uid, vid) VALUES ($uid, $id)");
            echo json_encode(['status' => 'success', 'bookmarked' => true]);
        }
        exit;
    }
}

// 5. Search Suggestions
if ($action === 'search_suggest') {
    $q = trim($_GET['q'] ?? '');
    $results = [];

    if (strlen($q) >= 2) {
        $escaped = $event->real_escape_string($q);
        
        // Search Events (Current & Future only)
        $today = date('Y-m-d');
        $events = $event->query("SELECT id, priority, title, slug, img, place_name, sdate FROM tbl_event WHERE status=1 AND sdate >= '$today' AND (title LIKE '%$escaped%' OR place_name LIKE '%$escaped%') ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 5");
        while ($ev = $events->fetch_assoc()) {
            $date = date_create($ev['sdate']);
            $results[] = [
                'type' => 'Event',
                'title' => $ev['title'],
                'subtitle' => ($ev['place_name'] ?: 'Event') . ' • ' . date_format($date, 'd M'),
                'img' => get_image_url($ev['img']),
                'url' => cg_event_url($ev)
            ];
        }

        // Search Venues
        $venues = $event->query("SELECT loc_id, priority, loc_title, slug, loc_image, loc_customer_headlines FROM tbl_veneu WHERE loc_status='A' AND (loc_title LIKE '%$escaped%' OR loc_customer_headlines LIKE '%$escaped%') ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, loc_updated_on DESC, loc_id DESC LIMIT 4");
        while ($ve = $venues->fetch_assoc()) {
            $results[] = [
                'type' => 'Club/Venue',
                'title' => $ve['loc_title'],
                'subtitle' => $ve['loc_customer_headlines'] ?: 'Club & Lounge',
                'img' => get_image_url($ve['loc_image']),
                'url' => cg_venue_url($ve)
            ];
        }
    }

    echo json_encode(['status' => 'success', 'results' => $results]);
    exit;
}

// 6. Get Active Coupons (mirrors eapi/e_couponlist.php)
if ($action === 'get_coupons') {
    $today = date('Y-m-d');
    $coupons = [];
    $sel = $event->query("SELECT * FROM tbl_coupon WHERE status=1 ORDER BY id DESC");
    if ($sel) {
        while ($row = $sel->fetch_assoc()) {
            if (!empty($row['cdate']) && $row['cdate'] < $today) {
                $event->query("UPDATE tbl_coupon SET status=0 WHERE id=" . (int)$row['id']);
            } else {
                $coupons[] = [
                    'id' => (int)$row['id'],
                    'c_img' => get_image_url($row['c_img'] ?? ''),
                    'cdate' => $row['cdate'],
                    'c_desc' => $row['c_desc'] ?? '',
                    'c_value' => (float)$row['c_value'],
                    'coupon_code' => $row['c_title'],
                    'coupon_title' => $row['ctitle'] ?: $row['c_title'],
                    'min_amt' => (float)($row['min_amt'] ?? 0)
                ];
            }
        }
    }
    echo json_encode(['status' => 'success', 'coupons' => $coupons]);
    exit;
}

// 7. Check Coupon Code (mirrors eapi/e_check_coupon.php)
if ($action === 'check_coupon') {
    $code = trim($data['code'] ?? '');
    $cid = (int)($data['cid'] ?? 0);
    $orderAmt = (float)($data['amount'] ?? 0);
    $today = date('Y-m-d');

    if ($cid <= 0 && empty($code)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a coupon code.']);
        exit;
    }

    if ($cid > 0) {
        $check = $event->query("SELECT * FROM tbl_coupon WHERE id=$cid AND status=1 LIMIT 1");
    } else {
        $escapedCode = $event->real_escape_string($code);
        $check = $event->query("SELECT * FROM tbl_coupon WHERE (c_title='$escapedCode' OR ctitle='$escapedCode') AND status=1 LIMIT 1");
    }

    if ($check && $check->num_rows > 0) {
        $coupon = $check->fetch_assoc();
        if (!empty($coupon['cdate']) && $coupon['cdate'] < $today) {
            $event->query("UPDATE tbl_coupon SET status=0 WHERE id=" . (int)$coupon['id']);
            echo json_encode(['status' => 'error', 'message' => 'This coupon has expired.']);
            exit;
        }
        $minAmt = (float)($coupon['min_amt'] ?? 0);
        $discountVal = (float)$coupon['c_value'];

        if ($orderAmt < $minAmt) {
            echo json_encode(['status' => 'error', 'message' => 'Minimum order amount for this coupon is ₹' . number_format($minAmt, 0)]);
            exit;
        }

        echo json_encode([
            'status' => 'success',
            'discount' => $discountVal,
            'coupon_id' => (int)$coupon['id'],
            'coupon_code' => $coupon['c_title'],
            'title' => $coupon['ctitle'] ?: $coupon['c_title'],
            'min_amt' => $minAmt,
            'message' => 'Coupon applied! You saved ₹' . number_format($discountVal, 0)
        ]);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired coupon code.']);
        exit;
    }
}

// 8. Book Event Ticket (mirrors eapi/e_book_ticket.php & mobile app ticket.dart)
if ($action === 'book_ticket') {
    $uid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

    // Guest lookup / auto-create when not logged in
    if ($uid <= 0) {
        $guestName = trim($data['guest_name'] ?? '');
        $guestMobile = preg_replace('/\D+/', '', trim($data['guest_mobile'] ?? ''));
        $guestEmail = trim($data['guest_email'] ?? '');

        if (empty($guestName) || strlen($guestMobile) < 10) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter your full name and valid 10-digit mobile number.']);
            exit;
        }

        $escMobile = $event->real_escape_string($guestMobile);
        $uCheck = $event->query("SELECT * FROM tbl_user WHERE mobile='$escMobile' LIMIT 1");
        if ($uCheck && $uCheck->num_rows > 0) {
            $uRow = $uCheck->fetch_assoc();
            if ((int)$uRow['status'] !== 1) {
                echo json_encode(['status' => 'error', 'message' => 'This mobile number is deactivated.']);
                exit;
            }
            $uid = (int)$uRow['id'];
            $_SESSION['user_id'] = $uid;
            $_SESSION['user_name'] = $uRow['name'];
            $_SESSION['user_email'] = $uRow['email'];
            $_SESSION['user_mobile'] = $uRow['mobile'];
            $_SESSION['user_wallet'] = $uRow['wallet'];
            $_SESSION['user_pic'] = $uRow['pro_pic'] ?? 'images/profile/pic1.jpg';
        } else {
            $escName = $event->real_escape_string($guestName);
            $escEmail = $event->real_escape_string($guestEmail ?: ($guestMobile . '@clubgo.in'));
            $myCode = rand(1000, 9999);
            $now = date('Y-m-d H:i:s');
            $initialWallet = (float)($set['scredit'] ?? 0);
            $event->query("INSERT INTO tbl_user (name, email, mobile, password, ccode, code, wallet, status, rdate) VALUES ('$escName', '$escEmail', '$escMobile', '" . md5('clubgo_' . $guestMobile) . "', '+91', $myCode, '$initialWallet', 1, '$now')");
            $uid = (int)$event->insert_id;
            $_SESSION['user_id'] = $uid;
            $_SESSION['user_name'] = $guestName;
            $_SESSION['user_email'] = $guestEmail ?: ($guestMobile . '@clubgo.in');
            $_SESSION['user_mobile'] = $guestMobile;
            $_SESSION['user_wallet'] = $initialWallet;
            $_SESSION['user_pic'] = 'images/profile/pic1.jpg';
        }
    }

    $eid = (int)($data['eid'] ?? 0);
    $typeid = (int)($data['typeid'] ?? 0);
    $selectDate = trim($data['select_date'] ?? '');
    $arrivalTime = trim($data['arrival_time'] ?? '');
    $singleQtyInput = max(0, (int)($data['single_qty'] ?? 0));
    $guestsCouple = max(0, (int)($data['guests_couple'] ?? 0));
    $guestsMale = max(0, (int)($data['guests_male'] ?? 0));
    $guestsFemale = max(0, (int)($data['guests_female'] ?? 0));
    $couponId = (int)($data['coupon_id'] ?? 0);
    $useWalletFlag = !empty($data['use_wallet']);

    if ($eid <= 0 || $typeid <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please select a valid event and ticket type.']);
        exit;
    }

    $evRow = $event->query("SELECT * FROM tbl_event WHERE id=$eid AND status=1 LIMIT 1")->fetch_assoc();
    if (!$evRow) {
        echo json_encode(['status' => 'error', 'message' => 'Event not found or unavailable.']);
        exit;
    }
    if (strtoupper((string)$evRow['non_booking']) === 'TRUE') {
        echo json_encode(['status' => 'error', 'message' => 'This event uses RSVP contact booking. Please use the RSVP button.']);
        exit;
    }

    cg_ensure_ratio_columns($event);
    $tp = $event->query("SELECT * FROM tbl_type_price WHERE id=$typeid AND eid=$eid LIMIT 1")->fetch_assoc();
    if (!$tp) {
        echo json_encode(['status' => 'error', 'message' => 'Selected ticket type not found.']);
        exit;
    }

    $isSingleTier = (strtolower(trim((string)($tp['entry_type'] ?? 'couple'))) === 'single');
    $resolvedSingleQty = null;

    if ($isSingleTier) {
        $resolvedSingleQty = ($singleQtyInput > 0)
            ? $singleQtyInput
            : (($guestsCouple * 2) + $guestsMale + $guestsFemale);
        if ($resolvedSingleQty <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please select at least one ticket.']);
            exit;
        }
        // Single-user ticket never carries Couple/Male/Female split counts
        $guestsCouple = 0;
        $guestsMale = 0;
        $guestsFemale = 0;
    } else {
        if ($guestsCouple === 0 && $guestsMale === 0 && $guestsFemale === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please select at least one ticket.']);
            exit;
        }

        // Validate Couple:Male Stag Ratio dynamically (including min & max stag qty)
        $ratioCheck = cg_validate_guest_ratio($tp, $guestsCouple, $guestsMale);
        if (!$ratioCheck['valid']) {
            echo json_encode([
                'status' => 'error',
                'ratio_error' => true,
                'ratio_title' => $ratioCheck['title'],
                'ratio_scenario' => $ratioCheck['scenario'],
                'couple_ratio' => $ratioCheck['ratio']['raw'],
                'couple_ratio_display' => $ratioCheck['ratio']['display_ratio'],
                'min_males_required' => $ratioCheck['min_males'],
                'max_males_allowed' => $ratioCheck['max_males'],
                'message' => $ratioCheck['message']
            ]);
            exit;
        }
    }

    // Calculate Ticket Count & Discounted Subtotal via shared pricing engine
    $calc = cg_calculate_booking_totals($tp, $guestsCouple, $guestsMale, $guestsFemale, $resolvedSingleQty);
    $totalTicket = $calc['total_ticket'];
    $basePrice = $calc['unit_base_price'];
    $originalSubtotal = $calc['original_subtotal'];
    $discountSavings = $calc['discount_savings'];
    $subtotal = $calc['subtotal'];

    // Check remaining ticket limit
    $tLimit = (int)($tp['tlimit'] ?? 0);
    $tBooked = (int)($tp['ticket_book'] ?? 0);
    if ($tLimit > 0 && ($tBooked + $totalTicket) > $tLimit) {
        $remaining = max(0, $tLimit - $tBooked);
        echo json_encode(['status' => 'error', 'message' => "Only $remaining pass(es) remaining for this tier."]);
        exit;
    }

    // Validate Coupon against discounted subtotal (prevents duplicate/excess discount)
    $couAmt = 0.0;
    if ($couponId > 0) {
        $today = date('Y-m-d');
        $cRow = $event->query("SELECT * FROM tbl_coupon WHERE id=$couponId AND status=1 LIMIT 1")->fetch_assoc();
        if ($cRow && (empty($cRow['cdate']) || $cRow['cdate'] >= $today) && $subtotal >= (float)$cRow['min_amt']) {
            $couAmt = min($subtotal, max(0.0, (float)$cRow['c_value']));
        }
    }

    // Tax is 0 in mobile app (ticket.dart)
    $tax = 0.0;

    // Wallet calculation + final total via shared adjustments helper
    $vp = $event->query("SELECT * FROM tbl_user WHERE id=$uid LIMIT 1")->fetch_assoc();
    $userWalletBal = max(0.0, round((float)($vp['wallet'] ?? 0), 2));
    $requestedWall = ($useWalletFlag && $userWalletBal > 0) ? $userWalletBal : 0.0;
    $adj = cg_apply_checkout_adjustments($subtotal, $couAmt, $tax, $requestedWall, $userWalletBal);

    $subtotal = $adj['subtotal'];
    $couAmt = $adj['coupon_applied'];
    $tax = $adj['tax'];
    $wallAmt = $adj['wallet_applied'];
    $totalAmt = $adj['total_amt'];

    if ($userWalletBal + 0.001 < $wallAmt) {
        echo json_encode(['status' => 'error', 'message' => 'Wallet balance not sufficient. Please refresh and try again.']);
        exit;
    }
    $pMethodId = 3; // Pay At Venue (exact match to mobile app selectidpay = "3")
    $transactionId = '0'; // exact match to mobile app buyNoworder(0)
    $typeName = $event->real_escape_string($tp['name'] ?: 'Entry Pass');
    $safeSelectDate = $event->real_escape_string($selectDate !== '' ? $selectDate : $evRow['sdate']);
    $safeArrivalTime = $event->real_escape_string($arrivalTime !== '' ? $arrivalTime : ($tp['start_time'] ?: $evRow['stime']));

    $h = new Eventmania();
    $fields = ["p_method_id", "transaction_id", "eid", "type", "price", "subtotal", "cou_amt", "total_ticket", "total_amt", "uid", "wall_amt", "typeid", "tax", "select_date", "arrival_time", "guests_couple", "guests_male", "guests_female"];
    $vals = [(string)$pMethodId, $transactionId, (string)$eid, $typeName, (string)$basePrice, (string)$subtotal, (string)$couAmt, (string)$totalTicket, (string)$totalAmt, (string)$uid, (string)$wallAmt, (string)$typeid, (string)$tax, $safeSelectDate, $safeArrivalTime, (string)$guestsCouple, (string)$guestsMale, (string)$guestsFemale];

    $oid = $h->eventinsertdata_Api_Id($fields, $vals, 'tbl_ticket');
    if (!$oid) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to create booking. Please try again.']);
        exit;
    }

    // Increment booked ticket counter in tbl_type_price
    $newBooked = $tBooked + $totalTicket;
    $h->eventupdateData_Api(['ticket_book' => (string)$newBooked], 'tbl_type_price', "where eid=$eid and id=$typeid");

    $timestamp = date('Y-m-d H:i:s');

    // Deduct wallet & log report if used
    if ($wallAmt > 0) {
        $newWallet = max(0, round($userWalletBal - $wallAmt, 2));
        $h->eventupdateData_Api(['wallet' => (string)$newWallet], 'tbl_user', "where id=$uid");
        $h->eventinsertdata_Api(['uid', 'message', 'status', 'amt', 'tdate'], [(string)$uid, 'Wallet Used in Booking Id#' . $oid, 'Debit', (string)$wallAmt, $timestamp], 'wallet_report');
        $_SESSION['user_wallet'] = $newWallet;
    }

    // Insert Notification (exact match to e_book_ticket.php)
    $h->eventinsertdata_Api(
        ['uid', 'datetime', 'title', 'description'],
        [(string)$uid, $timestamp, 'Booking Received!!', 'New Booking #' . $oid . ' Has Been Received.'],
        'tbl_notification'
    );

    echo json_encode([
        'status' => 'success',
        'message' => 'Order Placed Successfully!!!',
        'order_id' => (int)$oid
    ]);
    exit;
}

// 9. Cancel Ticket (mirrors eapi/e_ticket_cancle.php)
if ($action === 'cancel_ticket') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['status' => 'need_login', 'message' => 'Please sign in to cancel your booking.']);
        exit;
    }

    $uid = (int)$_SESSION['user_id'];
    $tid = (int)($data['tid'] ?? 0);
    $reason = trim($data['cancle_comment'] ?? '');

    if ($tid <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid ticket ID.']);
        exit;
    }
    if ($reason === '') {
        echo json_encode(['status' => 'error', 'message' => 'Please select a reason for cancellation.']);
        exit;
    }

    $ticketRow = $event->query("SELECT * FROM tbl_ticket WHERE id=$tid AND uid=$uid LIMIT 1")->fetch_assoc();
    if (!$ticketRow) {
        echo json_encode(['status' => 'error', 'message' => 'Ticket not found.']);
        exit;
    }
    if ($ticketRow['ticket_type'] === 'Cancelled') {
        echo json_encode(['status' => 'error', 'message' => 'This ticket is already cancelled.']);
        exit;
    }
    if ($ticketRow['ticket_type'] === 'Completed') {
        echo json_encode(['status' => 'error', 'message' => 'Completed tickets cannot be cancelled.']);
        exit;
    }

    $escReason = $event->real_escape_string($reason);
    $h = new Eventmania();
    $h->eventupdateData_Api(['ticket_type' => 'Cancelled', 'cancle_comment' => $escReason], 'tbl_ticket', "where uid=$uid and id=$tid");

    // Restore ticket count in tbl_type_price
    $eid = (int)$ticketRow['eid'];
    $typeid = (int)$ticketRow['typeid'];
    if ($typeid > 0) {
        $book = $event->query("SELECT ticket_book FROM tbl_type_price WHERE eid=$eid AND id=$typeid LIMIT 1")->fetch_assoc();
        if ($book) {
            $restored = max(0, (int)$book['ticket_book'] - (int)$ticketRow['total_ticket']);
            $h->eventupdateData_Api(['ticket_book' => (string)$restored], 'tbl_type_price', "where eid=$eid and id=$typeid");
        }
    }

    echo json_encode(['status' => 'success', 'message' => 'Ticket Cancelled successfully!']);
    exit;
}

// 10. Rate & Review Completed Ticket (mirrors eapi/e_rate_update.php)
if ($action === 'rate_ticket') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['status' => 'need_login', 'message' => 'Please sign in to submit a review.']);
        exit;
    }

    $uid = (int)$_SESSION['user_id'];
    $tid = (int)($data['tid'] ?? 0);
    $stars = max(1, min(5, (int)($data['total_star'] ?? 5)));
    $comment = trim($data['review_comment'] ?? '');

    if ($tid <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid ticket ID.']);
        exit;
    }

    $ticketRow = $event->query("SELECT id FROM tbl_ticket WHERE id=$tid AND uid=$uid LIMIT 1")->fetch_assoc();
    if (!$ticketRow) {
        echo json_encode(['status' => 'error', 'message' => 'Ticket not found.']);
        exit;
    }

    $escComment = $event->real_escape_string($comment);
    $h = new Eventmania();
    $h->eventupdateData_Api(
        ['total_star' => (string)$stars, 'review_comment' => $escComment, 'is_review' => '1'],
        'tbl_ticket',
        "where uid=$uid and id=$tid"
    );

    echo json_encode(['status' => 'success', 'message' => 'Ticket Review Done successfully!']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
