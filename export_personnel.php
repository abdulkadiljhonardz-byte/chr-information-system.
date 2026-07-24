<?php
require_once __DIR__ . '/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/config.php';

$typeOptions = [
    'all' => 'All Personnel',
    'teaching' => 'Teaching Personnel',
    'non_teaching' => 'Non-Teaching Personnel',
    'related_teaching' => 'Related Teaching Personnel',
];

$formatOptions = [
    'csv' => 'Raw CSV',
    'excel' => 'Excel-Ready Report',
    'print' => 'Printable Report',
];

$type = $_GET['type'] ?? 'all';
$format = $_GET['format'] ?? 'excel';

if (!isset($typeOptions[$type])) {
    $type = 'all';
}

if (!isset($formatOptions[$format])) {
    $format = 'excel';
}

$pdo = get_db();

$where = ['deleted_at IS NULL'];
$filenameSuffix = 'ALL';

if ($type === 'teaching') {
    $where[] = "employment_type = 'teaching' AND (related_teaching IS NULL OR related_teaching = '')";
    $filenameSuffix = 'TEACHING';
} elseif ($type === 'non_teaching') {
    $where[] = "employment_type = 'non_teaching'";
    $filenameSuffix = 'NON_TEACHING';
} elseif ($type === 'related_teaching') {
    $where[] = "employment_type = 'teaching' AND related_teaching IS NOT NULL AND related_teaching <> ''";
    $filenameSuffix = 'RELATED_TEACHING';
}

$sql = 'SELECT * FROM personnel';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY last_name ASC, first_name ASC, organizational_unit ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

log_action($pdo, 'export_personnel', strtoupper($type) . ' ' . strtoupper($format) . ' export generated');

function export_text(?string $value, string $fallback = ''): string
{
    $value = trim((string)$value);
    return $value !== '' ? $value : $fallback;
}

function export_name(array $row): string
{
    $last = trim((string)($row['last_name'] ?? ''));
    $first = trim((string)($row['first_name'] ?? ''));
    $middle = trim((string)($row['middle_name'] ?? ''));

    $parts = [];
    if ($last !== '') {
        $parts[] = $last . ',';
    }
    if ($first !== '') {
        $parts[] = $first;
    }
    if ($middle !== '') {
        $parts[] = $middle;
    }

    return trim(implode(' ', $parts));
}

function export_group_label(array $row): string
{
    $employmentType = (string)($row['employment_type'] ?? '');
    $relatedTeaching = trim((string)($row['related_teaching'] ?? ''));

    if ($employmentType === 'non_teaching') {
        return 'Non-Teaching';
    }

    if ($relatedTeaching !== '') {
        return 'Related Teaching';
    }

    return 'Teaching';
}

function export_unit_label(array $row): string
{
    return export_text($row['organizational_unit'] ?? '', 'Unassigned Unit');
}

function export_date_csv(?string $value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('Y-m-d', $timestamp) : $value;
}

function export_date_sheet(?string $value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('d/m/Y', $timestamp) : $value;
}

function export_html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function export_decimal(?string $value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }

    return number_format((float)$value, 2, '.', ',');
}

function export_asset_url(string $relativePath): string
{
    $relativePath = ltrim($relativePath, '/');
    $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '/export_personnel.php');
    $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    $basePath = $basePath === '' ? '' : $basePath;

    if (!empty($_SERVER['HTTP_HOST'])) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $scheme = $isHttps ? 'https' : 'http';
        return $scheme . '://' . $_SERVER['HTTP_HOST'] . $basePath . '/' . $relativePath;
    }

    return $basePath . '/' . $relativePath;
}

