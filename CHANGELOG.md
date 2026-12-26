# Journal des changements

## 1.9.0 — 2026-12-26

Gestion se relie au nouveau plugin **Contrôle départ** : un bon ne se signe que si son PC est validé. Sans ce plugin, rien ne
change.

- **Fenêtre de signature** : une carte montre l'état de chaque PC. La signature s'ouvre toute seule dès la validation.
- **Rapport et bon ensemble** : un seul contrôle, avant d'enregistrer l'un ou l'autre.
- **Tablette et signature à distance** : la demande attend la validation. À distance, avec plusieurs bons, ceux qui sont prêts
  partent. Elle se juge avec le compte qui l'a faite, pas avec celui de la tablette.
- **Hors ligne** et **transporteur** : jamais bloqués. Les responsables sont prévenus si le PC n'était pas validé.
- **« Signé = Oui »** depuis la liste : les bons dont le PC n'est pas validé restent non signés, le message dit lesquels.
- **API** : `bl_sign` et `combined_sign` répondent 403 `controle_depart` avec une phrase à montrer. Une liste `materiels`
  invalide est refusée avant de signer le bon.
- Signature à distance : une relance à la main est refusée, avec sa raison, tant que le document n'est pas prêt.
- **Configuration** : « Enregistrement dans ZenDoc par mail » s'appelle maintenant **Envoi vers la GED par mail**. L'adresse
  déjà saisie est gardée, l'envoi ne change pas.
- Une ancienne image, qui ne servait plus, est retirée du dossier `public`.
- Correction : une mise à jour de Gestion n'efface plus la tâche automatique **RpautoMail** de RP Auto. Avant, elle disparaissait
  quand RP Auto était désactivé à ce moment-là, et ses envois s'arrêtaient sans message.
- Correction, avec ou sans Contrôle départ : à la signature, le texte tapé juste avant dans **Commentaire interne** pouvait ne pas
  être enregistré.
- Correction, avec ou sans Contrôle départ : une signature envoyée après l'expiration de la session GLPI était perdue sans
  message. La fenêtre demande maintenant de se reconnecter, et garde la saisie et le tracé.
- Correction : une erreur de Print Gestion après une signature n'arrête plus la page.
- Correction, avec ou sans Contrôle départ : avec un **thème sombre** de GLPI, la fenêtre de signature est lisible.

**Mise à jour** : aucune colonne nouvelle. Copier le dossier de la version prévue pour votre GLPI, puis choisir « Mettre à jour » et « Activer » dans **Configuration → Plugins**.
Avec RP Auto : vérifier ensuite que la tâche **RpautoMail** est dans **Configuration → Actions automatiques**. Elle manque ?
`php bin/console plugin:install rpauto --force --username=glpi`, puis activer RP Auto.

## 1.8.11 — 2026-12-23

Tous les mails du plugin ont la même présentation, simple et neutre : ni logo ni nom de société. Vous les ajoutez dans
chaque modèle (voir *Configuration du plugin*).

- **Mise à jour** : un modèle que vous n'avez jamais modifié reçoit le nouveau texte, sans changer de numéro. Un modèle
  modifié est gardé tel quel.
- **Carte « Modèles de mails »**, en bas de la configuration : l'état de chaque modèle, et le bouton **Reprendre le
  nouveau modèle** pour ceux que vous aviez modifiés.
- **Signature à distance** : la copie des documents signés et l'avis au technicien ont maintenant leur modèle.
- **Facture scannée depuis la tablette** : ce mail a aussi son modèle, à choisir dans la carte des bons de livraison.
- Le mail au client indique le ou les bons signés (`##gestion.document##`) et a une vraie version texte.
- Une image placée dans un modèle s'affiche chez le client, même quand le mail part en direct.
- Rien ne change pour les mails vers ZenDoc ni pour celui du règlement comptoir.

Copier le dossier de la version prévue pour votre GLPI, puis choisir « Mettre à jour » et « Activer » dans **Configuration → Plugins**.

## 1.8.10 — 2026-12-10

Les réglages des bons de livraison, de la signature et des dossiers adoptent les cartes et les champs natifs de GLPI. Les modules s’activent avec des cases à cocher.

- Bons de livraison : l'action « Supprimer un document » n'apparaît plus sans le droit Purger du module.
- Le module payant FPDI PDF-Parser (Setasign) n'est plus fourni avec le plugin : sa licence ne permet pas de le publier.
  **Si vos bons sont des PDF compressés ou protégés**, garder une copie de `vendor/setasign/fpdi_pdf-parser/` **avant** de
  remplacer le dossier du plugin, puis la remettre au même endroit. Le détail est dans *Installation et mise à jour*.
