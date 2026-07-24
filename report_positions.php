<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();

$totalPersonnel = (int)$pdo->query('SELECT COUNT(*) FROM personnel WHERE deleted_at IS NULL')->fetchColumn();
$distinctPositions = (int)$pdo->query('SELECT COUNT(DISTINCT position) FROM personnel WHERE deleted_at IS NULL')->fetchColumn();

$positionSummary = $pdo->query("
    SELECT COALESCE(NULLIF(position, ''), 'Unspecified') AS position, COUNT(*) AS total
    FROM personnel
    WHERE deleted_at IS NULL
    GROUP BY COALESCE(NULLIF(position, ''), 'Unspecified')
    ORDER BY total DESC, position ASC
")->fetchAll(PDO::FETCH_ASSOC);

$byEmploymentType = $pdo->query("
    SELECT COALESCE(NULLIF(position, ''), 'Unspecified') AS position,
           employment_type,
           COUNT(*) AS total
    FROM personnel
    WHERE deleted_at IS NULL
    GROUP BY COALESCE(NULLIF(position, ''), 'Unspecified'), employment_type
    ORDER BY position ASC, employment_type ASC
")->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Reports';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Reports</div>
            
            </div>
        </div>

     

        <section class="card" style="margin-top:16px;">
            <div class="card__header">
              
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Position</th>
                            <th class="text-right">Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$positionSummary): ?>
                            <tr><td colspan="2" class="muted">No data available.</td></tr>
                        <?php else: ?>
                            <?php foreach ($positionSummary as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['position']); ?></td>
                                    <td class="text-right"><?php echo (int)$row['total']; ?></td>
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
