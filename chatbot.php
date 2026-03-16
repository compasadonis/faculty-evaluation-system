<?php
// chatbot.php
require_once 'config/database.php';

class Chatbot {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function getResponse($message) {
        $message = strtolower(trim($message));
        
        // Check for exact matches first
        $query = "SELECT response FROM chatbot_responses WHERE keywords LIKE :keyword LIMIT 1";
        $stmt = $this->db->prepare($query);
        
        // Split message into words
        $words = explode(' ', $message);
        
        foreach ($words as $word) {
            $keyword = '%' . $word . '%';
            $stmt->bindParam(':keyword', $keyword);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                return $result['response'];
            }
        }
        
        // Check for multi-word keywords
        $query = "SELECT response FROM chatbot_responses WHERE :message LIKE CONCAT('%', keywords, '%') LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':message', $message);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['response'];
        }
        
        // Default response
        return "I'm sorry, I don't understand that question. You can ask me about:\n" .
               "• How to evaluate faculty\n" .
               "• Ratings and grades\n" .
               "• Certificates\n" .
               "• Deadlines\n" .
               "• Account issues\n" .
               "• Faculty information";
    }
    
    public function saveConversation($user_id, $message, $response) {
        $query = "INSERT INTO chatbot_conversations (user_id, message, response, created_at) 
                  VALUES (:user_id, :message, :response, NOW())";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':response', $response);
        $stmt->execute();
    }
    
    public function getSuggestions() {
        return [
            "How do I evaluate a professor?",
            "What are the rating criteria?",
            "How are certificates generated?",
            "When is the evaluation deadline?",
            "I forgot my password",
            "Thank you"
        ];
    }
}
?>