<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/src/config/db.php';

$controllerName = $_GET['controller'] ?? 'user';
$action = $_GET['action'] ?? 'connexion';

switch ($controllerName) {
    case 'user':
        require_once __DIR__ . '/src/Controllers/UserController.php';
        $controller = new UserController();
        break;

    case 'post':
        require_once __DIR__ . '/src/Controllers/PostController.php';
        $controller = new PostController();
        break;

    case 'comment':
        require_once __DIR__ . '/src/Controllers/CommentController.php';
        $controller = new CommentController();
        break;

    case 'reaction':
        require_once __DIR__ . '/src/Controllers/ReactionController.php';
        $controller = new ReactionController();
        break;

    case 'vote':
        require_once __DIR__ . '/src/Controllers/VoteController.php';
        $controller = new VoteController();
        break;

    case 'notification':
        require_once __DIR__ . '/src/Controllers/NotificationController.php';
        $controller = new NotificationController();
        break;

    case 'search':
        require_once __DIR__ . '/src/Controllers/SearchController.php';
        $controller = new SearchController();
        break;

    default:
        die('Controller inconnu');
}

if (!method_exists($controller, $action)) {
    die('Action inconnue');
}

$controller->$action();
