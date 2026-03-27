<?php
date_default_timezone_set('Asia/Kolkata');
include "dbconfig.php";
include "test.php";

$query = "
SELECT
    ru.admission_number, 
    ru.is_final_submitted, 
    ru.created_at, 
    ru.email,
    ru.name AS reg_name,                -- added: name from registration
    ru.mobile AS reg_mobile,            -- added: mobile from registration
    pd.student_name, 
    pd.gender, 
    pd.father_name, 
    pd.mother_name,
    pd.mobile_no1, 
    pd.mobile_no2, 
    pd.g_name, 
    pd.g_mobile, 
    pd.g_rel, 
    pd.city, 
    pd.state,
    ed.tenth_school, 
    ed.tenth_board, 
    ed.tenth_obtained, 
    ed.tenth_max, 
    ed.tenth_percentage, 
    ed.marks_card_10th,
    ed.eleventh_college, 
    ed.eleventh_board, 
    ed.eleventh_obtained, 
    ed.eleventh_max, 
    ed.eleventh_percentage, 
    ed.marks_card_11th,
    ed.twelfth_college, 
    ed.twelfth_board, 
    ed.twelfth_obtained, 
    ed.twelfth_max, 
    ed.twelfth_percentage, 
    ed.marks_card_12th,
    oi.sports_interest, 
    oi.ncc, 
    oi.nss, 
    oi.cultural_interest, 
    oi.other_interest, 
    oi.other_specify,
    oi.sports_prize, 
    oi.cultural_prize, 
    oi.literature_prize, 
    oi.technical_prize, 
    oi.other_prize, 
    oi.prize_specify,
    ai.degree, 
    ai.integrated_course, 
    ai.hostel_required, 
    ai.native_place, 
    ai.transport_required, 
    ai.travel_place
FROM registered_user ru
LEFT JOIN personal_detail pd ON CAST(ru.email AS CHAR) = pd.email
LEFT JOIN education_details ed ON CAST(ru.email AS CHAR) = ed.email
LEFT JOIN other_information oi ON CAST(ru.email AS CHAR) = oi.email
LEFT JOIN admission_info ai ON CAST(ru.email AS CHAR) = ai.email
ORDER BY ru.is_final_submitted DESC, ru.created_at DESC
";

$result = mysqli_query($conn, $query);
if (!$result) { die("Database query failed: " . mysqli_error($conn)); }

// Use .xls extension — Excel can open HTML tables natively, works everywhere
$filename = 'SSFGC_Admissions_' . date('Y-m-d_His') . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

