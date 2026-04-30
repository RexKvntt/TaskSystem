<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php"); exit();
}

$tf = "tasks.json";
$tasks    = file_exists($tf) ? (json_decode(file_get_contents($tf), true) ?? []) : [];
$myTasks  = array_filter($tasks, fn($t) => $t['assigned_to'] === $_SESSION['username']);

// Separate by status bucket for kanban
$buckets = [
    'pending'      => [],
    'in_progress'  => [],
    'under_review' => [],
    'completed'    => [],
    'overdue'      => [],
];
foreach ($myTasks as $t) {
    $status = $t['status'] ?? 'pending';
    if (isset($buckets[$status])) $buckets[$status][] = $t;
    else $buckets['pending'][] = $t;
}

// Stats
$total     = count($myTasks);
$pending   = count($buckets['pending']);
$progress  = count($buckets['in_progress']);
$review    = count($buckets['under_review']);
$done      = count($buckets['completed']);

// Filter
$filterStatus = $_GET['filter_status'] ?? '';
$filtered = array_values($myTasks);
if ($filterStatus) $filtered = array_filter($filtered, fn($t) => $t['status'] === $filterStatus);
usort($filtered, fn($a,$b) => strcmp($a['due_date']??'9999',$b['due_date']??'9999'));

$statusMap = [
    'pending'      => ['label' => 'Pending',      'badge' => 'badge-pending',  'dot' => '#b87200'],
    'in_progress'  => ['label' => 'In Progress',  'badge' => 'badge-progress', 'dot' => '#1558a0'],
    'under_review' => ['label' => 'Under Review', 'badge' => 'badge-review',   'dot' => '#7b3fa0'],
    'completed'    => ['label' => 'Completed',    'badge' => 'badge-done',     'dot' => '#1d7a46'],
    'overdue'      => ['label' => 'Overdue',      'badge' => 'badge-overdue',  'dot' => '#c0392b'],
];
$priorityMap = [
    'low'    => 'badge-low',
    'medium' => 'badge-medium',
    'high'   => 'badge-high',
];

// Selected task detail
$selectedTask = null;
$taskId = $_GET['task_id'] ?? '';
if ($taskId) {
    foreach ($myTasks as $t) {
        if ($t['id'] === $taskId) { $selectedTask = $t; break; }
    }
}

// Messages
$msg = ''; $msgType = '';
if (($_GET['success'] ?? '') === 'progress')   $msg = 'Progress updated!';
if (($_GET['success'] ?? '') === 'submitted')  $msg = 'Task submitted for review!';
if (($_GET['success'] ?? '') === 'commented')  $msg = 'Comment posted.';

