<?php
// src/Models/Comment.php
require_once __DIR__ . '/../config/db.php';

class Comment
{
    /**
        * Insère un commentaire et retourne la ligne complète (avec auteur) ou null en cas d'échec.
        */
    public static function insert(int $postId, int $userId, string $contenu): ?array
    {
        $pdo = getPDO();
        $sql = "INSERT INTO comments (contenu, post_id, utilisateur_id)
                VALUES (:contenu, :post_id, :utilisateur_id)";
        $stmt = $pdo->prepare($sql);

        $ok = $stmt->execute([
            ':contenu'        => $contenu,
            ':post_id'        => $postId,
            ':utilisateur_id' => $userId,
        ]);

        if (!$ok) {
            return null;
        }

        $id = (int)$pdo->lastInsertId();
        return self::findById($id);
    }

    public static function findById(int $id, ?int $currentUserId = null): ?array
    {
        $pdo = getPDO();
        $dateCol = self::dateColumn();

        $votesJoin = self::hasVotesTable($pdo)
            ? "LEFT JOIN comment_votes cv ON cv.comment_id = c.id
               LEFT JOIN comment_votes cu ON cu.comment_id = c.id AND cu.utilisateur_id = :user_id"
            : "";

        $votesSelect = self::hasVotesTable($pdo)
            ? "COALESCE(SUM(CASE WHEN cv.value = 1 THEN 1 ELSE 0 END), 0) AS upvotes,
               COALESCE(SUM(CASE WHEN cv.value = -1 THEN 1 ELSE 0 END), 0) AS downvotes,
               MAX(CASE WHEN cu.utilisateur_id IS NOT NULL THEN cu.value END) AS current_user_vote,"
            : "0 AS upvotes, 0 AS downvotes, 0 AS current_user_vote,";

        $groupBy = self::hasVotesTable($pdo)
            ? "GROUP BY c.id, c.contenu, c.post_id, c.utilisateur_id, {$dateCol}, u.nom"
            : "";

        $sql = "SELECT c.id,
                       c.contenu,
                       c.post_id,
                       c.utilisateur_id,
                       {$dateCol} AS date_creation,
                       u.nom AS auteur,
                       {$votesSelect}
                       1 AS dummy
                FROM comments c
                JOIN users u ON c.utilisateur_id = u.id
                {$votesJoin}
                WHERE c.id = :id
                {$groupBy}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id'      => $id,
            ':user_id' => $currentUserId ?? 0,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
        * Retourne les commentaires groupés par post_id.
        *
        * @return array<int, array<int, array<string, mixed>>>
        */
    public static function findByPostIds(array $postIds, ?int $currentUserId = null): array
    {
        if (empty($postIds)) {
            return [];
        }

        $pdo = getPDO();
        $placeholders = implode(',', array_fill(0, count($postIds), '?'));
        $dateCol = self::dateColumn();

        $hasVotes = self::hasVotesTable($pdo);

        $votesJoin = $hasVotes
            ? "LEFT JOIN comment_votes cv ON cv.comment_id = c.id
               LEFT JOIN comment_votes cu ON cu.comment_id = c.id AND cu.utilisateur_id = ?"
            : "";

        $votesSelect = $hasVotes
            ? "COALESCE(SUM(CASE WHEN cv.value = 1 THEN 1 ELSE 0 END), 0) AS upvotes,
               COALESCE(SUM(CASE WHEN cv.value = -1 THEN 1 ELSE 0 END), 0) AS downvotes,
               MAX(CASE WHEN cu.utilisateur_id IS NOT NULL THEN cu.value END) AS current_user_vote,"
            : "0 AS upvotes, 0 AS downvotes, 0 AS current_user_vote,";

        $groupBy = $hasVotes
            ? "GROUP BY c.id, c.contenu, c.post_id, c.utilisateur_id, {$dateCol}, u.nom"
            : "";

        $sql = "SELECT c.id,
                       c.contenu,
                       c.post_id,
                       c.utilisateur_id,
                       {$dateCol} AS date_creation,
                       u.nom AS auteur,
                       {$votesSelect}
                       1 AS dummy
                FROM comments c
                JOIN users u ON c.utilisateur_id = u.id
                {$votesJoin}
                WHERE c.post_id IN ($placeholders)
                {$groupBy}
                ORDER BY {$dateCol} ASC";

        $stmt = $pdo->prepare($sql);
        $params = array_merge([$currentUserId ?? 0], $postIds);
        $stmt->execute($params);

        $rows = $stmt->fetchAll();
        $byPost = [];

        foreach ($rows as $row) {
            $byPost[$row['post_id']][] = $row;
        }

        return $byPost;
    }

    public static function updateContent(int $id, int $userId, string $contenu): ?array
    {
        $pdo = getPDO();
        $sql = "UPDATE comments SET contenu = :contenu WHERE id = :id AND utilisateur_id = :utilisateur_id";
        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute([
            ':contenu'        => $contenu,
            ':id'             => $id,
            ':utilisateur_id' => $userId,
        ]);

        if (!$ok || $stmt->rowCount() === 0) {
            return null;
        }

        return self::findById($id, $userId);
    }
    private static function dateColumn(): string
    {
        static $col = null;
        if ($col !== null) {
            return $col;
        }

        $pdo = getPDO();
        $candidates = ['date_creation', 'created_at', 'date_commentaire'];

        foreach ($candidates as $candidate) {
            $stmt = $pdo->prepare('SHOW COLUMNS FROM comments LIKE :col');
            $stmt->execute([':col' => $candidate]);
            if ($stmt->fetch()) {
                $col = 'c.' . $candidate;
                return $col;
            }
        }
        $col = 'NOW()';
        return $col;
    }

    /**
        * Vérifie si la table comment_votes existe (évite l'erreur 42S02).
        */
    private static function hasVotesTable(PDO $pdo): bool
    {
        static $exists = null;
        if ($exists !== null) {
            return $exists;
        }

        try {
            $pdo->query("SELECT 1 FROM comment_votes LIMIT 1");
            $exists = true;
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') {
                $exists = false;
            } else {
                throw $e;
            }
        }

        return $exists;
    }
}
