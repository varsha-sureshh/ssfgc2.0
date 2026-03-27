<?php
session_start();
require_once "dbconfig.php";
require_once "test.php";

$error = '';
$redirect = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    $sql = "SELECT email, password FROM registered_user";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $stmt->bind_result($encryptedEmail, $hashed_password);

    $found = false;
    while ($stmt->fetch()) {
        if (decryptEmail($encryptedEmail) === $input_email) {
            $found = true;
            break;
        }
    }
    $stmt->close();

    if ($found && password_verify($password, $hashed_password)) {
        $_SESSION['email'] = $input_email;
        $redirect = true;
    } else {
        $error = "Invalid Email or Password";
    }
}
$conn->close();

$year = date("Y");
$nextYear = substr($year + 1, -2);
$portalYear = $year . "-" . $nextYear;

include 'header.php';
include 'navbar.php';
?>

<div class="flex-grow flex items-center justify-center p-4">
    <div class="glass-card w-full max-w-md p-8 relative overflow-hidden group">
        <!-- Decorative blob -->
        <div class="absolute -top-10 -right-10 w-32 h-32 bg-yellow-400 rounded-full mix-blend-multiply filter blur-2xl opacity-50 group-hover:opacity-70 transition-opacity"></div>
        
        <div class="relative z-10">
            <div class="flex justify-center mb-6">
                <!-- Using FontAwesome icon as a placeholder if logo.png doesn't load/look good -->
                <!-- <img src="logo.png" class="h-20 object-contain drop-shadow-lg"> -->
                <div class="w-16 h-16 glass-icon-bg rounded-full flex items-center justify-center backdrop-blur-sm border border-black/10 dark:border-white/30">
                    <i class="fas fa-university text-3xl text-slate-800 dark:text-white"></i>
                </div>
            </div>

            <h2 class="text-2xl font-bold text-center mb-2">Welcome Back</h2>
            <p class="text-center text-sm opacity-80 mb-8">Admission Portal <?php echo $portalYear; ?></p>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1 opacity-90">Email Address</label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-white/60"></i>
                        <input type="email" name="email" placeholder="Enter Email ID" required 
                               class="w-full pl-10 pr-4 py-3 rounded-xl glass-input outline-none transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1 opacity-90">Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-white/60"></i>
                        <input type="password" name="password" placeholder="Enter Password" required 
                               class="w-full pl-10 pr-4 py-3 rounded-xl glass-input outline-none transition-all">
                    </div>
                </div>

                <div class="flex justify-end mt-2">
                    <a href="reset_password.php" class="text-xs font-semibold hover:underline opacity-80 hover:opacity-100 transition-opacity">Forgot Password?</a>
                </div>

                <button type="submit" class="w-full mt-6 py-3 rounded-xl btn-gradient text-sm shadow-lg flex items-center justify-center gap-2">
                    <span>Login Securely</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </button>
            </form>

            <div class="mt-8 text-center border-t glass-divider pt-6">
                <p class="text-sm opacity-80">
                    New User? <a href="register.php" class="font-bold hover:underline ml-1">Register Here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php if(isset($_GET['registered']) && $_GET['registered'] == 'success'): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if(typeof showToast === 'function') {
        showToast('success', 'Registration successful! Please login.');
    }
});
</script>
<?php endif; ?>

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
        showToast('success', 'Login successful!');
        setTimeout(() => { window.location.href = 'index1.php'; }, 1000);
    } else {
        window.location.href = 'index1.php';
    }
});
</script>
<?php endif; ?>

<?php include 'footer.php'; ?>
