<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "dbconfig.php";
require_once "test.php";

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['email'];
$encryptedEmail = encryptEmail($email);

// ================= FETCH ADMIN SETTING =================
$settingQuery = $conn->query("SELECT is_12th_result_out FROM settings WHERE id = 1");
$settings = $settingQuery->fetch_assoc();
$is12thResultOut = ($settings['is_12th_result_out'] ?? 0) == 1;

// ================= BUILD DYNAMIC STEPS ARRAY =================
$steps = [
    1 => ["label" => "Personal info", "icon" => "fa-user"],
    2 => ["label" => "Educational", "icon" => "fa-graduation-cap"],
    3 => ["label" => "Other Details", "icon" => "fa-file-alt"],
];
if ($is12thResultOut) {
    $steps[4] = ["label" => "Degree & Facilities", "icon" => "fa-university"];
    $steps[5] = ["label" => "12th Marks Card", "icon" => "fa-cloud-upload-alt"];
    $steps[6] = ["label" => "Preview & Submit", "icon" => "fa-eye"];
    $currentStep = 6;
} else {
    $steps[4] = ["label" => "Degree & Facilities", "icon" => "fa-university"];
    $steps[5] = ["label" => "Preview & Submit", "icon" => "fa-eye"];
    $currentStep = 5;
}

// ================= MASTER TABLE (Lock Check) =================
$student = $conn->prepare("SELECT is_final_submitted FROM registered_user WHERE email=?");
$student->bind_param("s",$encryptedEmail);
$student->execute();
$s = $student->get_result()->fetch_assoc();
$student->close();

$locked = ($s['is_final_submitted'] == 1);

// ================= FETCH ALL DATA FOR PREVIEW =================
// Personal
$personal = $conn->prepare("SELECT * FROM personal_detail WHERE email=?");
$personal->bind_param("s", $encryptedEmail);
$personal->execute();
$p = $personal->get_result()->fetch_assoc();

// Decrypt Mobile Numbers
if (!empty($p['mobile_no1'])) $p['mobile_no1'] = decryptEmail($p['mobile_no1']);
if (!empty($p['mobile_no2'])) $p['mobile_no2'] = decryptEmail($p['mobile_no2']);
if (!empty($p['g_mobile'])) $p['g_mobile'] = decryptEmail($p['g_mobile']);
if (!empty($p['email'])) $p['email'] = decryptEmail($p['email']);
$personal->close();

// Education
$edu = $conn->prepare("SELECT * FROM education_details WHERE email=?");
$edu->bind_param("s", $encryptedEmail);
$edu->execute();
$e = $edu->get_result()->fetch_assoc();
$edu->close();

// Admission
$adm = $conn->prepare("SELECT * FROM admission_info WHERE email=?");
$adm->bind_param("s", $encryptedEmail);
$adm->execute();
$a = $adm->get_result()->fetch_assoc();
$adm->close();

// Other
$other = $conn->prepare("SELECT * FROM other_information WHERE email=?");
$other->bind_param("s", $encryptedEmail);
$other->execute();
$o = $other->get_result()->fetch_assoc();
$other->close();

// ================= CHECK 12TH MARKS CARD COMPLETION =================
$missing12th = false;
if ($is12thResultOut && !$locked) {
    // If results are out, we must have twelfth_marks_submitted = 1 and marks_card_12th not empty
    if (empty($e['twelfth_marks_submitted']) || empty($e['marks_card_12th'])) {
        $missing12th = true;
    }
}