- Quand ce module manque, le message d'erreur le dit et renvoie à la documentation.
- Signature de plusieurs bons : un PDF illisible, ou un PDF joint qui n'a pas pu être ajouté, est noté dans
  `plugin-gestion.log`.

Copier le dossier de la version prévue pour votre GLPI, puis choisir « Mettre à jour » et « Activer » dans **Configuration → Plugins**.

## 1.8.9 — 2026-12-07

**Mise à jour** : correctifs de sécurité. Aucune colonne nouvelle, mais les PDF des bons changent d'entité. Après la
copie des fichiers, cliquer « Mettre à jour » puis « Activer » dans *Configuration › Plugins*. La révision des
fichiers JS est montée : les navigateurs rechargent le nouveau script d'eux-mêmes.

Cette version ferme des accès aux bons, à leurs PDF et à leur signature : des comptes sans droit Gestion, ou limités
à d'autres entités, y arrivaient encore. Un technicien qui a les droits conseillés ne voit pas de différence. À
vérifier avant le déploiement : le profil du **compte de l'application tablette**, et la liste des utilisateurs
autorisés à déclencher la **signature déportée** (voir plus bas).

- **PDF des bons rangés dans l'entité du bon** : le document GLPI d'un bon signé (bon seul, bon + rapport RP,
  plusieurs bons fusionnés) et celui d'un bon ajouté en mode *Local* sont créés dans l'entité du ticket, ou dans celle
  du bon s'il n'a pas de ticket, sans récursivité. Ils étaient à l'entité racine, en récursif : tout profil qui a le
  droit *Documents* de GLPI les voyait tous. La mise à jour range de la même façon les documents déjà créés qu'un bon
  désigne. Un profil dont les entités ne couvrent pas celle du ticket ne voit plus ces PDF ; un bon sans ticket de
  l'entité racine n'est visible que depuis la racine.
- Un document partagé par des bons de plusieurs entités reste à la racine : une ligne le signale dans
  `plugin-gestion.log`, à chaque mise à jour, tant qu'il n'est pas rangé à la main.
- **Signer un bon** : la fenêtre de signature s'ouvre avec un droit sur les bons (*Gestion → Lecture*, *Documents à
  signer → Lecture* ou *Signer*) ou un droit du plugin RP qui y mène (rapport d'intervention, rapport d'atelier,
  page mobile), et l'accès au bon : son ticket lisible, ou à défaut son entité. Valider demande *Documents à signer →
  Signer* ; avec le rapport (bon + rapport, plusieurs bons + rapport), le droit de produire le rapport RP suffit
  aussi. Une demande de signature à distance relève, elle, de *Signature à distance → Créer*. Le bon seul vérifie
  l'accès au bon comme la fenêtre. Bon + rapport et plusieurs bons demandent le ticket lisible, sans repli sur
  l'entité, et ne signent que les bons de ce ticket. Un technicien limité à des sous-entités ne peut plus ouvrir ni
  signer un bon sans ticket de l'entité racine (il ne le voyait déjà pas dans la liste). Le numéro de bon envoyé doit
  être celui du bon contrôlé.
- **Application et tablette** : `bl_sign`, `combined_sign` et `bl_transport_dispatch` demandent au compte de
  l'application *Documents à signer → Signer* et l'accès au ticket ou à l'entité du bon. Sinon, réponse 403
  `missing_sign_right` ou `bl_access_denied`, et rien n'est signé ni envoyé (départ par transporteur compris).
  Jusqu'ici, la session ouverte par le jeton suffisait. **Donner ce droit au profil du compte de l'application avant
  la mise à jour.**
