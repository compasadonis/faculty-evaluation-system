<?php
// admin/faculty.php
require_once '../config/session.php';
require_once '../config/database.php';

SessionManager::requireUserType('admin');

$database = new Database();
$db = $database->getConnection();

// Handle Add/Edit/Delete operations
$message = '';
$message_type = '';

// Delete faculty
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Get user_id from faculty
        $user_query = "SELECT user_id FROM faculty WHERE id = :faculty_id";
        $stmt = $db->prepare($user_query);
        $stmt->bindParam(':faculty_id', $delete_id);
        $stmt->execute();
        $faculty_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($faculty_data) {
            // Delete from users table
            $delete_user = "DELETE FROM users WHERE id = :user_id";
            $stmt = $db->prepare($delete_user);
            $stmt->bindParam(':user_id', $faculty_data['user_id']);
            $stmt->execute();
            
            $db->commit();
            $message = "Faculty member deleted successfully!";
            $message_type = "success";
        }
    } catch (Exception $e) {
        $db->rollBack();
        $message = "Error deleting faculty: " . $e->getMessage();
        $message_type = "error";
    }
}

// Handle form submission for add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'] ?? '';
        $department = trim($_POST['department']);
        $subject = trim($_POST['subject']);
        $bio = trim($_POST['bio'] ?? '');
        
        if ($action === 'add') {
            // Validate password
            if (empty($password)) {
                $message = "Password is required!";
                $message_type = "error";
            } else {
                // Check if email already exists
                $check_query = "SELECT id FROM users WHERE email = :email";
                $stmt = $db->prepare($check_query);
                $stmt->bindParam(':email', $email);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $message = "Email already exists!";
                    $message_type = "error";
                } else {
                    // Start transaction
                    $db->beginTransaction();
                    
                    try {
                        // Hash the password
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $profile_image = 'default-avatar.jpg';
                        
                        // Insert into users table
                        $user_query = "INSERT INTO users (user_type, email, password, first_name, last_name, profile_image) 
                                      VALUES ('faculty', :email, :password, :first_name, :last_name, :profile_image)";
                        $stmt = $db->prepare($user_query);
                        
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':password', $hashed_password);
                        $stmt->bindParam(':first_name', $first_name);
                        $stmt->bindParam(':last_name', $last_name);
                        $stmt->bindParam(':profile_image', $profile_image);
                        $stmt->execute();
                        
                        $user_id = $db->lastInsertId();
                        
                        // Insert into faculty table
                        $faculty_query = "INSERT INTO faculty (user_id, department, subject, bio) 
                                         VALUES (:user_id, :department, :subject, :bio)";
                        $stmt = $db->prepare($faculty_query);
                        $stmt->bindParam(':user_id', $user_id);
                        $stmt->bindParam(':department', $department);
                        $stmt->bindParam(':subject', $subject);
                        $stmt->bindParam(':bio', $bio);
                        $stmt->execute();
                        
                        $db->commit();
                        
                        $message = "Faculty member added successfully!";
                        $message_type = "success";
                        
                    } catch (Exception $e) {
                        $db->rollBack();
                        $message = "Error adding faculty: " . $e->getMessage();
                        $message_type = "error";
                    }
                }
            }
        } elseif ($action === 'edit') {
            $faculty_id = $_POST['faculty_id'];
            $user_id = $_POST['user_id'];
            
            // Start transaction
            $db->beginTransaction();
            
            try {
                // Update users table
                $user_query = "UPDATE users SET 
                              first_name = :first_name, 
                              last_name = :last_name, 
                              email = :email 
                              WHERE id = :user_id";
                $stmt = $db->prepare($user_query);
                $stmt->bindParam(':first_name', $first_name);
                $stmt->bindParam(':last_name', $last_name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                // Update faculty table
                $faculty_query = "UPDATE faculty SET 
                                 department = :department, 
                                 subject = :subject, 
                                 bio = :bio 
                                 WHERE id = :faculty_id";
                $stmt = $db->prepare($faculty_query);
                $stmt->bindParam(':department', $department);
                $stmt->bindParam(':subject', $subject);
                $stmt->bindParam(':bio', $bio);
                $stmt->bindParam(':faculty_id', $faculty_id);
                $stmt->execute();
                
                $db->commit();
                $message = "Faculty member updated successfully!";
                $message_type = "success";
                
            } catch (Exception $e) {
                $db->rollBack();
                $message = "Error updating faculty: " . $e->getMessage();
                $message_type = "error";
            }
        }
    }
}