$typeLabel = $typeOptions[$type];
$formatLabel = $formatOptions[$format];
$generatedAtDisplay = date('F j, Y g:i A');
$generatedAtFile = date('Ymd_His');
$exportedBy = trim((string)($_SESSION['username'] ?? $_SESSION['email'] ?? 'CHRMIS User'));
$logoRightUrl = export_asset_url('assets/img/logo-right.png');

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="personnel_' . $filenameSuffix . '_' . $generatedAtFile . '.csv"');

    $out = fopen('php://output', 'w');
    fprintf($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'ORGANIZATIONAL UNIT',
        'EMPLOYEE NUMBER',
        'FULL NAME',
        'POSITION TITLE',
        'EMPLOYMENT GROUP',
        'ITEM NUMBER',
        'SALARY GRADE',
        'AUTHORIZED ANNUAL SALARY',
        'ACTUAL ANNUAL SALARY',
        'STEP INCREMENT',
        'STATION CODE',
        'DEPARTMENT',
        'SEX',
        'DATE OF BIRTH',
        'TIN',
        'GSIS BP NUMBER',
        'PHILHEALTH NUMBER',
        'PAGIBIG NUMBER',
        'DATE OF ORIGINAL APPOINTMENT',
        'DATE OF LAST PROMOTION/APPOINTMENT',
        'CIVIL STATUS',
        'CIVIL SERVICE ELIGIBILITY',
        'COMMENT / ANNOTATION',
    ]);

    foreach ($rows as $row) {
        fputcsv($out, [
            export_unit_label($row),
            export_text($row['employee_number'] ?? ''),
            export_name($row),
            export_text($row['position'] ?? ''),
            export_group_label($row),
            export_text($row['item_number'] ?? ''),
            export_text($row['salary_grade'] ?? ''),
            $row['authorized_annual_salary'] ?? '',
            $row['actual_annual_salary'] ?? '',
            export_text($row['step_no'] ?? ''),
            export_text($row['area_code'] ?? ''),
            export_text($row['department'] ?? ''),
            export_text($row['sex'] ?? ''),
            export_date_csv($row['date_of_birth'] ?? ''),
            export_text($row['tin'] ?? ''),
            export_text($row['gsis_bp_number'] ?? ''),
            export_text($row['philhealth_number'] ?? ''),
            export_text($row['pagibig_number'] ?? ''),
            export_date_csv($row['date_original_appointment'] ?? ''),
            export_date_csv($row['date_last_promotion'] ?? ''),
            export_text($row['status'] ?? ''),
            export_text($row['civil_service_eligibility'] ?? ''),
            export_text($row['comment_annotation'] ?? ''),
        ]);
    }

    fclose($out);
    exit;
}

$isExcel = $format === 'excel';

if ($isExcel) {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="personnel_' . $filenameSuffix . '_' . $generatedAtFile . '.xls"');
} else {
    header('Content-Type: text/html; charset=utf-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo export_html($typeLabel); ?> | <?php echo export_html($formatLabel); ?></title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f4f6;
            color: #111827;
        }

        .sheet-page {
            padding: 16px;
        }

        .sheet-shell {
            max-width: 1600px;
            margin: 0 auto;
        }

        .sheet-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }

        .sheet-toolbar__link,
        .sheet-toolbar__button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .sheet-toolbar__button {
            background: #111827;
            border-color: #111827;
            color: #ffffff;
        }

        .sheet-wrap {
            background: #ffffff;
            border: 1px solid #d1d5db;
            overflow-x: auto;
        }

        .sheet-meta {
            padding: 12px 14px;
            border-bottom: 1px solid #d1d5db;
            background: #f9fafb;
        }

        .sheet-meta__header-table {
            border-collapse: collapse;
            width: auto;
        }

        .sheet-meta__header-table td {
            padding: 0;
            vertical-align: middle;
        }

        .sheet-meta__logo-cell {
            width: 42px;
            padding-right: 10px;
        }

        .sheet-meta__logo {
            display: block;
            width: 32px;
            height: 32px;
        }

        .sheet-meta__copy {
            min-width: 0;
        }

        .sheet-meta__title {
            font-size: 18px;
            font-weight: 700;
        }

        .sheet-meta__subtitle {
            margin-top: 2px;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
        }

        .sheet-meta__text {
            margin-top: 4px;
            font-size: 13px;
            color: #4b5563;
        }

        .sheet-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            white-space: nowrap;
        }

        .sheet-table th,
        .sheet-table td {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            text-align: left;
            vertical-align: middle;
        }

        .sheet-table th {
            background: #4b5563;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
        }

        .sheet-table tbody tr:nth-child(even) {
            background: #f9fafb;
        }

        .sheet-empty {
            padding: 18px 14px;
            font-size: 14px;
            color: #6b7280;
        }

        .sheet-page--excel {
            padding: 0;
            background: #ffffff;
        }

        .sheet-page--excel .sheet-toolbar {
            display: none;
        }

        @media (max-width: 700px) {
            .sheet-page {
                padding: 10px;
            }

            .sheet-toolbar {
                flex-direction: column;
                align-items: stretch;
            }
        }

        @media print {
            @page {
                size: landscape;
                margin: 10mm;
            }

            body {
                background: #ffffff;
            }

            .sheet-page {
                padding: 0;
            }

            .sheet-toolbar {
                display: none;
            }
        }
    </style>