- **Application et tablette, préparation d'un bon** (`bl_prepare`) : jusqu'ici, la session ouverte par le jeton
  suffisait. N'importe quel compte enregistrait un bon à partir de n'importe quel chemin du serveur (`..` compris),
  toujours à l'entité racine, même marqué « signé » si l'application le demandait, et recevait l'id et le lien
  d'aperçu de n'importe quel bon à partir de son seul numéro. Maintenant :
  - enregistrer un bon (choisi dans la recherche, ou par son numéro s'il n'est pas encore dans GLPI) demande
    *Gestion → Créer* ou *Mettre à jour* ; la recherche, *Gestion* en Lecture, Créer ou Mettre à jour ; un compte
    sans aucun droit sur les bons est refusé partout. Refus : 403 `missing_gestion_right` ;
  - l'application peut donner le ticket (`ticket_id`) : il doit être modifiable par le compte (sinon 403
    `ticket_access_denied`) et le bon prend son entité. Sans ticket, le bon va dans l'entité active du compte, et
    non plus à la racine ;
  - bon *Local* : seulement un PDF du dossier des bons (`_plugins/gestion/Documents`), nom de fichier seul (sinon 422
    `invalid_local_path`). Bon *Sage* : un numéro de bon seulement (422 `invalid_sage_number`) ; un document absent
    de Sage ou illisible n'enregistre plus rien (422 `sage_document_unreadable`) ;
  - le champ `signed` envoyé par l'application est ignoré : un bon n'est jamais enregistré signé à la préparation, la
    signature passe par `bl_sign` ;
  - un bon déjà enregistré n'est renvoyé (id, lien d'aperçu) que si le compte peut lire son ticket ou a accès à son
    entité ; sinon 403 `bl_access_denied`, sans id.

  Chaque refus est noté dans `plugin-gestion.log`. **Donner aussi *Gestion → Créer* (ou *Mettre à jour*) au profil du
  compte de l'application**, sur les entités de ses clients : avec *Documents à signer → Signer*, la recherche, la
  préparation et la signature de la tablette marchent comme avant. La signature déportée demande en plus *Voir tous
  les tickets* (voir plus bas).
- **Application et tablette, bons d'un ticket et tracker** (`ticket_bls`, `bl_tracker`) : jusqu'ici, la session
  ouverte par le jeton suffisait. N'importe quel compte obtenait les bons et les liens d'aperçu de n'importe quel
  ticket, et le tracker de n'importe quel bon à partir de son numéro. Maintenant, il faut un droit sur les bons
  (*Gestion* en Lecture, Créer ou Mettre à jour, ou *Documents à signer* en Lecture ou Signer), sinon 403
  `missing_gestion_right`. `ticket_bls` demande en plus de pouvoir lire le ticket (403 `ticket_access_denied`).
  `bl_tracker` refuse le bon d'un client que le compte ne voit pas (403 `bl_access_denied`), même avec `refresh` ; un
  bon pas encore enregistré dans GLPI se lit toujours dans Sage. Le compte de l'application conseillé plus haut a
  déjà ces droits.
