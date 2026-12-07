---
title: Accueil
nav_order: 1
permalink: /
---

# Gestion signature PDF

Gestion est un plugin pour GLPI qui fait **signer les bons de livraison** (BL) par le client, directement dans le
ticket : le technicien retrouve le bon, le client signe à l'écran ou sur une tablette, et le PDF signé est rangé,
rattaché au ticket et, si vous le voulez, envoyé par mail.

![Un bon de livraison signé](images/bl_signe.png)

## Par où commencer ?

| Vous êtes… | Lisez | Ce que vous y trouverez |
|---|---|---|
| **Utilisateur** : technicien, accueil, secrétariat | [Guide utilisateur](utilisateur/index.md) | Rattacher un bon, le faire signer, le retrouver, pas à pas |
| **Administrateur** : vous installez et réglez le plugin | [Guide administrateur](administrateur/index.md) | Installation, droits, sources des bons, position de la signature, tablettes, API |
| **Développeur** : vous reprenez le code | [Documentation développeur](developpeur/index.md) | Architecture, flux de signature, données, tests, différences GLPI 11 / 12 |

## Le parcours d'un bon, en une image

```mermaid
flowchart LR
    A["Bon de livraison<br/>(Sage ou dossier local)"] --> B["Rattaché<br/>au ticket"]
    B --> C["Signé par le client<br/>(écran ou tablette)"]
    C --> D["PDF signé rangé<br/>Entité / année / mois"]
    D --> E["Document GLPI<br/>sur le ticket"]
    D --> F["Mail au client<br/>(si activé)"]
```

Avec le plugin **RP** (rapports d'intervention), le client signe le bon **et** le rapport en une seule fois : un seul
PDF réunit les bons et le rapport.

## Nouveau dans la version 1.8.9

Des correctifs de sécurité. Ce qui change pour vous :

- Le **PDF d'un bon** est rangé dans l'entité de son ticket (celle du bon s'il n'a pas de ticket), sans récursivité.
  La mise à jour range de même les PDF déjà créés.
- **Ouvrir ou signer un bon** demande de pouvoir lire son ticket, ou d'avoir accès à l'entité du bon. Le **compte des
  applications** doit avoir *Documents à signer → Signer* ([API et applications](administrateur/api.md)).
- **Signature déportée (tablette)** : seuls les utilisateurs de *Utilisateurs GLPI autorisés à déclencher* demandent
  une signature, pour un ticket qu'ils peuvent lire. Le compte de la tablette doit avoir *Documents à signer →
  Signer* **et** le droit de GLPI *Voir tous les tickets*, sur les entités des clients : sans ce dernier, la tablette
  ne reçoit plus aucune demande ([API et applications](administrateur/api.md)).
- L'**association automatique des BL** ne part que d'un technicien : un ticket créé par un client ou par mail est
  associé quand un technicien l'ouvre.
- **GLPI servi à la racine du site** (sans dossier dans l'adresse) : l'association des bons à l'ouverture d'un
  ticket, la signature à l'ajout de tâche et les numéros de bon cliquables du planning marchent maintenant. Le
  script de Gestion appelait `/glpi/plugins/gestion/…`, qui n'existe pas.
- Les **liens d'aperçu** déjà envoyés ne marchent plus : recharger la page en donne de nouveaux.
- **Ajouter un bon** : en mode *Local*, la recherche ne propose plus que les PDF du dossier des bons (`Documents`),
  sans ses sous-dossiers. Les PDF signés n'y sont plus, ni leur badge **SIGNÉ**. Sans ticket, un bon ajouté par
  *Signature BL*, le scanner ou le planning va dans votre entité active, et non plus à l'entité racine
  ([Rattacher un bon](utilisateur/rattacher.md)).
- Dans la liste des bons, l'action de masse *Modifier* ne propose plus **Url du document**. Un bon ne s'ajoute plus
  par l'API de GLPI, même pour un administrateur.

Le détail : [Droits](administrateur/droits.md) et `CHANGELOG.md`.

## Nouveau dans la version 1.8.8

- **Documents liés** à un bon : ajouter un fichier ou associer un document de GLPI, visibles des deux côtés
  ([Suivre et retrouver les bons](utilisateur/suivre.md#les-documents-liés)).
- **Scanner / Rechercher** de l'accueil trouve aussi les bons de Sage.

## Nouveau dans la version 1.8.7

- **Activation des modules** : **Bons de livraison** et **Signature à distance** s'allument ou se coupent dans les
  réglages ; coupé, un module disparaît partout et ses droits sont grisés dans les profils.
- **Signature à distance** : une case par geste — suivre (Lecture), envoyer depuis le ticket (Créer), relancer et
  annuler en masse (Mettre à jour), supprimer (Purger).

Mise en place : [Accueil et modules](administrateur/modules.md) et [Droits](administrateur/droits.md).

## Versions

| GLPI | Version du plugin | Branche |
|---|---|---|
| GLPI 11.0.x | 1.8.9 | `GLPI_11` |
| GLPI 12.0.x | 1.8.9 | `GLPI_12` |

Les écrans sont les mêmes dans les deux versions. Les captures de cette documentation viennent d'une instance de
test : **toutes les données sont fictives** (clients, bons, signataires).
