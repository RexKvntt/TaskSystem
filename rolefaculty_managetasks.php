<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: login.php"); exit();
}

$tf = "tasks.json";
$uf = "users.json";

$tasks = file_exists($tf) ? (json_decode(file_get_contents($tf), true) ?? []) : [];

// Load students
$students = [];
if (file_exists($uf)) {
    $ud   = json_decode(file_get_contents($uf), true);
    $uKey = isset($ud['users']) ? 'users' : 'user';
    $students = array_filter($ud[$uKey] ?? [], fn($u) => ($u['role'] ?? '') === 'student');
}

// My tasks only
$myTasks = array_filter($tasks, fn($t) => $t['assigned_by'] === $_SESSION['username']);

// Filter
$filterStatus   = $_GET['filter_status']  ?? '';
$filterStudent  = $_GET['filter_student'] ?? '';
$filterPriority = $_GET['filter_priority'] ?? '';

$filtered = $myTasks;
if ($filterStatus)   $filtered = array_filter($filtered, fn($t) => $t['status']      === $filterStatus);
if ($filterStudent)  $filtered = array_filter($filtered, fn($t) => $t['assigned_to'] === $filterStudent);
if ($filterPriority) $filtered = array_filter($filtered, fn($t) => $t['priority']    === $filterPriority);

// Stats
$totalTasks  = count($myTasks);
$pending     = count(array_filter($myTasks, fn($t) => $t['status'] === 'pending'));
$inProgress  = count(array_filter($myTasks, fn($t) => $t['status'] === 'in_progress'));
$underReview = count(array_filter($myTasks, fn($t) => $t['status'] === 'under_review'));
$completed   = count(array_filter($myTasks, fn($t) => $t['status'] === 'completed'));

// Sort by created_at desc
usort($filtered, fn($a,$b) => strcmp($b['created_at']??'',$a['created_at']??''));

$initial = strtoupper(substr($_SESSION['username'], 0, 1));

// Messages
$msg = ''; $msgType = '';
if (($_GET['success'] ?? '') === 'created')   { $msg = 'Task created and assigned successfully.'; }
if (($_GET['success'] ?? '') === 'deleted')   { $msg = 'Task deleted.'; $msgType = 'error'; }
if (($_GET['success'] ?? '') === 'updated')   { $msg = 'Task status updated.'; }
if (($_GET['success'] ?? '') === 'commented') { $msg = 'Comment added.'; }
if (($_GET['error']   ?? '') === 'missing_fields') { $msg = 'Title, subject, and at least one student are required.'; $msgType = 'error'; }

// Status label + badge map
$statusMap = [
    'pending'      => ['label' => 'Pending',      'badge' => 'badge-pending'],
    'in_progress'  => ['label' => 'In Progress',  'badge' => 'badge-progress'],
    'under_review' => ['label' => 'Under Review', 'badge' => 'badge-review'],
    'completed'    => ['label' => 'Completed',    'badge' => 'badge-done'],
    'overdue'      => ['label' => 'Overdue',      'badge' => 'badge-overdue'],
];
$priorityMap = [
    'low'    => 'badge-low',
    'medium' => 'badge-medium',
    'high'   => 'badge-high',
];

