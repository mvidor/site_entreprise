<?php
// src/Models/CommentVote.php
require_once __DIR__ . '/../config/db.php';

class CommentVote
{
    /**
        * Définit un vote (1 ou -1) pour un commentaire, par utilisateur.
        * Retourne les totaux (upvotes, downvotes, score) et le vote actuel de l'utilisateur.
        */
    public static function setVote(int $commentId, int $userId, int $value): array
    {
        $value = $value > 0 ? 1 : -1;
        $pdo = getPDO();

        $sqlSelect = "SELECT id, value FROM comment_votes WHERE comment_id = :comment_id AND utilisateur_id = :utilisateur_id";
        $stmt = $pdo->prepare($sqlSelect);
        $stmt->execute([
            ':comment_id'     => $commentId,
            ':utilisateur_id' => $userId,
        ]);
        $existing = $stmt->fetch();

        if ($existing && (int)$existing['value'] === $value) {
            $sqlDelete = "DELETE FROM comment_votes WHERE id = :id";
            $del = $pdo->prepare($sqlDelete);
            $del->execute([':id' => $existing['id']]);
            $userVote = 0;
        } elseif ($existing) {
            $sqlUpdate = "UPDATE comment_votes SET value = :value WHERE id = :id";
            $upd = $pdo->prepare($sqlUpdate);
            $upd->execute([
                ':value' => $value,
                ':id'    => $existing['id'],
            ]);
            $userVote = $value;
        } else {
            $sqlInsert = "INSERT INTO comment_votes (comment_id, utilisateur_id, value)
                          VALUES (:comment_id, :utilisateur_id, :value)";
            $ins = $pdo->prepare($sqlInsert);
            $ins->execute([
                ':comment_id'     => $commentId,
                ':utilisateur_id' => $userId,
                ':value'          => $value,
            ]);
            $userVote = $value;
        }

        return self::totals($commentId) + ['user_vote' => $userVote];
    }

    public static function totals(int $commentId): array
    {
        $pdo = getPDO();
        $sql = "SELECT
                    SUM(CASE WHEN value = 1 THEN 1 ELSE 0 END) AS upvotes,
                    SUM(CASE WHEN value = -1 THEN 1 ELSE 0 END) AS downvotes
                FROM comment_votes
                WHERE comment_id = :comment_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':comment_id' => $commentId]);
        $row = $stmt->fetch() ?: ['upvotes' => 0, 'downvotes' => 0];

        $up = (int)($row['upvotes'] ?? 0);
        $down = (int)($row['downvotes'] ?? 0);

        return [
            'upvotes'   => $up,
            'downvotes' => $down,
            'score'     => $up - $down,
        ];
    }
}