// ================= FINAL SUBMIT HANDLING =================
if (isset($_POST['final_submit']) && !$locked && !$missing12th) {

    $year = date("Y");
    $prefix = "GSSSSSFGC" . $year . "-";

    // Get last admission number
    $stmt = $conn->prepare("
        SELECT admission_number
        FROM registered_user 
        WHERE admission_number LIKE CONCAT(?, '%')
        ORDER BY admission_number DESC 
        LIMIT 1
    ");
    $stmt->bind_param("s", $prefix);
    $stmt->execute();
    $result = $stmt->get_result();
    $last = $result->fetch_assoc();
    $stmt->close();

    if ($last && !empty($last['admission_number'])) {
        $lastNumber = (int) substr($last['admission_number'], -4);
        $newNumber = str_pad($lastNumber + 1, 4, "0", STR_PAD_LEFT);
    } else {
        $newNumber = "0001";
    }

    $admissionNo = $prefix . $newNumber;

    // Update record
    // Update record
    $update = $conn->prepare("
    UPDATE registered_user 
    SET is_final_submitted = 1,
        admission_number = ?
    WHERE email = ?
    ");
    $update->bind_param("ss", $admissionNo, $encryptedEmail);

    if (!$update->execute()) {
    die("Error updating admission number: " . $update->error);
    }
    $update->close();

    header("Location: preview.php");
    exit();
    }

include 'header.php';
include 'navbar.php';
?>

<div class="flex-grow flex flex-col items-center justify-start p-4 w-full">
    
    <!-- Stepper Inclusion -->
    <?php include 'stepper.php'; ?>

    <div class="glass-card w-full max-w-4xl p-6 md:p-8 mt-4 mb-10 relative overflow-hidden group">
        
        <div class="flex flex-col md:flex-row items-center gap-6 mb-8 border-b glass-divider pb-6 w-full text-center md:text-left">
            <img src="logo.png" class="w-24 h-24 object-contain drop-shadow-lg" alt="College Logo" onerror="this.src='https://via.placeholder.com/100?text=Logo'">
            <div class="flex-1">
                <h2 class="text-3xl font-bold bg-gradient-to-r from-white to-yellow-400 bg-clip-text text-transparent">Application Preview</h2>
                <p class="text-sm opacity-80 mt-1">GSSS SSFGC Admission Portal</p>
                
                <?php if(!empty($admissionNo)): ?>
                <div class="bg-gradient-to-r from-orange-500 to-yellow-500 text-black px-4 py-2 rounded-xl mt-3 inline-block font-bold border glass-divider shadow-lg">
                    🎓 Admission Number: <?= htmlspecialchars($admissionNo) ?>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if($locked): ?>
            <div class="flex flex-col items-center justify-center bg-green-500/20 border border-green-500/50 text-green-200 px-6 py-4 rounded-xl">
                <i class="fas fa-check-circle text-3xl mb-1 text-green-400"></i>
                <div class="font-bold text-sm text-center">Successfully Submitted<br>& Locked</div>
            </div>
            <?php endif; ?>
        </div>

        <?php if($locked): ?>
        <div class="mb-8 flex justify-center">
             <a href="index1.php" class="px-6 py-3 rounded-xl btn-back-glass transition-all font-medium flex items-center gap-2">
                 <i class="fas fa-home"></i> Back to Dashboard
             </a>
        </div> 
        <?php endif; ?>

        <?php if($missing12th && !$locked): ?>
        <div class="mb-6 bg-red-500/20 border border-red-500/40 rounded-xl p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-red-400 text-xl"></i>
                <span class="text-sm text-red-600 dark:text-red-300">12th Marks Card is required. Please upload it before final submission.</span>
            </div>
            <a href="document_upload.php" class="px-4 py-2 bg-red-600 hover:bg-red-700 rounded-lg text-white text-sm font-medium transition-all">
                Upload Now
            </a>
        </div>
        <?php endif; ?>

        <div class="space-y-8">
            
            <!-- PERSONAL -->
            <div class="glass-panel rounded-2xl overflow-hidden relative">
                <div class="bg-black/5 dark:bg-white/10 px-6 py-4 flex justify-between items-center border-b glass-divider">
                    <h3 class="font-bold flex items-center gap-2"><i class="fas fa-user text-orange-400"></i> Personal Details</h3>
                    <?php if(!$locked): ?>
                    <a href="personal_details.php" class="text-xs btn-back-glass px-3 py-1 rounded-full transition-all"><i class="fas fa-edit"></i> Edit</a>
                    <?php endif; ?>
                </div>
                <div class="p-6 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <tbody class="divide-y divide-black/10 dark:divide-white/10">
                            <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70 w-1/3">Student Name</th><td class="py-2 font-medium"><?= htmlspecialchars($p['student_name'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Gender</th><td class="py-2 font-medium"><?= htmlspecialchars($p['gender'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Email</th><td class="py-2 font-medium"><?= htmlspecialchars($p['email'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Father Name</th><td class="py-2 font-medium"><?= htmlspecialchars($p['father_name'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Mother Name</th><td class="py-2 font-medium"><?= htmlspecialchars($p['mother_name'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Father Mobile</th><td class="py-2 font-medium"><?= htmlspecialchars($p['mobile_no1'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Mother Mobile</th><td class="py-2 font-medium"><?= htmlspecialchars($p['mobile_no2'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Guardian Name</th><td class="py-2 font-medium"><?= htmlspecialchars($p['g_name'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Guardian Mobile</th><td class="py-2 font-medium"><?= htmlspecialchars($p['g_mobile'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Guardian Relation</th><td class="py-2 font-medium"><?= htmlspecialchars($p['g_rel'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">City</th><td class="py-2 font-medium"><?= htmlspecialchars($p['city'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">State</th><td class="py-2 font-medium"><?= htmlspecialchars($p['state'] ?? '') ?> </td> </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- EDUCATION -->
            <div class="glass-panel rounded-2xl overflow-hidden relative">
                <div class="bg-black/5 dark:bg-white/10 px-6 py-4 flex justify-between items-center border-b glass-divider">
                    <h3 class="font-bold flex items-center gap-2"><i class="fas fa-graduation-cap text-orange-400"></i> Education Details</h3>
                    <?php if(!$locked): ?>
                    <a href="educational_details.php" class="text-xs btn-back-glass px-3 py-1 rounded-full transition-all"><i class="fas fa-edit"></i> Edit</a>
                    <?php endif; ?>
                </div>
                <div class="p-6 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <tbody class="divide-y divide-black/10 dark:divide-white/10">
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70 w-1/3">10th School</th><td class="py-2 font-medium"><?= htmlspecialchars($e['tenth_school'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">10th Board</th><td class="py-2 font-medium"><?= htmlspecialchars($e['tenth_board'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">10th Marks</th><td class="py-2 font-medium"><?= $e['tenth_obtained'] ?? '' ?> / <?= $e['tenth_max'] ?? '' ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">10th Percentage</th><td class="py-2 font-medium"><?= $e['tenth_percentage'] ?? '' ?>% </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">11th College</th><td class="py-2 font-medium"><?= htmlspecialchars($e['eleventh_college'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">11th Board</th><td class="py-2 font-medium"><?= htmlspecialchars($e['eleventh_board'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">11th Marks</th><td class="py-2 font-medium"><?= $e['eleventh_obtained'] ?? '' ?> / <?= $e['eleventh_max'] ?? '' ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">11th Percentage</th><td class="py-2 font-medium"><?= $e['eleventh_percentage'] ?? '' ?>% </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">12th College</th><td class="py-2 font-medium"><?= htmlspecialchars($e['twelfth_college'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">12th Board</th><td class="py-2 font-medium"><?= htmlspecialchars($e['twelfth_board'] ?? '') ?> </td> </tr>
                             <?php if ($is12thResultOut): ?>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">12th Marks Card</th>
                                 <td class="py-2 font-medium">
                                     <?php if (!empty($e['marks_card_12th'])): ?>
                                         <a href="<?= htmlspecialchars($e['marks_card_12th']) ?>" target="_blank" class="text-blue-400 underline">View PDF</a>
                                     <?php else: ?>
                                         <span class="text-red-400">Not uploaded</span>
                                     <?php endif; ?>
                                 </td>
                             </tr>
                             <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ADMISSION -->
            <div class="glass-panel rounded-2xl overflow-hidden relative">
                <div class="bg-black/5 dark:bg-white/10 px-6 py-4 flex justify-between items-center border-b glass-divider">
                    <h3 class="font-bold flex items-center gap-2"><i class="fas fa-university text-orange-400"></i> Admission Info</h3>
                    <?php if(!$locked): ?>
                    <a href="admission.php" class="text-xs btn-back-glass px-3 py-1 rounded-full transition-all"><i class="fas fa-edit"></i> Edit</a>
                    <?php endif; ?>
                </div>
                <div class="p-6 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <tbody class="divide-y divide-black/10 dark:divide-white/10">
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70 w-1/3">Degree</th><td class="py-2 font-medium"><?= htmlspecialchars($a['degree'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Integrated Course</th><td class="py-2 font-medium"><?= htmlspecialchars($a['integrated_course'] ?? 'N/A') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Hostel Required</th><td class="py-2 font-medium"><?= htmlspecialchars($a['hostel_required'] ?? '') ?> <?= !empty($a['native_place']) ? " <span class='text-white/50'>(".$a['native_place'].")</span>" : "" ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Transport Required</th><td class="py-2 font-medium"><?= htmlspecialchars($a['transport_required'] ?? '') ?> <?= !empty($a['travel_place']) ? " <span class='text-white/50'>(".$a['travel_place'].")</span>" : "" ?> </td> </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- OTHER -->
            <div class="glass-panel rounded-2xl overflow-hidden relative">
                <div class="bg-black/5 dark:bg-white/10 px-6 py-4 flex justify-between items-center border-b glass-divider">
                    <h3 class="font-bold flex items-center gap-2"><i class="fas fa-star text-orange-400"></i> Other Information</h3>
                    <?php if(!$locked): ?>
                    <a href="others.php" class="text-xs btn-back-glass px-3 py-1 rounded-full transition-all"><i class="fas fa-edit"></i> Edit</a>
                    <?php endif; ?>
                </div>
                <div class="p-6 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <tbody class="divide-y divide-black/10 dark:divide-white/10">
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70 w-1/3">Sports Interest</th><td class="py-2 font-medium"><?= htmlspecialchars($o['sports_interest'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">NCC</th><td class="py-2 font-medium"><?= htmlspecialchars($o['ncc'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">NSS</th><td class="py-2 font-medium"><?= htmlspecialchars($o['nss'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Cultural Interest</th><td class="py-2 font-medium"><?= htmlspecialchars($o['cultural_interest'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Other Interest</th><td class="py-2 font-medium"><?= htmlspecialchars($o['other_interest'] ?? '') ?> <?= !empty($o['other_specify']) ? " <span class='text-white/50'>(".$o['other_specify'].")</span>" : "" ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Sports Prize</th><td class="py-2 font-medium"><?= htmlspecialchars($o['sports_prize'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Cultural Prize</th><td class="py-2 font-medium"><?= htmlspecialchars($o['cultural_prize'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Literature Prize</th><td class="py-2 font-medium"><?= htmlspecialchars($o['literature_prize'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Technical Prize</th><td class="py-2 font-medium"><?= htmlspecialchars($o['technical_prize'] ?? '') ?> </td> </tr>
                             <tr><th class="py-2 pr-4 text-slate-600 dark:text-white/70">Other Prize</th><td class="py-2 font-medium"><?= htmlspecialchars($o['other_prize'] ?? '') ?> <?= !empty($o['prize_specify']) ? " <span class='text-white/50'>(".$o['prize_specify'].")</span>" : "" ?> </td> </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if(!$locked): ?>
            <div class="pt-6 border-t glass-divider flex flex-col md:flex-row justify-between items-center gap-4">
                <a href="<?= $is12thResultOut ? 'document_upload.php' : 'admission.php' ?>" class="px-6 py-3 rounded-xl btn-back-glass transition-all font-medium text-sm flex items-center gap-2 w-full md:w-auto justify-center">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <form method="POST" class="w-full md:w-auto" id="submitForm">
                    <button type="button" onclick="confirmSubmit()" class="px-8 py-3 rounded-xl btn-gradient font-bold shadow-lg flex items-center justify-center gap-2 w-full" <?= $missing12th ? 'disabled' : '' ?>>
                        Final Submit & Lock Application <i class="fas fa-lock"></i>
                    </button>
                    <input type="hidden" name="final_submit" value="1">
                </form>
            </div>
            <?php endif; ?>

            <?php if($locked): ?>
            <div class="pt-6 border-t glass-divider flex justify-center mt-6">
                <a href="download.php" target="_blank" class="px-8 py-3 rounded-xl bg-white text-black hover:bg-gray-200 transition-all font-bold shadow-lg flex items-center justify-center gap-2 w-full md:w-auto">
                    <i class="fas fa-file-pdf text-red-600"></i> Download Application PDF
                </a>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function confirmSubmit() {
    <?php if($missing12th): ?>
        Swal.fire({
            icon: 'error',
            title: 'Missing 12th Marks Card',
            text: 'Please upload your 12th marks card before final submission.',
            confirmButtonColor: '#ff8008'
        });
        return false;
    <?php endif; ?>
    if(typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to edit your application after final submission!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ff8008',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, submit it!'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('submitForm').submit();
            }
        });
    } else {
        if(confirm("Are you sure? You won't be able to edit your application after final submission!")) {
            document.getElementById('submitForm').submit();
        }
    }
}
</script>

<?php include 'footer.php'; ?>