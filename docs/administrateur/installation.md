---
title: Installation et mise à jour
parent: Guide administrateur
nav_order: 1
---

# Installation et mise à jour

## Prérequis

| Composant | GLPI 11 (branche `GLPI_11`) | GLPI 12 (branche `GLPI_12`) |
|---|---|---|
| GLPI | 11.0.x | 12.0.x |
| Version du plugin | 1.8.x | 1.8.x (même numéro que pour GLPI 11) |
| PHP | 8.2 ou plus | 8.3 ou plus |
| Bibliothèques PDF | Fournies dans `vendor/` (FPDF, FPDI, pdfparser) | idem |
| Facultatif | Plugin **RP** (rapports d'intervention, signature combinée), API Sage locale, applications mobiles et tablettes | idem |

## Installer

1. Récupérer l'archive de la release (page *Releases* du dépôt), pour la bonne version de GLPI.
2. Copier le dossier dans `plugins/gestion/` de GLPI, `vendor/` compris.
3. **Configuration → Plugins** → Gestion signature PDF → **Installer**, puis **Activer**.

L'installation crée les tables du plugin, le gabarit de notification **Gestion Mail PDF**, et les dossiers de travail
dans `files/_plugins/gestion/` (`Documents` pour les bons déposés à la main, `DocumentsSigned` pour les PDF signés,
un dossier temporaire). Elle donne tous les droits du plugin au profil qui installe. Elle crée aussi le droit
**Signature à distance**, ses deux modèles de notification (demande de signature, code de validation) et la tâche
automatique **esign** (relances, expiration des liens).

## Mettre à jour

Remplacer le dossier `plugins/gestion/` par la nouvelle version, puis **Configuration → Plugins → Mettre à jour**, et
**Activer**. Videz ensuite le cache de GLPI :

```bash
cd /var/www/glpi   # dossier de GLPI
sudo -u www-data php bin/console cache:clear
```

Les bons, réglages et PDF signés sont conservés.

### Republication sous le même numéro

Une correction peut être publiée sous le même numéro de version : GLPI ne propose alors pas « Mettre à jour ». Le
CHANGELOG dit s'il faut faire quelque chose ; sinon **copier les fichiers suffit** : les navigateurs rechargent le
nouveau script d'eux-mêmes (la révision des fichiers JS est montée). Pour rejouer l'installation sans changer de
numéro : `php bin/console plugin:install gestion --force`, en tant qu'utilisateur du serveur web.

## Désinstaller

> **Attention**
> **Configuration → Plugins → Désinstaller** supprime les tables du plugin **et le dossier `files/_plugins/gestion/`,
> donc tous les PDF signés qui y sont rangés.** Sauvegardez ce dossier avant. Les documents GLPI déjà rattachés aux
> tickets pointent vers ces fichiers.

Les **preuves de signature** et le suivi des demandes à distance ne sont pas supprimés : leurs trois tables
(`glpi_plugin_gestion_proofs`, `glpi_plugin_gestion_proofevents`, `glpi_plugin_gestion_signrequests`) restent dans
la base, et une réinstallation les retrouve. Les PDF signés, eux, partent avec le dossier.
