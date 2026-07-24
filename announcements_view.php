<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/config.php';

$pdo = get_db();
$announcements = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Announcements';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Announcements</div>
                <div class="main__subtitle">Full announcement updates.</div>
            </div>
            <?php if (is_super_admin()): ?>
                <a href="announcements.php" class="btn btn--outline btn--small">Manage</a>
            <?php endif; ?>
        </div>

        <?php if (!$announcements): ?>
            <section class="card">
                <p class="muted">No announcements yet.</p>
            </section>
        <?php else: ?>
            <?php foreach ($announcements as $a): ?>
                <section class="card" style="margin-bottom:16px;">
                    <div class="card__header">
                        <div>
                            <div class="card__title"><?php echo htmlspecialchars($a['title'] ?? ''); ?></div>
                            <div class="card__meta">
                                <?php echo htmlspecialchars($a['created_at'] ? date('M d, Y', strtotime($a['created_at'])) : ''); ?>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($a['image_path'])): ?>
                        <div style="margin-bottom:12px;">
                            <img src="<?php echo htmlspecialchars($a['image_path']); ?>" alt="Announcement photo" style="width:100%;max-height:220px;object-fit:contain;border-radius:12px;background:#f3f4f6;">
                        </div>
                    <?php endif; ?>
                    <div style="white-space:pre-wrap;color:#111827;line-height:1.55;">
                        <?php echo htmlspecialchars($a['body'] ?? ''); ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
