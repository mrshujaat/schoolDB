<?php
$pageTitle = 'Settings';
require_once 'config.php';
require_once 'functions.php';

// ── SAVE SETTINGS ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['settings'])) {
    $saved = 0;
    foreach ($_POST['settings'] as $key => $value) {
        $value = trim($value);
        $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                                ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $stmt->bind_param('ss', $key, $value);
        $stmt->execute();
        $saved++;
    }
    setFlash('success', "Settings saved successfully ($saved values updated).");
    redirect('settings.php');
}

// ── SAVE TERM ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['term_action'])) {
    $ta = $_POST['term_action'];
    if ($ta === 'save_term') {
        $tid  = intval($_POST['term_id'] ?? 0);
        $tname = trim($_POST['term_name'] ?? '');
        $tstart= $_POST['term_start'] ?: null;
        $tend  = $_POST['term_end'] ?: null;
        $tpass = intval($_POST['term_pass'] ?? 40);
        if ($tid) {
            $stmt = $conn->prepare("UPDATE terms SET name=?,start_date=?,end_date=?,passing_percentage=? WHERE id=?");
            $stmt->bind_param('sssii', $tname,$tstart,$tend,$tpass,$tid);
        } else {
            $stmt = $conn->prepare("INSERT INTO terms (name,start_date,end_date,passing_percentage) VALUES (?,?,?,?)");
            $stmt->bind_param('sssi', $tname,$tstart,$tend,$tpass);
        }
        $stmt->execute();
        setFlash('success', 'Term saved.');
        redirect('settings.php#terms');
    }
}

// Fetch all settings
$settingsRes = $conn->query("SELECT setting_key, setting_value, description FROM settings ORDER BY id");
$settings = [];
while ($row = $settingsRes->fetch_assoc()) {
    $settings[$row['setting_key']] = $row;
}

// Fetch terms
$terms = $conn->query("SELECT * FROM terms ORDER BY id")->fetch_all(MYSQLI_ASSOC);

require_once 'includes/header.php';
?>

<?php echo getFlash(); ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h4 class="mb-0"><i class="fas fa-cog me-2 text-secondary"></i>System Settings</h4>
    <small class="text-muted">Configure school info, terms, and system preferences</small>
  </div>
</div>

