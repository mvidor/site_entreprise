<?php
// src/Models/Notification.php
require_once __DIR__ . '/../config/db.php';

class Notification
{
    public static function create(int $userId, string $message): void
    {
        $pdo = getPDO();
        $sql = "INSERT INTO notifications (utilisateur_id, message) VALUES (:utilisateur_id, :message)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':utilisateur_id' => $userId,
            ':message'        => $message,
        ]);
    }

    public static function unreadCount(int $userId): int
    {
        $pdo = getPDO();
        $sql = "SELECT COUNT(*) AS total FROM notifications WHERE utilisateur_id = :utilisateur_id AND lu = 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':utilisateur_id' => $userId]);
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0);
    }

    public static function latestUnread(int $userId, int $limit = 10): array
    {
        $pdo = getPDO();
        $sql = "SELECT id, message, date_creation, lu
                FROM notifications
                WHERE utilisateur_id = :utilisateur_id
                ORDER BY date_creation DESC
                LIMIT :lim";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':utilisateur_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function markAllRead(int $userId): void
    {
        $pdo = getPDO();
        $sql = "UPDATE notifications SET lu = 1 WHERE utilisateur_id = :utilisateur_id AND lu = 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':utilisateur_id' => $userId]);
    }
}
