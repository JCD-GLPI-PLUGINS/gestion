<?php
/**
 * Règles du plugin Gestion vérifiées sur un vrai GLPI (base jetable de la CI, plugin installé et activé).
 *
 *  - fiche d'un bon : son nom (champ `bl`) sert de titre, plus « N/A » ;
 *  - liste « Bons de livraison » : colonnes par défaut posées une seule fois, sans toucher aux colonnes déjà
 *    choisies ;
 *  - fenêtre de signature : le titre connaît le mode « BL seul » et suit le changement de mode ;
 *  - code mort retiré : l'ancienne fenêtre de signature à l'ajout de tâche ;
 *  - « Lier des documents » : valeurs (tracker du PDF de Sage) hors du texte SQL, tracker échappé dans le message ;
 *  - signature déportée (1.8.9) : pages du poste liées au module « Bons de livraison » (refus en JSON), interrupteur
 *    vérifié par les device_* qui reçoivent ou enregistrent une signature, CORS sans renvoi de l'origine reçue,
 *    session temporaire sur GLPI 12 ; listes d'utilisateurs des réglages (PluginGestionConfig::userInList()) ;
 *  - signature déportée, suite (1.8.9) : chaque device_* contrôle la méthode (405) avant l'authentification ;
 *    chaque refus des pages du poste porte une phrase, sans le texte d'une exception ; la carte ne montre plus la
 *    réponse brute du serveur (« HTTP 403: {…} ») ;
 *  - bon déjà enregistré (1.8.9) : *Ajouter* (front/survey.form.php) et le bouton Scanner / Rechercher
 *    (ajax/scan.php) ne montrent un bon trouvé par son numéro que s'il passe PluginGestionCri::canAccessBl() ;
 *  - GLPI servi à la racine du site (1.8.9) : scripts_gestion.js prend CFG_GLPI.root_doc même vide ;
 *  - bon retrouvé par le code scanné au départ (1.8.12), PluginGestionDepart::parNumero() ;
 *  - tâche automatique de RP Auto gardée pendant une mise à jour (1.8.12) ;
 *  - aucune fonction déclarée dans une fonction sans garde function_exists() (« Cannot redeclare »).
 *
 * Usage : php test_regles.php <dossier GLPI>
 */

$glpi = rtrim($argv[1], '/');
chdir($glpi);
require "$glpi/vendor/autoload.php";
$kernel = new \Glpi\Kernel\Kernel();
$kernel->boot();

/** @var DBmysql $DB */
global $DB;

$failures = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? 'OK   ' : 'FAIL ') . $label . ($ok || $detail === '' ? '' : " — $detail") . "\n";
    if (!$ok) {
        $failures++;
    }
};
$plugin = "$glpi/plugins/gestion";

// --- Titre de la fiche d'un bon ---------------------------------------------------------------------------------
$check('fiche : le nom du bon sert de titre', PluginGestionSurvey::getNameField() === 'bl', PluginGestionSurvey::getNameField());
$DB->insert('glpi_plugin_gestion_surveys', ['tickets_id' => 0, 'entities_id' => 0, 'bl' => 'BL900001_CI.pdf', 'bl_number' => 'BL900001',
    'signed' => 0, 'date_creation' => date('Y-m-d H:i:s')]);
$survey = new PluginGestionSurvey();
$survey->getFromDB((int) $DB->insertId());
$check('fiche : getName() rend le nom du fichier', $survey->getName() === 'BL900001_CI.pdf', (string) $survey->getName());

