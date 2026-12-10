<?php

use Glpi\Application\View\TemplateRenderer;

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

class PluginGestionConfig extends CommonDBTM
{
   static private $_instance = null;

   function __construct()
   {
      global $DB;

      if ($DB->tableExists($this->getTable())) {
         $this->getFromDB(1);
      }
   }

   static function getTypeName($nb = 0)
   {
      // Texte simple : GLPI l'échappe dans ses messages (« Élément modifié : … ») ; l'icône est dans l'onglet.
      return __('Gestion BL', 'gestion');
   }

   static function getInstance()
   {
      if (!isset(self::$_instance)) {
         self::$_instance = new self();
         if (!self::$_instance->getFromDB(1)) {
            self::$_instance->getEmpty();
         }
      }
      return self::$_instance;
   }

   static function showConfigForm()
   {
      global $DB, $CFG_GLPI;
      $config = new self();
      $config->getFromDB(1);
      $mode = true;

      if($config->SageOn() == 1){
            $update = "UPDATE glpi_plugin_gestion_configs SET mode = 1 WHERE id = 1";
            $DB->doQuery($update);
      }else{
            $update = "UPDATE glpi_plugin_gestion_configs SET mode = 2 WHERE id = 1";
            $DB->doQuery($update);
            $update = "UPDATE glpi_plugin_gestion_configs SET SageSearch = 0 WHERE id = 1";
            $DB->doQuery($update);
            $mode = false;
      }
      if($config->SageSearch() == 0){
            $update = "UPDATE glpi_plugin_gestion_configs SET LocalSearch = 1 WHERE id = 1";
            $DB->doQuery($update);
      }

      $api_hl_enabled = Config::isHlApiEnabled();
      $api_legacy_enabled = !empty($CFG_GLPI['enable_api']);
      $api_glpi_enabled = $api_hl_enabled || $api_legacy_enabled;
      $api_rootdoc = rtrim($CFG_GLPI['root_doc'] ?? '/glpi', '/');
      $api_base_url = rtrim((string)($CFG_GLPI['url_base'] ?? ''), '/');
      if ($api_base_url === '') {
         $api_base_url = $api_rootdoc;
      }
      $api_prepare_endpoint = $api_rootdoc . '/plugins/gestion/api/bl_prepare.php';
      $api_sign_endpoint = $api_rootdoc . '/plugins/gestion/api/bl_sign.php';
      $api_combined_endpoint = $api_rootdoc . '/plugins/gestion/api/combined_sign.php';
      $api_ticket_bls_endpoint = $api_rootdoc . '/plugins/gestion/api/ticket_bls.php';
      $api_token_endpoint = $api_rootdoc . '/api.php/v2.2/token';
      $api_legacy_init_session_endpoint = $api_rootdoc . '/api.php/v1/initSession';

      ob_start();
      if (class_exists('PluginGestionHub')) {
         PluginGestionHub::showConfig();
      }
      $modules = ob_get_clean();

      ob_start();
      if ($api_glpi_enabled) {
         ?>
      <div class="modal fade" id="gestionApiDocModal" tabindex="-1" aria-labelledby="gestionApiDocModalLabel" aria-hidden="true">
         <div class="modal-dialog modal-lg">
            <div class="modal-content">
               <div class="modal-header">
                  <h5 class="modal-title" id="gestionApiDocModalLabel"><?php echo __('Documentation API du plugin Gestion', 'gestion'); ?></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo __('Fermer', 'gestion'); ?>"></button>
               </div>
               <div class="modal-body">
                  <p class="mb-2"><strong><?php echo __('Pré-requis', 'gestion'); ?></strong></p>
                  <ul class="mb-3">
                     <li><?php echo __('Activer au moins une API GLPI : v2 (High-Level) ou legacy.', 'gestion'); ?></li>
                     <li><?php echo __('Ces endpoints plugin acceptent les deux méthodes d\'authentification.', 'gestion'); ?></li>
                  </ul>

                  <p class="mb-2"><strong><?php echo __('Méthode 1 : OAuth v2 (recommandée)', 'gestion'); ?></strong></p>
                  <pre class="bg-light p-2 rounded"><code>Authorization: Bearer &lt;access_token_oauth&gt;</code></pre>
                  <ul class="mb-3">
                     <li><?php echo __('Pour ces endpoints plugin, le token OAuth doit etre lie a un utilisateur.', 'gestion'); ?></li>
                     <li><?php echo __('En v2.2, utiliser grant_type=password (login GLPI + mot de passe) ou authorization_code.', 'gestion'); ?></li>
                     <li><?php echo __('grant_type=client_credentials seul renverra user_context_required.', 'gestion'); ?></li>
                  </ul>

                  <p class="mb-2"><strong><?php echo __('Endpoint OAuth token (GLPI v2.2)', 'gestion'); ?></strong></p>
                  <pre class="bg-light p-2 rounded"><code>POST <?php echo htmlspecialchars($api_token_endpoint, ENT_QUOTES, 'UTF-8'); ?></code></pre>
                  <pre class="bg-light p-2 rounded"><code>grant_type=password
client_id=&lt;client_id_oauth&gt;
client_secret=&lt;client_secret_oauth&gt;
username=&lt;login_glpi&gt;
password=&lt;mot_de_passe_glpi&gt;
scope=api user</code></pre>

                  <p class="mb-2 mt-3"><strong><?php echo __('Méthode 2 : Legacy v1 (jeton utilisateur)', 'gestion'); ?></strong></p>
                  <pre class="bg-light p-2 rounded"><code>App-Token: &lt;app_token_glpi&gt;
Authorization: user_token &lt;user_token_preferences&gt;</code></pre>
                  <p class="mb-2"><strong><?php echo __('Alternative legacy (session)', 'gestion'); ?></strong></p>
                  <pre class="bg-light p-2 rounded"><code>App-Token: &lt;app_token_glpi&gt;
Session-Token: &lt;session_token_v1&gt;   (obtenu via initSession)</code></pre>
                  <pre class="bg-light p-2 rounded"><code>POST <?php echo htmlspecialchars($api_legacy_init_session_endpoint, ENT_QUOTES, 'UTF-8'); ?></code></pre>

                  <p class="mb-2"><strong><?php echo __('Endpoints', 'gestion'); ?></strong></p>
                  <div class="mb-2">
                     <div><code>GET <?php echo htmlspecialchars($api_prepare_endpoint, ENT_QUOTES, 'UTF-8'); ?>?bl=BL123456</code></div>
                     <small class="text-muted"><?php echo __('Vérifie le BL, le prépare et retourne l\'aperçu + le statut.', 'gestion'); ?></small>
                  </div>
                  <div class="mb-3">
                     <div><code>POST <?php echo htmlspecialchars($api_sign_endpoint, ENT_QUOTES, 'UTF-8'); ?></code></div>
                     <small class="text-muted"><?php echo __('Enregistre la signature (comme le flux plugin), avec nom, email et image base64.', 'gestion'); ?></small>
                  </div>
                  <div class="mb-3">
                     <div><code>POST <?php echo htmlspecialchars($api_combined_endpoint, ENT_QUOTES, 'UTF-8'); ?></code></div>
                     <small class="text-muted"><?php echo __('Orchestre BL et/ou rapport RP dans un seul appel (mode auto, bl, report, both).', 'gestion'); ?></small>
                  </div>
                  <div class="mb-3">
                     <div><code>GET <?php echo htmlspecialchars($api_ticket_bls_endpoint, ENT_QUOTES, 'UTF-8'); ?>?ticket_id=55347</code></div>
                     <small class="text-muted"><?php echo __('Retourne la liste des BL associes a un ticket (utilise pour afficher les BL en haut de la fiche ticket dans les apps tierces).', 'gestion'); ?></small>
                  </div>

                  <p class="mb-2"><strong><?php echo __('Champs de la requete de signature', 'gestion'); ?></strong></p>
                  <ul class="mb-3">
                     <li><code>survey_id</code> ou <code>bl</code> : <?php echo __('obligatoire (au moins un des deux).', 'gestion'); ?></li>
                     <li><code>signer_name</code> (ou <code>name</code>) : <?php echo __('obligatoire.', 'gestion'); ?></li>
                     <li><code>signature</code> (base64 data URL) : <?php echo __('obligatoire.', 'gestion'); ?></li>
                     <li><code>signer_email</code> (ou <code>email</code>) : <?php echo __('optionnel.', 'gestion'); ?></li>
                     <li><code>mail_to_client</code> : <?php echo __('optionnel (0/1).', 'gestion'); ?></li>
                     <li><code>comment</code> : <?php echo __('optionnel (commentaire libre).', 'gestion'); ?></li>
                     <li><code>counter_invoice_client</code> : <?php echo __('optionnel (0/1, signe au comptoir).', 'gestion'); ?></li>
                  </ul>

                  <p class="mb-2"><strong><?php echo __('Exemple JSON pour la signature', 'gestion'); ?></strong></p>
                  <pre class="bg-light p-2 rounded mb-0"><code>{
  "survey_id": 123,
  "signer_name": "Client Nom",
  "signer_email": "client@example.com",
  "signature": "data:image/png;base64,....",
  "mail_to_client": 1,
  "comment": "Livraison effectuee au comptoir",
  "counter_invoice_client": 1
}</code></pre>
                  <div class="form-text text-muted mt-2">
                     <?php echo __('La reponse de signature renvoie aussi comment et counter_invoice_client pour completer le suivi BDD.', 'gestion'); ?>
                  </div>

                  <p class="mb-2 mt-3"><strong><?php echo __('Endpoint combiné BL/Rapport (si plugin RP actif)', 'gestion'); ?></strong></p>
                  <ul class="mb-3">
                     <li><code>mode</code> : <?php echo __('auto | bl | report | both', 'gestion'); ?></li>
                     <li><code>survey_id</code> ou <code>bl</code> : <?php echo __('recommandé pour le flux BL.', 'gestion'); ?></li>
                     <li><code>ticket_id</code> : <?php echo __('recommandé pour le flux rapport.', 'gestion'); ?></li>
                     <li><?php echo __('En mode both: ticket et BL doivent être associés.', 'gestion'); ?></li>
                     <li><?php echo __('Pour un flux orienté rapport (ticket en entrée), point d entrée principal: /plugins/rp/api/ticket_sign.php.', 'gestion'); ?></li>
                     <li><?php echo __('Le flux inverse est disponible ici via combined_sign (BL en entree), mais reste un cas secondaire.', 'gestion'); ?></li>
                  </ul>
                  <pre class="bg-light p-2 rounded mb-0"><code>{
  "mode": "both",
  "bl": "BL202852",
  "ticket_id": 55347,
  "document_type": "intervention_report",
  "signer_name": "Client Nom",
  "signer_email": "",
  "signature": "data:image/png;base64,...",
  "mail_to_client": 0,
  "comment": "Signature BL + rapport",
  "counter_invoice_client": 0
}</code></pre>

                  <p class="mb-2 mt-3"><strong><?php echo __('Endpoint BL lies a un ticket', 'gestion'); ?></strong></p>
                  <ul class="mb-3">
                     <li><code>ticket_id</code> : <?php echo __('obligatoire.', 'gestion'); ?></li>
                     <li><?php echo __('Reponse: bl_numbers (liste simple) + bls (detail survey_id, signed, doc_date, preview_url).', 'gestion'); ?></li>
                  </ul>
                  <pre class="bg-light p-2 rounded mb-0"><code>{
  "ticket_id": 55347,
  "bl_numbers": ["BL202852_EXEMPLE"],
  "bls": [
    {
      "survey_id": 34,
      "bl": "BL202852_EXEMPLE",
      "signed": true,
      "doc_date": "2026-02-15 10:45:00",
      "preview_url": "/glpi/front/document.send.php?docid=123"
    }
  ]
}</code></pre>
               </div>
               <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('Fermer', 'gestion'); ?></button>
               </div>
            </div>
         </div>
      </div>

      <div class="modal fade" id="gestionApiTesterModal" tabindex="-1" aria-labelledby="gestionApiTesterModalLabel" aria-hidden="true">
         <div class="modal-dialog modal-xl">
            <div class="modal-content">
               <div class="modal-header">
                  <h5 class="modal-title" id="gestionApiTesterModalLabel"><?php echo __('Test API / Authentification', 'gestion'); ?></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo __('Fermer', 'gestion'); ?>"></button>
               </div>
               <div class="modal-body">
                  <div class="row g-3">
                     <div class="col-md-4">
                        <label for="gestionApiTestMode" class="form-label"><?php echo __('Mode de test', 'gestion'); ?></label>
                        <select id="gestionApiTestMode" class="form-select">
                           <option value="v2_password"><?php echo __('OAuth v2.2 (grant password)', 'gestion'); ?></option>
                           <option value="v1_user_token"><?php echo __('Legacy v1 (App-Token + user_token)', 'gestion'); ?></option>
                        </select>
                     </div>
                     <div class="col-md-8">
                        <label for="gestionApiTestBaseUrl" class="form-label"><?php echo __('Base URL GLPI', 'gestion'); ?></label>
                        <input id="gestionApiTestBaseUrl"
                               class="form-control"
                               value="<?php echo htmlspecialchars($api_base_url, ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="https://example.tld/glpi">
                     </div>
                     <div class="col-md-4">
                        <label for="gestionApiTestBL" class="form-label"><?php echo __('BL de test', 'gestion'); ?></label>
                        <input id="gestionApiTestBL" class="form-control" value="BL202852" placeholder="BL202852">
                     </div>
                  </div>

                  <div id="gestionApiTestV2Fields" class="row g-3 mt-1">
                     <div class="col-md-6">
                        <label for="gestionApiClientId" class="form-label"><?php echo __('Client ID OAuth', 'gestion'); ?></label>
                        <input id="gestionApiClientId" class="form-control" placeholder="client_id">
                     </div>
                     <div class="col-md-6">
                        <label for="gestionApiClientSecret" class="form-label"><?php echo __('Client secret OAuth', 'gestion'); ?></label>
                        <input id="gestionApiClientSecret" type="password" class="form-control" placeholder="client_secret">
                     </div>
                     <div class="col-md-6">
                        <label for="gestionApiUsername" class="form-label"><?php echo __('Login GLPI', 'gestion'); ?></label>
                        <input id="gestionApiUsername" class="form-control" placeholder="login">
                     </div>
                     <div class="col-md-6">
                        <label for="gestionApiPassword" class="form-label"><?php echo __('Mot de passe GLPI', 'gestion'); ?></label>
                        <input id="gestionApiPassword" type="password" class="form-control" placeholder="mot de passe">
                     </div>
                  </div>

                  <div id="gestionApiTestV1Fields" class="row g-3 mt-1" style="display:none;">
                     <div class="col-md-6">
                        <label for="gestionApiAppToken" class="form-label"><?php echo __('App-Token', 'gestion'); ?></label>
                        <input id="gestionApiAppToken" class="form-control" placeholder="app_token">
                     </div>
                     <div class="col-md-6">
                        <label for="gestionApiUserToken" class="form-label"><?php echo __('User token (préférences GLPI)', 'gestion'); ?></label>
                        <input id="gestionApiUserToken" class="form-control" placeholder="user_token">
                     </div>
                  </div>

                  <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                     <button type="button" class="btn btn-primary" id="gestionApiRunTestBtn"><?php echo __('Tester l\'API maintenant', 'gestion'); ?></button>
                     <button type="button" class="btn btn-outline-secondary" id="gestionApiBuildPsBtn"><?php echo __('Générer script PowerShell', 'gestion'); ?></button>
                     <button type="button" class="btn btn-outline-secondary" id="gestionApiCopyPsBtn"><?php echo __('Copier le script', 'gestion'); ?></button>
                     <button type="button" class="btn btn-outline-secondary" id="gestionApiPopupPsBtn"><?php echo __('Ouvrir dans une fenêtre', 'gestion'); ?></button>
                  </div>

                  <div class="mt-3">
                     <label for="gestionApiPsScript" class="form-label"><?php echo __('Script PowerShell généré', 'gestion'); ?></label>
                     <textarea id="gestionApiPsScript" class="form-control font-monospace" rows="14"></textarea>
                  </div>

                  <div class="mt-3">
                     <label for="gestionApiTestResult" class="form-label"><?php echo __('Résultat du test HTTP', 'gestion'); ?></label>
                     <pre id="gestionApiTestResult" class="bg-light p-2 rounded small mb-0"></pre>
                  </div>
               </div>
               <div class="modal-footer">
                  <a class="btn btn-secondary" target="_blank" rel="noopener" href="<?php echo htmlescape($api_rootdoc . '/plugins/gestion/front/api_docs.php'); ?>"><?php echo __('Voir doc API', 'gestion'); ?></a>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('Fermer', 'gestion'); ?></button>
               </div>
            </div>
         </div>
      </div>

      <script>
      (function () {
         if (window.gestionApiTesterInit) {
            return;
         }
         window.gestionApiTesterInit = true;

         const get = (id) => document.getElementById(id);
         const modeEl = get('gestionApiTestMode');
         const resultEl = get('gestionApiTestResult');
         const scriptEl = get('gestionApiPsScript');

         const fields = {
            baseUrl: get('gestionApiTestBaseUrl'),
            bl: get('gestionApiTestBL'),
            clientId: get('gestionApiClientId'),
            clientSecret: get('gestionApiClientSecret'),
            username: get('gestionApiUsername'),
            password: get('gestionApiPassword'),
            appToken: get('gestionApiAppToken'),
            userToken: get('gestionApiUserToken'),
            v2Box: get('gestionApiTestV2Fields'),
            v1Box: get('gestionApiTestV1Fields')
         };

         const escPs = (value) => String(value ?? '').replace(/'/g, "''");
         const clip = async (text) => {
            if (navigator.clipboard && window.isSecureContext) {
               await navigator.clipboard.writeText(text);
               return;
            }
            scriptEl.focus();
            scriptEl.select();
            document.execCommand('copy');
         };
         const normalizeBase = (txt) => String(txt ?? '').trim().replace(/\/+$/, '');
         const absolutizeBase = (txt) => {
            const base = normalizeBase(txt);
            if (base.startsWith('/')) {
               return window.location.origin + base;
            }
            return base;
         };

         const setResult = (txt) => {
            resultEl.textContent = String(txt ?? '');
         };

         const setMode = () => {
            const v2 = modeEl.value === 'v2_password';
            fields.v2Box.style.display = v2 ? '' : 'none';
            fields.v1Box.style.display = v2 ? 'none' : '';
         };

         const buildScript = () => {
            const mode = modeEl.value;
            const base = absolutizeBase(fields.baseUrl.value);
            const bl = fields.bl.value.trim();
            if (mode === 'v2_password') {
               return [
                  "$BaseUrl = '" + escPs(base) + "'",
                  "$BL = '" + escPs(bl) + "'",
                  "$ClientId = '" + escPs(fields.clientId.value) + "'",
                  "$ClientSecret = '" + escPs(fields.clientSecret.value) + "'",
                  "$Username = '" + escPs(fields.username.value) + "'",
                  "$Password = '" + escPs(fields.password.value) + "'",
                  "",
                  "$token = Invoke-RestMethod -Method POST -Uri \"$BaseUrl/api.php/v2.2/token\" -ContentType \"application/x-www-form-urlencoded\" -Body @{",
                  "    grant_type    = 'password'",
                  "    client_id     = $ClientId",
                  "    client_secret = $ClientSecret",
                  "    username      = $Username",
                  "    password      = $Password",
                  "    scope         = 'api user'",
                  "}",
                  "",
                  "$headers = @{ Authorization = \"Bearer $($token.access_token)\"; Accept = 'application/json' }",
                  "Invoke-WebRequest -Method GET -Uri \"$BaseUrl/plugins/gestion/api/bl_prepare.php?bl=$BL\" -Headers $headers -TimeoutSec 180"
               ].join("\n");
            }

            return [
               "$BaseUrl = '" + escPs(base) + "'",
               "$BL = '" + escPs(bl) + "'",
               "$AppToken = '" + escPs(fields.appToken.value) + "'",
               "$UserToken = '" + escPs(fields.userToken.value) + "'",
               "",
               "$headers = @{",
               "    'App-Token'    = $AppToken",
               "    'Authorization' = \"user_token $UserToken\"",
               "    'Accept'        = 'application/json'",
               "}",
               "Invoke-WebRequest -Method GET -Uri \"$BaseUrl/plugins/gestion/api/bl_prepare.php?bl=$BL\" -Headers $headers -TimeoutSec 180"
            ].join("\n");
         };

         const readBody = async (res) => {
            const txt = await res.text();
            try {
               return JSON.stringify(JSON.parse(txt), null, 2);
            } catch (e) {
               return txt;
            }
         };

         const runTest = async () => {
            const base = normalizeBase(fields.baseUrl.value);
            const bl = fields.bl.value.trim();
            if (!base || !bl) {
               setResult("Base URL et BL sont obligatoires.");
               return;
            }

            setResult("Test en cours...");

            try {
               if (modeEl.value === 'v2_password') {
                  const tokenForm = new URLSearchParams();
                  tokenForm.set('grant_type', 'password');
                  tokenForm.set('client_id', fields.clientId.value.trim());
                  tokenForm.set('client_secret', fields.clientSecret.value);
                  tokenForm.set('username', fields.username.value.trim());
                  tokenForm.set('password', fields.password.value);
                  tokenForm.set('scope', 'api user');

                  const tokenRes = await fetch(base + '/api.php/v2.2/token', {
                     method: 'POST',
                     headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                     body: tokenForm
                  });
                  const tokenBodyRaw = await tokenRes.text();
                  let tokenBody = {};
                  try {
                     tokenBody = JSON.parse(tokenBodyRaw);
                  } catch (e) {
                     tokenBody = {};
                  }
                  if (!tokenRes.ok || !tokenBody.access_token) {
                     setResult("OAuth v2.2 token KO (HTTP " + tokenRes.status + ")\n" + tokenBodyRaw);
                     return;
                  }

                  const prepareRes = await fetch(base + '/plugins/gestion/api/bl_prepare.php?bl=' + encodeURIComponent(bl), {
                     headers: { 'Authorization': 'Bearer ' + tokenBody.access_token, 'Accept': 'application/json' }
                  });
                  setResult("Token OK (HTTP " + tokenRes.status + ")\n\nBL prepare HTTP " + prepareRes.status + "\n" + (await readBody(prepareRes)));
                  return;
               }

               const prepareRes = await fetch(base + '/plugins/gestion/api/bl_prepare.php?bl=' + encodeURIComponent(bl), {
                  headers: {
                     'App-Token': fields.appToken.value.trim(),
                     'Authorization': 'user_token ' + fields.userToken.value.trim(),
                     'Accept': 'application/json'
                  }
               });
               setResult("BL prepare HTTP " + prepareRes.status + "\n" + (await readBody(prepareRes)));
            } catch (e) {
               setResult("Erreur JS: " + e.message);
            }
         };

         get('gestionApiRunTestBtn').addEventListener('click', runTest);
         get('gestionApiBuildPsBtn').addEventListener('click', function () {
            scriptEl.value = buildScript();
         });
         get('gestionApiCopyPsBtn').addEventListener('click', async function () {
            scriptEl.value = buildScript();
            await clip(scriptEl.value);
            setResult("Script copié dans le presse-papiers.");
         });
         get('gestionApiPopupPsBtn').addEventListener('click', function () {
            scriptEl.value = buildScript();
            const popup = window.open('', '_blank', 'width=980,height=760');
            if (!popup) {
               setResult("Popup bloquée par le navigateur.");
               return;
            }
            const escaped = scriptEl.value
               .replace(/&/g, '&amp;')
               .replace(/</g, '&lt;')
               .replace(/>/g, '&gt;');
            popup.document.write('<!doctype html><html><head><meta charset=\"utf-8\"><title>Script PowerShell API Gestion</title></head><body style=\"font-family:monospace;padding:12px;\"><h3>Script PowerShell</h3><pre style=\"white-space:pre-wrap;word-break:break-word;\">' + escaped + '</pre></body></html>');
            popup.document.close();
         });

         modeEl.addEventListener('change', function () {
            setMode();
            scriptEl.value = buildScript();
         });

         setMode();
         scriptEl.value = buildScript();
      })();
      </script>
         <?php
      }
      $api_modals = ob_get_clean();

      $sage_token_available = !empty($config->SageToken());
      ob_start();
      if ($mode && $sage_token_available) :

      // --- TABLEAU des dossiers (remplace l’ancien “Ajouter un dossier”)
      // Lecture des lignes existantes
      $rows = [];
      $res  = $DB->doQuery("SELECT id, folder_name, params FROM glpi_plugin_gestion_configsfolder ORDER BY id ASC");
      if ($res) {
         while ($r = $DB->fetchAssoc($res)) {
            $rows[] = $r;
         }
      }

      // Construit la liste d’options $values2 selon ta logique existante (sans “Supprimer le dossier” car on a un bouton)
      if ($config->SageOn() == 1) {
         $values2 = [
            2  => __('Dossier de destination (Dépot Local)', 'gestion'),
            8  => __('__Non attribué__', 'gestion'),
         ];
      } else {
         // fallback si rien d'activé (devrait rester vide normalement)
         $values2 = [
            8 => __('__Non attribué__', 'gestion'),
         ];
      }
      TemplateRenderer::getInstance()->display('@gestion/config_folders.html.twig', [
         'folders' => $rows,
         'actions' => $values2,
      ]);
      ?>

      <script>
      (function(){
      const tbody   = document.querySelector('#foldersTable tbody');
      const addBtn  = document.getElementById('folderAddRow');

      // options pour nouvelles lignes (générées depuis PHP)
      const options = <?php echo json_encode($values2, JSON_UNESCAPED_UNICODE); ?>;

      function buildSelect(nameAttr, selectedVal) {
         const sel = document.createElement('select');
         sel.name  = nameAttr;
         sel.className = 'form-select folder-select';
         for (const [val, label] of Object.entries(options)) {
            const opt = document.createElement('option');
            opt.value = val;
            opt.textContent = label;
            if (String(selectedVal) === String(val)) opt.selected = true;
            sel.appendChild(opt);
         }
         return sel;
      }

      // ➜ Exclusivité de groupe: si un select a 2 OU 3, alors 2 ET 3 sont grisés ailleurs
      function updateUniqueOptions() {
         // Trouver TOUS les selects (y compris ceux générés par PHP)
         const selects = tbody.querySelectorAll('select');

         // Réinitialiser tous les selects (activer toutes les options)
         selects.forEach(sel => {
            Array.from(sel.options).forEach(opt => {
            opt.disabled = false;
            opt.style.display = '';
            });
         });

         // Trouver qui détient 2 ou 3 actuellement
         let ownerSel = null;
         let ownerValue = null;

         selects.forEach(sel => {
            // Ignorer les lignes marquées pour suppression
            const tr = sel.closest('tr');
            if (!tr) return;
            
            const deleteInput = tr.querySelector('input[name*="_delete"]');
            if (deleteInput && deleteInput.value === '1') {
            return; // ignorer cette ligne
            }

            if ((sel.value === '2' || sel.value === '3') && !ownerSel) {
            ownerSel = sel;
            ownerValue = sel.value;
            }
         });

         // Si quelqu'un détient 2 ou 3, griser ces options dans tous les autres
         if (ownerSel && ownerValue) {
            selects.forEach(sel => {
            if (sel !== ownerSel) {
               // Ignorer les lignes marquées pour suppression
               const tr = sel.closest('tr');
               if (!tr) return;
               
               const deleteInput = tr.querySelector('input[name*="_delete"]');
               if (deleteInput && deleteInput.value === '1') {
                  return;
               }

               Array.from(sel.options).forEach(opt => {
                  if (opt.value === '2' || opt.value === '3') {
                  opt.disabled = true;
                  }
               });

               // Si ce select avait 2 ou 3 mais n'est plus le propriétaire, le remettre à la valeur par défaut
               if (sel.value === '2' || sel.value === '3') {
                  const defaultVal = options['8'] ? '8' : Object.keys(options)[0];
                  sel.value = defaultVal;
               }
            }
            });
         }
      }

      addBtn?.addEventListener('click', function () {
         const uid = 'new_' + Date.now();
         const tr  = document.createElement('tr');
         tr.innerHTML = `
            <td>
            <input type="text"
                     name="folders[${uid}][folder_name]"
                     class="form-control"
                     placeholder="<?php echo __('Ex : Dossiers clients', 'gestion'); ?>">
            </td>
            <td class="folder-select-cell"></td>
            <td class="text-end">
            <button type="button" class="btn btn-outline-danger btn-sm folder-del-row" title="<?php echo __('Supprimer'); ?>">
               <i class="ti ti-trash" aria-hidden="true"></i>
            </button>
            <input type="hidden" name="folders[${uid}][_delete]" value="0">
            </td>`;
         tbody.appendChild(tr);

         // injecte le select (par défaut "__Non attribué__" = 8 si présent)
         const cell = tr.querySelector('.folder-select-cell');
         const defaultVal = options['8'] ? '8' : Object.keys(options)[0];
         const sel = buildSelect(`folders[${uid}][params]`, defaultVal);
         cell.appendChild(sel);

         // Mettre à jour l'état après ajout
         setTimeout(updateUniqueOptions, 100);
      });

      document.addEventListener('click', function(e){
         const btn = e.target.closest('.folder-del-row');
         if (!btn) return;
         
         const tr = btn.closest('tr');
         const hidden = tr.querySelector('input[type="hidden"][name*="_delete"]');
         
         if (hidden && tr.dataset.id) {
            // ligne existante : marquer pour suppression
            hidden.value = '1';
            tr.style.opacity = '0.4';
         } else {
            // ligne nouvelle : retrait direct
            tr.remove();
         }
         
         // Toujours mettre à jour après suppression
         setTimeout(updateUniqueOptions, 50);
      });

      // Event delegation sur le tbody
      tbody.addEventListener('change', function(e) {
         if (e.target.tagName === 'SELECT') {
            setTimeout(updateUniqueOptions, 50);
         }
      });

      // Event delegation global
      document.addEventListener('change', function(e) {
         if (e.target.tagName === 'SELECT' && e.target.closest('#foldersTable')) {
            setTimeout(updateUniqueOptions, 50);
         }
      });

      // MutationObserver pour détecter les changements de valeurs
      const observer = new MutationObserver(function(mutations) {
         let shouldUpdate = false;
         mutations.forEach(function(mutation) {
            if (mutation.type === 'attributes' && mutation.attributeName === 'value') {
            shouldUpdate = true;
            }
            if (mutation.type === 'childList') {
            mutation.addedNodes.forEach(function(node) {
               if (node.nodeType === 1 && (node.tagName === 'SELECT' || node.querySelector('select'))) {
                  shouldUpdate = true;
               }
            });
            }
         });
         if (shouldUpdate) {
            setTimeout(updateUniqueOptions, 50);
         }
      });

      observer.observe(tbody, { 
         childList: true, 
         subtree: true, 
         attributes: true,
         attributeFilter: ['value']
      });

      // Polling de secours
      let lastValues = [];
      setInterval(function() {
         const selects = tbody.querySelectorAll('select');
         const currentValues = Array.from(selects).map(s => s.value);
         
         if (JSON.stringify(currentValues) !== JSON.stringify(lastValues)) {
            lastValues = currentValues;
            updateUniqueOptions();
         }
      }, 500);

      // État initial
      setTimeout(function() {
         updateUniqueOptions();
         // Stocker les valeurs initiales pour le polling
         const selects = tbody.querySelectorAll('select');
         lastValues = Array.from(selects).map(s => s.value);
      }, 200);
      })();
      </script>
      <?php endif;

      $folders = ob_get_clean();

      $devices_exist = $DB->tableExists('glpi_plugin_gestion_devices');
      $kiosk_devices = $devices_exist
         ? $DB->request(['FROM' => 'glpi_plugin_gestion_devices', 'ORDER' => 'last_seen DESC'])
         : [];
      ob_start();
      ?>
            <div class="table-responsive">
            <table class="table table-sm table-hover align-middle" id="devicesTable">
               <thead class="table-light">
                  <tr>
                     <th><?php echo __('N° de série', 'gestion'); ?></th>
                     <th><?php echo __('Nom', 'gestion'); ?></th>
                     <th><?php echo __('Adresse IP', 'gestion'); ?></th>
                     <th><?php echo __('Dernière vue', 'gestion'); ?></th>
                     <th class="text-center"><?php echo __('Statut', 'gestion'); ?></th>
                     <th class="text-center"><?php echo __('Actions', 'gestion'); ?></th>
                  </tr>
               </thead>
               <tbody>
               <?php
               $hasDevices = false;
               foreach ($kiosk_devices as $dev):
                  $hasDevices  = true;
                  $devId       = (int)$dev['id'];
                  $devSerial   = htmlspecialchars((string)($dev['serial']    ?? ''), ENT_QUOTES);
                  $devName     = htmlspecialchars((string)($dev['name']      ?? ''), ENT_QUOTES);
                  $devIp       = htmlspecialchars((string)($dev['ip']        ?? ''), ENT_QUOTES);
                  $devLastSeen = htmlspecialchars((string)($dev['last_seen'] ?? ''), ENT_QUOTES);
                  $devStatus   = (string)($dev['status'] ?? 'active');
                  $isBanned    = ($devStatus === 'banned');
                  $badgeClass  = $isBanned ? 'bg-danger' : 'bg-success';
                  $badgeLabel  = $isBanned ? __('Banni', 'gestion') : __('Actif', 'gestion');
               ?>
               <tr class="<?php echo $isBanned ? 'table-danger' : ''; ?>">
                  <td><code><?php echo $devSerial; ?></code></td>
                  <td><?php echo $devName !== '' ? $devName : '<span class="text-muted">—</span>'; ?></td>
                  <td><small><?php echo $devIp !== '' ? $devIp : '—'; ?></small></td>
                  <td><small><?php echo $devLastSeen !== '' ? $devLastSeen : '—'; ?></small></td>
                  <td class="text-center">
                     <span class="badge <?php echo $badgeClass; ?>"><?php echo $badgeLabel; ?></span>
                  </td>
                  <td class="text-center">
                     <?php if ($isBanned): ?>
                     <button type="button"
                             data-gestion-device-action="<?php echo 'unban:' . $devId; ?>"
                             class="btn btn-success btn-sm d-inline"
                             title="<?php echo __('Débannir', 'gestion'); ?>">
                        <i class="fa fa-check"></i> <?php echo __('Débannir', 'gestion'); ?>
                     </button>
                     <?php else: ?>
                     <button type="button"
                             data-gestion-device-action="<?php echo 'ban:' . $devId; ?>"
                             data-gestion-confirm="<?php echo htmlspecialchars(__('Confirmer le bannissement de cet appareil ?', 'gestion'), ENT_QUOTES, 'UTF-8'); ?>"
                             class="btn btn-warning btn-sm d-inline"
                             title="<?php echo __('Bannir', 'gestion'); ?>">
                        <i class="fa fa-ban"></i> <?php echo __('Bannir', 'gestion'); ?>
                     </button>
                     <?php endif; ?>
                     <button type="button"
                             data-gestion-device-action="<?php echo 'delete:' . $devId; ?>"
                             data-gestion-confirm="<?php echo htmlspecialchars(__('Supprimer définitivement cet appareil ?', 'gestion'), ENT_QUOTES, 'UTF-8'); ?>"
                             class="btn btn-outline-danger btn-sm d-inline ms-1"
                             title="<?php echo __('Supprimer', 'gestion'); ?>">
                        <i class="fa fa-trash"></i>
                     </button>
                  </td>
               </tr>
               <?php endforeach; ?>
               <?php if (!$hasDevices): ?>
               <tr>
                  <td colspan="6" class="text-center text-muted py-3">
                     <i class="fa fa-circle-info me-1"></i>
                     <?php echo __('Aucun appareil enregistré. Lancez l\'app APPAPPLETAB sur la tablette pour l\'enregistrer automatiquement.', 'gestion'); ?>
                  </td>
               </tr>
               <?php endif; ?>
               </tbody>
            </table>
            </div>
      <?php
      $devices = ob_get_clean();

      $forms = [];
      $result = $DB->doQuery("SELECT `id`, `name` FROM `glpi_forms_forms`");
      if ($result) {
         while ($data = $DB->fetchAssoc($result)) {
            $forms[$data['id']] = $data['name'];
         }
      }

      $view_counts = range(10, 500, 10);
      $search_modes = $config->SageOn() == 1 ? [1 => 'Sage Local', 2 => 'Local'] : [2 => 'Local'];
      $task_states = [
         Planning::INFO => Planning::getState(Planning::INFO),
         Planning::TODO => Planning::getState(Planning::TODO),
         Planning::DONE => Planning::getState(Planning::DONE),
      ];
      $signature = class_exists('PluginGestionProof') && PluginGestionProof::ready() ? [
         'link_days'    => PluginGestionProof::linkDays(),
         'remind_count' => PluginGestionProof::remindCount(),
         'remind_every' => PluginGestionProof::remindEvery(),
         'mail_exclude' => (string)PluginGestionProof::cfg('mail_exclude'),
         'tpl_request'  => (int)PluginGestionProof::cfg('tpl_request'),
         'tpl_code'     => (int)PluginGestionProof::cfg('tpl_code'),
      ] : null;
      $stored_sage_token = $config->fields['SageToken'] ?? '';

      TemplateRenderer::getInstance()->display('@gestion/config_form.html.twig', [
         'item'                   => $config,
         'form_action'            => $config->getFormURL(),
         'plugin_csrf_token'      => Session::getNewCSRFToken(true),
         'modules'                => $modules,
         'api_modals'             => $api_modals,
         'api_docs_url'           => $api_rootdoc . '/plugins/gestion/front/api_docs.php',
         'api_hl_enabled'         => $api_hl_enabled,
         'api_legacy_enabled'     => $api_legacy_enabled,
         'folders'                => $folders,
         'devices'                => $devices,
         'rp_active'              => Plugin::isPluginActive('rp') && class_exists('PluginRpCri'),
         'rp_active_merge'        => Plugin::isPluginActive('rp') && class_exists('PluginRpCriDetail'),
         'display_pdf_end'        => $config->DisplayPdfEnd(),
         'mail_to'                => $config->MailTo(),
         'combined_mail_mode'     => $config->CombinedMailMode(),
         'bl_only_merge_report'   => $config->BlOnlyMergeReport(),
         'no_task_sign_mode'      => $config->NoTaskSignMode(),
         'auto_associate_bl'      => $config->AutoAssociateBl(),
         'notification_template'  => $config->gabarit(),
         'signature'              => $signature,
         'zendoc_mail'            => $config->ZenDocMail(),
         'invoice_mail'           => $config->InvoiceMail(),
         'keep_unsigned_pdf'      => $config->ConfigModes(),
         'sage_on'                => $config->SageOn() == 1,
         'local_search'           => $config->LocalSearch(),
         'pdf_positions'          => [
            'SignatureX'    => $config->SignatureX(),
            'SignatureY'    => $config->SignatureY(),
            'SignatureSize' => $config->SignatureSize(),
            'SignataireX'   => $config->SignataireX(),
            'SignataireY'   => $config->SignataireY(),
            'DateX'         => $config->DateX(),
            'DateY'         => $config->DateY(),
            'TechX'         => $config->TechX(),
            'TechY'         => $config->TechY(),
         ],
         'pdf_preview'            => $config->PdfPreview(),
         'view_count'             => $config->NumberViews(),
         'view_counts'            => array_combine($view_counts, $view_counts),
         'form'                   => $config->formulaire(),
         'forms'                  => $forms,
         'sage_url'               => $config->SageUrlApi(),
         'sage_token_stored'      => $stored_sage_token !== '',
         'sage_token_notice'      => PluginGestionCrypto::unreadableNotice($stored_sage_token),
         'sage_search'            => $config->SageSearch(),
         'search_mode'            => $config->mode(),
         'search_modes'           => $search_modes,
         'extract_tracker'        => (int)$config->ExtractYesNo(),
         'counter_invoice'        => (int)$config->CounterInvoice(),
         'counter_invoice_users'  => $config->CounterInvoiceUsers(),
         'counter_invoice_mail'   => (string)$config->CounterInvoiceMail(),
         'counter_invoice_text'   => (string)$config->CounterInvoiceText(),
         'counter_invoice_pdf'    => (int)$config->CounterInvoicePdf(),
         'remote_signature'       => (int)$config->RemoteSignatureOn(),
         'remote_signature_users' => $config->RemoteSignatureUsers(),
         'task_signature_users'   => $config->TaskSignatureUsers(),
         'task_signature_states'  => $config->TaskSignatureTriggerStates(),
         'task_states'            => $task_states,
         'planning_bl_signature'  => (int)$config->PlanningBLSignatureOn(),
      ]);

      /*
       * Actions des appareils (bannir, débannir, supprimer) : de simples boutons, plus des boutons d'envoi du
       * formulaire. Envoi par script, avec la même confirmation qu'avant.
       *
       * Boutons d'envoi, ils étaient pris pour le bouton par défaut du formulaire : Entrée dans un champ bannissait
       * le premier appareil, et GLPI affichait son indicateur de chargement sur « Bannir » à l'enregistrement.
       * Le script n'est posé qu'une fois, l'onglet pouvant être rechargé sans recharger la page.
       */
      echo Html::scriptBlock(<<<'JS'
         if (!window.gestionDeviceActionsBound) {
            window.gestionDeviceActionsBound = true;
            document.addEventListener('click', function (e) {
               const btn = e.target.closest('[data-gestion-device-action]');
               if (!btn) {
                  return;
               }
               e.preventDefault();
               const question = btn.getAttribute('data-gestion-confirm');
               if (question && !window.confirm(question)) {
                  return;
               }
               const form = btn.closest('form');
               if (!form) {
                  return;
               }
               const input = document.createElement('input');
               input.type  = 'hidden';
               input.name  = 'device_action_submit';
               input.value = btn.getAttribute('data-gestion-device-action');
               form.appendChild(input);
               // L'action quitte la page : pas d'alerte « modifications non enregistrées ».
               window.glpiUnsavedFormChanges = false;
               btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
               form.submit();
            });
         }
JS);

      return false;
   }

   /**
    * L'utilisateur (par défaut celui de la session) figure-t-il dans une liste d'utilisateurs des réglages, enregistrée
    * en JSON (« Utilisateurs GLPI autorisés à déclencher » RemoteSignatureUsers, facturation comptoir
    * CounterInvoiceUsers) ? Seuls comptent les entiers et les chaînes de chiffres ; liste vide ou illisible, ou pas
    * d'utilisateur : non. 1.8.9 : remplace la fonction isCurrentUserAuthorized(), déclarée à chaque rendu de la fenêtre
    * de signature (deux rendus dans la même requête : « Cannot redeclare »).
    */
   static function userInList(?string $json, ?int $users_id = null): bool {
      $uid = $users_id ?? (int)Session::getLoginUserID();
      if ($uid <= 0) {
         return false;
      }
      $list = json_decode((string)$json, true);
      if (!is_array($list)) {
         return false;
      }
      foreach ($list as $id) {
         if ((is_int($id) || (is_string($id) && ctype_digit($id))) && (int)$id === $uid) {
            return true;
         }
      }
      return false;
   }

   // --- Counter Invoice ---
   function CounterInvoice() { // NEW
      return isset($this->fields['CounterInvoice']) ? (int)$this->fields['CounterInvoice'] : 0;
   }
   function CounterInvoiceUsers() {
      $raw = $this->fields['CounterInvoiceUsers'] ?? '[]';
      $arr = json_decode($raw, true);
      return is_array($arr) ? $arr : [];
   }
   function CounterInvoicePdf() {
      return isset($this->fields['CounterInvoicePdf']) ? (int)$this->fields['CounterInvoicePdf'] : 0;
   }
   function CounterInvoiceMail(){
      return isset($this->fields['CounterInvoiceMail']) ? (string)$this->fields['CounterInvoiceMail'] : '';
   } 
   function CounterInvoiceText(){
      return isset($this->fields['CounterInvoiceText']) ? (string)$this->fields['CounterInvoiceText'] : '';
   }

   // old
   function formulaire(){
      return $this->fields['formulaire'] ?? null;
   }
   function SignatureX(){
      return $this->fields['SignatureX'] ?? 36;
   }
   function SignatureY(){
      return $this->fields['SignatureY'] ?? 44;
   }
   function SignatureSize(){
      return $this->fields['SignatureSize'] ?? 50;
   }
   function ExtractYesNo(){
      return $this->fields['ExtractYesNo'] ?? 0;
   }
   function SignataireX(){
      return $this->fields['SignataireX'] ?? 20;
   }
   function SignataireY(){
      return $this->fields['SignataireY'] ?? 56.5;
   }
   function DateX(){
      return $this->fields['DateX'] ?? 20;
   }
   function DateY(){
      return $this->fields['DateY'] ?? 51.3;
   }
   function TechX(){
      return $this->fields['TechX'] ?? 145;
   }
   function TechY(){
      return $this->fields['TechY'] ?? 37;
   }
   function NumberViews(){
      return $this->fields['NumberViews'] ?? 100;
   }
   function ZenDocMail(){
      return $this->fields['ZenDocMail'] ?? '';
   }
   function InvoiceMail(){
      return $this->fields['InvoiceMail'] ?? '';
   }
   function PdfPreview(){
      return $this->fields['PdfPreview'] ?? 0;
   }
   function DisplayPdfEnd(){
      return $this->fields['DisplayPdfEnd'] ?? 0;
   }
   function MailTo(){
      return $this->fields['MailTo'] ?? 0;
   }
   function CombinedMailMode(){
      return isset($this->fields['CombinedMailMode']) ? (int)$this->fields['CombinedMailMode'] : 0;
   }
   function NoTaskSignMode(){
      return isset($this->fields['NoTaskSignMode']) ? (int)$this->fields['NoTaskSignMode'] : 0;
   }
   /*
    * Défaut à 1, et non à 0 comme les autres réglages neufs.
    *
    * Ce parcours ne s'ouvre QUE lorsqu'un rapport signé existe déjà : joindre
    * ce rapport au bon est ce qu'on attend, laisser le client repartir avec
    * deux moitiés à rapprocher est le cas particulier. Le réglage existe pour
    * ceux qui envoient les deux documents séparément, pas l'inverse.
    */
   function BlOnlyMergeReport(){
      return isset($this->fields['BlOnlyMergeReport']) ? (int)$this->fields['BlOnlyMergeReport'] : 1;
   }
   function AutoAssociateBl(){
      return isset($this->fields['AutoAssociateBl']) ? (int)$this->fields['AutoAssociateBl'] : 1;
   }
   function gabarit(){
      return $this->fields['gabarit'] ?? 0;
   }
   function ConfigModes(){
      return $this->fields['ConfigModes'] ?? 0;
   }
   /*
    * 1 = Sage, 2 = Local. L'ancien 0 (SharePoint, abandonné) se lit comme le
    * mode qui le remplace, au cas où la migration 1.8.4 n'aurait pas tourné.
    */
   function mode(){
      $mode = (int)($this->fields['mode'] ?? 2);
      if ($mode === 0) {
         $mode = ((int)$this->SageOn() === 1) ? 1 : 2;
      }
      return $mode;
   }
   function SageOn(){
      return $this->fields['SageOn'] ?? 0;
   }
   function SageSearch(){
      return $this->fields['SageSearch'] ?? 0;
   }
   function LocalSearch(){
      return $this->fields['LocalSearch'] ?? 0;
   }

   // --- Remote signature getters ---
   function RemoteSignatureOn() {
      return isset($this->fields['RemoteSignatureOn']) ? (int)$this->fields['RemoteSignatureOn'] : 0;
   }
   function RemoteSignatureUsers() {
      $raw = $this->fields['RemoteSignatureUsers'] ?? '[]';
      $arr = json_decode($raw, true);
      return is_array($arr) ? $arr : [];
   }
   // --- Task signature (BL on task add) ---
   function TaskSignatureUsers() {
      $raw = $this->fields['TaskSignatureUsers'] ?? '[]';
      $arr = json_decode($raw, true);
      return is_array($arr) ? array_values(array_map('intval', $arr)) : [];
   }
   function TaskSignatureTriggerStates() {
      $raw = $this->fields['TaskSignatureTriggerStates'] ?? '';
      $arr = json_decode($raw, true);
      if (!is_array($arr) || empty($arr)) {
         // Default: Done
         return [Planning::DONE];
      }
      return array_values(array_map('intval', $arr));
   }
   function PlanningBLSignatureOn() {
      return isset($this->fields['PlanningBLSignatureOn']) ? (int)$this->fields['PlanningBLSignatureOn'] : 0;
   }
   function SageUrlApi(){
      return ($this->fields['SageUrlApi']);
   }

   function SageToken()     { return PluginGestionCrypto::decrypt($this->fields['SageToken']     ?? ''); }
   // return fonction

   function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
   {

      if ($item->getType() == 'Config') {
         return __('<span class="d-flex align-items-center"><i class="fa-solid fa-clipboard-check me-2"></i>Gestion BL</span>', "gestion");
      }
      return '';
   }

   static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
   {

      if ($item->getType() == 'Config') {
         self::showConfigForm();
      }
      return true;
   }

   function decryptData($data) {
      return PluginGestionCrypto::decrypt((string)$data);
   }

   /**
    * Secrets réécrits au format de GLPIKey (clé de GLPI). Une valeur illisible n'est pas touchée : elle est
    * signalée dans le journal du plugin et dans le formulaire, et une clé restaurée pourra encore la lire.
    */
   private static function migrateEncryptedFields(Migration $migration): void
   {
      global $DB;

      $table = self::getTable();
      if (!$DB->tableExists($table)) {
         return;
      }

      $fields = array_values(array_filter(
         ['SageToken'],
         static fn(string $field): bool => $DB->fieldExists($table, $field, false)
      ));
      if ($fields === []) {
         return;
      }

      $row = $DB->request([
         'SELECT' => array_merge(['id'], $fields),
         'FROM'   => $table,
         'WHERE'  => ['id' => 1],
         'LIMIT'  => 1,
      ])->current();
      if (!is_array($row)) {
         return;
      }

      $updates = [];
      foreach ($fields as $field) {
         $raw = (string)($row[$field] ?? '');
         $new = PluginGestionCrypto::upgrade($raw);
         if ($new === null) {
            Toolbox::logInFile('plugin-gestion', "Secret « $field » illisible (clé de chiffrement changée ou perdue) : à ressaisir dans la configuration du plugin.\n");
         } elseif ($new !== $raw) {
            $updates[$field] = $new;
         }
      }

      if ($updates !== []) {
         $DB->update($table, $updates, ['id' => (int)$row['id']]);
         $migration->displayMessage('Secrets du plugin rechiffrés avec la clé de GLPI');
      }
   }
  
   static function install(Migration $migration)
   {
      global $DB;

      $default_charset = DBConnection::getDefaultCharset();
      $default_collation = DBConnection::getDefaultCollation();
      $default_key_sign = DBConnection::getDefaultPrimaryKeySignOption();

      $table = self::getTable();
      $config = new self();

      if (!$DB->tableExists($table)) {

         $migration->displayMessage("Installing $table");

         $query = "CREATE TABLE IF NOT EXISTS $table (
                  `id` int {$default_key_sign} NOT NULL auto_increment,
                  `ZenDocMail` VARCHAR(255) NULL,
                  `InvoiceMail` VARCHAR(255) NULL,
                  `NumberViews` INT(10) NOT NULL DEFAULT '100',
                  `PdfPreview` TINYINT NOT NULL DEFAULT '0',
                  `MailTo` TINYINT NOT NULL DEFAULT '0',
                  `CombinedMailMode` TINYINT NOT NULL DEFAULT '0',
                  `NoTaskSignMode` TINYINT NOT NULL DEFAULT '0',
                  `BlOnlyMergeReport` TINYINT NOT NULL DEFAULT '1',
                  `AutoAssociateBl` TINYINT NOT NULL DEFAULT '1',
                  `PlanningBLSignatureOn` TINYINT NOT NULL DEFAULT '0',
                  `ConfigModes` TINYINT NOT NULL DEFAULT '0',
                  `DisplayPdfEnd` TINYINT NOT NULL DEFAULT '0',
                  `gabarit` INT(10) NOT NULL DEFAULT '0',
                  `SignatureX` FLOAT NOT NULL DEFAULT '36',
                  `SignatureY` FLOAT NOT NULL DEFAULT '44',
                  `SignatureSize` FLOAT NOT NULL DEFAULT '50',
                  `SignataireX` FLOAT NOT NULL DEFAULT '20',
                  `SignataireY` FLOAT NOT NULL DEFAULT '56.5',
                  `DateX` FLOAT NOT NULL DEFAULT '20',
                  `DateY` FLOAT NOT NULL DEFAULT '51.3',
                  `TechX` FLOAT NOT NULL DEFAULT '145',
                  `TechY` FLOAT NOT NULL DEFAULT '37',
                  PRIMARY KEY (`id`)
         ) ENGINE=InnoDB DEFAULT CHARSET={$default_charset} COLLATE={$default_collation} ROW_FORMAT=DYNAMIC;";
         $DB->doQuery($query) or die($DB->error());
         $config->add(['id' => 1,]);

         $query = "CREATE TABLE IF NOT EXISTS glpi_plugin_gestion_configsfolder (
            `id` int {$default_key_sign} NOT NULL auto_increment,
            `folder_name` TEXT NULL,
            `params` TINYINT NOT NULL DEFAULT '8',
            PRIMARY KEY (`id`)
         ) ENGINE=InnoDB DEFAULT CHARSET={$default_charset} COLLATE={$default_collation} ROW_FORMAT=DYNAMIC;";
         $DB->doQuery($query) or die($DB->error());

         $result = $DB->doQuery("SELECT id FROM glpi_notificationtemplates WHERE NAME = 'Gestion Mail PDF' AND comment = 'Created by the plugin gestion'");

         while ($ID = $result->fetch_object()) {
             if (!empty($ID->id)) {
                 // Suppression de la ligne dans glpi_notificationtemplates
                 $deleteTemplateQuery = "DELETE FROM glpi_notificationtemplates WHERE id = {$ID->id}";
                 $DB->doQuery($deleteTemplateQuery);
         
                 // Suppression de la ligne correspondante dans glpi_notificationtemplatetranslations
                 $deleteTranslationQuery = "DELETE FROM glpi_notificationtemplatetranslations WHERE notificationtemplates_id = {$ID->id}";
                 $DB->doQuery($deleteTranslationQuery);
             }
         }
   
         require_once PLUGIN_GESTION_DIR.'/front/MailContent.php';
         $content_html = $ContentHtml;

         // Échapper le contenu HTML
         $content_html_escaped = $DB->escape(str_replace(['&#039;', '&#39;', '&#x27;', '&apos;', '&quot;'], ["'", "'", "'", "'", '"'], $content_html));
   
         // Construire la requête d'insertion
         $insertQuery1 = "INSERT INTO `glpi_notificationtemplates` (`name`, `itemtype`, `date_mod`, `comment`, `css`, `date_creation`) VALUES ('Gestion Mail PDF', 'Ticket', NULL, 'Created by the plugin gestion', '', NULL);";
         // Exécuter la requête
         $DB->doQuery($insertQuery1);
   
         // Construire la requête d'insertion
         $insertQuery2 = "INSERT INTO `glpi_notificationtemplatetranslations` 
            (`notificationtemplates_id`, `language`, `subject`, `content_text`, `content_html`) 
            VALUES (LAST_INSERT_ID(), 'fr_FR', '[GLPI] | Document signé', '', '{$content_html_escaped}')";
         // Exécuter la requête
         $DB->doQuery($insertQuery2);
   
         $ID = $DB->doQuery("SELECT id FROM glpi_notificationtemplates WHERE NAME = 'Gestion Mail PDF' AND comment = 'Created by the plugin gestion'")->fetch_object();
   
         $query= "UPDATE glpi_plugin_gestion_configs SET gabarit = $ID->id WHERE id=1;";
         $DB->doQuery($query) or die($DB->error());
      }
      
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.2.0', '>')){
         include(PLUGIN_GESTION_DIR . "/install/update_120_130.php");
         update120to130(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.3.1', '>')){
         include(PLUGIN_GESTION_DIR . "/install/update_132_next.php");
         update(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.4.3', '>')){
         include(PLUGIN_GESTION_DIR . "/install/update_144_next.php");
         update_144_next(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.4.4', '>')){
         include(PLUGIN_GESTION_DIR . "/install/update_150_remote.php");
         update_150_remote(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.5.0', '>')){
         include(PLUGIN_GESTION_DIR . "/install/update_151_next.php");
         update_151_next(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.5.1', '>')){
         include(PLUGIN_GESTION_DIR . "/install/update_152_next.php");
         update_152_next(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.5.2', '>')){ // NEW 1.5.3
         include(PLUGIN_GESTION_DIR . "/install/update_153_next.php");
         update_153_next(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.5.9', '>')){ // NEW 1.6.0
         include(PLUGIN_GESTION_DIR . "/install/update_160_next.php");
         update_160_next(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.6.2', '>')){ // NEW 1.6.3
         include(PLUGIN_GESTION_DIR . "/install/update_163_next.php");
         update_163_next(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.6.3', '>')){ // NEW 1.6.4
         include(PLUGIN_GESTION_DIR . "/install/update_164_next.php");
         update_164_next(); 
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.6.4', '>')){ // NEW 1.7.0
         include(PLUGIN_GESTION_DIR . "/install/update_170_next.php");
         update_170_next();
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.7.3', '>')){ // NEW 1.7.4
         include(PLUGIN_GESTION_DIR . "/install/update_174_next.php");
         update_174_next();
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.7.4', '>')){ // NEW 1.7.5
         include(PLUGIN_GESTION_DIR . "/install/update_175_next.php");
         update_175_next();
      }
      if($DB->tableExists($table) && version_compare(PLUGIN_GESTION_VERSION, '1.7.6', '>')){ // NEW 1.7.7
         include(PLUGIN_GESTION_DIR . "/install/update_177_next.php");
         update_177_next();
      }

      self::migrateEncryptedFields($migration);
   }

   static function uninstall(Migration $migration)
   {
      global $DB;

      $table = self::getTable();
      if ($DB->TableExists($table)) {
         $migration->displayMessage("Uninstalling $table");
         $migration->dropTable($table);
      }
      $table = 'glpi_plugin_gestion_configsfolder';
      if ($DB->TableExists($table)) {
         $migration->displayMessage("Uninstalling $table");
         $migration->dropTable($table);
      }
      $table = 'glpi_plugin_gestion_remote_sign_requests';
      if ($DB->TableExists($table)) {
         $migration->displayMessage("Uninstalling $table");
         $migration->dropTable($table);
      }
      // glpi_plugin_gestion_signaturedevices : supprimé en migration 1.7.0_alpha1
      // (remplacé par glpi_plugin_gestion_devices — géré dans update_170_alpha1.php)
      // Sécurité : si la table existe encore (migration non jouée), on la supprime ici aussi.
      $table = 'glpi_plugin_gestion_signaturedevices';
      if ($DB->TableExists($table)) {
         $migration->displayMessage("Uninstalling (legacy) $table");
         $migration->dropTable($table);
      }

      // glpi_plugin_gestion_baseitems : supprimé en migration 1.7.0_alpha1
      $table = 'glpi_plugin_gestion_baseitems';
      if ($DB->TableExists($table)) {
         $migration->displayMessage("Uninstalling (legacy) $table");
         $migration->dropTable($table);
      }

      // glpi_plugin_gestion_devices : nouvelle table (1.7.0_alpha1)
      $table = 'glpi_plugin_gestion_devices';
      if ($DB->TableExists($table)) {
         $migration->displayMessage("Uninstalling $table");
         $migration->dropTable($table);
      }
   }
}
