<?php
// src/Controllers/NotificationController.php
require_once __DIR__ . '/../Models/Notification.php';

class NotificationController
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

    public function poll(): void
    {
        $this->requireLoginJson();
        header('Content-Type: application/json');

        $userId = (int)$_SESSION['user_id'];
        $count = Notification::unreadCount($userId);
        $latest = Notification::latestUnread($userId, 10);

        echo json_encode([
            'success'        => true,
            'unread_count'   => $count,
            'notifications'  => $latest,
        ]);
    }

    public function markAllRead(): void
    {
        $this->requireLoginJson();
        header('Content-Type: application/json');

        Notification::markAllRead((int)$_SESSION['user_id']);
        echo json_encode(['success' => true]);
    }
}
