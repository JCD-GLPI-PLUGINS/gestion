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
| Module PDF payant | **FPDI PDF-Parser**, seulement pour les PDF compressés ou protégés : [voir plus bas](#module-pdf-fpdi-pdf-parser-facultatif-payant) | idem |
| Facultatif | Plugin **RP** (rapports d'intervention, signature combinée), API Sage locale, applications mobiles et tablettes | idem |

## Installer

1. Récupérer l'archive de la release (page *Releases* du dépôt), pour la bonne version de GLPI.
2. Copier le dossier dans `plugins/gestion/` de GLPI, `vendor/` compris.
3. **Configuration → Plugins** → Gestion signature PDF → **Installer**, puis **Activer**.

L'installation crée les tables du plugin, les modèles de notification **Gestion Mail PDF** et **Facture scannée depuis
la tablette**, et les dossiers de travail
dans `files/_plugins/gestion/` (`Documents` pour les bons déposés à la main, `DocumentsSigned` pour les PDF signés,
un dossier temporaire). Elle donne tous les droits du plugin au profil qui installe. Elle crée aussi le droit
**Signature à distance**, ses quatre modèles de notification (demande de signature, code de validation, copie des
documents signés, avis au technicien) et la tâche automatique **esign** (relances, expiration des liens).

## Module PDF FPDI PDF-Parser (facultatif, payant)

Le plugin écrit la signature dans le PDF avec FPDI, qui est libre. FPDI lit les PDF simples, mais pas les PDF
**compressés** (format 1.5 et plus) ni les PDF **protégés**. Pour ceux-là, il faut le module **FPDI PDF-Parser**,
vendu par Setasign. Sa licence interdit de le publier : il n'est donc pas fourni avec le plugin.

**En avez-vous besoin ?** Signez un bon. Si le message dit que le PDF est compressé ou protégé et que le module
n'est pas installé, la réponse est oui. Sinon, il n'y a rien à faire.

### Installer le module

1. Acheter le module, ou retrouver votre licence, sur <https://www.setasign.com/products/fpdi-pdf-parser/>, puis
   télécharger l'archive ZIP depuis votre compte Setasign. Prendre une version 2.1.x.
2. Décompresser l'archive dans `plugins/gestion/vendor/setasign/fpdi_pdf-parser/`. Le dossier `src` doit se trouver
   directement dedans :

   ```text
   plugins/gestion/vendor/setasign/fpdi_pdf-parser/
   ├── LICENSE.txt
   └── src/
       ├── autoload.php
       └── PdfParser/
   ```

3. Vérifier, depuis le dossier de GLPI :

   ```bash
   php -r 'require "plugins/gestion/vendor/autoload.php"; echo class_exists("setasign\\FpdiPdfParser\\PdfParser\\PdfParser") ? "module présent\n" : "module absent\n";'
   ```

4. Signer de nouveau le bon. Il n'y a aucun réglage à changer ni de cache à vider.

> **Attention**
> Remplacer le dossier du plugin supprime le module. **À chaque mise à jour**, gardez une copie de
> `vendor/setasign/fpdi_pdf-parser/` et remettez-la ensuite.

Ne publiez jamais ce dossier, ni le jeton Setasign (`auth.json`), dans un dépôt Git.

## Mettre à jour

Si le module FPDI PDF-Parser est installé, en garder d'abord une copie (voir ci-dessus).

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
