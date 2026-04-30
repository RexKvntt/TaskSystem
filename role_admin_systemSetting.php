<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); exit();
}

$sf = "settings.json";
$msg = ''; $msgType = '';

// Load existing settings, or use defaults
$settings = file_exists($sf) ? (json_decode(file_get_contents($sf), true) ?? []) : [];
$settings = array_merge([
    'site_name'          => 'EduPortal',
    'allow_registration' => true,
    'otp_expiry_minutes' => 5,
    'max_upload_mb'      => 10,
], $settings);

// Save settings when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    $settings['site_name']          = trim($_POST['site_name'] ?? 'EduPortal');
    $settings['allow_registration'] = isset($_POST['allow_registration']);
    $settings['otp_expiry_minutes'] = max(1, (int)($_POST['otp_expiry_minutes'] ?? 5));
    $settings['max_upload_mb']      = max(1, (int)($_POST['max_upload_mb'] ?? 10));

    file_put_contents($sf, json_encode($settings, JSON_PRETTY_PRINT));
    $msg = "Settings saved successfully.";
}

$initial = strtoupper(substr($_SESSION['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System Settings — EduPortix</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="dash-page">
<div class="dash-frame">

  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="s-eyebrow">Platform</div>
      <div class="s-name">EduPortix</div>
    </div>
    <div class="sidebar-user">
      <div class="s-avatar"><?php echo $initial; ?></div>
      <div>
        <div class="s-uname"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        <div class="s-role">Admin</div>
      </div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">Menu</div>
      <a href="dashboard.php" class="nav-item"><i class="fa fa-house"></i> Dashboard</a>
      <div class="nav-section">Admin</div>
      <a href="role_admin_manageUsers.php" class="nav-item"><i class="fa fa-users"></i> Manage Users</a>
      <a href="role_admin_systemSetting.php" class="nav-item active"><i class="fa fa-gear"></i> System Settings</a>
    </nav>
    <div class="sidebar-foot">
      <a href="logout.php" class="nav-item logout"><i class="fa fa-right-from-bracket"></i> Log Out</a>
    </div>
  </aside>

  <div class="main-area">
    <div class="topbar">
      <div class="topbar-left">
        <span class="topbar-crumb">Admin</span>
        <span class="topbar-title">System Settings</span>
      </div>
      <div class="topbar-right">
        <span class="role-pill">Admin</span>
        <div class="user-chip">
          <div class="chip-avatar"><?php echo $initial; ?></div>
          <span class="chip-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        </div>
      </div>
    </div>

    <div class="page-content">
      <a href="dashboard.php" class="back-link fade-up"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

      <?php if ($msg): ?>
        <div class="alert <?php echo $msgType === 'error' ? 'alert-error' : 'alert-success'; ?> fade-up">
          <i class="fa <?php echo $msgType === 'error' ? 'fa-circle-xmark' : 'fa-circle-check'; ?>"></i>
          <?php echo htmlspecialchars($msg); ?>
        </div>
      <?php endif; ?>

      <div class="panel fade-up-2">
        <div class="panel-head">
          <div class="panel-ico"><i class="fa fa-gear"></i></div>
          <div class="panel-title">System Settings</div>
        </div>
        <div class="panel-body">
          <form action="role_admin_systemSetting.php" method="POST">
            <input type="hidden" name="action" value="save_settings">

            <!-- General -->
            <div style="margin-bottom:22px">
              <div style="font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);margin-bottom:14px;">
                General
              </div>
              <div class="form-row">
                <div class="form-field">
                  <label>Site Name</label>
                  <input type="text" name="site_name"
                         value="<?php echo htmlspecialchars($settings['site_name']); ?>"
                         placeholder="e.g. EduPortix">
                </div>
              </div>
            </div>

            <!-- Registration -->
            <div style="margin-bottom:22px">
              <div style="font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);margin-bottom:14px;">
                Registration
              </div>
              <div style="display:flex;align-items:center;gap:10px;font-size:13px;color:var(--text-dark);">
                <input type="checkbox" name="allow_registration" id="allow_reg"
                       style="width:16px;height:16px;accent-color:var(--forest);cursor:pointer;"
                       <?php echo $settings['allow_registration'] ? 'checked' : ''; ?>>
                <label for="allow_reg" style="cursor:pointer;">Allow new user registrations</label>
              </div>
              <div style="font-size:12px;color:var(--text-muted);margin-top:6px;margin-left:26px;">
                When unchecked, the registration page will be disabled.
              </div>
            </div>

            <!-- Security -->
            <div style="margin-bottom:22px">
              <div style="font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);margin-bottom:14px;">
                Security
              </div>
              <div class="form-row">
                <div class="form-field" style="max-width:220px">
                  <label>OTP Expiry (minutes)</label>
                  <input type="number" name="otp_expiry_minutes" min="1" max="60"
                         value="<?php echo (int)$settings['otp_expiry_minutes']; ?>">
                </div>
              </div>
            </div>

            <!-- Uploads -->
            <div style="margin-bottom:28px">
              <div style="font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);margin-bottom:14px;">
                Uploads
              </div>
              <div class="form-row">
                <div class="form-field" style="max-width:220px">
                  <label>Max Upload Size (MB)</label>
                  <input type="number" name="max_upload_mb" min="1" max="100"
                         value="<?php echo (int)$settings['max_upload_mb']; ?>">
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-primary">
              <i class="fa fa-floppy-disk"></i> Save Settings
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

</div>
</body>
</html>
