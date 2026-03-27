<?php
require_once "dbconfig.php";
require_once "test.php";

session_start();

// Check if email is provided via POST (from your form) or GET (for backward compatibility)
if(isset($_POST['email'])) {
    $email = $_POST['email'];
} elseif(isset($_GET['email'])) {
    $email = $_GET['email'];
} else {
    echo "<script>alert('No student selected'); window.location='admin.php';</script>";
    exit;
}

// Sanitize email
$email = mysqli_real_escape_string($conn, $email);

// Handle form submission
if(isset($_POST['update_student'])) {

    // Get form data
    $student_name = $_POST['student_name'];
    $mobile_no1 = $_POST['mobile_no1'];
    $hostel_required = $_POST['hostel_required'];
    $native_place = $_POST['native_place'] ?? '';
    $transport_required = $_POST['transport_required'];
    $travel_place = $_POST['travel_place'] ?? '';
    $degree = $_POST['degree'];
    $integrated_course = $_POST['integrated_course'] ?? '';

    // Validate mobile number
    if (!preg_match("/^[0-9]{10}$/", $mobile_no1)) {
        echo "<script>alert('❌ Mobile number must be exactly 10 digits.'); window.history.back();</script>";
        exit;
    }

    // ENCRYPT mobile before saving
    $encrypted_mobile = encryptEmail($mobile_no1);
    
    // ENCRYPT name and other fields if they are encrypted in DB
    // Check if name is encrypted in DB
    $check_query = "SELECT student_name FROM personal_detail WHERE email='$email'";
    $check_result = mysqli_query($conn, $check_query);
    $check_row = mysqli_fetch_assoc($check_result);
    
    // If the existing name looks encrypted, encrypt the new one
    if($check_row && preg_match('/^[A-Za-z0-9+\/=]+$/', $check_row['student_name']) && strlen($check_row['student_name']) > 10) {
        $encrypted_name = encryptEmail($student_name);
    } else {
        $encrypted_name = $student_name;
    }

    // Update personal_detail table
    $check_pd = mysqli_query($conn, "SELECT * FROM personal_detail WHERE email='$email'");

    if(mysqli_num_rows($check_pd) > 0) {
        // Update existing
        $pd_query = "UPDATE personal_detail SET 
                    student_name='$encrypted_name',
                    mobile_no1='$encrypted_mobile'
                    WHERE email='$email'";
    } else {
        // Insert new
        $pd_query = "INSERT INTO personal_detail (email, student_name, mobile_no1) 
                    VALUES ('$email', '$encrypted_name', '$encrypted_mobile')";
    }
    
    if(!mysqli_query($conn, $pd_query)) {
        echo "<script>alert('Error updating personal details: " . mysqli_error($conn) . "');</script>";
        exit;
    }

    // Update or Insert into admission_info table
    $check_ai = mysqli_query($conn, "SELECT * FROM admission_info WHERE email='$email'");
    $ai_exists = mysqli_num_rows($check_ai) > 0;

    if($ai_exists) {
        // Update existing
        $ai_query = "UPDATE admission_info SET 
                    degree='$degree',
                    integrated_course='$integrated_course',
                    hostel_required='$hostel_required',
                    native_place='$native_place',
                    transport_required='$transport_required',
                    travel_place='$travel_place'
                    WHERE email='$email'";
    } else {
        // Insert new
        $ai_query = "INSERT INTO admission_info 
                    (degree, integrated_course, hostel_required, native_place, transport_required, travel_place, email) 
                    VALUES ('$degree', '$integrated_course', '$hostel_required', '$native_place', '$transport_required', '$travel_place', '$email')";
    }

    if(mysqli_query($conn, $ai_query)) {
        echo "<script>alert('✅ Student record updated successfully!'); window.location='admin.php';</script>";
    } else {
        echo "<script>alert('❌ Error updating admission info: " . mysqli_error($conn) . "');</script>";
    }
}

// Fetch existing data from both tables
$query = "SELECT 
          ru.*,
          pd.student_name,
          pd.mobile_no1,
          ai.degree,
          ai.integrated_course,
          ai.hostel_required,
          ai.native_place,
          ai.transport_required,
          ai.travel_place
          FROM registered_user ru
          LEFT JOIN personal_detail pd ON ru.email = pd.email
          LEFT JOIN admission_info ai ON ru.email = ai.email
          WHERE ru.email = '$email'";

$result = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($result);

if(!$data) {
    echo "<script>alert('Student not found'); window.location='admin.php';</script>";
    exit;
}

