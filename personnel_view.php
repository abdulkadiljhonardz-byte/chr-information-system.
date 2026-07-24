<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$person = null;
$uploadError = null;

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM personnel WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $person = $stmt->fetch();
}

if (!$person) {
    http_response_code(404);
    echo 'Personnel record not found.';
    exit;
}

// Ensure upload directory exists for personnel documents.
$docsDir = __DIR__ . '/uploads/personnel_docs';
if (!is_dir($docsDir)) {
    mkdir($docsDir, 0775, true);
}

// Handle document upload and delete actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'upload_document') {
        $category = $_POST['category'] ?? 'OTHERS';
        $allowedCategories = ['APPOINTMENT','BIRTH CERTIFICATE','MARRIAGE CERTIFICATE','PDS','OTHERS'];
        if (!in_array($category, $allowedCategories, true)) {
            $category = 'OTHERS';
        }
        if (!empty($_FILES['document']['name'])) {
            $check = validate_upload(
                $_FILES['document'],
                ['pdf'],
                ['application/pdf'],
                10 * 1024 * 1024
            );
            if ($check['ok']) {
                $originalName = $_FILES['document']['name'];
                $fileName = 'personnel-' . $person['id'] . '-' . time() . '.pdf';
                $targetPath = $docsDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['document']['tmp_name'], $targetPath)) {
                    $relativePath = 'uploads/personnel_docs/' . $fileName;
                    $mimeType = 'application/pdf';
                    $stmt = $pdo->prepare('INSERT INTO personnel_documents (personnel_id, category, original_name, file_path, mime_type) VALUES (?,?,?,?,?)');
                    $stmt->execute([$person['id'], $category, $originalName, $relativePath, $mimeType]);
                    header('Location: personnel_view.php?id=' . $person['id']);
                    exit;
                } else {
                    $uploadError = 'Failed to upload file.';
                }
            } else {
                $uploadError = $check['error'];
            }
        } else {
            $uploadError = 'Please choose a PDF file to upload.';
        }
    } elseif ($action === 'delete_document') {
        $docId = (int)($_POST['document_id'] ?? 0);
        if ($docId) {
            $stmt = $pdo->prepare('SELECT file_path FROM personnel_documents WHERE id = ? AND personnel_id = ?');
            $stmt->execute([$docId, $person['id']]);
            $doc = $stmt->fetch();
            if ($doc) {
                $filePath = __DIR__ . '/' . $doc['file_path'];
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
                $del = $pdo->prepare('DELETE FROM personnel_documents WHERE id = ? AND personnel_id = ?');
                $del->execute([$docId, $person['id']]);
            }
        }
        header('Location: personnel_view.php?id=' . $person['id']);
        exit;
    }
}

// Fetch documents for this personnel.
$docsStmt = $pdo->prepare('SELECT * FROM personnel_documents WHERE personnel_id = ? ORDER BY category ASC, uploaded_at DESC');
$docsStmt->execute([$person['id']]);
$documents = $docsStmt->fetchAll(PDO::FETCH_ASSOC);

// Group documents by category for display.
$groupedDocs = [];
foreach ($documents as $doc) {
    $cat = $doc['category'] ?? 'OTHERS';
    if (!isset($groupedDocs[$cat])) {
        $groupedDocs[$cat] = [];
    }
    $groupedDocs[$cat][] = $doc;
}

$page_title = 'Personnel Details';

$backUrl = $person['employment_type'] === 'teaching'
    ? 'teaching_personnel.php'
    : 'non_teaching_personnel.php';
$editUrl = $person['employment_type'] === 'teaching'
    ? 'teaching_personnel_form.php?id=' . (int)$person['id']
    : 'non_teaching_personnel_form.php?id=' . (int)$person['id'];
$displayValue = static function ($value): string {
    if ($value === null) {
        return 'Not provided';
    }
    $str = trim((string)$value);
    return $str === '' ? 'Not provided' : htmlspecialchars($str);
};
$formatMoney = static function ($value): string {
    if ($value === null || $value === '') {
        return 'Not provided';
    }
    return 'PHP ' . number_format((float)$value, 2);
};
$formatDate = static function ($value): string {
    if ($value === null || $value === '') {
        return 'Not provided';
    }
    return htmlspecialchars(date('M d, Y', strtotime((string)$value)));
};
$sexLabel = 'Not provided';
if (($person['sex'] ?? '') === 'M') {
    $sexLabel = 'Male';
} elseif (($person['sex'] ?? '') === 'F') {
    $sexLabel = 'Female';
}

