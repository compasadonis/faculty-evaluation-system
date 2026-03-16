<?php
// student/evaluate.php
require_once '../config/session.php';
require_once '../config/database.php';

SessionManager::requireUserType('student');

$database = new Database();
$db = $database->getConnection();

$faculty_id = $_GET['faculty_id'] ?? null;

if (!$faculty_id) {
    header("Location: dashboard.php");
    exit();
}

// Get faculty info
$faculty_query = "SELECT f.*, u.first_name, u.last_name, u.profile_image,
                         AVG(er.rating) as average_rating
                  FROM faculty f
                  JOIN users u ON f.user_id = u.id
                  LEFT JOIN evaluations e ON f.id = e.faculty_id
                  LEFT JOIN evaluation_ratings er ON e.id = er.evaluation_id
                  WHERE f.id = :faculty_id
                  GROUP BY f.id, u.first_name, u.last_name, u.profile_image";
$stmt = $db->prepare($faculty_query);
$stmt->bindParam(':faculty_id', $faculty_id);
$stmt->execute();
$faculty = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$faculty) {
    header("Location: dashboard.php");
    exit();
}

// Get student info
$student_query = "SELECT id FROM students WHERE user_id = :user_id";
$stmt = $db->prepare($student_query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if already evaluated
$check_query = "SELECT id FROM evaluations WHERE faculty_id = :faculty_id AND student_id = :student_id";
$stmt = $db->prepare($check_query);
$stmt->bindParam(':faculty_id', $faculty_id);
$stmt->bindParam(':student_id', $student['id']);
$stmt->execute();
if ($stmt->fetch()) {
    header("Location: dashboard.php");
    exit();
}

// Get evaluation criteria
$criteria_query = "SELECT * FROM evaluation_criteria WHERE is_active = 1";
$stmt = $db->prepare($criteria_query);
$stmt->execute();
$criteria_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comments = $_POST['comments'] ?? '';
    $ratings = $_POST['ratings'] ?? [];
    
    // Validate all criteria are rated
    $all_rated = true;
    foreach ($criteria_list as $criteria) {
        if (!isset($ratings[$criteria['id']]) || $ratings[$criteria['id']] < 1 || $ratings[$criteria['id']] > 5) {
            $all_rated = false;
            break;
        }
    }
    
    if ($all_rated) {
        try {
            $db->beginTransaction();
            
            // Insert evaluation
            $eval_query = "INSERT INTO evaluations (student_id, faculty_id, semester, academic_year, comments) 
                          VALUES (:student_id, :faculty_id, '2nd Semester', '2025-2026', :comments)";
            $stmt = $db->prepare($eval_query);
            $stmt->bindParam(':student_id', $student['id']);
            $stmt->bindParam(':faculty_id', $faculty_id);
            $stmt->bindParam(':comments', $comments);
            $stmt->execute();
            
            $evaluation_id = $db->lastInsertId();
            
            // Insert ratings
            $rating_query = "INSERT INTO evaluation_ratings (evaluation_id, criteria_id, rating) 
                            VALUES (:evaluation_id, :criteria_id, :rating)";
            $stmt = $db->prepare($rating_query);
            
            foreach ($ratings as $criteria_id => $rating) {
                $stmt->bindParam(':evaluation_id', $evaluation_id);
                $stmt->bindParam(':criteria_id', $criteria_id);
                $stmt->bindParam(':rating', $rating);
                $stmt->execute();
            }
            
            $db->commit();
            
            // Check if faculty qualifies for certificate
            $avg_query = "SELECT AVG(rating) as avg_rating 
                         FROM evaluation_ratings er
                         JOIN evaluations e ON er.evaluation_id = e.id
                         WHERE e.faculty_id = :faculty_id";
            $stmt = $db->prepare($avg_query);
            $stmt->bindParam(':faculty_id', $faculty_id);
            $stmt->execute();
            $avg_result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($avg_result['avg_rating'] >= 4.0) {
                // Generate certificate
                $cert_query = "INSERT INTO certificates (faculty_id, semester, academic_year, rating, status) 
                              VALUES (:faculty_id, '2nd Semester', '2025-2026', :rating, 'passed')";
                $stmt = $db->prepare($cert_query);
                $stmt->bindParam(':faculty_id', $faculty_id);
                $stmt->bindParam(':rating', $avg_result['avg_rating']);
                $stmt->execute();
            }
            
            $_SESSION['success'] = "Evaluation submitted successfully!";
            header("Location: dashboard.php");
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Error submitting evaluation: " . $e->getMessage();
        }
    } else {
        $error = "Please rate all criteria before submitting";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluate Faculty - Faculty Evaluation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="min-h-screen bg-gray-50">
    <?php include '../components/navbar.php'; ?>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Back Button -->
        <a href="dashboard.php" class="flex items-center gap-2 text-gray-600 hover:text-gray-900 mb-6">
            <span class="material-icons text-sm">arrow_back</span>
            Back to Dashboard
        </a>

        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Faculty Info Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
            <div class="flex items-center gap-4">
                <img src="../assets/images/<?php echo htmlspecialchars($faculty['profile_image'] ?? 'default-avatar.jpg'); ?>" 
                     alt="<?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?>" 
                     class="w-20 h-20 rounded-full object-cover">
                <div class="flex-1">
                    <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></h1>
                    <p class="text-gray-600"><?php echo htmlspecialchars($faculty['subject']); ?></p>
                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($faculty['department']); ?></p>
                </div>
                <div class="text-center">
                    <div class="flex items-center gap-1 mb-1">
                        <span class="material-icons text-yellow-500 text-lg">star</span>
                        <span class="text-xl font-bold text-gray-900"><?php echo number_format($faculty['average_rating'] ?? 0, 1); ?></span>
                    </div>
                    <p class="text-xs text-gray-500">Current Rating</p>
                </div>
            </div>
        </div>

        <!-- Evaluation Form -->
        <form method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Faculty Evaluation</h2>
                    <p class="text-sm text-gray-600 mt-1">Rate your experience with this faculty member</p>
                </div>
            </div>

            <div class="space-y-6 mb-8">
                <?php foreach ($criteria_list as $criteria): ?>
                <div class="border-b border-gray-100 pb-6 last:border-0">
                    <div class="mb-3">
                        <h3 class="font-bold text-gray-900"><?php echo htmlspecialchars($criteria['label']); ?></h3>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($criteria['description']); ?></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <button type="button" onclick="setRating(<?php echo $criteria['id']; ?>, <?php echo $i; ?>)" class="rating-star group" data-criteria="<?php echo $criteria['id']; ?>" data-rating="<?php echo $i; ?>">
                            <span class="material-icons text-4xl transition-all text-gray-300 hover:text-yellow-400 star-<?php echo $criteria['id']; ?>-<?php echo $i; ?>">star</span>
                        </button>
                        <?php endfor; ?>
                        <input type="hidden" name="ratings[<?php echo $criteria['id']; ?>]" id="rating-<?php echo $criteria['id']; ?>" value="0">
                        <span class="ml-4 text-lg font-bold text-gray-900" id="rating-value-<?php echo $criteria['id']; ?>">0 / 5</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="mb-6">
                <label class="block font-bold text-gray-900 mb-2">Additional Comments (Optional)</label>
                <textarea name="comments" rows="5" placeholder="Share your thoughts about this faculty member's teaching style, strengths, or areas for improvement..." class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"></textarea>
            </div>

            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <div class="flex items-start gap-3">
                    <span class="material-icons text-blue-600">email</span>
                    <div>
                        <p class="font-medium text-blue-900">Email Notification</p>
                        <p class="text-sm text-blue-700">You will receive a confirmation email after submitting your evaluation.</p>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition-colors font-medium flex items-center justify-center gap-2">
                <span class="material-icons text-sm">send</span>
                Submit Evaluation
            </button>
        </form>
    </div>

    <script>
        function setRating(criteriaId, rating) {
            document.getElementById(`rating-${criteriaId}`).value = rating;
            document.getElementById(`rating-value-${criteriaId}`).textContent = rating + ' / 5';
            
            // Update star colors
            for (let i = 1; i <= 5; i++) {
                const star = document.querySelector(`.star-${criteriaId}-${i}`);
                if (star) {
                    if (i <= rating) {
                        star.className = 'material-icons text-4xl transition-all text-yellow-500';
                    } else {
                        star.className = 'material-icons text-4xl transition-all text-gray-300';
                    }
                }
            }
        }
    </script>
</body>
</html>