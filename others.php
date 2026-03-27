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

// Fetch global setting for 12th results
$settingQuery = $conn->query("SELECT is_12th_result_out FROM settings WHERE id = 1");
$settings = $settingQuery->fetch_assoc();
$is12thResultOut = ($settings['is_12th_result_out'] ?? 0) == 1;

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
$currentStep = 3; // This page is step 3

// Check existing record
$stmtCheck = $conn->prepare("SELECT * FROM other_information WHERE email=?");
$stmtCheck->bind_param("s", $encryptedEmail);
$stmtCheck->execute();
$result = $stmtCheck->get_result();
$existing = $result->fetch_assoc();
$exists = $result->num_rows > 0;
$stmtCheck->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $sports_interest = $_POST['sports_interest'];
    $ncc = $_POST['ncc'];
    $nss = $_POST['nss'];
    $cultural_interest = $_POST['cultural_interest'];
    $other_interest = $_POST['other_interest'];
    $other_specify = $_POST['other_specify'] ?? null;

    $sports_prize = $_POST['sports_prize'];
    $cultural_prize = $_POST['cultural_prize'];
    $literature_prize = $_POST['literature_prize'];
    $technical_prize = $_POST['technical_prize'];
    $other_prize = $_POST['other_prize'];
    $prize_specify = $_POST['prize_specify'] ?? null;

    if ($exists) {
        $stmt = $conn->prepare("
            UPDATE other_information SET
            sports_interest=?, ncc=?, nss=?, cultural_interest=?, other_interest=?, other_specify=?,
            sports_prize=?, cultural_prize=?, literature_prize=?, technical_prize=?, other_prize=?, prize_specify=?
            WHERE email=?
        ");
        $stmt->bind_param(
            "sssssssssssss",
            $sports_interest, $ncc, $nss, $cultural_interest, $other_interest, $other_specify,
            $sports_prize, $cultural_prize, $literature_prize, $technical_prize, $other_prize, $prize_specify,
            $encryptedEmail
        );
    } else {
        $stmt = $conn->prepare("
            INSERT INTO other_information
            (sports_interest, ncc, nss, cultural_interest, other_interest, other_specify,
             sports_prize, cultural_prize, literature_prize, technical_prize, other_prize, prize_specify, email)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->bind_param(
            "sssssssssssss",
            $sports_interest, $ncc, $nss, $cultural_interest, $other_interest, $other_specify,
            $sports_prize, $cultural_prize, $literature_prize, $technical_prize, $other_prize, $prize_specify,
            $encryptedEmail
        );
    }

    if ($stmt->execute()) {
        header("Location: admission.php");
        exit();
    } else {
        die("Database Error: " . $stmt->error);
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
                <i class="fas fa-star text-xl"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold">Other Information</h2>
                <p class="text-sm opacity-80">Step 3 of the Admission Process</p>
            </div>
        </div>

        <form method="POST" class="space-y-8">
            
            <div class="glass-panel p-6 rounded-2xl relative">
                <div class="absolute -top-3 left-6 px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full text-xs font-bold text-black border border-white/20">Interests & Passions</div>
                
                <?php
                function yesNo($name, $existingValue) {
                    $yesChecked = ($existingValue === 'Yes') ? 'checked' : '';
                    $noChecked  = ($existingValue === 'No')  ? 'checked' : '';
                    echo "
                    <div class='flex items-center gap-4'>
                        <label class='flex items-center gap-2 cursor-pointer'>
                            <input type='radio' name='$name' value='Yes' class='w-4 h-4 text-orange-500 bg-black/20 focus:ring-orange-500' onclick=\"toggleSpecify('$name','{$name}_div')\" required $yesChecked>
                            <span class='text-sm'>Yes</span>
                        </label>
                        <label class='flex items-center gap-2 cursor-pointer'>
                            <input type='radio' name='$name' value='No' class='w-4 h-4 text-orange-500 bg-black/20 focus:ring-orange-500' onclick=\"toggleSpecify('$name','{$name}_div')\" required $noChecked>
                            <span class='text-sm'>No</span>
                        </label>
                    </div>";
                }
                ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                    <div class="flex flex-col justify-center border-b glass-divider pb-4 md:border-b-0 md:pb-0">
                        <label class="block text-sm font-medium mb-2 opacity-90">1. Sports</label>
                        <?php yesNo("sports_interest", $existing['sports_interest'] ?? ''); ?>
                    </div>
                    <div class="flex flex-col justify-center border-b glass-divider pb-4 md:border-b-0 md:pb-0">
                        <label class="block text-sm font-medium mb-2 opacity-90">2. NCC</label>
                        <?php yesNo("ncc", $existing['ncc'] ?? ''); ?>
                    </div>
                    <div class="flex flex-col justify-center border-b glass-divider pb-4 md:border-b-0 md:pb-0">
                        <label class="block text-sm font-medium mb-2 opacity-90">3. NSS</label>
                        <?php yesNo("nss", $existing['nss'] ?? ''); ?>
                    </div>
                    <div class="flex flex-col justify-center border-b glass-divider pb-4 md:border-b-0 md:pb-0">
                        <label class="block text-sm font-medium mb-2 opacity-90">4. Cultural</label>
                        <?php yesNo("cultural_interest", $existing['cultural_interest'] ?? ''); ?>
                    </div>
                    <div class="flex flex-col justify-center col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium mb-2 opacity-90">5. Others</label>
                        <?php yesNo("other_interest", $existing['other_interest'] ?? ''); ?>
                        <div id="other_interest_div" style="display: <?= ($existing['other_interest'] ?? '') === 'Yes' ? 'block' : 'none' ?>;" class="mt-3">
                            <input type="text" name="other_specify" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" placeholder="Specify your other interests" value="<?= htmlspecialchars($existing['other_specify'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="glass-panel p-6 rounded-2xl relative">
                <div class="absolute -top-3 left-6 px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full text-xs font-bold text-black border border-white/20">Areas of Achievement</div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                    <div class="flex flex-col justify-center border-b glass-divider pb-4 md:border-b-0 md:pb-0">
                        <label class="block text-sm font-medium mb-2 opacity-90">1. Sports</label>
                        <?php yesNo("sports_prize", $existing['sports_prize'] ?? ''); ?>
                    </div>
                    <div class="flex flex-col justify-center border-b glass-divider pb-4 md:border-b-0 md:pb-0">
                        <label class="block text-sm font-medium mb-2 opacity-90">2. Cultural</label>
                        <?php yesNo("cultural_prize", $existing['cultural_prize'] ?? ''); ?>
                    </div>
                    <div class="flex flex-col justify-center border-b glass-divider pb-4 md:border-b-0 md:pb-0">
                        <label class="block text-sm font-medium mb-2 opacity-90">3. Literature</label>
                        <?php yesNo("literature_prize", $existing['literature_prize'] ?? ''); ?>
                    </div>
                    <div class="flex flex-col justify-center border-b glass-divider pb-4 md:border-b-0 md:pb-0">
                        <label class="block text-sm font-medium mb-2 opacity-90">4. Tech & Innovation</label>
                        <?php yesNo("technical_prize", $existing['technical_prize'] ?? ''); ?>
                    </div>
                    <div class="flex flex-col justify-center col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium mb-2 opacity-90">5. Others</label>
                        <?php yesNo("other_prize", $existing['other_prize'] ?? ''); ?>
                        <div id="other_prize_div" style="display: <?= ($existing['other_prize'] ?? '') === 'Yes' ? 'block' : 'none' ?>;" class="mt-3">
                            <input type="text" name="prize_specify" class="w-full px-4 py-3 rounded-xl glass-input outline-none transition-all" placeholder="Specify your other achievements" value="<?= htmlspecialchars($existing['prize_specify'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t glass-divider flex justify-between items-center">
                <a href="educational_details.php" class="px-6 py-3 rounded-xl btn-back-glass transition-all font-medium text-sm flex items-center gap-2">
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
function toggleSpecify(radioName, divId){
    let group = document.querySelector('input[name="'+radioName+'"]:checked');
    if(group) {
        let val = group.value;
        document.getElementById(divId).style.display = (val === "Yes") ? "block" : "none";
        
        let specifyInput = document.getElementById(divId).querySelector('input');
        if (specifyInput) {
            specifyInput.required = (val === "Yes");
        }
    }
}

window.addEventListener("load", function() {
    toggleSpecify('other_interest', 'other_interest_div');
    toggleSpecify('other_prize', 'other_prize_div');
});
</script>

<?php include 'footer.php'; ?>