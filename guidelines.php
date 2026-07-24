<?php
require_once __DIR__ . '/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();
$error = null;
$status = $_GET['status'] ?? '';
$statusMessage = null;

if ($status === 'saved') {
    $statusMessage = 'Guideline saved successfully.';
} elseif ($status === 'deleted') {
    $statusMessage = 'Guideline deleted successfully.';
}

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $filePath = null;

        if (!empty($_FILES['file']['name'])) {
            $check = validate_upload(
                $_FILES['file'],
                ['pdf', 'doc', 'docx'],
                [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ],
                10 * 1024 * 1024
            );
            if ($check['ok']) {
                $fileName = 'guideline-' . time() . '.' . $check['ext'];
                $target = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
                    $filePath = 'uploads/' . $fileName;
                } else {
                    $error = 'Failed to upload file.';
                }
            } else {
                $error = 'Only PDF or Word files are allowed.';
            }
        }

        if ($title !== '' && $error === null) {
            $stmt = $pdo->prepare('INSERT INTO guidelines (title, description, file_path) VALUES (?, ?, ?)');
            $stmt->execute([$title, $description, $filePath]);
            header('Location: guidelines.php?status=saved');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM guidelines WHERE id = ?');
            $stmt->execute([$id]);
            header('Location: guidelines.php?status=deleted');
            exit;
        }
    }
}

$guidelines = $pdo->query('SELECT * FROM guidelines ORDER BY created_at DESC')->fetchAll();

$page_title = 'Guidelines';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Guidelines</div>
                <div class="main__subtitle">Upload and manage reference documents.</div>
            </div>
        </div>

        <section class="card">
            <?php if ($statusMessage): ?>
                <div class="alert"><?php echo htmlspecialchars($statusMessage); ?></div>
            <?php endif; ?>
            <div class="card__header">
                <div class="card__title">Add Guideline</div>
            </div>
            <?php if ($error): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="form-grid">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="create">
                <div class="field field--full">
                    <label for="title">Title</label>
                    <input id="title" name="title" type="text" required>
                </div>
                <div class="field field--full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                <div class="field field--full">
                    <label for="file">File (optional)</label>
                    <input id="file" name="file" type="file" accept=".pdf,.doc,.docx">
                    <p class="muted" style="font-size:0.8rem;margin-top:4px;">Photos are not allowed.</p>
                </div>
                <div class="field field--full">
                    <button type="submit" class="btn">Save Guideline</button>
                </div>
            </form>
        </section>

        <section class="card" style="margin-top:16px;">
            <div class="card__header">
                <div class="card__title">Existing Guidelines</div>
            </div>
            <?php if (!$guidelines): ?>
                <p class="muted">No guidelines yet.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Created</th>
                                <th>File</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($guidelines as $g): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($g['title']); ?></td>
                                    <td><?php echo htmlspecialchars(date('M d, Y', strtotime($g['created_at']))); ?></td>
                                    <td>
                                        <?php if (!empty($g['file_path'])): ?>
                                            <a href="<?php echo htmlspecialchars($g['file_path']); ?>" target="_blank" class="btn btn--outline btn--small">Open</a>
                                        <?php else: ?>
                                            <span class="muted">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="post" style="display:inline-block;">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$g['id']; ?>">
                                            <button type="submit" class="btn btn--danger btn--small" data-confirm="Delete this guideline?">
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
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
