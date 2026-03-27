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

// ===== FETCH SETTING – FIXED QUERY =====
$settingQuery = $conn->query("SELECT value FROM settings WHERE `key` = 'is_12th_result_out'");
$settings = $settingQuery->fetch_assoc();
$is12thResultOut = ($settings && $settings['value'] == 1);

// ===== FETCH USER DATA =====
$stmt = $conn->prepare("SELECT is_final_submitted, name FROM registered_user WHERE email=?");
$stmt->bind_param("s", $encryptedEmail);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

$locked = ($row && $row['is_final_submitted'] == 1);
echo "<!-- DEBUG: locked = " . ($locked ? 'true' : 'false') . ", is_final_submitted = " . ($row['is_final_submitted'] ?? 'null') . " -->";
$userName = $row['name'] ?? 'Student';

// ===== FETCH EDUCATION DETAILS (to check 12th status) =====
$eduStmt = $conn->prepare("SELECT twelfth_marks_submitted, marks_card_12th, twelfth_college, twelfth_board, twelfth_obtained, twelfth_max FROM education_details WHERE email=?");
$eduStmt->bind_param("s", $encryptedEmail);
$eduStmt->execute();
$eduResult = $eduStmt->get_result();
$edu = $eduResult->fetch_assoc();
$eduStmt->close();

if (!$edu) {
    $edu = []; // no education record yet (unlikely for locked users)
}

// ===== DETERMINE IF RETROACTIVE UPDATE IS NEEDED =====
$needRetroactive = false;
if ($is12thResultOut && $locked) {
    // Check if marks card is missing OR the flag is not set
    if (empty($edu['marks_card_12th']) || ($edu['twelfth_marks_submitted'] != 1)) {
        $needRetroactive = true;
    }
}

// ===== HANDLE RETROACTIVE SUBMISSION =====
$retroSuccess = '';
$retroError = '';
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['retroactive_12th_submit'])) {
    $twelfth_college = trim($_POST['twelfth_college'] ?? '');
    $twelfth_board = trim($_POST['twelfth_board'] ?? '');
    // Handle "Other" board
    if ($twelfth_board === 'Other') {
        $twelfth_board = trim($_POST['twelfth_board_other'] ?? '');
    }
    $twelfth_obtained = (float) ($_POST['twelfth_obtained'] ?? 0);
    $twelfth_max = (float) ($_POST['twelfth_max'] ?? 0);
    $twelfth_percentage = ($twelfth_max > 0) ? round(($twelfth_obtained / $twelfth_max) * 100, 2) : null;

    $errors = [];
    if (empty($twelfth_college)) $errors[] = "12th College Name is required.";
    if (empty($twelfth_board)) $errors[] = "12th Board is required.";
    if ($twelfth_obtained <= 0) $errors[] = "Valid 12th Obtained Marks are required.";
    if ($twelfth_max <= 0) $errors[] = "Valid 12th Maximum Marks are required.";
    if ($twelfth_obtained > $twelfth_max) $errors[] = "Obtained marks cannot exceed maximum marks.";

    // File upload
    $fileUrl = null;
    if (isset($_FILES['twelfth_marks_card']) && $_FILES['twelfth_marks_card']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['twelfth_marks_card'];
        $uploadDir = __DIR__ . '/uploads/marks_cards/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if ($mime !== 'application/pdf') {
            $errors[] = "Invalid file type. Only PDF files are accepted.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = "File too large. Maximum allowed size is 5MB.";
        } else {
            $safeEmail = preg_replace('/[^a-zA-Z0-9]/', '_', $email);
            $filename = $safeEmail . '_12th_markscard_' . time() . '.pdf';
            $dest = $uploadDir . $filename;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $fileUrl = 'uploads/marks_cards/' . $filename;
            } else {
                $errors[] = "Failed to save file. Please try again.";
            }
        }
    } else {
        if (empty($edu['marks_card_12th'])) {
            $errors[] = "12th Marks Card is required.";
        } else {
            $fileUrl = $edu['marks_card_12th'];
        }
    }

    if (empty($errors)) {
        $updateStmt = $conn->prepare("
            UPDATE education_details 
            SET twelfth_college = ?, twelfth_board = ?, twelfth_obtained = ?, twelfth_max = ?, twelfth_percentage = ?,
                marks_card_12th = ?, twelfth_marks_submitted = 1
            WHERE email = ?
        ");
        $updateStmt->bind_param(
            "ssddsss",
            $twelfth_college, $twelfth_board, $twelfth_obtained, $twelfth_max, $twelfth_percentage,
            $fileUrl, $encryptedEmail
        );
        if ($updateStmt->execute()) {
            $retroSuccess = "12th marks and document saved successfully!";
            // Refresh data to hide banner
            $needRetroactive = false;
        } else {
            $retroError = "Database error: " . $updateStmt->error;
        }
        $updateStmt->close();
    } else {
        $retroError = implode('<br>', $errors);
    }
}