<div class="row g-4">
  <!-- Left: School Settings -->
  <div class="col-lg-8">

    <!-- School Information -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header fw-bold">
        <i class="fas fa-school me-2 text-primary"></i>School Information
      </div>
      <div class="card-body">
        <form method="POST">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">School Name</label>
              <input type="text" name="settings[school_name]" class="form-control"
                     value="<?= h($settings['school_name']['setting_value'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Tagline / Motto</label>
              <input type="text" name="settings[school_tagline]" class="form-control"
                     value="<?= h($settings['school_tagline']['setting_value'] ?? '') ?>">
            </div>
            <div class="col-md-12">
              <label class="form-label fw-semibold">Address</label>
              <input type="text" name="settings[school_address]" class="form-control"
                     value="<?= h($settings['school_address']['setting_value'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Phone</label>
              <input type="text" name="settings[school_phone]" class="form-control"
                     value="<?= h($settings['school_phone']['setting_value'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Email</label>
              <input type="email" name="settings[school_email]" class="form-control"
                     value="<?= h($settings['school_email']['setting_value'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Website</label>
              <input type="url" name="settings[school_website]" class="form-control"
                     value="<?= h($settings['school_website']['setting_value'] ?? '') ?>"
                     placeholder="https://...">
            </div>
          </div>
          <div class="mt-3 pt-3 border-top">
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-save me-1"></i>Save School Info
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Academic & Finance Settings -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header fw-bold">
        <i class="fas fa-sliders-h me-2 text-success"></i>Academic & Finance
      </div>
      <div class="card-body">
        <form method="POST">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-semibold">Academic Year</label>
              <input type="text" name="settings[academic_year]" class="form-control"
                     value="<?= h($settings['academic_year']['setting_value'] ?? '2024-25') ?>"
                     placeholder="2024-25">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Currency Symbol</label>
              <select name="settings[currency]" class="form-select">
                <?php
                $currencies = ['SAR','USD','PKR','INR','AED','EUR','GBP','BDT','EGP','KWD'];
                $curr = $settings['currency']['setting_value'] ?? 'SAR';
                foreach ($currencies as $c):
                ?>
                <option value="<?= $c ?>" <?= $curr==$c?'selected':'' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Receipt Prefix</label>
              <input type="text" name="settings[receipt_prefix]" class="form-control"
                     value="<?= h($settings['receipt_prefix']['setting_value'] ?? 'RCP') ?>"
                     maxlength="10" placeholder="RCP">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Default Passing % (Exams)</label>
              <div class="input-group">
                <input type="number" name="settings[default_pass_pct]" class="form-control"
                       value="<?= h($settings['default_pass_pct']['setting_value'] ?? '40') ?>"
                       min="0" max="100">
                <span class="input-group-text">%</span>
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Principal Name</label>
              <input type="text" name="settings[principal_name]" class="form-control"
                     value="<?= h($settings['principal_name']['setting_value'] ?? '') ?>"
                     placeholder="Principal / Head Teacher">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Cashier / Admin Name</label>
              <input type="text" name="settings[cashier_name]" class="form-control"
                     value="<?= h($settings['cashier_name']['setting_value'] ?? 'Cashier') ?>"
                     placeholder="Default received-by name">
            </div>
          </div>
          <div class="mt-3 pt-3 border-top">
            <button type="submit" class="btn btn-success">
              <i class="fas fa-save me-1"></i>Save Academic & Finance Settings
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Terms Management -->
    <div class="card border-0 shadow-sm" id="terms">
      <div class="card-header d-flex align-items-center justify-content-between fw-bold">
        <span><i class="fas fa-calendar-alt me-2 text-warning"></i>Term / Exam Periods</span>
        <button class="btn btn-warning btn-sm text-white"
                data-bs-toggle="collapse" data-bs-target="#addTermForm">
          <i class="fas fa-plus me-1"></i>Add Term
        </button>
      </div>
      <div class="card-body">

        <!-- Add Term Form -->
        <div class="collapse mb-3" id="addTermForm">
          <div class="border rounded p-3 bg-light">
            <h6 class="fw-bold mb-3">New Term</h6>
            <form method="POST">
              <input type="hidden" name="term_action" value="save_term">
              <input type="hidden" name="term_id" value="0">
              <div class="row g-3">
                <div class="col-md-3">
                  <label class="form-label small fw-semibold">Term Name</label>
                  <input type="text" name="term_name" class="form-control form-control-sm"
                         placeholder="e.g. Term 1" required>
                </div>
                <div class="col-md-3">
                  <label class="form-label small fw-semibold">Start Date</label>
                  <input type="date" name="term_start" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                  <label class="form-label small fw-semibold">End Date</label>
                  <input type="date" name="term_end" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                  <label class="form-label small fw-semibold">Pass %</label>
                  <input type="number" name="term_pass" class="form-control form-control-sm"
                         value="40" min="0" max="100">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                  <button type="submit" class="btn btn-warning btn-sm text-white w-100">Save</button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- Terms table -->
        <table class="table table-sm align-middle">
          <thead class="table-light">
            <tr>
              <th>Term Name</th>
              <th>Start</th>
              <th>End</th>
              <th>Pass %</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($terms as $t): ?>
            <tr id="termRow<?= $t['id'] ?>">
              <td class="fw-semibold"><?= h($t['name']) ?></td>
              <td><?= $t['start_date'] ? date('d M Y',strtotime($t['start_date'])) : '—' ?></td>
              <td><?= $t['end_date']   ? date('d M Y',strtotime($t['end_date']))   : '—' ?></td>
              <td><?= $t['passing_percentage'] ?>%</td>
              <td>
                <button class="btn btn-outline-warning btn-sm"
                        onclick="editTerm(<?= $t['id'] ?>,'<?= addslashes($t['name']) ?>','<?= $t['start_date'] ?>','<?= $t['end_date'] ?>',<?= $t['passing_percentage'] ?>)">
                  <i class="fas fa-pen"></i>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($terms)): ?>
            <tr><td colspan="5" class="text-center text-muted">No terms configured.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>

  <!-- Right: Info Panel -->
  <div class="col-lg-4">

    <!-- Current Settings Preview -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header fw-bold"><i class="fas fa-eye me-2 text-info"></i>Current Config</div>
      <div class="card-body">
        <div class="d-flex justify-content-center mb-3">
          <div style="width:80px;height:80px;background:linear-gradient(135deg,#1a2e4a,#3b82f6);
                      border-radius:50%;display:flex;align-items:center;justify-content:center;
                      color:#fff;font-size:30px;font-weight:900;">
            <?= mb_substr(getSetting('school_name','S'),0,1) ?>
          </div>
        </div>
        <dl class="row small mb-0">
          <dt class="col-5 text-muted">School</dt>
          <dd class="col-7 fw-semibold"><?= h(getSetting('school_name','—')) ?></dd>
          <dt class="col-5 text-muted">Year</dt>
          <dd class="col-7"><?= h(getSetting('academic_year','—')) ?></dd>
          <dt class="col-5 text-muted">Currency</dt>
          <dd class="col-7"><?= h(getSetting('currency','SAR')) ?></dd>
          <dt class="col-5 text-muted">Pass %</dt>
          <dd class="col-7"><?= h(getSetting('default_pass_pct','40')) ?>%</dd>
          <dt class="col-5 text-muted">Receipt</dt>
          <dd class="col-7"><?= h(getSetting('receipt_prefix','RCP')) ?>-####</dd>
        </dl>
      </div>
    </div>

    <!-- Quick Stats -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header fw-bold"><i class="fas fa-chart-pie me-2 text-primary"></i>Database Stats</div>
      <div class="card-body">
        <?php
        $stats = [
          ['label'=>'Students',    'icon'=>'fa-user-graduate','color'=>'primary',
           'count'=> $conn->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetch_row()[0]],
          ['label'=>'Classes',     'icon'=>'fa-chalkboard',  'color'=>'success',
           'count'=> $conn->query("SELECT COUNT(*) FROM classes")->fetch_row()[0]],
          ['label'=>'Receipts',    'icon'=>'fa-receipt',     'color'=>'info',
           'count'=> $conn->query("SELECT COUNT(*) FROM receipts")->fetch_row()[0]],
          ['label'=>'Phase Tests', 'icon'=>'fa-vials',       'color'=>'warning',
           'count'=> $conn->query("SELECT COUNT(*) FROM phase_tests")->fetch_row()[0]],
          ['label'=>'Subjects',    'icon'=>'fa-book',        'color'=>'secondary',
           'count'=> $conn->query("SELECT COUNT(*) FROM subjects")->fetch_row()[0]],
          ['label'=>'Notifications','icon'=>'fa-bell',       'color'=>'danger',
           'count'=> $conn->query("SELECT COUNT(*) FROM notifications")->fetch_row()[0]],
        ];
        ?>
        <div class="row g-2">
          <?php foreach ($stats as $s): ?>
          <div class="col-6">
            <div class="d-flex align-items-center gap-2 p-2 bg-light rounded">
              <div class="text-<?= $s['color'] ?>"><i class="fas <?= $s['icon'] ?>"></i></div>
              <div>
                <div class="fw-bold"><?= $s['count'] ?></div>
                <div class="small text-muted"><?= $s['label'] ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Quick Navigation -->
    <div class="card border-0 shadow-sm">
      <div class="card-header fw-bold"><i class="fas fa-bolt me-2 text-warning"></i>Quick Access</div>
      <div class="card-body d-grid gap-2">
        <a href="fee_structure.php" class="btn btn-outline-primary btn-sm">
          <i class="fas fa-sliders-h me-2"></i>Fee Structure
        </a>
        <a href="curriculum.php" class="btn btn-outline-primary btn-sm">
          <i class="fas fa-book-open me-2"></i>Curriculum Setup
        </a>
        <a href="students.php?action=add_bulk" class="btn btn-outline-secondary btn-sm">
          <i class="fas fa-users me-2"></i>Manage Students
        </a>
      </div>
    </div>

  </div>
</div>

<!-- Edit Term Modal -->
<div class="modal fade" id="editTermModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="term_action" value="save_term">
        <input type="hidden" name="term_id" id="edit_term_id">
        <div class="modal-header bg-warning">
          <h5 class="modal-title fw-bold"><i class="fas fa-pen me-2"></i>Edit Term</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Term Name</label>
            <input type="text" name="term_name" id="edit_term_name" class="form-control" required>
          </div>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-semibold">Start Date</label>
              <input type="date" name="term_start" id="edit_term_start" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">End Date</label>
              <input type="date" name="term_end" id="edit_term_end" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Pass %</label>
              <input type="number" name="term_pass" id="edit_term_pass" class="form-control" min="0" max="100">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning fw-bold text-white">
            <i class="fas fa-save me-1"></i>Update Term
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editTerm(id, name, start, end, pass) {
    document.getElementById('edit_term_id').value    = id;
    document.getElementById('edit_term_name').value  = name;
    document.getElementById('edit_term_start').value = start;
    document.getElementById('edit_term_end').value   = end;
    document.getElementById('edit_term_pass').value  = pass;
    new bootstrap.Modal(document.getElementById('editTermModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>
