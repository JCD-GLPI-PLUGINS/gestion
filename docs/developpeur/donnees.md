---
title: Données
parent: Documentation développeur
nav_order: 2
---

# Données

## Tables

| Table | Contenu |
|---|---|
| `glpi_plugin_gestion_surveys` | Un bon : `tickets_id`, `entities_id`, `bl` (nom du fichier, sert de titre), `name` (colonne calculée sur `bl`, lue par les listes natives de GLPI), `bl_number` (unique, `BL`/`BC` + chiffres), source `save` (`Local`, `Sage`), `url_bl`, `signed`, `users_id` (technicien), `users_ext` (signataire), `doc_id` / `doc_url` / `doc_date` (PDF signé), `tracker`, `relatedInvoiceToBL`, `paid` (comptoir), `comment`, `completion_type`, champs de l'envoi par transporteur (`transport_*`), `zendoc_sent_at` (envoi vers la GED). |
| `glpi_plugin_gestion_configs` | Une ligne : toute la configuration (carte *Gestion*, modèles des mails `gabarit` et `gabarit_invoice`, positions, Sage, comptoir, signature déportée, tâche, planning). `SageToken` est chiffré avec la clé de GLPI. |
| `glpi_plugin_gestion_configsfolder` | Dossiers de destination : `folder_name`, `params` (2 ou 3 : archivage local des PDF signés). |
| `glpi_plugin_gestion_devices` | Tablettes : `serial` (190 caractères au plus, sans caractère de contrôle), `name` (255), `ip`, `last_seen`, `status` (`active`, `banned`). Une tablette inconnue est ajoutée par `device_checkin.php`, avec une ligne WARN dans `plugin-gestion.log`. |
| `glpi_plugin_gestion_remote_sign_requests` | Demandes de signature sur tablette : `tickets_id`, `device_serial`, `parameters`, `status`, `signature_base64`, `signer_name`, `signer_email`. Les signatures directes de la tablette (`device_direct_sign.php`) y sont écrites en `done` et ne sont relues par aucun écran. Le poste retrouve ses demandes par leur id, retenu dans sa session (`PluginGestionRemoteSign`). L'événement MariaDB du plugin efface les demandes de plus d'un jour. |
| `glpi_plugin_gestion_offline_queue` | Garde des rejeux hors ligne : `uid`, `tickets_id`, `users_id`, `state`, dates, `documents_id`, `attempts`, `message`. |
| `glpi_plugin_gestion_userprefs` | Préférences des boutons flottants par utilisateur : `fab_home`, `fab_ticket`, `fab_home_tabs`. |
| `glpi_plugin_gestion_proofs` | Une preuve par bon signé : référence (`BL-AAAA-NNNNNN`), ticket, bon (`items_id`) et document GLPI, signataire, mode (`onsite`, `app`, `remote`), technicien, adresse IP et appareil, empreintes SHA-256 (bon d'origine, PDF signé, image de la signature), sceau, image de la signature, date de purge (10 ans). |
| `glpi_plugin_gestion_proofevents` | Le journal des étapes d'une preuve ou d'une demande : date, étape, détail, `prev_hash` et `hash` (chaque ligne reprend l'empreinte de la précédente : une retouche se détecte). |
| `glpi_plugin_gestion_signrequests` | Les demandes de signature à distance (envoi groupé : `group_id` vers l'enveloppe du client, `kind = 'group'` pour l'enveloppe, état `draft` pendant la préparation) : ticket, technicien et profil, traitement à rejouer (`target`, `payload`), documents présentés, jeton et code (leurs empreintes seulement), état, dates (création, expiration, ouverture, signature, relance), motif de refus. |

La signature à distance range ses réglages dans `glpi_configs`, contexte `plugin:esign`, **commun avec le plugin
RP** (modèles de mail `tpl_request`, `tpl_code`, `tpl_copy`, `tpl_notice`, délais, domaines exclus des propositions de mail client) ; l'interrupteur du module est
propre à chaque plugin (`enabled_gestion`, `enabled_rp` ; l'ancien `enabled` commun n'est plus lu qu'en repli).
L'interrupteur du module **Bons de livraison** (`module_bl`) est dans le contexte `plugin:gestion`. Elle crée le droit
`plugin_gestion_esign` et quatre modèles de notification (*Signature à distance : demande de signature*, *… : code de
validation*, *… : copie des documents signés*, *… : avis au technicien*, commentaire *Created by the plugin esign*).

Le droit `plugin_gestion_esign` porte quatre cases (1.8.7) : lecture (suivre les demandes), création (envoyer /
relancer / annuler depuis le ticket, envoi groupé), mise à jour (relancer et annuler en masse), purge (supprimer
depuis la liste toute demande non signée, une demande en attente étant d'abord annulée). Les index de ces trois tables et de
`glpi_plugin_gestion_surveys` (nom du bon, document, état et date) sont posés par l'installation, et une fois à la
première utilisation sur une installation déjà en service (`PluginGestionProof::ensureIndexes()`).

Ces trois tables restent dans la base à la désinstallation du plugin : les preuves ne sont pas perdues.

Les documents liés à un bon sont des liens natifs : `glpi_documents_items`, type `PluginGestionSurvey`, déclaré dans
`document_types`. Rien n'y est écrit pour le PDF du bon (`doc_id`).

Le plugin utilise aussi `glpi_documents` (PDF signés, originaux du dossier local), `glpi_displaypreferences` (colonnes
par défaut de la liste, utilisateur 0), `glpi_notificationtemplates` (modèles *Gestion Mail PDF* et
*Facture scannée depuis la tablette*, gardés à la désinstallation) et `glpi_queuednotifications` (mails sans pièce
jointe).

### Modèles de mails

`PluginGestionMail::mailDefs()` décrit les modèles du plugin (sujet, HTML, texte, `previous`) ; `allMailDefs()` y ajoute ceux de la
signature à distance (`PluginGestionProof::mailDefs()`). La présentation vient de `PluginGestionMailtemplate`. À chaque installation ou mise à
jour, `PluginGestionMail::installMailTemplates()` :

- crée un modèle qui manque, reconnu par son nom et son commentaire (*Created by the plugin gestion*) ;
- remplace sur place, sans changer son numéro, un modèle encore dans un texte livré avant. Ces textes ne sont pas dans
  le code : `previous` garde leur empreinte (`PluginGestionMailtemplate::fingerprint()`, SHA-1 du sujet et du HTML sans espaces) ;
- laisse tel quel tout autre texte.

**Changer un texte livré** : ajouter d'abord l'empreinte du texte en place à `previous`, puis le modifier.

Entité des documents GLPI : le PDF d'un bon signé (`traitement.php`, aussi repris par le PDF combiné rapport + bon ;
`traitement_combined_multi.php`) et celui d'un bon ajouté en mode *Local* (`survey.form.php`, `ticket.form.php`,
`ajax/quick_add_survey_form.php`) sont créés dans l'entité du ticket, à défaut celle du bon, avec `is_recursive = 0`.
Un bon sans ticket ajouté par `ajax/quick_add_survey_form.php` prend l'entité envoyée si elle est active, sinon
l'entité active de l'utilisateur. La migration `install/update_188_189.php`,
appelée à chaque installation ou mise à jour, déplace les documents désignés par un `doc_id` et encore en
entité 0 récursive vers l'entité du ticket (à défaut celle du bon), sans récursivité. Un document désigné par des
bons de plusieurs entités reste en place et est écrit dans `plugin-gestion.log`. Idempotente : aucune table ni aucun
réglage n'est recréé.

## Fichiers

Tout est sous `files/_plugins/gestion/` (`GLPI_PLUGIN_DOC_DIR`) :

| Dossier | Contenu |
|---|---|
| `Documents/` | Bons déposés à la main (source *Local*). |
| `DocumentsSigned/` ou les dossiers déclarés | PDF signés : `<dossier>/<entité>/<année>/<mois>/` (mois en toutes lettres, sans accent). |
| `FilesTempSharePoint/` | Fichiers de travail (signature PNG, téléchargements Sage, fusions), nettoyés après usage. Le nom date de SharePoint, abandonné en 1.8.4. |

Un document GLPI créé par le plugin a son `filepath` réécrit après `Document::add()` (`pluginGestionFixDocumentFile()`
dans `setup.php`) : GLPI ignore ce champ à l'ajout, et le document pointerait vers un chemin vide.

## Droits

| Droit | Valeurs |
|---|---|
| `plugin_gestion_add` | `READ` (section des documents liés, `charger_dropdown.php`), `UPDATE` (*Lier des documents*) |
| `plugin_gestion_sign` | `READ` (onglet du ticket, aperçu en session, association automatique), `CREATE` (signer, y compris par l'API, et départ par transporteur), `PURGE` (suppression) |
| `plugin_gestion` | `READ` — vérifié nulle part aujourd'hui |
| `plugin_gestion_survey` | `READ` (menu, liste, aperçu en session, recherche des PDF, association automatique), `UPDATE`, `CREATE` (*Ajouter*, *Signature BL*), `PURGE` |
| `plugin_gestion_boutons` | `READ` (bouton d'accueil), `UPDATE` (bouton des tickets) |
| `plugin_gestion_esign` | `READ` (suivre les demandes), `CREATE` (envoyer, relancer, annuler depuis le ticket), `UPDATE` (relancer et annuler en masse), `PURGE` (supprimer depuis la liste) |

## Options de recherche de la liste

`PluginGestionSurvey` : 1 nom, 2 ticket, 3 entité, 4 URL du document, 5 signé, 6 date de création, 7 date de
signature, 8 signataire, 9 technicien, 10 tracker, 11 document lié, 12 payé au comptoir, 13 commentaire, 14 bouton de
signature, 15 preuve (colonne **Preuve**). Colonnes par défaut (`DEFAULT_COLUMNS`) : 2, 5, 7, 8, 9, 14 ; la colonne 15
s'y ajoute une fois, à la mise en service des preuves.