// --- Mise à jour : la tâche de RP Auto, désactivé par GLPI pendant ce temps, reste -------------------------------------
$tache = ['itemtype' => 'PluginRpautoReminder', 'name' => 'RpautoMailEssai'];
$rpauto = $DB->request(['FROM' => 'glpi_plugins', 'WHERE' => ['directory' => 'rpauto']])->current();
require_once "$plugin/install/update_180_181.php";
$reste = static function (?int $state) use ($DB, $tache): int {
    $DB->delete('glpi_plugins', ['directory' => 'rpauto']);
    if ($state !== null) {
        $DB->insert('glpi_plugins', ['directory' => 'rpauto', 'name' => 'RP Auto', 'version' => '0', 'state' => $state]);
    }
    $DB->delete('glpi_crontasks', $tache);
    $DB->insert('glpi_crontasks', $tache + ['frequency' => DAY_TIMESTAMP, 'state' => 1]);
    update_180_181();
    return countElementsInTable('glpi_crontasks', $tache);
};
$vus = array_map($reste, [Plugin::NOTACTIVATED, Plugin::NOTUPDATED, Plugin::NOTINSTALLED, null]);
$check('mise à jour : la tâche de RP Auto reste s\'il est installé, une tâche orpheline part', $vus === [1, 1, 0, 0], json_encode($vus));
$DB->delete('glpi_crontasks', $tache);
$DB->delete('glpi_plugins', ['directory' => 'rpauto']);
if ($rpauto !== null) {
    $DB->insert('glpi_plugins', $rpauto);
}

// --- Colonnes par défaut de la liste -----------------------------------------------------------------------------
$countPrefs = static function (int $user) use ($DB): int {
    return (int) $DB->request([
        'COUNT' => 'cpt',
        'FROM'  => 'glpi_displaypreferences',
        'WHERE' => ['itemtype' => PluginGestionSurvey::class, 'users_id' => $user],
    ])->current()['cpt'];
};
$DB->delete('glpi_displaypreferences', ['itemtype' => PluginGestionSurvey::class]);
$DB->insert('glpi_displaypreferences', ['itemtype' => PluginGestionSurvey::class, 'num' => 10, 'rank' => 1, 'users_id' => 2,
    'interface' => 'central']);
PluginGestionSurvey::ensureDefaultDisplay();
$expected = count(PluginGestionSurvey::DEFAULT_COLUMNS);
$check('liste : colonnes par défaut posées', $countPrefs(0) === $expected, (string) $countPrefs(0));
PluginGestionSurvey::ensureDefaultDisplay();
$check('liste : pas de doublon au second appel', $countPrefs(0) === $expected, (string) $countPrefs(0));
$check('liste : colonnes personnelles intactes', $countPrefs(2) === 1, (string) $countPrefs(2));

// --- Fenêtre de signature (script) -------------------------------------------------------------------------------
$js = (string) file_get_contents("$plugin/public/js/scripts_gestion.js");
$check('titre : cas « BL seul » connu', str_contains($js, 'id="gcm_bl"') && str_contains($js, "Signature du bon de livraison"));
$check('titre : recalculé au changement de mode', str_contains($js, '$title.text(gestion_getCriFormTitle(html, p))'));

// --- Code mort ---------------------------------------------------------------------------------------------------
$check('code mort : ajax/task_signature_form.php retiré', !is_file("$plugin/ajax/task_signature_form.php"));
$check('code mort : plus aucun appel à task_signature_form', !str_contains($js, 'task_signature_form'));
$check('code mort : une seule fonction openSignatureModal', substr_count($js, 'function openSignatureModal(') === 1);