$initial = strtoupper(substr($_SESSION['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Tasks — EduPortix</title>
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
        <div class="s-role">Student</div>
      </div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">Menu</div>
      <a href="dashboard.php" class="nav-item"><i class="fa fa-house"></i> Dashboard</a>
      <div class="nav-section">Student</div>
      <a href="role_student_viewMaterial.php"     class="nav-item"><i class="fa fa-book-open"></i> View Material</a>
      <a href="role_student_submitAssignment.php" class="nav-item"><i class="fa fa-paper-plane"></i> Submit Assignment</a>
      <a href="rolestudent_mytasks.php"          class="nav-item active"><i class="fa fa-list-check"></i> My Tasks</a>
    </nav>
    <div class="sidebar-foot">
      <a href="logout.php" class="nav-item logout"><i class="fa fa-right-from-bracket"></i> Log Out</a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main-area">
    <div class="topbar">
      <div class="topbar-left">
        <span class="topbar-crumb">Student</span>
        <span class="topbar-title">My Tasks</span>
      </div>
      <div class="topbar-right">
        <span class="role-pill">Student</span>
        <div class="user-chip">
          <div class="chip-avatar"><?php echo $initial; ?></div>
          <span class="chip-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        </div>
      </div>
    </div>

    <div class="page-content">
      <a href="dashboard.php" class="back-link fade-up"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

      <?php if ($msg): ?>
        <div class="alert alert-success fade-up">
          <i class="fa fa-circle-check"></i> <?php echo htmlspecialchars($msg); ?>
        </div>
      <?php endif; ?>

      <!-- STAT CARDS -->
      <div class="stat-grid fade-up">
        <div class="stat-card accent-forest">
          <div class="stat-label">Total Assigned</div>
          <div class="stat-val"><?php echo $total; ?></div>
          <div class="stat-sub">all tasks</div>
        </div>
        <div class="stat-card accent-warn">
          <div class="stat-label">To Do</div>
          <div class="stat-val"><?php echo $pending; ?></div>
          <div class="stat-sub">not started</div>
        </div>
        <div class="stat-card accent-info">
          <div class="stat-label">In Progress</div>
          <div class="stat-val"><?php echo $progress; ?></div>
          <div class="stat-sub">active</div>
        </div>
        <div class="stat-card" style="border-top:3px solid #7b3fa0;">
          <div class="stat-label">Under Review</div>
          <div class="stat-val"><?php echo $review; ?></div>
          <div class="stat-sub">awaiting faculty</div>
        </div>
        <div class="stat-card accent-success">
          <div class="stat-label">Completed</div>
          <div class="stat-val"><?php echo $done; ?></div>
          <div class="stat-sub">finished</div>
        </div>
      </div>

      <!-- KANBAN BOARD -->
      <?php if ($total > 0): ?>
      <div class="panel fade-up-2">
        <div class="panel-head">
          <div class="panel-ico"><i class="fa fa-columns"></i></div>
          <div class="panel-title">Task Board</div>
          <div class="panel-sub">Visual overview</div>
        </div>
        <div class="panel-body">
          <div class="kanban-board">
            <?php foreach ($buckets as $key => $cards):
              $info = $statusMap[$key];
              if (empty($cards)) continue;
            ?>
            <div class="kanban-col">
              <div class="kanban-col-head" style="color:<?php echo $info['dot']; ?>;">
                <div class="col-dot" style="background:<?php echo $info['dot']; ?>;"></div>
                <?php echo $info['label']; ?>
                <div class="col-count"><?php echo count($cards); ?></div>
              </div>
              <div class="kanban-cards">
                <?php foreach ($cards as $card): ?>
                  <?php
                    $isDue = !empty($card['due_date']) && $card['due_date'] < date('Y-m-d') && $card['status'] !== 'completed';
                  ?>
                  <a href="rolestudent_mytasks.php?task_id=<?php echo urlencode($card['id']); ?>#task-action" style="display:block;">
                    <div class="kanban-card">
                      <div class="kanban-card-title"><?php echo htmlspecialchars($card['title']); ?></div>
                      <div class="kanban-card-subject"><?php echo htmlspecialchars($card['subject']); ?></div>
                      <div class="kanban-card-meta">
                        <span class="badge <?php echo $priorityMap[$card['priority']]??'badge-low'; ?>" style="font-size:10px;">
                          <?php echo ucfirst($card['priority']); ?>
                        </span>
                        <?php if ($card['due_date']): ?>
                          <span class="kanban-card-due <?php echo $isDue?'overdue':''; ?>">
                            <i class="fa fa-calendar-days"></i> <?php echo $card['due_date']; ?>
                          </span>
                        <?php endif; ?>
                      </div>
                      <div style="margin-top:8px;">
                        <div class="progress-wrap">
                          <div class="progress-bar"><div class="progress-fill" style="width:<?php echo $card['progress']; ?>%"></div></div>
                          <span class="progress-pct"><?php echo $card['progress']; ?>%</span>
                        </div>
                      </div>
                    </div>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- TASK LIST WITH FILTER -->
      <div class="panel fade-up-3">
        <div class="panel-head">
          <div class="panel-ico"><i class="fa fa-list"></i></div>
          <div class="panel-title">All My Tasks</div>
          <div class="panel-actions">
            <form action="rolestudent_mytasks.php" method="GET" style="display:flex;gap:8px;align-items:center;">
              <select name="filter_status" onchange="this.form.submit()" style="padding:6px 10px;border-radius:var(--r-sm);border:1.5px solid var(--cream-border);font-size:12px;outline:none;background:var(--surface);color:var(--text-dark);">
                <option value="">All Statuses</option>
                <?php foreach ($statusMap as $k => $inf): ?>
                  <option value="<?php echo $k; ?>" <?php if($filterStatus===$k)echo'selected';?>><?php echo $inf['label']; ?></option>
                <?php endforeach; ?>
              </select>
              <?php if ($filterStatus): ?>
                <a href="rolestudent_mytasks.php" class="btn btn-ghost btn-sm">Clear</a>
              <?php endif; ?>
            </form>
          </div>
        </div>
        <div class="panel-body np">
          <?php if (empty($filtered)): ?>
            <div class="empty-state">
              <i class="fa fa-clipboard-check"></i>
              <p>No tasks assigned to you yet.</p>
            </div>
          <?php else: ?>
          <div class="t-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Task</th>
                  <th>Subject</th>
                  <th>Assigned By</th>
                  <th>Priority</th>
                  <th>Due Date</th>
                  <th>Progress</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php $n=1; foreach ($filtered as $t): ?>
                <?php
                  $isDue  = !empty($t['due_date']) && $t['due_date'] < date('Y-m-d') && $t['status'] !== 'completed';
                  $sInfo  = $statusMap[$t['status']] ?? ['label'=>'Unknown','badge'=>'badge-pending'];
                ?>
                <tr>
                  <td><?php echo $n++; ?></td>
                  <td>
                    <a href="rolestudent_mytasks.php?task_id=<?php echo urlencode($t['id']); ?>#task-action" style="font-weight:700;color:var(--forest);">
                      <?php echo htmlspecialchars($t['title']); ?>
                    </a>
                    <?php if ($t['description']): ?>
                      <div style="font-size:11px;color:var(--text-muted);margin-top:2px;"><?php echo htmlspecialchars(substr($t['description'],0,55)).(strlen($t['description'])>55?'…':''); ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($t['subject']); ?></td>
                  <td><?php echo htmlspecialchars($t['assigned_by']); ?></td>
                  <td><span class="badge <?php echo $priorityMap[$t['priority']]??'badge-low'; ?>"><?php echo ucfirst($t['priority']); ?></span></td>
                  <td>
                    <?php if($t['due_date']): ?>
                      <span <?php if($isDue)echo 'style="color:var(--danger);font-weight:700;"'; ?>>
                        <?php echo $t['due_date']; ?><?php if($isDue):?><br><span style="font-size:10px;"><i class="fa fa-triangle-exclamation"></i> Overdue</span><?php endif;?>
                      </span>
                    <?php else: echo '<span style="color:var(--text-light)">—</span>'; endif; ?>
                  </td>
                  <td style="min-width:110px">
                    <div class="progress-wrap">
                      <div class="progress-bar"><div class="progress-fill" style="width:<?php echo $t['progress']; ?>%"></div></div>
                      <span class="progress-pct"><?php echo $t['progress']; ?>%</span>
                    </div>
                  </td>
                  <td><span class="badge <?php echo $sInfo['badge']; ?>"><?php echo $sInfo['label']; ?></span></td>
                  <td>
                    <a href="rolestudent_mytasks.php?task_id=<?php echo urlencode($t['id']); ?>#task-action"
                       class="btn btn-primary btn-sm">
                      <i class="fa fa-arrow-right"></i> Open
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- TASK ACTION PANEL (when a task is selected) -->
      <?php if ($selectedTask): ?>
        <?php $s = $selectedTask; $sInfo = $statusMap[$s['status']]??['label'=>'Unknown','badge'=>'badge-pending']; ?>
      <div class="panel fade-up-4" id="task-action">
        <div class="panel-head">
          <div class="panel-ico" style="background:var(--forest-light);"><i class="fa fa-bullseye"></i></div>
          <div class="panel-title"><?php echo htmlspecialchars($s['title']); ?></div>
          <div class="panel-actions">
            <span class="badge <?php echo $sInfo['badge']; ?>"><?php echo $sInfo['label']; ?></span>
            <a href="rolestudent_mytasks.php" class="btn btn-ghost btn-sm"><i class="fa fa-xmark"></i></a>
          </div>
        </div>
        <div class="panel-body">

          <!-- Meta info -->
          <div class="task-detail-meta" style="margin-bottom:16px;">
            <span class="task-meta-item"><i class="fa fa-book"></i> <?php echo htmlspecialchars($s['subject']); ?></span>
            <span class="task-meta-item"><i class="fa fa-chalkboard-teacher"></i> By <?php echo htmlspecialchars($s['assigned_by']); ?></span>
            <?php if($s['due_date']): ?><span class="task-meta-item"><i class="fa fa-calendar-days"></i> Due <?php echo $s['due_date']; ?></span><?php endif; ?>
            <span class="badge <?php echo $priorityMap[$s['priority']]??'badge-low'; ?>"><?php echo ucfirst($s['priority']); ?> Priority</span>
          </div>

          <?php if ($s['description']): ?>
            <div style="background:var(--surface);border:1px solid var(--cream-border);border-radius:var(--r-sm);padding:14px 16px;margin-bottom:20px;font-size:13px;color:var(--text-mid);line-height:1.7;">
              <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px;"><i class="fa fa-align-left"></i> Instructions</div>
              <?php echo nl2br(htmlspecialchars($s['description'])); ?>
            </div>
          <?php endif; ?>

          <!-- PROGRESS SLIDER (only if not completed/review) -->
          <?php if (!in_array($s['status'], ['completed', 'under_review'])): ?>
          <div style="margin-bottom:24px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:10px;">
              <i class="fa fa-chart-simple"></i> Update Progress
            </div>
            <form action="task_process.php" method="POST" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
              <input type="hidden" name="action"  value="update_progress">
              <input type="hidden" name="task_id" value="<?php echo htmlspecialchars($s['id']); ?>">
              <div style="flex:1;min-width:200px;">
                <input type="range" name="progress" min="0" max="100" step="5"
                       value="<?php echo $s['progress']; ?>"
                       oninput="document.getElementById('prog-val-<?php echo substr($s['id'],5,6); ?>').textContent=this.value+'%'"
                       style="width:100%;accent-color:var(--forest);cursor:pointer;">
              </div>
              <span id="prog-val-<?php echo substr($s['id'],5,6); ?>" style="font-weight:700;color:var(--forest);min-width:42px;font-size:15px;">
                <?php echo $s['progress']; ?>%
              </span>
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-save"></i> Save</button>
            </form>
          </div>
          <?php endif; ?>

          <!-- SUBMIT FOR REVIEW (progress < 100 or pending) -->
          <?php if (!in_array($s['status'], ['completed', 'under_review'])): ?>
          <div style="margin-bottom:24px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:10px;">
              <i class="fa fa-paper-plane"></i> Submit Task for Review
            </div>
            <form action="task_process.php" method="POST" enctype="multipart/form-data">
              <input type="hidden" name="action"  value="submit_review">
              <input type="hidden" name="task_id" value="<?php echo htmlspecialchars($s['id']); ?>">
              <div class="form-row">
                <div class="form-field">
                  <label>Note to Teacher (optional)</label>
                  <textarea name="submission_note" placeholder="Describe what you did or any notes for your teacher…" style="min-height:60px;"></textarea>
                </div>
              </div>
              <div class="form-row">
                <div class="form-field">
                  <label>Attach File (optional)</label>
                  <input type="file" name="submission_file">
                </div>
              </div>
              <button type="submit" class="btn btn-primary" onclick="return confirm('Submit this task for review? Your progress will be set to 100%.')">
                <i class="fa fa-circle-check"></i> Submit for Review
              </button>
            </form>
          </div>
          <?php elseif ($s['status'] === 'under_review'): ?>
            <div class="alert alert-info" style="margin-bottom:20px;">
              <i class="fa fa-hourglass-half"></i>
              <div><strong>Submitted for review</strong> — Waiting for your teacher to mark this task as completed. Submitted <?php echo !empty($s['submitted_at'])?substr($s['submitted_at'],0,10):''; ?>.</div>
            </div>
          <?php elseif ($s['status'] === 'completed'): ?>
            <div class="alert alert-success" style="margin-bottom:20px;">
              <i class="fa fa-circle-check"></i>
              <div><strong>Task Completed!</strong> Your teacher has marked this task as done.</div>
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
                      <div class="tl-title">
                        <?php echo htmlspecialchars($c['author']); ?>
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
                  <label>Leave a Comment</label>
                  <textarea name="comment_text" placeholder="Ask a question or add a note…" style="min-height:65px;" required></textarea>
                </div>
              </div>
              <button type="submit" class="btn btn-ghost btn-sm"><i class="fa fa-paper-plane"></i> Post</button>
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
