<?php
require __DIR__ . '/../src/bootstrap.php';
demarrer_session();
$_SESSION['email'] ??= 'etudiant@example.com';
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jeton = (string) ($_POST['csrf'] ?? '');
    // CORRIGÉ : un autre site ne peut pas lire ce jeton secret, donc pas l'envoyer
    if (mode() === 'secure' && !hash_equals($_SESSION['csrf'], $jeton)) {
        http_response_code(403);
        $message = 'Requête refusée : jeton CSRF absent ou incorrect';
    } elseif (!filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
        $message = 'Adresse invalide';
    } else {
        $_SESSION['email'] = $_POST['email'];
        $message = 'Adresse modifiée';
    }
}
entete('CSRF', 'csrf.php');
?>
<p>Adresse actuelle : <strong><?= e($_SESSION['email']) ?></strong></p>
<form method="post">
  <?php if (mode() === 'secure') echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; ?>
  <label>Nouvelle adresse <input name="email" type="email" required></label><button>Modifier</button>
</form>
<h2>Simuler l'attaque</h2>
<p>Ce formulaire imite celui d'un site pirate : il n'a pas de jeton.</p>
<form method="post"><input type="hidden" name="email" value="pirate@example.com"><button>Gagner un cadeau</button></form>
<?php if ($message) echo '<p class="resultat">' . e($message) . '</p>'; ?>
<h2>Pourquoi</h2>
<p>Le navigateur peut joindre le cookie de session à une requête déclenchée par un autre site. Le cookie seul ne prouve donc pas que l'utilisateur voulait cette action. L'option SameSite du cookie ajoute une seconde protection.</p>
<?php pied();
