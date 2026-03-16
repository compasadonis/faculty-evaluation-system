<?php
// faculty/dashboard.php
require_once '../config/session.php';
require_once '../config/database.php';

SessionManager::requireUserType('faculty');

$database = new Database();
$db = $database->getConnection();

// Get faculty info
$faculty_query = "SELECT f.*, u.first_name, u.last_name, u.email, u.profile_image 
                  FROM faculty f 
                  JOIN users u ON f.user_id = u.id 
                  WHERE u.id = :user_id";
$stmt = $db->prepare($faculty_query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$faculty = $stmt->fetch(PDO::FETCH_ASSOC);

// Get evaluation stats
$stats_query = "SELECT 
                    COUNT(DISTINCT e.id) as total_evaluations,
                    COALESCE(AVG(er.rating), 0) as overall_rating,
                    COUNT(DISTINCT c.id) as total_certificates
                FROM faculty f
                LEFT JOIN evaluations e ON f.id = e.faculty_id
                LEFT JOIN evaluation_ratings er ON e.id = er.evaluation_id
                LEFT JOIN certificates c ON f.id = c.faculty_id
                WHERE f.id = :faculty_id";
$stmt = $db->prepare($stats_query);
$stmt->bindParam(':faculty_id', $faculty['id']);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get certificates
$cert_query = "SELECT * FROM certificates WHERE faculty_id = :faculty_id ORDER BY issue_date DESC";
$stmt = $db->prepare($cert_query);
$stmt->bindParam(':faculty_id', $faculty['id']);
$stmt->execute();
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard - Faculty Evaluation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="min-h-screen bg-gray-50">
    <?php include '../components/navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Faculty Dashboard</h1>
            <p class="text-gray-600">View your evaluation results and performance metrics</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-blue-600">star</span>
                    </div>
                    <span class="material-icons text-green-500">trending_up</span>
                </div>
                <p class="text-sm text-gray-600 mb-1">Overall Rating</p>
                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['overall_rating'] ?? 0, 1); ?></p>
                <p class="text-xs text-green-600 mt-1">+0.2 from last semester</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-green-600">people</span>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Total Evaluations</p>
                <p class="text-3xl font-bold text-gray-900"><?php echo $stats['total_evaluations'] ?? 0; ?></p>
                <p class="text-xs text-gray-500 mt-1">This semester</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-purple-600">workspace_premium</span>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Certificates</p>
                <p class="text-3xl font-bold text-gray-900"><?php echo count($certificates); ?></p>
                <p class="text-xs text-gray-500 mt-1">Available to view</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-yellow-600">trending_up</span>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Performance</p>
                <p class="text-3xl font-bold text-gray-900">
                    <?php echo ($stats['overall_rating'] ?? 0) >= 4.5 ? 'Excellent' : 'Good'; ?>
                </p>
                <p class="text-xs text-gray-500 mt-1">Top 10% faculty</p>
            </div>
        </div>

        <!-- Quick Info Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Teaching Performance Summary -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-indigo-600">school</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Teaching Performance</h3>
                        <p class="text-sm text-gray-600">Based on student evaluations</p>
                    </div>
                </div>
                <div class="space-y-3">
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-600">Overall Rating</span>
                            <span class="font-bold text-gray-900"><?php echo number_format($stats['overall_rating'] ?? 0, 1); ?> / 5.0</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2.5">
                            <div class="bg-indigo-600 h-2.5 rounded-full" style="width: <?php echo (($stats['overall_rating'] ?? 0) / 5) * 100; ?>%"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mt-4">
                        <div class="bg-gray-50 p-3 rounded-lg text-center">
                            <p class="text-2xl font-bold text-indigo-600"><?php echo $stats['total_evaluations'] ?? 0; ?></p>
                            <p class="text-xs text-gray-600">Total Evaluations</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded-lg text-center">
                            <p class="text-2xl font-bold text-indigo-600"><?php echo count($certificates); ?></p>
                            <p class="text-xs text-gray-600">Certificates</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity / Updates -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-green-600">notifications_active</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Recent Updates</h3>
                        <p class="text-sm text-gray-600">Latest activities</p>
                    </div>
                </div>
                <div class="space-y-3">
                    <?php if (!empty($certificates)): ?>
                        <div class="flex items-center gap-3 p-2 bg-green-50 rounded-lg">
                            <span class="material-icons text-green-600 text-sm">new_releases</span>
                            <p class="text-sm text-gray-700">New certificate earned for <?php echo $certificates[0]['semester']; ?></p>
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center gap-3 p-2 bg-blue-50 rounded-lg">
                        <span class="material-icons text-blue-600 text-sm">info</span>
                        <p class="text-sm text-gray-700">Evaluation period ends December 2025</p>
                    </div>
                    <div class="flex items-center gap-3 p-2 bg-purple-50 rounded-lg">
                        <span class="material-icons text-purple-600 text-sm">tips_and_updates</span>
                        <p class="text-sm text-gray-700">Maintain 4.5+ rating to get excellence award</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Certificates Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">My Certificates</h2>
                <p class="text-sm text-gray-600 mt-1">View your evaluation certificates</p>
            </div>
            <div class="divide-y divide-gray-100">
                <?php if (empty($certificates)): ?>
                <div class="p-12 text-center text-gray-500">
                    <span class="material-icons text-4xl mb-2">workspace_premium</span>
                    <p>No certificates yet. Complete evaluations to earn certificates.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($certificates as $cert): ?>
                    <div class="p-6 hover:bg-gray-50 transition-colors">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg flex items-center justify-center">
                                    <span class="material-icons text-white text-3xl">workspace_premium</span>
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-900"><?php echo htmlspecialchars($cert['semester']); ?> - AY <?php echo htmlspecialchars($cert['academic_year']); ?></h3>
                                    <p class="text-sm text-gray-600">Overall Rating: <?php echo number_format($cert['rating'], 1); ?>/5.0</p>
                                    <p class="text-xs text-gray-500">Issued: <?php echo date('F j, Y', strtotime($cert['issue_date'])); ?></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-medium">Qualified</span>
                                <a href="certificate.php?id=<?php echo $cert['id']; ?>" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium flex items-center gap-2">
                                    <span class="material-icons text-sm">visibility</span>
                                    View Certificate
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>