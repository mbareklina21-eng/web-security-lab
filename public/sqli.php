<?php
require __DIR__ . '/../src/bootstrap.php';
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = mode() === 'vulnerable' ? 'login_vulnerable' : 'login_secure';
    try {
        $user = $login(connexion(), (string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''));
        $message = $user ? 'Connecté en tant que ' . $user['username'] : 'Identifiants incorrects';
    } catch (PDOException) {
        $message = 'Erreur SQL'; // le détail aiderait un attaquant
    }
}
entete('Injection SQL', 'sqli.php');
?>
<p>À essayer comme nom d'utilisateur, avec n'importe quel mot de passe : <code>admin' --</code></p>
<form method="post">
  <label>Nom d'utilisateur <input name="username" required></label>
  <label>Mot de passe <input name="password" type="password"></label>
  <button>Se connecter</button>
</form>
<?php if ($message) echo '<p class="resultat">' . e($message) . '</p>'; ?>
<h2>Pourquoi</h2>
<p>Dans la version vulnérable, l'apostrophe ferme la chaîne et <code>--</code> met la vérification du mot de passe en commentaire. Une requête préparée envoie la saisie à part : elle ne peut plus modifier la requête.</p>
<?php pied();