// Helper: safely escape for HTML
function e($val) {
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<!--[if gte mso 9]>
<xml>
<x:ExcelWorkbook>
<x:ExcelWorksheets>
<x:ExcelWorksheet>
<x:Name>Admissions</x:Name>
<x:WorksheetOptions>
<x:FitToPage/>
<x:Print>
<x:FitWidth>1</x:FitWidth>
</x:Print>
</x:WorksheetOptions>
</x:ExcelWorksheet>
</x:ExcelWorksheets>
</x:ExcelWorkbook>
</xml>
<![endif]-->
<style>
    table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
    td, th { border: 1px solid #B0B0B0; padding: 6px 10px; vertical-align: middle; white-space: nowrap; }

    /* Title row */
    .title { font-size: 16pt; font-weight: bold; color: #1a1a2e; border: none; padding: 10px; }
    .subtitle { font-size: 10pt; color: #666; border: none; padding: 2px 10px 10px 10px; }

    /* Section group headers */
    .section-header {
        background-color: #1a1a2e;
        color: #FFFFFF;
        font-weight: bold;
        font-size: 11pt;
        text-align: center;
        padding: 8px;
    }

    /* Column headers */
    .col-header {
        background-color: #f0c040;
        color: #1a1a2e;
        font-weight: bold;
        font-size: 10pt;
        text-align: center;
        padding: 8px 10px;
    }

    /* Data rows – background & text colour on  */
    .data-row { background-color: #FFFFFF; color: #333; }
    .data-row-alt { background-color: #F8F9FA; color: #333; }

    /* Status badges */
    .status-submitted { background-color: #D4EDDA; color: #155724; font-weight: bold; text-align: center; }
    .status-pending { background-color: #FFF3CD; color: #856404; font-weight: bold; text-align: center; }

    /* Yes/No coloring */
    .val-yes { background-color: #D4EDDA; color: #155724; text-align: center; font-weight: bold; }
    .val-no { text-align: center; color: #999; }

    /* Percentage highlight */
    .pct { font-weight: bold; color: #0d6efd; text-align: center; }

    /* Number columns */
    .num { text-align: center; }
</style>
</head>
<body>
<table>
    <!-- Title Row -->
    <tr>
        <td class="title" colspan="50">SSFGC Admission Data — <?= date('d M Y') ?></td>
    </tr>
    <tr>
        <td class="subtitle" colspan="50">Exported on <?= date('d/m/Y \a\t h:i A') ?> • Total Records: <?= mysqli_num_rows($result) ?></td>
    </tr>
    <tr><td colspan="50" style="border:none;height:6px;"></td></tr>

    <!-- Section Group Headers -->
    <tr>
        <td class="section-header" colspan="6">Registration & Personal Info</td>
        <td class="section-header" colspan="4">Contact Details</td>
        <td class="section-header" colspan="4">Guardian Info</td>
        <td class="section-header" colspan="2">Location</td>
        <td class="section-header" colspan="6">10th Standard</td>
        <td class="section-header" colspan="6">11th Standard</td>
        <td class="section-header" colspan="6">12th Standard</td>
        <td class="section-header" colspan="6">Interests</td>
        <td class="section-header" colspan="6">Achievements / Prizes</td>
        <td class="section-header" colspan="6">Admission Preferences</td>
    </tr>

    <!-- Column Headers -->
    <tr>
        <!-- Registration & Personal (6) -->
        <td class="col-header">#</td>
        <td class="col-header">Adm. No</td>
        <td class="col-header">Status</td>
        <td class="col-header">Registered</td>
        <td class="col-header">Student Name</td>
        <td class="col-header">Gender</td>

        <!-- Contact (4) -->
        <td class="col-header">Email</td>
        <td class="col-header">Mobile 1</td>
        <td class="col-header">Mobile 2</td>
        <td class="col-header">Father Name</td>

        <!-- Guardian (4) -->
        <td class="col-header">Mother Name</td>
        <td class="col-header">Guardian</td>
        <td class="col-header">Guardian Mobile</td>
        <td class="col-header">Relation</td>

        <!-- Location (2) -->
        <td class="col-header">City</td>
        <td class="col-header">State</td>

        <!-- 10th (6) -->
        <td class="col-header">School</td>
        <td class="col-header">Board</td>
        <td class="col-header">Obtained</td>
        <td class="col-header">Max</td>
        <td class="col-header">%</td>
        <td class="col-header">Marks Card</td>

        <!-- 11th (6) -->
        <td class="col-header">College</td>
        <td class="col-header">Board</td>
        <td class="col-header">Obtained</td>
        <td class="col-header">Max</td>
        <td class="col-header">%</td>
        <td class="col-header">Marks Card</td>

        <!-- 12th (6) -->
        <td class="col-header">College</td>
        <td class="col-header">Board</td>
        <td class="col-header">Obtained</td>
        <td class="col-header">Max</td>
        <td class="col-header">%</td>
        <td class="col-header">Marks Card</td>

        <!-- Interests (6) -->
        <td class="col-header">Sports</td>
        <td class="col-header">NCC</td>
        <td class="col-header">NSS</td>
        <td class="col-header">Cultural</td>
        <td class="col-header">Other</td>
        <td class="col-header">Specify</td>

        <!-- Prizes (6) -->
        <td class="col-header">Sports</td>
        <td class="col-header">Cultural</td>
        <td class="col-header">Literature</td>
        <td class="col-header">Technical</td>
        <td class="col-header">Other</td>
        <td class="col-header">Specify</td>

        <!-- Admission (6) -->
        <td class="col-header">Course</td>
        <td class="col-header">Integrated</td>
        <td class="col-header">Hostel</td>
        <td class="col-header">Native Place</td>
        <td class="col-header">Transport</td>
        <td class="col-header">Travel From</td>
    </tr>

<?php
$counter = 1;
while ($row = mysqli_fetch_assoc($result)):
    // Decrypt sensitive fields
    $email    = decryptEmail($row['email']) ?: 'N/A';
    
    // Personal detail mobile (decrypted)
    $mobile1_raw = !empty($row['mobile_no1']) ? decryptEmail($row['mobile_no1']) : '';
    // Registration mobile (decrypted) – used as fallback
    $reg_mobile_decrypted = !empty($row['reg_mobile']) ? decryptEmail($row['reg_mobile']) : '';
    // Use personal mobile if exists, else registration mobile (or empty if both missing)
    $mobile1 = !empty($mobile1_raw) ? $mobile1_raw : ($reg_mobile_decrypted ?: '');
    
    $mobile2  = !empty($row['mobile_no2']) ? decryptEmail($row['mobile_no2']) : '';
    $g_mobile = !empty($row['g_mobile'])   ? decryptEmail($row['g_mobile'])   : '';
    
    // Student name: use personal detail if available, else registration name
    $student_name = !empty($row['student_name']) ? $row['student_name'] : ($row['reg_name'] ?? '');
    
    $isSubmitted = ($row['is_final_submitted'] == 1);
    $statusClass = $isSubmitted ? 'status-submitted' : 'status-pending';
    $statusText  = $isSubmitted ? 'Submitted' : 'Pending';
    
    $rowClass = ($counter % 2 == 0) ? 'data-row-alt' : 'data-row';
    
    // Helper for Yes/No cell class
    $ynClass = function($val) {
        if ($val === 'Yes') return 'val-yes';
        return 'val-no';
    };
    // ... rest of the code unchanged

    // Marks card display
    $mc10  = !empty($row['marks_card_10th']) ? $row['marks_card_10th'] : '—';
    $mc11  = !empty($row['marks_card_11th']) ? $row['marks_card_11th'] : '—';
    $mc12  = !empty($row['marks_card_12th']) ? $row['marks_card_12th'] : '—';

    // Percentage formatting
    $p10 = !empty($row['tenth_percentage'])    ? $row['tenth_percentage'] . '%' : '';
    $p11 = !empty($row['eleventh_percentage']) ? $row['eleventh_percentage'] . '%' : '';
    $p12 = !empty($row['twelfth_percentage'])  ? $row['twelfth_percentage'] . '%' : '';
?>
    <tr class="<?= $rowClass ?>">
        <!-- Registration & Personal -->
        <td class="num"><?= $counter++ ?></td>
        <td><?= e($row['admission_number']) ?></td>
        <td class="<?= $statusClass ?>"><?= $statusText ?></td>
        <td><?= e($row['created_at']) ?></td>
        <td style="font-weight:bold;"><?= e($student_name) ?></td>
        <td class="num"><?= e($row['gender']) ?></td>

        <!-- Contact -->
        <td><?= e($email) ?></td>
        <td><?= e($mobile1) ?></td>
        <td><?= e($mobile2) ?></td>
        <td><?= e($row['father_name']) ?></td>

        <!-- Guardian -->
        <td><?= e($row['mother_name']) ?></td>
        <td><?= e($row['g_name']) ?></td>
        <td><?= e($g_mobile) ?></td>
        <td><?= e($row['g_rel']) ?></td>

        <!-- Location -->
        <td><?= e($row['city']) ?></td>
        <td><?= e($row['state']) ?></td>

        <!-- 10th -->
        <td><?= e($row['tenth_school']) ?></td>
        <td><?= e($row['tenth_board']) ?></td>
        <td class="num"><?= e($row['tenth_obtained']) ?></td>
        <td class="num"><?= e($row['tenth_max']) ?></td>
        <td class="pct"><?= e($p10) ?></td>
        <td><?= e($mc10) ?></td>

        <!-- 11th -->
        <td><?= e($row['eleventh_college']) ?></td>
        <td><?= e($row['eleventh_board']) ?></td>
        <td class="num"><?= e($row['eleventh_obtained']) ?></td>
        <td class="num"><?= e($row['eleventh_max']) ?></td>
        <td class="pct"><?= e($p11) ?></td>
        <td><?= e($mc11) ?></td>

        <!-- 12th -->
        <td><?= e($row['twelfth_college']) ?></td>
        <td><?= e($row['twelfth_board']) ?></td>
        <td class="num"><?= e($row['twelfth_obtained']) ?></td>
        <td class="num"><?= e($row['twelfth_max']) ?></td>
        <td class="pct"><?= e($p12) ?></td>
        <td><?= e($mc12) ?></td>

        <!-- Interests -->
        <td class="<?= $ynClass($row['sports_interest']) ?>"><?= e($row['sports_interest']) ?></td>
        <td class="<?= $ynClass($row['ncc']) ?>"><?= e($row['ncc']) ?></td>
        <td class="<?= $ynClass($row['nss']) ?>"><?= e($row['nss']) ?></td>
        <td class="<?= $ynClass($row['cultural_interest']) ?>"><?= e($row['cultural_interest']) ?></td>
        <td class="<?= $ynClass($row['other_interest']) ?>"><?= e($row['other_interest']) ?></td>
        <td><?= e($row['other_specify']) ?></td>

        <!-- Prizes -->
        <td class="<?= $ynClass($row['sports_prize']) ?>"><?= e($row['sports_prize']) ?></td>
        <td class="<?= $ynClass($row['cultural_prize']) ?>"><?= e($row['cultural_prize']) ?></td>
        <td class="<?= $ynClass($row['literature_prize']) ?>"><?= e($row['literature_prize']) ?></td>
        <td class="<?= $ynClass($row['technical_prize']) ?>"><?= e($row['technical_prize']) ?></td>
        <td class="<?= $ynClass($row['other_prize']) ?>"><?= e($row['other_prize']) ?></td>
        <td><?= e($row['prize_specify']) ?></td>

        <!-- Admission Preferences -->
        <td style="font-weight:bold;"><?= e($row['degree']) ?></td>
        <td><?= e($row['integrated_course']) ?></td>
        <td class="<?= $ynClass($row['hostel_required']) ?>"><?= e($row['hostel_required']) ?></td>
        <td><?= e($row['native_place']) ?></td>
        <td class="<?= $ynClass($row['transport_required']) ?>"><?= e($row['transport_required']) ?></td>
        <td><?= e($row['travel_place']) ?></td>
    </tr>
<?php endwhile; ?>

</table>
</body>
</html>
<?php
mysqli_close($conn);
?>