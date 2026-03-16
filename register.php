<?php
// register.php
require_once 'config/database.php';
require_once 'config/session.php';

// Redirect if already logged in
if (SessionManager::isLoggedIn()) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $course = trim($_POST['course'] ?? '');
    $year_level = intval($_POST['year_level'] ?? 1);
    
    // Validate inputs
    $errors = [];
    
    if (empty($first_name)) $errors[] = "First name is required";
    if (empty($last_name)) $errors[] = "Last name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    if (empty($password)) $errors[] = "Password is required";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match";
    if (empty($course)) $errors[] = "Course is required";
    if ($year_level < 1 || $year_level > 5) $errors[] = "Invalid year level";
    
    // Check if email already exists
    if (empty($errors)) {
        $check_query = "SELECT id FROM users WHERE email = :email";
        $stmt = $db->prepare($check_query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $errors[] = "Email already registered";
        }
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $profile_image = 'default-avatar.jpg';
            
            // Insert into users table
            $user_query = "INSERT INTO users (user_type, email, password, first_name, last_name, profile_image) 
                          VALUES ('student', :email, :password, :first_name, :last_name, :profile_image)";
            $stmt = $db->prepare($user_query);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':profile_image', $profile_image);
            $stmt->execute();
            
            $user_id = $db->lastInsertId();
            
            // Insert into students table
            $student_query = "INSERT INTO students (user_id, course, year_level) 
                             VALUES (:user_id, :course, :year_level)";
            $stmt = $db->prepare($student_query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':course', $course);
            $stmt->bindParam(':year_level', $year_level);
            $stmt->execute();
            
            $db->commit();
            
            $success = "Registration successful! You can now login.";
            
            // Clear POST data
            $_POST = [];
            
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
    
    if (!empty($errors)) {
        $error = implode("<br>", $errors);
    }
}

// Get list of courses for dropdown
$courses = [
    'BS Information Technology',
    'BS Computer Science',
    'BS Engineering',
    'BS Business Administration',
    'BS Education',
    'BS Arts and Sciences',
    'BS Accountancy',
    'BS Hospitality Management',
    'BS Tourism Management'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - Faculty Evaluation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9ca3af;
        }
        .password-toggle:hover {
            color: #3b82f6;
        }
    </style>
</head>
<body class="min-h-screen bg-gray-50">
    <div class="max-w-2xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <span class="material-icons text-5xl text-blue-600 mb-2">school</span>
            <h1 class="text-3xl font-bold text-gray-900">One Cainta College</h1>
            <p class="text-gray-600">Student Registration</p>
        </div>
        
        <!-- Messages -->
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php echo $success; ?>
                <div class="mt-2">
                    <a href="login.php" class="text-green-800 font-semibold hover:underline">Click here to login →</a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Registration Form -->
        <div class="bg-white rounded-xl shadow-lg p-8 border border-gray-100">
            <form method="POST" class="space-y-6" onsubmit="return validateForm()">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Enter first name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Enter last name">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                    <div class="relative">
                        <span class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">email</span>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="your.email@onecainta.edu.ph">
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Password *</label>
                        <div class="relative">
                            <span class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">lock</span>
                            <input type="password" name="password" id="password" required
                                   class="w-full pl-10 pr-10 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Min. 6 characters">
                            <span class="material-icons password-toggle" onclick="togglePassword('password')">visibility</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirm Password *</label>
                        <div class="relative">
                            <span class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">lock</span>
                            <input type="password" name="confirm_password" id="confirm_password" required
                                   class="w-full pl-10 pr-10 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Re-enter password">
                            <span class="material-icons password-toggle" onclick="togglePassword('confirm_password')">visibility</span>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Course *</label>
                        <select name="course" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course; ?>" <?php echo (isset($_POST['course']) && $_POST['course'] === $course) ? 'selected' : ''; ?>>
                                    <?php echo $course; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Year Level *</label>
                        <select name="year_level" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select Year</option>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo (isset($_POST['year_level']) && $_POST['year_level'] == $i) ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>st Year
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex items-start gap-3">
                        <span class="material-icons text-blue-600">info</span>
                        <div>
                            <p class="text-sm text-blue-700 font-medium">Registration Information</p>
                            <p class="text-xs text-blue-600 mt-1">
                                By registering, you agree to the terms and conditions of the Faculty Evaluation System.
                                Your account will be activated immediately.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center gap-4">
                    <button type="submit" 
                            class="flex-1 bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition-colors font-medium flex items-center justify-center gap-2">
                        <span class="material-icons">how_to_reg</span>
                        Register
                    </button>
                    <a href="login.php" 
                       class="flex-1 bg-gray-100 text-gray-700 py-3 rounded-lg hover:bg-gray-200 transition-colors font-medium text-center">
                        Back to Login
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Footer -->
        <p class="text-center text-sm text-gray-500 mt-6">© 2026 One Cainta College. All rights reserved.</p>
    </div>
    
    <script>
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = event.currentTarget;
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.textContent = 'visibility_off';
            } else {
                input.type = 'password';
                icon.textContent = 'visibility';
            }
        }
        
        function validateForm() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (password.length < 6) {
                alert('Password must be at least 6 characters long!');
                return false;
            }
            
            if (password !== confirm) {
                alert('Passwords do not match!');
                return false;
            }
            
            return true;
        }
    </script>
</body>
</html>