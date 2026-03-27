<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "dbconfig.php";
require_once "test.php";

// Login check
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['email'];
$encryptedEmail = encryptEmail($email);
$error = '';
$success = '';

// Fetch admin setting for 12th section visibility
$settingQuery = $conn->query("SELECT value FROM settings WHERE `key` = 'enable_12th_section'");
$enable12thSection = false;
if ($settingQuery && $settingQuery->num_rows > 0) {
    $row = $settingQuery->fetch_assoc();
    $enable12thSection = ($row['value'] == 1);
}

// Fetch is_12th_result_out for dynamic steps
$resultOutQuery = $conn->query("SELECT value FROM settings WHERE `key` = 'is_12th_result_out'");
$is12thResultOut = false;
if ($resultOutQuery && $resultOutQuery->num_rows > 0) {
    $row = $resultOutQuery->fetch_assoc();
    $is12thResultOut = ($row['value'] == 1);
}

// Check if the user's application is locked (already submitted)
$userStmt = $conn->prepare("SELECT is_final_submitted FROM registered_user WHERE email = ?");
$userStmt->bind_param("s", $encryptedEmail);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userRow = $userResult->fetch_assoc();
$isLocked = ($userRow && $userRow['is_final_submitted'] == 1);
$userStmt->close();

// If application is already locked, redirect to dashboard (they shouldn't edit)
if ($isLocked) {
    header("Location: index1.php");
    exit();
}

// Build dynamic steps array for the stepper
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
$currentStep = 2; // Educational page is step 2

// Check existing record
$stmtCheck = $conn->prepare("SELECT * FROM education_details WHERE email=?");
$stmtCheck->bind_param("s", $encryptedEmail);
$stmtCheck->execute();
$result = $stmtCheck->get_result();
$existing = $result->fetch_assoc();
$exists = ($result->num_rows > 0);
$stmtCheck->close();

