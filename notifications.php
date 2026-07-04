<?php
$pageTitle = 'Notifications';
require_once 'config.php';
require_once 'functions.php';

// ── SAVE / DELETE ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $editId    = intval($_POST['edit_id'] ?? 0);
        $title     = trim($_POST['title'] ?? '');
        $message   = trim($_POST['message'] ?? '');
        $type      = $_POST['type'] ?? 'general';
        $targetClass = intval($_POST['target_class'] ?? 0) ?: null;
        $issuedBy  = trim($_POST['issued_by'] ?? 'Administration');
        $published = isset($_POST['is_published']) ? 1 : 0;

        if (!$title || !$message) {
            setFlash('danger', 'Title and message are required.');
            redirect('notifications.php');
        }

        if ($editId) {
            $stmt = $conn->prepare("UPDATE notifications SET title=?,message=?,type=?,target_class=?,issued_by=?,is_published=? WHERE id=?");
            $stmt->bind_param('sssssii', $title,$message,$type,$targetClass,$issuedBy,$published,$editId);
        } else {
            $stmt = $conn->prepare("INSERT INTO notifications (title,message,type,target_class,issued_by,is_published) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('sssssi', $title,$message,$type,$targetClass,$issuedBy,$published);
        }
        $stmt->execute();
        setFlash('success', $editId ? 'Notification updated.' : 'Notification issued.');
        redirect('notifications.php');
    }

    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM notifications WHERE id=?");
        $stmt->bind_param('i', intval($_POST['del_id']));
        $stmt->execute();
        setFlash('success', 'Notification deleted.');
        redirect('notifications.php');
    }

    if ($action === 'toggle') {
        $nId = intval($_POST['notif_id']);
        $conn->query("UPDATE notifications SET is_published = NOT is_published WHERE id=$nId");
        redirect('notifications.php');
    }
}

// Fetch for edit
$editNotif = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE id=?");
    $stmt->bind_param('i', intval($_GET['edit']));
    $stmt->execute();
    $editNotif = $stmt->get_result()->fetch_assoc();
}

// Filters
$filterType  = $_GET['type'] ?? '';
$filterClass = intval($_GET['class_id'] ?? 0);
$search      = trim($_GET['search'] ?? '');

$where = ['1=1']; $params = []; $types = '';
if ($filterType)  { $where[] = 'n.type=?'; $params[] = $filterType; $types .= 's'; }
if ($filterClass) { $where[] = '(n.target_class=? OR n.target_class IS NULL)'; $params[] = $filterClass; $types .= 'i'; }
if ($search)      { $where[] = '(n.title LIKE ? OR n.message LIKE ?)'; $l="%$search%"; $params=array_merge($params,[$l,$l]); $types.='ss'; }
$whereStr = implode(' AND ', $where);

$sql = "SELECT n.*, c.name AS class_name FROM notifications n
        LEFT JOIN classes c ON n.target_class=c.id
        WHERE $whereStr ORDER BY n.created_at DESC";
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$notifs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$classes = $conn->query("SELECT id,name FROM classes ORDER BY grade")->fetch_all(MYSQLI_ASSOC);

$typeConfig = [
    'holiday' => ['color'=>'success',  'icon'=>'fa-umbrella-beach', 'label'=>'Holiday'],
    'exam'    => ['color'=>'danger',   'icon'=>'fa-pen-nib',        'label'=>'Exam'],
    'event'   => ['color'=>'info',     'icon'=>'fa-calendar-star',  'label'=>'Event'],
    'urgent'  => ['color'=>'danger',   'icon'=>'fa-exclamation-triangle','label'=>'Urgent'],
    'fee'     => ['color'=>'warning',  'icon'=>'fa-money-bill-wave','label'=>'Fee'],
    'general' => ['color'=>'primary',  'icon'=>'fa-bell',           'label'=>'General'],
];

require_once 'includes/header.php';
?>

