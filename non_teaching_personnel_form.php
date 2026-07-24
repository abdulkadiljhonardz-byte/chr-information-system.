<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$person = null;

// Fixed list of organizational units for selection.
$orgUnits = [
    'DIVISION OFFICE',
    'INADANAN NATIONAL HIGH SCHOOL',
    'JOLO NATIONAL SCHOOL',
    'JOLO SCHOOL OF FISHERIES',
    'KALINGALAN CALUANG NATIONAL HIGH SCHOOL',
    'LAMINUSA NATIONAL HIGH SCHOOL',
    'LAPAK NATIONAL HIGH SCHOOL',
    'LUGUS NATIONAL HIGH SCHOOL',
    'LUUK NATIONAL HIGH SCHOOL',
    'MAIMBUNG NATIONAL HIGH SCHOOL',
    'OMAR NATIONAL HIGH SCHOOL',
    'PANAMAO NATIONAL SCHOOL',
    'PANDAMI NATIONAL HIGH SCHOOL',
    'PANGLIMA ESTINO NATIONAL HIGH SCHOOL',
    'PANGLIMA TAHIL NATIONAL HIGH SCHOOL',
    'PANGUTARAN NATIONAL HIGH SCHOOL',
    'PARANG NATIONAL HIGH SCHOOL',
    'PATA NATIONAL HIGH SCHOOL',
    'PATIKUL NATIONAL HIGH SCHOOL',
    'SIBAUD NATIONAL HIGH SCHOOL',
    'SULU NATIONAL HIGH SCHOOL',
    'TALIPAO NATIONAL HIGH SCHOOL',
    'TAPUL NATIONAL HIGH SCHOOL',
    'TONGKIL NATIONAL HIGH SCHOOL',
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM personnel WHERE id = ? AND employment_type = "non_teaching" AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $person = $stmt->fetch();
}

