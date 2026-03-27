<?php
session_start(); // optional, but good practice
require_once "dbconfig.php";
require_once "test.php";   // provides decryptEmail()

/* DELETE RECORD – unchanged */
if (isset($_GET['delete'])) {
    $email = mysqli_real_escape_string($conn, $_GET['delete']);
    mysqli_query($conn, "DELETE FROM personal_detail WHERE email='$email'");
    mysqli_query($conn, "DELETE FROM admission_info WHERE email='$email'");
    mysqli_query($conn, "DELETE FROM other_information WHERE email='$email'");
    mysqli_query($conn, "DELETE FROM education_details WHERE email='$email'");
    mysqli_query($conn, "DELETE FROM registered_user WHERE email='$email'");
    header("Location: admin.php?deleted=1");
    exit();
}

// ----------------- Fetch the two settings -----------------
$settingResult = mysqli_query($conn, "SELECT value FROM settings WHERE `key` = 'enable_12th_section'");
$enable12th = ($settingResult && mysqli_num_rows($settingResult) > 0) ? (int)mysqli_fetch_assoc($settingResult)['value'] : 0;
$enable12th = ($enable12th == 1); // convert to boolean for checkbox

$resultOutResult = mysqli_query($conn, "SELECT value FROM settings WHERE `key` = 'is_12th_result_out'");
$is12thResultOut = ($resultOutResult && mysqli_num_rows($resultOutResult) > 0) ? (int)mysqli_fetch_assoc($resultOutResult)['value'] : 0;
$is12thResultOut = ($is12thResultOut == 1);
// -----------------------------------------------------------------

/* FETCH COMPLETE DATA – unchanged */
$query = "
SELECT 
    ru.id,
    ru.admission_number,
    ru.is_final_submitted,
    ru.email,
    ru.created_at,
    ru.name AS reg_name,
    ru.mobile AS reg_mobile,
    pd.student_name,
    pd.father_name,
    pd.mobile_no1,
    pd.mobile_no2,
    pd.city,
    pd.state,
    pd.gender,
    ai.degree,
    ai.integrated_course,
    ai.hostel_required,
    ai.native_place,
    ai.transport_required,
    ai.travel_place,
    ed.tenth_obtained, ed.tenth_max, ed.tenth_percentage, ed.marks_card_10th,
    ed.eleventh_obtained, ed.eleventh_max, ed.eleventh_percentage, ed.marks_card_11th,
    ed.twelfth_obtained, ed.twelfth_max, ed.twelfth_percentage, ed.marks_card_12th
FROM registered_user ru
LEFT JOIN personal_detail pd ON CAST(ru.email AS CHAR) = pd.email
LEFT JOIN admission_info ai ON CAST(ru.email AS CHAR) = ai.email
LEFT JOIN education_details ed ON CAST(ru.email AS CHAR) = ed.email
ORDER BY ru.is_final_submitted DESC, ru.created_at DESC
";

$result = mysqli_query($conn, $query);
$total = mysqli_num_rows($result);

