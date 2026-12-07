<?php
require dirname(dirname(__FILE__)) . '/include/eventconfig.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

require dirname(dirname(__FILE__)) . '/firebase/baseFile.php';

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

$rawOtp = isset($data['otp']) ? preg_replace('/\s+/', '', (string)$data['otp']) : '';
$rawDeviceToken = isset($data['device_token']) ? trim((string)$data['device_token']) : '';
$rawDeviceType = isset($data['device_type']) ? trim((string)$data['device_type']) : '';
$rawType = isset($data['type']) ? trim((string)$data['type']) : 'Login';

if ($cleanMobile === '' || $rawOtp === '') {
    $returnArr = array(
        "ResponseCode" => "401",
        "Result" => "false",
        "ResponseMsg" => "Mobile and OTP are required!"
    );
} else {
    $mobile = strip_tags(mysqli_real_escape_string($event, $cleanMobile));
    $otp = strip_tags(mysqli_real_escape_string($event, $rawOtp));
    $device_token = strip_tags(mysqli_real_escape_string($event, $rawDeviceToken));
    $device_type = strip_tags(mysqli_real_escape_string($event, $rawDeviceType));
    $type = $rawType !== '' ? $rawType : 'Login';

    $check = $event->query(
        "SELECT id, otp, status, created_at, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_sec
         FROM tbl_otp_verification
         WHERE mobile = '" . $mobile . "'
           AND otp = '" . $otp . "'
           AND status = 0
         ORDER BY id DESC
         LIMIT 1"
    );

    if ($check && $check->num_rows > 0) {
        $otpRow = $check->fetch_assoc();
        $otpRowId = (int)$otpRow['id'];

        if (strcasecmp($type, 'Reset') === 0) {
            $userCheck = $event->query(
                "SELECT id FROM tbl_user WHERE mobile = '" . $mobile . "' ORDER BY id ASC LIMIT 1"
            );
            if ($userCheck && $userCheck->num_rows > 0) {
                $event->query("UPDATE tbl_otp_verification SET status = 1 WHERE id = " . $otpRowId);
                $returnArr = array(
                    "ResponseCode" => "200",
                    "Result" => "true",
                    "ResponseMsg" => "OTP verified successfully!"
                );
            } else {
                $returnArr = array(
                    "ResponseCode" => "401",
                    "Result" => "false",
                    "ResponseMsg" => "Mobile number not registered! Please sign up first."
                );
            }
        } else {
            // Validate active user BEFORE marking OTP as used (status = 1)
            $activeUserRes = $event->query(
                "SELECT * FROM tbl_user WHERE mobile = '" . $mobile . "' AND status = 1 ORDER BY id ASC LIMIT 1"
            );

            if ($activeUserRes && $activeUserRes->num_rows > 0) {
                $user = $activeUserRes->fetch_assoc();
                $userId = (int)$user['id'];

                $event->query("UPDATE tbl_otp_verification SET status = 1 WHERE id = " . $otpRowId);

                if ($device_token !== '' && $device_type !== '') {
                    $event->query(
                        "UPDATE tbl_user
                         SET device_token = '" . $device_token . "', device_type = '" . $device_type . "'
                         WHERE id = " . $userId
                    );
                }

                $freshUserRes = $event->query("SELECT * FROM tbl_user WHERE id = " . $userId . " LIMIT 1");
                $c = ($freshUserRes && $freshUserRes->num_rows > 0) ? $freshUserRes->fetch_assoc() : $user;

                $name = isset($c['name']) ? (string)$c['name'] : '';
                $notification = [
                    'title' => 'Account Login',
                    'body' => ucfirst($name) . ", Welcome in ClubGo"
                ];

                if ($rawDeviceToken !== '' && $rawDeviceType !== '') {
                    try {
                        sendNotificationBase($rawDeviceToken, $notification);
                    } catch (Throwable $e) {
                        error_log('OTP login FCM notification error: ' . $e->getMessage());
                    }
                }

                $returnArr = array(
                    "UserLogin" => $c,
                    "ResponseCode" => "200",
                    "Result" => "true",
                    "ResponseMsg" => "Login successfully!"
                );
            } else {
                $anyUserRes = $event->query(
                    "SELECT id, status FROM tbl_user WHERE mobile = '" . $mobile . "' ORDER BY id ASC LIMIT 1"
                );
                if ($anyUserRes && $anyUserRes->num_rows > 0) {
                    $returnArr = array(
                        "ResponseCode" => "401",
                        "Result" => "false",
                        "ResponseMsg" => "Your Status Deactivate!!!"
                    );
                } else {
                    $returnArr = array(
                        "ResponseCode" => "401",
                        "Result" => "false",
                        "ResponseMsg" => "Mobile number not registered! Please sign up first."
                    );
                }
            }
        }
    } else {
        $returnArr = array(
            "ResponseCode" => "401",
            "Result" => "false",
            "ResponseMsg" => "Invalid OTP or Already Verified!"
        );
    }
}

echo json_encode($returnArr);
