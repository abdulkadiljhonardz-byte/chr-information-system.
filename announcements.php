<?php
require_once __DIR__ . '/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();
$uploadDir = __DIR__ . '/uploads/announcements';
$uploadWebPath = 'uploads/announcements';
$error = null;
$status = $_GET['status'] ?? '';
$statusMessage = null;

if ($status === 'created') {
    $statusMessage = 'Announcement saved successfully.';
} elseif ($status === 'updated') {
    $statusMessage = 'Announcement updated successfully.';
} elseif ($status === 'deleted') {
    $statusMessage = 'Announcement deleted successfully.';
}

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $imagePath = null;
        if (!empty($_FILES['image']['name'])) {
            $check = validate_upload(
                $_FILES['image'],
                ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                5 * 1024 * 1024
            );
            if ($check['ok']) {
                $fileName = 'announcement_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $check['ext'];
                $destPath = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $destPath)) {
                    $imagePath = $uploadWebPath . '/' . $fileName;
                } else {
                    $error = 'Failed to upload image.';
                }
            } else {
                $error = $check['error'];
            }
        }
        if ($title !== '' && $body !== '' && $error === null) {
            $stmt = $pdo->prepare('INSERT INTO announcements (title, body, image_path) VALUES (?, ?, ?)');
            $stmt->execute([$title, $body, $imagePath]);
            header('Location: announcements.php?status=created');
            exit;
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $imagePath = null;
        if (!empty($_FILES['image']['name'])) {
            $check = validate_upload(
                $_FILES['image'],
                ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                5 * 1024 * 1024
            );
            if ($check['ok']) {
                $fileName = 'announcement_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $check['ext'];
                $destPath = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $destPath)) {
                    $imagePath = $uploadWebPath . '/' . $fileName;
                } else {
                    $error = 'Failed to upload image.';
                }
            } else {
                $error = $check['error'];
            }
        }
        if ($id && $title !== '' && $body !== '' && $error === null) {
            if ($imagePath) {
                $stmt = $pdo->prepare('UPDATE announcements SET title = ?, body = ?, image_path = ? WHERE id = ?');
                $stmt->execute([$title, $body, $imagePath, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE announcements SET title = ?, body = ? WHERE id = ?');
                $stmt->execute([$title, $body, $id]);
            }
            header('Location: announcements.php?status=updated');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM announcements WHERE id = ?');
            $stmt->execute([$id]);
            header('Location: announcements.php?status=deleted');
            exit;
        }
    }
}

$announcements = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC')->fetchAll();

$page_title = 'Announcements';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Announcements</div>
                <div class="main__subtitle">Manage internal HR announcements.</div>
            </div>
        </div>

        <section class="card">
            <?php if ($statusMessage): ?>
                <div class="alert"><?php echo htmlspecialchars($statusMessage); ?></div>
            <?php endif; ?>
            <div class="card__header">
                <div class="card__title">Create Announcement</div>
                <button type="button" class="btn btn--outline btn--small" data-open-modal="#create-announcement-modal">
                    Create Announcement
                </button>
            </div>
            <?php if ($error): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
        </section>

        <section class="card" style="margin-top:16px;">
            <div class="card__header">
                <div class="card__title">Existing Announcements</div>
            </div>
            <?php if (!$announcements): ?>
                <p class="muted">No announcements yet.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($announcements as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['title']); ?></td>
                                    <td><?php echo htmlspecialchars(date('M d, Y', strtotime($a['created_at']))); ?></td>
                                    <td>
                                        <form method="post" style="display:inline-block;margin-right:6px;">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>">
                                            <button type="submit" class="btn btn--danger btn--small" data-confirm="Delete this announcement?">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <div class="modal" id="create-announcement-modal">
            <div class="modal__content">
                <div class="modal__header">
                    <div class="modal__title">Create Announcement</div>
                    <button class="btn btn--outline btn--small" data-close-modal>Close</button>
                </div>
                <div class="modal__body">
                    <form method="post" class="form-grid" enctype="multipart/form-data">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="create">
                        <div class="field field--full">
                            <label for="title">Title</label>
                            <input id="title" name="title" type="text" data-no-uppercase="1" required>
                        </div>
                        <div class="field field--full">
                            <label for="body">Body</label>
                            <textarea id="body" name="body" rows="3" data-no-uppercase="1" required></textarea>
                        </div>
                        <div class="field field--full">
                            <label for="image">Photo (optional)</label>
                            <input id="image" name="image" type="file" accept="image/*">
                        </div>
                        <div class="modal__footer field--full">
                            <button type="button" class="btn btn--outline btn--small" data-close-modal>Cancel</button>
                            <button type="submit" class="btn btn--small">Publish</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
