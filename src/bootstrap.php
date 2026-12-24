<?php
declare(strict_types=1);

// Ces pages contiennent des failles volontaires : elles ne répondent qu'à ce PC.
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Accès local uniquement.');
}

require_once __DIR__ . '/auth.php';

function connexion(?string $fichier = null): PDO
{
    $fichier ??= getenv('LAB_DB') ?: __DIR__ . '/../data/lab.sqlite';
    $pdo = new PDO('sqlite:' . $fichier);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY, username TEXT UNIQUE, email TEXT, password_clair TEXT, password_hash TEXT)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS messages (id INTEGER PRIMARY KEY, contenu TEXT)');
    if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        // password_clair n'existe que pour la version vulnérable
        $st = $pdo->prepare('INSERT INTO users (username, email, password_clair, password_hash) VALUES (?, ?, ?, ?)');
        foreach ([['admin', 'demo-admin'], ['etudiant', 'demo-etudiant']] as [$nom, $mdp]) {
            $st->execute([$nom, "$nom@example.com", $mdp, password_hash($mdp, PASSWORD_DEFAULT)]);
        }
    }
    return $pdo;
}

function demarrer_session(): void
{
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Échappe un texte avant de l'afficher dans du HTML. */
function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mode(): string
{
    return ($_GET['mode'] ?? '') === 'vulnerable' ? 'vulnerable' : 'secure';
}

function entete(string $titre, ?string $page = null): void
{
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>' . e($titre) . '</title>'
        . '<link rel="stylesheet" href="style.css"></head><body><main><p><a href="index.php">Accueil</a></p><h1>' . e($titre) . '</h1>';
    if ($page !== null) {
        $actuel = mode();
        echo '<nav>';
        foreach (['vulnerable' => 'Version vulnérable', 'secure' => 'Version corrigée'] as $m => $libelle) {
            echo '<a class="' . $m . ($m === $actuel ? ' actif' : '') . '" href="' . $page . '?mode=' . $m . '">' . $libelle . '</a>';
        }
        echo '</nav>';
    }
}

function pied(): void
{
    echo '</main></body></html>';
}