// Count statistics
$submitted = 0; $pending = 0;
$temp = mysqli_query($conn, $query);
while ($r = mysqli_fetch_assoc($temp)) {
    if ($r['is_final_submitted'] == 1) $submitted++; else $pending++;
}
mysqli_data_seek($result, 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SSFGC · Admin Dashboard</title>

<!-- DataTables Core -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<!-- Fonts & Icons -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<style>
/* All original CSS remains */
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Poppins', sans-serif;
    background: #f1f5f9;
    color: #1e293b;
    min-height: 100vh;
    font-size: 14px;
}
.admin-topbar {
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 2rem;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 1px 3px rgba(0,0,0,0.07);
    position: sticky;
    top: 0;
    z-index: 100;
}
.topbar-brand {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.brand-icon {
    width: 38px;
    height: 38px;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
}
.topbar-brand h1 {
    font-size: 1.15rem;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.2;
}
.topbar-brand p {
    font-size: 0.7rem;
    color: #64748b;
    font-weight: 400;
}
.topbar-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}
.btn-export {
    background: #2563eb;
    color: white;
    border: none;
    padding: 0.5rem 1.2rem;
    border-radius: 8px;
    font-family: 'Poppins', sans-serif;
    font-size: 0.825rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.4rem;
    transition: background 0.2s;
    text-decoration: none;
}
.btn-export:hover { background: #1d4ed8; }
.admin-main {
    padding: 1.5rem 2rem;
    max-width: 1600px;
    margin: 0 auto;
}
.stats-strip {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 1rem 1.5rem;
    flex: 1;
    min-width: 150px;
    border: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    gap: 1rem;
}
.stat-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}
.stat-icon.blue   { background: #dbeafe; color: #2563eb; }
.stat-icon.green  { background: #dcfce7; color: #16a34a; }
.stat-icon.amber  { background: #fef3c7; color: #d97706; }
.stat-label  { font-size: 0.72rem; color: #64748b; font-weight: 500; text-transform: uppercase; letter-spacing: 0.04em; }
.stat-value  { font-size: 1.6rem; font-weight: 700; color: #1e293b; line-height: 1; }

/* Settings card style */
.settings-card {
    background: #fff;
    border-radius: 12px;
    padding: 1rem 1.5rem;
    margin-bottom: 1.5rem;
    border: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
}
.settings-card h3 {
    font-size: 1rem;
    font-weight: 600;
    color: #1e293b;
}
.settings-card p {
    font-size: 0.8rem;
    color: #64748b;
    margin-top: 0.25rem;
}
/* Toggle switch */
.switch {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
}
.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: 0.3s;
    border-radius: 34px;
}
.slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: 0.3s;
    border-radius: 50%;
}
input:checked + .slider {
    background-color: #2563eb;
}
input:checked + .slider:before {
    transform: translateX(20px);
}
/* ------------------------------------------------------------------ */

.table-container {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.table-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.table-title {
    font-size: 1rem;
    font-weight: 600;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.table-title i { color: #2563eb; }
table.dataTable { border-collapse: collapse !important; width: 100% !important; }
table.dataTable thead th {
    background: #f8fafc !important;
    color: #64748b !important;
    font-size: 0.72rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.75rem 1rem;
    border-bottom: 2px solid #e2e8f0 !important;
}
table.dataTable tbody tr { background: #fff !important; border-bottom: 1px solid #f1f5f9 !important; }
table.dataTable tbody tr:hover { background: #f8fafc !important; }
table.dataTable tbody td { padding: 0.75rem 1rem; border: none !important; vertical-align: middle; font-size: 0.82rem; }
.dataTables_wrapper { padding: 0 1.25rem 1.25rem; }
.dataTables_filter input {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.4rem 0.75rem;
    margin-left: 0.5rem;
}
.dataTables_length select {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 4px;
}
.dt-buttons { display: flex; gap: 0.5rem; }
.dt-buttons button {
    background: #f8fafc !important;
    border: 1px solid #e2e8f0 !important;
    color: #475569 !important;
    border-radius: 8px !important;
    padding: 0.4rem 0.9rem !important;
    font-family: 'Poppins', sans-serif !important;
    font-size: 0.78rem !important;
    font-weight: 500 !important;
}
.dt-buttons button:hover { background: #e2e8f0 !important; }
.badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.25rem 0.65rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 500;
    white-space: nowrap;
}
.badge-submitted { background: #dcfce7; color: #15803d; }
.badge-pending   { background: #fef9c3; color: #a16207; }
.badge-yes       { background: #dbeafe; color: #1d4ed8; }
.badge-no        { background: #f1f5f9; color: #64748b; }
.badge-course    { background: #f3e8ff; color: #7c3aed; }
.name-cell { font-weight: 600; color: #1e293b; }
.email-cell { color: #64748b; font-size: 0.78rem; }
.phone-cell { font-family: monospace; color: #374151; }
.adm-num    { color: #94a3b8; font-size: 0.75rem; font-family: monospace; }
.percent-val { font-weight: 700; color: #2563eb; }
.date-cell { color: #475569; font-size: 0.75rem; white-space: nowrap; }
.action-cluster { display: flex; gap: 0.4rem; flex-wrap: nowrap; }
.btn-act {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.35rem 0.75rem;
    border-radius: 7px;
    font-size: 0.75rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    text-decoration: none;
    font-family: 'Poppins', sans-serif;
    transition: all 0.15s;
}
.btn-view   { background: #eff6ff; color: #2563eb; }
.btn-view:hover { background: #dbeafe; }
.btn-edit   { background: #f0fdf4; color: #16a34a; }
.btn-edit:hover { background: #dcfce7; }
.btn-delete { background: #fff5f5; color: #dc2626; }
.btn-delete:hover { background: #fee2e2; }
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15,23,42,0.5);
    z-index: 1000;
    padding: 1.5rem;
    overflow-y: auto;
    backdrop-filter: blur(4px);
}
.modal-overlay.open { display: flex; align-items: flex-start; justify-content: center; }
.modal-box {
    background: #fff;
    border-radius: 20px;
    width: 100%;
    max-width: 700px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    overflow: hidden;
    margin: auto;
}
.modal-header {
    background: linear-gradient(135deg, #1e40af, #2563eb);
    padding: 1.5rem 1.75rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.modal-header h2 { color: white; font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem; }
.modal-close {
    background: rgba(255,255,255,0.15);
    border: none;
    color: white;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 0.9rem;
}
.modal-close:hover { background: rgba(255,255,255,0.3); }
.modal-body { padding: 1.5rem 1.75rem; }
.detail-section { margin-bottom: 1.5rem; }
.detail-section-title {
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #94a3b8;
    margin-bottom: 0.6rem;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 0.4rem;
}
.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem 1rem; }
.detail-item { display: flex; flex-direction: column; gap: 0.1rem; }
.detail-label { font-size: 0.7rem; color: #94a3b8; font-weight: 500; text-transform: uppercase; }
.detail-value { font-size: 0.85rem; font-weight: 500; color: #1e293b; }
.detail-value.muted { color: #94a3b8; font-style: italic; font-weight: 400; }
.doc-link {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.4rem 0.9rem;
    background: #eff6ff;
    color: #2563eb;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 500;
    text-decoration: none;
    transition: background 0.15s;
    margin-top: 0.25rem;
}
.doc-link:hover { background: #dbeafe; }
.doc-link.not-uploaded { background: #f1f5f9; color: #94a3b8; cursor: default; }
.toast {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    background: #1e293b;
    color: white;
    padding: 0.75rem 1.25rem;
    border-radius: 10px;
    font-size: 0.85rem;
    display: none;
    align-items: center;
    gap: 0.5rem;
    z-index: 2000;
    box-shadow: 0 8px 24px rgba(0,0,0,0.2);
}
.toast.show { display: flex; }
@media (max-width: 768px) {
    .admin-main { padding: 1rem; }
    .admin-topbar { padding: 0 1rem; }
    .stats-strip { flex-direction: column; }
    .detail-grid { grid-template-columns: 1fr; }
}
.table-container { overflow-x: auto; }
table.dataTable { width: 100% !important; }
@media (max-width: 1200px) {
    .action-cluster { flex-wrap: wrap; gap: 0.2rem; }
    .btn-act { padding: 0.25rem 0.5rem; font-size: 0.7rem; }
}
@media (max-width: 600px) {
    .action-cluster { flex-direction: column; align-items: stretch; }
    .btn-act { justify-content: center; }
}
</style>
</head>
<body>

<!-- TOP BAR -->
<nav class="admin-topbar">
    <div class="topbar-brand">
        <div class="brand-icon"><i class="fas fa-university"></i></div>
        <div>
            <h1>SSFGC Admin</h1>
            <p>Admission Management</p>
        </div>
    </div>
    <div class="topbar-actions">
        <a href="export_all.php?t=<?= time() ?>" class="btn-export">
            <i class="fas fa-file-excel"></i> Export Excel
        </a>
    </div>
</nav>

<main class="admin-main">

    <!-- Stats Strip -->
    <div class="stats-strip">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-users"></i></div>
            <div>
                <div class="stat-label">Total Students</div>
                <div class="stat-value"><?= $total ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="stat-label">Submitted</div>
                <div class="stat-value"><?= $submitted ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
            <div>
                <div class="stat-label">Pending</div>
                <div class="stat-value"><?= $pending ?></div>
            </div>
        </div>
    </div>

    <!-- Settings Card: 12th Grade Section (Manual Entry) -->
    <div class="settings-card">
        <div>
            <h3><i class="fas fa-graduation-cap"></i> 12th Grade Section (Manual Entry)</h3>
            <p>Enable this when 12th results are published. Students will then see and fill the 12th grade details in the application form.</p>
        </div>
        <label class="switch">
            <input type="checkbox" id="toggle12thSection" <?= $enable12th ? 'checked' : '' ?>>
            <span class="slider"></span>
        </label>
    </div>

    <!-- Settings Card: 12th Marks Card Upload (Result Published) -->
    <div class="settings-card">
        <div>
            <h3><i class="fas fa-file-pdf"></i> 12th Marks Card Upload</h3>
            <p>Enable this after the 12th results are officially out. Students will then be required to upload their 12th marks card before final submission. <strong>Existing submitted applications will be prompted to upload retroactively.</strong></p>
        </div>
        <label class="switch">
            <input type="checkbox" id="toggle12thResultOut" <?= $is12thResultOut ? 'checked' : '' ?>>
            <span class="slider"></span>
        </label>
    </div>

    <!-- Table Container -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-title">
                <i class="fas fa-table"></i> Student Applications
            </div>
        </div>

        <table id="studentTable" class="display">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Adm. No</th>
                    <th>Student Name</th>
                    <th>Course</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th>Hostel</th>
                    <th>Transport</th>
                    <th>12th %</th>
                    <th>Registration Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                while ($row = mysqli_fetch_assoc($result)) {
                    $email_dec   = !empty($row['email']) ? decryptEmail($row['email']) : '-';
                    
                    // Personal detail mobile (decrypted)
                    $mobile1_raw = !empty($row['mobile_no1']) ? decryptEmail($row['mobile_no1']) : '';
                    // Registration mobile (decrypted) – used as fallback
                    $reg_mobile_decrypted = !empty($row['reg_mobile']) ? decryptEmail($row['reg_mobile']) : '';
                    // Use personal mobile if exists, otherwise registration mobile (or '-' if both empty)
                    $mobile1 = !empty($mobile1_raw) ? $mobile1_raw : ($reg_mobile_decrypted ?: '-');
                    
                    $mobile2     = !empty($row['mobile_no2']) ? decryptEmail($row['mobile_no2']) : '';
                    $student_name = !empty($row['student_name']) ? $row['student_name'] : ($row['reg_name'] ?? '-');
                    $admission_number = $row['admission_number'] ?? '-';
                    $degree      = $row['degree'] ?? '-';
                    $twelfth_per = $row['twelfth_percentage'] ?? '-';
                    $hostel      = $row['hostel_required'] ?? 'No';
                    $transport   = $row['transport_required'] ?? 'No';
                    
                    $submission_date = !empty($row['created_at']) ? date('d-m-Y', strtotime($row['created_at'])) : '—';
                ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><span class="adm-num"><?= htmlspecialchars($admission_number) ?></span></td>
                    <td><span class="name-cell"><?= htmlspecialchars($student_name) ?></span></td>
                    <td><span class="badge badge-course"><?= htmlspecialchars($degree) ?></span></td>
                    <td><span class="phone-cell"><?= htmlspecialchars($mobile1) ?></span></td>
                    <td><span class="email-cell"><?= htmlspecialchars($email_dec) ?></span></td>
                    <td><?php echo $hostel === 'Yes' ? '<span class="badge badge-yes"><i class="fas fa-check"></i> Yes</span>' : '<span class="badge badge-no">No</span>'; ?></td>
                    <td><?php echo $transport === 'Yes' ? '<span class="badge badge-yes"><i class="fas fa-check"></i> Yes</span>' : '<span class="badge badge-no">No</span>'; ?></td>
                    <td><?php echo $twelfth_per !== '-' && $twelfth_per !== null && $twelfth_per !== '' ? '<span class="percent-val">' . htmlspecialchars($twelfth_per) . '%</span>' : '<span style="color:#cbd5e1;">—</span>'; ?></td>
                    <td><span class="date-cell"><?= htmlspecialchars($submission_date) ?></span></td>
                    <td><?php echo ($row['is_final_submitted'] == 1) ? '<span class="badge badge-submitted"><i class="fas fa-check-circle"></i> Submitted</span>' : '<span class="badge badge-pending"><i class="fas fa-clock"></i> Pending</span>'; ?></td>
                    <td>
                        <div class="action-cluster">
                            <button class="btn-act btn-view"
                                data-name="<?= htmlspecialchars($student_name) ?>"
                                data-father="<?= htmlspecialchars($row['father_name'] ?? '') ?>"
                                data-gender="<?= htmlspecialchars($row['gender'] ?? '') ?>"
                                data-adm_no="<?= htmlspecialchars($admission_number) ?>"
                                data-email="<?= htmlspecialchars($email_dec) ?>"
                                data-mobile1="<?= htmlspecialchars($mobile1) ?>"
                                data-mobile2="<?= htmlspecialchars($mobile2) ?>"
                                data-city="<?= htmlspecialchars($row['city'] ?? '') ?>"
                                data-state="<?= htmlspecialchars($row['state'] ?? '') ?>"
                                data-degree="<?= htmlspecialchars($degree) ?>"
                                data-integrated="<?= htmlspecialchars($row['integrated_course'] ?? '') ?>"
                                data-hostel="<?= htmlspecialchars($hostel) ?>"
                                data-native="<?= htmlspecialchars($row['native_place'] ?? '') ?>"
                                data-transport="<?= htmlspecialchars($transport) ?>"
                                data-travel="<?= htmlspecialchars($row['travel_place'] ?? '') ?>"
                                data-10th_obt="<?= htmlspecialchars($row['tenth_obtained'] ?? '') ?>"
                                data-10th_max="<?= htmlspecialchars($row['tenth_max'] ?? '') ?>"
                                data-10th_per="<?= htmlspecialchars($row['tenth_percentage'] ?? '') ?>"
                                data-mc10="<?= htmlspecialchars($row['marks_card_10th'] ?? '') ?>"
                                data-11th_obt="<?= htmlspecialchars($row['eleventh_obtained'] ?? '') ?>"
                                data-11th_max="<?= htmlspecialchars($row['eleventh_max'] ?? '') ?>"
                                data-11th_per="<?= htmlspecialchars($row['eleventh_percentage'] ?? '') ?>"
                                data-mc11="<?= htmlspecialchars($row['marks_card_11th'] ?? '') ?>"
                                data-12th_obt="<?= htmlspecialchars($row['twelfth_obtained'] ?? '') ?>"
                                data-12th_max="<?= htmlspecialchars($row['twelfth_max'] ?? '') ?>"
                                data-12th_per="<?= htmlspecialchars($row['twelfth_percentage'] ?? '') ?>"
                                data-mc12="<?= htmlspecialchars($row['marks_card_12th'] ?? '') ?>"
                                data-submitted="<?= $row['is_final_submitted'] == 1 ? '1' : '0' ?>"
                                onclick="openModal(this)">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <form method="POST" action="edit_student.php" style="display:inline;">
                                <input type="hidden" name="email" value="<?= htmlspecialchars($row['email']) ?>">
                                <button type="submit" class="btn-act btn-edit">
                                    <i class="fas fa-pen"></i> Edit
                                </button>
                            </form>
                            <a href="?delete=<?= urlencode($row['email']) ?>" class="btn-act btn-delete"
                               onclick="return confirm('Permanently delete this student record? This cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</main>

<!-- DETAIL MODAL -->
<div class="modal-overlay" id="detailModal" onclick="closeModalIfBg(event)">
    <div class="modal-box">
        <div class="modal-header">
            <h2><i class="fas fa-user-circle"></i> <span id="modal-title">Student Details</span></h2>
            <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="modal-body"></div>
    </div>
</div>

<!-- TOAST NOTIFICATION -->
<div class="toast" id="toast"><i class="fas fa-check-circle" style="color:#22c55e;"></i> <span id="toast-msg"></span></div>

<script>
$(document).ready(function(){
    $('#studentTable').DataTable({
        dom: 'lfrtip',
        pageLength: 20,
        lengthMenu: [[10, 20, 50, -1], [10, 20, 50, 'All']],
        order: [[10, 'desc']]          // sort by Status column (index 10)
    });
});

// Helper functions for modal (unchanged)
function val(v, suffix) {
    if (v === '' || v === '-' || v === null || v === undefined) return '<span class="detail-value muted">—</span>';
    return '<span class="detail-value">' + (suffix ? v + suffix : v) + '</span>';
}
function yesNo(v) {
    if (v === 'Yes' || v === true || v === 1 || v === '1') return '<span class="badge badge-yes"><i class="fas fa-check"></i> Yes</span>';
    return '<span class="badge badge-no">No</span>';
}
function docLink(path, label) {
    if (!path || path === '') return '<a class="doc-link not-uploaded" href="#"><i class="fas fa-file-pdf"></i> Not Uploaded</a>';
    return '<a class="doc-link" href="' + path + '" target="_blank"><i class="fas fa-download"></i> ' + label + '</a>';
}

function openModal(btn) {
    const d = btn.dataset;
    document.getElementById('modal-title').textContent = d.name || 'Student Details';

    let html = `
        <div class="detail-section">
            <div class="detail-section-title">Personal Information</div>
            <div class="detail-grid">
                <div class="detail-item"><div class="detail-label">Full Name</div><div class="detail-value" style="font-weight:700;">${d.name || '—'}</div></div>
                <div class="detail-item"><div class="detail-label">Father's Name</div>${val(d.father)}</div>
                <div class="detail-item"><div class="detail-label">Gender</div>${val(d.gender)}</div>
                <div class="detail-item"><div class="detail-label">Admission No</div><div class="detail-value" style="font-family:monospace;">${d.adm_no || '—'}</div></div>
                <div class="detail-item"><div class="detail-label">Email</div>${val(d.email)}</div>
                <div class="detail-item"><div class="detail-label">Mobile 1</div>${val(d.mobile1)}</div>
                <div class="detail-item"><div class="detail-label">Mobile 2</div>${val(d.mobile2)}</div>
                <div class="detail-item"><div class="detail-label">City/Taluk</div>${val(d.city)}</div>
                <div class="detail-item"><div class="detail-label">State</div>${val(d.state)}</div>
                <div class="detail-item"><div class="detail-label">Status</div>${d.submitted === '1' ? '<span class="badge badge-submitted"><i class="fas fa-check-circle"></i> Submitted</span>' : '<span class="badge badge-pending"><i class="fas fa-clock"></i> Pending</span>'}</div>
            </div>
        </div>
        <div class="detail-section">
            <div class="detail-section-title">Course & Facilities</div>
            <div class="detail-grid">
                <div class="detail-item"><div class="detail-label">Degree</div>${val(d.degree)}</div>
                <div class="detail-item"><div class="detail-label">Integrated</div>${val(d.integrated)}</div>
                <div class="detail-item"><div class="detail-label">Hostel Required</div>${yesNo(d.hostel)}</div>
                <div class="detail-item"><div class="detail-label">Native Place</div>${val(d.native)}</div>
                <div class="detail-item"><div class="detail-label">Transport Required</div>${yesNo(d.transport)}</div>
                <div class="detail-item"><div class="detail-label">Travel From</div>${val(d.travel)}</div>
            </div>
        </div>
        <div class="detail-section">
            <div class="detail-section-title">10th Standard</div>
            <div class="detail-grid">
                <div class="detail-item"><div class="detail-label">Marks Obtained</div>${val(d['10th_obt'])}</div>
                <div class="detail-item"><div class="detail-label">Max Marks</div>${val(d['10th_max'])}</div>
                <div class="detail-item"><div class="detail-label">Percentage</div><div class="detail-value highlight">${d['10th_per'] ? d['10th_per'] + '%' : '—'}</div></div>
                <div class="detail-item"><div class="detail-label">Marks Card</div>${docLink(d.mc10, '10th Marksheet')}</div>
            </div>
        </div>
        <div class="detail-section">
            <div class="detail-section-title">11th Standard</div>
            <div class="detail-grid">
                <div class="detail-item"><div class="detail-label">Marks Obtained</div>${val(d['11th_obt'])}</div>
                <div class="detail-item"><div class="detail-label">Max Marks</div>${val(d['11th_max'])}</div>
                <div class="detail-item"><div class="detail-label">Percentage</div><div class="detail-value highlight">${d['11th_per'] ? d['11th_per'] + '%' : '—'}</div></div>
                <div class="detail-item"><div class="detail-label">Marks Card</div>${docLink(d.mc11, '11th Marksheet')}</div>
            </div>
        </div>
        <div class="detail-section">
            <div class="detail-section-title">12th Standard</div>
            <div class="detail-grid">
                <div class="detail-item"><div class="detail-label">Marks Obtained</div>${val(d['12th_obt'])}</div>
                <div class="detail-item"><div class="detail-label">Max Marks</div>${val(d['12th_max'])}</div>
                <div class="detail-item"><div class="detail-label">Percentage</div><div class="detail-value highlight">${d['12th_per'] ? d['12th_per'] + '%' : '—'}</div></div>
                <div class="detail-item"><div class="detail-label">Marks Card</div>${docLink(d.mc12, '12th Marksheet')}</div>
            </div>
        </div>
    `;
    document.getElementById('modal-body').innerHTML = html;
    document.getElementById('detailModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('detailModal').classList.remove('open');
    document.body.style.overflow = '';
}
function closeModalIfBg(e) {
    if (e.target === document.getElementById('detailModal')) closeModal();
}
document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });

// Toast for delete confirmation
<?php if (isset($_GET['deleted'])): ?>
window.addEventListener('load', () => {
    const t = document.getElementById('toast');
    document.getElementById('toast-msg').textContent = 'Student record deleted successfully.';
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
});
<?php endif; ?>

// AJAX for toggle12thSection (enable_12th_section)
$('#toggle12thSection').change(function() {
    var isChecked = $(this).prop('checked') ? 1 : 0;
    $.ajax({
        url: 'update_setting.php',
        type: 'POST',
        data: { key: 'enable_12th_section', value: isChecked },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast('success', 'Setting updated successfully');
            } else {
                $('#toggle12thSection').prop('checked', !isChecked);
                showToast('error', response.error || 'Failed to update setting');
            }
        },
        error: function() {
            $('#toggle12thSection').prop('checked', !isChecked);
            showToast('error', 'An error occurred while saving the setting.');
        }
    });
});

// AJAX for toggle12thResultOut (is_12th_result_out)
$('#toggle12thResultOut').change(function() {
    var isChecked = $(this).prop('checked') ? 1 : 0;
    $.ajax({
        url: 'update_setting.php',
        type: 'POST',
        data: { key: 'is_12th_result_out', value: isChecked },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast('success', '12th result status updated successfully');
            } else {
                $('#toggle12thResultOut').prop('checked', !isChecked);
                showToast('error', response.error || 'Failed to update setting');
            }
        },
        error: function() {
            $('#toggle12thResultOut').prop('checked', !isChecked);
            showToast('error', 'An error occurred while saving the setting.');
        }
    });
});

function showToast(type, message) {
    var toast = document.getElementById('toast');
    var toastMsg = document.getElementById('toast-msg');
    var icon = toast.querySelector('i');
    
    if (type === 'success') {
        icon.className = 'fas fa-check-circle';
        icon.style.color = '#22c55e';
    } else {
        icon.className = 'fas fa-exclamation-circle';
        icon.style.color = '#ef4444';
    }
    toastMsg.textContent = message;
    toast.classList.add('show');
    setTimeout(function() {
        toast.classList.remove('show');
    }, 3000);
}
</script>

</body>
</html>