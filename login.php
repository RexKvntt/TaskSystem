<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Login — EduPortix</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<link rel="stylesheet" href="style.css" />
</head>
<body class="login-page">

<div class="card">

  <div class="card-header">
    <h2>Welcome Back!</h2>
    <p>Login to continue your journey</p>
  </div>

  <div class="card-body">
    <h3>Log In</h3>

    <?php if (isset($_GET['registered'])): ?>
      <div style="background:#e8f0ea;color:#2d5a3d;border:1px solid rgba(45,90,61,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-check"></i>
        Account created! An administrator will assign your role before you can log in.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'invalid'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-xmark"></i>
        Invalid username or password.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'mail'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-xmark"></i>
        Could not send OTP email. Please try again.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'sms'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-xmark"></i>
        Could not send OTP via SMS. Please try again.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'phone'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-xmark"></i>
        Your mobile number is not ready for SMS OTP. Please use email or contact an administrator.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'otp_method'): ?>
      <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-circle-xmark"></i>
        Please choose how you want to receive your OTP.
      </div>
    <?php endif; ?>

    <?php if (($_GET['error'] ?? '') === 'pending'): ?>
      <div style="background:#fff8e1;color:#7a5c00;border:1px solid rgba(122,92,0,0.2);
                  border-radius:10px;padding:10px 14px;font-size:13px;
                  margin-bottom:18px;text-align:center;">
        <i class="fa fa-clock"></i>
        Your account is awaiting role assignment by an admin.
      </div>
    <?php endif; ?>

    <form action="process_login.php" method="POST">

      <div class="input-group">
        <i class="fa fa-user"></i>
        <input type="text" name="username" placeholder="Username" required />
      </div>

      <div class="input-group">
        <i class="fa fa-lock"></i>
        <input type="password" name="password" placeholder="Password" required />
      </div>

      <div class="otp-methods">
        <div class="otp-methods-label">Receive OTP via</div>
        <label class="otp-method-option">
          <input type="radio" name="otp_method" value="email" checked>
          <span><i class="fa fa-envelope"></i> Email</span>
        </label>
        <label class="otp-method-option">
          <input type="radio" name="otp_method" value="sms">
          <span><i class="fa fa-mobile-screen-button"></i> SMS</span>
        </label>
      </div>

      <button type="submit">Login</button>

    </form>

    <div class="footer">
      Don't have an account? <a href="register.php">Sign up here.</a>
    </div>
  </div>

</div>

</body>
</html>
