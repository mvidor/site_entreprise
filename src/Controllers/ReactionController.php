<?php
// src/Controllers/ReactionController.php
require_once __DIR__ . '/../Models/Reaction.php';
require_once __DIR__ . '/../Models/Post.php';
require_once __DIR__ . '/../Models/Notification.php';

class ReactionController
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

    public function toggle(): void
    {
        $this->requireLoginJson();
        header('Content-Type: application/json');

        $postId = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
        $type = $_POST['type'] ?? 'like';

        if ($postId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Post manquant']);
            return;
        }

        $post = Post::findById($postId);
        if (!$post) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Publication introuvable']);
            return;
        }

        try {
            $result = Reaction::toggle($postId, (int)$_SESSION['user_id'], $type);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur SQL: ' . $e->getMessage()]);
            return;
        }

        // Notification au propriétaire du post pour un like
        if ($result['user_reaction'] === $type && $post && isset($post['utilisateur_id'])) {
            $ownerId = (int)$post['utilisateur_id'];
            $currentId = (int)$_SESSION['user_id'];
            if ($ownerId !== $currentId) {
                Notification::create($ownerId, "Votre publication \"{$post['titre']}\" a reçu une réaction.");
            }
        }

        echo json_encode([
            'success' => true,
            'counts'  => $result['counts'],
            'user_reaction' => $result['user_reaction'],
        ]);
    }
}
