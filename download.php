<?php
session_start();
require_once "dbconfig.php";
require_once "test.php";

if (!isset($_SESSION['email'])) {
    exit("Unauthorized Access");
}

$email = $_SESSION['email'];
$encryptedEmail = encryptEmail($email);   // use this for all table queries

/* ===== CHECK LOCK ===== */
$check = $conn->prepare("SELECT is_final_submitted, admission_number FROM registered_user WHERE email=?");
$check->bind_param("s", $encryptedEmail);
$check->execute();
$data = $check->get_result()->fetch_assoc();
$check->close();

if (!$data || $data['is_final_submitted'] != 1) {
    exit("Application not submitted yet.");
}

$admissionNo = $data['admission_number'];

/* ===== FETCH DATA ===== */

// Personal
$stmt = $conn->prepare("SELECT * FROM personal_detail WHERE email=?");
$stmt->bind_param("s", $encryptedEmail);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

// Decrypt Mobile Numbers
if (!empty($p['mobile_no1'])) {
    $p['mobile_no1'] = decryptEmail($p['mobile_no1']);
}
if (!empty($p['mobile_no2'])) {
    $p['mobile_no2'] = decryptEmail($p['mobile_no2']);
}
if (!empty($p['g_mobile'])) {
    $p['g_mobile'] = decryptEmail($p['g_mobile']);
}
if (!empty($p['email'])) {
    $p['email'] = decryptEmail($p['email']);
}
$stmt->close();

// Education  (FIX: use encrypted email)
$stmt = $conn->prepare("SELECT * FROM education_details WHERE email=?");
$stmt->bind_param("s", $encryptedEmail);
$stmt->execute();
$e = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Admission   (FIX: use encrypted email)
$stmt = $conn->prepare("SELECT * FROM admission_info WHERE email=?");
$stmt->bind_param("s", $encryptedEmail);
$stmt->execute();
$a = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Other       (FIX: use encrypted email)
$stmt = $conn->prepare("SELECT * FROM other_information WHERE email=?");
$stmt->bind_param("s", $encryptedEmail);
$stmt->execute();
$o = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
<title>Admission Application</title>

<style>
body{
    font-family: Arial, sans-serif;
    padding: 40px;
    color: #000;
}

h2{
    text-align:center;
    margin-bottom:5px;
}

.header{
    text-align:center;
    margin-bottom:20px;
}

.section-title{
    margin-top:25px;
    font-weight:bold;
    font-size:16px;
    border-bottom:2px solid #000;
    padding-bottom:5px;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:10px;
}

td{
    border:1px solid #000;
    padding:8px;
    font-size:14px;
}

.label{
    font-weight:bold;
    width:35%;
}

.footer{
    margin-top:40px;
}

.signature{
    margin-top:60px;
    display:flex;
    justify-content:space-between;
}

/* Toolbar styles */
.toolbar {
    text-align: center;
    margin-top: 30px;
    margin-bottom: 20px;
}
.btn {
    display: inline-block;
    padding: 10px 20px;
    margin: 0 5px;
    font-size: 14px;
    font-family: Arial, sans-serif;
    text-decoration: none;
    border-radius: 4px;
    cursor: pointer;
    border: none;
}
.btn-print {
    background-color: #4CAF50;
    color: white;
}
.btn-dashboard {
    background-color: #2196F3;
    color: white;
}
.btn:hover {
    opacity: 0.8;
}
@media print {
    .toolbar {
        display: none;
    }
}
</style>
</head>

<body> <!-- removed auto-print -->

<div class="toolbar">
    <button class="btn btn-print" onclick="window.print()">Print / Save as PDF</button>
    <a href="index1.php" class="btn btn-dashboard">Back to Dashboard</a>
</div>

<div class="header">
<div class="header-row">
        <img src="logo.png" class="logo">

        <div class="header-text">
            <h2>GSSS SSFGC</h2>
            <h3>Admission Application Form</h3>
            <p><b>Admission No:</b> <?= htmlspecialchars($admissionNo) ?></p>
        </div>

    </div>

