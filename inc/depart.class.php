<?php

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access this file directly");
}

/**
 * Lien avec le plugin Contrôle départ : un PC ne part pas avec le client tant qu'il n'est pas validé.
 *
 * Facultatif. Contrôle départ absent, désactivé ou trop ancien : tout marche comme avant. Actif mais en panne : la
 * signature est refusée et l'erreur est au journal ; désactiver Contrôle départ débloque.
 *
 * Gestion n'appelle que PluginControledepartPasserelle, et ne lit jamais les tables de l'autre plugin. Un « bon » est
 * ici une ligne de glpi_plugin_gestion_surveys, telle qu'elle était AVANT la signature : son PDF d'origine en dépend.
 */
class PluginGestionDepart {

   /** Version minimale de la classe publique de Contrôle départ. */
   private const MINI = 1;

   /** Au-delà, le PDF d'un bon n'est pas lu : le bon compte comme « sans numéro de série lisible ». */
   private const TAILLE_MAX = 8 * 1024 * 1024;

   /** Bons dont le départ est déjà enregistré par cette page. */
   private static array $partis = [];

   /** Le plugin Contrôle départ est-il là, actif et compatible ? */
   static function actif(): bool {
      return Plugin::isPluginActive('controledepart')
         && is_callable(['PluginControledepartPasserelle', 'version'])
         && PluginControledepartPasserelle::version() >= self::MINI;
   }

   private static function panne(\Throwable $e): string {
      \Glpi\Error\ErrorHandler::logCaughtException($e);
      return __('Contrôle départ ne répond pas, prévenir un administrateur.', 'gestion');
   }

   /** Message d'une règle non respectée : écrit pour la personne à l'écran. Autre erreur : au journal. */
   private static function message(\Throwable $e): string {
      return is_a($e, 'PluginControledepartRefus') ? $e->getMessage() : self::panne($e);
   }

   // ---- Bons ---------------------------------------------------------------------------------------------------------

   /** Numéro d'un bon : « BL206743 », ou son nom quand il n'a pas cette forme. */
   static function numero(array $row): string {
      $number = trim((string)($row['bl_number'] ?? ''));
      if ($number === '') {
         $number = pluginGestionBlNumber((string)($row['bl'] ?? ''));
      }
      return $number !== '' ? $number : (string)preg_replace('/\.pdf$/i', '', (string)($row['bl'] ?? ''));
   }

   /** Lignes de ces bons. @return array<int,array<string,mixed>> */
   static function lignes(array $ids): array {
      global $DB;
      $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
      return $ids === [] ? [] : iterator_to_array($DB->request(['FROM' => 'glpi_plugin_gestion_surveys', 'WHERE' => ['id' => $ids], 'ORDER' => 'id']), false);
   }

   /**
    * Texte du PDF d'origine d'un bon, vide s'il n'est pas lisible. Gardé dix minutes : une même signature le demande
    * plusieurs fois, et le bon vient parfois d'un autre serveur.
    *
    * @param bool $attendre faux pour ne pas aller le chercher ailleurs : vide s'il n'est pas déjà sur ce serveur
    */
   static function texte(array $row, bool $attendre = true): string {
      global $GLPI_CACHE;

      $key  = 'gestion_bon_texte_' . (int)($row['id'] ?? 0) . '_' . md5(($row['doc_id'] ?? '') . '|' . ($row['url_bl'] ?? '') . '|' . ($row['bl'] ?? ''));
      $text = $GLPI_CACHE->get($key);
      if (is_string($text)) {
         return $text;
      }
      if (!$attendre && ($row['save'] ?? '') === 'Sage' && pluginGestionLocalSourcePdf((object)$row) === '') {
         return '';
      }
      $text = '';
      $path = '';
      try {
         require_once PLUGIN_GESTION_DIR . '/vendor/autoload.php';
         require_once PLUGIN_GESTION_DIR . '/front/SageApi.php';
         $path = PluginGestionProof::blSource((object)$row);
         if ($path !== '' && filesize($path) <= self::TAILLE_MAX) {
            $text = (new \Smalot\PdfParser\Parser())->parseContent((string)file_get_contents($path))->getText();
         }
      } catch (\Throwable $e) {
         // PDF scanné, protégé ou abîmé : rien d'anormal, son numéro ne sera pas vérifié.
         $text = '';
      }
      if (str_starts_with(basename($path), 'Sage_Temp_esign_')) {
         @unlink($path);
      }
      $GLPI_CACHE->set($key, $text, 600);
      return $text;
   }

