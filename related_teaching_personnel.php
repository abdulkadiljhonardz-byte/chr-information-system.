<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';

$pdo = get_db();
$canManage = is_admin();
$canDelete = is_super_admin();

// Filters and sorting aligned with teaching personnel layout.
$positionFilter = trim($_GET['position'] ?? '');
$search = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'name'; // name = A–Z, date = newest first
if (!in_array($sort, ['name', 'date'], true)) {
    $sort = 'name';
}

$params = [];
$where = ['employment_type = "teaching"', 'related_teaching IS NOT NULL', "related_teaching <> ''", 'is_retired = 0', 'deleted_at IS NULL'];

if ($positionFilter !== '') {
    $where[] = 'position = ?';
    $params[] = $positionFilter;
}

if ($search !== '') {
    $where[] = '(first_name LIKE ? OR last_name LIKE ? OR related_teaching LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$sql = 'SELECT * FROM personnel WHERE ' . implode(' AND ', $where);

if ($sort === 'date') {
    $sql .= ' ORDER BY created_at DESC';
} else {
    $sql .= ' ORDER BY last_name ASC, first_name ASC';
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Distinct positions for filter options (among related teaching records).
$posStmt = $pdo->query("SELECT DISTINCT position FROM personnel WHERE employment_type = 'teaching' AND related_teaching IS NOT NULL AND related_teaching <> '' AND deleted_at IS NULL ORDER BY position");
$positions = $posStmt->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Related Teaching';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Related Teaching</div>
            </div>
        </div>

        <section class="card">
            <div class="card__header">
                <div>
                    <div class="card__title">Directory</div>
                </div>
                <?php if ($canManage): ?>
                    <a href="teaching_personnel_form.php" class="btn btn--outline btn--small">Add Personnel</a>
                <?php endif; ?>
            </div>
            <form method="get" class="filters" style="margin-bottom:10px;">
                <div class="filters__search">
                    <select name="position" style="width:40%;border-radius:999px;border:1px solid #d1d5db;padding:7px 10px;font-size:0.85rem;min-width:140px;">
                        <option value="">All Positions</option>
                        <?php foreach ($positions as $pos): ?>
                            <option value="<?php echo htmlspecialchars($pos); ?>" <?php if ($pos === $positionFilter) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($pos); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="search" placeholder="Search by name " value="<?php echo htmlspecialchars($search); ?>" style="flex:1;border-radius:999px;border:1px solid #d1d5db;padding:7px 10px;font-size:0.85rem;margin-left:8px;min-width:150px;">
                </div>
                <div class="filters__actions">
                    <button type="button" class="btn btn--outline btn--small sort-toggle">
                        Filter
                    </button>
                    <div class="sort-menu">
                        <button type="button" class="btn btn--outline btn--small sort-option" data-sort="date">
                            Time ↑
                        </button>
                        <button type="button" class="btn btn--outline btn--small sort-option" data-sort="name">
                            Name 
                        </button>
                    </div>
                </div>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Position Title</th>
                            <?php if ($canManage): ?>
                                <th class="text-right">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="<?php echo $canManage ? '3' : '2'; ?>" class="muted">No related teaching records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $p): ?>
                                <tr>
                                    <td>
                                        <?php
                                            $fullName = $p['last_name'] . ', ' . $p['first_name'];
                                            if (!empty($p['middle_name'])) {
                                                $fullName .= ' ' . $p['middle_name'];
                                            }
                                            echo htmlspecialchars($fullName);
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($p['position'] ?? ''); ?></td>
                                    <?php if ($canManage): ?>
                                        <td class="text-right">
                                            <a href="personnel_view.php?id=<?php echo (int)$p['id']; ?>" class="btn btn--outline btn--small">View</a>
                                            <a href="teaching_personnel_form.php?id=<?php echo (int)$p['id']; ?>" class="btn btn--outline btn--small">Edit</a>
                                            <?php if ($canDelete): ?>
                                                <form method="post" action="teaching_personnel.php" style="display:inline-block;margin-left:4px;">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                                                    <button type="submit" class="btn btn--danger btn--small" data-confirm="Move this record to Trash? It will be permanently deleted after 60 days.">
                                                        Trash
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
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
