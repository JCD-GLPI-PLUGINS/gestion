---
title: Configuration du plugin
parent: Guide administrateur
nav_order: 3
---

# Configuration du plugin

**Où :** Configuration → Générale → onglet **Gestion BL** (ou Configuration → Plugins → clic sur le plugin). Une seule
page, faite de cartes ; le bouton **Sauvegarder**, en bas à droite, enregistre les réglages. Ce guide suit l'ordre des cartes ; la
signature sur tablette, le comptoir et la signature à l'ajout de tâche ont leur page :
[Tablettes, comptoir, tâches](options.md).

## Carte Activation des modules

![La carte Activation des modules](../images/admin_config_modules.png)

| Case | Effet si elle est décochée |
|---|---|
| **Bons de livraison** | Tout ce qui touche aux bons et documents à signer disparaît (ticket, listes, boutons, application, tablette, signature à l'ajout de tâche, comptoir) ; la signature à distance est coupée avec. |
| **Signature à distance** | Le bouton **Faire signer à distance**, la liste des demandes, sa carte, l'envoi groupé et les relances disparaissent ; les demandes en attente sont annulées, après confirmation. Demande **Bons de livraison**. |

Tous deux allumés d'origine. Un module coupé disparaît partout et ses lignes de droits sont grisées dans les profils ;
ses données restent. Pas à pas : [Accueil et modules](modules.md).

## Carte Bons de livraison

![La carte Bons de livraison](../images/admin_config_gestion.png)

Pour les relances et le lien de signature, voir la carte [Signature à distance](#signature-à-distance).

| Réglage | Effet |
|---|---|
| **Affichage du PDF après signature** | Oui : le PDF signé s'ouvre à l'écran juste après la validation. |
| **Envoi des PDF par mail** | Oui : la fenêtre de signature propose une carte **Mail client** (adresse et case *Envoyer le PDF par email*). Le mail utilise le **modèle** choisi plus bas. |
| **Mode d'envoi mail au client (Rapport + BL)** | Pour la signature d'**un** bon avec le rapport : un seul mail avec un PDF fusionné, ou deux mails séparés. Une signature **groupée** (plusieurs bons + rapport) part toujours en un seul mail. |
| **Joindre le rapport signé lors d'une signature « BL seul »** | Oui : le rapport déjà signé est ajouté au PDF du bon, sans être refait ni resigné. |
| **Signature sur ticket sans tâche (rapport impossible)** | Avec le plugin RP, quand le ticket n'a aucune tâche : afficher un message et un bouton **Signer le BL seul**, ou bloquer en exigeant une tâche. |
| **Association automatique des BL aux tickets** | Oui : les numéros **BL + 6 chiffres** écrits dans un ticket sont rattachés tout seuls, à la création et à l'ouverture du ticket (bons de Sage). Seulement par un technicien : interface standard et *Gestion* ou *Documents à signer* en Lecture. Un ticket créé par un client, par mail ou par une tâche automatique est associé à sa première ouverture par un technicien. Le client Sage du bon n'est pas comparé à l'entité du ticket. Un bon déjà enregistré n'est rattaché que s'il n'a pas de ticket et qu'il est visible du technicien (son entité). |
| **Modèle de notification** | Le modèle GLPI du mail au client (*Gestion Mail PDF*, créé à l'installation). Balises : `##gestion.document##` (le ou les bons signés) ; avec **Renvoyer par mail** seulement, `##gestion.id##`, `##gestion.tracker##` et `##gestion.url##`. Voir [Modèles de mails](#modèles-de-mails). |
| **Envoi vers la GED par mail** | GED : gestion électronique de documents. Cette adresse reçoit une copie de chaque PDF signé. Vide : rien. |
| **Envoi facture par mail** | Destinataires des documents scannés depuis la tablette. Plusieurs adresses séparées par une virgule, un point-virgule ou une espace : la première en destinataire, les autres en copie. |
| **Modèle du mail « Facture scannée »** | Le modèle GLPI de ce mail (*Facture scannée depuis la tablette*, créé par le plugin). Balises : `##facture.fichier##`, `##facture.date##`. Sans modèle choisi, le plugin envoie son texte d'origine. |
| **Conservation du PDF non signé après la signature** | Non : après la signature d'un bon **seul** venu du dossier local, l'original non signé et son document GLPI sont supprimés. La signature groupée (plusieurs bons, ou bons + rapport) garde toujours l'original. |
| **Autoriser la connexion à Sage local** | Oui : affiche la carte **Connexion Sage Local** (adresse de l'API, jeton, recherche des documents dans Sage). |
| **Recherche de documents dans le dossier local GLPI** | Activé : la recherche des bons (*Ajouter*, *Signature BL*, planning) propose aussi les PDF du dossier des bons du serveur, `files/_plugins/gestion/Documents/`, sans ses sous-dossiers. La recherche de l'API (`bl_prepare.php?q=`) parcourt encore tout `files/_plugins/gestion/` ; un bon trouvé hors de `Documents` y est ensuite refusé à la préparation (`invalid_local_path`). |
| **API application tierce** | État des API de GLPI (High-Level, legacy) et lien vers la documentation des API du plugin : voir [API et applications](api.md). |

### Connexion à Sage

Dans **Connexion Sage Local**, cochez **Autoriser la connexion à Sage local** pour afficher l’URL, le jeton et l’option de recherche. Le jeton enregistré est chiffré et masqué. Pour le changer, cliquez sur **Modifier ou effacer le jeton**, saisissez le nouveau jeton et sauvegardez. Laissez le champ vide après avoir autorisé sa modification pour le retirer.

![La carte Connexion Sage Local](../images/admin_config_sage.png)

## Signature à distance

![La carte Signature à distance](../images/admin_config_distance.png)

Réglages communs avec le plugin RP. Le module lui-même s'allume ou se coupe dans la carte **Activation des
modules**.

| Réglage | Effet |
|---|---|
| **Signature à distance : validité du lien (jours)** | Durée de validité du lien envoyé au client (7 d'origine). Passé ce délai, la demande est marquée *Expirée*. |
| **Signature à distance : nombre de relances automatiques** | Nombre de relances par e-mail tant que le client n'a ni signé ni refusé (2 d'origine ; 0 : aucune). |
| **Signature à distance : relance tous les (jours)** | Jours entre deux relances (2 d'origine) ; la première part après ce même délai. |
| **Mail client : domaines à ne pas proposer** | Vos domaines internes, séparés par une virgule (`exemple.fr, autre-societe.fr`). Leurs adresses ne sont jamais proposées dans **Mail client** ; une adresse se saisit toujours à la main. Vide à l'installation. |
| **Signature à distance : mail de demande de signature** | Le modèle de notification GLPI du mail qui porte le lien de signature (et des relances). |
| **Signature à distance : mail du code de validation** | Le modèle du mail qui porte le code à 6 chiffres. |
| **Signature à distance : mail de copie des documents signés** | Le modèle du mail qui apporte au client ses documents signés (envoi groupé, s'il demande une copie). |
| **Signature à distance : mail d'avis au technicien** | Le modèle du mail reçu par le technicien : document signé, signature refusée, envoi groupé terminé. |

Les quatre modèles sont créés par le plugin (*Signature à distance : demande de signature*, *… : code de validation*,
*… : copie des documents signés*, *… : avis au technicien*). Ils se modifient dans **Configuration → Notifications → Modèles de notifications** ;
vous pouvez aussi en choisir d'autres. Sans modèle choisi, le plugin envoie son texte d'origine.

| Balise | Mail | Contenu |
|---|---|---|
| `##signature.lien##` | demande | L'adresse de la page de signature. |
| `##signature.documents##` | tous | Le ou les documents. |
| `##signature.technicien##` | demande, copie, avis | Le technicien qui envoie la demande. |
| `##signature.destinataire##` | demande, copie, avis | Le nom du client, s'il est connu (vide sinon). |
| `##signature.validite##` | demande | La date et l'heure de fin de validité du lien. |
| `##signature.rappel##` | demande | Rempli pour une relance : `##IFsignature.rappel##Rappel : ##ENDIFsignature.rappel##`. |
| `##signature.code##` | code | Le code à 6 chiffres. |
| `##signature.duree##` | code | La durée de validité du code, en minutes. |
| `##signature.liste##` | copie | La liste des documents signés. |
| `##signature.sujet##`, `##signature.titre##` | avis | Le sujet et le titre de l'avis. |
| `##signature.message##` | avis | Ce qui s'est passé : document, ticket, motif du refus. |
| `##ticket.id##`, `##ticket.title##` | tous | Le numéro et le titre du ticket. |
| `##ticket.url##` | avis | L'adresse du ticket (vide si l'avis porte sur plusieurs tickets). |

{: .note }
Ces réglages sont **communs aux plugins RP et Gestion** : modifiés dans l'un, ils valent pour l'autre. Avec un seul
des deux plugins, ils se règlent dans sa configuration.

Dans la page de configuration de Gestion, ces réglages sont dans la carte **Signature à distance**. Quand
**Envoi des PDF par mail** est sur Non, la fenêtre de signature garde une carte **Mail client** réduite à l'adresse
et au bouton **Faire signer à distance**.

## Modèles de mails

![La carte Modèles de mails](../images/admin_config_modeles.png)

En bas de la page, cette carte montre les modèles du plugin (mail au client, facture scannée et signature à distance) et leur état. Un clic sur le nom ouvre le modèle.

| État | Ce que ça veut dire |
|---|---|
| **À jour** | Le texte est celui du plugin. S'il change dans une prochaine version, il sera remplacé à la mise à jour. |
| **Modifié, texte conservé** | Vous avez changé le texte : les mises à jour n'y touchent pas. **Reprendre le nouveau modèle** remet celui du plugin et efface vos changements. |

**Ajouter votre logo.** Les modèles livrés n'ont ni logo ni nom de société. Pour chaque modèle :

1. **Configuration → Notifications → Modèles de notifications**, ouvrez le modèle, puis sa traduction.
2. Dans le texte HTML, cliquez dans la case vide à gauche du titre et insérez l'image.
3. Réglez sa taille, puis enregistrez. L'image part dans le mail : le client la voit sans se connecter.

Ajoutez de la même façon un nom ou une phrase, par exemple sous **Cordialement,**. Les mails vers la GED et celui du
règlement comptoir gardent leur texte simple : ils n'ont pas de modèle.

## Positionnement des éléments

Où le plugin écrit sur le bon, en **millimètres** : **X** depuis le bord gauche, **Y** depuis le **bas** de la page.
Tout est écrit sur la **dernière page** du bon. Une valeur à **0** masque l'élément.

![Le positionnement des éléments](../images/admin_config_position.png)

| Élément | Réglages (valeurs à l'installation) |
|---|---|
| Image de la signature | X 36, Y 44, largeur 50 |
| Nom du signataire | X 20, Y 56,5 |
| Date de signature | X 20, Y 51,3 |
| Nom du technicien | X 145, Y 37 |

Chaque modèle de bon a sa mise en page : faites un essai sur un vrai bon de chaque modèle avant de généraliser, pour
que la signature ne recouvre pas de texte.

## Configuration de l'affichage

![La configuration de l'affichage](../images/admin_config_affichage.png)

| Réglage | Effet |
|---|---|
| **Prévisualisation du PDF avant signature** | Oui : le bon s'affiche dans la fenêtre de signature (plus lent sur un gros PDF). |
| **Nombre d'éléments maximum à afficher par requête** | Sans effet aujourd'hui (réglage historique, lu nulle part). |
| **Affichage du formulaire dans un modal** | Un formulaire du catalogue de services de GLPI. Sur la fiche d'un bon **sans ticket**, un bouton **Générer un formulaire** l'ouvre dans une fenêtre, pour créer le ticket. Vide : pas de bouton. |

## Bibliothèques

**Mode de recherche par défaut** : la source interrogée en premier quand on cherche un bon, **Local** ou **Sage
Local** (proposé quand la connexion à Sage est autorisée).

![La carte Bibliothèques](../images/admin_config_bibliotheques.png)

### Où sont rangés les PDF signés

![La carte Dossiers d’enregistrement du Site](../images/admin_config_dossiers.png)

Les PDF signés sont rangés sous `files/_plugins/gestion/`, en `<dossier>/<client>/<année>/<mois>` (mois en toutes
lettres, sans accent : *janvier*, *fevrier*…). Le dossier est `DocumentsSigned`, sauf si un autre est déclaré dans la
carte **Dossiers d'enregistrement du Site** avec le rôle *Dossier de destination (Dépôt local)*. Cette carte n'apparaît
qu'une fois la connexion à Sage configurée (jeton enregistré).

Dans GLPI, le PDF signé devient un **document** de l'entité du ticket (celle du bon s'il n'a pas de ticket), sans
récursivité : seuls les profils qui ont accès à cette entité le voient. Voir [Droits](droits.md).

Si le dossier du mois ne peut pas être créé, la signature s'arrête avec un message **avant** de marquer le bon signé :
le technicien recommence, plutôt que de laisser un bon « signé » sans fichier.

## Tracker

Dans **Configuration de l’affichage**, cochez **Extraction d’un tracker** pour afficher, au rattachement d'un bon venu de Sage, le numéro de suivi (tracker) lu dans le
document.

![La case Extraction d’un tracker dans Configuration de l’affichage](../images/admin_config_tracker.png)
