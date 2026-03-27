<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "dbconfig.php";
require_once "test.php";

// ================= LOGIN CHECK =================
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['email'];
$encryptedEmail = encryptEmail($email);

// ================= FETCH USER NAME =================
$stmtUser = $conn->prepare("SELECT name FROM registered_user WHERE email = ?");
$stmtUser->bind_param("s", $encryptedEmail);
$stmtUser->execute();
$resultUser = $stmtUser->get_result();
$userData = $resultUser->fetch_assoc();
$name = $userData['name'] ?? '';
$stmtUser->close();

// ================= CHECK EXISTING ENTRY =================
$stmtCheck = $conn->prepare("SELECT * FROM personal_detail WHERE email = ?");
$stmtCheck->bind_param("s", $encryptedEmail);
$stmtCheck->execute();
$resultCheck = $stmtCheck->get_result();
$existingData = $resultCheck->fetch_assoc();
$entryExists = $resultCheck->num_rows > 0;
$stmtCheck->close();

// ================= FETCH ADMIN SETTING FOR STEPPERS =================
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
} else {
    $steps[4] = ["label" => "Degree & Facilities", "icon" => "fa-university"];
    $steps[5] = ["label" => "Preview & Submit", "icon" => "fa-eye"];
}
$currentStep = 1; // This page is step 1

$error = '';
// ================= HANDLE FORM SUBMIT =================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_name = trim($_POST['student_name']);
    $father_name  = trim($_POST['father_name']);
    $mother_name  = trim($_POST['mother_name']);
    $g_name       = trim($_POST['g_name']);
    $g_rel        = trim($_POST['g_rel']);
    $city         = trim($_POST['city']);
    $state        = trim($_POST['state']);
    $gen          = trim($_POST['gen']);

    if (
        !preg_match("/^[0-9]{10}$/", $_POST['mobile_no1']) ||
        !preg_match("/^[0-9]{10}$/", $_POST['mobile_no2'])
    ) {
        $error = "All mobile numbers must be exactly 10 digits.";
    } else {
        $mobile_no1 = encryptEmail($_POST['mobile_no1']);
        $mobile_no2 = encryptEmail($_POST['mobile_no2']);
        $g_mobile   = !empty($_POST['g_mobile']) ? encryptEmail($_POST['g_mobile']) : '';

        if ($entryExists) {
            $stmt = $conn->prepare("
                UPDATE personal_detail SET
                student_name=?, gender=?, father_name=?, mother_name=?,
                mobile_no1=?, mobile_no2=?,
                g_name=?, g_mobile=?, g_rel=?,
                city=?, state=?
                WHERE email=?
            ");
            $stmt->bind_param(
                "ssssssssssss",
                $student_name,$gen,$father_name,$mother_name,
                $mobile_no1,$mobile_no2,$g_name,$g_mobile,$g_rel,
                $city,$state,$encryptedEmail
            );
        } else {
            $stmt = $conn->prepare("
                INSERT INTO personal_detail
                (student_name,gender,father_name,mother_name,
                 mobile_no1,mobile_no2,
                 g_name,g_mobile,g_rel,
                 email,city,state)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "ssssssssssss",
                $student_name,$gen,$father_name,$mother_name,
                $mobile_no1,$mobile_no2,$g_name,$g_mobile,$g_rel,
                $encryptedEmail,$city,$state
            );
        }

        if ($stmt->execute()) {
            $_SESSION['step1_completed'] = true;
            header("Location: educational_details.php");
            exit();
        } else {
            $error = "Database Error: " . $stmt->error;
        }
    }
}

// ================= AUTOMATIC YEAR =================
$year = date("Y");
$nextYear = substr($year + 1, -2);
$portalYear = $year . "-" . $nextYear;

include 'header.php';
include 'navbar.php';
?>

