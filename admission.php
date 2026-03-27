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
$settings = $settingQuery->fetch_assoc();
$is12thResultOut = ($settings && $settings['value'] == 1);

// Check existing record
$stmtCheck = $conn->prepare("SELECT * FROM admission_info WHERE email=?");
$stmtCheck->bind_param("s", $encryptedEmail);
$stmtCheck->execute();
$result = $stmtCheck->get_result();
$existing = $result->fetch_assoc();
$exists = $result->num_rows > 0;
$stmtCheck->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $degree = $_POST['degree'];
    $integrated = $_POST['integrated_course'] ?? null;
    $hostel = $_POST['hostel_required'];
    $native = $_POST['native_place'] ?? null;
    $transport = $_POST['transport_required'];
    $travel = $_POST['travel_place'] ?? null;

    if ($exists) {
        $stmt = $conn->prepare("
            UPDATE admission_info SET
            degree=?, integrated_course=?,
            hostel_required=?, native_place=?,
            transport_required=?, travel_place=?
            WHERE email=?
        ");
        $stmt->bind_param(
            "sssssss",
            $degree, $integrated,
            $hostel, $native,
            $transport, $travel,
            $encryptedEmail
        );
    } else {
        $stmt = $conn->prepare("
            INSERT INTO admission_info
            (degree, integrated_course,
             hostel_required, native_place,
             transport_required, travel_place, email)
            VALUES (?,?,?,?,?,?,?)
        ");
        $stmt->bind_param(
            "sssssss",
            $degree, $integrated,
            $hostel, $native,
            $transport, $travel,
            $encryptedEmail
        );
    }

    if ($stmt->execute()) {
    // Debug logging
    error_log("DEBUG: is12thResultOut = " . ($is12thResultOut ? 'true' : 'false'));
    if ($is12thResultOut) {
        error_log("DEBUG: Redirecting to document_upload.php");
        header("Location: document_upload.php");
    } else {
        error_log("DEBUG: Redirecting to preview.php");
        header("Location: preview.php");
    }
    exit();
} else {
    die("Database Error: " . $stmt->error);
}
}

$currentStep = 4; // Admission page is step 4

// Build dynamic steps array for the stepper
$steps = [
    1 => ["label" => "Personal info", "icon" => "fa-user"],
    2 => ["label" => "Educational", "icon" => "fa-graduation-cap"],
    3 => ["label" => "Other Details", "icon" => "fa-file-alt"],
    4 => ["label" => "Degree & Facilities", "icon" => "fa-university"],
];
if ($is12thResultOut) {
    $steps[5] = ["label" => "12th Marks Card", "icon" => "fa-cloud-upload-alt"];
    $steps[6] = ["label" => "Preview & Submit", "icon" => "fa-eye"];
} else {
    $steps[5] = ["label" => "Preview & Submit", "icon" => "fa-eye"];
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
                <i class="fas fa-university text-xl"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold">Admission Information</h2>
                <p class="text-sm opacity-80">Step 4 of the Admission Process</p>
            </div>
        </div>

        <form method="POST" class="space-y-8">
            
            <div class="glass-panel p-6 rounded-2xl relative">
                <div class="absolute -top-3 left-6 px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full text-xs font-bold text-black border border-white/20">Course Selection</div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium mb-1 opacity-90">Select Degree *</label>
                        <select name="degree" id="degree" class="w-full px-4 py-3 rounded-xl glass-input outline-none text-black md:text-white" onchange="checkIntegrated()" required>
                            <option value="" class="text-black">Select Degree</option>
                            <?php
                            $degrees = ["BCA", "B.Com", "BBA"];
                            $selectedDegree = $existing['degree'] ?? '';
                            foreach($degrees as $d) {
                                $selected = ($selectedDegree === $d) ? 'selected' : '';
                                echo "<option value=\"$d\" class=\"text-black\" $selected>$d</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-span-1 md:col-span-2" id="integratedDiv" style="display: <?= in_array($existing['degree'] ?? '', ['B.Com', 'BBA']) ? 'block' : 'none' ?>;">
                        <label class="block text-sm font-medium mb-1 opacity-90">Select Integrated Course</label>
                        <select name="integrated_course" id="integrated_course" class="w-full px-4 py-3 rounded-xl glass-input outline-none text-black md:text-white">
                            <option value="" class="text-black">Select Course</option>
                            <?php
                            $courses = ["CA", "CSEET", "CMA – US", "CPAT", "ACCA"];
                            $selectedCourse = $existing['integrated_course'] ?? '';
                            foreach($courses as $c) {
                                $selected = ($selectedCourse === $c) ? 'selected' : '';
                                echo "<option value=\"$c\" class=\"text-black\" $selected>$c</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="glass-panel p-6 rounded-2xl relative">
                <div class="absolute -top-3 left-6 px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full text-xs font-bold text-black border border-white/20">Facilities</div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                    <div class="col-span-1">
                        <label class="block text-sm font-medium mb-2 opacity-90">Hostel Required *</label>
                        <div class="flex items-center gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="hostel_required" value="Yes" class="w-4 h-4 text-orange-500 bg-black/20 focus:ring-orange-500" onclick="checkHostel()" required <?= ($existing['hostel_required'] ?? '') === 'Yes' ? 'checked' : '' ?>> 
                                <span class="text-sm">Yes</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="hostel_required" value="No" class="w-4 h-4 text-orange-500 bg-black/20 focus:ring-orange-500" onclick="checkHostel()" <?= ($existing['hostel_required'] ?? '') === 'No' ? 'checked' : '' ?>> 
                                <span class="text-sm">No</span>
                            </label>
                        </div>
                        <div id="nativeDiv" style="display: <?= ($existing['hostel_required'] ?? '') === 'Yes' ? 'block' : 'none' ?>;" class="mt-3">
                            <label class="block text-sm font-medium mb-1 opacity-90">Native Place</label>
                            <input type="text" name="native_place" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" placeholder="Enter Native Place" value="<?= htmlspecialchars($existing['native_place'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-span-1 border-t glass-divider pt-4 md:border-t-0 md:pt-0 md:border-l md:pl-6">
                        <label class="block text-sm font-medium mb-2 opacity-90">Transport Required *</label>
                        <div class="flex items-center gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="transport_required" value="Yes" class="w-4 h-4 text-orange-500 bg-black/20 focus:ring-orange-500" onclick="checkTransport()" required <?= ($existing['transport_required'] ?? '') === 'Yes' ? 'checked' : '' ?>> 
                                <span class="text-sm">Yes</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="transport_required" value="No" class="w-4 h-4 text-orange-500 bg-black/20 focus:ring-orange-500" onclick="checkTransport()" <?= ($existing['transport_required'] ?? '') === 'No' ? 'checked' : '' ?>> 
                                <span class="text-sm">No</span>
                            </label>
                        </div>
                        <div id="travelDiv" style="display: <?= ($existing['transport_required'] ?? '') === 'Yes' ? 'block' : 'none' ?>;" class="mt-3">
                            <label class="block text-sm font-medium mb-1 opacity-90">Travel Place</label>
                            <input type="text" name="travel_place" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" placeholder="Enter Travel Place" value="<?= htmlspecialchars($existing['travel_place'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t glass-divider flex justify-between items-center">
                <a href="others.php" class="px-6 py-3 rounded-xl btn-back-glass transition-all font-medium text-sm flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <button type="submit" class="px-8 py-3 rounded-xl btn-gradient font-bold shadow-lg flex items-center gap-2">
                    Save & Continue <i class="fas fa-arrow-right"></i>
                </button>
            </div>

        </form>
    </div>
</div>

<script>
function checkIntegrated() {
    let degree = document.getElementById("degree").value;
    let integratedDiv = document.getElementById("integratedDiv");

    if (degree === "B.Com" || degree === "BBA") {
        integratedDiv.style.display = "block";
    } else {
        integratedDiv.style.display = "none";
        document.getElementById("integrated_course").value = "";
    }
}

function checkHostel() {
    let hostel = document.querySelector('input[name="hostel_required"]:checked');
    if(hostel) {
        document.getElementById("nativeDiv").style.display = (hostel.value === "Yes") ? "block" : "none";
        
        let nativeInput = document.getElementById("nativeDiv").querySelector('input');
        if (nativeInput) {
            nativeInput.required = (hostel.value === "Yes");
        }
    }
}

function checkTransport() {
    let transport = document.querySelector('input[name="transport_required"]:checked');
    if(transport) {
        document.getElementById("travelDiv").style.display = (transport.value === "Yes") ? "block" : "none";
        
        let travelInput = document.getElementById("travelDiv").querySelector('input');
        if (travelInput) {
            travelInput.required = (transport.value === "Yes");
        }
    }
}

window.addEventListener("load", function() {
    checkIntegrated();
    checkHostel();
    checkTransport();
});
</script>

<?php include 'footer.php'; ?>