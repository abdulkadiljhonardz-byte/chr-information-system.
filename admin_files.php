<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();
$uploadDir = __DIR__ . '/uploads/admin_files';
$uploadWebPath = 'uploads/admin_files';
$error = null;
$success = null;

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $category = trim($_POST['category'] ?? '');
    if ($category === '') {
        $error = 'Category is required.';
    } elseif (empty($_FILES['file']['name'])) {
        $error = 'Please choose a file to upload.';
    } else {
        $check = validate_upload(
            $_FILES['file'],
            ['xls', 'xlsx', 'doc', 'docx'],
            [
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ],
            10 * 1024 * 1024
        );
        if ($check['ok']) {
            $fileName = 'admin_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $check['ext'];
            $destPath = $uploadDir . '/' . $fileName;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $destPath)) {
                $stmt = $pdo->prepare('INSERT INTO admin_files (category, original_name, file_path, uploaded_by) VALUES (?,?,?,?)');
                $stmt->execute([
                    $category,
                    $_FILES['file']['name'],
                    $uploadWebPath . '/' . $fileName,
                    (int)($_SESSION['user_id'] ?? 0),
                ]);
                $success = 'File uploaded.';
                log_action($pdo, 'admin_file_upload', 'Uploaded admin file: ' . $_FILES['file']['name']);
            } else {
                $error = 'Upload failed. Please try again.';
            }
        } else {
            $error = $check['error'];
        }
    }
}

$rows = $pdo->query('
    SELECT af.id, af.category, af.original_name, af.file_path, af.created_at, u.username
    FROM admin_files af
    LEFT JOIN users u ON u.id = af.uploaded_by
    ORDER BY af.category ASC, af.created_at DESC
')->fetchAll(PDO::FETCH_ASSOC);

$grouped = [];
foreach ($rows as $row) {
    $key = $row['category'] ?? 'Uncategorized';
    if (!isset($grouped[$key])) {
        $grouped[$key] = [];
    }
    $grouped[$key][] = $row;
}

$page_title = 'Admin Files';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Form</div>
            </div>
        </div>

        <section class="card admin-files-card">
            <div class="card__header">
                <div>
                    <div class="card__title">Upload Form</div>
                    <div class="card__meta">Excel or Word files only</div>
                </div>
                <button type="button" class="btn btn--outline btn--small" data-open-modal="#admin-file-upload-modal">
                    Upload
                </button>
            </div>
            <?php if ($error): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($error); ?></div>
            <?php elseif ($success): ?>
                <div class="alert" style="background:#ecfdf5;border:1px solid #bbf7d0;color:#166534;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card admin-files-card" style="margin-top:16px;">
            <div class="card__header">
                <div>
                    <div class="card__title">Files by Category</div>
                    <div class="card__meta">Grouped list with direct downloads</div>
                </div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="text" class="admin-files-search" placeholder="Search files" data-filter-table="admin-files-table">
                    <div class="admin-files-filter">
                        <button type="button" class="btn btn--outline btn--small" data-filter-toggle>
                            Filter
                        </button>
                        <div class="admin-files-filter__menu">
                            <button type="button" class="btn btn--outline btn--small" data-filter-sort="name">Name</button>
                            <button type="button" class="btn btn--outline btn--small" data-filter-sort="date">Time</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php if (!$grouped): ?>
                <p class="muted">No files uploaded yet.</p>
            <?php else: ?>
                <?php foreach ($grouped as $category => $items): ?>
                    <div class="admin-files-group">
                        <div class="admin-files-group__title"><?php echo htmlspecialchars($category); ?></div>
                        <div class="table-wrapper">
                            <table class="admin-files-table">
                                <thead>
                                    <tr>
                                        <th>File</th>
                                        <th>Uploaded By</th>
                                        <th>Date</th>
                                        <th>Download</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['original_name']); ?></td>
                                            <td><?php echo htmlspecialchars($item['username'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($item['created_at'] ? date('M d, Y', strtotime($item['created_at'])) : ''); ?></td>
                                            <td>
                                                <a href="<?php echo htmlspecialchars($item['file_path']); ?>" class="btn btn--outline btn--small" download>Download</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
        <div class="modal" id="admin-file-upload-modal">
            <div class="modal__content">
                <div class="modal__header">
                    <div class="modal__title">Upload file</div>
                    <button class="btn btn--outline btn--small" data-close-modal>Close</button>
                </div>
                <div class="modal__body">
                    <form method="post" enctype="multipart/form-data" class="form-grid">
                        <?php echo csrf_input(); ?>
                        <div class="field field--full">
                            <label for="category">Category</label>
                            <input id="category" name="category" type="text" placeholder="Type category" data-required>
                        </div>
                        <div class="field field--full">
                            <label for="file">File (Excel/Word)</label>
                            <input id="file" name="file" type="file" accept=".xls,.xlsx,.doc,.docx" data-required>
                        </div>
                        <div class="modal__footer field--full">
                            <button type="button" class="btn btn--outline btn--small" data-close-modal>Cancel</button>
                            <button type="submit" class="btn btn--small">Upload</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
