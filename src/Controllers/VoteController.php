<?php
// src/Controllers/VoteController.php
require_once __DIR__ . '/../Models/CommentVote.php';
require_once __DIR__ . '/../Models/Comment.php';

class VoteController
{
    private function requireLoginJson(): void
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Connexion requise']);
            exit;
        }
    }

    public function commenter(): void
    {
        $this->requireLoginJson();
        header('Content-Type: application/json');

        $commentId = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
        $value = isset($_POST['value']) ? (int)$_POST['value'] : 0;

        if ($commentId <= 0 || !in_array($value, [1, -1], true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Requête invalide']);
            return;
        }

        if (!Comment::findById($commentId)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Commentaire introuvable']);
            return;
        }

        try {
            $result = CommentVote::setVote($commentId, (int)$_SESSION['user_id'], $value);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur SQL: ' . $e->getMessage()]);
            return;
        }

        echo json_encode(['success' => true] + $result);
    }
}
