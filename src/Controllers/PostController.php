<?php
// src/Controllers/PostController.php
require_once __DIR__ . '/../Models/Post.php';
require_once __DIR__ . '/../Models/Comment.php';
require_once __DIR__ . '/../Models/Reaction.php';

class PostController
{
    private function requireLogin(): void
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: index.php?controller=user&action=connexion');
            exit;
        }
    }

    // Page principale avec formulaire de création + liste des messages
    public function home(): void
    {
        $this->requireLogin();

        $posts = Post::findAllWithAuthor();
        $postIds = array_column($posts, 'id');
        $currentUserId = (int)$_SESSION['user_id'];
        $commentsByPost = Comment::findByPostIds($postIds, $currentUserId);
        $reactionsByPost = Reaction::countsForPosts($postIds);
        $userReactions = Reaction::userReactionForPosts($postIds, $currentUserId);

        require __DIR__ . '/../Views/header.php';
        require __DIR__ . '/../Views/home.php';
        require __DIR__ . '/../Views/footer.php';
    }

    // Création d'un message
    public function creer(): void
    {
        $this->requireLogin();

        if (!isset($_POST['titre'], $_POST['contenu'])) {
            die('Formulaire incomplet');
        }

        $titre = trim($_POST['titre']);
        $contenu = trim($_POST['contenu']);

        if ($titre === '' || $contenu === '') {
            die('Champs vides');
        }

        $post = new Post(null, $titre, $contenu, $_SESSION['user_id']);
        $post->insert();

        header('Location: index.php?controller=post&action=home');
        exit;
    }

    // Formulaire d'édition
    public function editForm(): void
    {
        $this->requireLogin();

        if (!isset($_GET['id'])) {
            die('Id manquant');
        }

        $id = (int)$_GET['id'];
        $post = Post::findById($id);

        if (!$post || (int)$post['utilisateur_id'] !== (int)$_SESSION['user_id']) {
            die('Accès refusé');
        }

        $posts = [$post];
        $postIds = [$id];
        $currentUserId = (int)$_SESSION['user_id'];
        $commentsByPost = Comment::findByPostIds($postIds, $currentUserId);
        $reactionsByPost = Reaction::countsForPosts($postIds);
        $userReactions = Reaction::userReactionForPosts($postIds, $currentUserId);

        require __DIR__ . '/../Views/header.php';
        require __DIR__ . '/../Views/home.php';
        require __DIR__ . '/../Views/footer.php';
    }

    // Enregistrement de la modification
    public function mettreAJour(): void
    {
        $this->requireLogin();

        if (!isset($_POST['id'], $_POST['titre'], $_POST['contenu'])) {
            die('Formulaire incomplet');
        }

        $id = (int)$_POST['id'];
        $titre = trim($_POST['titre']);
        $contenu = trim($_POST['contenu']);

        Post::update($id, $titre, $contenu, $_SESSION['user_id']);

        header('Location: index.php?controller=post&action=home');
        exit;
    }

    // Suppression d'un message
    public function supprimer(): void
    {
        $this->requireLogin();

        if (!isset($_GET['id'])) {
            die('Id manquant');
        }

        $id = (int)$_GET['id'];

        Post::delete($id, $_SESSION['user_id']);

        header('Location: index.php?controller=post&action=home');
        exit;
    }
}
