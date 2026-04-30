<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php"); exit();
}

$jsonData = file_get_contents("users.json");
$data     = json_decode($jsonData, true);
$role     = null;
$users    = $data['users'] ?? $data['user'] ?? [];
foreach ($users as $user) {
    if ($user['username'] === $_SESSION['username']) {
        $role = $user['role'] ?? null; break;
    }
}
if (empty($role)) { session_destroy(); header("Location: login.php"); exit(); }
$_SESSION['role'] = $role;

$initial = strtoupper(substr($_SESSION['username'], 0, 1));

// Nav + links per role (now with tasks)
$navItems = [];
$links    = [];
if ($role === 'admin') {
    $navItems = [
        ['href'=>'role_admin_manageUsers.php',   'icon'=>'fa-users',        'label'=>'Manage Users'],
        ['href'=>'role_admin_systemSetting.php', 'icon'=>'fa-gear',         'label'=>'System Settings'],
    ];
    $links = [
        ['href'=>'role_admin_manageUsers.php',   'icon'=>'fa-users',        'label'=>'Manage Users',   'desc'=>'Assign roles to registered accounts'],
        ['href'=>'role_admin_systemSetting.php', 'icon'=>'fa-gear',         'label'=>'System Settings','desc'=>'Configure system preferences'],
    ];
} elseif ($role === 'faculty') {
    $navItems = [
        ['href'=>'role_faculty_uploadMaterial.php', 'icon'=>'fa-file-arrow-up', 'label'=>'Upload Material'],
        ['href'=>'role_faculty_manageGrades.php',   'icon'=>'fa-chart-bar',     'label'=>'Manage Grades'],
        ['href'=>'rolefaculty_managetasks.php',     'icon'=>'fa-list-check',    'label'=>'Manage Tasks'],
    ];
    $links = [
        ['href'=>'role_faculty_uploadMaterial.php', 'icon'=>'fa-file-arrow-up', 'label'=>'Upload Material','desc'=>'Share files and notes with students'],
        ['href'=>'role_faculty_manageGrades.php',   'icon'=>'fa-chart-bar',     'label'=>'Manage Grades', 'desc'=>'Enter and update student grades'],
        ['href'=>'rolefaculty_managetasks.php',     'icon'=>'fa-list-check',    'label'=>'Manage Tasks',  'desc'=>'Assign tasks and monitor progress'],
    ];
} elseif ($role === 'student') {
    $navItems = [
        ['href'=>'role_student_viewMaterial.php',     'icon'=>'fa-book-open',   'label'=>'View Material'],
        ['href'=>'role_student_submitAssignment.php', 'icon'=>'fa-paper-plane', 'label'=>'Submit Assignment'],
        ['href'=>'rolestudent_mytasks.php',          'icon'=>'fa-list-check',  'label'=>'My Tasks'],
    ];
    $links = [
        ['href'=>'role_student_viewMaterial.php',     'icon'=>'fa-book-open',   'label'=>'View Material',    'desc'=>'Browse materials and see your grades'],
        ['href'=>'role_student_submitAssignment.php', 'icon'=>'fa-paper-plane', 'label'=>'Submit Assignment','desc'=>'Upload and track your submissions'],
        ['href'=>'rolestudent_mytasks.php',          'icon'=>'fa-list-check',  'label'=>'My Tasks',         'desc'=>'View assigned tasks and update progress'],
    ];
}

