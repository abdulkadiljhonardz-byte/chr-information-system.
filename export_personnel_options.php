<?php
require_once __DIR__ . '/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/config.php';

$page_title = 'Export Personnel';
$options = [
    'all' => 'All Personnel',
    'teaching' => 'Teaching Personnel',
    'non_teaching' => 'Non-Teaching Personnel',
    'related_teaching' => 'Related Teaching Personnel',
];
$formats = [
    'excel' => 'Excel-Ready Report',
    'print' => 'Printable Report',
    'csv' => 'Raw CSV',
];

include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">Export Personnel</div>
                <div class="main__subtitle">Generate raw data, spreadsheet-ready reports, or printable personnel exports.</div>
            </div>
        </div>

        <section class="card" style="padding:0;border:none;overflow:hidden;box-shadow:0 12px 40px rgba(15,23,42,0.08);">
            <div style="background:linear-gradient(135deg,#0ea5e9 0%,#2563eb 45%,#111827 100%);padding:22px 24px;color:#f8fafc;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                <div>
                    <div style="font-weight:800;font-size:18px;letter-spacing:0.2px;">Ready to export?</div>
                    <div style="opacity:0.92;">Pick a personnel group, choose the output style, and generate a cleaner export in one step.</div>
                </div>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <span style="background:rgba(255,255,255,0.18);padding:8px 12px;border-radius:999px;font-weight:700;">Excel</span>
                    <span style="background:rgba(255,255,255,0.18);padding:8px 12px;border-radius:999px;font-weight:700;">Print</span>
                    <span style="background:rgba(255,255,255,0.18);padding:8px 12px;border-radius:999px;font-weight:700;">Audit Logged</span>
                </div>
            </div>
            <div style="padding:22px;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px;align-items:start;">
                <div style="background:#0b172a08;border:1px solid #e5e7eb;border-radius:14px;padding:18px;display:grid;gap:12px;">
                    <div>
                        <div style="font-weight:800;font-size:18px;color:#0f172a;">Generate Export</div>
                        <div style="color:#6b7280;">Choose the personnel group and output format that fits your review or submission workflow.</div>
                    </div>
                    <form method="get" action="export_personnel.php" style="display:grid;gap:12px;">
                        <label for="export-type" class="form__label" style="font-weight:600;color:#111827;">Group to export</label>
                        <select id="export-type" name="type" class="form__input" style="height:44px;">
                            <?php foreach ($options as $value => $label): ?>
                                <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="export-format" class="form__label" style="font-weight:600;color:#111827;">Output format</label>
                        <select id="export-format" name="format" class="form__input" style="height:44px;">
                            <?php foreach ($formats as $value => $label): ?>
                                <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn--primary" style="height:44px;font-weight:700;">Generate Export</button>
                    </form>
                </div>
                <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:14px;padding:18px;display:grid;gap:12px;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:36px;height:36px;border-radius:50%;background:#e0f2fe;color:#0ea5e9;display:flex;align-items:center;justify-content:center;font-weight:800;">i</div>
                        <div>
                            <div style="font-weight:800;font-size:16px;color:#0f172a;">Output guide</div>
                            <div style="color:#6b7280;">Use the format that matches the task.</div>
                        </div>
                    </div>
                    <ul style="margin:0;padding-left:18px;display:grid;gap:6px;color:#111827;">
                        <li><strong>Excel-Ready Report</strong> groups personnel by organizational unit with summary cards and a formatted table.</li>
                        <li><strong>Printable Report</strong> opens a clean report view for printing or saving as PDF.</li>
                        <li><strong>Raw CSV</strong> keeps the export machine-readable for spreadsheets and data processing.</li>
                        <li><strong>All Personnel</strong> includes every active record, while the other groups export only their matching classification.</li>
                    </ul>
                    <div style="display:flex;gap:8px;align-items:center;color:#0ea5e9;font-weight:700;">
                        <span style="width:10px;height:10px;border-radius:50%;background:#22c55e;"></span>
                        <span>Personnel export service is online</span>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
