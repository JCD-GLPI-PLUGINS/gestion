---
title: Dépannage
parent: Guide administrateur
nav_order: 6
---

# Dépannage

## Par où commencer

1. **Le journal du plugin** : `files/_log/plugin-gestion.log`. Chaque signature, envoi de mail, erreur de Sage ou de
   fichier y est écrite, avec son contexte.
2. **Le journal PHP de GLPI** : `files/_log/php-errors.log`.
3. **Les journaux des mails** : `files/_log/mail.log` et `mail-error.log`.
4. **Le journal de la signature à distance** : `files/_log/plugin-gestion-esign.log` (demandes, relances, preuves).

## Les cas les plus courants

| Symptôme | Cause probable | Que faire |
|---|---|---|
| Pas d'onglet **Signatures (BL)** dans les tickets | Droit *Documents à signer → Lecture* absent | [Droits](droits.md) |
| « Accès refusé » à l'ouverture de la fenêtre de signature ou à la validation | Ouverture : aucun droit sur les bons (*Gestion → Lecture*, *Documents à signer → Lecture* ou *Signer*) ni droit RP qui y mène, ou ticket du bon illisible et entité du bon hors du profil. Validation : pas de *Documents à signer → Signer* (avec le rapport, le droit de produire le rapport RP suffit) ; bon seul : ticket illisible et entité hors du profil ; bon + rapport ou plusieurs bons : ticket illisible | [Droits](droits.md), partie *Accès à un bon* |
| L'application ou la tablette reçoit une erreur 403 `missing_sign_right` ou `bl_access_denied` | Le compte de l'application n'a pas *Documents à signer → Signer*, ou pas accès au ticket ni à l'entité du bon (exigé depuis la 1.8.9) | Compléter le profil du compte : [API et applications](api.md) |
| Après la mise à jour 1.8.9, un aperçu de bon ne s'ouvre plus | Le lien a été signé avec l'ancien secret | Recharger la page, ou relancer la préparation sur la tablette |
| Un technicien reçoit une erreur 403 en ouvrant l'aperçu d'un bon | Le bon est d'une entité qu'il ne voit pas, ou n'est pas encore dans GLPI et il n'a pas le droit d'enregistrer des bons | Normal. Sinon, vérifier ses entités et ses droits Gestion ; la raison est dans `plugin-gestion.log` (`[view_pdf]`) |
| Tous les aperçus par lien sont refusés (tablette, signature à distance, onglet du ticket) | Clé de GLPI (`glpicrypt.key`) absente ou illisible, et pas de `GLPI_PDF_PREVIEW_SECRET` | Rétablir la clé de GLPI : [API et applications](api.md), *Les liens d'aperçu* |
| Un utilisateur ne voit plus le PDF d'un bon après la mise à jour 1.8.9 | Le document est maintenant dans l'entité du ticket (ou du bon), sans récursivité | Lui donner accès à cette entité, si c'est voulu |
| Dans `plugin-gestion.log` : « 1.8.9 : document … laissé en racine récursive » | Ce PDF est désigné par des bons de plusieurs entités : la mise à jour ne choisit pas | Ranger le document à la main dans la bonne entité (**Gestion → Documents**) ; la ligne revient à chaque mise à jour tant qu'il reste à la racine en récursif |
| Un numéro de bon écrit dans le ticket n'est pas rattaché tout seul | Ticket créé par le client, par mail ou par une tâche : l'association attend l'ouverture par un technicien | Ouvrir le ticket avec un profil technicien, puis recharger l'onglet |
| Aucun bon trouvé à la recherche | Aucune source active, ou Sage injoignable (message « Sage est injoignable ») | Carte *Gestion* : recherche locale, connexion Sage ; tester l'URL et le jeton Sage |
| « Erreur lors de l'ajout » après **Lier des documents** | Le bon n'a pas pu être enregistré (par exemple un tracker de plus de 255 caractères dans le PDF de Sage) ; les autres bons cochés le sont | La raison est dans `plugin-gestion.log` : ligne `[ticket.form]` « bon … non enregistré » |
| Le champ du jeton Sage le signale illisible ; « Secret illisible » dans le journal | La clé de chiffrement de GLPI a changé ou a été perdue | Ressaisir le jeton, sauvegarder |
| La signature recouvre du texte, ou tombe à côté | Positions réglées pour un autre modèle de bon | [Positionnement des éléments](configuration.md) : X depuis la gauche, Y depuis le bas, en millimètres, sur la dernière page |
| « ce PDF est compressé ou protégé, et le module FPDI PDF-Parser n'est pas installé » | Module payant absent, souvent effacé par une mise à jour du plugin | [Installer le module](installation.md#module-pdf-fpdi-pdf-parser-facultatif-payant) |
| « Fichier introuvable sur le disque » | Le document GLPI pointe vers un fichier absent (ancien bon, dossier déplacé) | Vérifier `files/_plugins/gestion/` ; rattacher de nouveau le bon |
| La signature s'arrête avec un message de dossier | Le dossier *client / année / mois* n'a pas pu être créé | Droits d'écriture du serveur web sur `files/_plugins/gestion/` |
| Le mail au client ne part pas | *Envoi des PDF par mail* sur Non, case non cochée, ou adresse vide | Carte *Gestion* ; `mail-error.log` |
| Le client ne reçoit pas le lien de signature à distance | Notifications de GLPI coupées (le lien est alors montré au technicien), ou adresse erronée | Activer les notifications ; **Relancer** depuis le bloc en attente du ticket |
| Le lien de signature n'est plus valable, ou ne s'ouvre pas chez le client | Lien expiré, annulé ou remplacé par une relance ; *URL de l'application* de GLPI injoignable de l'extérieur | Renvoyer une demande ; **Configuration → Générale**, *URL de l'application* |
| Pas de relance, des demandes jamais expirées | La tâche automatique **esign** ne tourne pas | **Configuration → Actions automatiques** |
| Un bon signé avant le 16/11/2026 affiche une heure de signature en retard d'une ou deux heures | Signé seul, depuis une application ou une tablette, il était daté à l'heure du serveur (UTC) | Rien à faire : les signatures suivantes sont datées à l'heure locale ; l'heure enregistrée des anciens bons n'est pas modifiée |
| Aucune tablette dans la fenêtre de signature | Signature déportée inactive, utilisateur non autorisé, ou tablette bannie ; dans la fenêtre RP, module **Bons de livraison** coupé (depuis RP 3.3.8, la carte suit la règle de Gestion) | [Tablettes](options.md) |
| La carte *Signature déportée* affiche « Utilisateur non autorisé à déclencher une signature sur tablette… » ou « Ticket introuvable ou non accessible » (avant la 1.8.9 : « HTTP 403: » suivi de la réponse brute, avec `remote_not_authorized` ou `ticket_access_denied`) | Utilisateur hors de *Utilisateurs GLPI autorisés à déclencher*, ou ticket qu'il ne peut pas lire (exigé depuis la 1.8.9) | [Tablettes](options.md) ; la ligne `[remote-sign]` de `plugin-gestion.log` donne la raison |
| La carte *Signature déportée* affiche « Le module « Bons de livraison » est coupé… » ou « La signature déportée est désactivée… » | Le module **Bons de livraison**, ou *Activer la signature déportée*, a été coupé pendant que la fenêtre de signature était ouverte (sinon la carte ne s'affiche pas) | Rallumer, si c'est voulu (carte *Activation des modules*, ou [Tablettes](options.md)), puis recharger la page |
| La carte *Signature déportée* affiche « Erreur du serveur… » ou « Session expirée ou accès refusé : rechargez la page » | Erreur inattendue du serveur, ou session GLPI expirée | Recharger la page. Sinon, la console du navigateur (F12, ligne « [gestion] signature déportée ») donne le code et la réponse complète du serveur ; le détail est dans `plugin-gestion.log` (`[remote-sign]`) ou `php-errors.log` |
| La demande reste « En attente de la tablette… » (après une mise à jour vers la 1.8.9 : plus aucune demande n'arrive) | Le compte de la tablette ne peut pas lire ce ticket : la demande ne lui est pas transmise. Le plus souvent, son profil n'a pas le droit de GLPI *Voir tous les tickets* (exigé depuis la 1.8.9), ou pas l'entité du client | Donner au profil du compte de la tablette **Voir tous les tickets** (onglet *Assistance*, ligne *Tickets*) **et** l'entité du client ; `plugin-gestion.log` : « non transmise à la tablette » |
| La tablette reçoit une erreur 403 `missing_sign_right` ou `ticket_access_denied`, ou 400 `invalid_serial` | Compte de la tablette sans *Documents à signer → Signer*, ou sans *Voir tous les tickets* sur l'entité du client ; numéro de série trop long ou avec un caractère de contrôle | [API et applications](api.md), *Tablettes : signature déportée* |
| La tablette reçoit une erreur 503 `remote_signature_disabled` en signant ou en refusant | *Activer la signature déportée* est à Non : depuis la 1.8.9, la tablette ne peut plus ni signer, ni refuser, ni signer en direct ; la demande reste en attente | Rallumer la signature déportée, si c'est voulu : [Tablettes](options.md) |
| L'application tablette reçoit une erreur 405 `method_not_allowed` en signant en direct (depuis la 1.8.9) | Elle appelle `device_direct_sign.php` avec une autre méthode que POST : depuis la 1.8.9, seul POST est accepté, comme pour `device_submit_v2.php` | Faire envoyer la signature en POST : [API et applications](api.md) |
| Une page web qui appelle les `device_*` est bloquée par le navigateur (erreur CORS) depuis la 1.8.9 | La variable d'environnement `GLPI_API_CORS_ORIGIN` du serveur donne une autre origine : les `device_*` n'acceptent plus que celle-là, comme les autres points d'entrée | Mettre l'adresse de la page dans `GLPI_API_CORS_ORIGIN` : [API et applications](api.md) |
| Fiches ticket ou utilisateur en erreur après une mise à jour | Cache de GLPI à vider | `php bin/console cache:clear` (voir [Installation](installation.md)) |
| Un ancien comportement persiste après une mise à jour | Le navigateur garde l'ancien script | La révision des fichiers JS est montée à chaque correction : recharger la page suffit en général |

## Les signatures hors ligne

Une signature validée sans réseau est gardée dans le navigateur de l'appareil et renvoyée au retour du réseau. Si un
technicien signale une signature « perdue », elle attend peut-être encore sur son téléphone : il suffit qu'il ouvre
GLPI sur cet appareil. Côté serveur, la table `glpi_plugin_gestion_offline_queue` retient chaque signature rejouée,
pour qu'un rejeu ne signe pas deux fois (ni n'envoie deux mails) quand la première tentative avait en fait abouti ;
ses incidents vont au journal du plugin (« File hors-ligne : … »).
