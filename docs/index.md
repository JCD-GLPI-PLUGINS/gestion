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
| GLPI 11.0.x | 1.8.8 | `GLPI_11` |
| GLPI 12.0.x | 1.8.8 | `GLPI_12` |

Les écrans sont les mêmes dans les deux versions. Les captures de cette documentation viennent d'une instance de
test : **toutes les données sont fictives** (clients, bons, signataires).