- **Signature déportée par tablette** (bouton *Demander la signature* des fenêtres de signature Gestion et RP, et
  tablettes, `device_*.php`). Avant : n'importe quel compte connecté, même Self-Service, pouvait créer une demande
  pour n'importe quel ticket et relire la signature reçue (image, nom et adresse mail du client). Le poste pouvait
  aussi afficher une signature envoyée directement par une tablette, ou par une autre tablette, au lieu de celle
  qu'il attendait. Côté tablette, le jeton suffisait : n'importe quel compte enregistrait une tablette, lisait les
  demandes de tous les clients, signait ou refusait à leur place. Maintenant :
  - le bouton et les deux pages qu'il appelle ne servent qu'aux utilisateurs de *Utilisateurs GLPI autorisés à
    déclencher*, pour un ticket qu'ils peuvent lire. Sinon, réponse 403 `remote_not_authorized` ou
    `ticket_access_denied`, et rien n'est créé ;
  - le poste ne relit que les demandes créées depuis sa propre session : jamais une signature directe, ni la demande
    d'un collègue ou d'une autre tablette. Signature déportée coupée : `request_poll.php` répond 503
    `remote_signature_disabled` (avant : une réponse vide) ;
  - les deux pages du poste suivent le module *Bons de livraison*, comme la carte et la tablette. Avant : elles
    demandaient le module *Signature à distance* (la signature par mail, une autre fonction) ; s'il était coupé, la
    carte s'affichait, mais *Demander la signature* était refusé, avec une page d'erreur de GLPI en guise de message.
    Maintenant : elles ne sont refusées que si le module *Bons de livraison* est coupé (403 `module_disabled`, message
    affiché dans la carte) ou la signature déportée coupée (503 `remote_signature_disabled`) ;
  - refus affichés en clair sous *Demander la signature*. Avant : la carte montrait la réponse brute du serveur, par
    exemple « HTTP 403: {"ok":false,"error":"module_disabled",…} », voire une page HTML entière. Maintenant : une
    phrase, par exemple « La signature déportée est désactivée dans la configuration du plugin Gestion (carte
    Signature déportée). ». Chaque refus des deux pages du poste porte une phrase en français, dans `message`, ou
    dans `error` quand il est déjà rédigé (« ID ticket manquant », « Appareil inconnu »…) ; les codes `error` et les
    statuts HTTP ne changent pas. La réponse complète reste dans la console du navigateur (F12). Une erreur
    inattendue ne renvoie plus son texte au navigateur : il va dans `plugin-gestion.log` ;
  - fenêtre RP (avec RP 3.3.8). Avant : sa carte *Signature déportée* suivait les propres tests de RP, et restait
    affichée quand le module *Bons de livraison* était coupé. Maintenant : elle suit la même règle que celle de
    Gestion. Module coupé, la fenêtre RP ne charge plus non plus le script de Gestion, comme les pages de Gestion :
    plus d'appel refusé (403) à `auto_associate_bl.php` à l'ouverture d'un ticket ;
  - le compte de la tablette doit avoir *Documents à signer → Signer* pour tous les `device_*.php` (403
    `missing_sign_right`). La tablette ne reçoit que les demandes des tickets que son compte peut lire : il lui faut
    le droit de GLPI *Voir tous les tickets* (onglet *Assistance* du profil, ligne *Tickets*) sur l'entité du client.
    Avant, aucun droit n'était demandé. Les autres demandes restent en attente, avec une ligne dans
    `plugin-gestion.log`. Signer, refuser ou signer en direct pour un ticket ou un bon que le compte ne voit pas
    répond 403 `ticket_access_denied` ou `bl_access_denied`, sans rien enregistrer ;
  - signature déportée coupée (*Activer la signature déportée* à Non). Avant : seule la réception des demandes
    (`device_poll_v2`) était refusée ; la tablette pouvait encore signer ou refuser une demande déjà affichée, et
    signer en direct. Maintenant : `device_submit_v2`, `device_refuse_v2` et `device_direct_sign` répondent aussi 503
    `remote_signature_disabled`, sans rien enregistrer, et la demande reste en attente. L'enregistrement des tablettes
    (`device_checkin`) et l'envoi d'un scan par mail (`device_send_invoice`) ne changent pas ;
  - appels depuis un navigateur (CORS). Avant : les `device_*` acceptaient toute origine (l'en-tête `Origin` reçu
    était renvoyé tel quel). Maintenant : même règle que les autres points d'entrée du plugin, l'origine donnée par la
    variable d'environnement `GLPI_API_CORS_ORIGIN`, toute origine (`*`) sans elle, et jamais les cookies du
    navigateur ;
  - `device_direct_sign` n'accepte plus que POST, comme `device_submit_v2` et `device_refuse_v2`. Avant : toute
    méthode était traitée comme un POST (un GET authentifié avec un corps JSON enregistrait la signature).
    Maintenant : 405 `method_not_allowed`, avant l'authentification et sans rien enregistrer ;
  - GLPI 12 : `device_submit_v2`, `device_refuse_v2`, `device_direct_sign` et `device_send_invoice` ouvrent une
    session temporaire, comme `device_poll_v2` et `device_checkin`. Avant : GLPI 12 enregistrait une connexion du
    compte de la tablette à chaque appel ;
  - un numéro de série de tablette de plus de 190 caractères, ou avec un caractère de contrôle, est refusé (400
    `invalid_serial`). Avant : erreur 500, ou tablette enregistrée sous ce numéro. Une référence de signature directe
    invalide : 400 `invalid_reference`. Le nom de la tablette est ramené à 255 caractères. Un champ envoyé en tableau
    compte comme vide (plus d'erreur 500 ni de « Array to string conversion ») ;
  - nom du signataire envoyé par la tablette (`device_submit_v2`, `device_direct_sign`) : avant, au-delà de 191
    caractères, erreur 500, la demande restait en attente, et la requête complète, signature comprise, partait dans
    `php-errors.log`. Maintenant, le nom est ramené à 191 caractères, et une adresse mail de plus de 191 caractères
    est ignorée ;
  - chaque refus, chaque nouvelle tablette et chaque changement de nom est noté dans `plugin-gestion.log` (WARN),
    avec le numéro de l'utilisateur ; les valeurs reçues y sont neutralisées (200 caractères au plus, caractères de
    contrôle remplacés par `?`).

  **À vérifier avant la mise à jour** : le profil du compte de la tablette a *Documents à signer → Signer* **et**,
  dans l'onglet *Assistance*, ligne *Tickets*, **Voir tous les tickets**, sur les entités de ses clients. Avant,
  aucun de ces droits n'était demandé. Sans *Voir tous les tickets*, la tablette s'enregistre toujours, mais ne
  reçoit plus aucune demande, sans message d'erreur : le poste attend 8 minutes, puis affiche « Aucune signature
  reçue », et `plugin-gestion.log` note « non transmise à la tablette ». Vérifier aussi que les techniciens qui
  demandent des signatures sont dans *Utilisateurs GLPI autorisés à déclencher* (*Configuration › Gestion*, carte
  *Signature déportée*). Rien ne change pour eux : sans cela, ils ne voyaient déjà pas la carte de la tablette.

  **Autres changements visibles** (signature déportée, 1.8.9) : module *Signature à distance* coupé et *Bons de
  livraison* allumé, la signature déportée marche maintenant (le poste était refusé). *Activer la signature déportée*
  à Non : la tablette ne peut plus ni signer, ni refuser, ni signer en direct ; une demande en cours reste en attente.
  Si la variable d'environnement `GLPI_API_CORS_ORIGIN` est définie sur le serveur, les `device_*` n'acceptent plus
  que cette origine, comme `bl_prepare` et `bl_sign` déjà : une tablette qui signe déjà par `bl_sign` n'est pas gênée.
  Sans cette variable (cas habituel), rien ne change.
