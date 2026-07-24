<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/personnel_trash.php';

require_role(['admin', 'super_admin']);

$pdo = get_db();
purge_expired_personnel_trash($pdo);

$status = $_GET['status'] ?? '';
$message = null;
if ($status === 'restored') {
    $message = 'Personnel has been restored.';
} elseif ($status === 'deleted') {
    $message = 'Personnel permanently removed.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        if ($action === 'restore') {
            $stmt = $pdo->prepare('UPDATE personnel SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL');
            $stmt->execute([$id]);
            log_action($pdo, 'Restore personnel', 'ID ' . $id);
            header('Location: trash_personnel.php?status=restored');
            exit;
        } elseif ($action === 'delete' && is_super_admin()) {
            $stmt = $pdo->prepare('DELETE FROM personnel WHERE id = ? AND deleted_at IS NOT NULL');
            $stmt->execute([$id]);
            log_action($pdo, 'Delete personnel permanently', 'ID ' . $id);
            header('Location: trash_personnel.php?status=deleted');
            exit;
        }
    }

    header('Location: trash_personnel.php');
    exit;
}

$stmt = $pdo->query("
    SELECT
        *,
        TIMESTAMPDIFF(DAY, NOW(), DATE_ADD(deleted_at, INTERVAL 60 DAY)) AS days_remaining
    FROM personnel
    WHERE deleted_at IS NOT NULL
    ORDER BY deleted_at DESC
");
$rows = $stmt->fetchAll();

$page_title = 'Trash';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Trash (Personnel)</div>
                <div class="main__subtitle">Items stay here for 60 days before they are permanently deleted.</div>
            </div>
        </div>

        <section class="card">
            <?php if ($message): ?>
                <div class="alert" style="background:#ecfdf5;border:1px solid #bbf7d0;color:#166534;margin-bottom:12px;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <?php if (!$rows): ?>
                <p class="muted">No trashed personnel.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Type</th>
                                <th>Deleted</th>
                                <th>Days Left</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td>
                                        <?php
                                            $fullName = $row['last_name'] . ', ' . $row['first_name'];
                                            if (!empty($row['middle_name'])) {
                                                $fullName .= ' ' . $row['middle_name'];
                                            }
                                            echo htmlspecialchars($fullName);
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['position'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $row['employment_type'] ?? ''))); ?></td>
                                    <td><?php echo htmlspecialchars(date('M d, Y', strtotime($row['deleted_at']))); ?></td>
                                    <td>
                                        <?php
                                            $daysLeft = (int)($row['days_remaining'] ?? 0);
                                            echo $daysLeft > 0 ? $daysLeft . ' days' : 'Deleting soon';
                                        ?>
                                    </td>
                                    <td class="text-right">
                                        <form method="post" style="display:inline-block;">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="action" value="restore">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" class="btn btn--outline btn--small">Restore</button>
                                        </form>
                                        <?php if (is_super_admin()): ?>
                                            <form method="post" style="display:inline-block;margin-left:4px;">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                                <button type="submit" class="btn btn--danger btn--small" data-confirm="Permanently delete this record?">
                                                    Delete
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