// ===== PROGRESS CALCULATION (unchanged) =====
$completedSteps = 0;

$stmt1 = $conn->prepare("SELECT 1 FROM personal_detail WHERE email=?");
if ($stmt1) {
    $stmt1->bind_param("s", $encryptedEmail);
    $stmt1->execute();
    $stmt1->store_result();
    if ($stmt1->num_rows > 0) $completedSteps++;
    $stmt1->close();
}

$stmt2 = $conn->prepare("SELECT 1 FROM education_details WHERE email=?");
if ($stmt2) {
    $stmt2->bind_param("s", $encryptedEmail);
    $stmt2->execute();
    $stmt2->store_result();
    if ($stmt2->num_rows > 0) $completedSteps++;
    $stmt2->close();
}

$stmt3 = $conn->prepare("SELECT 1 FROM other_information WHERE email=?");
if ($stmt3) {
    $stmt3->bind_param("s", $encryptedEmail);
    $stmt3->execute();
    $stmt3->store_result();
    if ($stmt3->num_rows > 0) $completedSteps++;
    $stmt3->close();
}

$stmt4 = $conn->prepare("SELECT 1 FROM admission_info WHERE email=?");
if ($stmt4) {
    $stmt4->bind_param("s", $encryptedEmail);
    $stmt4->execute();
    $stmt4->store_result();
    if ($stmt4->num_rows > 0 && $completedSteps == 3) $completedSteps++;
    $stmt4->close();
}

if ($locked) $completedSteps = 4;

$totalSteps = 4;
$progressPercent = ($completedSteps / $totalSteps) * 100;

$hour = date('H');
$greeting = 'Good Evening';
if ($hour < 12) $greeting = 'Good Morning';
elseif ($hour < 17) $greeting = 'Good Afternoon';

include 'header.php';
include 'navbar.php';
?>

<div class="flex-grow flex items-center justify-center p-4">
    <div class="w-full max-w-4xl relative z-10">

        <!-- Welcome Header -->
        <div class="mb-8 text-center sm:text-left">
            <h2 class="text-3xl font-bold flex items-center justify-center sm:justify-start gap-3">
                <i class="fas fa-circle-user text-slate-400 dark:text-white/40"></i>
                <?= $greeting ?>, <span class="text-yellow-600 dark:text-yellow-300"><?= htmlspecialchars($userName) ?>!</span>
            </h2>
            <p class="opacity-80 mt-2">Welcome to your SSFGC Candidate Dashboard.</p>
        </div>

        <!-- Retroactive Banner (if needed) -->
