<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $personnelId = (int)($_POST['personnel_id'] ?? 0);
    $leaveType = trim($_POST['leave_type'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if ($personnelId <= 0 || $leaveType === '' || $startDate === '' || $endDate === '') {
        $error = 'Please fill in all required fields.';
    } elseif (strtotime($startDate) > strtotime($endDate)) {
        $error = 'Start date must be on or before end date.';
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO leave_reports (personnel_id, leave_type, start_date, end_date, reason, reported_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $personnelId,
            $leaveType,
            $startDate,
            $endDate,
            $reason !== '' ? $reason : null,
            (int)($_SESSION['user_id'] ?? 0),
        ]);
        log_action($pdo, 'report_leave', 'Reported leave for personnel ID ' . $personnelId);
        header('Location: leave_history.php?success=1');
        exit;
    }
}

$personnel = $pdo->query("SELECT id, first_name, last_name, position FROM personnel WHERE deleted_at IS NULL ORDER BY last_name ASC, first_name ASC")->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Leave Report';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Leave Report</div>
                <div class="main__subtitle">Add a leave record for a personnel.</div>
            </div>
        </div>

        <section class="card">
            <div class="card__header">
                <div>
                    <div class="card__title">Leave Report Form</div>
                </div>
            </div>
            <?php if ($error): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post" data-validate="basic" class="form-grid" style="max-width:640px;">
                <?php echo csrf_input(); ?>
                <div class="field field--full">
                    <label for="personnel_search">Select Personnel</label>
                    <input id="personnel_search" type="text" placeholder="Type a name or position to filter" data-filter-select="personnel_id">
                    <select id="personnel_id" name="personnel_id" data-required style="margin-top:8px;">
                        <option value="">Select personnel</option>
                        <?php foreach ($personnel as $p): ?>
                            <option value="<?php echo (int)$p['id']; ?>">
                                <?php echo htmlspecialchars($p['last_name'] . ', ' . $p['first_name'] . ' - ' . ($p['position'] ?? '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="leave_type">Leave Type</label>
                    <input id="leave_type" name="leave_type" type="text" placeholder="e.g. Sick Leave" data-required>
                </div>
                <div class="field">
                    <label for="start_date">Start Date</label>
                    <input id="start_date" name="start_date" type="date" data-required>
                </div>
                <div class="field">
                    <label for="end_date">End Date</label>
                    <input id="end_date" name="end_date" type="date" data-required>
                </div>
                <div class="field field--full">
                    <label for="reason">Reason / Notes</label>
                    <textarea id="reason" name="reason" rows="3" placeholder="Optional notes"></textarea>
                </div>
                <div class="field field--full">
                    <button type="submit" class="btn">Submit Report</button>
                </div>
            </form>
        </section>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
