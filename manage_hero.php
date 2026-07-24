<?php
require_once __DIR__ . '/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();
$message = null;

// Ensure uploads directory exists.
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// Fetch current hero.
$heroStmt = $pdo->query('SELECT * FROM hero_content ORDER BY id ASC LIMIT 1');
$hero = $heroStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');

    if ($title === '' || $subtitle === '') {
        $message = 'Please provide both title and subtitle.';
    } else {
        $imagePath = $hero['image_path'] ?? 'uploads/hero-default.jpg';
        $boxImagePath = $hero['box_image_path'] ?? null;

        if (!empty($_FILES['hero_image']['name'])) {
            $check = validate_upload(
                $_FILES['hero_image'],
                ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                5 * 1024 * 1024
            );
            if ($check['ok']) {
                $fileName = 'hero-' . time() . '.' . $check['ext'];
                $target = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['hero_image']['tmp_name'], $target)) {
                    $imagePath = 'uploads/' . $fileName;
                } else {
                    $message = 'Failed to upload image, keeping previous image.';
                }
            } else {
                $message = $check['error'];
            }
        }

        if (!empty($_FILES['hero_box_image']['name'])) {
            $checkBox = validate_upload(
                $_FILES['hero_box_image'],
                ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                5 * 1024 * 1024
            );
            if ($checkBox['ok']) {
                $fileNameBox = 'hero-box-' . time() . '.' . $checkBox['ext'];
                $targetBox = $uploadDir . '/' . $fileNameBox;
                if (move_uploaded_file($_FILES['hero_box_image']['tmp_name'], $targetBox)) {
                    $boxImagePath = 'uploads/' . $fileNameBox;
                } else {
                    $message = $message ?: 'Failed to upload box image, keeping previous box image.';
                }
            } else {
                $message = $message ?: $checkBox['error'];
            }
        }

        if ($hero) {
            $stmt = $pdo->prepare('UPDATE hero_content SET title = ?, subtitle = ?, image_path = ?, box_image_path = ? WHERE id = ?');
            $stmt->execute([$title, $subtitle, $imagePath, $boxImagePath, $hero['id']]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO hero_content (title, subtitle, image_path, box_image_path) VALUES (?,?,?,?)');
            $stmt->execute([$title, $subtitle, $imagePath, $boxImagePath]);
        }

        if (!$message) {
            $message = 'Hero section updated.';
        }

        $heroStmt = $pdo->query('SELECT * FROM hero_content ORDER BY id ASC LIMIT 1');
        $hero = $heroStmt->fetch();
    }
}

if (!$hero) {
    $hero = [
        'title' => 'Human Resource Management Information System',
        'subtitle' => 'Centralized view of personnel, announcements, and guidelines.',
        'image_path' => 'uploads/hero-default.jpg',
        'box_image_path' => null,
    ];
}

$page_title = 'Edit Hero';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Edit Hero Section</div>
                <div class="main__subtitle">Update the landing banner content.</div>
            </div>
            <div>
                <a href="home.php" class="btn btn--outline btn--small">Back</a>
            </div>
        </div>
        <section class="card">
            <?php if ($message): ?>
                <div class="alert" style="background:#ecfdf3;border:1px solid #bbf7d0;color:#166534;margin-bottom:12px;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="form-grid">
                <?php echo csrf_input(); ?>
                <div class="field field--full">
                    <label for="title">Title</label>
                    <input id="title" name="title" type="text" value="<?php echo htmlspecialchars($hero['title']); ?>">
                </div>
                <div class="field field--full">
                    <label for="subtitle">Subtitle</label>
                    <textarea id="subtitle" name="subtitle" rows="3"><?php echo htmlspecialchars($hero['subtitle']); ?></textarea>
                </div>
                <div class="field field--full">
                    <label for="hero_image">Hero Image</label>
                    <input id="hero_image" name="hero_image" type="file" accept="image/*">
                    <p class="muted" style="font-size:0.8rem;margin-top:4px;">
                        Recommended size: 2047 × 1178 pixels. Leave blank to keep the current image.
                    </p>
                </div>
                <div class="field field--full">
                    <label for="hero_box_image">Hero Photo Box Image</label>
                    <input id="hero_box_image" name="hero_box_image" type="file" accept="image/*">
                    <p class="muted" style="font-size:0.8rem;margin-top:4px;">
                        Optional separate image for the right-side photo box.
                    </p>
                </div>
                <div class="field field--full">
                    <label>Preview</label>
                    <img src="<?php echo htmlspecialchars($hero['image_path']); ?>" alt="Hero preview" style="border-radius:10px;border:1px solid #e5e7eb;max-height:220px;object-fit:cover;">
                </div>
                <div class="field field--full" style="margin-top:8px;">
                    <button type="submit" class="btn">Save Changes</button>
                </div>
            </form>
        </section>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