</head>
<body class="sheet-page<?php echo $isExcel ? ' sheet-page--excel' : ''; ?>">
    <div class="sheet-shell">
        <?php if (!$isExcel): ?>
            <div class="sheet-toolbar">
                <a class="sheet-toolbar__link" href="export_personnel_options.php">Back to Export</a>
                <button class="sheet-toolbar__button" type="button" onclick="window.print()">Print or Save as PDF</button>
            </div>
        <?php endif; ?>

        <div class="sheet-wrap">
            <div class="sheet-meta">
                <table class="sheet-meta__header-table" role="presentation">
                    <tr>
                        <?php if ($logoRightUrl !== ''): ?>
                            <td class="sheet-meta__logo-cell">
                                <img
                                    class="sheet-meta__logo"
                                    src="<?php echo export_html($logoRightUrl); ?>"
                                    alt="CHRMIS logo"
                                    width="32"
                                    height="32"
                                >
                            </td>
                        <?php endif; ?>
                        <td class="sheet-meta__copy">
                            <div class="sheet-meta__title">CHRMIS Personnel Export</div>
                            <div class="sheet-meta__subtitle">Schools Division of Sulu</div>
                            <div class="sheet-meta__text">Type: <?php echo export_html($typeLabel); ?> |</div>
                        </td>
                    </tr>
                </table>
            </div>

            <?php if (!$rows): ?>
                <div class="sheet-empty">No personnel records matched the selected export group.</div>
            <?php else: ?>
                <table class="sheet-table">
                    <thead>
                        <tr>
                            <th>Organizational Unit</th>
                            <th>Item Number</th>
                            <th>Employee Number</th>
                            <th>Position Title</th>
                            <th>Salary Grade</th>
                            <th>Authorized Annual Salary</th>
                            <th>Actual Annual Salary</th>
                            <th>Step Increment</th>
                            <th>Station Code</th>
                            <th>Organizational Unit / Department</th>
                            <th>Contact Number</th>
                            <th>ATM Account Number</th>
                            <th>Email</th>
                            <th>Last Name</th>
                            <th>First Name</th>
                            <th>Middle Name</th>
                            <th>Sex</th>
                            <th>Date of Birth</th>
                            <th>TIN</th>
                            <th>GSIS BP Number</th>
                            <th>PhilHealth Number</th>
                            <th>Pag-IBIG Number</th>
                            <th>Date of Original Appointment</th>
                            <th>Date of Last Promotion/Appointment</th>
                            <th>Vice of Item</th>
                            <th>Civil Status</th>
                            <th>Civil Service Eligibility</th>
                            <th>Comment / Annotation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?php echo export_html(export_unit_label($row)); ?></td>
                                <td><?php echo export_html(export_text($row['item_number'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['employee_number'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['position'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['salary_grade'] ?? '')); ?></td>
                                <td><?php echo export_html(export_decimal($row['authorized_annual_salary'] ?? '')); ?></td>
                                <td><?php echo export_html(export_decimal($row['actual_annual_salary'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['step_no'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['area_code'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['department'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['contact_number'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['atm_account_number'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['email'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['last_name'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['first_name'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['middle_name'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['sex'] ?? '')); ?></td>
                                <td><?php echo export_html(export_date_sheet($row['date_of_birth'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['tin'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['gsis_bp_number'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['philhealth_number'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['pagibig_number'] ?? '')); ?></td>
                                <td><?php echo export_html(export_date_sheet($row['date_original_appointment'] ?? '')); ?></td>
                                <td><?php echo export_html(export_date_sheet($row['date_last_promotion'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['vice_of_item'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['status'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['civil_service_eligibility'] ?? '')); ?></td>
                                <td><?php echo export_html(export_text($row['comment_annotation'] ?? '')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
