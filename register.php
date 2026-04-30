<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — EduPortix</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Serif+Display&display=swap">
<link rel="stylesheet" href="style.css">
</head>
<body class="register-page">

<div class="wrapper">

  <!-- LEFT -->
  <div class="left">
    <h1>Create Your Account</h1>
    <p>Sign up to get started and access all features of our system.</p>
  </div>

  <!-- RIGHT -->
  <div class="right">
    <div class="form-card">
      <h2>Register Account</h2>

      <?php
      $errorMessages = [
          'duplicate_username' => 'Username already exists. Please choose a different one.',
          'invalid_name'       => 'Invalid name format. Required: Firstname M.I. Lastname.',
          'invalid_phone'      => 'Invalid phone number. Please provide a valid Philippine mobile number starting with +63.',
          'invalid_username'   => 'Invalid username. Must be at least 4 characters and include uppercase, lowercase, and an underscore.',
          'weak_password'      => 'Password must be at least 8 characters and include uppercase, lowercase, a number, and a special character.',
          'password_mismatch'  => 'Passwords do not match.',
      ];
      $error = $_GET['error'] ?? '';
      if ($error && isset($errorMessages[$error])): ?>
        <div style="background:#fdecea;color:#a02020;border:1px solid rgba(160,32,32,0.2);
                    border-radius:10px;padding:10px 14px;font-size:13px;
                    margin-bottom:18px;text-align:center;">
          <i class="fa fa-circle-xmark"></i>
          <?php echo $errorMessages[$error]; ?>
        </div>
      <?php endif; ?>

      <form action="process_register.php" method="POST">

        <div class="field">
          <input type="text" name="fullname" required>
          <label>Full Name</label>
        </div>

        <div class="field">
          <input type="tel" name="phonenumber" placeholder=" " inputmode="tel" required>
          <label>Phone Number</label>
        </div>

        <div class="field">
          <input type="text" name="username" required>
          <label>Username</label>
        </div>

        <div class="field">
          <input type="email" name="email" required>
          <label>Email</label>
        </div>

        <div class="field">
          <input type="password" name="password" required>
          <label>Password</label>
        </div>

        <div class="field">
          <input type="password" name="confirm_password" required>
          <label>Confirm Password</label>
        </div>

        <button type="submit">Create Account</button>

      </form>

      <div class="foot">
        Already have an account? <a href="login.php">Login here.</a>
      </div>
    </div>
  </div>

</div>

</body>
</html>