   /**
    * Bon qui porte ce numéro, pour un code scanné au départ. Le poste attend la réponse : son texte n'est lu que s'il est
    * déjà sur ce serveur.
    *
    * @return array{numero:string,surveys_id:int,entities_id:int,tickets_id:int,texte:callable():string}|null
    */
   static function parNumero(string $numero): ?array {
      global $DB;
      $numero = trim($numero);
      if ($numero === '') {
         return null;
      }
      // Le code entier est un numéro de bon : « BL12 » ne se cherche pas dans un numéro de série « BL12AB34 ».
      $number = pluginGestionBlNumber($numero);
      $exact  = $number !== '' && strcasecmp($number, (string)preg_replace('/\s+/', '', $numero)) === 0;
      $row    = $DB->request([
         'FROM'  => 'glpi_plugin_gestion_surveys',
         'WHERE' => $exact ? ['bl_number' => $number] : ['bl' => [$numero, $numero . '.pdf']],
         'ORDER' => 'id DESC',
         'LIMIT' => 1,
      ])->current();
      return $row === null ? null : [
         'numero'      => self::numero($row),
         'surveys_id'  => (int)$row['id'],
         'entities_id' => (int)$row['entities_id'],
         'tickets_id'  => (int)$row['tickets_id'],
         'texte'       => static fn(): string => self::texte($row, false),
      ];
   }

   /** Bons que ce compte peut lire, pour la carte de Contrôle départ : elle ne se fie pas à ce que la page envoie. */
   static function pourCarte(array $ids): array {
      return array_diff_key(self::sujet(array_values(array_filter(self::lignes($ids), PluginGestionCri::canAccessBl(...))), 0), ['rapport' => 0, 'atelier' => 0]);
   }

   /** Autres bons à signer de ces tickets : un PC peut partir plus tard, avec le sien. RP le demande aussi. */
   static function autres(array $tickets, array $ids = []): array {
      global $DB;
      $bons = [];
      foreach ($tickets === [] ? [] : $DB->request(['FROM' => 'glpi_plugin_gestion_surveys', 'WHERE' => ['tickets_id' => $tickets, 'signed' => 0], 'ORDER' => 'id', 'LIMIT' => 20]) as $row) {
         if (!in_array((int)$row['id'], $ids, true)) {
            $bons[] = ['numero' => self::numero($row), 'surveys_id' => (int)$row['id'], 'entities_id' => (int)$row['entities_id'],
                       'texte' => static fn(): string => self::texte($row)];
         }
      }
      return $bons;
   }

   /**
    * De quoi parle-t-on : les bons, leurs tickets, et celui du rapport signé avec eux.
    *
    * @param int $aussi autre ticket à regarder, sans rapport : celui que le bon quitte ou rejoint
    */
   private static function sujet(array $rows, int $tickets_id, bool $lire = true, ?bool $atelier = null, int $aussi = 0): array {
      $bons = [];
      foreach ($rows as $row) {
         $bons[] = ['numero' => self::numero($row), 'surveys_id' => (int)$row['id'], 'entities_id' => (int)($row['entities_id'] ?? 0)]
            + ($lire ? ['texte' => static fn(): string => self::texte($row)] : []);
      }
      $tickets = array_values(array_unique(array_filter(array_merge([$tickets_id, $aussi], array_map('intval', array_column($rows, 'tickets_id'))))));
      return [
         'tickets_id' => $tickets,
         'bons'       => $bons,
         'autres'     => $lire ? static fn(): array => self::autres($tickets, array_map('intval', array_column($rows, 'id'))) : [],
         'rapport'    => $tickets_id > 0,
         'atelier'    => $atelier ?? !empty($_POST['cd_atelier']),
      ];
   }

