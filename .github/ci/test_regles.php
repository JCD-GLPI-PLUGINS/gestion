<?php
/**
 * Règles du plugin Gestion vérifiées sur un vrai GLPI (base jetable de la CI, plugin installé et activé).
 *
 *  - fiche d'un bon : son nom (champ `bl`) sert de titre, plus « N/A » ;
 *  - liste « Bons de livraison » : colonnes par défaut posées une seule fois, sans toucher aux colonnes déjà
 *    choisies ;
 *  - fenêtre de signature : le titre connaît le mode « BL seul » et suit le changement de mode ;
 *  - code mort retiré : l'ancienne fenêtre de signature à l'ajout de tâche.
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

echo $failures === 0 ? "\nToutes les règles sont respectées.\n" : "\n$failures règle(s) en échec.\n";
exit($failures === 0 ? 0 : 1);
