<?php
declare(strict_types=1);

/** VULNÉRABLE : la saisie est collée dans la requête, elle peut donc en changer le sens. */
function login_vulnerable(PDO $pdo, string $nom, string $mdp): ?array
{
    $sql = "SELECT * FROM users WHERE username = '$nom' AND password_clair = '$mdp'";
    return $pdo->query($sql)->fetch() ?: null;
}

/** CORRIGÉ : requête préparée (la saisie reste une donnée) et mot de passe haché. */
function login_secure(PDO $pdo, string $nom, string $mdp): ?array
{
    $st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$nom]);
    $user = $st->fetch();
    return $user && password_verify($mdp, $user['password_hash']) ? $user : null;
}