   // ---- Fenêtres -----------------------------------------------------------------------------------------------------

   /** Carte à poser avant le bouton « Signer le PDF ». Vide quand il n'y a rien à montrer. */
   static function carte(array $rows): string {
      $rows = array_values(array_filter($rows, static fn(array $row): bool => (int)$row['signed'] === 0));
      if (!self::actif() || $rows === []) {
         return '';
      }
      try {
         return PluginControledepartPasserelle::carte((int)$rows[0]['tickets_id'], 'bon', ['bons' => self::sujet($rows, 0, false)['bons']]);
      } catch (\Throwable $e) {
         return '<div class="form-card"><div class="form-label">' . __s('Contrôle départ', 'gestion') . '</div><div class="form-content" role="alert">'
            . '<i class="ti ti-alert-circle" aria-hidden="true"></i> ' . htmlescape(self::message($e)) . '</div></div>';
      }
   }

   /** Rapport et bons dans la même fenêtre : la carte est celle de RP, qui lit ici les bons à montrer. Vide : fini. */
   static function annoncerBons(array $rows): void {
      $GLOBALS['PLUGIN_CONTROLEDEPART_BONS'] = self::sujet($rows, 0, false)['bons'];
   }

   /**
    * Ce qui empêche un bon de partir, sans rien enregistrer. Vide : rien.
    *
    * @param bool  $lire    faux pour une simple liste : le PDF n'est pas ouvert, seule la comparaison déjà faite compte
    * @param ?bool $demande demande de signature lue plus tard : venait-elle d'un compte de l'atelier ? null : la personne connectée
    */
   static function blocage(array $rows, int $tickets_id = 0, bool $lire = true, ?bool $atelier = null, ?bool $demande = null): string {
      if (!self::actif()) {
         return '';
      }
      try {
         $decision = PluginControledepartPasserelle::peutPartir(self::sujet($rows, $tickets_id, $lire, $atelier) + ['par_atelier' => $demande]);
         return $decision['autorise'] ? '' : $decision['message'];
      } catch (\Throwable $e) {
         return self::message($e);
      }
   }

   // ---- Avant une signature --------------------------------------------------------------------------------------------

   /**
    * Contrôle d'un envoi, avant tout enregistrement : arrête la page si un PC n'est pas validé. Tout passe, ou rien n'est
    * écrit.
    *
    * Une signature déjà recueillie n'est jamais refusée, elle serait perdue : prise hors ligne puis renvoyée, donnée à
    * distance, ou sur la tablette. Le départ est alors enregistré comme « non contrôlé », avec une alerte. Une demande de
    * signature à distance n'a encore rien recueilli : elle est contrôlée, même renvoyée par la file d'attente.
    *
    * @param array $rows       bons à signer
    * @param int   $tickets_id ticket du rapport signé avec eux, 0 pour des bons seuls
    * @return int[] demande à distance de plusieurs bons seuls : ceux à laisser de côté, les autres partent
    */
   static function controlerEnvoi(array $rows, int $tickets_id = 0): array {
      if (!self::actif() || isset($GLOBALS['PLUGIN_ESIGN_CONTEXT'])) {
         return [];
      }
      $remote = PluginGestionProof::remoteAsked();
      if (!$remote && (!empty($_POST['sign_replayed'])
          || self::signeeSurTablette($tickets_id ?: (int)($rows[0]['tickets_id'] ?? 0), array_column($rows, 'id'), $tickets_id > 0))) {
         return [];
      }
      $left = [];
      if ($remote && $tickets_id === 0 && count($rows) > 1) {
         $messages = [];
         foreach ($rows as $row) {
            $decision = self::avantSignature([$row], 0, true);
            if (!$decision['autorise']) {
               $left[]     = (int)$row['id'];
               $messages[] = sprintf(__('Bon %1$s laissé de côté. %2$s', 'gestion'), self::numero($row), $decision['message']);
            } elseif ($decision['avertissement']) {
               Session::addMessageAfterRedirect(htmlescape($decision['message']), true, WARNING);
            }
         }
         if (count($left) === count($rows)) {
            self::refuser(implode(' ', $messages));
         }
         foreach ($messages as $message) {
            Session::addMessageAfterRedirect(htmlescape($message), true, WARNING);
         }
         return $left;
      }
      $decision = self::avantSignature($rows, $tickets_id, $remote);
      if (!$decision['autorise']) {
         self::refuser($decision['message']);
      }
      if ($remote && $decision['avertissement']) {
         Session::addMessageAfterRedirect(htmlescape($decision['message']), true, WARNING);
      }
      return [];
   }

