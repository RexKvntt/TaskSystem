<?php
session_start();

if (!isset($_SESSION['temp_user'])) {
    header("Location: login.php");
    exit();
}

$otpMethod = $_SESSION['temp_otp_method'] ?? 'email';
$deliveryLabel = $otpMethod === 'sms' ? 'via SMS' : 'via email';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify OTP — EduPortal</title>
<link rel="stylesheet" href="style.css" />
</head>
<body class="otp-page">

<div class="form-box">

  <div class="otp-header">
    <h2>Enter OTP Code</h2>
    <p>Please enter the 6-digit code sent to you <?php echo htmlspecialchars($deliveryLabel); ?></p>
  </div>

  <div class="otp-body">

    <?php if (($_GET['error'] ?? '') === 'invalid'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-xmark"></i>
        OTP is invalid. Please try again.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'expired'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-clock"></i>
        OTP has expired. Please <a href="login.php" style="color:#a02020;font-weight:600;">log in again</a> to receive a new code.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'no_otp' || ($_GET['error'] ?? '') === 'not_found'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-xmark"></i>
        Something went wrong. Please <a href="login.php" style="color:#a02020;font-weight:600;">log in again</a>.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'sms_failed'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-xmark"></i>
        SMS verification failed. Please try again.
      </div>
    <?php endif; ?>

    <form action="otp_verification_process.php" method="POST">

      <div class="otp-inputs">
        <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]">
      </div>

      <input type="hidden" name="otp" id="otp">
      <button type="submit">Verify Code</button>

    </form>
  </div>

</div>

<script>
const inputs = document.querySelectorAll(".otp-inputs input");
inputs.forEach((input, i) => {
  input.addEventListener("input", () => {
    input.value = input.value.replace(/[^0-9]/g, '');
    if (input.value && i < inputs.length - 1) inputs[i + 1].focus();
  });
  input.addEventListener("keydown", e => {
    if (e.key === "Backspace" && !input.value && i > 0) inputs[i - 1].focus();
  });
});

document.querySelector("form").addEventListener("submit", function (e) {
  let otp = "";
  inputs.forEach(inp => otp += inp.value);
  if (otp.length < 6) {
    e.preventDefault();
    alert("Please enter all 6 digits.");
    return;
  }
  document.getElementById("otp").value = otp;
});
</script>

</body>
</html>
