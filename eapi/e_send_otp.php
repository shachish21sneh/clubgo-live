<?php
require dirname(dirname(__FILE__)) . '/include/eventconfig.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = $_POST;
}

$rawMobile = isset($data['mobile']) ? trim((string)$data['mobile']) : '';
$cleanMobile = preg_replace('/[\s\-]+/', '', $rawMobile);
if (preg_match('/^\+?91(\d{10})$/', $cleanMobile, $m)) {
    $cleanMobile = $m[1];
}

if ($cleanMobile === '') {
    $returnArr = array(
        "ResponseCode" => "401",
        "Result" => "false",
        "ResponseMsg" => "Mobile number is required!"
    );
} else {
    $mobile = strip_tags(mysqli_real_escape_string($event, $cleanMobile));
    $lockName = 'clubgo_otp_' . md5($cleanMobile);
    $lockAcquired = false;

    try {
        $lockRes = $event->query("SELECT GET_LOCK('" . $lockName . "', 5) AS lck");
        if ($lockRes && ($lockRow = $lockRes->fetch_assoc())) {
            $lockAcquired = ((int)$lockRow['lck'] === 1);
        }

        // Reuse an existing fresh unverified OTP within 15 seconds so rapid double-taps
        // or duplicate requests never overwrite and invalidate the first OTP shown to the user.
        $checkExist = $event->query(
            "SELECT id, otp, status, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_sec
             FROM tbl_otp_verification
             WHERE mobile = '" . $mobile . "'
             ORDER BY id DESC
             LIMIT 1"
        );

        $existingRow = ($checkExist && $checkExist->num_rows > 0) ? $checkExist->fetch_assoc() : null;

        if (
            $existingRow !== null &&
            (int)$existingRow['status'] === 0 &&
            isset($existingRow['age_sec']) &&
            (int)$existingRow['age_sec'] >= 0 &&
            (int)$existingRow['age_sec'] <= 15 &&
            trim((string)$existingRow['otp']) !== ''
        ) {
            $otp = (int)$existingRow['otp'];
        } else {
            $otp = random_int(100000, 999999);

            if ($existingRow !== null) {
                $existingId = (int)$existingRow['id'];
                $event->query(
                    "UPDATE tbl_otp_verification
                     SET otp = '" . $otp . "', status = 0, created_at = CURRENT_TIMESTAMP
                     WHERE id = " . $existingId
                );
                $event->query(
                    "DELETE FROM tbl_otp_verification
                     WHERE mobile = '" . $mobile . "' AND id <> " . $existingId
                );
            } else {
                $event->query(
                    "INSERT INTO tbl_otp_verification (mobile, otp, status)
                     VALUES ('" . $mobile . "', '" . $otp . "', 0)"
                );
            }
        }

        // TODO: Send SMS here

        $returnArr = array(
            "ResponseCode" => "200",
            "Result" => "true",
            "ResponseMsg" => "OTP sent successfully!",
            "otp" => $otp
        );
    } finally {
        if ($lockAcquired) {
            $event->query("SELECT RELEASE_LOCK('" . $lockName . "')");
        }
    }
}

echo json_encode($returnArr);