   /**
    * @param int $aussi ticket que le même envoi donne au bon
    * @return array{autorise:bool,avertissement:bool,message:string} le message nomme le bon arrêté quand il y en a plusieurs
    */
   static function avantSignature(array $rows, int $tickets_id = 0, bool $remote = false, ?bool $atelier = null, int $aussi = 0): array {
      if (!self::actif()) {
         return ['autorise' => true, 'avertissement' => false, 'message' => ''];
      }
      try {
         $names    = implode(', ', array_map(self::numero(...), $rows));
         $decision = PluginControledepartPasserelle::avantSignature(self::sujet($rows, $tickets_id, true, $atelier, $aussi), match (true) {
            $rows === [] => sprintf(__('Signature du rapport d\'intervention, ticket %d', 'gestion'), $tickets_id),
            $remote      => sprintf(__('Demande de signature à distance, bon %s', 'gestion'), $names),
            default      => sprintf(__('Signature du bon %s', 'gestion'), $names),
         });
         // Même raison pour tous : elle se dit une fois.
         if (!$decision['autorise'] && count($rows) > 1 && $decision['bons'] !== [] && (count($decision['bons']) < count($rows) || count(array_unique($decision['bons'])) > 1)) {
            $decision['message'] = implode(' ', array_map(
               static fn($number, string $why): string => sprintf(__('Bon %1$s : %2$s', 'gestion'), $number, $why),
               array_keys($decision['bons']),
               $decision['bons']
            ));
         }
         return $decision;
      } catch (\Throwable $e) {
         return ['autorise' => false, 'avertissement' => false, 'message' => self::message($e)];
      }
   }

   /**
    * Refuse un envoi. Rien n'a été enregistré.
    *
    * La file d'attente du navigateur rejoue tout ce qui n'est pas un 401 ou un 403 : le refus est donc un 403, avec le
    * message. Un envoi ordinaire du navigateur revient au ticket avec le message.
    */
   static function refuser(string $message): never {
      $fetch = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== ''
         || trim((string)($_POST['sign_uid'] ?? '')) !== ''
         || !in_array($_SERVER['HTTP_SEC_FETCH_MODE'] ?? 'navigate', ['navigate', ''], true);
      if ($fetch) {
         http_response_code(403);
         header('Content-Type: application/json; charset=UTF-8');
         echo json_encode(['ok' => false, 'error' => 'controle_depart', 'message' => $message], JSON_UNESCAPED_UNICODE);
         exit;
      }
      Session::addMessageAfterRedirect(htmlescape($message), false, ERROR);
      Html::back();
      exit;
   }

   /**
    * Ce que la fenêtre fait signer sur la tablette. Une fiche de prise en charge se signe au dépôt et un rapport hotline ne
    * touche aucun PC : ils ne sont pas concernés.
    *
    * @return array{type:string,bons:?int[],atelier:bool,demande:bool}|null null : pas une remise. `bons` à null : page ouverte avant cette
    *         version, qui ne les nomme pas
    */
   private static function demandeTablette(?string $parametres): ?array {
      $params = (array)json_decode((string)$parametres, true);
      $type   = (string)($params['report_type'] ?? '');
      if (in_array($type, ['form_client', 'rapport_hotline'], true)) {
         return null;
      }
      return [
         'type'    => $type,
         'bons'    => is_array($params['bl_ids'] ?? null) ? array_values(array_filter(array_map('intval', array_filter($params['bl_ids'], 'is_scalar')))) : null,
         'atelier' => !empty($params['cd_atelier']),
         'demande' => !empty($params['cd_par_atelier']),
      ];
   }