$fullName = trim(($person['last_name'] ?? '') . ', ' . ($person['first_name'] ?? ''));
if (!empty($person['middle_name'])) {
    $fullName .= ' ' . $person['middle_name'];
}
$fullName = trim($fullName, ', ');
$employmentLabel = $person['employment_type'] === 'teaching' ? 'Teaching' : 'Non-Teaching';
$personnelCode = $person['employee_number'] ?: ($person['item_number'] ?: 'Not provided');
$lastPromotionLabel = $formatDate($person['date_last_promotion'] ?? null);
$personInitials = 'HR';
if ($fullName !== '') {
    $initialParts = preg_split('/[^A-Z0-9]+/', strtoupper($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($initialParts) >= 2) {
        $personInitials = substr($initialParts[0], 0, 1) . substr($initialParts[1], 0, 1);
    } elseif (!empty($initialParts[0])) {
        $personInitials = substr($initialParts[0], 0, 2);
    }
}
$documentCount = count($documents);
$documentCategoryCount = count($groupedDocs);
$documentLabels = [
    'APPOINTMENT' => 'Appointment',
    'BIRTH CERTIFICATE' => 'Birth Certificate',
    'MARRIAGE CERTIFICATE' => 'Marriage Certificate',
    'PDS' => 'PDS',
    'OTHERS' => 'Others',
];
$employmentDetails = [
    ['label' => 'Position Title', 'value' => $displayValue($person['position'] ?? null)],
    ['label' => 'Employment Type', 'value' => htmlspecialchars($employmentLabel)],
    ['label' => 'Organizational Unit', 'value' => $displayValue($person['organizational_unit'] ?? null)],
    ['label' => 'Department', 'value' => $displayValue($person['department'] ?? null)],
    ['label' => 'Item Number', 'value' => $displayValue($person['item_number'] ?? null)],
    ['label' => 'Employee Number', 'value' => $displayValue($person['employee_number'] ?? null)],
    ['label' => 'Salary Grade', 'value' => $displayValue($person['salary_grade'] ?? null)],
    ['label' => 'Step Increment', 'value' => $displayValue($person['step_no'] ?? null)],
    ['label' => 'Authorized Annual Salary', 'value' => $formatMoney($person['authorized_annual_salary'] ?? null)],
    ['label' => 'Actual Annual Salary', 'value' => $formatMoney($person['actual_annual_salary'] ?? null)],
    ['label' => 'Station Code', 'value' => $displayValue($person['area_code'] ?? null)],
    ['label' => 'Date of Last Promotion', 'value' => $formatDate($person['date_last_promotion'] ?? null)],
];
$personalDetails = [
    ['label' => 'Civil Status', 'value' => $displayValue($person['status'] ?? null)],
    ['label' => 'Sex', 'value' => htmlspecialchars($sexLabel)],
    ['label' => 'Date of Birth', 'value' => $formatDate($person['date_of_birth'] ?? null)],
    ['label' => 'Date of Original Appointment', 'value' => $formatDate($person['date_original_appointment'] ?? null)],
    ['label' => 'Civil Service Eligibility', 'value' => $displayValue($person['civil_service_eligibility'] ?? null), 'full' => true],
    ['label' => 'Vice of Item', 'value' => $displayValue($person['vice_of_item'] ?? null), 'full' => true],
];
$governmentDetails = [
    ['label' => 'TIN', 'value' => $displayValue($person['tin'] ?? null)],
    ['label' => 'GSIS BP Number', 'value' => $displayValue($person['gsis_bp_number'] ?? null)],
    ['label' => 'PhilHealth Number', 'value' => $displayValue($person['philhealth_number'] ?? null)],
    ['label' => 'Pag-IBIG Number', 'value' => $displayValue($person['pagibig_number'] ?? null)],
    ['label' => 'ATM Account Number', 'value' => $displayValue($person['atm_account_number'] ?? null)],
    ['label' => 'Email', 'value' => $displayValue($person['email'] ?? null)],
    ['label' => 'Contact Number', 'value' => $displayValue($person['contact_number'] ?? null)],
];

include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main personnel-view">
        <section class="personnel-view__hero">
            <div class="personnel-view__hero-main">
                <div class="personnel-view__avatar"><?php echo htmlspecialchars($personInitials); ?></div>
                <div class="personnel-view__hero-copy">
                    <div class="main__title"><?php echo htmlspecialchars($fullName !== '' ? $fullName : 'Unnamed Personnel'); ?></div>
                    <div class="main__subtitle"><?php echo htmlspecialchars($person['position'] ?: 'Position not provided'); ?></div>
                    <div class="personnel-view__highlights">
                        <span class="pill pill--strong"><?php echo htmlspecialchars($employmentLabel); ?></span>
                        <span class="pill"><?php echo $displayValue($person['organizational_unit'] ?? null); ?></span>
                        <span class="pill"><?php echo $displayValue($person['department'] ?? null); ?></span>
                    </div>
                </div>
            </div>
            <div class="personnel-view__actions">
                <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn btn--outline btn--small">Back</a>
                <a href="<?php echo htmlspecialchars($editUrl); ?>" class="btn btn--outline btn--small">Edit</a>
                <button type="button" class="btn btn--small" data-open-modal="#upload-document-modal">
                    Upload Document
                </button>
            </div>
            <div class="personnel-view__stats">
                <div class="personnel-view__stat">
                    <div class="personnel-view__stat-label">Employee / Item</div>
                    <div class="personnel-view__stat-value"><?php echo $displayValue($personnelCode); ?></div>
                </div>
                <div class="personnel-view__stat">
                    <div class="personnel-view__stat-label">Salary Grade</div>
                    <div class="personnel-view__stat-value"><?php echo $displayValue($person['salary_grade'] ?? null); ?></div>
                </div>
                <div class="personnel-view__stat">
                    <div class="personnel-view__stat-label">Civil Status</div>
                    <div class="personnel-view__stat-value"><?php echo $displayValue($person['status'] ?? null); ?></div>
                </div>
                <div class="personnel-view__stat">
                    <div class="personnel-view__stat-label">Last Promotion</div>
                    <div class="personnel-view__stat-value"><?php echo $lastPromotionLabel; ?></div>
                </div>
            </div>
        </section>

        <div class="personnel-view__content">
            <div class="personnel-view__main-column">
                <section class="card personnel-view__section personnel-view__profile-sheet">
                    <div class="card__header personnel-view__sheet-header">
                        <div>
                            <div class="card__title">Personnel Information</div>
                            <div class="card__meta">One continuous view of employment, personal, payroll, and supporting record details.</div>
                        </div>
                    </div>

                    <div class="personnel-view__sheet-groups">
                        <section class="personnel-view__group">
                            <div class="personnel-view__group-header">
                                <div class="personnel-view__group-title">Employment Details</div>
                                <div class="personnel-view__group-meta">Core appointment and assignment information.</div>
                            </div>
                            <div class="grid grid--2 personnel-view__kv-grid">
                                <?php foreach ($employmentDetails as $item): ?>
                                    <div class="personnel-view__kv">
                                        <div class="card__meta"><?php echo htmlspecialchars($item['label']); ?></div>
                                        <div class="personnel-view__value"><?php echo $item['value']; ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="personnel-view__group">
                            <div class="personnel-view__group-header">
                                <div class="personnel-view__group-title">Personal Details</div>
                                <div class="personnel-view__group-meta">Basic personal and career profile fields.</div>
                            </div>
                            <div class="grid grid--2 personnel-view__kv-grid">
                                <?php foreach ($personalDetails as $item): ?>
                                    <div class="personnel-view__kv<?php echo !empty($item['full']) ? ' personnel-view__kv--full' : ''; ?>">
                                        <div class="card__meta"><?php echo htmlspecialchars($item['label']); ?></div>
                                        <div class="personnel-view__value"><?php echo $item['value']; ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="personnel-view__group">
                            <div class="personnel-view__group-header">
                                <div class="personnel-view__group-title">Government and Payroll</div>
                                <div class="personnel-view__group-meta">Payroll, contact, and government reference numbers.</div>
                            </div>
                            <div class="grid grid--2 personnel-view__kv-grid">
                                <?php foreach ($governmentDetails as $item): ?>
                                    <div class="personnel-view__kv">
                                        <div class="card__meta"><?php echo htmlspecialchars($item['label']); ?></div>
                                        <div class="personnel-view__value"><?php echo $item['value']; ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="personnel-view__group">
                            <div class="personnel-view__group-header">
                                <div class="personnel-view__group-title">Comment and Annotation</div>
                                <div class="personnel-view__group-meta">Notes captured for this personnel record.</div>
                            </div>
                            <div class="personnel-view__note personnel-view__note--sheet">
                                <?php echo nl2br($displayValue($person['comment_annotation'] ?? null)); ?>
                            </div>
                        </section>
                    </div>
                </section>
            </div>

            <aside class="personnel-view__side-column">
                <section class="card personnel-view__section personnel-view__docs">
                    <div class="card__header">
                        <div>
                            <div class="card__title">Documentary Files</div>
                            <div class="card__meta">PDF requirements and attachments for this personnel.</div>
                        </div>
                        <button type="button" class="btn btn--outline btn--small" data-open-modal="#upload-document-modal">
                            Upload
                        </button>
                    </div>
                    <div class="personnel-view__doc-summary">
                        <div class="personnel-view__doc-summary-item">
                            <div class="personnel-view__doc-summary-label">Total Files</div>
                            <div class="personnel-view__doc-summary-value"><?php echo (int)$documentCount; ?></div>
                        </div>
                        <div class="personnel-view__doc-summary-item">
                            <div class="personnel-view__doc-summary-label">Categories</div>
                            <div class="personnel-view__doc-summary-value"><?php echo (int)$documentCategoryCount; ?></div>
                        </div>
                    </div>
                    <?php if ($uploadError): ?>
                        <div class="alert alert--error" style="margin-bottom:10px;">
                            <?php echo htmlspecialchars($uploadError); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!$documents): ?>
                        <div class="personnel-view__empty">
                            <div class="personnel-view__empty-title">No documents yet</div>
                            <div class="personnel-view__empty-text">Upload appointment papers, certificates, or PDS files for this personnel.</div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($documentLabels as $catKey => $catLabel): ?>
                            <?php if (empty($groupedDocs[$catKey])) continue; ?>
                            <div class="personnel-view__doc-group">
                                <div class="personnel-view__category">
                                    <span><?php echo htmlspecialchars($catLabel); ?></span>
                                    <span class="personnel-view__category-count"><?php echo count($groupedDocs[$catKey]); ?></span>
                                </div>
                                <div class="personnel-view__doc-list">
                                    <?php foreach ($groupedDocs[$catKey] as $doc): ?>
                                        <div class="personnel-view__doc-card">
                                            <div class="personnel-view__doc-icon">PDF</div>
                                            <div class="personnel-view__doc-copy">
                                                <div class="personnel-view__doc-name"><?php echo htmlspecialchars($doc['original_name']); ?></div>
                                                <div class="personnel-view__doc-date"><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($doc['uploaded_at']))); ?></div>
                                            </div>
                                            <div class="personnel-view__doc-actions">
                                                <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="btn btn--outline btn--small">View</a>
                                                <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" download class="btn btn--outline btn--small">Download</a>
                                                <form method="post">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="action" value="delete_document">
                                                    <input type="hidden" name="document_id" value="<?php echo (int)$doc['id']; ?>">
                                                    <button type="submit" class="btn btn--danger btn--small" data-confirm="Delete this document?">
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </aside>
        </div>

        <div class="modal" id="upload-document-modal">
            <div class="modal__content">
                <div class="modal__header">
                    <div class="modal__title">Upload document</div>
                    <button class="btn btn--outline btn--small" data-close-modal>Close</button>
                </div>
                <div class="modal__body">
                    <form method="post" enctype="multipart/form-data" class="form-grid">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="upload_document">
                        <div class="field field--full">
                            <label for="category">Document Category</label>
                            <select id="category" name="category" required>
                                <option value="APPOINTMENT">APPOINTMENT</option>
                                <option value="BIRTH CERTIFICATE">BIRTH CERTIFICATE</option>
                                <option value="MARRIAGE CERTIFICATE">MARRIAGE CERTIFICATE</option>
                                <option value="PDS">PDS</option>
                                <option value="OTHERS">OTHERS</option>
                            </select>
                        </div>
                        <div class="field field--full">
                            <label for="document">Select PDF file</label>
                            <input id="document" name="document" type="file" accept="application/pdf" required>
                            <p class="muted" style="font-size:0.8rem;margin-top:4px;">Only PDF files are allowed.</p>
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
