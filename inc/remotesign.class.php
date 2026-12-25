<?php

/**
 * Signature déportée sur tablette (application APPAPPLETAB) : contrôles communs, depuis la 1.8.9.
 *
 * Poste (`ajax/create_remote_signature.php`, `ajax/request_poll.php`) : l'utilisateur doit être dans « Utilisateurs
 * GLPI autorisés à déclencher » (`RemoteSignatureUsers`, signature déportée allumée), comme pour voir la carte
 * « Signature déportée » de la fenêtre de signature (Gestion ou RP), et pouvoir lire le ticket. Le poste ne relit
 * que les demandes créées par sa propre session : jamais une signature directe de la tablette
 * (`device_direct_sign`), ni la demande d'une autre session ou d'une autre tablette.
 *
 * Tablette (`public/api/device_*.php`) : le compte de l'application doit avoir « Documents à signer → Signer »
 * (`plugin_gestion_sign` CREATE), comme pour `bl_sign`. Il ne reçoit et ne répond qu'aux demandes des tickets qu'il
 * peut lire (`Ticket::can(READ)`, sans repli sur l'entité : il lui faut le droit GLPI « Voir tous les tickets »).
 *
 * Chaque refus est noté dans plugin-gestion.log (WARN, contexte `remote-sign`), valeurs envoyées neutralisées.
 * Aucune dépendance au plugin RP : sa carte appelle les mêmes pages du poste, avec le même contrôle.
 *
 * Interrupteurs (1.8.9) : module « Bons de livraison » coupé, pages du poste et device_* refusés (403
 * `module_disabled`) ; signature déportée coupée (RemoteSignatureOn), pages du poste et device_poll_v2,
 * device_submit_v2, device_refuse_v2, device_direct_sign refusés (503 `remote_signature_disabled`), mais pas
 * device_checkin (enregistrement des tablettes) ni device_send_invoice (envoi d'un scan par mail, réglage à part).
 */
final class PluginGestionRemoteSign
{
   /** Clé de session : demandes créées par cette session, request_id => ['t' => ticket, 's' => tablette, 'at' => heure]. */
   private const SESSION_KEY  = 'plugin_gestion_remote_sign';
   /** Une demande n'est attendue que 8 minutes par le poste : 12 heures de mémoire suffisent largement. */
   private const KEEP_SECONDS = 43200;
   private const KEEP_MAX     = 50;
   /** Taille des colonnes `glpi_plugin_gestion_devices.serial` et `..._remote_sign_requests.device_serial`. */
   public const SERIAL_MAX    = 190;
   /** Taille des colonnes `signer_name` et `signer_email` de `glpi_plugin_gestion_remote_sign_requests`. */
   public const SIGNER_MAX    = 191;

   private const MESSAGES = [
      'remote_not_authorized' => 'Utilisateur non autorisé à déclencher une signature sur tablette (réglage « Utilisateurs GLPI autorisés à déclencher »)',
      'ticket_access_denied'  => 'Ticket introuvable ou non accessible',
      'missing_sign_right'    => 'Droit « Documents à signer → Signer » requis pour le compte de la tablette',
      'invalid_serial'        => 'Numéro de série de tablette invalide (1 à 190 caractères, sans caractère de contrôle)',
      'invalid_reference'     => 'Référence invalide',
      'bl_access_denied'      => 'Bon non accessible pour ce compte',
   ];

   /**
    * Signature déportée allumée et utilisateur dans « Utilisateurs GLPI autorisés à déclencher » : règle
    * d'autorisation des pages du poste et de la carte « Signature déportée » de la fenêtre de signature (Gestion, et
    * RP 3.3.8 et plus). Ce n'est pas la seule condition d'affichage de la carte : celle de Gestion demande en plus au
    * moins une tablette active, celle de RP que Gestion soit utilisable (actif, module « Bons de livraison » allumé).
    * La liste est lue par PluginGestionConfig::userInList() (comme celle du comptoir).
    */
   public static function canTrigger(?int $users_id = null): bool {
      $config = PluginGestionConfig::getInstance();
      if ((int)($config->fields['RemoteSignatureOn'] ?? 0) !== 1) {
         return false;
      }
      return PluginGestionConfig::userInList((string)($config->fields['RemoteSignatureUsers'] ?? ''), $users_id);
   }