- **Association automatique des BL** : elle ne se lance plus que pour un technicien, c'est-à-dire en interface
  standard avec *Gestion → Lecture* ou *Documents à signer → Lecture*. Un ticket créé par un client (interface
  simplifiée), par le collecteur de mails ou par une tâche automatique n'est plus associé à sa création, mais à sa
  première ouverture par un technicien (recharger l'onglet si besoin). Le client ne lance donc plus lui-même la
  recherche dans Sage. Un numéro de bon écrit dans le ticket est toujours rattaché, sans contrôle du client Sage :
  le technicien vérifie que c'est bien le bon de ce client.
- **Numéro de bon cité dans un ticket** (association automatique, et panneau qui propose de reprendre un bon pris par
  un autre ticket) : seul un bon que le technicien voit déjà est rattaché, proposé ou repris (son ticket lisible, ou
  à défaut son entité). Jusqu'ici, il suffisait d'écrire dans un suivi le numéro du bon d'un autre client : le bon
  passait sur ce ticket, et la reprise le faisait même changer d'entité. Un bon que Sage connaît mais pas encore GLPI
  est toujours rattaché comme avant.
- **GLPI servi à la racine du site** (sans dossier dans l'adresse, `https://glpi.exemple.fr/` par exemple) : sur la
  fiche d'un ticket et dans le planning, le script de Gestion appelait `/glpi/plugins/gestion/…`, une adresse qui
  n'existe pas (erreur 404). Trois effets. L'ouverture d'un ticket ne rattachait aucun bon : un numéro écrit dans un
  suivi ou une tâche ne l'était jamais (seuls ceux du titre et de la description l'étaient, à la création). C'est
  aussi à l'ouverture que se rattachent maintenant les tickets créés par un client, par mail ou par une tâche
  automatique (voir plus haut). Après l'ajout d'une tâche, la fenêtre de signature ne s'ouvrait pas toute seule.
  Dans le planning, un clic sur un numéro de bon n'ouvrait pas la signature. Maintenant, le script suit l'adresse de
  GLPI. GLPI installé dans un dossier (`/glpi`, par exemple) : rien ne change.
- **Liens d'aperçu des PDF** (onglet du ticket, fiche d'un bon, tablette, application) : ils sont signés avec un
  secret tiré de la clé de GLPI (`glpicrypt.key`), et non plus du chemin d'installation, qui se devinait. **Les liens
  d'aperçu déjà envoyés ne marchent plus** : recharger la page, ou relancer la préparation sur la tablette, en donne
  de nouveaux. Rien ne change quand `GLPI_PDF_PREVIEW_SECRET` est défini. Sans clé GLPI lisible, les aperçus par
  lien sont refusés.
