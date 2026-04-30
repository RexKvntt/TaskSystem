<?php
session_start();
require 'cryptograph_process.php';
require 'twilio_verify.php';

if (!isset($_SESSION['temp_user'])) {
    header("Location: login.php");
    exit();
}

$username  = $_SESSION['temp_user'];
$role      = $_SESSION['temp_role'];
$otpMethod = $_SESSION['temp_otp_method'] ?? 'email';
$inputOTP  = trim($_POST['otp'] ?? '');

$jsonData = file_get_contents("users.json");
$data     = json_decode($jsonData, true);
$userKey  = isset($data['user']) ? 'user' : 'users';
$users    = &$data[$userKey];

$found = false;
foreach ($users as &$user) {
    if ($user['username'] === $username) {
        $found = true;

        if ($otpMethod === 'sms') {
            try {
                $phoneNumber = normalizePhilippinePhone(decryptData($user['phonenumber'] ?? ''));
            } catch (RuntimeException $e) {
                header("Location: otp_verification.php?error=sms_failed");
                exit();
            }

            if (!verifyOtpViaTwilio($phoneNumber, $inputOTP)) {
                header("Location: otp_verification.php?error=invalid");
                exit();
            }
        } else {
            if (empty($user['otp']) || empty($user['otp_expiry'])) {
                header("Location: otp_verification.php?error=no_otp");
                exit();
            }

            if (time() > $user['otp_expiry']) {
                header("Location: otp_verification.php?error=expired");
                exit();
            }

            if (!password_verify($inputOTP, $user['otp'])) {
                header("Location: otp_verification.php?error=invalid");
                exit();
            }
        }

        $_SESSION['username'] = $username;
        $_SESSION['role']     = $role;

        unset($_SESSION['temp_user'], $_SESSION['temp_role'], $_SESSION['temp_otp_method']);
        unset($user['otp'], $user['otp_expiry']);

        file_put_contents("users.json", json_encode($data, JSON_PRETTY_PRINT));

        header("Location: dashboard.php");
        exit();
    }
}
unset($user);

if (!$found) {
    header("Location: otp_verification.php?error=not_found");
    exit();
}
