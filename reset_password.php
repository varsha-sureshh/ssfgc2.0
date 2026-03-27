<?php
session_start();
require_once "dbconfig.php";
require_once "test.php";

$step = 1;
$error = "";

/* ================= STEP 1: VERIFY EMAIL ================= */
if (isset($_POST['verify_email'])) {

    $email = trim($_POST['email']);
    $encryptedEmail = encryptEmail($email);

    $stmt = $conn->prepare("SELECT email FROM registered_user WHERE email=?");
    $stmt->bind_param("s", $encryptedEmail);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $_SESSION['reset_email'] = $email;
        $step = 2;
    } else {
        $error = "Email not found.";
    }

    $stmt->close();
}

/* ================= STEP 2: VERIFY MOBILES ================= */
if (isset($_POST['verify_mobile'])) {

    $email = $_SESSION['reset_email'];
    $encryptedEmail = encryptEmail($email);

    $father_mobile = encryptEmail($_POST['father_mobile']);
    $mother_mobile = encryptEmail($_POST['mother_mobile']);

    $stmt = $conn->prepare("
        SELECT mobile_no1, mobile_no2 
        FROM personal_detail 
        WHERE email=?
    ");
    $stmt->bind_param("s", $encryptedEmail);
    $stmt->execute();
    $stmt->bind_result($db_father, $db_mother);

    if ($stmt->fetch()) {

        if ($father_mobile === $db_father && $mother_mobile === $db_mother) {
            $step = 3;
        } else {
            $error = "Mobile verification failed.";
            $step = 2;
        }

    } else {
        $error = "Personal details not found.";
    }

    $stmt->close();
}

/* ================= STEP 3: UPDATE PASSWORD ================= */
if (isset($_POST['update_password'])) {

    $email = $_SESSION['reset_email'];
    $encryptedEmail = encryptEmail($email);

    $newpass = password_hash($_POST['new_password'], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("UPDATE registered_user SET password=? WHERE email=?");
    $stmt->bind_param("ss", $newpass, $encryptedEmail);

    if ($stmt->execute()) {
        unset($_SESSION['reset_email']);
        header("Location: index.php?reset=success");
        exit;
    } else {
        $error = "Password update failed.";
        $step = 3;
    }

    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<style>
body{
    font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#ff6a00,#ee0979,#ff512f);
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
    margin:0;
}

.card{
    background:rgba(255,255,255,0.15);
    backdrop-filter:blur(15px);
    padding:40px;
    border-radius:20px;
    width:100%;
    max-width:420px;
    text-align:center;
    box-shadow:0 20px 50px rgba(0,0,0,0.4);
    color:white;
}

.logo{
    width:90px;
    margin-bottom:15px;
}

input{
    width:100%;
    padding:12px;
    margin:10px 0;
    border:none;
    border-radius:8px;
}

button{
    width:100%;
    padding:12px;
    border:none;
    border-radius:30px;
    font-weight:600;
    background:linear-gradient(45deg,#ff8008,#ffc837);
    cursor:pointer;
}

button:hover{
    opacity:0.9;
}

.error{
    background:#dc3545;
    padding:8px;
    border-radius:6px;
    margin-bottom:10px;
}
</style>
</head>

<body>

<div class="card">

<img src="logo.png" class="logo">

<h3>Password Reset</h3>

<?php if($error): ?>
<div class="error"><?= $error ?></div>
<?php endif; ?>

<?php if($step == 1): ?>

<form method="POST">
<input type="email" name="email" placeholder="Enter Registered Email" required>
<button type="submit" name="verify_email">Verify Email</button>
</form>

<?php elseif($step == 2): ?>

<form method="POST">
<input type="text" name="father_mobile" placeholder="Enter Father Mobile" required>
<input type="text" name="mother_mobile" placeholder="Enter Mother Mobile" required>
<button type="submit" name="verify_mobile">Verify Mobile</button>
</form>

<?php elseif($step == 3): ?>

<form method="POST">
<input type="password" name="new_password" placeholder="Enter New Password" required minlength="6">
<button type="submit" name="update_password">Update Password</button>
</form>

<?php endif; ?>

<br>
<a href="index.php" style="color:white;">Back to Login</a>

</div>

</body>
</html>
