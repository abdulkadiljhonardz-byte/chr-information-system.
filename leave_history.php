<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/config.php';

$pdo = get_db();
$success = isset($_GET['success']);

$stmt = $pdo->query('
    SELECT lr.id,
           lr.leave_type,
           lr.start_date,
           lr.end_date,
           lr.reason,
           lr.created_at,
           p.first_name,
           p.last_name,
           p.position,
           u.username AS reported_by_name
    FROM leave_reports lr
    LEFT JOIN personnel p ON p.id = lr.personnel_id
    LEFT JOIN users u ON u.id = lr.reported_by
    ORDER BY lr.created_at DESC
');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Leave History';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Leave History</div>
                <div class="main__subtitle">Reported leave records.</div>
            </div>
        </div>

        <section class="card">
            <div class="card__header">
                <div>
                    <div class="card__title">History</div>
                </div>
                <?php if (is_admin()): ?>
                    <a href="report_leave.php" class="btn btn--outline btn--small">Report Leave</a>
                <?php endif; ?>
            </div>
            <?php if ($success): ?>
                <div class="alert" style="background:#ecfdf5;border:1px solid #bbf7d0;color:#166534;">
                    Leave report saved.
                </div>
            <?php endif; ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Personnel</th>
                            <th>Position</th>
                            <th>Type</th>
                            <th>Dates</th>
                            <th>Reported By</th>
                            <th>Reported At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="6" class="muted">No leave records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars($row['position'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['leave_type'] ?? ''); ?></td>
                                    <td>
                                        <?php
                                            $start = $row['start_date'] ? date('M d, Y', strtotime($row['start_date'])) : '';
                                            $end = $row['end_date'] ? date('M d, Y', strtotime($row['end_date'])) : '';
                                            echo htmlspecialchars(trim($start . ' - ' . $end, ' -'));
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['reported_by_name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['created_at'] ? date('M d, Y', strtotime($row['created_at'])) : ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
