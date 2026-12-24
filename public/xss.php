<?php
require __DIR__ . '/../src/bootstrap.php';
$pdo = connexion();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['vider'])) {
        $pdo->exec('DELETE FROM messages');
    } elseif (trim((string) ($_POST['contenu'] ?? '')) !== '') {
        $pdo->prepare('INSERT INTO messages (contenu) VALUES (?)')->execute([(string) $_POST['contenu']]);
    }
    header('Location: xss.php?mode=' . mode());
    exit;
}
if (mode() === 'secure') {
    // Deuxième barrière : même si un échappement est oublié, le navigateur refuse les scripts
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'");
}
entete('XSS stocké', 'xss.php');
?>
<p>À publier comme message : <code>&lt;img src=x onerror=alert(1)&gt;</code></p>
<form method="post"><label>Message <input name="contenu" required></label><button>Publier</button></form>
<h2>Messages</h2>
<ul>
<?php foreach ($pdo->query('SELECT contenu FROM messages ORDER BY id') as $m) {
    // VULNÉRABLE : le message est affiché tel quel. CORRIGÉ : e() le transforme en simple texte.
    echo '<li>' . (mode() === 'vulnerable' ? $m['contenu'] : e($m['contenu'])) . '</li>';
} ?>
</ul>
<form method="post"><button name="vider" value="1">Vider les messages</button></form>
<h2>Pourquoi</h2>
<p>Le message est le même dans les deux versions. C'est à l'affichage que tout se joue : sans échappement, le navigateur le lit comme du HTML.</p>
<?php pied();
