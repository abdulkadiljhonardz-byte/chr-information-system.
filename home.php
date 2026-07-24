<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';

$pdo = get_db();

// Fetch hero content (single row).
$heroStmt = $pdo->query('SELECT * FROM hero_content ORDER BY id ASC LIMIT 1');
$hero = $heroStmt->fetch();

if (!$hero) {
    $hero = [
        'title' => 'Human Resource Management Information System',
        'subtitle' => 'Centralized view of personnel, announcements, and guidelines.',
        'image_path' => 'uploads/hero-default.jpg',
    ];
}

// Fetch announcements and guidelines.
$announcements = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC')->fetchAll();
$guidelines = $pdo->query('SELECT * FROM guidelines ORDER BY created_at DESC')->fetchAll();

$page_title = 'Home';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <section class="card hero">
            <div class="hero__media">
                <img class="hero__image" src="<?php echo htmlspecialchars($hero['image_path']); ?>" alt="Hero">
            </div>
            <div class="hero__content">
                <div>
                    <div class="hero__title"><?php echo htmlspecialchars($hero['title']); ?></div>
                    <p class="hero__subtitle"><?php echo htmlspecialchars($hero['subtitle']); ?></p>
                </div>
                <div class="hero__meta">
                    <?php if (is_super_admin()): ?>
                        <div class="hero__actions">
                            <a href="manage_hero.php" class="btn btn--outline btn--small">Edit Hero</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
          
        </section>

        <section class="grid grid--2" style="margin-top:8px;">
            <article class="card" style="position:relative;overflow:hidden;">
                <div class="card__header">
                    <div>
                        <div class="card__title">Announcements</div>
                        <div class="card__meta">Latest notices and updates</div>
                    </div>
                    <?php if (is_super_admin()): ?>
                        <a href="announcements.php" class="btn btn--outline btn--small">Manage</a>
                    <?php endif; ?>
                </div>
                <?php if (!$announcements): ?>
                    <p class="muted">No announcements posted yet.</p>
                <?php else: ?>
                    <ul class="home-list" style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:10px;">
                        <?php foreach ($announcements as $index => $a): ?>
                            <li class="home-list__item" style="padding:10px 10px;border-radius:10px;border:1px solid #e5e7eb;background:<?php echo $index === 0 ? '#eff6ff' : '#f9fafb'; ?>;">
                                <div class="home-list__top" style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                    <div class="home-list__title"><?php echo htmlspecialchars($a['title']); ?></div>
                                    <div class="home-list__date">
                                        <?php echo htmlspecialchars(date('M d, Y', strtotime($a['created_at']))); ?>
                                    </div>
                                </div>
                                <div class="home-list__body">
                                    <?php echo nl2br(htmlspecialchars(mb_strimwidth($a['body'], 0, 140, '…'))); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>

            <article class="card">
                <div class="card__header">
                    <div>
                        <div class="card__title">Guidelines</div>
                        <div class="card__meta"></div>
                    </div>
                    <?php if (is_super_admin()): ?>
                        <a href="guidelines.php" class="btn btn--outline btn--small">Manage</a>
                    <?php endif; ?>
                </div>
                <?php if (!$guidelines): ?>
                    <p class="muted">No guidelines uploaded yet.</p>
                <?php else: ?>
                    <ul class="home-list" style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:8px;">
                        <?php foreach ($guidelines as $g): ?>
                            <li class="home-list__item home-list__item--row" style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;padding:9px 10px;border-radius:10px;border:1px solid #e5e7eb;background:#f9fafb;">
                                <div>
                                    <div class="home-list__title home-list__title--small"><?php echo htmlspecialchars($g['title']); ?></div>
                                    <?php if (!empty($g['description'])): ?>
                                        <div class="home-list__body home-list__body--small">
                                            <?php echo htmlspecialchars(mb_strimwidth($g['description'], 0, 120, '…')); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($g['file_path'])): ?>
                                    <a class="btn btn--outline btn--small" href="<?php echo htmlspecialchars($g['file_path']); ?>" target="_blank">Open</a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        </section>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