// --- Heure de signature : heure locale, comme les rapports du plugin RP ------------------------------------------
$check('heure : la fonction du fuseau existe', function_exists('pluginGestionUseLocalTime'));
if (function_exists('pluginGestionUseLocalTime')) {
    $ambient = date_default_timezone_get();
    date_default_timezone_set('UTC');
    pluginGestionUseLocalTime();
    $wanted = empty($DB->use_timezones) ? 'Europe/Paris' : 'UTC';
    $check('heure : le fuseau du serveur (UTC) n\'est pas gardé', date_default_timezone_get() === $wanted, date_default_timezone_get());
    date_default_timezone_set($ambient);
}
foreach (['front/traitement.php', 'front/traitement_combined.php', 'front/traitement_combined_multi.php'] as $rel) {
    $code  = (string) file_get_contents("$plugin/$rel");
    $call  = strpos($code, "\n   pluginGestionUseLocalTime();");
    $first = preg_match('/^[^\/*\n]*\bdate\s*\(/m', $code, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : PHP_INT_MAX;
    $check("heure : $rel pose le fuseau avant sa première date", $call !== false && $call < $first);
}

// --- Lier des documents : le tracker du PDF de Sage n'entre pas dans le texte SQL ---------------------------------
$tf = (string) file_get_contents("$plugin/front/ticket.form.php");
$check('lier des documents : INSERT par requête préparée', str_contains($tf, '$DB->executeStatement($DB->prepare($sql), $values)')
    && preg_match('/\'\$(tracker|fileUrl|NewDoc|save)\'/', $tf) === 0);
$check('lier des documents : tracker échappé dans le message', str_contains($tf, 'htmlescape((string)$tracker)'));

// --- Signature déportée (1.8.9) ------------------------------------------------------------------------------------
// Le code est lu sans ses commentaires : les en-têtes racontent l'historique (« avant : … ») et ne comptent pas.
$codeOf = static function (string $source): string {
    $out = '';
    foreach (token_get_all($source) as $t) {
        if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $out .= is_array($t) ? $t[1] : $t;
    }
    return $out;
};
$fileCode = static fn (string $rel): string => $codeOf((string) file_get_contents("$plugin/$rel"));
$methodCode = static function (string $class, string $method) use ($codeOf): string {
    $m = new ReflectionMethod($class, $method);
    $lines = file((string) $m->getFileName());
    return $codeOf("<?php\n" . implode('', array_slice($lines, $m->getStartLine() - 1, $m->getEndLine() - $m->getStartLine() + 1)));
};

// Pages du poste : module « Bons de livraison », refus en JSON (le script de la carte affiche la réponse).
foreach (['ajax/create_remote_signature.php', 'ajax/request_poll.php'] as $rel) {
    $code = $fileCode($rel);
    $check("pages du poste : $rel ne dépend pas du module « Signature à distance »",
        preg_match('/\b(checkModule|moduleOn)\s*\(\s*[\'"]remote[\'"]/', $code) === 0);
    $bl  = strpos($code, "PluginGestionHub::moduleOn('bl')");
    $off = strpos($code, 'RemoteSignatureOn');
    $check("pages du poste : $rel refuse en JSON (module_disabled) quand « Bons de livraison » est coupé",
        $bl !== false && $off !== false && $bl < $off && str_contains($code, "'module_disabled'")
        && !str_contains($code, 'checkModule('));
}

// Interrupteur « Activer la signature déportée » : tout ce qui reçoit ou enregistre une signature, avant d'écrire.
foreach (['device_poll_v2', 'device_submit_v2', 'device_refuse_v2', 'device_direct_sign'] as $ep) {
    $code   = $fileCode("public/api/$ep.php");
    $right  = strpos($code, 'deviceAccountDenied(');
    $off    = preg_match('/RemoteSignatureOn.{0,160}?\b503\b.{0,120}?remote_signature_disabled/s', $code, $m, PREG_OFFSET_CAPTURE)
        ? $m[0][1] : false;
    $writes = array_filter([strpos($code, '$DB->update('), strpos($code, '$DB->insert(')], 'is_int');
    $check("signature déportée coupée : $ep répond 503, après le contrôle du compte et avant toute écriture",
        $right !== false && $off !== false && $right < $off && $off < ($writes ? min($writes) : PHP_INT_MAX));
}
$check('signature sur tablette : datée à l\'heure de la base, qui la compare ensuite', str_contains($fileCode('public/api/device_submit_v2.php'), "'date_mod'     => PluginGestionProof::now()"));
// Choix voulu : l'enregistrement des tablettes et l'envoi d'un scan par mail restent ouverts.
foreach (['device_checkin', 'device_send_invoice'] as $ep) {
    $check("signature déportée coupée : $ep n'en dépend pas", !str_contains($fileCode("public/api/$ep.php"), 'RemoteSignatureOn'));
}

// CORS des tablettes : même règle que les autres points d'entrée, jamais l'origine reçue renvoyée telle quelle.
$devices = glob("$plugin/public/api/device_*.php") ?: [];
$check('CORS : les points d\'entrée device_* sont trouvés', count($devices) >= 6, (string) count($devices));
foreach ($devices as $path) {
    $code = $codeOf((string) file_get_contents($path));
    $check('CORS : ' . basename($path) . ' ne renvoie pas l\'origine reçue',
        !str_contains($code, 'HTTP_ORIGIN') && str_contains($code, 'PluginGestionApiAuth::sendCorsHeaders('));
}
$cors = $methodCode('PluginGestionApiAuth', 'sendCorsHeaders');
$check('CORS : sendCorsHeaders() suit GLPI_API_CORS_ORIGIN, sans cookies', str_contains($cors, "getenv('GLPI_API_CORS_ORIGIN')")
    && !str_contains($cors, 'HTTP_ORIGIN') && !str_contains($cors, 'Allow-Credentials'));

// Méthode : chaque device_* répond 405 à une autre méthode, après les en-têtes CORS (le préflight OPTIONS y reçoit
// 204) et avant l'authentification, donc avant toute écriture. device_direct_sign traitait toute méthode comme un
// POST : un GET authentifié avec un corps JSON enregistrait la signature (corrigé en 1.8.9).
foreach ($devices as $path) {
    $name     = basename($path, '.php');
    $code     = $codeOf((string) file_get_contents($path));
    $corsAt   = strpos($code, 'PluginGestionApiAuth::sendCorsHeaders(');
    $methodAt = preg_match('/REQUEST_METHOD.{0,120}?\b405\b.{0,80}?method_not_allowed/s', $code, $m, PREG_OFFSET_CAPTURE)
        ? $m[0][1] : false;
    $authAt   = strpos($code, 'authenticateRequest(');
    $allowed  = $name === 'device_poll_v2' ? ['GET', "['GET', 'HEAD']"] : ['POST', "!== 'POST'"];
    $check("méthode : $name répond 405 hors {$allowed[0]}, après les en-têtes CORS et avant l'authentification",
        $corsAt !== false && $methodAt !== false && $authAt !== false && $corsAt < $methodAt && $methodAt < $authAt
        && str_contains(substr($code, $methodAt, 160), $allowed[1]));
}

// Pages du poste : chaque refus porte une phrase, que la carte affiche telle quelle (1.8.9). Avant, le 503
// remote_signature_disabled et plusieurs refus de request_poll.php n'avaient qu'un code, et une exception renvoyait son
// texte au navigateur.
foreach (['ajax/create_remote_signature.php', 'ajax/request_poll.php'] as $rel) {
    $code = $fileCode($rel);
    preg_match_all('/\[[^\[\]]*\'ok\'\s*=>\s*false[^\[\]]*\]/s', $code, $m);
    // Contrôle départ : la phrase est celle du plugin, écrite pour la personne à l'écran (PluginGestionDepart::refusTablette()).
    $phrase = static fn (string $a): bool => preg_match('/\'(message|error)\'\s*=>\s*\'[^\']*\s[^\']*\'/', $a) === 1
        || (str_contains($a, "'controle_depart'") && str_contains($a, "'message' => \$refus"));
    $mute   = array_values(array_filter($m[0], static fn (string $a): bool => !$phrase($a)));
    $off    = array_values(array_filter($m[0], static fn (string $a): bool => str_contains($a, "'remote_signature_disabled'")));
    $check("pages du poste : $rel, le 503 remote_signature_disabled porte un message",
        $off !== [] && array_filter($off, static fn (string $a): bool => !preg_match('/\'message\'\s*=>\s*\'[^\']*\s/', $a)) === []);
    $check("pages du poste : $rel, chaque refus porte une phrase (message, ou error déjà rédigé)",
        count($m[0]) >= 3 && $mute === [], implode(' | ', array_map(static fn (string $a): string => preg_replace('/\s+/', ' ', $a), $mute)));
    $check("pages du poste : $rel ne renvoie pas le texte d'une exception",
        preg_match('/\b(json_encode|rp_json_end)\s*\([^;]*getMessage\s*\(/s', $code) === 0);
}

// Carte « Signature déportée » : le refus s'affiche en une phrase, jamais avec la réponse brute du serveur (JSON, ou
// page HTML de GLPI). Avant la 1.8.9 : « HTTP 403: {"ok":false,"error":"module_disabled",…} ».
$check('refus au poste : le message d\'erreur n\'est plus construit avec la réponse brute',
    preg_match('/[\'"]HTTP [\'"]\s*\+\s*res\.status\s*\+\s*[\'"]:\s*[\'"]\s*\+\s*text\b/', $js) === 0);
$check('refus au poste : postForm() et postJSON() passent par remoteHttpError(), puis remoteErrorText()',
    substr_count($js, 'if (!res.ok) throw remoteHttpError(url, res, text);') >= 2
    && str_contains($js, 'function remoteErrorText(') && str_contains($js, 'new Error(remoteErrorText(res.status, text))'));

// GLPI 12 : session temporaire (aucune connexion enregistrée par appel), sauf pour qui rejoue la page de traitement.
if ((int) GLPI_VERSION >= 12) {
    $replay = ['bl_sign.php', 'combined_sign.php', 'bl_transport_dispatch.php'];
    foreach (glob("$plugin/public/api/*.php") ?: [] as $path) {
        $code = $codeOf((string) file_get_contents($path));
        $name = basename($path);
        if (!str_contains($code, 'authenticateRequest(')) {
            continue;
        }
        $temporary = str_contains($code, 'authenticateRequest(false, true)');
        if (in_array($name, $replay, true)) {
            $check("GLPI 12 : $name garde une session enregistrée (page de traitement rejouée)", !$temporary);
        } else {
            $check("GLPI 12 : $name ouvre une session temporaire", $temporary);
        }
    }
}

// --- Bon déjà enregistré, hors accès (1.8.9) ----------------------------------------------------------------------
// Un bon trouvé par son numéro n'est montré (nom, état, ticket, id, lien) que s'il passe PluginGestionCri::canAccessBl(),
// comme dans l'ajout rapide. Avant : « Document déjà existant : Gestion - ID n » avec le lien dans *Ajouter*, et tout
// bon dans le scanner, quel que soit son client.
$sf     = $fileCode('front/survey.form.php');
$access = strpos($sf, 'PluginGestionCri::canAccessBl($row)');
$exists = strpos($sf, 'Document déjà existant');
$check('ajouter : un bon déjà enregistré passe canAccessBl() avant « Document déjà existant »',
    $access !== false && $exists !== false && $access < $exists);
$scan = $fileCode('ajax/scan.php');
$check('scanner : chaque bon trouvé par son numéro passe canAccessBl() avant d\'être montré',
    substr_count($scan, 'gestion_scan_bl_result($row,') === 2
    && preg_match_all('/if \(!PluginGestionCri::canAccessBl\(\$row\)\) \{.{0,160}?continue;\s*\}\s*\$results\[\] = gestion_scan_bl_result\(\$row,/s', $scan) === 2
    && preg_match_all("/'SELECT'\s*=>\s*\['id', 'bl', 'bl_number', 'signed', 'tickets_id', 'entities_id'\]/", $scan) === 2);

// --- GLPI servi à la racine du site (1.8.9) : la racine du plugin suit CFG_GLPI.root_doc, même vide ---------------
// Avant : root_doc vide ('') était pris pour absent, d'où des appels à /glpi/plugins/gestion/… (404).
$check('racine : les trois replis de scripts_gestion.js acceptent root_doc vide',
    substr_count($js, "(window.CFG_GLPI && typeof window.CFG_GLPI.root_doc === 'string') ? (window.CFG_GLPI.root_doc + '/plugins/gestion')") === 3
    && !str_contains($js, '(window.CFG_GLPI && window.CFG_GLPI.root_doc) ?'));
$check('racine : la signature déportée (RemoteSign) suit aussi root_doc',
    str_contains($js, "(global.CFG_GLPI && typeof global.CFG_GLPI.root_doc === 'string') ? (global.CFG_GLPI.root_doc + '/plugins/gestion')"));

// --- Listes d'utilisateurs des réglages (signature déportée, comptoir) ---------------------------------------------
$check('listes d\'utilisateurs : entiers et chaînes de chiffres', PluginGestionConfig::userInList('[2,"7"]', 2)
    && PluginGestionConfig::userInList('[2,"7"]', 7));
$check('listes d\'utilisateurs : rien d\'autre ne compte', !PluginGestionConfig::userInList('[true]', 5)
    && !PluginGestionConfig::userInList('["5 "]', 5) && !PluginGestionConfig::userInList('[2]', 3));
$check('listes d\'utilisateurs : vide, illisible, absente ou sans utilisateur connecté : non',
    !PluginGestionConfig::userInList('', 2) && !PluginGestionConfig::userInList('abc', 2)
    && !PluginGestionConfig::userInList(null, 2) && !PluginGestionConfig::userInList('[0,2]'));
$cri = $fileCode('inc/cri.class.php');
$check('listes d\'utilisateurs : canTrigger() et le comptoir les lisent ainsi',
    str_contains($methodCode('PluginGestionRemoteSign', 'canTrigger'), 'PluginGestionConfig::userInList(')
    && substr_count($cri, "'CounterInvoiceUsers'") >= 1
    && preg_match_all("/userInList\(\s*[^;]*'CounterInvoiceUsers'/", $cri) === substr_count($cri, "'CounterInvoiceUsers'"));
$check('code mort : la carte ne lit plus enable_remote_signature ni remote_allowed_users',
    !str_contains($cri, 'enable_remote_signature') && !str_contains($cri, 'remote_allowed_users'));

// --- Fonctions déclarées dans une fonction : « Cannot redeclare » au second appel dans la même requête ------------
$nested = static function (string $source): array {
    $found = [];
    $tokens = token_get_all($source);
    $prefix = '';
    $depth = 0;
    $bodies = [];   // profondeur d'accolade de chaque corps de fonction ouvert
    $pending = false;
    foreach ($tokens as $i => $t) {
        $text = is_array($t) ? $t[1] : $t;
        if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        if (is_array($t) && $t[0] === T_FUNCTION) {
            $j = $i + 1;
            while (isset($tokens[$j]) && (is_array($tokens[$j]) ? $tokens[$j][0] === T_WHITESPACE : $tokens[$j] === '&')) {
                $j++;
            }
            if ($bodies !== [] && isset($tokens[$j]) && is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                $name = $tokens[$j][1];
                $guarded = preg_match('/function_exists\(\s*[\'"]' . preg_quote($name, '/') . '[\'"]\s*\)/i', substr($prefix, -400)) === 1;
                $found[] = ['name' => $name, 'line' => $t[2], 'guarded' => $guarded];
            }
            $pending = true;
        } elseif (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
            $depth++;
        } elseif ($t === ';' && $pending) {
            $pending = false;
        } elseif ($t === '{') {
            $depth++;
            if ($pending) {
                $bodies[] = $depth;
                $pending = false;
            }
        } elseif ($t === '}') {
            if ($bodies !== [] && end($bodies) === $depth) {
                array_pop($bodies);
            }
            $depth--;
        }
        $prefix .= $text;
    }
    return $found;
};
$redeclared = [];
$unguarded  = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    $path = str_replace('\\', '/', $file->getPathname());
    if (preg_match('#/(vendor|node_modules|\.git|\.github)/#', $path) || !str_ends_with($path, '.php')) {
        continue;
    }
    $rel    = substr($path, strlen(str_replace('\\', '/', $plugin)) + 1);
    $source = (string) file_get_contents($path);
    if (preg_match('/\bfunction\s+isCurrentUserAuthorized\b/i', $codeOf($source))) {
        $redeclared[] = $rel;
    }
    foreach ($nested($source) as $f) {
        if (!$f['guarded']) {
            $unguarded[] = "$rel:{$f['line']} {$f['name']}()";
        }
    }
}
$check('fonctions : isCurrentUserAuthorized() n\'est plus déclarée', $redeclared === [], implode(', ', $redeclared));
$check('fonctions : toute fonction déclarée dans une fonction est gardée par function_exists()', $unguarded === [],
    implode(', ', $unguarded));

