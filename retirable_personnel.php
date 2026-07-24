<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/config.php';

$pdo = get_db();
$canManage = is_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($canManage && ($_POST['action'] ?? '') === 'retire') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare('UPDATE personnel SET is_retired = 1 WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$id]);
        }
    }
    header('Location: retirable_personnel.php');
    exit;
}

$positionFilter = trim($_GET['position'] ?? '');
$search = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'name';
if (!in_array($sort, ['name', 'date'], true)) {
    $sort = 'name';
}

$params = [];
$where = [
    'date_of_birth IS NOT NULL',
    'date_of_birth <= DATE_SUB(CURDATE(), INTERVAL 60 YEAR)',
    'is_retired = 0',
    'deleted_at IS NULL',
];

if ($positionFilter !== '') {
    $where[] = 'position = ?';
    $params[] = $positionFilter;
}

if ($search !== '') {
    $where[] = '(first_name LIKE ? OR last_name LIKE ? OR position LIKE ?)';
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

$posStmt = $pdo->query("SELECT DISTINCT position FROM personnel WHERE date_of_birth IS NOT NULL AND date_of_birth <= DATE_SUB(CURDATE(), INTERVAL 60 YEAR) AND is_retired = 0 AND deleted_at IS NULL ORDER BY position");
$positions = $posStmt->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Retirement-Eligible Personnel';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Retirement-Eligible Personnel</div>
            </div>
        </div>

        <section class="card">
            <div class="card__header">
                <div>
                    <div class="card__title">Directory</div>
                    <div class="card__meta"></div>
                </div>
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
                            <th>Birthdate</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="4" class="muted">No retirement-eligible personnel found.</td>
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
                                    <td><?php echo htmlspecialchars($p['date_of_birth'] ? date('M d, Y', strtotime($p['date_of_birth'])) : ''); ?></td>
                                    <td class="text-right">
                                        <a href="personnel_view.php?id=<?php echo (int)$p['id']; ?>" class="btn btn--outline btn--small">View</a>
                                        <?php if ($canManage): ?>
                                            <form method="post" style="display:inline-block;margin-left:4px;">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="action" value="retire">
                                                <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                                                <button type="submit" class="btn btn--danger btn--small" data-confirm="Mark this personnel as retired?">
                                                    Retire
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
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
