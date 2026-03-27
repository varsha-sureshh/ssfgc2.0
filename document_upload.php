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

// ===== FETCH SETTING USING CORRECT KEY =====
$settingQuery = $conn->query("SELECT value FROM settings WHERE `key` = 'is_12th_result_out'");
if ($settingQuery && $settingQuery->num_rows > 0) {
    $row = $settingQuery->fetch_assoc();
    $is12thResultOut = ($row['value'] == 1);
} else {
    // Setting missing – insert default (0) and treat as false
    $conn->query("INSERT INTO settings (`key`, value) VALUES ('is_12th_result_out', '0')");
    $is12thResultOut = false;
}

// If results are NOT out, bypass this page and go directly to preview
if (!$is12thResultOut) {
    header("Location: preview.php");
    exit();
}

// Get existing 12th marks card path (if already uploaded)
$stmt = $conn->prepare("SELECT marks_card_12th, twelfth_marks_submitted FROM education_details WHERE email = ?");
$stmt->bind_param("s", $encryptedEmail);
$stmt->execute();
$result = $stmt->get_result();
$existing = $result->fetch_assoc();
$stmt->close();

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Handle file upload
    if (isset($_FILES['twelfth_marks_card']) && $_FILES['twelfth_marks_card']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['twelfth_marks_card'];
        $uploadDir = __DIR__ . '/uploads/marks_cards/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        // Validate file
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if ($mime !== 'application/pdf') {
            $error = "Invalid file type. Only PDF files are accepted.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = "File too large. Maximum allowed size is 5MB.";
        } else {
            // Generate unique filename
            $safeEmail = preg_replace('/[^a-zA-Z0-9]/', '_', $email);
            $filename = $safeEmail . '_12th_markscard_' . time() . '.pdf';
            $dest = $uploadDir . $filename;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $fileUrl = 'uploads/marks_cards/' . $filename;

                // Update database: store file path and set flag
                $updateStmt = $conn->prepare("
                    UPDATE education_details 
                    SET marks_card_12th = ?, twelfth_marks_submitted = 1 
                    WHERE email = ?
                ");
                $updateStmt->bind_param("ss", $fileUrl, $encryptedEmail);
                if ($updateStmt->execute()) {
                    $success = "12th marks card uploaded successfully!";
                    // Redirect to preview after success
                    header("Location: preview.php");
                    exit();
                } else {
                    $error = "Database error: " . $updateStmt->error;
                }
                $updateStmt->close();
            } else {
                $error = "Failed to save file. Please try again.";
            }
        }
    } else {
        // No file uploaded – check if already have a file (maybe from retroactive)
        if (!empty($existing['marks_card_12th'])) {
            // Already have a file, ensure flag is set and proceed
            if (empty($existing['twelfth_marks_submitted'])) {
                $updateStmt = $conn->prepare("UPDATE education_details SET twelfth_marks_submitted = 1 WHERE email = ?");
                $updateStmt->bind_param("s", $encryptedEmail);
                $updateStmt->execute();
                $updateStmt->close();
            }
            header("Location: preview.php");
            exit();
        } else {
            $error = "Please upload your 12th marks card.";
        }
    }
}

// Build dynamic steps array for the stepper
$steps = [
    1 => ["label" => "Personal info", "icon" => "fa-user"],
    2 => ["label" => "Educational", "icon" => "fa-graduation-cap"],
    3 => ["label" => "Other Details", "icon" => "fa-file-alt"],
    4 => ["label" => "Degree & Facilities", "icon" => "fa-university"],
    5 => ["label" => "12th Marks Card", "icon" => "fa-cloud-upload-alt"],
    6 => ["label" => "Preview & Submit", "icon" => "fa-eye"],
];
$currentStep = 5; // This page is step 5

include 'header.php';
include 'navbar.php';
?>