<?php if ($needRetroactive): ?>
<div class="mb-6 bg-red-500/20 border border-red-500/40 rounded-xl p-4">
    <div class="flex items-start gap-3">
        <i class="fas fa-exclamation-triangle text-red-400 text-xl mt-1"></i>
        <div class="flex-1">
            <h3 class="font-bold text-lg">Action Required: 12th Marks</h3>
            <p class="text-sm mb-4">Your application was submitted before 12th results were declared. Please provide your 12th standard marks and upload your marks card to complete your application.</p>
            
            <?php if ($retroError): ?>
                <div class="mb-3 bg-red-500/20 border border-red-500/40 rounded-lg p-2 text-sm"><?= $retroError ?></div>
            <?php endif; ?>
            <?php if ($retroSuccess): ?>
                <div class="mb-3 bg-green-500/20 border border-green-500/40 rounded-lg p-2 text-sm"><?= $retroSuccess ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="space-y-4 mt-4">
                <input type="hidden" name="retroactive_12th_submit" value="1">
                
                <div>
                    <label class="block text-sm font-medium mb-1">12th College Name *</label>
                    <input type="text" name="twelfth_college" required class="w-full px-4 py-2 rounded-xl glass-input outline-none" value="<?= htmlspecialchars($edu['twelfth_college'] ?? '') ?>">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">12th Board *</label>
                    <select name="twelfth_board" id="twelfth_board" class="w-full px-4 py-2 rounded-xl glass-input outline-none" required onchange="toggleTwelfthBoardOther()">
                        <option value="" class="text-black">Select Board</option>
                        <?php
                        $boards12 = ["Karnataka PU Board", "CBSE", "ISC (CISCE)", "NIOS", "IB (DP)", "Cambridge (A Levels)"];
                        $selectedBoard = $edu['twelfth_board'] ?? '';
                        foreach ($boards12 as $board) {
                            $selected = ($selectedBoard == $board) ? "selected" : "";
                            echo "<option value=\"$board\" class=\"text-black\" $selected>$board</option>";
                        }
                        ?>
                        <option value="Other" class="text-black" <?= (!in_array($selectedBoard, $boards12) && !empty($selectedBoard)) ? "selected" : "" ?>>Other</option>
                    </select>
                    <input type="text" name="twelfth_board_other" id="twelfth_board_other" class="w-full px-4 py-2 rounded-xl glass-input outline-none mt-2" placeholder="Specify Board Name"
                           value="<?= (!in_array($selectedBoard, $boards12) ? htmlspecialchars($selectedBoard) : '') ?>" style="display: none;">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Obtained Marks *</label>
                        <input type="number" name="twelfth_obtained" id="retro_obt" required class="w-full px-4 py-2 rounded-xl glass-input outline-none" value="<?= htmlspecialchars($edu['twelfth_obtained'] ?? '') ?>" onkeyup="calculateRetroPercentage()">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Maximum Marks *</label>
                        <input type="number" name="twelfth_max" id="retro_max" required class="w-full px-4 py-2 rounded-xl glass-input outline-none" value="<?= htmlspecialchars($edu['twelfth_max'] ?? '') ?>" onkeyup="calculateRetroPercentage()">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium mb-1">Percentage</label>
                        <input type="text" name="twelfth_percentage" id="retro_per" readonly class="w-full px-4 py-2 rounded-xl glass-input outline-none bg-gray-100 dark:bg-gray-800" value="<?= htmlspecialchars($edu['twelfth_percentage'] ?? '') ?>">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Upload 12th Marks Card (PDF, max 5MB) *</label>
                    <?php if (!empty($edu['marks_card_12th'])): ?>
                        <div class="mb-2 text-sm text-green-600 dark:text-green-400">
                            <i class="fas fa-check-circle"></i> Already uploaded: <a href="<?= htmlspecialchars($edu['marks_card_12th']) ?>" target="_blank" class="underline">View current file</a>
                        </div>
                    <?php endif; ?>
                    <input type="file" name="twelfth_marks_card" accept=".pdf" class="w-full px-4 py-2 rounded-xl glass-input outline-none text-sm cursor-pointer" <?= empty($edu['marks_card_12th']) ? 'required' : '' ?>>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-6 py-2 rounded-xl btn-gradient font-bold shadow-lg">
                        Save 12th Marks & Document
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

        <!-- Rest of the dashboard (progress card, actions, etc.) unchanged -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="glass-card p-6 flex flex-col items-center justify-center col-span-1 md:col-span-1 border-t-4 border-t-yellow-400">
                <h3 class="font-semibold mb-6 uppercase tracking-wider text-sm opacity-90">Profile Completeness</h3>
                <div class="relative w-32 h-32 flex items-center justify-center">
                    <svg class="w-full h-full transform -rotate-90">
                        <circle cx="64" cy="64" r="56" class="stroke-current text-slate-200 dark:text-white/20" stroke-width="12" fill="none" />
                        <circle cx="64" cy="64" r="56" class="stroke-current text-green-500 dark:text-green-400 transition-all duration-1000 ease-out" stroke-width="12" fill="none" stroke-linecap="round" stroke-dasharray="351.858" stroke-dashoffset="<?= 351.858 - (351.858 * $progressPercent) / 100 ?>" />
                    </svg>
                    <div class="absolute inset-0 flex items-center justify-center flex-col">
                        <span class="text-2xl font-bold"><?= round($progressPercent) ?>%</span>
                    </div>
                </div>
                <p class="text-xs mt-4 opacity-70 text-center">
                    <?= $completedSteps ?> of <?= $totalSteps ?> steps completed.
                </p>
            </div>

            <div class="glass-card p-6 flex flex-col justify-between col-span-1 md:col-span-2">
                <div>
                    <h3 class="font-semibold mb-4 text-lg">Application Status</h3>
                    <?php if ($locked): ?>
                        <div class="bg-green-500/20 border border-green-500/50 rounded-xl p-4 flex items-start gap-4 mb-6">
                            <div class="bg-green-500/30 p-2 rounded-full mt-1">
                                <i class="fas fa-check text-green-400"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-green-100">Submitted Successfully</h4>
                                <p class="text-sm opacity-90 text-green-50 mt-1">Your application is under review. Please wait for further updates from us.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="bg-yellow-50 dark:bg-yellow-500/20 border border-yellow-200 dark:border-yellow-500/50 rounded-xl p-4 flex items-start gap-4 mb-6">
                            <div class="bg-yellow-100 dark:bg-yellow-500/30 p-2 rounded-full mt-1">
                                <i class="fas fa-clock text-yellow-600 dark:text-yellow-400"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-yellow-800 dark:text-yellow-100">Action Required</h4>
                                <p class="text-sm text-yellow-700 dark:text-yellow-50 mt-1">You have pending sections in your application. Complete them to submit.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-auto">
                    <?php if ($locked): ?>
                        <a href="download.php" class="py-3 px-4 rounded-xl btn-gradient flex items-center justify-center gap-2 shadow-lg font-medium text-black sm:col-span-2">
                            <i class="fas fa-download"></i>
                            Download Receipt
                        </a>
                    <?php else: ?>
                        <a href="personal_details.php" class="py-3 px-4 rounded-xl btn-gradient flex items-center justify-center gap-2 shadow-lg font-medium text-black sm:col-span-2">
                            <i class="fas fa-edit"></i>
                            <?= $completedSteps > 0 ? 'Continue Application' : 'Start Application' ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="mt-6 glass-panel rounded-xl p-4 text-sm flex items-center gap-3">
            <div class="text-blue-400 bg-blue-400/20 w-8 h-8 rounded-full flex items-center justify-center shrink-0">
                <i class="fas fa-info-circle"></i>
            </div>
            <p class="opacity-90">For any admission related queries or technical assistance, please contact our support desk at <strong class="text-black dark:text-white">7259256789</strong>.</p>
        </div>

    </div>