// Get all faculty with details
$faculty_query = "SELECT f.*, u.first_name, u.last_name, u.email, u.profile_image,
                         COUNT(DISTINCT e.id) as evaluation_count,
                         COALESCE(AVG(er.rating), 0) as avg_rating,
                         COUNT(DISTINCT c.id) as certificate_count
                  FROM faculty f
                  JOIN users u ON f.user_id = u.id
                  LEFT JOIN evaluations e ON f.id = e.faculty_id
                  LEFT JOIN evaluation_ratings er ON e.id = er.evaluation_id
                  LEFT JOIN certificates c ON f.id = c.faculty_id
                  GROUP BY f.id, u.id
                  ORDER BY u.last_name ASC";
$stmt = $db->prepare($faculty_query);
$stmt->execute();
$faculty_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get faculty for edit modal
$edit_faculty = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $edit_query = "SELECT f.*, u.first_name, u.last_name, u.email, u.id as user_id 
                   FROM faculty f
                   JOIN users u ON f.user_id = u.id
                   WHERE f.id = :faculty_id";
    $stmt = $db->prepare($edit_query);
    $stmt->bindParam(':faculty_id', $edit_id);
    $stmt->execute();
    $edit_faculty = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get department list for filter
$dept_query = "SELECT DISTINCT department FROM faculty ORDER BY department";
$stmt = $db->prepare($dept_query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Management - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            overflow-y: auto;
        }
        
        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            margin: 20px;
        }
        
        .fade-in {
            animation: fadeIn 0.3s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .delete-modal {
            max-width: 400px;
        }
        
        .stat-card {
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .table-row {
            transition: all 0.2s ease;
        }
        
        .table-row:hover {
            background-color: #f9fafb;
        }
        
        .action-btn {
            transition: all 0.2s ease;
        }
        
        .action-btn:hover {
            transform: scale(1.1);
        }
        
        .password-input-group {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9ca3af;
        }
        
        .toggle-password:hover {
            color: #3b82f6;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../components/navbar.php'; ?>
    
    <!-- Add Faculty Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content rounded-xl shadow-2xl fade-in">
            <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold text-white flex items-center gap-2">
                        <span class="material-icons">person_add</span>
                        Add New Faculty Member
                    </h3>
                    <button onclick="closeModal('addModal')" class="text-white hover:text-gray-200">
                        <span class="material-icons">close</span>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6" onsubmit="return validatePassword()">
                <input type="hidden" name="action" value="add">
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">First Name <span class="text-red-500">*</span></label>
                        <input type="text" name="first_name" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Enter first name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Name <span class="text-red-500">*</span></label>
                        <input type="text" name="last_name" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Enter last name">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address <span class="text-red-500">*</span></label>
                    <input type="email" name="email" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="faculty@onecainta.edu.ph">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password <span class="text-red-500">*</span></label>
                    <div class="password-input-group">
                        <input type="password" name="password" id="password" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent pr-10"
                               placeholder="Enter password">
                        <span class="material-icons toggle-password" onclick="togglePassword('password')">visibility</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department <span class="text-red-500">*</span></label>
                        <select name="department" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select Department</option>
                            <option value="Information Technology">Information Technology</option>
                            <option value="Computer Science">Computer Science</option>
                            <option value="Engineering">Engineering</option>
                            <option value="Business Administration">Business Administration</option>
                            <option value="Education">Education</option>
                            <option value="Arts and Sciences">Arts and Sciences</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Subject <span class="text-red-500">*</span></label>
                        <input type="text" name="subject" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Enter subject">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Bio / Description</label>
                    <textarea name="bio" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              placeholder="Enter faculty bio or description"></textarea>
                </div>
                
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeModal('addModal')"
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                        <span class="material-icons text-sm">save</span>
                        Save Faculty
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Faculty Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content rounded-xl shadow-2xl fade-in">
            <div class="bg-gradient-to-r from-green-600 to-teal-600 px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold text-white flex items-center gap-2">
                        <span class="material-icons">edit</span>
                        Edit Faculty Member
                    </h3>
                    <button onclick="closeModal('editModal')" class="text-white hover:text-gray-200">
                        <span class="material-icons">close</span>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="faculty_id" id="edit_faculty_id" value="<?php echo $edit_faculty['id'] ?? ''; ?>">
                <input type="hidden" name="user_id" id="edit_user_id" value="<?php echo $edit_faculty['user_id'] ?? ''; ?>">
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                        <input type="text" name="first_name" id="edit_first_name" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                               value="<?php echo $edit_faculty['first_name'] ?? ''; ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                        <input type="text" name="last_name" id="edit_last_name" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                               value="<?php echo $edit_faculty['last_name'] ?? ''; ?>">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                    <input type="email" name="email" id="edit_email" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                           value="<?php echo $edit_faculty['email'] ?? ''; ?>">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                    <div class="password-input-group">
                        <input type="password" name="password" id="edit_password"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent pr-10"
                               placeholder="Leave blank to keep current password">
                        <span class="material-icons toggle-password" onclick="togglePassword('edit_password')">visibility</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Leave blank if you don't want to change the password</p>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                        <select name="department" id="edit_department" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            <option value="">Select Department</option>
                            <option value="Information Technology">Information Technology</option>
                            <option value="Computer Science">Computer Science</option>
                            <option value="Engineering">Engineering</option>
                            <option value="Business Administration">Business Administration</option>
                            <option value="Education">Education</option>
                            <option value="Arts and Sciences">Arts and Sciences</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                        <input type="text" name="subject" id="edit_subject" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                               value="<?php echo $edit_faculty['subject'] ?? ''; ?>">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Bio / Description</label>
                    <textarea name="bio" id="edit_bio" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                              placeholder="Enter faculty bio or description"><?php echo $edit_faculty['bio'] ?? ''; ?></textarea>
                </div>
                
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeModal('editModal')"
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                        <span class="material-icons text-sm">update</span>
                        Update Faculty
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content delete-modal rounded-xl shadow-2xl fade-in">
            <div class="bg-gradient-to-r from-red-600 to-pink-600 px-6 py-4 rounded-t-xl">
                <h3 class="text-xl font-bold text-white flex items-center gap-2">
                    <span class="material-icons">warning</span>
                    Confirm Delete
                </h3>
            </div>
            
            <div class="p-6">
                <div class="text-center mb-4">
                    <span class="material-icons text-red-600 text-5xl mb-3">delete_forever</span>
                    <p class="text-gray-700 mb-2">Are you sure you want to delete this faculty member?</p>
                    <p class="text-sm text-gray-500">This action cannot be undone. All associated evaluations and certificates will also be deleted.</p>
                </div>
                
                <div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-4">
                    <p class="text-xs text-red-700 flex items-start gap-2">
                        <span class="material-icons text-sm">info</span>
                        This will permanently remove the faculty member and all their data from the system.
                    </p>
                </div>
                
                <div class="flex justify-center gap-3">
                    <button onclick="closeModal('deleteModal')"
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <a href="#" id="confirmDeleteBtn" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                        <span class="material-icons text-sm">delete</span>
                        Delete Permanently
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Faculty Management</h1>
                <p class="text-gray-600">Manage faculty members, view their performance, and assign subjects</p>
            </div>
            <button onclick="openModal('addModal')" 
                    class="mt-4 md:mt-0 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2 shadow-lg">
                <span class="material-icons">add</span>
                Add New Faculty
            </button>
        </div>
        
        <!-- Alert Messages -->
        <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> border flex items-start gap-3">
            <span class="material-icons <?php echo $message_type === 'success' ? 'text-green-600' : 'text-red-600'; ?>">
                <?php echo $message_type === 'success' ? 'check_circle' : 'error'; ?>
            </span>
            <p><?php echo htmlspecialchars($message); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Total Faculty</p>
                        <p class="text-3xl font-bold text-gray-900"><?php echo count($faculty_list); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-blue-600">people</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Active Departments</p>
                        <p class="text-3xl font-bold text-gray-900"><?php echo count($departments); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-green-600">business</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Total Evaluations</p>
                        <p class="text-3xl font-bold text-gray-900">
                            <?php 
                            $total_eval = array_sum(array_column($faculty_list, 'evaluation_count'));
                            echo $total_eval;
                            ?>
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-purple-600">rate_review</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Certificates Issued</p>
                        <p class="text-3xl font-bold text-gray-900">
                            <?php 
                            $total_certs = array_sum(array_column($faculty_list, 'certificate_count'));
                            echo $total_certs;
                            ?>
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-yellow-600">workspace_premium</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters and Search -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
            <div class="flex flex-col md:flex-row md:items-center gap-4">
                <div class="flex-1">
                    <div class="relative">
                        <span class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">search</span>
                        <input type="text" id="searchInput" placeholder="Search faculty by name, email, department..." 
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>
                <div class="flex gap-2">
                    <select id="departmentFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept['department']); ?>"><?php echo htmlspecialchars($dept['department']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="ratingFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">All Ratings</option>
                        <option value="4.5">4.5+ Stars (Excellent)</option>
                        <option value="4.0">4.0+ Stars (Very Good)</option>
                        <option value="3.5">3.5+ Stars (Good)</option>
                        <option value="3.0">3.0+ Stars (Average)</option>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Faculty Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Faculty</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Department</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Subject</th>
                            <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700">Rating</th>
                            <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700">Evaluations</th>
                            <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700">Certificates</th>
                            <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700">Status</th>
                            <th class="px-6 py-4 text-right text-sm font-semibold text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100" id="facultyTableBody">
                        <?php foreach ($faculty_list as $faculty): ?>
                        <tr class="table-row faculty-row" 
                            data-name="<?php echo strtolower($faculty['first_name'] . ' ' . $faculty['last_name']); ?>"
                            data-email="<?php echo strtolower($faculty['email']); ?>"
                            data-department="<?php echo strtolower($faculty['department']); ?>"
                            data-rating="<?php echo $faculty['avg_rating']; ?>">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="../assets/images/<?php echo htmlspecialchars($faculty['profile_image'] ?? 'default-avatar.jpg'); ?>" 
                                         alt="<?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?>"
                                         class="w-10 h-10 rounded-full object-cover">
                                    <div>
                                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($faculty['email']); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm text-gray-700"><?php echo htmlspecialchars($faculty['department']); ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm text-gray-700"><?php echo htmlspecialchars($faculty['subject']); ?></span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <span class="material-icons text-yellow-500 text-sm">star</span>
                                    <span class="font-bold <?php echo $faculty['avg_rating'] >= 4.5 ? 'text-green-600' : ($faculty['avg_rating'] >= 4.0 ? 'text-blue-600' : 'text-gray-600'); ?>">
                                        <?php echo number_format($faculty['avg_rating'], 1); ?>
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="text-sm font-medium text-gray-700"><?php echo $faculty['evaluation_count']; ?></span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php if ($faculty['certificate_count'] > 0): ?>
                                <span class="inline-flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs">
                                    <span class="material-icons text-xs">workspace_premium</span>
                                    <?php echo $faculty['certificate_count']; ?>
                                </span>
                                <?php else: ?>
                                <span class="text-xs text-gray-400">None</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php if ($faculty['avg_rating'] >= 4.5): ?>
                                <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">Excellent</span>
                                <?php elseif ($faculty['avg_rating'] >= 4.0): ?>
                                <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-medium">Very Good</span>
                                <?php elseif ($faculty['avg_rating'] >= 3.0): ?>
                                <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded-full text-xs font-medium">Good</span>
                                <?php else: ?>
                                <span class="px-2 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-medium">No Ratings</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="?edit=<?php echo $faculty['id']; ?>" 
                                       onclick="openEditModal(event, <?php echo htmlspecialchars(json_encode($faculty)); ?>)"
                                       class="action-btn p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                       title="Edit faculty">
                                        <span class="material-icons">edit</span>
                                    </a>
                                    <button onclick="confirmDelete(<?php echo $faculty['id']; ?>, '<?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?>')"
                                            class="action-btn p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                            title="Delete faculty">
                                        <span class="material-icons">delete</span>
                                    </button>
                                    <a href="../faculty/certificate.php?id=<?php echo $faculty['id']; ?>" 
                                       class="action-btn p-2 text-purple-600 hover:bg-purple-50 rounded-lg transition-colors"
                                       title="View certificates">
                                        <span class="material-icons">visibility</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($faculty_list)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <span class="material-icons text-4xl mb-2">people_outline</span>
                                <p>No faculty members found. Click "Add New Faculty" to get started.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Table Footer -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                <div class="flex items-center justify-between text-sm text-gray-600">
                    <span>Showing <?php echo count($faculty_list); ?> faculty members</span>
                    <span>Last updated: <?php echo date('F j, Y h:i A'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-blue-600">upload_file</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Bulk Import</h3>
                        <p class="text-sm text-gray-600">Import multiple faculty members via CSV</p>
                    </div>
                </div>
                <button class="mt-4 w-full px-4 py-2 border-2 border-dashed border-gray-300 rounded-lg text-gray-600 hover:border-blue-300 hover:text-blue-600 transition-colors">
                    Upload CSV File
                </button>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-green-600">download</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Export Data</h3>
                        <p class="text-sm text-gray-600">Download faculty list as Excel/PDF</p>
                    </div>
                </div>
                <button class="mt-4 w-full px-4 py-2 border-2 border-dashed border-gray-300 rounded-lg text-gray-600 hover:border-green-300 hover:text-green-600 transition-colors">
                    Export Report
                </button>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-purple-600">send</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Send Notification</h3>
                        <p class="text-sm text-gray-600">Email all faculty members</p>
                    </div>
                </div>
                <button class="mt-4 w-full px-4 py-2 border-2 border-dashed border-gray-300 rounded-lg text-gray-600 hover:border-purple-300 hover:text-purple-600 transition-colors">
                    Compose Email
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        // Toggle password visibility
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
        
        // Validate password
        function validatePassword() {
            const password = document.getElementById('password').value;
            if (password.length < 6) {
                alert('Password must be at least 6 characters long!');
                return false;
            }
            return true;
        }
        
        // Open edit modal with data
        function openEditModal(event, facultyData) {
            event.preventDefault();
            
            // Parse faculty data if it's a string
            let faculty = typeof facultyData === 'string' ? JSON.parse(facultyData) : facultyData;
            
            // Populate edit form
            document.getElementById('edit_faculty_id').value = faculty.id;
            document.getElementById('edit_user_id').value = faculty.user_id;
            document.getElementById('edit_first_name').value = faculty.first_name;
            document.getElementById('edit_last_name').value = faculty.last_name;
            document.getElementById('edit_email').value = faculty.email;
            document.getElementById('edit_department').value = faculty.department;
            document.getElementById('edit_subject').value = faculty.subject;
            document.getElementById('edit_bio').value = faculty.bio || '';
            document.getElementById('edit_password').value = '';
            
            // Open modal
            openModal('editModal');
        }
        
        // Confirm delete
        function confirmDelete(id, name) {
            document.getElementById('confirmDeleteBtn').href = `?delete=${id}`;
            openModal('deleteModal');
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
        
        // Search and filter functionality
        document.getElementById('searchInput').addEventListener('keyup', filterTable);
        document.getElementById('departmentFilter').addEventListener('change', filterTable);
        document.getElementById('ratingFilter').addEventListener('change', filterTable);
        
        function filterTable() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const departmentFilter = document.getElementById('departmentFilter').value.toLowerCase();
            const ratingFilter = parseFloat(document.getElementById('ratingFilter').value);
            
            const rows = document.querySelectorAll('.faculty-row');
            
            rows.forEach(row => {
                const name = row.dataset.name;
                const email = row.dataset.email;
                const department = row.dataset.department;
                const rating = parseFloat(row.dataset.rating);
                
                let show = true;
                
                // Search filter
                if (searchTerm && !name.includes(searchTerm) && !email.includes(searchTerm) && !department.includes(searchTerm)) {
                    show = false;
                }
                
                // Department filter
                if (departmentFilter && department !== departmentFilter) {
                    show = false;
                }
                
                // Rating filter
                if (ratingFilter && rating < ratingFilter) {
                    show = false;
                }
                
                row.style.display = show ? '' : 'none';
            });
        }
        
        // Auto-show edit modal if edit parameter exists
        <?php if ($edit_faculty): ?>
        window.onload = function() {
            openModal('editModal');
        }
        <?php endif; ?>
    </script>
</body>
</html>