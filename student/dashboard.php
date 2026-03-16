<?php
// student/dashboard.php
require_once '../config/session.php';
require_once '../config/database.php';

SessionManager::requireUserType('student');

$database = new Database();
$db = $database->getConnection();

// Get student info
$student_query = "SELECT s.*, u.first_name, u.last_name, u.email, u.profile_image 
                  FROM students s 
                  JOIN users u ON s.user_id = u.id 
                  WHERE u.id = :user_id";
$stmt = $db->prepare($student_query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Get faculty list with evaluation status
$faculty_query = "SELECT f.*, u.first_name, u.last_name, u.profile_image,
                         AVG(er.rating) as average_rating,
                         COUNT(DISTINCT e.id) as total_evaluations,
                         EXISTS(
                             SELECT 1 FROM evaluations e2 
                             WHERE e2.faculty_id = f.id 
                             AND e2.student_id = :student_id
                         ) as is_evaluated
                  FROM faculty f
                  JOIN users u ON f.user_id = u.id
                  LEFT JOIN evaluations e ON f.id = e.faculty_id
                  LEFT JOIN evaluation_ratings er ON e.id = er.evaluation_id
                  GROUP BY f.id, u.first_name, u.last_name, u.profile_image";
$stmt = $db->prepare($faculty_query);
$stmt->bindParam(':student_id', $student['id']);
$stmt->execute();
$faculty_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_faculty = count($faculty_list);
$evaluated_count = count(array_filter($faculty_list, function($f) { return $f['is_evaluated']; }));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Faculty Evaluation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        /* Chatbot Styles */
        .chatbot-widget {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            font-family: system-ui, -apple-system, sans-serif;
        }

        .chatbot-button {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            border: none;
            color: white;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .chatbot-button:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0,0,0,0.2);
        }

        .chatbot-container {
            position: absolute;
            bottom: 80px;
            right: 0;
            width: 350px;
            height: 500px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            display: none;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #e5e7eb;
        }

        .chatbot-container.active {
            display: flex;
        }

        .chatbot-header {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chatbot-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .chatbot-header span {
            cursor: pointer;
            font-size: 20px;
        }

        .chatbot-messages {
            flex: 1;
            padding: 16px;
            overflow-y: auto;
            background: #f9fafb;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .message {
            max-width: 80%;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.4;
            word-wrap: break-word;
        }

        .message.user {
            background: #3b82f6;
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }

        .message.bot {
            background: white;
            color: #1f2937;
            align-self: flex-start;
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .typing-indicator {
            display: flex;
            gap: 4px;
            padding: 8px 12px;
            background: white;
            border-radius: 12px;
            align-self: flex-start;
            margin-top: 4px;
        }

        .typing-indicator span {
            width: 8px;
            height: 8px;
            background: #9ca3af;
            border-radius: 50%;
            animation: typing 1s infinite ease-in-out;
        }

        .typing-indicator span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-indicator span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes typing {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .chatbot-suggestions {
            padding: 12px;
            background: white;
            border-top: 1px solid #e5e7eb;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .suggestion-chip {
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            color: #4b5563;
        }

        .suggestion-chip:hover {
            background: #e5e7eb;
            border-color: #d1d5db;
        }

        .chatbot-input {
            padding: 12px;
            background: white;
            border-top: 1px solid #e5e7eb;
            display: flex;
            gap: 8px;
        }

        .chatbot-input input {
            flex: 1;
            padding: 10px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 24px;
            outline: none;
            font-size: 14px;
            transition: border-color 0.2s ease;
        }

        .chatbot-input input:focus {
            border-color: #3b82f6;
        }

        .chatbot-input button {
            background: #3b82f6;
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s ease;
        }

        .chatbot-input button:hover {
            background: #2563eb;
        }

        .chatbot-input button:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }
    </style>
</head>
<body class="min-h-screen bg-gray-50">
    <?php include '../components/navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Student Dashboard</h1>
            <p class="text-gray-600">Evaluate your professors for this semester</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Total Evaluations</p>
                        <p class="text-3xl font-bold text-gray-900"><?php echo $evaluated_count; ?>/<?php echo $total_faculty; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-blue-600">check_circle</span>
                    </div>
                </div>
                <div class="mt-4 bg-gray-100 rounded-full h-2">
                    <div class="bg-blue-600 h-2 rounded-full transition-all" style="width: <?php echo ($evaluated_count / max($total_faculty, 1)) * 100; ?>%"></div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Current Semester</p>
                        <p class="text-xl font-bold text-gray-900">2nd Semester</p>
                        <p class="text-sm text-gray-500">AY 2025-2026</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-green-600">calendar_today</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Enrolled Subjects</p>
                        <p class="text-3xl font-bold text-gray-900"><?php echo $total_faculty; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <span class="material-icons text-purple-600">menu_book</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="mb-6">
            <input type="text" id="searchInput" placeholder="Search by faculty name, subject, or department..." class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        </div>

        <!-- Faculty List -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">Your Faculty Members</h2>
                <p class="text-sm text-gray-600 mt-1">Click on a faculty to evaluate</p>
            </div>
            <div class="divide-y divide-gray-100" id="facultyList">
                <?php foreach ($faculty_list as $faculty): ?>
                <div class="faculty-item p-6 hover:bg-gray-50 transition-colors" 
                     data-name="<?php echo strtolower($faculty['first_name'] . ' ' . $faculty['last_name']); ?>"
                     data-subject="<?php echo strtolower($faculty['subject']); ?>"
                     data-department="<?php echo strtolower($faculty['department']); ?>">
                    <div class="flex items-center gap-4">
                        <img src="../assets/images/<?php echo htmlspecialchars($faculty['profile_image'] ?? 'default-avatar.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?>" 
                             class="w-16 h-16 rounded-full object-cover">
                        <div class="flex-1">
                            <h3 class="text-lg font-bold text-gray-900"><?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></h3>
                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($faculty['subject']); ?></p>
                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($faculty['department']); ?></p>
                        </div>
                        <div class="text-center px-4">
                            <div class="flex items-center gap-1 mb-1">
                                <span class="material-icons text-yellow-500 text-sm">star</span>
                                <span class="font-bold text-gray-900"><?php echo number_format($faculty['average_rating'] ?? 0, 1); ?></span>
                            </div>
                            <p class="text-xs text-gray-500"><?php echo $faculty['total_evaluations'] ?? 0; ?> reviews</p>
                        </div>
                        <?php if ($faculty['is_evaluated']): ?>
                            <div class="flex items-center gap-2 px-6 py-2 bg-green-100 text-green-700 rounded-lg">
                                <span class="material-icons text-sm">check_circle</span>
                                <span class="font-medium">Evaluated</span>
                            </div>
                        <?php else: ?>
                            <a href="evaluate.php?faculty_id=<?php echo $faculty['id']; ?>" 
                               class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
                                Evaluate Now
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Chatbot Widget -->
    <div class="chatbot-widget">
        <div class="chatbot-container" id="chatbotContainer">
            <div class="chatbot-header">
                <h3>🤖 OCC Assistant</h3>
                <span class="material-icons" onclick="toggleChatbot()">close</span>
            </div>
            
            <div class="chatbot-messages" id="chatMessages">
                <div class="message bot">
                    👋 Hello! I'm your OCC Faculty Evaluation Assistant. How can I help you today?
                </div>
            </div>
            
            <div class="chatbot-suggestions" id="suggestions">
                <span class="suggestion-chip" onclick="useSuggestion('How do I evaluate a professor?')">How do I evaluate a professor?</span>
                <span class="suggestion-chip" onclick="useSuggestion('What are the rating criteria?')">What are the rating criteria?</span>
                <span class="suggestion-chip" onclick="useSuggestion('How are certificates generated?')">How are certificates generated?</span>
                <span class="suggestion-chip" onclick="useSuggestion('When is the deadline?')">When is the deadline?</span>
                <span class="suggestion-chip" onclick="useSuggestion('I forgot my password')">I forgot my password</span>
            </div>
            
            <div class="chatbot-input">
                <input type="text" id="userInput" placeholder="Type your message..." onkeypress="handleKeyPress(event)">
                <button onclick="sendMessage()" id="sendButton">
                    <span class="material-icons">send</span>
                </button>
            </div>
        </div>
        
        <button class="chatbot-button" onclick="toggleChatbot()">
            <span class="material-icons">chat</span>
        </button>
    </div>

    <script>
        // Chatbot responses database
        const chatbotResponses = {
            'hello': 'Hello! How can I help you with the faculty evaluation system today?',
            'hi': 'Hi there! What would you like to know about the evaluation system?',
            'hey': 'Hey! How can I assist you?',
            'evaluate': 'To evaluate a faculty member, go to your Student Dashboard and click "Evaluate Now" on the professor you want to rate. You\'ll be asked to rate them on multiple criteria.',
            'evaluation': 'The evaluation process involves rating faculty members on 5 criteria: Teaching Effectiveness, Subject Matter Expertise, Communication Skills, Classroom Management, and Professionalism.',
            'rate': 'You can rate faculty members from 1-5 stars, with 5 being the highest. Each criterion is rated separately.',
            'rating': 'Faculty ratings are based on a 5-star system. The overall rating is the average of all criteria ratings.',
            'criteria': 'The evaluation criteria are:\n• Teaching Effectiveness\n• Subject Matter Expertise\n• Communication Skills\n• Classroom Management\n• Professionalism',
            'certificate': 'Certificates are automatically generated for faculty who achieve an average rating of 4.0 or higher across all criteria.',
            'certificates': 'Faculty members receive certificates of excellence when they maintain high evaluation scores. Students can view these certificates on faculty profiles.',
            'deadline': 'Evaluation deadlines are set by the admin. Please check your dashboard for announcements about deadlines this semester.',
            'when': 'The current evaluation period is for the 2nd Semester, AY 2025-2026. You have until the end of the semester to complete your evaluations.',
            'password': 'If you forgot your password, please click the "Forgot Password" link on the login page or contact the system administrator.',
            'forgot': 'For password issues, please use the "Forgot Password" option on the login page or email admin@onecainta.edu.ph for assistance.',
            'faculty': 'Faculty members are evaluated by students each semester. You can see their current ratings and number of reviews on the dashboard.',
            'professor': 'You can evaluate all your professors this semester. Each professor appears in your dashboard with their subject and department.',
            'admin': 'For administrative concerns, please contact the admin at admin@onecainta.edu.ph',
            'thank': 'You\'re welcome! Is there anything else I can help you with?',
            'thanks': 'Happy to help! Feel free to ask if you have more questions.',
            'goodbye': 'Goodbye! Have a great day and thank you for using the evaluation system!',
            'bye': 'See you later! Don\'t forget to complete your evaluations.',
            'help': 'I can help you with:\n• How to evaluate faculty\n• Rating system and criteria\n• Certificates\n• Deadlines\n• Account issues\n• Faculty information',
            'what': 'I\'m the OCC Faculty Evaluation Assistant. I can answer questions about the evaluation system, ratings, certificates, and more.',
            'who': 'I\'m your virtual assistant for the One Cainta College Faculty Evaluation System.',
            'default': 'I\'m sorry, I don\'t understand that question. You can ask me about:\n\n• How to evaluate faculty\n• Rating system and criteria\n• Certificates\n• Deadlines\n• Account issues\n• Faculty information\n\nOr click one of the suggestion chips below.'
        };

        function toggleChatbot() {
            const container = document.getElementById('chatbotContainer');
            container.classList.toggle('active');
            if (container.classList.contains('active')) {
                document.getElementById('userInput').focus();
            }
        }

        function useSuggestion(suggestion) {
            document.getElementById('userInput').value = suggestion;
            sendMessage();
        }

        function handleKeyPress(event) {
            if (event.key === 'Enter') {
                sendMessage();
            }
        }

        function showTypingIndicator() {
            const messages = document.getElementById('chatMessages');
            const indicator = document.createElement('div');
            indicator.className = 'typing-indicator';
            indicator.id = 'typingIndicator';
            indicator.innerHTML = '<span></span><span></span><span></span>';
            messages.appendChild(indicator);
            messages.scrollTop = messages.scrollHeight;
        }

        function hideTypingIndicator() {
            const indicator = document.getElementById('typingIndicator');
            if (indicator) {
                indicator.remove();
            }
        }

        function getBotResponse(message) {
            message = message.toLowerCase().trim();
            
            // Check for exact matches
            for (let key in chatbotResponses) {
                if (message.includes(key)) {
                    return chatbotResponses[key];
                }
            }
            
            // Check for multi-word combinations
            if (message.includes('how to') && message.includes('evaluate')) {
                return chatbotResponses['evaluate'];
            }
            if (message.includes('what is') && message.includes('criteria')) {
                return chatbotResponses['criteria'];
            }
            if (message.includes('how') && message.includes('certificate')) {
                return chatbotResponses['certificate'];
            }
            
            // Default response
            return chatbotResponses['default'];
        }

        function sendMessage() {
            const input = document.getElementById('userInput');
            const message = input.value.trim();
            
            if (message === '') return;
            
            // Disable input while processing
            const sendButton = document.getElementById('sendButton');
            sendButton.disabled = true;
            input.disabled = true;
            
            // Add user message to chat
            const messages = document.getElementById('chatMessages');
            const userMessage = document.createElement('div');
            userMessage.className = 'message user';
            userMessage.textContent = message;
            messages.appendChild(userMessage);
            messages.scrollTop = messages.scrollHeight;
            
            // Clear input
            input.value = '';
            
            // Show typing indicator
            showTypingIndicator();
            
            // Simulate typing delay
            setTimeout(() => {
                hideTypingIndicator();
                
                // Get bot response
                const response = getBotResponse(message);
                
                // Add bot response
                const botMessage = document.createElement('div');
                botMessage.className = 'message bot';
                botMessage.innerHTML = response.replace(/\n/g, '<br>');
                messages.appendChild(botMessage);
                messages.scrollTop = messages.scrollHeight;
                
                // Re-enable input
                sendButton.disabled = false;
                input.disabled = false;
                input.focus();
            }, 1000);
        }
    </script>
</body>
</html>