<div class="flex-grow flex flex-col items-center justify-start p-4 w-full">
    
    <!-- Stepper Inclusion -->
    <?php include 'stepper.php'; ?>

    <div class="glass-card w-full max-w-4xl p-6 md:p-8 mt-4 mb-10 relative overflow-hidden group">
        
        <div class="flex items-center gap-4 mb-6 border-b glass-divider pb-4">
            <div class="w-12 h-12 glass-icon-bg rounded-full flex items-center justify-center shrink-0">
                <i class="fas fa-user text-xl"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold">Personal Details</h2>
                <p class="text-sm opacity-80">Step 1 of the Admission Process <?php echo $portalYear; ?></p>
            </div>
        </div>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <div class="col-span-1 md:col-span-2">
                <label class="block text-sm font-medium mb-1 opacity-90">Student Full Name *</label>
                <input type="text" name="student_name" 
                       class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all"
                       value="<?= htmlspecialchars($existingData['student_name'] ?? $name) ?>" required>
            </div>

            <!-- Gender Section -->
            <div class="col-span-1 md:col-span-2 space-y-2">
                <label class="block text-sm font-medium opacity-90">Gender *</label>
                <div class="flex gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="gen" value="Male" class="w-4 h-4 text-yellow-500 bg-transparent border-black/20 dark:bg-white/10 dark:border-white/30" required <?= (isset($existingData['gender']) && $existingData['gender'] == 'Male') ? 'checked' : '' ?>>
                        <span>Male</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="gen" value="Female" class="w-4 h-4 text-yellow-500 bg-transparent border-black/20 dark:bg-white/10 dark:border-white/30" <?= (isset($existingData['gender']) && $existingData['gender'] == 'Female') ? 'checked' : '' ?>>
                        <span>Female</span>
                    </label>
                </div>
            </div>

            <!-- Parent Details -->
            <div>
                <label class="block text-sm font-medium mb-1 opacity-90">Father's Name *</label>
                <input type="text" name="father_name" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all"
                       value="<?= htmlspecialchars($existingData['father_name'] ?? '') ?>" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1 opacity-90">Student / Father Mobile *</label>
                <input type="text" name="mobile_no1" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" maxlength="10" pattern="\d{10}" title="Must be exactly 10 digits" 
                       value="<?= isset($existingData['mobile_no1']) ? htmlspecialchars(decryptEmail($existingData['mobile_no1'])) : '' ?>" required>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1 opacity-90">Mother's Name *</label>
                <input type="text" name="mother_name" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all"
                       value="<?= htmlspecialchars($existingData['mother_name'] ?? '') ?>" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1 opacity-90">Mother Mobile *</label>
                <input type="text" name="mobile_no2" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" maxlength="10" pattern="\d{10}" title="Must be exactly 10 digits" 
                       value="<?= isset($existingData['mobile_no2']) ? htmlspecialchars(decryptEmail($existingData['mobile_no2'])) : '' ?>" required>
            </div>

            <!-- Guardian Details (Optional) -->
            <div class="col-span-1 md:col-span-2 mt-4">
                <h3 class="font-semibold border-b glass-divider pb-2 mb-4">Guardian Details <span class="text-xs opacity-70 font-normal">(If applicable)</span></h3>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1 opacity-90">Guardian Name</label>
                <input type="text" name="g_name" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all"
                       value="<?= htmlspecialchars($existingData['g_name'] ?? '') ?>">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1 opacity-90">Guardian Mobile</label>
                <input type="text" name="g_mobile" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" maxlength="10" pattern="\d{10}" title="Must be exactly 10 digits"
                       value="<?= isset($existingData['g_mobile']) ? htmlspecialchars(decryptEmail($existingData['g_mobile'])) : '' ?>">
            </div>
            <div class="col-span-1 md:col-span-2">
                <label class="block text-sm font-medium mb-1 opacity-90">Relationship with Guardian</label>
                <input type="text" name="g_rel" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all"
                       value="<?= htmlspecialchars($existingData['g_rel'] ?? '') ?>">
            </div>

            <!-- Address Basics -->
            <div class="col-span-1 md:col-span-2 mt-4">
                <h3 class="font-semibold border-b glass-divider pb-2 mb-4">Location Details</h3>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1 opacity-90">City / Taluk *</label>
                <input type="text" name="city" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all"
                       value="<?= htmlspecialchars($existingData['city'] ?? '') ?>" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1 opacity-90">State *</label>
                <input type="text" name="state" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all"
                       value="<?= htmlspecialchars($existingData['state'] ?? '') ?>" required>
            </div>

            <div class="col-span-1 md:col-span-2 pt-6 mt-2 border-t glass-divider flex justify-end">
                <button type="submit" class="px-8 py-3 rounded-xl btn-gradient font-bold shadow-lg flex items-center gap-2">
                    Save & Continue <i class="fas fa-arrow-right"></i>
                </button>
            </div>

        </form>
    </div>
</div>

<?php if(!empty($error)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if(typeof showToast === 'function') {
        showToast('error', '<?= addslashes($error) ?>');
    }
});
</script>
<?php endif; ?>

<?php include 'footer.php'; ?>