// --- Contrôle départ (1.8.12) --------------------------------------------------------------------------------------
// Un PC pas validé ne part pas : chaque chemin de signature demande avant d'écrire quoi que ce soit. Et rien ne dépend des
// tables de l'autre plugin, qui reste facultatif.
foreach ([
    'front/traitement.php'                => ['PluginGestionDepart::controlerEnvoi(', "'signed'"],
    'front/traitement_combined.php'       => ['PluginGestionDepart::controlerEnvoi(', '/front/cripdf.form.php'],
    'front/traitement_combined_multi.php' => ['PluginGestionDepart::controlerEnvoi(', '/front/cripdf.form.php'],
    'public/api/bl_sign.php'              => ['PluginGestionDepart::avantSignature(', '$payload = ['],
    'public/api/combined_sign.php'        => ['PluginGestionDepart::avantSignature(', '/plugins/gestion/api/bl_sign.php'],
    'ajax/create_remote_signature.php'    => ['PluginGestionDepart::refusTablette(', "\$DB->insert('glpi_plugin_gestion_remote_sign_requests'"],
] as $rel => [$ask, $write]) {
    $code = $fileCode($rel);
    $at   = strpos($code, $ask);
    $check("Contrôle départ : $rel demande avant d'enregistrer", $at !== false && strpos($code, $write, $at) !== false && strpos(substr($code, 0, $at), $write) === false);
}
$check('Contrôle départ : le départ transporteur n\'est jamais arrêté', !str_contains($fileCode('public/api/bl_transport_dispatch.php'), 'PluginGestionDepart')
    && str_contains($fileCode('front/traitement.php'), "empty(\$_POST['transport_dispatch'])) {\n    PluginGestionDepart::controlerEnvoi("));