- **PDF de Sage et recherche** : ouvrir un PDF de Sage dans GLPI, sans lien d'aperçu, demande *Gestion → Lecture* ou
  *Documents à signer → Lecture* ; chercher un PDF (ajout d'un bon), *Gestion* en Lecture, Créer ou Mettre à jour.
  Un numéro de bon n'accepte plus que des lettres, des chiffres, `_` et `-` (*BL206743*) : un autre est refusé, ou
  traité comme un bon introuvable. Sans adresse de l'API Sage dans la configuration (mode *Local*), aucun appel
  n'est fait : le numéro n'est plus pris pour un nom de serveur.
- **Aperçu d'un PDF de Sage ouvert depuis GLPI** (sans lien d'aperçu) : le droit Gestion ne suffit plus. Il faut
  aussi voir le bon : son ticket lisible, ou à défaut son entité, comme pour le signer. Un technicien limité à un
  client ne peut plus ouvrir le bon d'un autre client en tapant son numéro : il reçoit une erreur 403. Comme pour la
  signature, un bon sans ticket de l'entité racine (ajouté par la recherche rapide, par exemple) ne s'ouvre que si
  l'entité racine est dans vos entités actives. Un bon pas encore enregistré dans GLPI (aperçu avant son ajout) ne
  s'ouvre que pour qui peut enregistrer des bons : *Gestion → Créer* ou *Mettre à jour*, ou *Ajout de documents à
  signer → Mettre à jour*. Chaque refus est noté dans `plugin-gestion.log`, avec sa raison. Rien ne change pour les
  liens d'aperçu (tablette, fenêtre de signature, fiche d'un bon, application).
- **Dans le ticket** : la liste des bons non signés demande de pouvoir lire le ticket, et en plus, pour **Lier des
  documents**, *Ajout de documents à signer* en Lecture ou Mettre à jour ; pour la signature à l'ajout de tâche,
  *Documents à signer* ou *Gestion* en Lecture, ou être dans *Technicien(s) autorisé(s)*. L'onglet **Signatures
  (BL)** revérifie *Documents à signer → Lecture* et le module **Bons de livraison**, même ouvert par son adresse.
  La carte *Signature à distance en attente* ne s'affiche qu'à qui a cet onglet ou le droit *Signature à distance*.
- **Enregistrer les bons liés à un ticket** (bouton *Lier des documents*) : l'enregistrement demande maintenant
  *Ajout de documents à signer → Mettre à jour* et le droit de modifier le ticket. Jusqu'ici, n'importe quel compte
  connecté, même Self-Service, pouvait délier les bons non signés de n'importe quel ticket, puis rattacher à son
  propre ticket le bon d'un autre client. Un bon déjà connu ne se rattache plus que s'il est accessible (son ticket
  lisible, ou à défaut son entité) ; sinon le message dit seulement qu'il est déjà associé à un autre ticket, sans
  en donner le numéro. Décocher un bon ne délie plus que la ligne de ce ticket : une ligne du même nom sur le ticket
  d'un autre client (ancien doublon sans numéro de bon) était déliée aussi.
- **Signature à distance d'un bon** : la demande ne part que pour un bon accessible (ticket lisible ou entité du bon),
  y compris quand le bon est retrouvé par son nom.
- **Fenêtre de signature** : elle ne propose plus les adresses ni les tâches d'un ticket que l'utilisateur ne peut pas
  lire. Dans la liste des bons, le bouton **Signer** passait le numéro du bon à la place de celui du ticket ;
  corrigé.
- **Aperçu d'un PDF de Sage**, suite : un numéro suivi d'autre chose (*BL306001-x*, *bl306001_*) désigne le bon
  BL306001, comme ailleurs dans le plugin. Il passe donc par le même contrôle d'accès que ce bon. Jusqu'ici, il
  était traité comme un bon pas encore enregistré.
- **Lier des documents en mode *Local*** : seul un PDF du dossier des bons (`_plugins/gestion/Documents`) est
  accepté, comme dans la liste proposée. Un autre chemin, ou un fichier absent, est ignoré et noté dans
  `plugin-gestion.log`. Jusqu'ici, le chemin envoyé devenait tel quel celui du document GLPI créé.
- **Lier des documents en mode *Sage*** : le tracker lu dans le PDF de Sage est enregistré tel quel. Avant, il était
  recopié sans précaution dans la requête d'enregistrement : une apostrophe (*PI d'EC*) donnait une erreur 500 et
  arrêtait l'enregistrement des bons suivants, un antislash disparaissait (*C:\TEMP* devenait *C:TEMP*), et un PDF de
  Sage piégé pouvait modifier la requête : remplir une autre colonne du bon, ou ajouter une autre ligne, avec des
  données lues ailleurs dans la base. Le message « Tracker : … » affiché après l'ajout montre maintenant le texte du
  PDF tel quel, sans interpréter le HTML qu'il contient. Si l'enregistrement d'un bon échoue (tracker de plus de 255
  caractères, par exemple), le message « Erreur lors de l'ajout » s'affiche, une ligne est notée dans
  `plugin-gestion.log` et les autres bons sont enregistrés. Avant : erreur 500.