$page_title = $id ? 'Edit Non-Teaching Personnel' : 'Add Non-Teaching Personnel';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title"><?php echo $id ? 'Edit Non-Teaching Personnel' : 'Add Non-Teaching Personnel'; ?></div>
                <div class="main__subtitle">Employment type is fixed to Non-Teaching.</div>
            </div>
            <div>
                <a href="non_teaching_personnel.php" class="btn btn--outline btn--small">Back</a>
            </div>
        </div>

        <section class="card">
            <form method="post" action="non_teaching_personnel.php" class="form-grid">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="<?php echo $id ? 'update' : 'create'; ?>">
                <?php if ($id): ?>
                    <input type="hidden" name="id" value="<?php echo (int)$person['id']; ?>">
                <?php endif; ?>
                <div class="field">
                    <label for="organizational_unit">Organizational Unit</label>
                    <select id="organizational_unit" name="organizational_unit">
                        <option value="">Select organizational unit</option>
                        <?php foreach ($orgUnits as $unit): ?>
                            <option value="<?php echo htmlspecialchars($unit); ?>" <?php if (($person['organizational_unit'] ?? '') === $unit) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($unit); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="item_number">Item Number</label>
                    <input id="item_number" name="item_number" type="text" value="<?php echo htmlspecialchars($person['item_number'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="employee_number">Employee Number</label>
                    <input id="employee_number" name="employee_number" type="text" value="<?php echo htmlspecialchars($person['employee_number'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="position">Position Title</label>
                    <input id="position" name="position" type="text" value="<?php echo htmlspecialchars($person['position'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="salary_grade">Salary Grade</label>
                    <input id="salary_grade" name="salary_grade" type="text" value="<?php echo htmlspecialchars($person['salary_grade'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="authorized_annual_salary">Authorized Annual Salary</label>
                    <input id="authorized_annual_salary" name="authorized_annual_salary" type="number" step="0.01" value="<?php echo htmlspecialchars($person['authorized_annual_salary'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="actual_annual_salary">Actual Annual Salary</label>
                    <input id="actual_annual_salary" name="actual_annual_salary" type="number" step="0.01" value="<?php echo htmlspecialchars($person['actual_annual_salary'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="step_no">Step Increment</label>
                    <input id="step_no" name="step_no" type="text" value="<?php echo htmlspecialchars($person['step_no'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="area_code">Station Code</label>
                    <input id="area_code" name="area_code" type="text" value="<?php echo htmlspecialchars($person['area_code'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="department">Organizational Unit / Department</label>
                    <input id="department" name="department" type="text" value="<?php echo htmlspecialchars($person['department'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="contact_number">Contact Number</label>
                    <input id="contact_number" name="contact_number" type="text" value="<?php echo htmlspecialchars($person['contact_number'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="atm_account_number">ATM Account Number</label>
                    <input id="atm_account_number" name="atm_account_number" type="text" value="<?php echo htmlspecialchars($person['atm_account_number'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($person['email'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="last_name">Last Name</label>
                    <input id="last_name" name="last_name" type="text" value="<?php echo htmlspecialchars($person['last_name'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="first_name">First Name</label>
                    <input id="first_name" name="first_name" type="text" value="<?php echo htmlspecialchars($person['first_name'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="middle_name">Middle Name</label>
                    <input id="middle_name" name="middle_name" type="text" value="<?php echo htmlspecialchars($person['middle_name'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="sex">Sex</label>
                    <select id="sex" name="sex">
                        <option value="">Select</option>
                        <option value="M" <?php if (($person['sex'] ?? '') === 'M') echo 'selected'; ?>>Male</option>
                        <option value="F" <?php if (($person['sex'] ?? '') === 'F') echo 'selected'; ?>>Female</option>
                    </select>
                </div>
                <div class="field">
                    <label for="date_of_birth">Date of Birth</label>
                    <input id="date_of_birth" name="date_of_birth" type="date" value="<?php echo htmlspecialchars($person['date_of_birth'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="tin">TIN</label>
                    <input id="tin" name="tin" type="text" value="<?php echo htmlspecialchars($person['tin'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="gsis_bp_number">GSIS BP Number</label>
                    <input id="gsis_bp_number" name="gsis_bp_number" type="text" value="<?php echo htmlspecialchars($person['gsis_bp_number'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="philhealth_number">PhilHealth Number</label>
                    <input id="philhealth_number" name="philhealth_number" type="text" value="<?php echo htmlspecialchars($person['philhealth_number'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="pagibig_number">Pag-IBIG Number</label>
                    <input id="pagibig_number" name="pagibig_number" type="text" value="<?php echo htmlspecialchars($person['pagibig_number'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="date_original_appointment">Date of Original Appointment</label>
                    <input id="date_original_appointment" name="date_original_appointment" type="date" value="<?php echo htmlspecialchars($person['date_original_appointment'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="date_last_promotion">Date of Last Promotion/Appointment</label>
                    <input id="date_last_promotion" name="date_last_promotion" type="date" value="<?php echo htmlspecialchars($person['date_last_promotion'] ?? ''); ?>">
                </div>
                <div class="field field--full">
                    <label for="vice_of_item">Vice of Item</label>
                    <input id="vice_of_item" name="vice_of_item" type="text" value="<?php echo htmlspecialchars($person['vice_of_item'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label for="status">Civil Status</label>
                    <select id="status" name="status">
                        <option value="single" <?php if (($person['status'] ?? 'single') === 'single') echo 'selected'; ?>>Single</option>
                        <option value="married" <?php if (($person['status'] ?? '') === 'married') echo 'selected'; ?>>Married</option>
                    </select>
                </div>
                <div class="field">
                    <label for="civil_service_eligibility">Civil Service Eligibility</label>
                    <input id="civil_service_eligibility" name="civil_service_eligibility" type="text" value="<?php echo htmlspecialchars($person['civil_service_eligibility'] ?? ''); ?>">
                </div>
                <div class="field field--full">
                    <label for="comment_annotation">Comment / Annotation</label>
                    <textarea id="comment_annotation" name="comment_annotation" rows="2"><?php echo htmlspecialchars($person['comment_annotation'] ?? ''); ?></textarea>
                </div>
                <div class="field field--full" style="margin-top:6px;">
                    <button type="submit" class="btn"><?php echo $id ? 'Save Changes' : 'Add Personnel'; ?></button>
                </div>
            </form>
        </section>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
