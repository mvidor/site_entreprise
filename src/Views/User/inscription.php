<h2>Inscription</h2>

<form method="post" action="index.php?controller=user&action=enregistrer">
    <label for="nom">Nom :</label><br>
    <input type="text" name="nom" id="nom" required><br><br>

    <label for="email">Email :</label><br>
    <input type="email" name="email" id="email" required><br><br>

    <label for="password">Mot de passe :</label><br>
    <input type="password" name="password" id="password" required><br><br>

    <button type="submit">S'inscrire</button>
</form>
