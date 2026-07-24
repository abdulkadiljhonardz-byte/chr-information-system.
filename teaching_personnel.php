<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';

$pdo = get_db();

function classify_position(string $position): array
{
    $p = strtolower(trim($position));

    // Related teaching positions (will be stored as teaching + related_teaching filled).
    $relatedPrefixes = [
        'public school district supervisor',
        'principal',
        'head teacher',
        'education program specialist',
        'senior education program specialist',
        'education program supervisor',
        'nutritionist',
        'guidance counselor',
        'school nurse',
        'school dentist',
        'learning resource center',
    ];

    foreach ($relatedPrefixes as $prefix) {
        if (strpos($p, $prefix) === 0) {
            return [
                'employment_type'  => 'teaching',
                'related_teaching' => $position,
            ];
        }
    }

    // Non-teaching positions.
    $nonTeachingPrefixes = [
        'administrative officer',
        'administrative assistant',
        'administrative aide',
        'disbursing officer',
        'bookkeeper',
        'supply officer',
        'human resource management officer',
        'record officer',
        'accountant',
        'budget officer',
        'cashier',
        'utility worker',
        'security guard',
        'driver',
        'property custodian',
    ];

    foreach ($nonTeachingPrefixes as $prefix) {
        if (strpos($p, $prefix) === 0) {
            return [
                'employment_type'  => 'non_teaching',
                'related_teaching' => null,
            ];
        }
    }

    // Teaching positions (default).
    return [
        'employment_type'  => 'teaching',
        'related_teaching' => null,
    ];
}

$pdo = get_db();
$canManage = is_admin();
$canDelete = is_super_admin();