   /**
    * Demande de signature sur la tablette : ce qui l'empêche, ou vide. Relue ensuite avec le compte de la tablette : seul celui
    * qui a demandé compte.
    *
    * @param bool $noter vrai quand la demande se crée : le refus laisse une trace
    */
   static function refusTablette(int $tickets_id, ?string $parametres, bool $noter): string {
      $asked = self::demandeTablette($parametres);
      if (!self::actif() || $asked === null) {
         return '';
      }
      // Bons pas nommés : tous ceux du ticket qui restent à signer, plutôt que de les laisser passer.
      $ids    = $asked['bons'] ?? array_column(self::autres([$tickets_id]), 'surveys_id');
      $rows   = array_values(array_filter(self::lignes($ids), static fn(array $row): bool => (int)$row['tickets_id'] === $tickets_id && (int)$row['signed'] === 0));
      $ticket = $rows === [] || $asked['bons'] === null || $asked['type'] === 'rapport' ? $tickets_id : 0;
      if (!$noter) {
         return self::blocage($rows, $ticket, true, $asked['atelier'], $asked['demande']);
      }
      $decision = self::avantSignature($rows, $ticket, false, $asked['atelier']);
      return $decision['autorise'] ? '' : $decision['message'];
   }

   /**
    * Le client vient-il de signer ces documents sur la tablette, à la demande de cette session ? Lu sur le serveur : le
    * navigateur n'envoie rien qui le dise. Une signature ne sert qu'une fois.
    *
    * @param int[] $bons    bons envoyés
    * @param bool  $rapport le rapport d'intervention est envoyé aussi
    */
   static function signeeSurTablette(int $tickets_id, array $bons = [], bool $rapport = false): bool {
      global $DB;
      $request = $tickets_id > 0 ? PluginGestionRemoteSign::rememberedRequest($tickets_id) : 0;
      $row     = $request === 0 || PluginGestionRemoteSign::isUsed($request) ? null : $DB->request([
         'SELECT' => 'parameters',
         'FROM'   => 'glpi_plugin_gestion_remote_sign_requests',
         'WHERE'  => [
            'id'         => $request,
            'tickets_id' => $tickets_id,
            'status'     => 'done',
            // Une heure : le temps d'envoyer ce qui vient d'être signé.
            new \Glpi\DBAL\QueryExpression($DB->quoteName('date_mod') . ' > NOW() - INTERVAL 1 HOUR'),
         ],
      ])->current();
      $asked = $row === null ? null : self::demandeTablette($row['parameters']);
      return $asked !== null
         && ($asked['bons'] === null || (array_diff(array_map('intval', $bons), $asked['bons']) === [] && (!$rapport || $asked['type'] === 'rapport')));
   }

   /** Demande de signature : le serveur y note si elle vient d'un compte de l'atelier, quoi que dise le navigateur. */
   static function marquer(array $demande): array {
      unset($demande['cd_par_atelier']);
      return self::actif() && is_callable(['PluginControledepartPasserelle', 'compteAtelier']) && PluginControledepartPasserelle::compteAtelier()
         ? $demande + ['cd_par_atelier' => 1] : $demande;
   }

   /** Demande de signature à distance dont un PC n'est pas encore validé : la page du client attend. */
   static function demandeBloquee(array $request): bool {
      if (!self::actif()) {
         return false;
      }
      $payload = (array)json_decode((string)($request['payload'] ?? ''), true);
      $ids     = is_array($payload['bl_ids'] ?? null) ? $payload['bl_ids'] : [$payload['id_document'] ?? 0];
      $rows    = array_filter(self::lignes(array_filter($ids, 'is_scalar')), static fn(array $row): bool => (int)$row['signed'] === 0);
      $report  = (string)($request['kind'] ?? '') === 'combined' && empty($payload['bl_only']);
      return ($rows !== [] || $report)
         && self::blocage(array_values($rows), $report ? (int)$request['tickets_id'] : 0, true, !empty($payload['cd_atelier']), !empty($payload['cd_par_atelier'])) !== '';
   }

   // ---- Après une signature --------------------------------------------------------------------------------------------

