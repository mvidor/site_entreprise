<?php
// src/Controllers/UserController.php
require_once __DIR__ . '/../Models/User.php';

class UserController
{
    public function inscription(): void
    {
        require __DIR__ . '/../Views/header.php';
        require __DIR__ . '/../Views/User/inscription.php';
        require __DIR__ . '/../Views/footer.php';
    }

    public function enregistrer(): void
    {
        if (!isset($_POST['nom'], $_POST['email'], $_POST['password'])) {
            die('Formulaire incomplet');
        }

        $nom = trim($_POST['nom']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        if ($nom === '' || $email === '' || $password === '') {
            die('Champs vides');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $user = new User(null, $nom, $email, $hash);

        try {
            $ok = $user->insert();
        } catch (PDOException $e) {
            die('Erreur SQL : ' . $e->getMessage());
        }

        if ($ok) {
            header('Location: index.php?controller=user&action=connexion');
            exit;
        }

        die("Erreur lors de l'inscription");
    }

    public function connexion(): void
    {
        require __DIR__ . '/../Views/header.php';
        require __DIR__ . '/../Views/User/connexion.php';
        require __DIR__ . '/../Views/footer.php';
    }

    public function verifieConnexion(): void
    {
        if (!isset($_POST['email'], $_POST['password'])) {
            die('Formulaire incomplet');
        }

        $email = trim($_POST['email']);
        $password = $_POST['password'];

        $user = User::findByEmail($email);

        if (!$user || !password_verify($password, $user->getPassword())) {
            die('Email ou mot de passe incorrect');
        }

        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_nom'] = $user->getNom();

        header('Location: index.php?controller=post&action=home');
        exit;
    }

    public function deconnexion(): void
    {
        session_destroy();
        header('Location: index.php?controller=user&action=connexion');
        exit;
    }
}
