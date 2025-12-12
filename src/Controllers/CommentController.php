<?php
// src/Controllers/CommentController.php
require_once __DIR__ . '/../Models/Comment.php';
require_once __DIR__ . '/../Models/Post.php';

class CommentController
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

    public function ajouter(): void
    {
        $this->requireLoginJson();
        header('Content-Type: application/json');

        if (!isset($_POST['post_id'], $_POST['contenu'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Requête incomplète']);
            return;
        }

        $postId = (int)$_POST['post_id'];
        $contenu = trim($_POST['contenu']);

        if ($postId <= 0 || $contenu === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Contenu manquant']);
            return;
        }

        if (!Post::findById($postId)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Message introuvable']);
            return;
        }

        $userId = (int)$_SESSION['user_id'];

        try {
            $comment = Comment::insert($postId, $userId, $contenu);
            $post = Post::findById($postId);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur SQL: ' . $e->getMessage()]);
            return;
        }

        if (!$comment) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => "Erreur lors de l'enregistrement"]);
            return;
        }

        // Notification au propriétaire du post (hors auteur du commentaire)
        if ($post && isset($post['utilisateur_id']) && (int)$post['utilisateur_id'] !== $userId) {
            require_once __DIR__ . '/../Models/Notification.php';
            $message = "Nouveau commentaire sur votre publication \"{$post['titre']}\"";
            Notification::create((int)$post['utilisateur_id'], $message);
        }

        echo json_encode([
            'success' => true,
            'comment' => $comment,
        ]);
    }

    public function modifier(): void
    {
        $this->requireLoginJson();
        header('Content-Type: application/json');

        if (!isset($_POST['id'], $_POST['contenu'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Requête incomplète']);
            return;
        }

        $id = (int)$_POST['id'];
        $contenu = trim($_POST['contenu']);

        if ($id <= 0 || $contenu === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Données invalides']);
            return;
        }

        try {
            $comment = Comment::updateContent($id, (int)$_SESSION['user_id'], $contenu);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur SQL: ' . $e->getMessage()]);
            return;
        }

        if (!$comment) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Modification refusée']);
            return;
        }

        echo json_encode(['success' => true, 'comment' => $comment]);
    }
}
