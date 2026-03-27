<?php
session_start();
require_once "dbconfig.php";
require_once "test.php";

$error = '';
$redirect = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $name  = trim($_POST['name']);
    $mobile = trim($_POST['mobile']);
    $encryptedMobile = encryptEmail($mobile);   // use the same encryption function as for email
    $raw_password = $_POST['password'];
    $encryptedEmail = encryptEmail($email);

    // Basic mobile validation
    if (!preg_match('/^[0-9]{10,15}$/', $mobile)) {
        $error = "Please enter a valid mobile number (10-15 digits).";
    } elseif (strlen($raw_password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $password = password_hash($raw_password, PASSWORD_BCRYPT);

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM registered_user WHERE email=?");
        $stmt->bind_param("s", $encryptedEmail);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "E-mail already registered. Please login.";
        } else {
            $stmt->close();
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO registered_user (email, password, name, mobile) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $encryptedEmail, $password, $name, $encryptedMobile);

            if ($stmt->execute()) {
                // Get the new user's ID
                $userId = $stmt->insert_id;

                // Generate admission number based on ID and current year
                $year = date("Y");
                $admissionNumber = "GS5SSSFGC" . $year . "-" . str_pad($userId, 4, '0', STR_PAD_LEFT);

                // Update the user with the admission number
                $updateStmt = $conn->prepare("UPDATE registered_user SET admission_number = ? WHERE id = ?");
                $updateStmt->bind_param("si", $admissionNumber, $userId);
                $updateStmt->execute();
                $updateStmt->close();

                $redirect = true;
            } else {
                $error = "Registration failed. Try again.";
            }
        }
    }
    if(isset($stmt)) $stmt->close();
    $conn->close();
}

$year = date("Y");
$nextYear = substr($year + 1, -2);
$portalYear = $year . "-" . $nextYear;

include 'header.php';
include 'navbar.php';
?>

<div class="flex-grow flex items-center justify-center p-4">
    <div class="glass-card w-full max-w-md p-8 relative overflow-hidden group">
        <!-- Decorative blob -->
        <div class="absolute -top-10 -left-10 w-32 h-32 bg-pink-500 rounded-full mix-blend-multiply filter blur-2xl opacity-50 group-hover:opacity-70 transition-opacity"></div>
        
        <div class="relative z-10">
            <div class="flex justify-center mb-6">
                <div class="w-16 h-16 glass-icon-bg rounded-full flex items-center justify-center backdrop-blur-sm border border-black/10 dark:border-white/30">
                    <i class="fas fa-user-plus text-3xl text-slate-800 dark:text-white"></i>
                </div>
            </div>

            <h2 class="text-2xl font-bold text-center mb-2">Create Account</h2>
            <p class="text-center text-sm opacity-80 mb-8">Join the Admission Portal <?php echo $portalYear; ?></p>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1 opacity-90">Full Name</label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-white/60"></i>
                        <input type="text" name="name" placeholder="Enter Full Name" required 
                               class="w-full pl-10 pr-4 py-3 rounded-xl glass-input outline-none transition-all">
                    </div>
                </div>

                <!-- Mobile Number Field -->
                <div>
                    <label class="block text-sm font-medium mb-1 opacity-90">Mobile Number</label>
                    <div class="relative">
                        <i class="fas fa-phone-alt absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-white/60"></i>
                        <input type="tel" name="mobile" placeholder="Enter 10-digit mobile number" required 
                               pattern="[0-9]{10,15}" title="Please enter 10-15 digits only"
                               class="w-full pl-10 pr-4 py-3 rounded-xl glass-input outline-none transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1 opacity-90">Email Address</label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-white/60"></i>
                        <input type="email" name="email" placeholder="Enter Valid Email" required 
                               class="w-full pl-10 pr-4 py-3 rounded-xl glass-input outline-none transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1 opacity-90">Create Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-white/60"></i>
                        <input type="password" name="password" id="reg_password" placeholder="Min 6 Characters" required minlength="6"
                               class="w-full pl-10 pr-10 py-3 rounded-xl glass-input outline-none transition-all">
                        <i class="fas fa-eye absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-white/60 cursor-pointer hover:text-black dark:hover:text-white transition-opacity" id="toggleRegPassword" onclick="togglePasswordVisibility('reg_password', 'toggleRegPassword')"></i>
                    </div>
                </div>

                <button type="submit" class="w-full mt-6 py-3 rounded-xl btn-gradient text-sm shadow-lg flex items-center justify-center gap-2">
                    <span>Register Now</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </button>
            </form>

            <div class="mt-8 text-center border-t glass-divider pt-6">
                <p class="text-sm opacity-80">
                    Already Registered? <a href="index.php" class="font-bold hover:underline ml-1">Login Here</a>
                </p>
            </div>
        </div>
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

<?php if($redirect): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if(typeof showToast === 'function') {
        showToast('success', 'Registration successful! Redirecting to login...');
        setTimeout(() => { window.location.href = 'index.php?registered=success'; }, 1500);
    } else {
        window.location.href = 'index.php?registered=success';
    }
});
</script>
<?php endif; ?>

<?php include 'footer.php'; ?>