// Handle create/update for admin/super_admin, delete for super_admin only.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $handled = false;

    if ($canManage && ($action === 'create' || $action === 'update')) {
        $orgUnit = trim($_POST['organizational_unit'] ?? '');
        $itemNumber = trim($_POST['item_number'] ?? '');
        $employeeNumber = trim($_POST['employee_number'] ?? '');
        $first = trim($_POST['first_name'] ?? '');
        $last = trim($_POST['last_name'] ?? '');
        $middle = trim($_POST['middle_name'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $relatedTeaching = trim($_POST['related_teaching'] ?? '');
        $salaryGrade = trim($_POST['salary_grade'] ?? '');
        $authorizedSalary = $_POST['authorized_annual_salary'] ?? '';
        $actualSalary = $_POST['actual_annual_salary'] ?? '';
        $stepNo = trim($_POST['step_no'] ?? '');
        $areaCode = trim($_POST['area_code'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $contact = trim($_POST['contact_number'] ?? '');
        $atmAccount = trim($_POST['atm_account_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $sex = trim($_POST['sex'] ?? '');
        $dateOfBirth = $_POST['date_of_birth'] ?? '';
        $tin = trim($_POST['tin'] ?? '');
        $gsis = trim($_POST['gsis_bp_number'] ?? '');
        $philhealth = trim($_POST['philhealth_number'] ?? '');
        $pagibig = trim($_POST['pagibig_number'] ?? '');
        $dateOriginalAppointment = $_POST['date_original_appointment'] ?? '';
        $dateLastPromotion = $_POST['date_last_promotion'] ?? '';
        $viceOfItem = trim($_POST['vice_of_item'] ?? '');
        $status = $_POST['status'] === 'married' ? 'married' : 'single';
        $civilService = trim($_POST['civil_service_eligibility'] ?? '');
        $comment = trim($_POST['comment_annotation'] ?? '');

        $authorizedSalary = $authorizedSalary !== '' ? (float)$authorizedSalary : null;
        $actualSalary = $actualSalary !== '' ? (float)$actualSalary : null;
        $dateOfBirth = $dateOfBirth !== '' ? $dateOfBirth : null;
        $dateOriginalAppointment = $dateOriginalAppointment !== '' ? $dateOriginalAppointment : null;
        $dateLastPromotion = $dateLastPromotion !== '' ? $dateLastPromotion : null;
        $sex = $sex !== '' ? $sex : null;
        // Some DB schemas require department to be non-null; default to organizational unit or placeholder.
        $departmentValue = $department !== '' ? $department : ($orgUnit !== '' ? $orgUnit : 'N/A');

        $classification = classify_position($position);
        $employmentType = $classification['employment_type'] ?? 'teaching';
        $computedRelated = $classification['related_teaching'];

        $finalRelatedTeaching = $computedRelated !== null
            ? $computedRelated
            : ($relatedTeaching ?: null);

        if ($action === 'create') {
            if ($first !== '' && $last !== '') {
                $dupStmt = $pdo->prepare('
                    SELECT id FROM personnel
                    WHERE first_name = ? AND last_name = ? AND IFNULL(middle_name, "") = ? AND deleted_at IS NULL
                    LIMIT 1
                ');
                $dupStmt->execute([$first, $last, $middle ?: '']);
                if ($dupStmt->fetch()) {
                    header('Location: teaching_personnel.php?status=duplicate');
                    exit;
                }
            }
            $stmt = $pdo->prepare(
                'INSERT INTO personnel (
                        organizational_unit,
                        item_number,
                        employee_number,
                        first_name,
                        last_name,
                        middle_name,
                        employment_type,
                        position,
                        related_teaching,
                        salary_grade,
                        authorized_annual_salary,
                        actual_annual_salary,
                        step_no,
                        area_code,
                        department,
                        contact_number,
                        atm_account_number,
                        email,
                        sex,
                        date_of_birth,
                        tin,
                        gsis_bp_number,
                        philhealth_number,
                        pagibig_number,
                        date_original_appointment,
                        date_last_promotion,
                        vice_of_item,
                        status,
                        civil_service_eligibility,
                        comment_annotation
                    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $orgUnit ?: null,
                $itemNumber ?: null,
                $employeeNumber ?: null,
                $first !== '' ? $first : null,
                $last !== '' ? $last : null,
                $middle ?: null,
                $employmentType,
                $position !== '' ? $position : null,
                $finalRelatedTeaching,
                        $salaryGrade ?: null,
                        $authorizedSalary,
                        $actualSalary,
                        $stepNo ?: null,
                        $areaCode ?: null,
                        $departmentValue,
                        $contact ?: null,
                        $atmAccount ?: null,
                    $email ?: null,
                    $sex,
                    $dateOfBirth,
                    $tin ?: null,
                    $gsis ?: null,
                    $philhealth ?: null,
                    $pagibig ?: null,
                    $dateOriginalAppointment,
                    $dateLastPromotion,
                    $viceOfItem ?: null,
                $status,
                $civilService ?: null,
                $comment ?: null,
            ]);
            $handled = true;
        } else {
            $id = (int)($_POST['id'] ?? 0);
            if ($id) {
                $stmt = $pdo->prepare(
                    'UPDATE personnel SET
                            organizational_unit = ?,
                            item_number = ?,
                            employee_number = ?,
                            first_name = ?,
                            last_name = ?,
                            middle_name = ?,
                            employment_type = ?,
                            position = ?,
                            related_teaching = ?,
                            salary_grade = ?,
                            authorized_annual_salary = ?,
                            actual_annual_salary = ?,
                            step_no = ?,
                            area_code = ?,
                            department = ?,
                            contact_number = ?,
                            atm_account_number = ?,
                            email = ?,
                            sex = ?,
                            date_of_birth = ?,
                            tin = ?,
                            gsis_bp_number = ?,
                            philhealth_number = ?,
                            pagibig_number = ?,
                            date_original_appointment = ?,
                            date_last_promotion = ?,
                            vice_of_item = ?,
                            status = ?,
                            civil_service_eligibility = ?,
                            comment_annotation = ?
                         WHERE id = ? AND employment_type = "teaching" AND deleted_at IS NULL'
                );
                $stmt->execute([
                    $orgUnit ?: null,
                    $itemNumber ?: null,
                    $employeeNumber ?: null,
                    $first !== '' ? $first : null,
                    $last !== '' ? $last : null,
                    $middle ?: null,
                    $employmentType,
                    $position !== '' ? $position : null,
                    $finalRelatedTeaching,
                        $salaryGrade ?: null,
                        $authorizedSalary,
                        $actualSalary,
                        $stepNo ?: null,
                        $areaCode ?: null,
                        $departmentValue,
                        $contact ?: null,
                        $atmAccount ?: null,
                        $email ?: null,
                        $sex,
                        $dateOfBirth,
                        $tin ?: null,
                        $gsis ?: null,
                        $philhealth ?: null,
                        $pagibig ?: null,
                        $dateOriginalAppointment,
                        $dateLastPromotion,
                        $viceOfItem ?: null,
                    $status,
                    $civilService ?: null,
                    $comment ?: null,
                    $id,
                ]);
                $handled = true;
            }
        }
    } elseif ($canDelete && $action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare('UPDATE personnel SET deleted_at = NOW() WHERE id = ? AND employment_type = "teaching" AND deleted_at IS NULL');
            $stmt->execute([$id]);
            log_action($pdo, 'Trash personnel', 'ID ' . $id);
            $handled = true;
        }
    }

    if ($handled && $action === 'create') {
        header('Location: teaching_personnel.php?status=added');
    } elseif ($handled && $action === 'update') {
        header('Location: teaching_personnel.php?status=updated');
    } elseif ($handled && $action === 'delete') {
        header('Location: teaching_personnel.php?status=trashed');
    } else {
        header('Location: teaching_personnel.php');
    }
    exit;
}

// Filter by position + search + sort controls.
$positionFilter = trim($_GET['position'] ?? '');
$search = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'date'; // date = newest first, name = alphabetical
if (!in_array($sort, ['date', 'name'], true)) {
    $sort = 'date';
}

$params = [];
// Only show "pure" teaching personnel here.
// Related teaching positions (those with related_teaching set)
// are listed on related_teaching_personnel.php instead.
$where = [
    'employment_type = "teaching"',
    '(related_teaching IS NULL OR related_teaching = \'\')',
    'is_retired = 0',
    'deleted_at IS NULL',
];

if ($positionFilter !== '') {
    $where[] = 'position = ?';
    $params[] = $positionFilter;
}

if ($search !== '') {
    $where[] = '(first_name LIKE ? OR last_name LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

$sql = 'SELECT * FROM personnel';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

if ($sort === 'name') {
    $sql .= ' ORDER BY last_name ASC, first_name ASC';
} else {
    $sql .= ' ORDER BY created_at DESC';
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Distinct positions for filter options.
$posStmt = $pdo->query("SELECT DISTINCT position FROM personnel WHERE employment_type = 'teaching' AND deleted_at IS NULL ORDER BY position");
$positions = $posStmt->fetchAll(PDO::FETCH_COLUMN);

$status = $_GET['status'] ?? '';
$statusMessage = null;
if ($status === 'added') {
    $statusMessage = 'Successfully added personnel.';
} elseif ($status === 'updated') {
    $statusMessage = 'Successfully updated personnel.';
} elseif ($status === 'duplicate') {
    $statusMessage = 'Duplicate entry: personnel with the same full name already exists.';
} elseif ($status === 'trashed') {
    $statusMessage = 'Personnel moved to Trash (kept for 60 days).';
} elseif ($status === 'missing_fields') {
    $statusMessage = 'Please provide at least full name, position, organizational unit, and date of birth to save.';
}

$page_title = 'Teaching Personnel';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Teaching Personnel</div>
            </div>
        </div>

        <section class="card">
            <?php if ($statusMessage): ?>
                <div class="alert" style="background:#ecfdf5;border:1px solid #bbf7d0;color:#166534;margin-bottom:12px;">
                    <?php echo htmlspecialchars($statusMessage); ?>
                </div>
            <?php endif; ?>
            <div class="card__header">
                <div>
                    <div class="card__title">Directory</div>
                </div>
                <?php if ($canManage): ?>
                    <a href="teaching_personnel_form.php" class="btn btn--outline btn--small">Add Personnel</a>
                <?php endif; ?>
            </div>
            <form method="get" class="filters" style="margin-bottom:10px;">
                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                <div class="filters__search">
                    <select name="position" style="width:40%;border-radius:999px;border:1px solid #d1d5db;padding:7px 10px;font-size:0.85rem;min-width:140px;">
                        <option value="">All Positions</option>
                        <?php foreach ($positions as $pos): ?>
                            <option value="<?php echo htmlspecialchars($pos); ?>" <?php if ($pos === $positionFilter) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($pos); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="search" placeholder="Search by name" value="<?php echo htmlspecialchars($search); ?>" style="flex:1;border-radius:999px;border:1px solid #d1d5db;padding:7px 10px;font-size:0.85rem;margin-left:8px;min-width:150px;">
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
                                <td colspan="<?php echo $canManage ? '3' : '2'; ?>" class="muted">No teaching personnel found.</td>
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
                                                <form method="post" style="display:inline-block;margin-left:4px;">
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
