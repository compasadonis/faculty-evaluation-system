<?php
// faculty/download_certificate.php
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
    header("Location: dashboard.php?error=You don't have permission to download this certificate");
    exit();
}

$faculty_name = $certificate['first_name'] . ' ' . $certificate['last_name'];
$issue_date = date('F j, Y', strtotime($certificate['issue_date']));
$cert_id = 'OCC-FS-' . str_pad($certificate['id'], 4, '0', STR_PAD_LEFT) . '-' . date('Y', strtotime($certificate['issue_date']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Excellence - <?php echo $faculty_name; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
            }
            .certificate-border {
                border: 12px solid #1e3a8a !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                page-break-inside: avoid;
                max-width: 900px;
                margin: 0 auto;
            }
            .bg-gradient-to-br {
                background: linear-gradient(to bottom right, white, #f0f9ff) !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        .certificate-border {
            border: 12px solid #1e3a8a;
            position: relative;
            max-width: 900px;
            margin: 0 auto;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .certificate-inner {
            border: 2px solid #93c5fd;
            position: relative;
            z-index: 2;
        }
        
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 140px;
            font-weight: bold;
            color: rgba(59, 130, 246, 0.08);
            white-space: nowrap;
            z-index: 1;
            pointer-events: none;
        }
        
        .signature-line {
            width: 180px;
            height: 2px;
            background: #4b5563;
            margin: 0 auto 8px;
        }
        
        .corner-decoration {
            position: absolute;
            width: 40px;
            height: 40px;
            border-color: #2563eb;
            z-index: 10;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col items-center justify-center p-6">

    <!-- Action Buttons (hidden when printing) -->
    <div class="no-print w-full max-w-3xl mb-6">
        <div class="flex flex-wrap justify-between items-center gap-4">
            <button onclick="window.location.href='dashboard.php'" class="flex items-center gap-2 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                <span class="material-icons text-base">arrow_back</span>
                <span class="text-sm">Back to Dashboard</span>
            </button>
            <button onclick="window.print()" class="flex items-center gap-2 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors shadow-md">
                <span class="material-icons">print</span>
                <span class="text-sm font-medium">Print / Save PDF</span>
            </button>
        </div>
        
        <!-- Instructions -->
        <div class="mt-4 bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <span class="material-icons text-blue-600">info</span>
                <div>
                    <p class="font-medium text-blue-900 text-sm">Print or Save as PDF</p>
                    <p class="text-xs text-blue-700">
                        Click "Print / Save PDF" then choose "Save as PDF" or "Microsoft Print to PDF". 
                        The certificate is sized perfectly for letter-size paper.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Certificate Container -->
    <div class="certificate-container w-full max-w-3xl">
        <!-- Certificate -->
        <div class="certificate-border bg-white shadow-2xl" id="certificate">
            <!-- Decorative corners -->
            <div class="corner-decoration absolute top-4 left-4 border-t-4 border-l-4 hidden md:block"></div>
            <div class="corner-decoration absolute top-4 right-4 border-t-4 border-r-4 hidden md:block"></div>
            <div class="corner-decoration absolute bottom-4 left-4 border-b-4 border-l-4 hidden md:block"></div>
            <div class="corner-decoration absolute bottom-4 right-4 border-b-4 border-r-4 hidden md:block"></div>
            
            <div class="certificate-inner m-5 p-8 relative bg-gradient-to-br from-white to-blue-50">
                <!-- Watermark -->
                <div class="watermark hidden md:block">OCC</div>
                
                <!-- Content -->
                <div class="relative z-20 text-center">
                    <!-- Header -->
                    <div class="mb-5">
                        <div class="flex justify-center mb-3">
                            <div class="w-20 h-20 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-full flex items-center justify-center shadow-lg">
                                <span class="material-icons text-white text-4xl">school</span>
                            </div>
                        </div>
                        <h1 class="text-4xl font-bold text-blue-900 tracking-wide">ONE CAINTA COLLEGE</h1>
                        <p class="text-base text-gray-600 mt-1">Cainta, Rizal, Philippines</p>
                        <div class="w-24 h-1 bg-gradient-to-r from-blue-600 to-indigo-600 mx-auto mt-4"></div>
                    </div>

                    <!-- Certificate Title -->
                    <div class="mb-5">
                        <h2 class="text-3xl font-bold text-gray-800">CERTIFICATE OF EXCELLENCE</h2>
                        <p class="text-sm text-gray-600 mt-1">Faculty Evaluation Achievement</p>
                    </div>

                    <!-- Body -->
                    <div class="mb-6 space-y-3">
                        <p class="text-base text-gray-700">This is to certify that</p>
                        
                        <div class="my-4">
                            <h3 class="text-4xl font-bold text-blue-900"><?php echo strtoupper($faculty_name); ?></h3>
                            <div class="w-64 h-0.5 bg-gradient-to-r from-transparent via-blue-600 to-transparent mx-auto mt-2"></div>
                        </div>
                        
                        <p class="text-sm text-gray-700 leading-relaxed max-w-lg mx-auto">
                            has successfully met the evaluation standards of One Cainta College
                            with an overall rating of
                        </p>
                        
                        <!-- Rating -->
                        <div class="my-3">
                            <span class="text-5xl font-bold text-blue-600"><?php echo number_format($certificate['rating'], 1); ?></span>
                            <span class="text-2xl text-gray-600 ml-1">/5.0</span>
                        </div>
                        
                        <p class="text-base text-gray-700">
                            for the <span class="font-bold text-blue-900"><?php echo $certificate['semester']; ?></span> of 
                            Academic Year <span class="font-bold text-blue-900"><?php echo $certificate['academic_year']; ?></span>
                        </p>
                        
                        <p class="text-sm text-gray-600 mt-2">
                            Department of <span class="font-semibold"><?php echo $certificate['department']; ?></span>
                        </p>
                    </div>

                    <!-- Signatures -->
                    <div class="grid grid-cols-2 gap-8 mt-8 pt-5 border-t border-gray-300">
                        <div class="text-center">
                            <div class="signature-line mx-auto"></div>
                            <p class="font-bold text-gray-800 text-base mt-2">DR. ELIZABETH MENDOZA</p>
                            <p class="text-xs text-gray-600">College Dean</p>
                        </div>
                        <div class="text-center">
                            <div class="signature-line mx-auto"></div>
                            <p class="font-bold text-gray-800 text-base mt-2">PROF. RICARDO SANTOS</p>
                            <p class="text-xs text-gray-600">Evaluation Committee Head</p>
                        </div>
                    </div>

                    <!-- Issue Date and Certificate ID -->
                    <div class="mt-6 text-center">
                        <p class="text-sm text-gray-600">
                            Issued on: <span class="font-medium"><?php echo $issue_date; ?></span>
                        </p>
                        <p class="text-xs text-gray-500 mt-2">
                            Certificate ID: <?php echo $cert_id; ?>
                        </p>
                    </div>

                    <!-- Seal/Logo -->
                    <div class="flex justify-center mt-5">
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-600 to-indigo-700 flex items-center justify-center border-2 border-white shadow-md">
                            <span class="material-icons text-white text-2xl">verified</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        @media print {
            body {
                background: white;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                padding: 0;
                margin: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
            }
            .certificate-container {
                max-width: 850px;
                margin: 0 auto;
            }
            .certificate-border {
                border: 12px solid #1e3a8a !important;
                box-shadow: none !important;
            }
            .bg-gradient-to-br {
                background: linear-gradient(to bottom right, white, #eff6ff) !important;
            }
        }
    </style>
</body>
</html>