<div class="flex-grow flex flex-col items-center justify-start p-4 w-full">
    
    <!-- Stepper Inclusion -->
    <?php include 'stepper.php'; ?>

    <div class="glass-card w-full max-w-4xl p-6 md:p-8 mt-4 mb-10 relative overflow-hidden group">
        
        <div class="flex items-center gap-4 mb-6 border-b glass-divider pb-4">
            <div class="w-12 h-12 glass-icon-bg rounded-full flex items-center justify-center shrink-0">
                <i class="fas fa-cloud-upload-alt text-xl"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold">Upload 12th Marks Card</h2>
                <p class="text-sm opacity-80">Please upload your 12th standard marks card (PDF, max 5MB)</p>
            </div>
        </div>

        <?php if ($error): ?>
        <div class="mb-4 bg-red-500/20 border border-red-500/40 rounded-xl p-4 flex items-start gap-3">
            <i class="fas fa-exclamation-circle text-red-400 mt-0.5"></i>
            <p class="text-sm text-red-600 dark:text-red-300 font-medium"><?= htmlspecialchars($error) ?></p>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="mb-4 bg-green-500/20 border border-green-500/40 rounded-xl p-4 flex items-start gap-3">
            <i class="fas fa-check-circle text-green-400 mt-0.5"></i>
            <p class="text-sm text-green-600 dark:text-green-300 font-medium"><?= htmlspecialchars($success) ?></p>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-8">
            <div class="glass-panel p-6 rounded-2xl relative">
                <div class="absolute -top-3 left-6 px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full text-xs font-bold text-black">12th Marks Card</div>
                
                <div class="grid grid-cols-1 gap-4 mt-2">
                    <?php if (!empty($existing['marks_card_12th'])): ?>
                    <div class="flex items-center gap-2 text-sm text-green-600 dark:text-green-400 mb-2">
                        <i class="fas fa-check-circle"></i>
                        <span>Already uploaded — </span>
                        <a href="<?= htmlspecialchars($existing['marks_card_12th']) ?>" target="_blank" class="underline hover:opacity-80">View current file</a>
                        <span class="opacity-60">(upload new to replace)</span>
                    </div>
                    <?php endif; ?>
                    <label class="block text-sm font-medium mb-1 opacity-90">
                        Upload Marks Card <span class="text-red-500">*</span>
                        <span class="text-xs opacity-60 font-normal ml-1">(PDF only, max 5MB)</span>
                    </label>
                    <input type="file" name="twelfth_marks_card" accept=".pdf" required
                           class="w-full px-4 py-2.5 rounded-xl glass-input outline-none text-sm cursor-pointer"
                           onchange="validateFileUpload(this, 'upload_msg')">
                    <div id="upload_msg" class="mt-1 text-xs"></div>
                </div>
            </div>

            <div class="pt-6 border-t glass-divider flex justify-between items-center">
                <a href="admission.php" class="px-6 py-3 rounded-xl btn-back-glass transition-all font-medium text-sm flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <button type="submit" class="px-8 py-3 rounded-xl btn-gradient font-bold shadow-lg flex items-center gap-2">
                    Upload & Continue <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function validateFileUpload(input, msgId) {
    const msgEl = document.getElementById(msgId);
    if (input.files.length === 0) { msgEl.innerHTML = ''; return; }
    const file = input.files[0];
    const maxSize = 5 * 1024 * 1024;

    if (!file.name.toLowerCase().endsWith('.pdf') || file.type !== 'application/pdf') {
        input.value = '';
        msgEl.innerHTML = '<span class="text-red-500"><i class="fas fa-times-circle mr-1"></i>Invalid file type. Only PDF files are accepted.</span>';
        return;
    }
    if (file.size > maxSize) {
        input.value = '';
        msgEl.innerHTML = '<span class="text-red-500"><i class="fas fa-times-circle mr-1"></i>File too large. Maximum allowed size is 5MB.</span>';
        return;
    }
    const sizeMB = (file.size / 1024 / 1024).toFixed(2);
    msgEl.innerHTML = '<span class="text-green-600 dark:text-green-400"><i class="fas fa-check-circle mr-1"></i>' + file.name + ' (' + sizeMB + ' MB) — Ready to upload</span>';
}
</script>

<?php include 'footer.php'; ?>