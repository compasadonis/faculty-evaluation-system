<?php
// faculty/certificate.php
require_once '../config/session.php';
require_once '../config/database.php';

SessionManager::requireUserType('faculty');

// Check if certificate ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php?error=Invalid certificate ID");
    exit();
}

$certificate_id = $_GET['id'];

$database = new Database();
$db = $database->getConnection();

// Get certificate details with faculty info
$query = "SELECT c.*, 
                 f.id as faculty_id,
                 u.first_name, 
                 u.last_name, 
                 u.email,
                 f.department
          FROM certificates c
          JOIN faculty f ON c.faculty_id = f.id
          JOIN users u ON f.user_id = u.id
          WHERE c.id = :certificate_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':certificate_id', $certificate_id);
$stmt->execute();
$certificate = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if certificate exists
if (!$certificate) {
    header("Location: dashboard.php?error=Certificate not found");
    exit();
}

// Verify that this certificate belongs to the logged-in faculty
$faculty_check = "SELECT id FROM faculty WHERE user_id = :user_id";
$stmt = $db->prepare($faculty_check);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$faculty = $stmt->fetch(PDO::FETCH_ASSOC);

if ($certificate['faculty_id'] != $faculty['id']) {
    header("Location: dashboard.php?error=You don't have permission to view this certificate");
    exit();
}

$faculty_name = $certificate['first_name'] . ' ' . $certificate['last_name'];
$issue_date = date('F j, Y', strtotime($certificate['issue_date']));
$cert_id = 'OCC-FS-' . str_pad($certificate['id'], 4, '0', STR_PAD_LEFT) . '-' . date('Y', strtotime($certificate['issue_date']));

// Get all certificates for sidebar
$all_certs_query = "SELECT c.*, 
                           u.first_name, 
                           u.last_name 
                    FROM certificates c
                    JOIN faculty f ON c.faculty_id = f.id
                    JOIN users u ON f.user_id = u.id
                    WHERE f.id = :faculty_id
                    ORDER BY c.issue_date DESC";