$direct = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin, FilesystemIterator::SKIP_DOTS)) as $file) {
    $path = str_replace('\\', '/', $file->getPathname());
    if (!preg_match('#/(vendor|\.git|\.github|docs)/#', $path) && str_ends_with($path, '.php') && !str_ends_with($path, '/inc/depart.class.php')
        && preg_match('/glpi_plugin_controledepart|PluginControledepart/', $codeOf((string) file_get_contents($path)))) {
        $direct[] = basename($path);
    }
}
$check('Contrôle départ : seule PluginGestionDepart l\'appelle, et jamais ses tables', $direct === []
    && !str_contains($fileCode('inc/depart.class.php'), 'glpi_plugin_controledepart'), implode(', ', $direct));

// Code scanné au départ : est-ce un bon connu ?
$DB->insert('glpi_plugin_gestion_surveys', ['tickets_id' => 12, 'entities_id' => 0, 'bl' => 'BL900077_CI.pdf', 'bl_number' => 'BL900077', 'signed' => 0, 'date_creation' => date('Y-m-d H:i:s')]);
$bon = (int) $DB->insertId();
$vus = array_map(static fn(string $code): ?int => PluginGestionDepart::parNumero($code)['surveys_id'] ?? null, ['BL900077', ' bl 900077 ', 'BL900077_CI', 'BL900077_CI.pdf', 'BL90007', 'BL900077AB', '900077', '%', '']);
$check('parNumero() : le bon entier, quelle que soit la casse ; jamais une partie', $vus === [$bon, $bon, $bon, $bon, null, null, null, null, null], json_encode($vus));
$check('parNumero() : sans fichier sur le serveur, texte vide et aucun appel ailleurs', PluginGestionDepart::parNumero('BL900077')['texte']() === '' && PluginGestionDepart::parNumero('BL900077')['tickets_id'] === 12);
$DB->delete('glpi_plugin_gestion_surveys', ['id' => $bon]);

echo $failures === 0 ? "\nToutes les règles sont respectées.\n" : "\n$failures règle(s) en échec.\n";
exit($failures === 0 ? 0 : 1);