   /** Ticket existant et lisible par la session (utilisateur du poste ou compte de la tablette). */
   public static function canReadTicket(int $tickets_id): bool {
      return $tickets_id > 0 && (new Ticket())->can($tickets_id, READ);
   }

   /** Retient une demande créée (ou reprise) par cette session : request_poll.php ne relira qu'elle. */
   public static function rememberRequest(int $request_id, int $tickets_id, string $serial): void {
      if ($request_id <= 0) {
         return;
      }
      $mem = self::memory();
      unset($mem[$request_id]); // remise en fin de liste : la plus récente gagne
      $mem[$request_id] = ['t' => $tickets_id, 's' => $serial, 'at' => time()];
      if (count($mem) > self::KEEP_MAX) {
         $mem = array_slice($mem, -self::KEEP_MAX, null, true);
      }
      $_SESSION[self::SESSION_KEY] = $mem;
   }

   /**
    * Demande de cette session pour ce ticket (et cette tablette si elle est donnée) : la dernière créée ou reprise,
    * ou celle désignée par `$request_id` si elle en fait partie. 0 si aucune.
    */
   public static function rememberedRequest(int $tickets_id, string $serial = '', int $request_id = 0): int {
      $found = 0;
      foreach (self::memory() as $rid => $entry) {
         if ($entry['t'] !== $tickets_id || ($serial !== '' && $entry['s'] !== $serial)) {
            continue;
         }
         if ($request_id > 0) {
            if ($rid === $request_id) {
               return $rid;
            }
            continue;
         }
         $found = $rid;
      }
      return $found;
   }

   /** Mémoire de la session, sans les entrées périmées ou mal formées. */
   private static function memory(): array {
      $raw = $_SESSION[self::SESSION_KEY] ?? [];
      $out = [];
      if (!is_array($raw)) {
         return $out;
      }
      $limit = time() - self::KEEP_SECONDS;
      foreach ($raw as $rid => $entry) {
         if (is_int($rid) && is_array($entry) && is_int($entry['t'] ?? null) && is_string($entry['s'] ?? null)
             && is_int($entry['at'] ?? null) && $entry['at'] >= $limit) {
            $out[$rid] = $entry;
         }
      }
      return $out;
   }

   /** Signature reçue et enregistrée avec son document : elle ne vaut pas pour le suivant. */
   public static function useRequest(int $tickets_id): void {
      $mem = self::memory();
      foreach ($mem as $rid => $entry) {
         if ($entry['t'] === $tickets_id) {
            $mem[$rid]['u'] = true;
         }
      }
      if ($mem !== []) {
         $_SESSION[self::SESSION_KEY] = $mem;
      }
   }

   public static function isUsed(int $request_id): bool {
      return !empty(self::memory()[$request_id]['u']);
   }

   /** Numéro de série d'une tablette : 1 à 190 caractères (taille des colonnes), UTF-8 valide, sans caractère de contrôle. */
   public static function validSerial(string $serial): bool {
      return $serial !== ''
         && mb_check_encoding($serial, 'UTF-8')
         && mb_strlen($serial, 'UTF-8') <= self::SERIAL_MAX
         && !preg_match('/[\x00-\x1F\x7F]/', $serial);
   }

   /** Texte d'un paramètre (premier nom présent) : un paramètre envoyé en tableau ou en objet vaut vide. */
   public static function str(array $input, string ...$keys): string {
      foreach ($keys as $key) {
         if (!array_key_exists($key, $input) || $input[$key] === null) {
            continue;
         }
         return is_scalar($input[$key]) ? trim((string)$input[$key]) : '';
      }
      return '';
   }

