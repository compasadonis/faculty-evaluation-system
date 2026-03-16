<?php
// admin/dashboard.php
require_once '../config/session.php';
require_once '../config/database.php';

SessionManager::requireUserType('admin');

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats_query = "SELECT 
                    (SELECT COUNT(*) FROM faculty) as total_faculty,
                    (SELECT COUNT(*) FROM evaluations WHERE semester = '2nd Semester' AND academic_year = '2025-2026') as total_evaluations,
                    (SELECT COUNT(*) FROM certificates WHERE semester = '2nd Semester' AND academic_year = '2025-2026') as total_certificates,
                    (SELECT AVG(rating) FROM evaluation_ratings er JOIN evaluations e ON er.evaluation_id = e.id WHERE e.semester = '2nd Semester' AND e.academic_year = '2025-2026') as avg_rating";
$stmt = $db->prepare($stats_query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get department performance
$dept_query = "SELECT 
                    f.department,
                    AVG(er.rating) as avg_rating,
                    COUNT(DISTINCT e.id) as total_evaluations
               FROM faculty f
               LEFT JOIN evaluations e ON f.id = e.faculty_id
               LEFT JOIN evaluation_ratings er ON e.id = er.evaluation_id
               GROUP BY f.department";
$stmt = $db->prepare($dept_query);
$stmt->execute();
$department_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get evaluation status
$status_query = "SELECT 
                    SUM(CASE WHEN e.id IS NOT NULL THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN e.id IS NULL THEN 1 ELSE 0 END) as pending
                 FROM faculty f
                 LEFT JOIN evaluations e ON f.id = e.faculty_id AND e.semester = '2nd Semester' AND e.academic_year = '2025-2026'";
$stmt = $db->prepare($status_query);
$stmt->execute();
$status = $stmt->fetch(PDO::FETCH_ASSOC);

$completion_rate = $stats['total_faculty'] > 0 
    ? round(($status['completed'] / $stats['total_faculty']) * 100) 
    : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Faculty Evaluation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="min-h-screen bg-gray-50">
    <?php include '../components/navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Admin Dashboard</h1>
            <p class="text-gray-600">Manage and monitor faculty evaluations</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-blue-600">people</span>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Total Faculty</p>
                <p class="text-3xl font-bold text-gray-900"><?php echo $stats['total_faculty'] ?? 0; ?></p>
                <p class="text-xs text-gray-500 mt-1">Active members</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-green-600">description</span>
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
                <p class="text-sm text-gray-600 mb-1">Certificates Issued</p>
                <p class="text-3xl font-bold text-gray-900"><?php echo $stats['total_certificates'] ?? 0; ?></p>
                <p class="text-xs text-gray-500 mt-1">Qualified faculty</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-yellow-600">trending_up</span>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Avg Rating</p>
                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['avg_rating'] ?? 0, 1); ?></p>
                <p class="text-xs text-gray-500 mt-1">Overall performance</p>
            </div>
        </div>

        <!-- Tabs -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="border-b border-gray-200">
                <nav class="flex">
                    <button onclick="showTab('overview')" class="tab-btn px-6 py-4 font-medium transition-colors text-blue-600 border-b-2 border-blue-600" data-tab="overview">Overview</button>
                    <button onclick="showTab('faculty')" class="tab-btn px-6 py-4 font-medium transition-colors text-gray-600 hover:text-gray-900" data-tab="faculty">Faculty Management</button>
                    <button onclick="showTab('evaluations')" class="tab-btn px-6 py-4 font-medium transition-colors text-gray-600 hover:text-gray-900" data-tab="evaluations">Evaluations</button>
                    <button onclick="showTab('certificates')" class="tab-btn px-6 py-4 font-medium transition-colors text-gray-600 hover:text-gray-900" data-tab="certificates">Certificates</button>
                </nav>
            </div>

            <div class="p-6">
                <!-- Overview Tab -->
                <div id="overview-tab" class="tab-content">
                    <div class="space-y-6">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Evaluation Status -->
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 mb-4">Evaluation Status</h3>
                                <canvas id="statusChart" height="250"></canvas>
                            </div>

                            <!-- Department Performance -->
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 mb-4">Department Performance</h3>
                                <canvas id="deptChart" height="250"></canvas>
                            </div>
                        </div>

                        <!-- Progress -->
                        <div class="bg-blue-50 rounded-lg p-6">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-lg font-bold text-gray-900">Evaluation Progress</h3>
                                <span class="text-2xl font-bold text-blue-600"><?php echo $completion_rate; ?>%</span>
                            </div>
                            <div class="bg-white rounded-full h-4">
                                <div class="bg-blue-600 h-4 rounded-full transition-all" style="width: <?php echo $completion_rate; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Faculty Tab -->
                <div id="faculty-tab" class="tab-content hidden">
                    <!-- Faculty management content -->
                </div>

                <!-- Evaluations Tab -->
                <div id="evaluations-tab" class="tab-content hidden">
                    <!-- Evaluations content -->
                </div>

                <!-- Certificates Tab -->
                <div id="certificates-tab" class="tab-content hidden">
                    <!-- Certificates content -->
                </div>
            </div>
        </div>
    </div>

    <script>
        // Status Chart
        const ctx1 = document.getElementById('statusChart').getContext('2d');
        new Chart(ctx1, {
            type: 'pie',
            data: {
                labels: ['Completed', 'Pending'],
                datasets: [{
                    data: [<?php echo $status['completed'] ?? 0; ?>, <?php echo $status['pending'] ?? 0; ?>],
                    backgroundColor: ['#22c55e', '#f59e0b']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Department Chart
        const ctx2 = document.getElementById('deptChart').getContext('2d');
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($department_data, 'department')); ?>,
                datasets: [{
                    label: 'Rating',
                    data: <?php echo json_encode(array_column($department_data, 'avg_rating')); ?>,
                    backgroundColor: '#3b82f6',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5
                    }
                }
            }
        });

        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.add('hidden');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.remove('hidden');
            
            // Update tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                if (btn.dataset.tab === tabName) {
                    btn.className = 'tab-btn px-6 py-4 font-medium transition-colors text-blue-600 border-b-2 border-blue-600';
                } else {
                    btn.className = 'tab-btn px-6 py-4 font-medium transition-colors text-gray-600 hover:text-gray-900';
                }
            });
        }
    </script>
</body>
</html>