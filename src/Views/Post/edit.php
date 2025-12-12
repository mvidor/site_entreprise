<h2>Modifier le message</h2>

<form method="post" action="index.php?controller=post&action=mettreAJour">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($post['id']); ?>">

    <label for="titre">Titre :</label><br>
    <input type="text" name="titre" id="titre"
           value="<?php echo htmlspecialchars($post['titre']); ?>" required><br><br>

    <label for="contenu">Contenu :</label><br>
    <textarea name="contenu" id="contenu" rows="4" required><?php
        echo htmlspecialchars($post['contenu']);
    ?></textarea><br><br>

    <button type="submit">Enregistrer les modifications</button>
</form>