// Quick task stats for dashboard widget
$tf = "tasks.json";
$tasks = file_exists($tf) ? (json_decode(file_get_contents($tf), true) ?? []) : [];
$taskStats = [];
if ($role === 'faculty') {
    $myT = array_filter($tasks, fn($t) => $t['assigned_by'] === $_SESSION['username']);
    $taskStats = [
        'total'   => count($myT),
        'review'  => count(array_filter($myT, fn($t)=>$t['status']==='under_review')),
        'pending' => count(array_filter($myT, fn($t)=>$t['status']==='pending')),
    ];
} elseif ($role === 'student') {
    $myT = array_filter($tasks, fn($t) => $t['assigned_to'] === $_SESSION['username']);
    $taskStats = [
        'total'   => count($myT),
        'pending' => count(array_filter($myT, fn($t)=>$t['status']==='pending')),
        'done'    => count(array_filter($myT, fn($t)=>$t['status']==='completed')),
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Dashboard — EduPortix</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="dash-page">
<div class="dash-frame">

  <!-- SIDEBAR -->
  <aside class="sidebar" id="dashboardSidebar">
    <div class="sidebar-brand">
      <div class="s-eyebrow">Platform</div>
      <div class="s-name">EduPortix</div>
    </div>
    <div class="sidebar-user">
      <div class="s-avatar"><?php echo $initial; ?></div>
      <div>
        <div class="s-uname"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        <div class="s-role"><?php echo htmlspecialchars($role); ?></div>
      </div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">Menu</div>
      <a href="dashboard.php" class="nav-item active"><i class="fa fa-house"></i> Dashboard</a>
      <div class="nav-section"><?php echo ucfirst($role); ?></div>
      <?php foreach ($navItems as $n): ?>
        <a href="<?php echo $n['href']; ?>" class="nav-item">
          <i class="fa <?php echo $n['icon']; ?>"></i> <?php echo $n['label']; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <a href="logout.php" class="nav-item logout"><i class="fa fa-right-from-bracket"></i> Log Out</a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main-area">
    <div class="topbar">
      <div class="topbar-left">
        <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Open navigation" aria-controls="dashboardSidebar" aria-expanded="false">
          <i class="fa fa-bars"></i>
        </button>
        <span class="topbar-crumb">EduPortix</span>
        <span class="topbar-title">Dashboard</span>
      </div>
      <div class="topbar-right">
        <span class="role-pill"><?php echo ucfirst($role); ?></span>
        <div class="user-chip">
          <div class="chip-avatar"><?php echo $initial; ?></div>
          <span class="chip-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        </div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-head fade-up">
        <h2>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?> 👋</h2>
        <p>Welcome back. Here's your workspace overview.</p>
      </div>

      <!-- Task summary widget (faculty/student only) -->
      <?php if (!empty($taskStats)): ?>
      <div class="stat-grid fade-up">
        <div class="stat-card accent-forest">
          <div class="stat-label"><?php echo $role==='faculty'?'Tasks Assigned':'Tasks Received'; ?></div>
          <div class="stat-val"><?php echo $taskStats['total']; ?></div>
          <div class="stat-sub"><?php echo $role==='faculty'?'by you':'to you'; ?></div>
        </div>
        <?php if ($role==='faculty'): ?>
          <div class="stat-card accent-danger">
            <div class="stat-label">Needs Review</div>
            <div class="stat-val"><?php echo $taskStats['review']; ?></div>
            <div class="stat-sub">student submitted</div>
          </div>
          <div class="stat-card accent-warn">
            <div class="stat-label">Pending Start</div>
            <div class="stat-val"><?php echo $taskStats['pending']; ?></div>
            <div class="stat-sub">not yet started</div>
          </div>
        <?php else: ?>
          <div class="stat-card accent-warn">
            <div class="stat-label">To Do</div>
            <div class="stat-val"><?php echo $taskStats['pending']; ?></div>
            <div class="stat-sub">pending tasks</div>
          </div>
          <div class="stat-card accent-success">
            <div class="stat-label">Completed</div>
            <div class="stat-val"><?php echo $taskStats['done']; ?></div>
            <div class="stat-sub">finished</div>
          </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Quick access cards -->
      <div class="dash-grid fade-up-2">
        <?php foreach ($links as $link): ?>
          <a href="<?php echo $link['href']; ?>" class="dash-item">
            <div class="dash-ico"><i class="fa <?php echo $link['icon']; ?>"></i></div>
            <div class="dash-label"><?php echo $link['label']; ?></div>
            <div class="dash-desc"><?php echo $link['desc']; ?></div>
            <div class="dash-arrow">Open &rarr;</div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

</div>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<script>
  const sidebar = document.getElementById('dashboardSidebar');
  const toggle = document.getElementById('sidebarToggle');
  const backdrop = document.getElementById('sidebarBackdrop');

  function setSidebar(open) {
    sidebar.classList.toggle('open', open);
    backdrop.classList.toggle('show', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  toggle.addEventListener('click', () => setSidebar(!sidebar.classList.contains('open')));
  backdrop.addEventListener('click', () => setSidebar(false));
</script>
</body>
</html>
