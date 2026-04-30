<?php
session_start();

require 'vendor/autoload.php';
require 'cryptograph_process.php';
require 'twilio_verify.php';
use PHPMailer\PHPMailer\PHPMailer;

$jsonData = file_get_contents("users.json");
$data     = json_decode($jsonData, true);
$userKey  = isset($data['user']) ? 'user' : 'users';
$users    = $data[$userKey] ?? [];

$inputUser     = trim($_POST['username'] ?? '');
$inputPassword = $_POST['password'] ?? '';
$otpMethod     = $_POST['otp_method'] ?? '';

if ($otpMethod !== 'email' && $otpMethod !== 'sms') {
    header("Location: login.php?error=otp_method");
    exit();
}

// Find matching user
$matchedIndex = null;
$matchedUser  = null;
foreach ($users as $index => $u) {
    if ($u['username'] === $inputUser) {
        $matchedIndex = $index;
        $matchedUser  = $u;
        break;
    }
}

if ($matchedUser === null || !password_verify($inputPassword, $matchedUser['password'])) {
    header("Location: login.php?error=invalid");
    exit();
}

// Block login if no role assigned yet
if (empty($matchedUser['role'])) {
    header("Location: login.php?error=pending");
    exit();
}

$_SESSION['temp_user'] = $matchedUser['username'];
$_SESSION['temp_role'] = $matchedUser['role'];
$_SESSION['temp_otp_method'] = $otpMethod;

if ($otpMethod === 'email') {
    $otp = random_int(100000, 999999);
    $data[$userKey][$matchedIndex]['otp'] = password_hash((string) $otp, PASSWORD_DEFAULT);
    $data[$userKey][$matchedIndex]['otp_expiry'] = time() + 300;

    file_put_contents("users.json", json_encode($data, JSON_PRETTY_PRINT));

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'kentlawrencelagundino@gmail.com';
    $mail->Password   = '[App Password]';
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;
    $mail->setFrom('kentlawrencelagundino@gmail.com', 'EduPortix Security');
    $mail->addAddress(decryptData($matchedUser['email']));
    $mail->Subject = 'Your Authentication OTP in EduPortix Security';
    $mail->isHTML(true);
    $mail->Body = "
<div style='font-family:Arial,sans-serif;max-width:480px;margin:0 auto;color:#1a1a1a;'>
  <div style='background:#2d5a3d;padding:24px 28px;border-radius:12px 12px 0 0;'>
    <h2 style='color:#ffffff;margin:0;font-size:18px;'>EduPortix Security</h2>
  </div>
  <div style='background:#ffffff;padding:28px;border:1px solid #e5e7eb;border-top:none;border-radius:0 0 12px 12px;'>
    <p style='margin-top:0;'>Greetings,</p>
    <p>Your security verification code for <strong>EduPortix</strong> is:</p>
    <div style='font-size:38px;font-weight:bold;letter-spacing:12px;color:#2d5a3d;
                background:#f0f4f1;padding:18px 24px;border-radius:10px;
                text-align:center;margin:20px 0;'>{$otp}</div>
    <p style='color:#555;'>This code will expire in <strong>5 minutes</strong>.</p>
    <hr style='border:none;border-top:1px solid #eee;margin:24px 0;'>
    <p style='font-size:12px;color:#999;margin-bottom:0;'>
      If you did not request this code, please ignore this email or contact your administrator.
    </p>
  </div>
</div>
";
    $mail->AltBody = "Greetings,\n\nYour security verification code for EduPortix is:\n\n{$otp}\n\nThis code will expire in 5 minutes.";

    try {
        $mail->send();
    } catch (Exception $e) {
        header("Location: login.php?error=mail");
        exit();
    }
} else {
    try {
        $phoneNumber = normalizePhilippinePhone(decryptData($matchedUser['phonenumber'] ?? ''));
        sendOtpViaTwilio($phoneNumber);
    } catch (RuntimeException $e) {
        $errorCode = str_contains($e->getMessage(), 'phone') ? 'phone' : 'sms';
        header("Location: login.php?error={$errorCode}");
        exit();
    }

    unset($data[$userKey][$matchedIndex]['otp'], $data[$userKey][$matchedIndex]['otp_expiry']);
    file_put_contents("users.json", json_encode($data, JSON_PRETTY_PRINT));
}

header("Location: otp_verification.php");
exit();
