---
title: Rattacher un bon à un ticket
parent: Guide utilisateur
nav_order: 1
---

# Rattacher un bon à un ticket

Avant d'être signé, un bon doit être **rattaché au ticket** de l'intervention. Quatre façons, de la plus automatique à
la plus manuelle.

## 1. Tout seul, depuis le texte du ticket

Si l'administrateur l'a activé, GLPI repère les numéros de bon écrits dans le titre ou la description d'un ticket
(**BL** suivi de 6 chiffres, par exemple *BL208104*) et rattache ces bons tout seul, à la création du ticket et à son
ouverture. Il suffit donc d'écrire le numéro du bon dans le ticket. Cette recherche porte sur les bons de Sage.

## 2. Depuis le ticket : Lier des documents

Dans le ticket, le panneau de droite a une section **Gestion des documents liés non signé(s)**, avec la liste des bons
déjà rattachés et pas encore signés.

![La section des documents liés, dans le ticket](../images/ticket_lier.png)

Cliquez sur **Lier des documents** : une fenêtre s'ouvre. Tapez le début du numéro du bon, choisissez-le dans la liste
(vous pouvez en prendre plusieurs), puis **Sauvegarder**.

![La fenêtre Ajouter des documents](../images/ticket_lier_fenetre.png)

## 3. Depuis la liste : Ajouter

**Gestion → Bons de livraison → Ajouter** (en haut de l'écran, ou **Ajouter un BL** sur l'accueil). Dans **Recherche document**, tapez au moins deux caractères du nom ou
du numéro du bon : la liste propose les bons trouvés, avec leur source (**LOCAL** pour le dossier du serveur, **SAGE**
pour Sage) et un badge **SIGNÉ** s'il l'est déjà. Choisissez ensuite l'**entité** (le client) et le **ticket**, puis
**Ajouter**.

![Rechercher un bon pour l'ajouter](../images/ajouter.png)

Un bon déjà rattaché n'est pas ajouté une seconde fois : un message donne le lien vers celui qui existe.

## 4. Retrouver un bon par son numéro : Signature BL

Dans **Gestion → Bons de livraison**, le bouton **Signature BL** en haut de l'écran (ou sur la carte **Bons de
livraison** de l'accueil) ouvre une recherche rapide :
tapez le numéro du bon (*BL208104*) et choisissez-le. Pour un bon déjà rattaché, GLPI ouvre son ticket : la signature
se fait ensuite depuis l'onglet **Signatures (BL)** (voir [Faire signer un bon](signer.md)). Le bouton à droite du champ
permet de **scanner** le bon avec l'appareil photo du téléphone ou de la tablette, ou d'en joindre une image : le
numéro est lu tout seul.

![La recherche rapide Signature BL](../images/signature_rapide.png)

Depuis la page d'accueil de GLPI, le bouton rond **Scanner / Rechercher** fait la même recherche : un bon déjà dans GLPI,
sinon dans **Sage** (étiquette **SAGE**). **Signer le BL** l'enregistre dans GLPI et ouvre la signature. Le numéro
seul (*210944*) suffit.

> **Ce qui se passe en coulisses**
> Rattacher un bon crée sa fiche dans le plugin (numéro, client, ticket, source) et, pour un bon du dossier local, un
> document GLPI qui permet de l'ouvrir depuis le ticket. Le fichier d'origine n'est pas modifié.
