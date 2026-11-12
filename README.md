# Gestion signature PDF

[![Documentation](https://img.shields.io/badge/documentation-en%20ligne-1f6feb?style=for-the-badge)](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_11/docs/index.md) ![GLPI](https://img.shields.io/badge/GLPI-10%20%7C%2011%20%7C%2012-0e8a16) ![Licence](https://img.shields.io/badge/licence-GPL%20v3-6e7781)

> 📖 **Documentation complète : [lire la documentation](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_11/docs/index.md)**
>
> Guide utilisateur pas à pas, guide administrateur et documentation développeur, avec des captures.

Gestion est un plugin pour GLPI qui fait **signer les bons de livraison** (BL) par le client, directement dans le ticket : le technicien retrouve le bon, le client signe à l'écran ou sur une tablette, et le PDF signé est rangé, rattaché au ticket et, si vous le voulez, envoyé par mail.

![Un bon de livraison signé](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_11/docs/images/bl_signe.png)

## Ce que fait le plugin

- **Retrouver le bon** dans Sage ou dans un dossier partagé, et le rattacher au ticket.
- **Faire signer** le client à l'écran ou sur une tablette : nom, date et technicien s'ajoutent au PDF.
- **Ranger** le PDF signé par entité, année et mois, et le joindre au ticket comme document GLPI.
- **Envoyer** le bon signé au client par mail, si vous l'activez.
- **Bon et rapport en une signature** : avec le plugin RP, un seul PDF réunit les bons et le rapport d'intervention.
- **Applications** : une API pour les applications mobiles et les tablettes de signature.

## Versions

| GLPI | Branche | Version du plugin | Téléchargement |
|---|---|---|---|
| 12.0.x | [`GLPI_12`](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_12) | 1.9.1 | pas encore publiée |
| 11.0 à 11.1 | [`GLPI_11`](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_11) | 1.8.4 | [gestion-GLPI_11-1.8.4](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/releases/tag/gestion-GLPI_11-1.8.4) |
| 10.0 à 10.2 | [`GLPI_10`](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_10) | 1.6.0 (figée) | [gestion-1.6.0](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/releases/tag/gestion-1.6.0) |

Prenez la version qui correspond à votre GLPI : une version prévue pour une série de GLPI ne s'installe pas sur une autre.
La version pour GLPI 10 est figée : elle ne reçoit plus de correctifs. Seules les versions pour GLPI 11 et GLPI 12 évoluent.

## Prérequis

- GLPI : la série indiquée dans le tableau des versions, avec la version de PHP qu'elle demande.
- Les bibliothèques PDF sont fournies avec le plugin : rien à installer en plus.
- Facultatif : le plugin **RP** (signature du bon et du rapport en une fois), l'API Sage locale, les applications mobiles et les tablettes.

## Installation

1. Téléchargez l'archive de la version qui correspond à votre GLPI (tableau ci-dessus).
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `gestion`.
3. Dans GLPI, ouvrez **Configuration > Plugins**, cliquez sur **Installer**, puis sur **Activer**.

Pour une mise à jour, les droits et les réglages, suivez le [guide administrateur](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_11/docs/administrateur/index.md).

## Documentation

- [Guide utilisateur](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_11/docs/utilisateur/index.md) : rattacher un bon, le faire signer à l'écran ou sur une tablette, le retrouver
- [Guide administrateur](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_11/docs/administrateur/index.md) : installation, droits, sources des bons, position de la signature, tablettes, API, dépannage
- [Documentation développeur](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/gestion/src/branch/GLPI_11/docs/developpeur/index.md) : architecture, flux de signature, données, tests, différences entre GLPI 11 et GLPI 12

## Licence

Distribué sous licence GNU GPL v3. © JCD Groupe — Joris Reinert. Le texte complet est dans le fichier [LICENSE.md](LICENSE.md).