// Selected task for comment panel
$selectedTask = null;
$taskId = $_GET['task_id'] ?? '';
if ($taskId) {
    foreach ($myTasks as $t) {
        if ($t['id'] === $taskId) { $selectedTask = $t; break; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Tasks — EduPortix</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body class="dash-page">
<div class="dash-frame">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="s-eyebrow">Platform</div>
      <div class="s-name">EduPortix</div>
    </div>
    <div class="sidebar-user">
      <div class="s-avatar"><?php echo $initial; ?></div>
      <div>
        <div class="s-uname"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        <div class="s-role">Faculty</div>
      </div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">Menu</div>
      <a href="dashboard.php" class="nav-item"><i class="fa fa-house"></i> Dashboard</a>
      <div class="nav-section">Faculty</div>
      <a href="role_faculty_uploadMaterial.php" class="nav-item"><i class="fa fa-file-arrow-up"></i> Upload Material</a>
      <a href="role_faculty_manageGrades.php"   class="nav-item"><i class="fa fa-chart-bar"></i> Manage Grades</a>
      <a href="rolefaculty_managetasks.php"    class="nav-item active"><i class="fa fa-list-check"></i> Manage Tasks</a>
    </nav>
    <div class="sidebar-foot">
      <a href="logout.php" class="nav-item logout"><i class="fa fa-right-from-bracket"></i> Log Out</a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main-area">
    <div class="topbar">
      <div class="topbar-left">
        <span class="topbar-crumb">Faculty</span>
        <span class="topbar-title">Manage Tasks</span>
      </div>
      <div class="topbar-right">
        <span class="role-pill">Faculty</span>
        <div class="user-chip">
          <div class="chip-avatar"><?php echo $initial; ?></div>
          <span class="chip-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        </div>
      </div>
    </div>

    <div class="page-content">
      <a href="dashboard.php" class="back-link fade-up"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

      <?php if ($msg): ?>
        <div class="alert <?php echo $msgType==='error'?'alert-error':'alert-success'; ?> fade-up">
          <i class="fa <?php echo $msgType==='error'?'fa-circle-xmark':'fa-circle-check'; ?>"></i>
          <?php echo htmlspecialchars($msg); ?>
        </div>
      <?php endif; ?>

      <!-- STAT CARDS -->
      <div class="stat-grid fade-up">
        <div class="stat-card accent-forest">
          <div class="stat-label">Total Tasks</div>
          <div class="stat-val"><?php echo $totalTasks; ?></div>
          <div class="stat-sub">assigned by you</div>
        </div>
        <div class="stat-card accent-warn">
          <div class="stat-label">Pending</div>
          <div class="stat-val"><?php echo $pending; ?></div>
          <div class="stat-sub">not started</div>
        </div>
        <div class="stat-card accent-info">
          <div class="stat-label">In Progress</div>
          <div class="stat-val"><?php echo $inProgress; ?></div>
          <div class="stat-sub">being worked on</div>
        </div>
        <div class="stat-card accent-danger">
          <div class="stat-label">Under Review</div>
          <div class="stat-val"><?php echo $underReview; ?></div>
          <div class="stat-sub">awaiting your review</div>
        </div>
        <div class="stat-card accent-success">
          <div class="stat-label">Completed</div>
          <div class="stat-val"><?php echo $completed; ?></div>
          <div class="stat-sub">finished tasks</div>
        </div>
      </div>

      <!-- CREATE TASK FORM -->
      <div class="panel fade-up-2">
        <div class="panel-head">
          <div class="panel-ico"><i class="fa fa-plus"></i></div>
          <div class="panel-title">Assign New Task</div>
        </div>
        <div class="panel-body">
          <?php if (empty($students)): ?>
            <div class="alert alert-warn"><i class="fa fa-triangle-exclamation"></i> No students are registered yet. Tasks cannot be assigned.</div>
          <?php else: ?>
          <form action="task_process.php" method="POST">
            <input type="hidden" name="action" value="create_task">
            <div class="form-row">
              <div class="form-field">
                <label>Task Title *</label>
                <input type="text" name="title" placeholder="e.g. Research Paper Draft" required>
              </div>
              <div class="form-field">
                <label>Subject *</label>
                <input type="text" name="subject" placeholder="e.g. English 101">
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label>Assign To *</label>
                <select name="assigned_to" required>
                  <option value="">— Select student —</option>
                  <?php foreach ($students as $s): ?>
                    <option value="<?php echo htmlspecialchars($s['username']); ?>">
                      <?php echo htmlspecialchars(($s['fullname'] ?? $s['username']).' ('.$s['username'].')'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-field">
                <label>Priority</label>
                <select name="priority">
                  <option value="low">🟢 Low</option>
                  <option value="medium" selected>🟡 Medium</option>
                  <option value="high">🔴 High</option>
                </select>
              </div>
              <div class="form-field">
                <label>Due Date</label>
                <input type="date" name="due_date" min="<?php echo date('Y-m-d'); ?>">
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label>Description / Instructions</label>
                <textarea name="description" placeholder="Describe what the student needs to do..."></textarea>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">
              <i class="fa fa-paper-plane"></i> Assign Task
            </button>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <!-- FILTERS -->
      <div class="panel fade-up-3">
        <div class="panel-head">
          <div class="panel-ico"><i class="fa fa-filter"></i></div>
          <div class="panel-title">Filter Tasks</div>
        </div>
        <div class="panel-body">
          <form action="rolefaculty_managetasks.php" method="GET">
            <div class="form-row" style="align-items:flex-end">
              <div class="form-field">
                <label>Status</label>
                <select name="filter_status">
                  <option value="">All Statuses</option>
                  <?php foreach ($statusMap as $key => $info): ?>
                    <option value="<?php echo $key; ?>" <?php if($filterStatus===$key)echo'selected';?>>
                      <?php echo $info['label']; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-field">
                <label>Student</label>
                <select name="filter_student">
                  <option value="">All Students</option>
                  <?php foreach ($students as $s): ?>
                    <option value="<?php echo htmlspecialchars($s['username']); ?>" <?php if($filterStudent===$s['username'])echo'selected';?>>
                      <?php echo htmlspecialchars($s['username']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-field">
                <label>Priority</label>
                <select name="filter_priority">
                  <option value="">All Priorities</option>
                  <option value="high"   <?php if($filterPriority==='high')echo'selected';?>>High</option>
                  <option value="medium" <?php if($filterPriority==='medium')echo'selected';?>>Medium</option>
                  <option value="low"    <?php if($filterPriority==='low')echo'selected';?>>Low</option>
                </select>
              </div>
              <div style="display:flex;gap:8px;padding-bottom:1px">
                <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
                <?php if($filterStatus||$filterStudent||$filterPriority): ?>
                  <a href="rolefaculty_managetasks.php" class="btn btn-ghost">Clear</a>
                <?php endif; ?>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- TASK TABLE -->
      <div class="panel fade-up-4">
        <div class="panel-head">
          <div class="panel-ico"><i class="fa fa-table-list"></i></div>
          <div class="panel-title">Task Overview</div>
          <div class="panel-sub"><?php echo count($filtered); ?> tasks</div>
        </div>
        <div class="panel-body np">
          <?php if (empty($filtered)): ?>
            <div class="empty-state">
              <i class="fa fa-clipboard-list"></i>
              <p>No tasks found<?php echo ($filterStatus||$filterStudent||$filterPriority)?' matching your filters':''; ?>.</p>
            </div>
          <?php else: ?>
          <div class="t-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Title</th>
                  <th>Subject</th>
                  <th>Student</th>
                  <th>Priority</th>
                  <th>Due Date</th>
                  <th>Progress</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php $n=1; foreach ($filtered as $t): ?>
                <?php
                  $isDue = !empty($t['due_date']) && $t['due_date'] < date('Y-m-d') && $t['status'] !== 'completed';
                  $statusInfo = $statusMap[$t['status']] ?? ['label'=>ucfirst($t['status']),'badge'=>'badge-pending'];
                ?>
                <tr>
                  <td><?php echo $n++; ?></td>
                  <td>
                    <a href="rolefaculty_managetasks.php?task_id=<?php echo urlencode($t['id']); ?>#task-detail" style="font-weight:700;color:var(--forest);">
                      <?php echo htmlspecialchars($t['title']); ?>
                    </a>
                    <?php if (!empty($t['description'])): ?>
                      <div style="font-size:11px;color:var(--text-muted);margin-top:2px;"><?php echo htmlspecialchars(substr($t['description'],0,60)).(strlen($t['description'])>60?'…':''); ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($t['subject']); ?></td>
                  <td><?php echo htmlspecialchars($t['assigned_to']); ?></td>
                  <td><span class="badge <?php echo $priorityMap[$t['priority']] ?? 'badge-low'; ?>"><?php echo ucfirst($t['priority']); ?></span></td>
                  <td>
                    <?php if ($t['due_date']): ?>
                      <span <?php if($isDue)echo 'style="color:var(--danger);font-weight:700;"'; ?>>
                        <?php echo $t['due_date']; ?>
                        <?php if($isDue): ?><br><span style="font-size:10px;"><i class="fa fa-triangle-exclamation"></i> Overdue</span><?php endif; ?>
                      </span>
                    <?php else: echo '<span style="color:var(--text-light)">—</span>'; endif; ?>
                  </td>
                  <td style="min-width:120px">
                    <div class="progress-wrap">
                      <div class="progress-bar"><div class="progress-fill" style="width:<?php echo $t['progress']; ?>%"></div></div>
                      <span class="progress-pct"><?php echo $t['progress']; ?>%</span>
                    </div>
                  </td>
                  <td><span class="badge <?php echo $statusInfo['badge']; ?>"><?php echo $statusInfo['label']; ?></span></td>
                  <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                      <!-- Set Status -->
                      <?php if ($t['status'] === 'under_review'): ?>
                        <form action="task_process.php" method="POST">
                          <input type="hidden" name="action"    value="faculty_set_status">
                          <input type="hidden" name="task_id"   value="<?php echo htmlspecialchars($t['id']); ?>">
                          <input type="hidden" name="status"    value="completed">
                          <button type="submit" class="btn btn-primary btn-sm"
                                  onclick="return confirm('Mark this task as completed?')">
                            <i class="fa fa-circle-check"></i> Complete
                          </button>
                        </form>
                      <?php endif; ?>
                      <!-- View/Comment -->
                      <a href="rolefaculty_managetasks.php?task_id=<?php echo urlencode($t['id']); ?>#task-detail" class="btn btn-ghost btn-sm">
                        <i class="fa fa-eye"></i> View
                      </a>
                      <!-- Delete -->
                      <form action="task_process.php" method="POST" onsubmit="return confirm('Delete this task permanently?')">
                        <input type="hidden" name="action"  value="delete_task">
                        <input type="hidden" name="task_id" value="<?php echo htmlspecialchars($t['id']); ?>">
                        <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                      </form>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($selectedTask): ?>
      <!-- TASK DETAIL + COMMENTS -->
      <div class="panel fade-up-5" id="task-detail">
        <div class="panel-head">
          <div class="panel-ico"><i class="fa fa-magnifying-glass"></i></div>
          <div class="panel-title">Task Detail — <?php echo htmlspecialchars($selectedTask['title']); ?></div>
          <div class="panel-actions">
            <a href="rolefaculty_managetasks.php" class="btn btn-ghost btn-sm"><i class="fa fa-xmark"></i> Close</a>
          </div>
        </div>
        <div class="panel-body">
          <?php
            $s = $selectedTask;
            $sInfo = $statusMap[$s['status']] ?? ['label'=>'Unknown','badge'=>'badge-pending'];
          ?>
          <div class="task-detail-header">
            <div class="task-detail-ico"><i class="fa fa-list-check"></i></div>
            <div>
              <div class="task-detail-title"><?php echo htmlspecialchars($s['title']); ?></div>
              <div class="task-detail-meta">
                <span class="task-meta-item"><i class="fa fa-book"></i> <?php echo htmlspecialchars($s['subject']); ?></span>
                <span class="task-meta-item"><i class="fa fa-user"></i> <?php echo htmlspecialchars($s['assigned_to']); ?></span>
                <?php if($s['due_date']): ?><span class="task-meta-item"><i class="fa fa-calendar"></i> Due <?php echo $s['due_date']; ?></span><?php endif; ?>
                <span class="badge <?php echo $sInfo['badge']; ?>"><?php echo $sInfo['label']; ?></span>
                <span class="badge <?php echo $priorityMap[$s['priority']]??''; ?>"><?php echo ucfirst($s['priority']); ?></span>
              </div>
            </div>
          </div>

          <?php if ($s['description']): ?>
            <div style="background:var(--surface);border:1px solid var(--cream-border);border-radius:var(--r-sm);padding:14px 16px;margin-bottom:18px;font-size:13px;color:var(--text-mid);line-height:1.65;">
              <?php echo nl2br(htmlspecialchars($s['description'])); ?>
            </div>
          <?php endif; ?>

          <div style="margin-bottom:18px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px;">Progress</div>
            <div class="progress-wrap">
              <div class="progress-bar" style="height:10px"><div class="progress-fill" style="width:<?php echo $s['progress']; ?>%"></div></div>
              <span class="progress-pct" style="font-size:14px"><?php echo $s['progress']; ?>%</span>
            </div>
          </div>

          <?php if (!empty($s['submission_note'])): ?>
            <div class="alert alert-info" style="margin-bottom:18px;">
              <i class="fa fa-sticky-note"></i>
              <div><strong>Student note:</strong> <?php echo htmlspecialchars($s['submission_note']); ?></div>
            </div>
          <?php endif; ?>

          <?php if (!empty($s['submission_file'])): ?>
            <?php $fp = explode('|', $s['submission_file']); ?>
            <div style="margin-bottom:18px;">
              <a href="uploads/<?php echo htmlspecialchars($fp[1]??''); ?>" target="_blank">
                <span class="file-chip"><i class="fa fa-paperclip"></i> <?php echo htmlspecialchars($fp[0]); ?></span>
              </a>
            </div>
          <?php endif; ?>

          <!-- Status control -->
          <?php if ($s['status'] === 'under_review'): ?>
            <div style="display:flex;gap:10px;margin-bottom:24px;flex-wrap:wrap;">
              <form action="task_process.php" method="POST">
                <input type="hidden" name="action"  value="faculty_set_status">
                <input type="hidden" name="task_id" value="<?php echo htmlspecialchars($s['id']); ?>">
                <input type="hidden" name="status"  value="completed">
                <button type="submit" class="btn btn-primary" onclick="return confirm('Mark as completed?')">
                  <i class="fa fa-circle-check"></i> Mark Completed
                </button>
              </form>
              <form action="task_process.php" method="POST">
                <input type="hidden" name="action"  value="faculty_set_status">
                <input type="hidden" name="task_id" value="<?php echo htmlspecialchars($s['id']); ?>">
                <input type="hidden" name="status"  value="in_progress">
                <button type="submit" class="btn btn-ghost" onclick="return confirm('Return task to student?')">
                  <i class="fa fa-rotate-left"></i> Return to Student
                </button>
              </form>
            </div>
          <?php endif; ?>

          <!-- COMMENTS -->
          <div style="border-top:1px solid var(--cream-border);padding-top:18px;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:14px;">
              <i class="fa fa-comments" style="margin-right:6px;"></i> Comments (<?php echo count($s['comments']??[]); ?>)
            </div>

            <?php if (!empty($s['comments'])): ?>
              <div class="timeline" style="margin-bottom:18px;">
                <?php foreach ($s['comments'] as $c): ?>
                  <div class="tl-item">
                    <div class="tl-dot <?php echo $c['role']==='faculty'?'active':''; ?>">
                      <i class="fa <?php echo $c['role']==='faculty'?'fa-chalkboard-teacher':'fa-user-graduate'; ?>"></i>
                    </div>
                    <div class="tl-content">
                      <div class="tl-title"><?php echo htmlspecialchars($c['author']); ?>
                        <span style="font-weight:400;color:var(--text-muted);font-size:11px;">(<?php echo ucfirst($c['role']); ?>)</span>
                      </div>
                      <div class="tl-sub"><?php echo nl2br(htmlspecialchars($c['text'])); ?></div>
                      <div class="tl-time"><?php echo $c['created_at']; ?></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p style="font-size:13px;color:var(--text-light);margin-bottom:14px;">No comments yet.</p>
            <?php endif; ?>

            <form action="task_process.php" method="POST">
              <input type="hidden" name="action"  value="add_comment">
              <input type="hidden" name="task_id" value="<?php echo htmlspecialchars($s['id']); ?>">
              <div class="form-row">
                <div class="form-field">
                  <label>Add Comment / Feedback</label>
                  <textarea name="comment_text" placeholder="Write your feedback or instructions…" style="min-height:70px;" required></textarea>
                </div>
              </div>
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-paper-plane"></i> Post Comment</button>
            </form>
          </div>
        </div>
      </div>
      <?php endif; ?>

    </div><!-- /page-content -->
  </div><!-- /main-area -->
</div><!-- /dash-frame -->
</body>
</html>
