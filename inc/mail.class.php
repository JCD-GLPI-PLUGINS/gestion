<?php
/**
 * PluginGestionMail — envoi des mails du plugin (PDF signés, ZenDoc, facture scannée, renvoi d'un bon).
 *
 * Sans pièce jointe, le mail passe par la file d'attente de GLPI (PluginGestionMailqueue) ; avec pièce jointe, il part
 * en direct. Les modèles GLPI de ces mails sont décrits par mailDefs() ; leur présentation est celle de
 * PluginGestionMailtemplate. Les envois vers ZenDoc et le mail du règlement comptoir gardent leur texte propre.
 */

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

class PluginGestionMail
{
    /** Modèles GLPI du plugin : clé => nom et colonne de la configuration. Retrouvés par leur nom et ce commentaire. */
    private const MAIL_TEMPLATES = [
        'document' => ['Gestion Mail PDF', 'gabarit'],
        'invoice'  => ['Facture scannée depuis la tablette', 'gabarit_invoice'],
    ];
    private const MAIL_COMMENT = 'Created by the plugin gestion';

    /**
     * Modèles de mails, tels que le plugin les livre. `id` : celui de la configuration s'il vient du plugin, sinon le
     * premier créé par le plugin (0 : aucun).
     *
     * @return array<string,array>
     */
    public static function mailDefs(): array
    {
        $document = PluginGestionMailtemplate::frame(
            'Document signé',
            PluginGestionMailtemplate::p('Bonjour,')
            . PluginGestionMailtemplate::p('Voici votre document signé, en pièce jointe.')
            . PluginGestionMailtemplate::rows([['Document', '##gestion.document##']])
            . PluginGestionMailtemplate::p('Nous restons à votre disposition.')
            . PluginGestionMailtemplate::p('Cordialement,')
        );
        $invoice = PluginGestionMailtemplate::frame(
            'Facture scannée',
            PluginGestionMailtemplate::p('Bonjour,')
            . PluginGestionMailtemplate::p('Voici la facture scannée depuis la tablette, en pièce jointe.')
            . PluginGestionMailtemplate::rows([['Fichier', '##facture.fichier##'], ['Date', '##facture.date##']])
            . PluginGestionMailtemplate::p('Cordialement,')
        );
        $defs = [
            'document' => ['subject' => '[GLPI] | Document signé', 'html' => $document, 'previous' => [
                'ed5a159866cf5181ef1ec49807901267c67a7e59', // jusqu'à la 1.8.10
            ]],
            'invoice'  => ['subject' => 'Facture scannée', 'html' => $invoice, 'previous' => []],
        ];
        $config = PluginGestionConfig::getInstance();
        foreach ($defs as $key => &$def) {
            [$name, $field] = self::MAIL_TEMPLATES[$key];
            $current = (int) ($config->fields[$field] ?? 0);
            $ids     = self::mailTemplateIds($name, $current);
            $def += [
                'id'    => in_array($current, $ids, true) ? $current : ($ids[0] ?? 0),
                'label' => $name,
                'text'  => PluginGestionMailtemplate::text($def['html']),
            ];
        }
        unset($def);
        return $defs;
    }

    /** Tous les modèles de mails réglables depuis Gestion, ceux de la signature à distance compris. */
    public static function allMailDefs(): array
    {
        return self::mailDefs() + (method_exists('PluginGestionProof', 'mailDefs') ? PluginGestionProof::mailDefs() : []);
    }