// DECRYPT data for display
$student_name_display = !empty($data['student_name']) ? decryptEmail($data['student_name']) : '';
$mobile_display = !empty($data['mobile_no1']) ? decryptEmail($data['mobile_no1']) : '';
$email_display = !empty($data['email']) ? decryptEmail($data['email']) : '';

// If decryption returns garbage, show original
if(strlen($student_name_display) > 50 || !preg_match('/^[ -~]+$/', $student_name_display)) {
    $student_name_display = $data['student_name'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Student - Admission Dashboard</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f1f5f9;
            padding: 2rem;
            color: #1e293b;
        }
        
        .container {
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* Header */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(145deg, #1e2b5e, #f97316);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .back-btn {
            background: white;
            padding: 0.6rem 1.5rem;
            border-radius: 40px;
            text-decoration: none;
            color: #1e293b;
            font-weight: 500;
            border: 1px solid #e2e8f0;
            transition: all 0.2s;
        }
        
        .back-btn:hover {
            background: #f97316;
            color: white;
        }
        
        /* Info Card */
        .info-card {
            background: white;
            border-radius: 24px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 10px 25px -12px rgba(0,0,0,0.1);
        }
        
        .student-badge {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(145deg, #f97316, #fb923c);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
        }
        
        .details h3 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 0.3rem;
        }
        
        .details p {
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Form Section */
        .form-section {
            background: white;
            border-radius: 24px;
            padding: 1.8rem;
            margin-bottom: 1.5rem;
        }
        
        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #f97316;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.2rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }
        
        .form-group label {
            font-weight: 600;
            color: #475569;
            font-size: 0.9rem;
        }
        
        .form-control, .form-select {
            padding: 0.8rem 1rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 16px;
            font-size: 0.95rem;
            background: #f8fafc;
            transition: all 0.2s;
        }
        
        .form-control:focus, .form-select:focus {
            outline: none;
            border-color: #f97316;
            box-shadow: 0 0 0 3px rgba(249,115,22,0.1);
        }
        
        .radio-group {
            display: flex;
            gap: 1.5rem;
            padding: 0.5rem 0;
        }
        
        .radio-group label {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-weight: normal;
            cursor: pointer;
        }
        
        /* Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }
        
        .btn {
            padding: 0.9rem 2rem;
            border-radius: 40px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background: #f97316;
            color: white;
        }
        
        .btn-primary:hover {
            background: #ea580c;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px #f97316;
        }
        
        .btn-secondary {
            background: #f1f5f9;
            color: #334155;
        }
        
        .btn-secondary:hover {
            background: #e2e8f0;
        }
        
        /* Mobile hint */
        .mobile-hint {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 0.2rem;
        }
        
        /* Hidden fields */
        .hidden {
            display: none;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            body { padding: 1rem; }
            .page-header { flex-direction: column; align-items: flex-start; }
        }
    </style>
    
    <script>
        function checkIntegrated() {
            let degree = document.getElementById("degree").value;
            let integratedDiv = document.getElementById("integratedDiv");
            integratedDiv.style.display = (degree === "B.Com" || degree === "BBA") ? "block" : "none";
        }
        
        function checkHostel() {
            let hostel = document.querySelector('input[name="hostel_required"]:checked');
            if(hostel) {
                document.getElementById("nativeDiv").style.display = (hostel.value === "Yes") ? "block" : "none";
            }
        }
        
        function checkTransport() {
            let transport = document.querySelector('input[name="transport_required"]:checked');
            if(transport) {
                document.getElementById("travelDiv").style.display = (transport.value === "Yes") ? "block" : "none";
            }
        }
        
        function validateMobile() {
            let mobile = document.getElementById("mobile");
            let value = mobile.value.replace(/\D/g, '');
            if(value.length > 10) value = value.slice(0, 10);
            mobile.value = value;
        }
        
        window.onload = function() {
            checkIntegrated();
            checkHostel();
            checkTransport();
        }
    </script>
</head>
<body>
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fa-regular fa-pen-to-square"></i> 
                Edit Student
            </h1>
            <a href="admin.php" class="back-btn">
                 Back
            </a>
        </div>
        
        <!-- Student Info Card -->
        <div class="info-card">
            <div class="student-badge">
                <div class="avatar">
                    <i class="fa-regular fa-user"></i>
                </div>
                <div class="details">
                    <h3><?php echo htmlspecialchars($student_name_display); ?></h3>
                    <p>
                        <i class="fa-regular fa-envelope"></i> 
                        <?php echo htmlspecialchars($email_display); ?>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Edit Form -->
        <form method="POST">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            
            <!-- Basic Details -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fa-regular fa-user"></i> Basic Details
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="student_name" class="form-control" 
                               value="<?php echo htmlspecialchars($student_name_display); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Mobile Number</label>
                        <input type="text" name="mobile_no1" id="mobile" class="form-control" 
                               value="<?php echo htmlspecialchars($mobile_display); ?>" 
                               oninput="validateMobile()" maxlength="10" required>
                        <div class="mobile-hint">
                             10 digits only
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Course Details -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fa-regular fa-graduation-cap"></i> Course Details
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Degree</label>
                        <select name="degree" id="degree" class="form-select" onchange="checkIntegrated()" required>
                            <option value="">Select Degree</option>
                            <option value="BCA" <?php echo ($data['degree'] ?? '') == 'BCA' ? 'selected' : ''; ?>>BCA</option>
                            <option value="B.Com" <?php echo ($data['degree'] ?? '') == 'B.Com' ? 'selected' : ''; ?>>B.Com</option>
                            <option value="BBA" <?php echo ($data['degree'] ?? '') == 'BBA' ? 'selected' : ''; ?>>BBA</option>
                        </select>
                    </div>
                    
                    <div id="integratedDiv" class="form-group" style="<?php echo (($data['degree'] ?? '') == 'B.Com' || ($data['degree'] ?? '') == 'BBA') ? 'display:block;' : 'display:none;'; ?>">
                        <label>Integrated Course</label>
                        <select name="integrated_course" class="form-select">
                            <option value="">Select Course</option>
                            <option value="CA" <?php echo ($data['integrated_course'] ?? '') == 'CA' ? 'selected' : ''; ?>>CA</option>
                            <option value="CSEET" <?php echo ($data['integrated_course'] ?? '') == 'CSEET' ? 'selected' : ''; ?>>CSEET</option>
                            <option value="CMA – US" <?php echo ($data['integrated_course'] ?? '') == 'CMA – US' ? 'selected' : ''; ?>>CMA – US</option>
                            <option value="CPAT" <?php echo ($data['integrated_course'] ?? '') == 'CPAT' ? 'selected' : ''; ?>>CPAT</option>
                            <option value="ACCA" <?php echo ($data['integrated_course'] ?? '') == 'ACCA' ? 'selected' : ''; ?>>ACCA</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Hostel Details -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fa-regular fa-building"></i> Hostel Details
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Hostel Required?</label>
                        <div class="radio-group">
                            <label>
                                <input type="radio" name="hostel_required" value="Yes" 
                                       <?php echo ($data['hostel_required'] ?? '') == 'Yes' ? 'checked' : ''; ?> 
                                       onclick="checkHostel()" required> Yes
                            </label>
                            <label>
                                <input type="radio" name="hostel_required" value="No" 
                                       <?php echo ($data['hostel_required'] ?? '') == 'No' ? 'checked' : ''; ?> 
                                       onclick="checkHostel()"> No
                            </label>
                        </div>
                    </div>
                    
                    <div id="nativeDiv" class="form-group" style="<?php echo ($data['hostel_required'] ?? '') == 'Yes' ? 'display:block;' : 'display:none;'; ?>">
                        <label>Native Place</label>
                        <input type="text" name="native_place" class="form-control" 
                               value="<?php echo htmlspecialchars($data['native_place'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Transport Details -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fa-regular fa-bus"></i> Transport Details
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Transport Required?</label>
                        <div class="radio-group">
                            <label>
                                <input type="radio" name="transport_required" value="Yes" 
                                       <?php echo ($data['transport_required'] ?? '') == 'Yes' ? 'checked' : ''; ?> 
                                       onclick="checkTransport()" required> Yes
                            </label>
                            <label>
                                <input type="radio" name="transport_required" value="No" 
                                       <?php echo ($data['transport_required'] ?? '') == 'No' ? 'checked' : ''; ?> 
                                       onclick="checkTransport()"> No
                            </label>
                        </div>
                    </div>
                    
                    <div id="travelDiv" class="form-group" style="<?php echo ($data['transport_required'] ?? '') == 'Yes' ? 'display:block;' : 'display:none;'; ?>">
                        <label>Travel Place</label>
                        <input type="text" name="travel_place" class="form-control" 
                               value="<?php echo htmlspecialchars($data['travel_place'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="admin.php" class="btn btn-secondary">
                    <i class="fa-regular fa-times"></i> Cancel
                </a>
                <button type="submit" name="update_student" class="btn btn-primary">
                    <i class="fa-regular fa-floppy-disk"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</body>
</html>