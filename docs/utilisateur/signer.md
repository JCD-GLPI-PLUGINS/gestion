---
title: Faire signer un bon
parent: Guide utilisateur
nav_order: 2
---

# Faire signer un bon

**Où :** dans le ticket, onglet **Signatures (BL)**.

{: .note }
L'onglet s'appelait « Gestion » avant la version 1.9.2 (1.8.5 pour GLPI 11).

L'onglet liste les bons rattachés au ticket : **À faire signer** en orange, **Signé** en vert avec le nom du
signataire et la date. En haut, un bandeau **Étape suivante** dit ce qu'il reste à faire, et son bouton **Continuer**
ouvre directement la bonne fenêtre.

![L'onglet Signatures (BL) d'un ticket](../images/ticket_onglet.png)

Cliquez sur **Continuer**, ou sur **Signer** au bout d'une ligne : la fenêtre de signature s'ouvre.

## 1. Que signe le client ?

Quand le plugin **RP** (rapports d'intervention) est installé, la fenêtre commence par ce choix :

| Choix | Ce que le client signe | Quand le choisir |
|---|---|---|
| **Signature Rapport + BL** | Le rapport d'intervention **et** les bons cochés, en un seul PDF | Le cas courant, en fin d'intervention. **Choix par défaut.** |
| **Signature Rapport** | Le rapport seul | Le client ne signe pas de bon aujourd'hui. |
| **Signature BL** | Les bons seuls | Proposé seulement quand le rapport est **déjà signé** et que le ticket n'a pas changé depuis. Il devient alors le choix par défaut. |

Sous le choix, la date du rapport déjà signé est rappelée. Si une tâche ou un suivi a été ajouté depuis, la fenêtre
le dit (« Le ticket a évolué depuis : 2 tâches, 1 suivi ») et repropose **Rapport + BL**, pour que le rapport soit
refait. Le titre de la fenêtre suit votre choix.

Sans le plugin RP, ce choix n'existe pas : la fenêtre signe les bons.

![Le choix et les bons à signer](../images/signer_combine_haut.png)

## 2. Les bons à signer

Tous les bons du ticket qui attendent une signature sont listés, avec une case à cocher :

- depuis le bandeau **Continuer**, ils sont **tous cochés** : on solde tout d'un coup ;
- depuis le bouton **Signer** d'une ligne, **seul ce bon** est coché ; cochez les autres pour les signer en même
  temps.

Vous pouvez en signer un aujourd'hui et revenir signer les autres plus tard.

![Le formulaire en mode « Signature BL »](../images/signer_bl_haut.png)

En mode **Signature BL**, une ligne rappelle que le rapport déjà signé sera joint au PDF (réglage de
l'administrateur).

## 3. Joindre une photo ou un PDF

**Photo / PDF** ajoute jusqu'à **6 photos** (prises avec l'appareil du téléphone ou choisies dans les fichiers) et
**1 PDF**. Ils sont joints au PDF signé : photo du matériel livré, bon de transport, etc.

## 4. La signature du client

1. Saisissez le **nom et le prénom du client** (obligatoire).
2. Le client signe dans le cadre, au doigt ou à la souris. **Agrandir** l'affiche en plein écran, plus confortable sur
   un téléphone ; **Supprimer la signature** efface pour recommencer.

![Le cadre de signature](../images/signer_bl_signature.png)

Le client n'est pas à côté de vous mais devant une tablette de l'accueil ? Voir
[Faire signer sur une tablette](tablette.md).

## 5. Commentaire, règlement, mail

![Tablette, commentaire, règlement au comptoir et mail du client](../images/signer_bl_bas.png)

- **Commentaire** : une remarque, enregistrée avec le bon.
- **Règlement effectué au comptoir** (si l'administrateur l'a activé pour vous) : cochez **Règlement effectué** quand
  le client a payé sur place. Le bon est marqué « payé au comptoir ».
- **Mail client** : l'adresse du client. Quand l'envoi par mail est activé, la case **Envoyer le PDF par email** lui
  envoie le bon signé. **Faire signer à distance**, à droite de l'adresse, lui envoie un lien pour signer sans être
  en face de vous : voir [Faire signer à distance](signature-a-distance.md).

Cliquez enfin sur **Signer les BL sélectionnés** (ou **Signer tous les BL + Rapport**, selon le choix du début).

## 6. Et ensuite ?

Le PDF signé porte, aux emplacements réglés par l'administrateur, le **nom du client**, la **date**, la **signature**
et le **nom du technicien**. Avec plusieurs bons, ou un rapport, tout est réuni dans **un seul PDF**. Tout en bas
de la page signée, une ligne discrète donne la **référence** de la preuve de signature (voir
[Les preuves de signature](preuves.md)).

![Un bon signé](../images/bl_signe.png)

> **Ce qui se passe en coulisses**
> Le PDF signé est rangé sur le serveur dans un dossier *Client / année / mois* et ajouté aux **documents du ticket**,
> dans l'entité du ticket : seuls ceux qui ont accès à cette entité le voient.
> Le bon passe **Signé** dans la liste, avec le signataire et la date. Selon les réglages, le PDF s'affiche à l'écran,
> part par mail au client et une copie part à l'archivage par mail (ZenDoc). Si le réseau coupe au moment de valider,
> la signature n'est pas perdue : voir [Sur le terrain](terrain.md).

## Un ticket sans tâche

Avec le plugin RP, un rapport ne peut pas être produit si le ticket n'a aucune tâche. Selon le réglage de
l'administrateur, la fenêtre affiche un message et un bouton **Signer le BL seul**, ou demande d'ajouter d'abord une
tâche.