    /** Modèles de ce nom créés par le plugin, y compris celui de la configuration s'il a été renommé. @return int[] */
    private static function mailTemplateIds(string $name, int $current): array
    {
        global $DB;
        $ids = [];
        foreach ($DB->request([
            'SELECT' => ['id', 'name'],
            'FROM'   => 'glpi_notificationtemplates',
            'WHERE'  => ['comment' => self::MAIL_COMMENT],
            'ORDER'  => 'id ASC',
        ]) as $row) {
            $id = (int) $row['id'];
            if ((string) $row['name'] === $name || ($id === $current && !in_array((string) $row['name'], array_column(self::MAIL_TEMPLATES, 0), true))) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * Installation et mise à jour : crée les modèles qui manquent, met au texte actuel ceux qui n'ont jamais été
     * modifiés, et les choisit dans la configuration. Rejouable : un choix déjà fait est gardé.
     *
     * @param bool $new_invoice colonne `gabarit_invoice` créée à l'instant (sinon, vide = choix de l'administrateur)
     */
    public static function installMailTemplates(bool $new_invoice = false): void
    {
        global $DB;

        $table  = 'glpi_plugin_gestion_configs';
        $config = $DB->request(['FROM' => $table, 'WHERE' => ['id' => 1]])->current() ?: [];
        foreach (self::mailDefs() as $key => $def) {
            [$name, $field] = self::MAIL_TEMPLATES[$key];
            $current = (int) ($config[$field] ?? 0);
            $ids     = self::mailTemplateIds($name, $current);
            if ($ids === []) {
                $id  = PluginGestionMailtemplate::create($name, 'Ticket', self::MAIL_COMMENT, $def);
                $ids = $id > 0 ? [$id] : [];
            }
            PluginGestionMailtemplate::upgrade(array_map(static fn(int $id): array => ['id' => $id] + $def, $ids));

            $choose = $current > 0
                ? countElementsInTable('glpi_notificationtemplates', ['id' => $current]) === 0
                : ($key !== 'invoice' || $new_invoice);
            if ($ids !== [] && $choose) {
                $DB->update($table, [$field => $ids[0]], ['id' => 1]);
            }
        }
    }

    /** « Bon de livraison BL1 » ou « Bons de livraison BL1, BL2 » : valeur de ##gestion.document##. */
    public static function documentLabel(array $names): string
    {
        $names = array_filter(array_map(static fn($name): string => trim((string) preg_replace('/\.pdf$/i', '', (string) $name)), $names), 'strlen');
        return trim((count($names) > 1 ? 'Bons de livraison ' : 'Bon de livraison ') . implode(', ', $names));
    }

    /**
     * @param string $model  modèle du plugin (clé de mailDefs()) dont le texte sert si le modèle GLPI est absent ou vide
     * @param array  $values valeurs de ses balises : '##…##' => texte simple, échappé dans le HTML
     */
    public function MailSend($EMAIL, $gabarit_id, $outputPath = NULL, $message = NULL, $id_survey = NULL, $tracker = NULL, $url = NULL, $fileName = NULL, $SubjectMail = NULL, $BodyMail = NULL, string $model = 'document', array $values = []) {
        global $DB, $CFG_GLPI;

    // --- Parsing + validation des emails en base --- #GLPI11#
    if (!function_exists('parse_emails')) {
        function parse_emails($emails): array {
            // $emails peut être une chaîne "a@x, b@y; c@z" ou un array
            $items = is_array($emails)
                ? $emails
                : preg_split('/[,\s;]+/u', (string)$emails, -1, PREG_SPLIT_NO_EMPTY);

            $valid = [];
            foreach ($items as $e) {
                $e = trim((string)$e);
                if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) {
                    $valid[strtolower($e)] = $e; // dédoublonnage case-insensitive
                }
            }
            return array_values($valid);
        }
    }

    // On nettoie et valide la liste
    $EMAILS = parse_emails($EMAIL /* <- ta colonne BDD telle quelle */);
    if (!$EMAILS) {
        if (class_exists('PluginGestionLogger')) {
            $raw = is_array($EMAIL) ? implode(',', $EMAIL) : (string)$EMAIL;
            PluginGestionLogger::warning('mail', 'Aucune adresse email valide dans "' . $raw . '"');
        }
        throw new InvalidArgumentException("Aucune adresse email valide trouvée.");
    }

    // Premier mail = TO, les suivants = CC
    $to = array_shift($EMAILS); // retire le premier et le retourne
    $cc = $EMAILS;              // reste du tableau (possiblement vide)

        // Mail d'un modèle ; sinon texte construit à l'envoi (ZenDoc, règlement comptoir), envoyé tel quel.
        $fromTemplate = (int)$gabarit_id > 0 || $SubjectMail == NULL || $BodyMail == NULL;

        // --- Balises : valeurs échappées dans le HTML, en texte simple dans le sujet et la version texte ---
        $values += [
            '##gestion.document##' => self::documentLabel([]),
            '##gestion.id##'       => (string)$id_survey,
            '##gestion.tracker##'  => (string)$tracker,
        ];
        $link        = $url && $fileName ? '<a href="' . htmlspecialchars((string)$url, ENT_QUOTES) . '">' . htmlspecialchars((string)$fileName, ENT_QUOTES) . '</a>' : '';
        $BalisesHtml = [['Balise' => '##gestion.url##', 'Value' => $link]];
        $BalisesText = [['Balise' => '##gestion.url##', 'Value' => PluginGestionMailtemplate::text($link)]];
        foreach ($values as $tag => $value) {
            $BalisesHtml[] = ['Balise' => $tag, 'Value' => htmlspecialchars((string)$value, ENT_QUOTES)];
            $BalisesText[] = ['Balise' => $tag, 'Value' => (string)$value];
        }

        if (!function_exists('balise')) {
            function balise($corps, $Balises) {
                if ($corps === null) return '';
                if (!isset($Balises) || !is_iterable($Balises)) return (string)$corps;
                foreach ($Balises as $b) {
                    $tag = isset($b['Balise']) ? (string)$b['Balise'] : '';
                    if ($tag === '') continue;
                    $val = array_key_exists('Value', $b) ? (string)$b['Value'] : '';
                    $corps = str_replace($tag, $val, (string)$corps);
                }
                return $corps;
            }
        }

        if (!function_exists('normalize_eols')) {
            function normalize_eols(string $s): string {
                $s = str_replace("\0", '', $s);
                return preg_replace("/\r\n|\r|\n/u", "\r\n", $s);
            }
        }

        // --- Lecture gabarit notification (avec fallback de langue) ---
        $BodyHtml = $BodyText = $Subject = '';
        $curLang  = $_SESSION['glpilanguage'] ?? ($CFG_GLPI['language'] ?? 'fr_FR');
        $langs    = array_values(array_unique([$curLang, substr($curLang, 0, 2), '']));
        $order    = new \Glpi\DBAL\QueryExpression("FIELD(language,'" . implode("','", array_map('addslashes', $langs)) . "')");

        if ((int)$gabarit_id > 0) {
            $itTpl = $DB->request([
                'SELECT' => ['subject', 'content_text', 'content_html', 'language'],
                'FROM'   => 'glpi_notificationtemplatetranslations',
                'WHERE'  => [
                    'notificationtemplates_id' => (int)$gabarit_id,
                    'language'                 => $langs  // IN (...)
                ],
                'ORDER'  => [$order],
                'LIMIT'  => 1
            ])->current();

            if (!is_array($itTpl)) {
                // dernier recours sans filtre de langue
                $itTpl = $DB->request([
                    'SELECT' => ['subject', 'content_text', 'content_html', 'language'],
                    'FROM'   => 'glpi_notificationtemplatetranslations',
                    'WHERE'  => ['notificationtemplates_id' => (int)$gabarit_id],
                    'LIMIT'  => 1
                ])->current();
            }

            if (is_array($itTpl)) {
                $Subject  = (string)($itTpl['subject'] ?? '');
                $BodyText = isset($itTpl['content_text']) ? html_entity_decode((string)$itTpl['content_text'], ENT_QUOTES, 'UTF-8') : '';
                $BodyHtml = isset($itTpl['content_html']) ? html_entity_decode((string)$itTpl['content_html'], ENT_QUOTES, 'UTF-8') : '';
            }
        }elseif($SubjectMail != NULL && $BodyMail != NULL){
            $Subject  = $SubjectMail ?? '';
            $BodyText = $BodyMail ?? '';
            $BodyHtml = $BodyMail ?? '';
        }
        if ($fromTemplate) {
            // Modèle absent ou vide : texte du plugin. Une seule des deux versions : l'autre en est tirée.
            $def = self::mailDefs()[$model];
            if (PluginGestionMailtemplate::text($BodyHtml) === '' && trim($BodyText) === '') {
                $BodyHtml = $def['html'];
                $BodyText = $def['text'];
            } elseif (trim($BodyText) === '') {
                $BodyText = PluginGestionMailtemplate::text($BodyHtml);
            } elseif (trim($BodyHtml) === '') {
                $BodyHtml = nl2br(htmlspecialchars($BodyText, ENT_QUOTES));
            }
            if (trim($Subject) === '') {
                $Subject = $def['subject'];
            }
        }

        // --- Footer signature ---
        $footerValue = '';
        $rowCfg = $DB->request([
            'SELECT' => ['value'],
            'FROM'   => 'glpi_configs',
            'WHERE'  => ['name' => 'mailing_signature'],
            'LIMIT'  => 1
        ])->current();
        if (is_array($rowCfg) && !empty($rowCfg['value'])) {
            $footerValue = html_entity_decode((string)$rowCfg['value'], ENT_QUOTES, 'UTF-8');
        }

        // From (sécurisé: nom non nul)
        $fromEmail = !empty($CFG_GLPI['from_email'])
            ? (string)$CFG_GLPI['from_email']
            : (!empty($CFG_GLPI['admin_email']) ? (string)$CFG_GLPI['admin_email'] : 'no-reply@localhost');

        $fromName = $CFG_GLPI['from_email_name'] ?? $CFG_GLPI['admin_email_name'] ?? null;
        $fromName = (is_string($fromName) && $fromName !== '') ? $fromName : 'GLPI';

        // Pièce jointe optionnelle (vérif + taille)
        $pdfTooLarge = false;
        $pdfSizeMB = 0;
        $attachPath = null;
        if (!empty($outputPath) && is_string($outputPath) && file_exists($outputPath)) {
            $size = filesize($outputPath);
            if ($size !== false && $size > 15 * 1024 * 1024) {
                $pdfTooLarge = true;
                $pdfSizeMB = round($size / 1024 / 1024, 1);
                if (!$fromTemplate) {
                    $Subject = "⚠️ " . ($Subject ?: "Notification GLPI");
                }
            } else {
                $attachPath = $outputPath;
            }
        }

        // Sujet / corps
        $Subject   = is_string($Subject)   ? $Subject   : '';
        $BodyHtml  = is_string($BodyHtml)  ? $BodyHtml  : '';
        $BodyText  = is_string($BodyText)  ? $BodyText  : '';
        $footerStr = is_string($footerValue) ? $footerValue : '';

        // Ajouter un message d'avertissement dans le corps si PDF trop volumineux
        if ($pdfTooLarge && $fromTemplate) {
            // Même présentation que le modèle, sous sa carte : le modèle, lui, reste celui de l'administrateur.
            $notice    = "Le PDF n'a pas pu être joint à ce mail : il pèse {$pdfSizeMB} Mo, la limite est de 15 Mo. Vous pouvez le récupérer dans GLPI.";
            $BodyHtml .= '<table width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f5f7fb" style="background-color:#f5f7fb"><tbody><tr><td align="center" style="padding:0 12px 22px">'
                . '<table width="600" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #dadfe5"><tbody><tr>'
                . '<td style="font-family:Arial,Helvetica,sans-serif;padding:16px 28px;font-size:14px;line-height:1.55;font-weight:bold;color:#1d273b;text-align:left">' . $notice . '</td>'
                . '</tr></tbody></table></td></tr></tbody></table>';
            $BodyText .= "\r\n\r\n" . $notice;
        } elseif ($pdfTooLarge) {
            $warningMsg = "<br><br><div style='padding:12px;background:#fff3cd;border:1px solid #ffc107;border-radius:4px;color:#856404;'>"
                . "<strong>⚠️ Le fichier PDF n'a pas pu être joint à ce mail</strong> (taille : {$pdfSizeMB} Mo, limite : 15 Mo).<br>"
                . "Veuillez le récupérer directement depuis GLPI."
                . "</div>";
            $BodyHtml .= $warningMsg;
            $BodyText .= "\r\n\r\n⚠️ Le fichier PDF n'a pas pu être joint (taille : {$pdfSizeMB} Mo, limite : 15 Mo). Veuillez le récupérer depuis GLPI.";
        }

        $mailSubject = $Subject !== '' ? balise($Subject, $BalisesText) : '';
        $mailHtml    = normalize_eols(balise($BodyHtml, $BalisesHtml)) . ($footerStr ? "<br>".$footerStr : "");
        $mailText    = normalize_eols(balise($BodyText, $BalisesText)) . ($footerStr ? "\r\n".strip_tags($footerStr) : "");

        /*
         * Sans pièce jointe : file d'attente des notifications de GLPI, envoi immédiat comme avant ; en cas d'échec le
         * mail reste en file et GLPI le renvoie (tâche « queuednotification »). Une ligne de file par destinataire :
         * les copies (cc) reçoivent le même mail, chacune en destinataire principal.
         * Avec pièce jointe (BL signé, facture de la tablette, PDF fusionné, ZenDoc) : envoi direct inchangé — la file
         * de GLPI ne sait joindre que des documents GLPI, et ces fichiers n'en sont pas.
         */
        $errorInfo = '';
        $queued    = 0;
        if ($attachPath === null) {
            $result = PluginGestionMailqueue::send([
                'itemtype'    => Entity::class,
                'items_id'    => 0,
                'entities_id' => 0,
                'event'       => 'plugin_gestion_mail',
                'subject'     => $mailSubject,
                'text'        => $mailText,
                'html'        => $mailHtml,
                'to'          => array_map(static fn(string $address): array => [$address, ''], array_merge([$to], $cc)),
                'from'        => [$fromEmail, $fromName],
            ], true);
            // Parti pour tous les destinataires (file ou repli direct) ; $queued = mails restés en file, que GLPI renverra.
            $queued    = count($result['pending']);
            $ok        = $result['sent'] === count(array_merge([$to], $cc));
            $errorInfo = implode(' ; ', array_unique($result['errors']));
        } else {
            $mmail = new GLPIMailer();
            $mmail->addCustomHeader("X-Auto-Response-Suppress: OOF, DR, NDR, RN, NRN");
            $emailObj = $mmail->getEmail();
            $emailObj->from(new \Symfony\Component\Mime\Address($fromEmail, $fromName));
            $emailObj->to($to);
            if (!empty($cc)) {
                $emailObj->cc(...$cc);
            }
            $emailObj->attachFromPath($attachPath);
            if ($mailSubject !== '') {
                $mmail->Subject = $mailSubject;
            }
            $mmail->Body    = $fromTemplate ? PluginGestionMailtemplate::embedImages($emailObj, $mailHtml) : $mailHtml;
            $mmail->AltBody = $mailText;
            $ok        = $mmail->send();
            $errorInfo = $ok ? '' : (string) $mmail->ErrorInfo;
            // Nettoyage adresses (facultatif ici)
            $mmail->ClearAddresses();
        }

        // Messages
        if (class_exists('PluginGestionLogger')) {
            $dest = $to . (!empty($cc) ? ' (cc: ' . implode(', ', $cc) . ')' : '');
            if ($ok) {
                $pj = '';
                if ($pdfTooLarge) {
                    $pj = ' SANS PJ (PDF ' . $pdfSizeMB . ' Mo > 15 Mo)';
                } elseif ($attachPath !== null) {
                    $pj = ' avec PJ ' . basename($attachPath);
                }
                PluginGestionLogger::info('mail', 'Mail envoye a ' . $dest . $pj . ($attachPath === null ? ' (file d\'attente GLPI)' : ''));
            } elseif ($queued > 0) {
                PluginGestionLogger::warning('mail', 'Mail a ' . $dest . ' pas encore parti, reste en file d\'attente GLPI (nouvel essai automatique) : ' . $errorInfo);
            } else {
                PluginGestionLogger::error('mail', 'Echec envoi mail a ' . $dest . ' : ' . $errorInfo);
            }
        }
        if (!$ok && $queued > 0) {
            Session::addMessageAfterRedirect(__("Le mail n'est pas encore parti : il reste en file d'attente et GLPI le renverra automatiquement. ", 'gestion') . htmlescape($errorInfo), true, WARNING);
        } elseif (!$ok) {
            Session::addMessageAfterRedirect(__("Erreur lors de l'envoi du mail : ", 'gestion') . $errorInfo, true, ERROR);
        } else {
            // Message conditionnel comme avant
            $config = PluginGestionConfig::getInstance();
            if ((int)$gabarit_id === (int)($config->fields['gabarit'] ?? 0) && $message !== NULL) {
                Session::addMessageAfterRedirect(__($message, 'gestion'), true, INFO);
            }
        }

        // Retourne l'état réel d'envoi (true = remis au transport, ou envoyé depuis la file). Seuls les envois avec
        // pièce jointe (envoi direct, inchangé) en font usage : ZenDoc (traitement.php), facture de la tablette.
        return $ok;
    }
}