// ========================
// HANDLE FORM SUBMIT
// ========================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 10th details
    $tenth_school = trim($_POST['tenth_school']);
    $tenth_board  = $_POST['tenth_board'];
    $tenth_obt    = $_POST['tenth_obtained'];
    $tenth_max    = $_POST['tenth_max'];
    $tenth_per    = $_POST['tenth_percentage'];

    // 11th details - now required
    $eleventh_college = trim($_POST['eleventh_college'] ?? '');
    $eleventh_board   = $_POST['eleventh_board'] ?? '';
    $eleventh_obt     = $_POST['eleventh_obtained'] ?? '';
    $eleventh_max     = $_POST['eleventh_max'] ?? '';
    $eleventh_per     = $_POST['eleventh_percentage'] ?? '';

    // 12th details (if enabled)
    if ($enable12thSection) {
        $twelfth_college  = trim($_POST['twelfth_college'] ?? '');
        $twelfth_board    = $_POST['twelfth_board'] ?? '';
        $twelfth_obt      = $_POST['twelfth_obtained'] ?? '';
        $twelfth_max      = $_POST['twelfth_max'] ?? '';
        $twelfth_per      = $_POST['twelfth_percentage'] ?? '';
    } else {
        // Keep existing 12th data (do not overwrite)
        $twelfth_college = $existing['twelfth_college'] ?? '';
        $twelfth_board   = $existing['twelfth_board'] ?? '';
        $twelfth_obt     = $existing['twelfth_obtained'] ?? null;
        $twelfth_max     = $existing['twelfth_max'] ?? null;
        $twelfth_per     = $existing['twelfth_percentage'] ?? null;
    }

    // Handle "Other" board selections
    if ($tenth_board === "Other")    $tenth_board    = trim($_POST['tenth_board_other']);
    if ($eleventh_board === "Other") $eleventh_board = trim($_POST['eleventh_board_other']);
    if ($enable12thSection && $twelfth_board === "Other") $twelfth_board = trim($_POST['twelfth_board_other']);

    // ---- Server-side validation for required fields ----
    $errors = [];

    // 11th validation
    if (empty($eleventh_college)) $errors[] = "11th Standard College Name is required.";
    if (empty($eleventh_board)) $errors[] = "11th Standard Board is required.";
    if ($eleventh_obt === '' || !is_numeric($eleventh_obt) || $eleventh_obt < 0) $errors[] = "Valid 11th Obtained Marks are required.";
    if ($eleventh_max === '' || !is_numeric($eleventh_max) || $eleventh_max <= 0) $errors[] = "Valid 11th Maximum Marks are required.";
    if (!empty($eleventh_obt) && !empty($eleventh_max) && $eleventh_obt > $eleventh_max) $errors[] = "11th Obtained marks cannot exceed Maximum marks.";

    // 12th validation (if section enabled)
    if ($enable12thSection) {
        if (empty($twelfth_college)) $errors[] = "12th Standard College Name is required.";
        if (empty($twelfth_board)) $errors[] = "12th Standard Board is required.";
        if ($twelfth_obt === '' || !is_numeric($twelfth_obt) || $twelfth_obt < 0) $errors[] = "Valid 12th Obtained Marks are required.";
        if ($twelfth_max === '' || !is_numeric($twelfth_max) || $twelfth_max <= 0) $errors[] = "Valid 12th Maximum Marks are required.";
        if (!empty($twelfth_obt) && !empty($twelfth_max) && $twelfth_obt > $twelfth_max) $errors[] = "12th Obtained marks cannot exceed Maximum marks.";
    }

    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    } else {
        // No file uploads are handled here – they will be processed on the Document Upload page.
        // Keep existing file paths from the database (they remain unchanged)
        $mc10 = $existing['marks_card_10th'] ?? null;
        $mc11 = $existing['marks_card_11th'] ?? null;
        $mc12 = $existing['marks_card_12th'] ?? null;

        if ($exists) {
            $stmt = $conn->prepare("
                UPDATE education_details SET
                tenth_school=?, tenth_board=?, tenth_obtained=?, tenth_max=?, tenth_percentage=?,
                marks_card_10th=?,
                eleventh_college=?, eleventh_board=?, eleventh_obtained=?, eleventh_max=?, eleventh_percentage=?,
                marks_card_11th=?,
                twelfth_college=?, twelfth_board=?, twelfth_obtained=?, twelfth_max=?, twelfth_percentage=?,
                marks_card_12th=?
                WHERE email=?
            ");
            $stmt->bind_param(
                "ssiidsssiidssiidsss",
                $tenth_school, $tenth_board, $tenth_obt, $tenth_max, $tenth_per,
                $mc10,
                $eleventh_college, $eleventh_board, $eleventh_obt, $eleventh_max, $eleventh_per,
                $mc11,
                $twelfth_college, $twelfth_board, $twelfth_obt, $twelfth_max, $twelfth_per,
                $mc12,
                $encryptedEmail
            );
        } else {
            $stmt = $conn->prepare("
                INSERT INTO education_details
                (tenth_school, tenth_board, tenth_obtained, tenth_max, tenth_percentage, marks_card_10th,
                 eleventh_college, eleventh_board, eleventh_obtained, eleventh_max, eleventh_percentage, marks_card_11th,
                 twelfth_college, twelfth_board, twelfth_obtained, twelfth_max, twelfth_percentage, marks_card_12th,
                 email)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->bind_param(
                "ssiidsssiidssiidsss",
                $tenth_school, $tenth_board, $tenth_obt, $tenth_max, $tenth_per,
                $mc10,
                $eleventh_college, $eleventh_board, $eleventh_obt, $eleventh_max, $eleventh_per,
                $mc11,
                $twelfth_college, $twelfth_board, $twelfth_obt, $twelfth_max, $twelfth_per,
                $mc12,
                $encryptedEmail
            );
        }

        if ($stmt->execute()) {
            header("Location: others.php");
            exit();
        } else {
            $error = "Database Error: " . $stmt->error;
        }
    }
}

include 'header.php';
include 'navbar.php';
?>

<div class="flex-grow flex flex-col items-center justify-start p-4 w-full">
    
    <!-- Stepper Inclusion -->
    <?php include 'stepper.php'; ?>

    <div class="glass-card w-full max-w-4xl p-6 md:p-8 mt-4 mb-10 relative overflow-hidden group">
        
        <div class="flex items-center gap-4 mb-6 border-b glass-divider pb-4">
            <div class="w-12 h-12 glass-icon-bg rounded-full flex items-center justify-center shrink-0">
                <i class="fas fa-graduation-cap text-xl"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold">Education Details</h2>
                <p class="text-sm opacity-80">Step 2 of the Admission Process</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
        <div class="mb-4 bg-red-500/20 border border-red-500/40 rounded-xl p-4 flex items-start gap-3">
            <i class="fas fa-times-circle text-red-400 mt-0.5"></i>
            <p class="text-sm text-red-600 dark:text-red-300 font-medium"><?= htmlspecialchars($error) ?></p>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-8">
            
            <!-- 10th Details -->
            <div class="glass-panel p-6 rounded-2xl relative">
                <div class="absolute -top-3 left-6 px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full text-xs font-bold text-black">10th Standard</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                    
                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium mb-1 opacity-90">School Name <span class="text-red-500">*</span></label>
                        <input type="text" name="tenth_school" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" placeholder="Enter full school name"
                               value="<?= htmlspecialchars($existing['tenth_school'] ?? '') ?>" required>
                    </div>

                    <div class="col-span-1">
                        <label class="block text-sm font-medium mb-1 opacity-90">Board <span class="text-red-500">*</span></label>
                        <select name="tenth_board" id="tenth_board" class="w-full px-4 py-3 rounded-xl glass-input outline-none overflow-hidden text-black md:text-white" required onchange="toggleOtherBoard()">
                            <option value="" class="text-black">Select Board</option>
                            <?php
                            $boards = ["KSEAB", "CBSE", "ICSE (CISCE)", "NIOS", "IGCSE (Cambridge)"];
                            $selectedBoard = $existing['tenth_board'] ?? '';
                            foreach ($boards as $board) {
                                $selected = ($selectedBoard == $board) ? "selected" : "";
                                echo "<option value=\"$board\" class=\"text-black\" $selected>$board</option>";
                            }
                            ?>
                            <option value="Other" class="text-black" <?= (!in_array($selectedBoard, $boards) && !empty($selectedBoard)) ? "selected" : "" ?>>Other</option>
                        </select>
                        <input type="text" name="tenth_board_other" id="tenth_board_other" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all mt-2" placeholder="Specify Board Name"
                               value="<?= (!in_array($selectedBoard, $boards) ? htmlspecialchars($selectedBoard) : '') ?>" style="display:none;">
                    </div>

                    <div class="grid grid-cols-3 gap-2 col-span-1">
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">Obtained <span class="text-red-500">*</span></label>
                            <input type="number" name="tenth_obtained" id="tenth_obt" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all text-sm" onkeyup="calculatePercentage('tenth_obt','tenth_max','tenth_per')" value="<?= htmlspecialchars($existing['tenth_obtained'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">Maximum <span class="text-red-500">*</span></label>
                            <input type="number" name="tenth_max" id="tenth_max" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all text-sm" onkeyup="calculatePercentage('tenth_obt','tenth_max','tenth_per')" value="<?= htmlspecialchars($existing['tenth_max'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">%</label>
                            <input type="text" name="tenth_percentage" id="tenth_per" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all glass-panel text-sm font-bold" value="<?= htmlspecialchars($existing['tenth_percentage'] ?? '') ?>" readonly>
                        </div>
                    </div>

                </div>
            </div>

            <!-- 11th Details -->
            <div class="glass-panel p-6 rounded-2xl relative">
                <div class="absolute -top-3 left-6 px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full text-xs font-bold text-black">11th Standard</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                    
                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium mb-1 opacity-90">College Name <span class="text-red-500">*</span></label>
                        <input type="text" name="eleventh_college" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" placeholder="Enter college name"
                               value="<?= htmlspecialchars($existing['eleventh_college'] ?? '') ?>" required>
                    </div>

                    <div class="col-span-1">
                        <label class="block text-sm font-medium mb-1 opacity-90">Board <span class="text-red-500">*</span></label>
                        <select name="eleventh_board" id="eleventh_board" class="w-full px-4 py-3 rounded-xl glass-input outline-none text-black md:text-white" required onchange="toggleEleventhOther()">
                            <option value="" class="text-black">Select Board</option>
                            <?php
                            $boards11 = ["Karnataka PU Board", "CBSE", "ISC (CISCE)", "NIOS", "IB (DP)", "Cambridge (A Levels)"];
                            $selectedBoard11 = $existing['eleventh_board'] ?? '';
                            foreach ($boards11 as $board) {
                                $selected = ($selectedBoard11 == $board) ? "selected" : "";
                                echo "<option value=\"$board\" class=\"text-black\" $selected>$board</option>";
                            }
                            ?>
                            <option value="Other" class="text-black" <?= (!in_array($selectedBoard11, $boards11) && !empty($selectedBoard11)) ? "selected" : "" ?>>Other</option>
                        </select>
                        <input type="text" name="eleventh_board_other" id="eleventh_board_other" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all mt-2" placeholder="Specify Board Name"
                               value="<?= (!in_array($selectedBoard11, $boards11) ? htmlspecialchars($selectedBoard11) : '') ?>" style="display:none;">
                    </div>

                    <div class="grid grid-cols-3 gap-2 col-span-1">
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">Obtained <span class="text-red-500">*</span></label>
                            <input type="number" name="eleventh_obtained" id="eleventh_obt" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all text-sm" onkeyup="calculatePercentage('eleventh_obt','eleventh_max','eleventh_per')" value="<?= htmlspecialchars($existing['eleventh_obtained'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">Maximum <span class="text-red-500">*</span></label>
                            <input type="number" name="eleventh_max" id="eleventh_max" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all text-sm" onkeyup="calculatePercentage('eleventh_obt','eleventh_max','eleventh_per')" value="<?= htmlspecialchars($existing['eleventh_max'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">%</label>
                            <input type="text" name="eleventh_percentage" id="eleventh_per" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all glass-panel text-sm font-bold" value="<?= htmlspecialchars($existing['eleventh_percentage'] ?? '') ?>" readonly>
                        </div>
                    </div>

                </div>
            </div>

            <!-- 12th Details – conditionally displayed based on admin setting -->
            <?php if ($enable12thSection): ?>
            <div class="glass-panel p-6 rounded-2xl relative mt-8">
                <div class="absolute -top-3 left-6 px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full text-xs font-bold text-black">12th Standard</div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                    
                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium mb-1 opacity-90">College Name <span class="text-red-500">*</span></label>
                        <input type="text" name="twelfth_college" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" placeholder="Enter college name"
                               value="<?= htmlspecialchars($existing['twelfth_college'] ?? '') ?>" required>
                    </div>

                    <div class="col-span-1">
                        <label class="block text-sm font-medium mb-1 opacity-90">Board <span class="text-red-500">*</span></label>
                        <?php
                        $boards12 = ["Karnataka PU Board", "CBSE", "ISC (CISCE)", "NIOS", "IB (DP)", "Cambridge (A Levels)"];
                        $selected12 = $existing['twelfth_board'] ?? '';
                        ?>
                        <select name="twelfth_board" id="twelfth_board" class="w-full px-4 py-3 rounded-xl glass-input outline-none text-black md:text-white" required onchange="toggleTwelfthOther()">
                            <option value="" class="text-black">Select Board</option>
                            <?php foreach ($boards12 as $board): ?>
                                <option value="<?= $board ?>" class="text-black" <?= ($selected12 == $board) ? "selected" : "" ?>><?= $board ?></option>
                            <?php endforeach; ?>
                            <option value="Other" class="text-black" <?= (!in_array($selected12, $boards12) && !empty($selected12)) ? "selected" : "" ?>>Other</option>
                        </select>
                        <input type="text" name="twelfth_board_other" id="twelfth_board_other" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all mt-2" placeholder="Specify Board Name"
                               value="<?= (!in_array($selected12, $boards12) ? htmlspecialchars($selected12) : '') ?>" style="display:none;">
                    </div>
                    
                    <div class="grid grid-cols-3 gap-2 col-span-1">
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">Obtained <span class="text-red-500">*</span></label>
                            <input type="number" name="twelfth_obtained" id="twelfth_obt" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all text-sm" onkeyup="calculatePercentage('twelfth_obt','twelfth_max','twelfth_per')" value="<?= htmlspecialchars($existing['twelfth_obtained'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">Maximum <span class="text-red-500">*</span></label>
                            <input type="number" name="twelfth_max" id="twelfth_max" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all text-sm" onkeyup="calculatePercentage('twelfth_obt','twelfth_max','twelfth_per')" value="<?= htmlspecialchars($existing['twelfth_max'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1 opacity-90 truncate">%</label>
                            <input type="text" name="twelfth_percentage" id="twelfth_per" class="w-full px-3 py-3 rounded-xl glass-input outline-none transition-all glass-panel text-sm font-bold" value="<?= htmlspecialchars($existing['twelfth_percentage'] ?? '') ?>" readonly>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="col-span-1 md:col-span-2 pt-6 border-t glass-divider flex justify-between items-center">
                <a href="personal_details.php" class="px-6 py-3 rounded-xl btn-back-glass transition-all font-medium text-sm flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <button type="submit" class="px-8 py-3 rounded-xl btn-gradient font-bold shadow-lg flex items-center gap-2">
                    Save &amp; Continue <i class="fas fa-arrow-right"></i>
                </button>
            </div>

        </form>
    </div>
</div>

<script>
function calculatePercentage(obtId, maxId, perId) {
    let o = parseFloat(document.getElementById(obtId).value);
    let m = parseFloat(document.getElementById(maxId).value);
    if (o > 0 && m > 0 && o <= m) {
        document.getElementById(perId).value = ((o/m)*100).toFixed(2);
    } else {
        document.getElementById(perId).value = "";
    }
}

function toggleOtherBoard() {
    var board = document.getElementById("tenth_board").value;
    var otherField = document.getElementById("tenth_board_other");
    if (board === "Other") { otherField.style.display = "block"; otherField.required = true; }
    else { otherField.style.display = "none"; otherField.required = false; }
}
function toggleEleventhOther() {
    var board = document.getElementById("eleventh_board").value;
    var otherField = document.getElementById("eleventh_board_other");
    if (board === "Other") { otherField.style.display = "block"; otherField.required = true; }
    else { otherField.style.display = "none"; otherField.required = false; }
}
function toggleTwelfthOther() {
    var board = document.getElementById("twelfth_board").value;
    var otherField = document.getElementById("twelfth_board_other");
    if (board === "Other") { otherField.style.display = "block"; otherField.required = true; }
    else { otherField.style.display = "none"; otherField.required = false; }
}
window.addEventListener("load", function() {
    toggleOtherBoard();
    toggleEleventhOther();
    toggleTwelfthOther();
});
</script>

<?php include 'footer.php'; ?>