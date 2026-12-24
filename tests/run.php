<?php
/** Lance un serveur local avec une base temporaire et rejoue les attaques. Usage : php tests/run.php */
declare(strict_types=1);

$db = tempnam(sys_get_temp_dir(), 'lab');
putenv("LAB_DB=$db");
$adresse = '127.0.0.1:8123';
$nul = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
$serveur = proc_open([PHP_BINARY, '-S', $adresse, '-t', __DIR__ . '/../public'], [1 => $nul, 2 => $nul], $tubes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8123); $i++) {
    usleep(100_000);
}

$cookie = '';
function requete(string $chemin, ?array $post = null): array
{
    global $adresse, $cookie;
    $http = ['ignore_errors' => true, 'follow_location' => 0, 'header' => "Cookie: $cookie\r\n"];
    if ($post !== null) {
        $http['method'] = 'POST';
        $http['header'] .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $http['content'] = http_build_query($post);
    }
    $corps = file_get_contents("http://$adresse/$chemin", false, stream_context_create(['http' => $http]));
    $entetes = implode("\n", $http_response_header);
    if (preg_match('/Set-Cookie: (PHPSESSID=[^;]+)/i', $entetes, $m)) {
        $cookie = $m[1];
    }
    return [$corps, $entetes];
}

$echecs = 0;
function verifier(string $nom, bool $ok): void
{
    global $echecs;
    echo ($ok ? 'OK     ' : 'ECHEC  ') . $nom . PHP_EOL;
    $echecs += $ok ? 0 : 1;
}

$injection = ['username' => "admin' --", 'password' => 'x'];
verifier('SQLi : contourne la version vulnérable', str_contains(requete('sqli.php?mode=vulnerable', $injection)[0], 'Connecté en tant que admin'));
verifier('SQLi : bloquée par la version corrigée', str_contains(requete('sqli.php?mode=secure', $injection)[0], 'Identifiants incorrects'));
verifier('Connexion normale acceptée', str_contains(requete('sqli.php?mode=secure', ['username' => 'admin', 'password' => 'demo-admin'])[0], 'Connecté en tant que admin'));

$charge = '<img src=x onerror=alert(1)>';
requete('xss.php?mode=vulnerable', ['contenu' => $charge]);
[$corps, $entetes] = requete('xss.php?mode=secure');
verifier('XSS : balise active dans la version vulnérable', str_contains(requete('xss.php?mode=vulnerable')[0], "<li>$charge</li>"));
verifier('XSS : balise neutralisée dans la version corrigée', !str_contains($corps, "<li>$charge</li>") && str_contains($corps, '<li>&lt;img'));
verifier('XSS : en-tête Content-Security-Policy présent', str_contains($entetes, 'Content-Security-Policy'));

requete('csrf.php');
$pirate = ['email' => 'pirate@example.com'];
[$corps, $entetes] = requete('csrf.php?mode=secure', $pirate);
verifier('CSRF : refusée sans jeton', str_contains($entetes, ' 403 ') && str_contains($corps, '<strong>etudiant@example.com'));
preg_match('/name="csrf" value="([a-f0-9]+)"/', $corps, $m);
verifier('CSRF : acceptée avec le bon jeton', str_contains(requete('csrf.php?mode=secure', ['email' => 'lina@example.com', 'csrf' => $m[1] ?? ''])[0], '<strong>lina@example.com'));
verifier('CSRF : réussit sur la version vulnérable', str_contains(requete('csrf.php?mode=vulnerable', $pirate)[0], '<strong>pirate@example.com'));

proc_terminate($serveur);
proc_close($serveur);
@unlink($db);
echo $echecs ? "$echecs échec(s)" : 'Tous les tests passent', PHP_EOL;
exit($echecs ? 1 : 0);
