<?php
// components/navbar.php
$userName = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
$userType = $_SESSION['user_type'];
?>
<nav class="bg-white shadow-sm border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center">
                <a href="../dashboard.php" class="flex items-center gap-2">
                    <span class="material-icons text-blue-600 text-2xl">school</span>
                    <span class="font-bold text-gray-900">OCC-FES</span>
                </a>
                <div class="hidden md:flex ml-10 space-x-4">
                    <?php if ($userType === 'student'): ?>
                        <a href="../student/dashboard.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Dashboard</a>
                    <?php elseif ($userType === 'faculty'): ?>
                        <a href="../faculty/dashboard.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Dashboard</a>
                        <a href="../faculty/certificates.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Certificates</a>
                    <?php elseif ($userType === 'admin'): ?>
                        <a href="../admin/dashboard.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Dashboard</a>
                        <a href="../admin/faculty.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Faculty</a>
                        <a href="../admin/evaluations.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Evaluations</a>
                        <a href="../admin/certificates.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Certificates</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-sm text-gray-700">Welcome, <?php echo htmlspecialchars($userName); ?></span>
                <a href="../logout.php" class="text-gray-700 hover:text-blue-600 flex items-center gap-1">
                    <span class="material-icons text-sm">logout</span>
                    <span class="text-sm">Logout</span>
                </a>
            </div>
        </div>
    </div>
</nav>