<!-- ================= PERSONAL ================= -->
<div class="section-title">Personal Details</div>
<table>
<tr>
<td class="label">Student Name</td>
<td><?= htmlspecialchars($p['student_name'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Gender</td>
<td><?= htmlspecialchars($p['gender'] ?? '') ?></td>
</tr>

<tr>
<td class="label">Father Name</td>
<td><?= htmlspecialchars($p['father_name'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Mother Name</td>
<td><?= htmlspecialchars($p['mother_name'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Father Mobile</td>
<td><?= htmlspecialchars($p['mobile_no1'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Mother Mobile</td>
<td><?= htmlspecialchars($p['mobile_no2'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Guardian</td>
<td><?= htmlspecialchars($p['g_name'] ?? '') ?>  </td>
</tr>
<tr>
<td class="label">Guardian Relationship</td>
<td><?= htmlspecialchars($p['g_rel'] ?? '') ?>  </td>
</tr>

<tr>
<td class="label">Guardian Mobile</td>
<td><?= htmlspecialchars($p['g_mobile'] ?? '') ?></td>
</tr>
<tr>
<td class="label">City</td>
<td><?= htmlspecialchars($p['city'] ?? '') ?></td>
</tr>
<tr>
<td class="label">State</td>
<td><?= htmlspecialchars($p['state'] ?? '') ?></td>
</tr>
</table>

<!-- ================= EDUCATION ================= -->
<div class="section-title">Education Details</div>
<table>
<tr>
<td class="label">10th School</td>
<td><?= htmlspecialchars($e['tenth_school'] ?? '') ?></td>
</tr>
<tr>
<td class="label">10th Board</td>
<td><?= htmlspecialchars($e['tenth_board'] ?? '') ?></td>
</tr>
<tr>
<td class="label">10th Marks</td>
<td><?= $e['tenth_obtained'] ?? '' ?> / <?= $e['tenth_max'] ?? '' ?></td>
</tr>
<tr>
<td class="label">10th Percentage</td>
<td><?= $e['tenth_percentage'] ?? '' ?>%</td>
</tr>

<tr>
<td class="label">11th College</td>
<td><?= htmlspecialchars($e['eleventh_college'] ?? '') ?></td>
</tr>
<tr>
<td class="label">11th Board</td>
<td><?= htmlspecialchars($e['eleventh_board'] ?? '') ?></td>
</tr>
<tr>
<td class="label">11th Marks</td>
<td><?= $e['eleventh_obtained'] ?? '' ?> / <?= $e['eleventh_max'] ?? '' ?></td>
</tr>
<tr>
<td class="label">11th Percentage</td>
<td><?= $e['eleventh_percentage'] ?? '' ?>%</td>
</tr>

<tr>
<td class="label">12th College</td>
<td><?= htmlspecialchars($e['twelfth_college'] ?? '') ?></td>
</tr>
<tr>
<td class="label">12th Board</td>
<td><?= htmlspecialchars($e['twelfth_board'] ?? '') ?></td>
</tr>
</table>

<!-- ================= ADMISSION ================= -->
<div class="section-title">Admission Information</div>
<table>
<tr>
<td class="label">Degree</td>
<td><?= htmlspecialchars($a['degree'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Integrated Course</td>
<td><?= htmlspecialchars($a['integrated_course'] ?? 'N/A') ?></td>
</tr>
<tr>
<td class="label">Hostel</td>
<td><?= htmlspecialchars($a['hostel_required'] ?? '') ?> 
<?= !empty($a['native_place']) ? " (".$a['native_place'].")" : "" ?></td>
</tr>
<tr>
<td class="label">Transport</td>
<td><?= htmlspecialchars($a['transport_required'] ?? '') ?> 
<?= !empty($a['travel_place']) ? " (".$a['travel_place'].")" : "" ?></td>
</tr>
</table>

<!-- ================= OTHER ================= -->
<div class="section-title">Other Information</div>
<table>
<tr>
<td class="label">Sports Interest</td>
<td><?= htmlspecialchars($o['sports_interest'] ?? '') ?></td>
</tr>
<tr>
<td class="label">NCC</td>
<td><?= htmlspecialchars($o['ncc'] ?? '') ?></td>
</tr>
<tr>
<td class="label">NSS</td>
<td><?= htmlspecialchars($o['nss'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Cultural</td>
<td><?= htmlspecialchars($o['cultural_interest'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Other Interest</td>
<td><?= htmlspecialchars($o['other_interest'] ?? '') ?>
<?= !empty($o['other_specify']) ? " (".$o['other_specify'].")" : "" ?></td>
</tr>

<tr>
<td class="label">Sports Prize</td>
<td><?= htmlspecialchars($o['sports_prize'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Cultural Prize</td>
<td><?= htmlspecialchars($o['cultural_prize'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Literature Prize</td>
<td><?= htmlspecialchars($o['literature_prize'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Technical Prize</td>
<td><?= htmlspecialchars($o['technical_prize'] ?? '') ?></td>
</tr>
<tr>
<td class="label">Other Prize</td>
<td><?= htmlspecialchars($o['other_prize'] ?? '') ?>
<?= !empty($o['prize_specify']) ? " (".$o['prize_specify'].")" : "" ?></td>
</tr>
</table>

<div class="signature">
<div>_________________________<br>Student Signature</div>
<div>_________________________<br>Office Use</div>
</div>

</body>
</html>