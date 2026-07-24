<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/config.php';

$pdo = get_db();

// Fetch simple stats.
$retiredCount = (int)$pdo->query("SELECT COUNT(*) FROM personnel WHERE is_retired = 1 AND deleted_at IS NULL")->fetchColumn();
$retirableCount = (int)$pdo->query("SELECT COUNT(*) FROM personnel WHERE date_of_birth IS NOT NULL AND date_of_birth <= DATE_SUB(CURDATE(), INTERVAL 60 YEAR) AND is_retired = 0 AND deleted_at IS NULL")->fetchColumn();
$activeAgeFilter = "(is_retired = 0 AND deleted_at IS NULL)";
$totalPersonnel = (int)$pdo->query('SELECT COUNT(*) FROM personnel WHERE deleted_at IS NULL')->fetchColumn();
$teachingCount = (int)$pdo->query("SELECT COUNT(*) FROM personnel WHERE employment_type = 'teaching' AND (related_teaching IS NULL OR related_teaching = '') AND {$activeAgeFilter}")->fetchColumn();
$nonTeachingCount = (int)$pdo->query("SELECT COUNT(*) FROM personnel WHERE employment_type = 'non_teaching' AND {$activeAgeFilter}")->fetchColumn();
$relatedTeachingCount = (int)$pdo->query("SELECT COUNT(*) FROM personnel WHERE employment_type = 'teaching' AND related_teaching IS NOT NULL AND related_teaching <> '' AND {$activeAgeFilter}")->fetchColumn();
$activePersonnelCount = $teachingCount + $nonTeachingCount + $relatedTeachingCount;
$newThisMonth = (int)$pdo->query("SELECT COUNT(*) FROM personnel WHERE deleted_at IS NULL AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();
$canViewPersonnelDetails = is_admin();

// Latest 3 personnel records.
$latestStmt = $pdo->query("SELECT id, first_name, last_name, position, employment_type, created_at FROM personnel WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 3");
$latestPersonnel = $latestStmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Dashboard';

// Monthly personnel additions (last 6 months, including current).
$uploadRows = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
           DATE_FORMAT(created_at, '%b %Y') AS label,
           COUNT(*) AS total
    FROM personnel
    WHERE deleted_at IS NULL
    GROUP BY ym
    ORDER BY ym DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// Reverse so oldest month is first for chart.
$uploadRows = array_reverse($uploadRows);
$lastUpdatedLabel = !empty($latestPersonnel[0]['created_at'])
    ? date('M d, Y', strtotime($latestPersonnel[0]['created_at']))
    : date('M d, Y');
$distributionTotal = max($activePersonnelCount, 1);
$teachRatio = ($teachingCount / $distributionTotal) * 100;
$nonTeachRatio = ($nonTeachingCount / $distributionTotal) * 100;
$relatedRatio = ($relatedTeachingCount / $distributionTotal) * 100;
$segments = [
    ['label' => 'Teaching', 'from' => 0, 'to' => $teachRatio, 'color' => '#2563eb', 'percent' => $teachRatio],
    ['label' => 'Related Teaching', 'from' => $teachRatio, 'to' => $teachRatio + $relatedRatio, 'color' => '#10b981', 'percent' => $relatedRatio],
    ['label' => 'Non-Teaching', 'from' => $teachRatio + $relatedRatio, 'to' => 100, 'color' => '#475569', 'percent' => $nonTeachRatio],
];
$kpiCards = [
    ['label' => 'Total Records', 'value' => $totalPersonnel, 'tone' => 'total', 'meta' => 'All active and retired personnel records'],
    ['label' => 'Teaching', 'value' => $teachingCount, 'tone' => 'teaching', 'meta' => $distributionTotal > 0 ? round($teachRatio) . '% of active personnel' : 'No active personnel'],
    ['label' => 'Non-Teaching', 'value' => $nonTeachingCount, 'tone' => 'nonteach', 'meta' => $distributionTotal > 0 ? round($nonTeachRatio) . '% of active personnel' : 'No active personnel'],
    ['label' => 'Related Teaching', 'value' => $relatedTeachingCount, 'tone' => 'related', 'meta' => $distributionTotal > 0 ? round($relatedRatio) . '% of active personnel' : 'No active personnel'],
    ['label' => 'Retirement-Eligible', 'value' => $retirableCount, 'tone' => 'retirable', 'meta' => 'Personnel eligible for retirement review'],
    ['label' => 'Retired', 'value' => $retiredCount, 'tone' => 'retired', 'meta' => 'Records marked as retired'],
];
$quickActions = [
    ['label' => 'Teaching Directory', 'href' => 'teaching_personnel.php', 'meta' => 'Browse classroom personnel'],
    ['label' => 'Non-Teaching Directory', 'href' => 'non_teaching_personnel.php', 'meta' => 'Browse admin and support staff'],
    ['label' => 'Related Teaching', 'href' => 'related_teaching_personnel.php', 'meta' => 'Supervisory and support roles'],
    ['label' => 'Leave History', 'href' => 'leave_history.php', 'meta' => 'Review recorded leave activity'],
];
if (is_admin()) {
    $quickActions[] = ['label' => 'Reports', 'href' => 'report_positions.php', 'meta' => 'View reports and summaries'];
    array_unshift(
        $quickActions,
        ['label' => 'Add Teaching Personnel', 'href' => 'teaching_personnel_form.php', 'meta' => 'Create a new teaching record'],
        ['label' => 'Add Non-Teaching Personnel', 'href' => 'non_teaching_personnel_form.php', 'meta' => 'Create a new non-teaching record']
    );
}
if (is_super_admin()) {
    $quickActions[] = ['label' => 'Export Records', 'href' => 'export_personnel_options.php', 'meta' => 'Download CSV export options'];
}
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main dashboard">
        <section class="dashboard__hero">
            <div class="dashboard__hero-copy">
                <div class="dashboard__eyebrow">Operations Overview</div>
                <div class="main__title">Dashboard</div>
                <div class="main__subtitle">Real-time summary of personnel records, staffing mix, and recent activity.</div>
                <div class="dashboard__hero-meta">
                    <span class="dashboard__hero-pill">Last updated: <?php echo htmlspecialchars($lastUpdatedLabel); ?></span>
                    <span class="dashboard__hero-pill">Active personnel: <?php echo (int)$activePersonnelCount; ?></span>
                    <span class="dashboard__hero-pill">Added this month: <?php echo (int)$newThisMonth; ?></span>
                </div>
            </div>
            <div class="dashboard__hero-actions">
                <a href="teaching_personnel.php" class="btn btn--outline btn--small">View Personnel</a>
                <?php if (is_super_admin()): ?>
                    <a href="export_personnel_options.php" class="btn btn--outline btn--small">Export Records</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="dashboard__kpis">
            <?php foreach ($kpiCards as $card): ?>
                <article class="card dashboard__kpi dashboard__kpi--<?php echo htmlspecialchars($card['tone']); ?>">
                    <div class="dashboard__kpi-label"><?php echo htmlspecialchars($card['label']); ?></div>
                    <div class="dashboard__kpi-value"><?php echo (int)$card['value']; ?></div>
                    <div class="dashboard__kpi-meta"><?php echo htmlspecialchars($card['meta']); ?></div>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="dashboard__analytics">
            <article class="card dashboard__panel dashboard__panel--distribution">
                <div class="card__header">
                    <div>
                        <div class="card__title">Personnel Distribution</div>
                        <div class="card__meta">Breakdown of active teaching, non-teaching, and related teaching personnel.</div>
                    </div>
                </div>
                <div class="dashboard__distribution">
                    <div class="dashboard__distribution-chart">
                        <div class="donut-chart"
                             data-segments="<?php echo htmlspecialchars(json_encode($segments), ENT_QUOTES, 'UTF-8'); ?>"
                             style="width:220px;height:220px;border-radius:50%;background:
                                conic-gradient(
                                    #2563eb 0 <?php echo $teachRatio; ?>%,
                                    #10b981 <?php echo $teachRatio; ?>% <?php echo $teachRatio + $relatedRatio; ?>%,
                                    #475569 <?php echo $teachRatio + $relatedRatio; ?>% 100%
                                );">
                        </div>
                    </div>
                    <div class="dashboard__distribution-list">
                        <div class="dashboard__distribution-item">
                            <span class="dashboard__distribution-dot dashboard__distribution-dot--teaching"></span>
                            <div class="dashboard__distribution-copy">
                                <div class="dashboard__distribution-name">Teaching</div>
                                <div class="dashboard__distribution-meta"><?php echo $distributionTotal > 0 ? round($teachRatio) . '% of active personnel' : 'No active personnel'; ?></div>
                            </div>
                            <div class="dashboard__distribution-value"><?php echo (int)$teachingCount; ?></div>
                        </div>
                        <div class="dashboard__distribution-item">
                            <span class="dashboard__distribution-dot dashboard__distribution-dot--related"></span>
                            <div class="dashboard__distribution-copy">
                                <div class="dashboard__distribution-name">Related Teaching</div>
                                <div class="dashboard__distribution-meta"><?php echo $distributionTotal > 0 ? round($relatedRatio) . '% of active personnel' : 'No active personnel'; ?></div>
                            </div>
                            <div class="dashboard__distribution-value"><?php echo (int)$relatedTeachingCount; ?></div>
                        </div>
                        <div class="dashboard__distribution-item">
                            <span class="dashboard__distribution-dot dashboard__distribution-dot--nonteach"></span>
                            <div class="dashboard__distribution-copy">
                                <div class="dashboard__distribution-name">Non-Teaching</div>
                                <div class="dashboard__distribution-meta"><?php echo $distributionTotal > 0 ? round($nonTeachRatio) . '% of active personnel' : 'No active personnel'; ?></div>
                            </div>
                            <div class="dashboard__distribution-value"><?php echo (int)$nonTeachingCount; ?></div>
                        </div>
                    </div>
                </div>
            </article>

            <article class="card dashboard__panel dashboard__panel--chart">
                <div class="card__header">
                    <div>
                        <div class="card__title">Personnel Added by Month</div>
                        <div class="card__meta">New personnel records encoded in the last six months.</div>
                    </div>
                </div>
                <?php if (!$uploadRows): ?>
                    <p class="muted">No personnel records recorded yet.</p>
                <?php else: ?>
                    <?php
                    $labels = [];
                    $values = [];
                    foreach ($uploadRows as $row) {
                        $labels[] = $row['label'];
                        $values[] = (int)$row['total'];
                    }
                    ?>
                    <div id="personnel-monthly-chart"
                         data-labels="<?php echo htmlspecialchars(json_encode($labels), ENT_QUOTES, 'UTF-8'); ?>"
                         data-values="<?php echo htmlspecialchars(json_encode($values), ENT_QUOTES, 'UTF-8'); ?>"
                         class="dashboard__chart"></div>
                <?php endif; ?>
            </article>
        </section>

        <section class="dashboard__bottom">
            <article class="card dashboard__panel dashboard__panel--latest">
                <div class="card__header">
                    <div>
                        <div class="card__title">Recent Personnel Activity</div>
                        <div class="card__meta">Most recently added personnel records.</div>
                    </div>
                </div>
                <?php if (!$latestPersonnel): ?>
                    <p class="muted">No recent personnel records available.</p>
                <?php else: ?>
                    <div class="dashboard__latest-list">
                        <?php foreach ($latestPersonnel as $p): ?>
                            <?php
                                $itemName = trim(($p['last_name'] ?? '') . ', ' . ($p['first_name'] ?? ''), ', ');
                                $itemType = $p['employment_type'] === 'teaching' ? 'Teaching' : 'Non-Teaching';
                                $itemInitials = strtoupper(substr((string)($p['last_name'] ?? 'P'), 0, 1) . substr((string)($p['first_name'] ?? ''), 0, 1));
                            ?>
                            <<?php echo $canViewPersonnelDetails ? 'a href="personnel_view.php?id=' . (int)$p['id'] . '"' : 'div'; ?> class="dashboard__latest-item">
                                <div class="dashboard__latest-avatar"><?php echo htmlspecialchars($itemInitials !== '' ? $itemInitials : 'PR'); ?></div>
                                <div class="dashboard__latest-copy">
                                    <div class="dashboard__latest-name"><?php echo htmlspecialchars($itemName !== '' ? $itemName : 'Unnamed Personnel'); ?></div>
                                    <div class="dashboard__latest-position"><?php echo htmlspecialchars($p['position'] ?? 'Position not provided'); ?></div>
                                </div>
                                <div class="dashboard__latest-side">
                                    <span class="dashboard__latest-type"><?php echo htmlspecialchars($itemType); ?></span>
                                    <span class="dashboard__latest-date"><?php echo htmlspecialchars($p['created_at'] ? date('M d, Y', strtotime($p['created_at'])) : ''); ?></span>
                                </div>
                            </<?php echo $canViewPersonnelDetails ? 'a' : 'div'; ?>>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>

            <article class="card dashboard__panel dashboard__panel--actions">
                <div class="card__header">
                    <div>
                        <div class="card__title">Quick Actions</div>
                        <div class="card__meta">Shortcuts to the most-used staffing modules.</div>
                    </div>
                </div>
                <div class="dashboard__action-list">
                    <?php foreach ($quickActions as $action): ?>
                        <a href="<?php echo htmlspecialchars($action['href']); ?>" class="dashboard__action-item">
                            <div class="dashboard__action-title"><?php echo htmlspecialchars($action['label']); ?></div>
                            <div class="dashboard__action-meta"><?php echo htmlspecialchars($action['meta']); ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="dashboard__insight">
                    <div class="dashboard__insight-title">Staffing Insight</div>
                    <div class="dashboard__insight-text">
                        <?php if ($retirableCount > 0): ?>
                            <?php echo (int)$retirableCount; ?> personnel are retirement-eligible and may require succession planning.
                        <?php else: ?>
                            No immediate retirement alerts at the moment.
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        </section>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
