<?php
// src/Controllers/SearchController.php
require_once __DIR__ . '/../config/db.php';

class SearchController
{
    public function live(): void
    {
        header('Content-Type: application/json');

        $q = trim($_GET['q'] ?? '');
        if ($q === '') {
            echo json_encode(['success' => true, 'users' => [], 'posts' => [], 'comments' => []]);
            return;
        }

        $pdo = getPDO();
        $like = '%' . $q . '%';

        $users = $this->query($pdo, "SELECT id, nom FROM users WHERE nom LIKE :q LIMIT 5", [':q' => $like]);
        $posts = $this->query($pdo, "SELECT id, titre, contenu FROM posts WHERE titre LIKE :q OR contenu LIKE :q LIMIT 5", [':q' => $like]);
        $comments = $this->query($pdo, "SELECT c.id, c.contenu, c.post_id, u.nom AS auteur
                                         FROM comments c
                                         JOIN users u ON c.utilisateur_id = u.id
                                         WHERE c.contenu LIKE :q
                                         LIMIT 5", [':q' => $like]);

        echo json_encode([
            'success'  => true,
            'users'    => $users,
            'posts'    => $posts,
            'comments' => $comments,
        ]);
    }

    private function query(PDO $pdo, string $sql, array $params): array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
