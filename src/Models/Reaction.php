<?php
// src/Models/Reaction.php
require_once __DIR__ . '/../config/db.php';

class Reaction
{
    public static function toggle(int $postId, int $userId, string $type): array
    {
        $pdo = getPDO();

        if (!self::hasTable($pdo)) {
            return ['counts' => [], 'user_reaction' => null];
        }

        $sqlSelect = "SELECT id, type FROM reactions WHERE post_id = :post_id AND utilisateur_id = :utilisateur_id";
        $stmt = $pdo->prepare($sqlSelect);
        $stmt->execute([
            ':post_id'        => $postId,
            ':utilisateur_id' => $userId,
        ]);
        $existing = $stmt->fetch();

        if ($existing && $existing['type'] === $type) {
            $sqlDelete = "DELETE FROM reactions WHERE id = :id";
            $del = $pdo->prepare($sqlDelete);
            $del->execute([':id' => $existing['id']]);
            $userReaction = null;
        } else {
            if ($existing) {
                $sqlUpdate = "UPDATE reactions SET type = :type WHERE id = :id";
                $upd = $pdo->prepare($sqlUpdate);
                $upd->execute([
                    ':type' => $type,
                    ':id'   => $existing['id'],
                ]);
            } else {
                $sqlInsert = "INSERT INTO reactions (post_id, utilisateur_id, type) VALUES (:post_id, :utilisateur_id, :type)";
                $ins = $pdo->prepare($sqlInsert);
                $ins->execute([
                    ':post_id'        => $postId,
                    ':utilisateur_id' => $userId,
                    ':type'           => $type,
                ]);
            }
            $userReaction = $type;
        }

        return [
            'counts'        => self::countsForPost($postId),
            'user_reaction' => $userReaction,
        ];
    }

    /**
        * @return array<int, array<string, int>>
        */
    public static function countsForPosts(array $postIds): array
    {
        if (empty($postIds)) {
            return [];
        }

        $pdo = getPDO();
        if (!self::hasTable($pdo)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($postIds), '?'));
        $sql = "SELECT post_id, type, COUNT(*) as total
                FROM reactions
                WHERE post_id IN ($placeholders)
                GROUP BY post_id, type";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($postIds);

        $rows = $stmt->fetchAll();
        $byPost = [];

        foreach ($rows as $row) {
            $byPost[$row['post_id']][$row['type']] = (int)$row['total'];
        }

        return $byPost;
    }

    public static function userReactionForPosts(array $postIds, int $userId): array
    {
        if (empty($postIds)) {
            return [];
        }

        $pdo = getPDO();
        if (!self::hasTable($pdo)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($postIds), '?'));
        $sql = "SELECT post_id, type
                FROM reactions
                WHERE utilisateur_id = ?
                  AND post_id IN ($placeholders)";

        $params = array_merge([$userId], $postIds);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['post_id']] = $row['type'];
        }
        return $map;
    }

    private static function countsForPost(int $postId): array
    {
        $pdo = getPDO();
        if (!self::hasTable($pdo)) {
            return [];
        }
        $sql = "SELECT type, COUNT(*) as total FROM reactions WHERE post_id = :post_id GROUP BY type";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':post_id' => $postId]);
        $rows = $stmt->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['type']] = (int)$row['total'];
        }
        return $map;
    }

    private static function hasTable(PDO $pdo): bool
    {
        static $exists = null;
        if ($exists !== null) {
            return $exists;
        }

        try {
            $pdo->query("SELECT 1 FROM reactions LIMIT 1");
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
