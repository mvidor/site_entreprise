<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reseau social d'entreprise</title>
</head>
<body>
<header>
    <h1>Reseau social d'entreprise</h1>
    <nav>
        <?php if (isset($_SESSION['user_id'])): ?>
            Bonjour <?php echo htmlspecialchars($_SESSION['user_nom']); ?>
            |
            <a href="index.php?controller=post&action=home">Accueil</a>
            |
            <a href="index.php?controller=user&action=deconnexion">Deconnexion</a>
            |
            <span id="notif-area">
                Notifications (<span id="notif-count">0</span>)
                <button type="button" id="notif-mark-read">Marquer comme lues</button>
            </span>
        <?php else: ?>
            <a href="index.php?controller=user&action=inscription">Inscription</a>
            |
            <a href="index.php?controller=user&action=connexion">Connexion</a>
        <?php endif; ?>
    </nav>
    <hr>
</header>
