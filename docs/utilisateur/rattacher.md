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

Elle ne part que d'un technicien qui a les droits du plugin. Un ticket créé par le client, par mail ou par une
tâche automatique est donc rattaché quand un technicien l'ouvre : rechargez l'onglet si le bon n'apparaît pas tout
de suite. Vérifiez que le bon cité est bien celui de ce client : GLPI ne le contrôle pas.

## 2. Depuis le ticket : Lier des documents

Dans le ticket, le panneau de droite a une section **Gestion des documents liés non signé(s)**, avec la liste des bons
déjà rattachés et pas encore signés.

![La section des documents liés, dans le ticket](../images/ticket_lier.png)

Cliquez sur **Lier des documents** : une fenêtre s'ouvre. Tapez le début du numéro du bon, choisissez-le dans la liste
(vous pouvez en prendre plusieurs), puis **Sauvegarder**.

![La fenêtre Ajouter des documents](../images/ticket_lier_fenetre.png)

## 3. Depuis la liste : Ajouter

**Gestion → Bons de livraison → Ajouter** (en haut de l'écran, ou **Ajouter un BL** sur l'accueil). Dans **Recherche document**, tapez au moins deux caractères du nom ou
du numéro du bon : la liste propose les bons trouvés, avec leur source (**LOCAL** pour le dossier des bons du serveur,
**SAGE** pour Sage). Côté serveur (**LOCAL**), seuls les PDF du dossier des bons sont proposés : ni ses
sous-dossiers, ni les PDF signés.
Choisissez ensuite l'**entité** (le client) et le **ticket**, puis **Ajouter**. Avec un ticket, le bon prend l'entité
du ticket ; sans ticket, choisissez une de vos entités actives.

![Rechercher un bon pour l'ajouter](../images/ajouter.png)

Un bon déjà enregistré n'est pas ajouté une seconde fois. Si vous pouvez lire son ticket (ou, à défaut, si vous avez
accès à son entité), un message donne le lien vers sa fiche ; sinon, il dit seulement « Ce BL est déjà enregistré
pour un ticket ou un client auquel vous n'avez pas accès. »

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

Un bon déjà dans GLPI pour un ticket ou un client que vous ne voyez pas n'est pas montré. Si vous avez tapé son
numéro complet et que rien d'autre n'est trouvé, la fenêtre affiche « Ce BL est déjà enregistré pour un ticket ou un
client auquel vous n'avez pas accès. »

Un bon enregistré ainsi n'a pas encore de ticket : il est rangé dans votre **entité active** (choisie en haut de
GLPI). Un bon introuvable dans Sage, ou dont le PDF ne se lit pas, n'est pas enregistré : un message le dit. En mode
*Local*, seuls les PDF du dossier des bons sont proposés.

> **Ce qui se passe en coulisses**
> Rattacher un bon crée sa fiche dans le plugin (numéro, client, ticket, source) et, pour un bon du dossier local, un
> document GLPI qui permet de l'ouvrir depuis le ticket. Le fichier d'origine n'est pas modifié.

> Gestion ne vérifie pas que le bon appartient au client du ticket : Sage ne donne que le nom du client, pas son
> code. Avant de rattacher un bon, vérifiez le client sur le PDF. Un bon rattaché au mauvais ticket apparaît chez
> ce client, y compris dans son Espace client.
