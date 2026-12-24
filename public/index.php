<?php
require __DIR__ . '/../src/bootstrap.php';
entete('Web Security Lab');
?>
<p>Trois failles web classiques, chacune en version vulnérable et en version corrigée.</p>
<ul>
  <li><a href="sqli.php">Injection SQL</a> : se connecter sans mot de passe</li>
  <li><a href="xss.php">XSS stocké</a> : faire exécuter du JavaScript aux visiteurs</li>
  <li><a href="csrf.php">CSRF</a> : agir à la place d'un utilisateur connecté</li>
</ul>
<?php pied();