- **Ajouter un bon** (bouton *Ajouter*, fiche d'un nouveau bon) : l'enregistrement demande maintenant *Gestion* en
  Créer ou Mettre à jour, comme le bouton. Jusqu'ici, n'importe quel compte connecté, même Self-Service, pouvait
  créer un bon pour n'importe quel ticket ou client, et le marquer signé. Le ticket choisi doit être modifiable, et le
  bon prend son entité. Sans ticket, l'entité doit être une de vos entités actives. En mode *Local*, seul un PDF du
  dossier des bons (`_plugins/gestion/Documents`) est accepté ; un autre chemin, ou un fichier absent, est refusé et
  noté dans `plugin-gestion.log`. Un numéro de Sage suit le format habituel (*BL206743*). Le bon n'est enregistré
  signé que si la liste l'annonce signé, et avec *Documents à signer → Signer*. Bon déjà enregistré pour un ticket
  ou un client que vous ne voyez pas : avant, « Document déjà existant : Gestion - ID n » (avec « (déjà signé) »
  pour un bon signé) et le lien vers sa fiche ; maintenant, « Ce BL est déjà enregistré pour un ticket ou un client
  auquel vous n'avez pas accès. », comme l'ajout rapide, sans numéro ni lien, et le refus est noté dans
  `plugin-gestion.log`. Un bon que vous voyez (son ticket lisible, ou à défaut son entité) garde le message habituel.
- **Ajout rapide d'un bon** (*Signature BL* de la liste, *Signer le BL* du bouton Scanner / Rechercher, lien BL du
  planning) : mêmes règles que *Ajouter*. Jusqu'ici, n'importe quel compte avec *Gestion → Créer* pouvait enregistrer
  un bon pour le ticket d'un autre client, et en mode *Local* n'importe quel chemin du serveur devenait un document
  GLPI, rangé à la racine en récursif. Maintenant : le ticket doit être modifiable, et le bon prend son entité ; sans
  ticket, le bon prend votre entité active (il allait à l'entité racine). Seul un PDF du dossier des bons est
  accepté, et son document est créé dans l'entité du bon, sans récursivité. Un numéro de Sage suit le format
  habituel. Un bon déjà enregistré pour un ticket ou un client que vous ne voyez pas n'est plus renvoyé (ni son
  numéro, ni son ticket). Ce chemin n'enregistre jamais un bon signé. Chaque refus est noté dans `plugin-gestion.log`.
- **Bouton Scanner / Rechercher** (accueil) : un bon déjà dans GLPI pour un ticket ou un client que vous ne voyez
  pas n'est plus montré. Avant : à partir de son numéro, son nom, son état (*Signé*, *À signer*), le numéro de son
  ticket et le bouton vers sa fiche ; maintenant : rien de ce bon. Si vous avez tapé son numéro complet et que rien
  d'autre n'est trouvé, la fenêtre affiche « Ce BL est déjà enregistré pour un ticket ou un client auquel vous
  n'avez pas accès. ». Même règle que *Ajouter* : son ticket lisible, ou à défaut son entité.