<?php echo getFlash(); ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h4 class="mb-0"><i class="fas fa-bullhorn me-2 text-warning"></i>Notifications</h4>
    <small class="text-muted">School notices, announcements, and circular history</small>
  </div>
  <button class="btn btn-warning text-white" data-bs-toggle="modal" data-bs-target="#notifModal">
    <i class="fas fa-plus me-1"></i>Issue Notice
  </button>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
  <?php
  $typeCounts = $conn->query("SELECT type, COUNT(*) as cnt FROM notifications GROUP BY type")->fetch_all(MYSQLI_ASSOC);
  $typeCountMap = array_column($typeCounts, 'cnt', 'type');
  $total = array_sum($typeCountMap);
  ?>
  <div class="col-md-2">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-2">
        <div class="fs-4 fw-bold"><?= $total ?></div>
        <small class="text-muted">Total</small>
      </div>
    </div>
  </div>
  <?php foreach ($typeConfig as $tKey => $tc): ?>
  <div class="col-md-<?= floor(10/count($typeConfig)) ?>">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-2">
        <div class="fs-5 fw-bold text-<?= $tc['color'] ?>"><?= $typeCountMap[$tKey] ?? 0 ?></div>
        <small class="text-muted"><?= $tc['label'] ?></small>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body py-2">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <input type="text" name="search" class="form-control form-control-sm"
               value="<?= h($search) ?>" placeholder="Search notices...">
      </div>
      <div class="col-md-3">
        <select name="type" class="form-select form-select-sm">
          <option value="">All Types</option>
          <?php foreach ($typeConfig as $tKey => $tc): ?>
          <option value="<?= $tKey ?>" <?= $filterType==$tKey?'selected':'' ?>><?= $tc['label'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <select name="class_id" class="form-select form-select-sm">
          <option value="">All / School-wide</option>
          <?php foreach ($classes as $cl): ?>
          <option value="<?= $cl['id'] ?>" <?= $filterClass==$cl['id']?'selected':'' ?>><?= h($cl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary btn-sm me-1">Filter</button>
        <a href="notifications.php" class="btn btn-outline-secondary btn-sm">Clear</a>
      </div>
    </form>
  </div>
</div>

<!-- Timeline -->
<?php if (empty($notifs)): ?>
<div class="card border-0 shadow-sm">
  <div class="card-body text-center py-6">
    <i class="fas fa-bell-slash fa-3x text-muted mb-3 d-block"></i>
    <p class="text-muted">No notifications yet.</p>
    <button class="btn btn-warning text-white" data-bs-toggle="modal" data-bs-target="#notifModal">
      <i class="fas fa-plus me-1"></i>Issue First Notice
    </button>
  </div>
</div>
<?php else: ?>

<div class="timeline-wrapper">
  <?php
  $currentDate = null;
  foreach ($notifs as $n):
    $notifDate = date('D, d M Y', strtotime($n['created_at']));
    $tc = $typeConfig[$n['type']] ?? $typeConfig['general'];
  ?>

  <?php if ($notifDate !== $currentDate): $currentDate = $notifDate; ?>
  <div class="timeline-date-marker">
    <span><i class="fas fa-calendar me-2"></i><?= $notifDate ?></span>
  </div>
  <?php endif; ?>

  <div class="timeline-item">
    <div class="timeline-icon bg-<?= $tc['color'] ?>">
      <i class="fas <?= $tc['icon'] ?> text-white"></i>
    </div>
    <div class="card border-0 shadow-sm timeline-card <?= !$n['is_published'] ? 'opacity-60' : '' ?>">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between gap-3">
          <div class="flex-grow-1">

            <!-- Header row -->
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <span class="badge bg-<?= $tc['color'] ?>-subtle text-<?= $tc['color'] ?> fw-semibold">
                <i class="fas <?= $tc['icon'] ?> me-1"></i><?= $tc['label'] ?>
              </span>
              <?php if ($n['target_class']): ?>
              <span class="badge bg-secondary-subtle text-secondary">
                <i class="fas fa-users me-1"></i><?= h($n['class_name']) ?> Only
              </span>
              <?php else: ?>
              <span class="badge bg-info-subtle text-info">
                <i class="fas fa-school me-1"></i>School-wide
              </span>
              <?php endif; ?>
              <?php if (!$n['is_published']): ?>
              <span class="badge bg-secondary">Draft</span>
              <?php endif; ?>
              <small class="text-muted ms-auto">
                <i class="far fa-clock me-1"></i><?= date('h:i A', strtotime($n['created_at'])) ?>
              </small>
            </div>

            <!-- Title & Message -->
            <h5 class="fw-bold mb-2"><?= h($n['title']) ?></h5>
            <div class="text-secondary mb-3" style="white-space:pre-wrap;line-height:1.6">
              <?= nl2br(h($n['message'])) ?>
            </div>

            <!-- Meta -->
            <div class="d-flex flex-wrap gap-3 small text-muted border-top pt-2">
              <span><i class="fas fa-user me-1"></i><?= h($n['issued_by']) ?></span>
              <span><i class="far fa-calendar me-1"></i><?= date('d M Y', strtotime($n['created_at'])) ?></span>
              <?php if ($n['updated_at'] !== $n['created_at']): ?>
              <span><i class="fas fa-edit me-1"></i>Updated <?= date('d M Y h:i A', strtotime($n['updated_at'])) ?></span>
              <?php endif; ?>
            </div>

          </div>

          <!-- Actions -->
          <div class="d-flex flex-column gap-2 flex-shrink-0">
            <a href="print_notification.php?id=<?= $n['id'] ?>" target="_blank"
               class="btn btn-sm btn-outline-success" title="Print / PDF">
              <i class="fas fa-print"></i>
            </a>
            <a href="?edit=<?= $n['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit">
              <i class="fas fa-pen"></i>
            </a>
            <form method="POST" class="d-inline">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="notif_id" value="<?= $n['id'] ?>">
              <button class="btn btn-sm btn-outline-secondary" title="<?= $n['is_published'] ? 'Unpublish' : 'Publish' ?>">
                <i class="fas fa-<?= $n['is_published'] ? 'eye-slash' : 'eye' ?>"></i>
              </button>
            </form>
            <form method="POST" class="d-inline"
                  onsubmit="return confirm('Delete this notification permanently?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="del_id" value="<?= $n['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" title="Delete">
                <i class="fas fa-trash"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php endforeach; ?>
</div>
<?php endif; ?>


<!-- Create/Edit Modal -->
<div class="modal fade" id="notifModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="edit_id" value="<?= $editNotif['id'] ?? 0 ?>">
        <div class="modal-header bg-warning">
          <h5 class="modal-title fw-bold">
            <i class="fas fa-bullhorn me-2"></i>
            <?= $editNotif ? 'Edit Notification' : 'Issue New Notice' ?>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required maxlength="200"
                   value="<?= h($editNotif['title'] ?? '') ?>"
                   placeholder="e.g. Public Holiday — National Day, Exam Schedule Released">
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Message / Details <span class="text-danger">*</span></label>
            <textarea name="message" class="form-control" rows="5" required
                      placeholder="Full notification message..."><?= h($editNotif['message'] ?? '') ?></textarea>
          </div>

          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-semibold">Type</label>
              <select name="type" class="form-select">
                <?php foreach ($typeConfig as $tKey => $tc): ?>
                <option value="<?= $tKey ?>" <?= ($editNotif['type']??'general')==$tKey?'selected':'' ?>>
                  <?= $tc['label'] ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Target</label>
              <select name="target_class" class="form-select">
                <option value="">School-wide (All Classes)</option>
                <?php foreach ($classes as $cl): ?>
                <option value="<?= $cl['id'] ?>" <?= ($editNotif['target_class']??0)==$cl['id']?'selected':'' ?>>
                  <?= h($cl['name']) ?> Only
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Issued By</label>
              <input type="text" name="issued_by" class="form-control"
                     value="<?= h($editNotif['issued_by'] ?? 'Administration') ?>"
                     placeholder="Administration">
            </div>
          </div>

          <div class="mt-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" name="is_published" id="publishSwitch"
                     <?= ($editNotif['is_published'] ?? 1) ? 'checked' : '' ?>>
              <label class="form-check-label" for="publishSwitch">Publish Immediately</label>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning fw-bold">
            <i class="fas fa-paper-plane me-1"></i><?= $editNotif ? 'Update' : 'Issue Notice' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
.timeline-wrapper { position: relative; padding-left: 50px; }
.timeline-wrapper::before {
  content: '';
  position: absolute; left: 20px; top: 0; bottom: 0;
  width: 2px; background: linear-gradient(to bottom, #e2e8f0, #94a3b8, #e2e8f0);
}
.timeline-date-marker {
  margin: 24px 0 16px -50px;
  display: flex; align-items: center; gap: 12px;
}
.timeline-date-marker::before {
  content: '';
  width: 12px; height: 12px; border-radius: 50%;
  background: #64748b; flex-shrink: 0;
  margin-left: 14px;
}
.timeline-date-marker > span {
  background: #f1f5f9; border: 1px solid #e2e8f0;
  padding: 3px 12px; border-radius: 20px;
  font-size: 12px; font-weight: 700; color: #64748b;
  white-space: nowrap;
}
.timeline-item { position: relative; margin-bottom: 20px; }
.timeline-icon {
  position: absolute; left: -38px; top: 16px;
  width: 34px; height: 34px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,.15);
  z-index: 2;
}
.timeline-card { border-left: 4px solid #e2e8f0 !important; }
.timeline-item:nth-child(2n) .timeline-card { border-left-color: #3b82f6 !important; }
.opacity-60 { opacity: .6; }
</style>

<?php if ($editNotif): ?>
<script>
document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal(document.getElementById('notifModal')).show());
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