   /**
    * Bons signés : leurs PC sont partis. Ne lève jamais d'erreur, la signature existe déjà. Un bon qui n'est pas marqué
    * signé en base est ignoré, et un bon déjà traité par cette page n'est pas repris.
    *
    * @param array $rows     bons, tels qu'ils étaient avant la signature
    * @param array $contexte mode, transporteur, colis, instant, evenement_id : ce que l'envoi ne dit pas lui-même
    */
   static function enregistrerSortie(array $rows, int $tickets_id = 0, array $contexte = [], int $aussi = 0): void {
      if (!self::actif()) {
         return;
      }
      try {
         $signed = array_column(array_filter(self::lignes(array_column($rows, 'id')), static fn(array $row): bool => (int)$row['signed'] === 1), 'id');
         $rows   = array_values(array_filter($rows, static fn(array $row): bool => in_array((int)$row['id'], array_map('intval', $signed), true)
            && !isset(self::$partis[(int)$row['id']])));
         if ($rows === []) {
            return;
         }
         foreach ($rows as $row) {
            self::$partis[(int)$row['id']] = true;
         }
         $remote = isset($GLOBALS['PLUGIN_ESIGN_CONTEXT']);
         $replay = !$remote && !empty($_POST['sign_replayed']);
         $names  = implode(', ', array_map(self::numero(...), $rows));
         $signer = trim((string)($_POST['name'] ?? ''));
         $mode   = $contexte['mode'] ?? ($remote ? 'distance' : ($replay ? 'hors_ligne' : 'signature'));
         $result = PluginControledepartPasserelle::enregistrerSortie(self::sujet($rows, $tickets_id, true, null, $aussi), $contexte + [
            'source'       => 'gestion',
            'mode'         => $mode,
            'instant'      => (int)strtotime((string)($_POST['sign_captured_at'] ?? '')),
            'evenement_id' => (string)($_POST['sign_uid'] ?? ''),
            'detail'       => sprintf(match ($mode) {
               'distance'     => __('Bon %s signé à distance', 'gestion'),
               'hors_ligne'   => __('Bon %s signé hors ligne, reçu plus tard', 'gestion'),
               'transporteur' => __('Bon %s remis au transporteur', 'gestion'),
               'manuel'       => __('Bon %s marqué « Signé » à la main', 'gestion'),
               default        => __('Bon %s signé', 'gestion'),
            }, $names) . ($signer !== '' && in_array($mode, ['signature', 'distance', 'hors_ligne'], true) ? sprintf(__(', par %s', 'gestion'), $signer) : ''),
         ]);
         foreach (array_unique(array_map('intval', array_column($rows, 'tickets_id'))) as $id) {
            PluginGestionRemoteSign::useRequest($id);
         }
         if ($result['non_autorises'] !== []) {
            Session::addMessageAfterRedirect(htmlescape(__('Contrôle départ : ce PC est parti sans être validé. Les responsables sont prévenus.', 'gestion')), false, WARNING);
         } elseif (!empty($result['plus_tard'])) {
            Session::addMessageAfterRedirect(htmlescape(__('Contrôle départ est occupé : le départ du PC sera enregistré dans quelques minutes. Rien à refaire.', 'gestion')), false, INFO);
         }
      } catch (\Throwable $e) {
         self::panne($e);
         Session::addMessageAfterRedirect(htmlescape(__('Départ non enregistré dans Contrôle départ. Prévenir un responsable : il le notera sur la fiche du PC.', 'gestion')), false, WARNING);
      }
   }

   /** Bon déjà signé, ajouté ou rattaché après coup : jamais bloqué, mais un PC non validé laisse une trace et une alerte. */
   static function archiver(array $rows): void {
      $rows = array_values(array_filter($rows, static fn(array $row): bool => (int)$row['signed'] === 1));
      if (!self::actif() || $rows === []) {
         return;
      }
      try {
         PluginControledepartPasserelle::archiver(self::sujet($rows, 0),
            sprintf(__('Bon %s ajouté déjà signé', 'gestion'), implode(', ', array_map(self::numero(...), $rows))));
      } catch (\Throwable $e) {
         self::panne($e);
      }
   }
}