- **Recherche des PDF** (ajout d'un bon) : en mode *Local*, la liste ne propose plus que les PDF du dossier des bons
  (`_plugins/gestion/Documents`). Elle proposait aussi les PDF signés (*DocumentsSigned*), les sous-dossiers et les
  fichiers temporaires, que l'ajout refuse maintenant.
- **Bon de Sage introuvable ou illisible** à l'ajout (*Ajouter*, ajout rapide, *Lier des documents*) : un message
  clair, « Document Sage … introuvable ou illisible », et une ligne dans `plugin-gestion.log`. Avant : erreur 500 sur
  *Ajouter* et *Lier des documents* ; l'ajout rapide enregistrait quand même le bon, sans le nom du client.
- **Modifier la fiche d'un bon** : l'enregistrement ne change plus que le client et le ticket. Le nouveau ticket doit
  être modifiable, et la nouvelle entité une de vos entités actives ; sinon, erreur 403. Jusqu'ici, un envoi forgé
  changeait aussi la signature, le document ou le PDF du bon, et pouvait viser le ticket d'un autre client.
- **Action de masse « Modifier » de la liste des bons** (et API de GLPI) : *Signé*, *Date de signature* et *Users*
  (le technicien de la signature) ne changent qu'avec *Documents à signer → Signer*. Avant, *Gestion → Mettre à
  jour* suffisait pour marquer un bon signé. Sans ce droit, ces champs sont ignorés, avec un message, et le bon compte
  en échec s'il n'y avait rien d'autre à modifier. Les autres champs (commentaire, tracker…) ne changent pas. Un
  changement d'entité doit viser une de vos entités actives ; par l'API, un changement de ticket, un ticket que vous
  pouvez modifier.
- **Url du document** n'est plus proposé dans l'action de masse. Le PDF et le document d'un bon (et, par l'API, son
  numéro, son fichier et sa source) ne changent plus que par les traitements du plugin, administrateurs compris.
  Avant, on pouvait faire pointer son bon vers le PDF d'un autre client, puis se le renvoyer par mail.
- **API de GLPI** : un bon ne s'ajoute plus par l'API, même pour un administrateur. Avant, un bon ajouté ainsi
  échappait à tous les contrôles de l'ajout (fichier, numéro, client, signature). Les bons s'ajoutent par la liste
  Gestion, le planning ou le ticket.
- Ajout d'un bon : un champ envoyé en tableau n'écrit plus « Array to string conversion » dans `php-errors.log`.
- **Signer un bon local** quand *Conservation du PDF non signé après la signature* est à Non : l'ancien PDF (non
  signé, ou déjà signé si on signe de nouveau) n'est supprimé qu'une fois le nouveau PDF signé écrit. Si l'écriture
  échoue, l'ancien PDF et son document restent en place. Avant, ils étaient déjà supprimés.
- Profils : ouvrir l'onglet Gestion d'un autre profil ne change plus les droits de votre propre session.
- **Mail client : domaines à ne pas proposer** (réglage de la signature à distance, commun à RP et Gestion). Avant :
  deux domaines y étaient posés d'office à la première mise en service ; maintenant : la liste est vide, à remplir
  avec vos domaines internes. Un réglage déjà enregistré ne change pas.
- **Fenêtre de signature** : la fonction `isCurrentUserAuthorized()`, déclarée à chaque affichage, est retirée : deux
  affichages dans la même requête (fenêtre de Gestion puis de RP, par exemple) pouvaient donner l'erreur « Cannot
  redeclare ». La liste du comptoir (*Facturation comptoir*, utilisateurs autorisés) se lit comme celle de la
  signature déportée : seuls les numéros d'utilisateur comptent. La carte *Signature déportée* ne lit plus deux
  réglages qu'aucune installation ne crée (`enable_remote_signature`, `remote_allowed_users`) : ils valaient toujours
  « autorisé ». Rien ne change à l'écran.
- **Documentation API intégrée** (bouton *Voir la documentation API*) : `bl_prepare` n'annonce plus le champ `signed`
  ni un dossier quelconque ; `ticket_id`, les droits et les refus de `bl_prepare` et des tablettes (`device_*`) y sont
  décrits, comme dans `docs/administrateur/api.md`, avec le 503 de `device_submit_v2`, `device_refuse_v2` et
  `device_direct_sign`, le 403 `module_disabled`, le 405 de `device_direct_sign` et la règle CORS des tablettes.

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
- **Documentation** : https://jcd-glpi-plugins.github.io/gestion/
  (guides utilisateur, administrateur et développeur).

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
- CI : syntaxe sur PHP 8.3 à 8.5, installation réelle dans GLPI 12.0.1, chargement de chaque classe,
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

## 1.9.0, ancienne numérotation de GLPI 12 — 2026-10-12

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
  `ticket_bls`) ouvrent une session temporaire, comme l'API de GLPI : GLPI 12 enregistre sinon une connexion par appel
  dans l'historique de l'utilisateur. Les endpoints de signature qui rejouent la page de traitement (`bl_sign`,
  `combined_sign`, `bl_transport_dispatch`) gardent une session enregistrée, nécessaire à cette page. Depuis la 1.8.9,
  les autres endpoints de la tablette (`device_submit_v2`, `device_refuse_v2`, `device_direct_sign`,
  `device_send_invoice`) ouvrent eux aussi une session temporaire.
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