</div>
<script>
function toggleTwelfthBoardOther() {
    var board = document.getElementById("twelfth_board").value;
    var otherField = document.getElementById("twelfth_board_other");
    if (board === "Other") {
        otherField.style.display = "block";
        otherField.required = true;
    } else {
        otherField.style.display = "none";
        otherField.required = false;
    }
}

// Initialize on page load
document.addEventListener("DOMContentLoaded", function() {
    toggleTwelfthBoardOther();
});
</script>
<script>
function calculateRetroPercentage() {
    let obt = parseFloat(document.getElementById('retro_obt').value);
    let max = parseFloat(document.getElementById('retro_max').value);
    if (obt > 0 && max > 0 && obt <= max) {
        let per = (obt / max * 100).toFixed(2);
        document.getElementById('retro_per').value = per;
    } else {
        document.getElementById('retro_per').value = '';
    }
}

function toggleTwelfthBoardOther() {
    var board = document.getElementById("twelfth_board").value;
    var otherField = document.getElementById("twelfth_board_other");
    if (board === "Other") {
        otherField.style.display = "block";
        otherField.required = true;
    } else {
        otherField.style.display = "none";
        otherField.required = false;
    }
}

document.addEventListener("DOMContentLoaded", function() {
    toggleTwelfthBoardOther();
    calculateRetroPercentage();
});
</script>
<?php include 'footer.php'; ?>