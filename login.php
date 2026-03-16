<?php
// login.php
require_once 'config/database.php';
require_once 'config/session.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? 'student';
    
    $query = "SELECT * FROM users WHERE email = :email AND user_type = :user_type";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':user_type', $user_type);
    $stmt->execute();
    
    if ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Use password_verify for hashed passwords
        if (password_verify($password, $user['password'])) {
            SessionManager::setUser($user);
            
            // Redirect based on user type
            switch($user['user_type']) {
                case 'admin':
                    header("Location: admin/dashboard.php");
                    break;
                case 'faculty':
                    header("Location: faculty/dashboard.php");
                    break;
                case 'student':
                    header("Location: student/dashboard.php");
                    break;
            }
            exit();
        } else {
            $error = 'Invalid password';
        }
    } else {
        $error = 'User not found';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Faculty Evaluation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="min-h-screen flex">
    <!-- Left Side - Hero Image -->
    <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden">
        <img src="assets/images/college.jpg" alt="College Campus" class="absolute inset-0 w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-br from-blue-900/80 to-indigo-900/80 flex items-center justify-center">
            <div class="text-white text-center px-12">
                <span class="material-icons text-7xl mb-6">school</span>
                <h1 class="text-5xl font-bold mb-4">One Cainta College</h1>
                <p class="text-xl">Faculty Evaluation System</p>
                <p class="mt-4 text-blue-100">Excellence in Education Through Continuous Assessment</p>
            </div>
        </div>
    </div>

    <!-- Right Side - Login Form -->
    <div class="flex-1 flex items-center justify-center p-8 bg-white">
        <div class="w-full max-w-md">
            <div class="text-center mb-8 lg:hidden">
                <span class="material-icons text-6xl text-blue-600 mb-4">school</span>
                <h1 class="text-3xl font-bold text-gray-900">One Cainta College</h1>
                <p class="text-gray-600 mt-2">Faculty Evaluation System</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-lg p-8 border border-gray-100">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">Welcome Back</h2>
                
                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Login As</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" onclick="setUserType('student')" class="user-type-btn py-2 px-4 rounded-lg border-2 transition-all border-blue-600 bg-blue-50 text-blue-600" data-type="student">Student</button>
                            <button type="button" onclick="setUserType('faculty')" class="user-type-btn py-2 px-4 rounded-lg border-2 transition-all border-gray-200 text-gray-600 hover:border-gray-300" data-type="faculty">Faculty</button>
                            <button type="button" onclick="setUserType('admin')" class="user-type-btn py-2 px-4 rounded-lg border-2 transition-all border-gray-200 text-gray-600 hover:border-gray-300" data-type="admin">Admin</button>
                        </div>
                        <input type="hidden" name="user_type" id="user_type" value="student">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                        <div class="relative">
                            <span class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">email</span>
                            <input type="email" name="email" placeholder="your.email@onecainta.edu.ph" class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                        <div class="relative">
                            <span class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">lock</span>
                            <input type="password" name="password" placeholder="Enter your password" class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <label class="flex items-center">
                            <input type="checkbox" class="mr-2 rounded">
                            <span class="text-gray-600">Remember me</span>
                        </label>
                        <a href="#" class="text-blue-600 hover:text-blue-700">Forgot password?</a>
                    </div>

                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition-colors font-medium">Sign In</button>
                </form>

                <div class="mt-6 text-center text-sm text-gray-600">
                    Don't have an account? 
                    <a href="register.php" class="text-blue-600 hover:text-blue-700 font-medium">Register as Student</a>
                </div>
            </div>

            <p class="text-center text-sm text-gray-500 mt-6">© 2026 One Cainta College. All rights reserved.</p>
        </div>
    </div>

    <script>
        function setUserType(type) {
            document.getElementById('user_type').value = type;
            document.querySelectorAll('.user-type-btn').forEach(btn => {
                if (btn.dataset.type === type) {
                    btn.className = 'py-2 px-4 rounded-lg border-2 transition-all border-blue-600 bg-blue-50 text-blue-600';
                } else {
                    btn.className = 'py-2 px-4 rounded-lg border-2 transition-all border-gray-200 text-gray-600 hover:border-gray-300';
                }
            });
        }
    </script>
</body>
</html>