<?php
// ajax/get_suggestions.php
require_once '../config/session.php';
require_once '../chatbot.php';

header('Content-Type: application/json');

if (!SessionManager::isLoggedIn()) {
    echo json_encode([]);
    exit();
}

$chatbot = new Chatbot();
echo json_encode($chatbot->getSuggestions());
?>