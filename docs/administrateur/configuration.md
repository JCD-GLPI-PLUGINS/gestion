---
title: Configuration du plugin
parent: Guide administrateur
nav_order: 3
---

# Configuration du plugin

**Où :** Configuration → Générale → onglet **Gestion BL** (ou Configuration → Plugins → clic sur le plugin). Une seule
page, faite de cartes ; un bouton **Sauvegarder** en bas enregistre tout. Ce guide suit l'ordre des cartes ; la
signature sur tablette, le comptoir et la signature à l'ajout de tâche ont leur page :
[Tablettes, comptoir, tâches](options.md).

## Carte Gestion

![La carte Gestion](../images/admin_config_gestion.png)

| Réglage | Effet |
|---|---|
| **Affichage du PDF après signature** | Oui : le PDF signé s'ouvre à l'écran juste après la validation. |
| **Envoi des PDF par mail** | Oui : la fenêtre de signature propose une carte **Mail client** (adresse et case *Envoyer le PDF par email*). Le mail utilise le **gabarit** choisi plus bas. |
| **Mode d'envoi mail au client (Rapport + BL)** | Pour la signature d'**un** bon avec le rapport : un seul mail avec un PDF fusionné, ou deux mails séparés. Une signature **groupée** (plusieurs bons + rapport) part toujours en un seul mail. |
| **Joindre le rapport signé lors d'une signature « BL seul »** | Oui : le rapport déjà signé est ajouté au PDF du bon, sans être refait ni resigné. |
| **Signature sur ticket sans tâche (rapport impossible)** | Avec le plugin RP, quand le ticket n'a aucune tâche : afficher un message et un bouton **Signer le BL seul**, ou bloquer en exigeant une tâche. |
| **Association automatique des BL aux tickets** | Oui : les numéros **BL + 6 chiffres** écrits dans un ticket sont rattachés tout seuls, à la création et à l'ouverture du ticket (bons de Sage). |
| **Gabarit : Modèle de notifications** | Le gabarit GLPI du mail au client (*Gestion Mail PDF*, créé à l'installation, modifiable dans Configuration → Notifications → Gabarits). |
| **Enregistrement dans ZenDoc par mail** | Adresse qui reçoit une copie de chaque PDF signé (archivage). Vide : rien. |
| **Envoi facture par mail** | Destinataires des documents scannés depuis la tablette. Plusieurs adresses séparées par une virgule, un point-virgule ou une espace : la première en destinataire, les autres en copie. |
| **Conservation du PDF non signé après la signature** | Non : après la signature d'un bon **seul** venu du dossier local, l'original non signé et son document GLPI sont supprimés. La signature groupée (plusieurs bons, ou bons + rapport) garde toujours l'original. |
| **Autoriser la connexion à Sage local** | Oui : affiche la carte **Connexion Sage Local** (adresse de l'API, jeton, recherche des documents dans Sage). |
| **Recherche de documents dans le dossier local GLPI** | Activé : la recherche des bons parcourt aussi `files/_plugins/gestion/` du serveur. |
| **API application tierce** | État des API de GLPI (High-Level, legacy) et lien vers la documentation des API du plugin : voir [API et applications](api.md). |

### Connexion à Sage

Quand **Autoriser la connexion à Sage local** est sur Oui, une carte permet de saisir l'**URL de l'API Sage**, le
**jeton Sage** et d'activer la **recherche de documents dans Sage**. Le jeton est chiffré avec la clé de GLPI : il
survit aux mises à jour et n'est jamais réaffiché. Laisser le champ vide garde le jeton enregistré.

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

Les PDF signés sont rangés sous `files/_plugins/gestion/`, en `<dossier>/<client>/<année>/<mois>` (mois en toutes
lettres, sans accent : *janvier*, *fevrier*…). Le dossier est `DocumentsSigned`, sauf si un autre est déclaré dans la
carte **Dossiers d'enregistrement du Site** avec le rôle *Dossier de destination (Dépôt local)*. Cette carte n'apparaît
qu'une fois la connexion à Sage configurée (jeton enregistré).

Si le dossier du mois ne peut pas être créé, la signature s'arrête avec un message **avant** de marquer le bon signé :
le technicien recommence, plutôt que de laisser un bon « signé » sans fichier.

## Tracker

**Extraction du tracker** : Oui affiche, au rattachement d'un bon venu de Sage, le numéro de suivi (tracker) lu dans le
document.

![La carte Tracker](../images/admin_config_tracker.png)