$stmt = $db->prepare($all_certs_query);
$stmt->bindParam(':faculty_id', $faculty['id']);
$stmt->execute();
$all_certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Certificate - <?php echo $faculty_name; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .certificate-viewer {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .certificate-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            transition: transform 0.3s ease;
        }
        
        .certificate-card:hover {
            transform: translateY(-5px);
        }
        
        .certificate-border {
            border: 15px solid #1e3a8a;
            position: relative;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .certificate-inner {
            border: 3px solid #93c5fd;
            position: relative;
            z-index: 2;
            background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
        }
        
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 180px;
            font-weight: bold;
            color: rgba(59, 130, 246, 0.05);
            white-space: nowrap;
            z-index: 1;
            pointer-events: none;
        }
        
        .signature-line {
            width: 200px;
            height: 2px;
            background: #4b5563;
            margin: 0 auto 10px;
        }
        
        .certificate-sidebar {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.1);
        }
        
        .certificate-item {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .certificate-item:hover {
            background: #f0f9ff;
            border-left-color: #3b82f6;
        }
        
        .certificate-item.active {
            background: #eff6ff;
            border-left-color: #3b82f6;
        }
        
        .view-option {
            transition: all 0.2s ease;
        }
        
        .view-option:hover {
            background: #f3f4f6;
        }
        
        .view-option.active {
            background: #dbeafe;
            color: #1e40af;
            border-color: #3b82f6;
        }
        
        .floating-actions {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 100;
        }
        
        .action-button {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            margin-bottom: 10px;
        }
        
        .action-button:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
            .certificate-viewer {
                background: white !important;
                padding: 0 !important;
            }
            .certificate-border {
                border: 15px solid #1e3a8a !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body class="certificate-viewer">
    
    <!-- Main Container -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Breadcrumb -->
        <div class="no-print mb-6 text-white">
            <div class="flex items-center gap-2 text-sm">
                <a href="dashboard.php" class="hover:underline opacity-80 hover:opacity-100 transition">Dashboard</a>
                <span class="material-icons text-sm opacity-50">chevron_right</span>
                <span class="font-semibold">Certificate Viewer</span>
            </div>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            
            <!-- Sidebar - Certificate List -->
            <div class="lg:col-span-1 no-print">
                <div class="certificate-sidebar">
                    <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-4">
                        <h3 class="text-white font-bold flex items-center gap-2">
                            <span class="material-icons">collections_bookmark</span>
                            My Certificates
                        </h3>
                        <p class="text-blue-100 text-xs mt-1">
                            <?php echo count($all_certificates); ?> certificate(s) earned
                        </p>
                    </div>
                    
                    <div class="p-4 max-h-[500px] overflow-y-auto">
                        <?php if (empty($all_certificates)): ?>
                            <div class="text-center py-8 text-gray-500">
                                <span class="material-icons text-4xl mb-2">sentiment_dissatisfied</span>
                                <p class="text-sm">No certificates yet</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($all_certificates as $cert): ?>
                                <a href="certificate.php?id=<?php echo $cert['id']; ?>" 
                                   class="certificate-item block p-4 mb-2 rounded-lg <?php echo ($cert['id'] == $certificate_id) ? 'active' : ''; ?>">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg flex items-center justify-center flex-shrink-0">
                                            <span class="material-icons text-white text-sm">workspace_premium</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-medium text-gray-900 text-sm truncate">
                                                <?php echo $cert['first_name'] . ' ' . $cert['last_name']; ?>
                                            </p>
                                            <p class="text-xs text-gray-500 truncate">
                                                <?php echo $cert['semester'] . ' ' . $cert['academic_year']; ?>
                                            </p>
                                            <div class="flex items-center gap-1 mt-1">
                                                <span class="material-icons text-yellow-500 text-xs">star</span>
                                                <span class="text-xs font-semibold"><?php echo number_format($cert['rating'], 1); ?></span>
                                            </div>
                                        </div>
                                        <?php if ($cert['id'] == $certificate_id): ?>
                                            <span class="material-icons text-blue-600 text-sm">check_circle</span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="border-t border-gray-200 p-4 bg-gray-50">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="text-center">
                                <p class="text-2xl font-bold text-blue-600"><?php echo count($all_certificates); ?></p>
                                <p class="text-xs text-gray-600">Total Earned</p>
                            </div>
                            <div class="text-center">
                                <p class="text-2xl font-bold text-blue-600"><?php echo number_format($certificate['rating'], 1); ?></p>
                                <p class="text-xs text-gray-600">Current Rating</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- View Options -->
                <div class="mt-6 bg-white rounded-xl p-4 shadow-lg">
                    <h4 class="font-medium text-gray-900 mb-3 flex items-center gap-2">
                        <span class="material-icons text-blue-600">visibility</span>
                        View Options
                    </h4>
                    <div class="grid grid-cols-2 gap-2">
                        <button onclick="window.location.href='download_certificate.php?id=<?php echo $certificate_id; ?>'" 
                                class="view-option flex items-center justify-center gap-2 p-3 rounded-lg border-2 border-gray-200 hover:border-blue-300">
                            <span class="material-icons text-blue-600">download</span>
                            <span class="text-sm font-medium">Download</span>
                        </button>
                        <button onclick="window.print()" 
                                class="view-option flex items-center justify-center gap-2 p-3 rounded-lg border-2 border-gray-200 hover:border-blue-300">
                            <span class="material-icons text-blue-600">print</span>
                            <span class="text-sm font-medium">Print</span>
                        </button>
                    </div>
                </div>
                
                <!-- Share Option -->
                <div class="mt-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-4 border border-blue-100">
                    <h4 class="font-medium text-gray-900 mb-2 flex items-center gap-2">
                        <span class="material-icons text-blue-600">share</span>
                        Share Certificate
                    </h4>
                    <p class="text-xs text-gray-600 mb-3">Share your achievement on social media</p>
                    <div class="flex gap-2">
                        <button onclick="shareCertificate('facebook')" class="flex-1 bg-[#1877f2] text-white py-2 px-3 rounded-lg text-xs font-medium flex items-center justify-center gap-1 hover:bg-[#166fe5]">
                            <span class="material-icons text-sm">facebook</span>
                            Facebook
                        </button>
                        <button onclick="shareCertificate('twitter')" class="flex-1 bg-[#1da1f2] text-white py-2 px-3 rounded-lg text-xs font-medium flex items-center justify-center gap-1 hover:bg-[#1a94da]">
                            <span class="material-icons text-sm">x</span>
                            Twitter
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Main Content - Certificate Display -->
            <div class="lg:col-span-3">
                <!-- Certificate Viewer Card -->
                <div class="certificate-card">
                    <!-- Certificate Header -->
                    <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-8 py-4 flex items-center justify-between no-print">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center backdrop-blur">
                                <span class="material-icons text-white text-2xl">visibility</span>
                            </div>
                            <div>
                                <h2 class="text-white font-bold text-xl">Certificate of Excellence</h2>
                                <p class="text-blue-100 text-sm">Faculty Evaluation Achievement</p>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <span class="px-3 py-1 bg-green-400 text-white rounded-full text-xs font-medium flex items-center gap-1">
                                <span class="material-icons text-xs">verified</span>
                                Verified
                            </span>
                        </div>
                    </div>
                    
                    <!-- Certificate Display -->
                    <div class="p-8 bg-gray-50 flex items-center justify-center">
                        <div class="certificate-border bg-white shadow-2xl" id="certificate">
                            <!-- Decorative corners -->
                            <div class="absolute w-12 h-12 border-t-4 border-l-4 border-blue-600 top-4 left-4 z-10 hidden md:block"></div>
                            <div class="absolute w-12 h-12 border-t-4 border-r-4 border-blue-600 top-4 right-4 z-10 hidden md:block"></div>
                            <div class="absolute w-12 h-12 border-b-4 border-l-4 border-blue-600 bottom-4 left-4 z-10 hidden md:block"></div>
                            <div class="absolute w-12 h-12 border-b-4 border-r-4 border-blue-600 bottom-4 right-4 z-10 hidden md:block"></div>
                            
                            <div class="certificate-inner m-5 p-10">
                                <!-- Watermark -->
                                <div class="watermark hidden md:block">OCC</div>
                                
                                <!-- Content -->
                                <div class="relative z-20 text-center">
                                    <!-- Header -->
                                    <div class="mb-6">
                                        <div class="flex justify-center mb-4">
                                            <div class="w-24 h-24 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-full flex items-center justify-center shadow-xl">
                                                <span class="material-icons text-white text-5xl">school</span>
                                            </div>
                                        </div>
                                        <h1 class="text-5xl font-bold text-blue-900 tracking-wide">ONE CAINTA COLLEGE</h1>
                                        <p class="text-lg text-gray-600 mt-2">Cainta, Rizal, Philippines</p>
                                        <div class="w-32 h-1 bg-gradient-to-r from-blue-600 to-indigo-600 mx-auto mt-5"></div>
                                    </div>

                                    <!-- Certificate Title -->
                                    <div class="mb-6">
                                        <h2 class="text-4xl font-bold text-gray-800">CERTIFICATE OF EXCELLENCE</h2>
                                        <p class="text-base text-gray-600 mt-2">Faculty Evaluation Achievement</p>
                                    </div>

                                    <!-- Body -->
                                    <div class="mb-8 space-y-4">
                                        <p class="text-xl text-gray-700">This is to certify that</p>
                                        
                                        <div class="my-6">
                                            <h3 class="text-5xl font-bold text-blue-900"><?php echo strtoupper($faculty_name); ?></h3>
                                            <div class="w-80 h-0.5 bg-gradient-to-r from-transparent via-blue-600 to-transparent mx-auto mt-3"></div>
                                        </div>
                                        
                                        <p class="text-lg text-gray-700 leading-relaxed max-w-xl mx-auto">
                                            has successfully met the evaluation standards of One Cainta College
                                            with an overall rating of
                                        </p>
                                        
                                        <!-- Rating -->
                                        <div class="my-4">
                                            <span class="text-6xl font-bold text-blue-600"><?php echo number_format($certificate['rating'], 1); ?></span>
                                            <span class="text-3xl text-gray-600 ml-2">/5.0</span>
                                        </div>
                                        
                                        <p class="text-xl text-gray-700">
                                            for the <span class="font-bold text-blue-900"><?php echo $certificate['semester']; ?></span> of 
                                            Academic Year <span class="font-bold text-blue-900"><?php echo $certificate['academic_year']; ?></span>
                                        </p>
                                        
                                        <p class="text-base text-gray-600 mt-4">
                                            Department of <span class="font-semibold"><?php echo $certificate['department']; ?></span>
                                        </p>
                                    </div>

                                    <!-- Signatures -->
                                    <div class="grid grid-cols-2 gap-12 mt-10 pt-6 border-t border-gray-300">
                                        <div class="text-center">
                                            <div class="signature-line mx-auto"></div>
                                            <p class="font-bold text-gray-800 text-lg mt-3">DR. ELIZABETH MENDOZA</p>
                                            <p class="text-sm text-gray-600">College Dean</p>
                                        </div>
                                        <div class="text-center">
                                            <div class="signature-line mx-auto"></div>
                                            <p class="font-bold text-gray-800 text-lg mt-3">PROF. RICARDO SANTOS</p>
                                            <p class="text-sm text-gray-600">Evaluation Committee Head</p>
                                        </div>
                                    </div>

                                    <!-- Issue Date and Certificate ID -->
                                    <div class="mt-8 text-center">
                                        <p class="text-base text-gray-600">
                                            Issued on: <span class="font-semibold"><?php echo $issue_date; ?></span>
                                        </p>
                                        <p class="text-xs text-gray-500 mt-3">
                                            Certificate ID: <?php echo $cert_id; ?>
                                        </p>
                                    </div>

                                    <!-- QR Code (optional) -->
                                    <div class="flex justify-center mt-6">
                                        <div class="w-16 h-16 bg-gray-100 rounded-lg flex items-center justify-center border-2 border-gray-300">
                                            <span class="material-icons text-gray-500 text-3xl">qr_code_scanner</span>
                                        </div>
                                    </div>
                                    <p class="text-[8px] text-gray-400 mt-1">Scan to verify</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Certificate Footer -->
                    <div class="bg-gray-50 px-8 py-4 border-t border-gray-200 flex items-center justify-between no-print">
                        <div class="flex items-center gap-4 text-sm text-gray-600">
                            <span class="flex items-center gap-1">
                                <span class="material-icons text-green-600 text-base">check_circle</span>
                                Authentic Document
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="material-icons text-blue-600 text-base">security</span>
                                Blockchain Verified
                            </span>
                        </div>
                        <div class="flex gap-3">
                            <button onclick="window.location.href='download_certificate.php?id=<?php echo $certificate_id; ?>'" 
                                    class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm">
                                <span class="material-icons text-sm">download</span>
                                Download PDF
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Certificate Details Card -->
                <div class="mt-6 bg-white rounded-xl shadow-lg p-6 no-print">
                    <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <span class="material-icons text-blue-600">info</span>
                        Certificate Details
                    </h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-gray-50 p-3 rounded-lg">
                            <p class="text-xs text-gray-500">Recipient</p>
                            <p class="font-medium text-gray-900"><?php echo $faculty_name; ?></p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded-lg">
                            <p class="text-xs text-gray-500">Issue Date</p>
                            <p class="font-medium text-gray-900"><?php echo $issue_date; ?></p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded-lg">
                            <p class="text-xs text-gray-500">Rating</p>
                            <p class="font-medium text-gray-900"><?php echo number_format($certificate['rating'], 1); ?> / 5.0</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded-lg">
                            <p class="text-xs text-gray-500">Certificate ID</p>
                            <p class="font-medium text-gray-900 text-xs break-all"><?php echo $cert_id; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Floating Action Buttons (for mobile) -->
    <div class="floating-actions no-print lg:hidden">
        <button onclick="window.location.href='download_certificate.php?id=<?php echo $certificate_id; ?>'" 
                class="action-button bg-blue-600 text-white shadow-lg">
            <span class="material-icons">download</span>
        </button>
        <button onclick="window.print()" 
                class="action-button bg-gray-700 text-white">
            <span class="material-icons">print</span>
        </button>
        <button onclick="window.location.href='dashboard.php'" 
                class="action-button bg-indigo-600 text-white">
            <span class="material-icons">home</span>
        </button>
    </div>

    <script>
        function shareCertificate(platform) {
            const url = window.location.href;
            const text = encodeURIComponent('I just received my Certificate of Excellence from One Cainta College! 🎓');
            
            let shareUrl = '';
            if (platform === 'facebook') {
                shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`;
            } else if (platform === 'twitter') {
                shareUrl = `https://twitter.com/intent/tweet?text=${text}&url=${encodeURIComponent(url)}`;
            }
            
            if (shareUrl) {
                window.open(shareUrl, '_blank', 'width=600,height=400');
            }
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+P for print
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            // Ctrl+D for download
            if (e.ctrlKey && e.key === 'd') {
                e.preventDefault();
                window.location.href = 'download_certificate.php?id=<?php echo $certificate_id; ?>';
            }
        });
        
        // Add to localStorage recently viewed
        localStorage.setItem('last_viewed_certificate', '<?php echo $certificate_id; ?>');
    </script>
</body>
</html>