# Journal des changements

## 1.8.8 — 2026-11-30

**Mise à jour** : une colonne calculée (`name` des bons). Après la copie des fichiers, cliquer « Mettre à jour » puis
« Activer » dans *Configuration › Plugins*.

- **Documents liés** : sur la fiche d'un bon, un onglet pour ajouter un fichier ou associer un document de GLPI, comme
  l'onglet *Documents* des autres fiches. Le lien se voit des deux côtés : GLPI → Documents → *Éléments rattachés*
  propose les bons, et un bon choisi là apparaît sur sa fiche. Le PDF du bon n'y est pas compté.
- **Bouton « Document lié »** sur la fiche, à côté de *Renvoyer par mail*, seulement s'il y en a : il ouvre le document,
  ou l'onglet quand il y en a plusieurs.
- Fiche d'un document GLPI : quand c'est le PDF d'un bon, *Éléments rattachés* le dit, avec le lien vers le bon.
- Ajouter, associer ou dissocier demande *Gestion → Mettre à jour*, d'où qu'on le fasse. Un bon supprimé laisse ses
  documents liés en place ; un PDF de bon lié à une autre fiche n'est plus supprimé avec le bon.
- **Accueil, Scanner / Rechercher** : un bon pas encore dans GLPI est cherché dans Sage, comme dans *Signature BL* ;
  **Signer le BL** l'enregistre et ouvre la signature. Le numéro seul (*210944*) est reconnu, et la fenêtre dit quand
  Sage ne répond pas.
- Fiche d'un bon : l'onglet s'appelle **Bon de livraison**, avec une icône.
- **API** : sur GLPI 12, `bl_sign`, `combined_sign` et `bl_transport_dispatch` s'arrêtaient sur une erreur ; corrigé.
  `combined_sign` donne un message clair quand l'API ne peut pas se rappeler elle-même.

## 1.8.7 — 2026-11-20

**Mise à jour** : aucune colonne nouvelle ; des droits et des réglages. Après la copie des fichiers, cliquer
« Mettre à jour » puis « Activer » dans *Configuration › Plugins*.