   /** Entier positif d'un paramètre (premier nom présent) : autre chose qu'un nombre entier vaut 0. */
   public static function int(array $input, string ...$keys): int {
      foreach ($keys as $key) {
         if (!array_key_exists($key, $input) || $input[$key] === null) {
            continue;
         }
         $value = $input[$key];
         if (is_int($value)) {
            return max(0, $value);
         }
         if (is_string($value) && preg_match('/^\s*\d{1,10}\s*$/', $value)) {
            return (int)$value;
         }
         return 0;
      }
      return 0;
   }

   /**
    * Nom ou adresse du signataire envoyé par la tablette, à la taille des colonnes (191 caractères), UTF-8 réparé : un
    * nom trop long est coupé, une adresse trop longue est vidée (coupée, elle serait fausse). Avant : erreur 500 et
    * requête complète, signature comprise, dans php-errors.log.
    */
   public static function signerText(string $value, bool $isEmail = false): string {
      $value = mb_scrub($value, 'UTF-8');
      if (mb_strlen($value, 'UTF-8') <= self::SIGNER_MAX) {
         return $value;
      }
      return $isEmail ? '' : rtrim(mb_substr($value, 0, self::SIGNER_MAX, 'UTF-8'));
   }

   /** Valeur reçue, pour le journal : UTF-8 réparé, 200 caractères au plus, caractères de contrôle remplacés par « ? ». */
   public static function neutral(string $value): string {
      $value = mb_substr(mb_scrub($value, 'UTF-8'), 0, 200, 'UTF-8');
      return (string)preg_replace('/[\x00-\x1F\x7F]/', '?', $value);
   }

   /**
    * Refus : ligne WARN dans plugin-gestion.log (point d'entrée, code, détail neutralisé, n° de l'utilisateur ou du
    * compte de la tablette), et réponse JSON habituelle {ok: false, error, message}, à envoyer par l'appelant.
    */
   public static function refuse(string $where, string $error, string $detail): array {
      if (class_exists('PluginGestionLogger')) {
         PluginGestionLogger::warning('remote-sign', sprintf('%s : refus %s (%s), utilisateur #%d.',
            $where, $error, self::neutral($detail), (int)Session::getLoginUserID()));
      }
      return ['ok' => false, 'error' => $error, 'message' => self::MESSAGES[$error] ?? $error];
   }

   /**
    * Compte de l'application tablette (session ouverte par le jeton) : « Documents à signer → Signer » exigé sur tous
    * les points d'entrée `device_*`, comme pour `bl_sign`. null si accordé, sinon la réponse de refus (403).
    */
   public static function deviceAccountDenied(string $where): ?array {
      if (Session::haveRight('plugin_gestion_sign', CREATE)) {
         return null;
      }
      return self::refuse($where, 'missing_sign_right', 'compte sans « Documents à signer → Signer »');
   }

   /**
    * Demande en attente pour cette tablette, mais d'un ticket que son compte ne peut pas lire : elle ne lui est pas
    * transmise. Notée une seule fois par demande et par compte (la tablette interroge toutes les quelques secondes).
    */
   public static function noteHiddenRequest(int $request_id, int $tickets_id, string $serial): void {
      $uid  = (int)Session::getLoginUserID();
      $dir  = rtrim((string)(defined('GLPI_TMP_DIR') ? GLPI_TMP_DIR : sys_get_temp_dir()), '/\\');
      $flag = $dir . '/gestion_remote_hidden_' . $request_id . '_' . $uid . '.flag';
      if (is_file($flag)) {
         return;
      }
      @touch($flag);
      // Ménage : marqueurs de plus de deux jours (les demandes sont effacées au bout d'un jour).
      foreach (glob($dir . '/gestion_remote_hidden_*.flag') ?: [] as $old) {
         if ((int)@filemtime($old) < time() - 172800) {
            @unlink($old);
         }
      }
      if (class_exists('PluginGestionLogger')) {
         PluginGestionLogger::warning('remote-sign', sprintf(
            'device_poll_v2 : demande #%d (ticket #%d) non transmise à la tablette %s, ticket non lisible par le compte #%d.',
            $request_id, $tickets_id, self::neutral($serial), $uid));
      }
   }
}
