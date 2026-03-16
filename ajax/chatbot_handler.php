<?php
// ajax/chatbot_handler.php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../chatbot.php';

header('Content-Type: application/json');

if (!SessionManager::isLoggedIn()) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$message = $_POST['message'] ?? '';

if (empty($message)) {
    echo json_encode(['response' => 'Please type a message.']);
    exit();
}

$chatbot = new Chatbot();
$response = $chatbot->getResponse($message);

// Save conversation
$chatbot->saveConversation($_SESSION['user_id'], $message, $response);

echo json_encode(['response' => $response]);
?>