- **Activation des modules** : nouvelle carte en haut des réglages, un interrupteur par module — **Bons de
  livraison** (tout ce qui touche aux bons et documents à signer) et **Signature à distance**, qui en dépend. Un
  module coupé disparaît partout : carte d'accueil, menu, pages (refusées même par leur adresse), onglet et boutons
  du ticket, application et tablette (l'API répond « module coupé »), tâche automatique. Ses lignes de droits sont
  grisées dans les profils : gardées, elles se modifient quand le module est rallumé. **Bons de livraison** coupé, la
  signature à distance l'est aussi, et RP comme Print Gestion font comme si Gestion était absent ; les bons déjà
  signés restent dans les tickets. L'interrupteur de la signature à distance, commun avec RP jusqu'ici, est propre
  à chaque plugin (il reprend la valeur d'avant) ; le couper annule les demandes en attente, après une confirmation
  qui donne leur nombre.
- **Droit « Signature à distance » en colonnes standard de GLPI**, une case par geste : *Lecture* = la liste des
  demandes, sa carte et son compteur (jusqu'ici, n'importe quelle case l'ouvrait) ; *Créer* = envoyer, relancer,
  annuler depuis la fenêtre des bons du ticket, et l'envoi groupé de la liste des bons ; *Mettre à jour* (nouveau) =
  actions de masse **Relancer** et **Annuler la demande** de la liste ; *Purger* = la suppression depuis la liste.
  Plus de colonnes à part (*Suivre les demandes*, *Envoyer, relancer, annuler*, *Supprimer*). À la mise à jour,
  *Mettre à jour* est donné aux profils qui avaient *Lecture* et *Créer*.
- **Suppression des demandes** : toute demande non signée se supprime ; une demande en attente est d'abord annulée
  (le lien du client ne fonctionne plus). Une demande signée reste gardée avec la preuve du document.

## 1.8.6 — 2026-11-20

Licence (20/11/2026) : GNU GPL v3 ou ultérieure, la même pour tous les plugins ; texte complet dans `LICENSE` (le code d'origine sous GPL v2 ou ultérieure le permet, ses en-têtes sont gardés).

**Numéro commun avec GLPI 11.** La version pour GLPI 12 porte désormais le même numéro que celle pour GLPI 11 : **1.8.6** (elle s'appelait 1.9.3). Seule l'étiquette dit la série : `gestion-1.8.6_glpi11` et `gestion-1.8.6_glpi12`.

Même code que la 1.9.3.

Aucun changement de base. Mise à jour : remplacer le dossier du plugin, puis « Mettre à jour » dans Configuration → Plugins (GLPI le propose, le numéro ayant changé), puis « Activer ».

## 1.9.3 — 2026-11-18

**Mise à jour de la base** : une colonne (envoi groupé). Après la copie des fichiers, cliquer « Mettre à jour »
puis « Activer » dans *Configuration › Plugins*.

- **Accueil en modules** : *Gestion → Bons de livraison* ouvre un accueil (même présentation que Print Gestion) :
  les compteurs, puis une carte par module — **Bons de livraison** (tous les BL, ajouter un BL, Signature BL) et
  **Signature à distance** (demandes envoyées). **+ Ajouter** et **Signature BL** restent en haut des pages ; sans
  le droit, ni carte ni bouton. Le lien texte *Signatures à distance* du haut de la liste est retiré.
- **Faire signer à distance, en masse** : action de masse de la liste des bons de livraison. Les bons non signés,
  rattachés à un ticket dont un demandeur a une adresse de client (hors domaines exclus), sont regroupés par
  client ; la fenêtre donne le compte et ce qui est laissé de côté avant l'envoi.
- **Envoi groupé** : un seul mail et un seul code par client ; sur sa page, un menu à gauche liste ses bons (à
  signer, signé, refusé), qu'il signe l'un après l'autre. Chaque bon garde sa preuve, sa ligne dans le suivi et
  son traitement habituel ; une seule relance automatique et un seul e-mail au technicien pour l'ensemble.
- La liste **Signatures à distance** et ses compteurs comptent un document par ligne, sans les enveloppes ni les
  envois en préparation.

## 1.9.2 — 2026-11-16

**Mise à jour de la base** : trois tables nouvelles, des index, un droit de profil, deux modèles de notification. Après la
copie des fichiers, cliquer « Mettre à jour » puis « Activer » dans *Configuration › Plugins*.

- **Preuve de signature** : à chaque signature d'un client (bon seul, rapport + bon, plusieurs bons), le plugin
  garde le nom du signataire, la date, le technicien, l'appareil et l'adresse IP, l'image de la signature,
  l'empreinte SHA-256 du bon d'origine et du PDF signé, et un journal des étapes dont toute retouche se détecte.
  Rien ne change pour le technicien, et une preuve qui échouerait ne bloque jamais une signature. Pas de preuve
  pour un départ par transporteur, qui n'est pas une signature.
- **Référence sur le PDF** : une ligne tout en bas de la page signée (« Référence BL-2026-000123 - empreinte … »),
  sans répéter la date ni le nom déjà dans le tampon.
- **Signature à distance** : bouton **Faire signer à distance** dans la carte « Mail client » de la fenêtre de
  signature, à droite de l'adresse. Le client
  reçoit un lien (valable 7 jours d'origine), confirme son adresse par un code à
  6 chiffres, lit le ou les documents affichés dans la page, saisit son nom et approuve, ou refuse avec un motif.
  Sa signature porte la mention « Signature électronique » sur le PDF.
  Une seule demande couvre le rapport et les bons quand ils sont signés ensemble. Rien n'est signé avant sa
  réponse ; l'envoi est ensuite rejoué par le traitement habituel (rangement, mails, copie d'archivage à ZenDoc). L'envoi de la
  demande se fait en arrière-plan : rond de chargement sur le bouton, puis la page se recharge.
  Une seule demande à la fois par ticket : celle qui est en cours s'annule avant d'en envoyer une autre.
- **Droit « Signature à distance »** dans les profils (*Suivre les demandes* ; *Envoyer, relancer, annuler* ; *Supprimer*),
  donné d'office aux profils qui ont déjà *Documents à signer → Signer*.
- **Réglages** (à la suite du gabarit, communs avec le plugin RP) : activer ou non la signature à distance ;
  validité du lien (7 jours d'origine) ; nombre de relances automatiques et jours entre deux (2 relances, tous les
  2 jours, d'origine) ; modèle de notification du mail de demande et du mail du code (deux modèles créés,
  modifiables dans GLPI) ; domaines à ne pas proposer dans « Mail client ».
- **Suivi des demandes** : liste native **Signatures à distance** (lien en haut de la liste des bons, vignette
  *Signatures à distance en attente*), avec compteurs, recherche, et actions de masse *Relancer* et *Annuler la
  demande*. Les colonnes **Documents** et **Preuve** ouvrent la fiche du bon et sa preuve. **Supprimer
  définitivement** (action native de GLPI, case *Supprimer* du droit) retire les demandes annulées, expirées ou
  refusées ; une demande signée se garde avec sa preuve.
- **Mail client** : les adresses des demandeurs du ticket sont proposées en plus de celles de l'entité (fenêtre de
  signature et « Renvoyer par mail ») ; celles des domaines exclus dans les réglages ne le sont plus. La saisie
  reste libre.
- **Onglet du ticket renommé « Signatures (BL) »** (« Gestion » avant) : il sert à signer. Une demande à distance
  en cours s'y affiche en haut (« Relancer », « Annuler la demande ») et disparaît une fois traitée.
- **Menu renommé « Bons de livraison »** (*Gestion*, « Signature des documents » avant ; le nouveau nom apparaît à
  la connexion suivante). La liste gagne la colonne **Preuve** : la référence, qui ouvre la preuve. Elle s'ajoute
  aux colonnes par défaut ; les colonnes choisies par chacun ne changent pas.
- **Fiche d'un bon** : onglet **Preuve** (état du fichier, journal, certificat PDF, vérification d'un PDF).
- **Historique de GLPI** : chaque signature est écrite dans l'historique du ticket et dans celui du bon ; la
  référence de la preuve y est cliquable.
- **Tâche automatique `esign`** (toutes les heures) : relances, expiration des liens, suppression des preuves de
  plus de 10 ans.
- **Index des tables** : les tables des preuves, des demandes et des bons reçoivent les index de leurs
  listes et de leurs recherches (date, entité, état, nom et fichier du bon), et la colonne **Preuve** des
  listes lit ses références par tranches : les écrans restent rapides avec des dizaines de milliers de bons.
- **Fiche d'un bon, menu Actions** : « Corriger le commentaire » remplace « Amender le commentaire » dès qu'un
  commentaire existe ; la fenêtre s'ouvre avec le texte actuel, modifiable (vidé, il est supprimé).
- **Heure de signature d'un bon** (correction) : un bon signé seul, depuis une application ou une tablette, était
  daté à l'heure du serveur (UTC), une à deux heures plus tôt que le rapport signé au même moment. La date de
  signature, le nom du fichier et les mentions du PDF sont maintenant à l'heure locale, comme les rapports du
  plugin RP (fuseau de GLPI quand il gère les fuseaux, « Europe/Paris » sinon). Les bons déjà signés gardent
  l'heure enregistrée.

## 1.9.1 — 2026-11-02

### Republication du 08/11/2026 (même numéro de version)

Copier les fichiers suffit : aucune modification de base. La révision des fichiers JS est montée : les navigateurs
rechargent le nouveau script d'eux-mêmes.

- **Liste « Signature des documents »** : colonnes par défaut (ticket, signé, date de signature, signataire,
  technicien, bouton de signature) quand personne n'en a encore choisi ; une installation neuve n'affichait que le
  nom, l'entité et la date de création. Les colonnes déjà choisies ne changent pas.
- **Fiche d'un bon** : le titre affiche le nom du bon (« N/A » avant) ; libellé « Nom du document » corrigé.
- **Fenêtre de signature** : le titre suit le choix (« Signature du bon de livraison », « Signature du rapport »,
  « Signature Rapport + BL ») et se met à jour quand on change de choix ; il restait « Signature Rapport + BL ».
- **Règlement au comptoir** : la fenêtre n'affiche plus « Montant TTC : Fonctionnalité en cours d'intégration € »
  (montants pas encore lus dans Sage). L'API des applications ne change pas.
- **Configuration** : coquilles corrigées (« Envoi des PDF par mail », « Autoriser la connexion à Sage local »,
  « Paramètre », « Mode de recherche par défaut », carte Facturation comptoir) ; droits du profil : « Mettre à jour /
  ajouter / supprimer » au lieu de « Update / Add / Delete ».
- **Code mort retiré** : l'ancienne fenêtre de signature à l'ajout de tâche (`ajax/task_signature_form.php` et la
  première fonction `openSignatureModal()` de `scripts_gestion.js`), que rien n'appelait plus.
- Le lien du plugin (Configuration → Plugins) mène à sa documentation.
- **Documentation** : https://glpi-jcd.github.io/gestion/ (guides utilisateur, administrateur et développeur).

**À faire après la mise à jour : cliquer « Mettre à jour » dans Configuration → Plugins**, puis vider le cache
de GLPI (`php bin/console cache:clear`, en tant qu'utilisateur du serveur web).

Mêmes corrections que la 1.8.4 de GLPI 11.

- **`vendor/` à jour et chargé APRÈS GLPI** (`prepend-autoloader: false`) : une bibliothèque du plugin ne
  peut plus masquer celle de GLPI. Seuls setasign/fpdf, fpdi, fpdi_pdf-parser et smalot/pdfparser restent :
  FPDF 1.9.0, FPDI 2.6.9 (corrige CVE-2026-45802, déni de service sur un PDF piégé), pdfparser 2.13.1.
  `fpdi_pdf-parser` reste en 2.1.4, dernière version couverte par la licence setasign. `symfony/console` et
  `symfony/string` ne sont plus déclarés, même en développement.
- **SharePoint abandonné** : recherche des bons dans SharePoint (Microsoft Graph), dépôt des PDF signés,
  tâche cron « GestionPdf », mail « tracker » et extraction d'entité qui en dépendaient. Restent Sage et le
  dossier local, inchangés. La migration (`install/update_183_184.php`) :
  - bascule un mode de recherche SharePoint vers Sage (ou Local si Sage est inactif) ;
  - supprime les réglages Azure (TenantID, ClientID, ClientSecret…) et ceux de la tâche cron ;
  - renomme `SharePointLinkDisplay` en `PdfPreview` (« Prévisualisation du PDF avant signature », valeur
    conservée) ;
  - supprime l'action automatique « GestionPdf » et le gabarit « Gestion Mail PDF (Tracker) » s'il ne sert
    à aucune notification.
  Les bons déjà enregistrés depuis SharePoint gardent leur lien ; les signer passe par la page de
  remplacement, comme pour toute source introuvable.
- L'envoi des mails (`MailSend`) passe dans sa propre classe, `PluginGestionMail` : il vivait dans la classe
  SharePoint. Fonctionnement inchangé.
- Mails texte sans pièce jointe : plus d'avertissement « Undefined array key
  "attach_documents_to_notifications_for_anonymous" » quand ce réglage manque dans la base de GLPI.
- Supprimé : `inc/entity.class.php`, vieille copie de la classe `PluginRtEntity` du plugin RT. Incluse à chaque
  installation ou mise à jour, elle pouvait provoquer « Cannot declare class PluginRtEntity » ou remplacer la
  vraie classe de RT.
- Mise à jour lancée en console (`bin/console plugin:install`) : la version était lue dans la session, absente
  en console — 14 avertissements PHP et anciennes migrations sautées. Lue désormais dans la constante du plugin.
- Anciennes migrations rendues sûres : elles ajoutaient leurs colonnes en bloc dès qu'une seule manquait, et
  auraient échoué sur « Duplicate column » une fois les colonnes SharePoint supprimées.
- Dépôt : `auth.json` (jeton de licence setasign), `.vs/` et un `composer.phar` ne sont plus suivis par git.
- CI GitHub : syntaxe sur PHP 8.3 à 8.5, installation réelle dans GLPI 12.0.1, chargement de chaque classe,
  parcours des pages et onglets, audit des dépendances.
- **Jeton Sage qui « sautait » après une mise à jour** : il était chiffré avec une clé propre au plugin, lue en dur
  dans `<GLPI>/config/` — pas forcément le dossier de configuration de GLPI — et régénérée sans prévenir quand elle
  manquait ; une clé changée par GLPI le rendait aussi illisible, et enregistrer la configuration l'effaçait.
  Il est désormais chiffré avec la clé de GLPI (`GLPIKey`), là où GLPI la range, et déclaré à GLPI
  (`secured_fields`), qui le rechiffre lui-même s'il change de clé. La mise à jour réécrit l'ancienne valeur au
  nouveau format ; une valeur illisible est signalée sous le champ, et un champ laissé vide ne l'efface plus.
- **Affichage** : le message « Élément modifié » après l'enregistrement de la configuration affichait du code HTML
  (`<span class="d-flex …">`) ; et l'indicateur de chargement apparaissait sur le bouton « Bannir » du premier
  appareil au lieu d'« Enregistrer ». Les actions des appareils ne sont plus des boutons d'envoi du formulaire :
  Entrée dans un champ ne peut plus bannir un appareil.

## 1.9.0 — 2026-10-12

Première version pour GLPI 12 (12.0.x). La série 1.8.x reste celle de GLPI 11.

- **Compatible GLPI 12 uniquement.** GLPI 12 déclare le type des propriétés de ses classes (`$rightname`,
  `$dohistory`…) ; une classe du plugin qui les redéfinit doit porter le même type, ce que GLPI 11 refuse. Les deux
  séries ne sont donc pas interchangeables.
- API retirées par GLPI 12 remplacées : `Plugin::getWebDir()`, `Html::entities_deep()` / `cleanInputText()`,
  `Html::display*Error()`, `Toolbox::addslashes_deep()`, `$DB->doQueryOrDie()`, `$DB->affectedRows()`.
- **File d'attente des signatures hors-ligne sans jeton** (`gestion_outbox.js`, jumeau de celui de RP) : plus de
  jeton à joindre, à renouveler ni à voir expirer. `ajax/csrf.php` est supprimé, ainsi que le diagnostic CSRF
  temporaire de `setup.php` (il aurait journalisé chaque signature comme une anomalie).
- **API du plugin et API v3 de GLPI** : les écrans et la documentation pointent vers `/api.php/v3.0/token` (GLPI 12 ne
  sert plus la v2.2). Les endpoints de lecture (`device_poll_v2`, `device_checkin`, `bl_prepare`, `bl_tracker`,
  `ticket_bls`) ouvrent une session temporaire, comme l'API de GLPI : GLPI 12 enregistre sinon une connexion par
  appel dans l'historique de l'utilisateur. Les endpoints de signature gardent une session enregistrée, nécessaire à
  la page de traitement qu'ils rejouent.
- Adresse du client de l'API lue par `IPUtilities::getClientIP()` (proxys de confiance de GLPI pris en compte).
- Documents créés par le plugin : la taille du fichier est renseignée (nouvelle colonne de GLPI 12).
- Corrections : `front/profile.form.php` contrôlait un droit inexistant ; `view_pdf.php` renvoyait toujours vers
  `/glpi` pour la connexion, même quand GLPI est installé ailleurs.
- **Plus de jeton CSRF.** GLPI 12 contrôle l'origine de la requête (en-têtes `Sec-Fetch-Site` / `Origin`) : les
  champs `_glpi_csrf_token`, les en-têtes `X-Glpi-Csrf-Token` et les appels à `Session::checkCSRF()` /
  `getNewCSRFToken()` sont retirés.
- Inclusion de `inc/includes.php` retirée (obsolète).
- **Corrigé : onglet de configuration et formulaire de signature en erreur 500.** Le dossier `vendor/` du plugin
  embarquait Twig 3.23 et `symfony/console`, tirés par l'outillage de développement (`glpi-project/tools`) : chargés
  avant ceux de GLPI 12 (Twig 3.30), ils faisaient échouer les gabarits de GLPI lui-même. L'outillage passe en
  `require-dev` ; `vendor/` ne garde que les bibliothèques PDF réellement utilisées (FPDF, FPDI, pdfparser).
- Aucune migration de base.

## 1.8.3 — 2026-10-06

- **Garanties d'envoi** : si la file d'attente est indisponible (écriture refusée, erreur de base), le mail part en direct comme avant — la file n'empêche jamais un envoi. Un mail envoyé aussitôt est mis en file avec une heure d'envoi décalée de 5 minutes, pour que la tâche « queuednotification » ne l'envoie pas une seconde fois pendant l'envoi immédiat.
- **Mails sans pièce jointe envoyés par la file d'attente des notifications de GLPI**, aussitôt, comme avant :
  avis au tracker de la tâche planifiée, et mails dont le PDF dépasse 15 Mo (déjà envoyés sans le PDF, avec
  l'avertissement). En cas d'échec, le mail reste en file et GLPI le renvoie automatiquement (avertissement à
  l'écran, journal du plugin). Une ligne de file par destinataire : les copies (cc) reçoivent le même mail, chacune
  en destinataire principal. Visibles dans Administration → File d'attente des notifications.
- **Mails avec pièce jointe inchangés, en envoi direct** : BL signé, facture scannée par la tablette, PDF fusionné,
  ZenDoc. La file de GLPI ne sait joindre que des documents GLPI, et ces fichiers n'en sont pas (SharePoint,
  fichiers temporaires, aucun stockage GLPI pour la tablette).
- Aucune migration de base.
