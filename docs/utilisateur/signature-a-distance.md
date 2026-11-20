---
title: Faire signer à distance
parent: Guide utilisateur
nav_order: 3.5
---

# Faire signer à distance

**Quand :** le client n'est pas en face de vous : livraison par transporteur, matériel déposé en son absence,
signataire injoignable le jour même.

**Ce que ça fait :** le client reçoit un lien par e-mail, confirme son adresse par un code, lit le bon et le signe
en saisissant son nom. Le bon est alors signé et rangé comme après une signature sur votre écran.

**Pour quels documents :** ce que la fenêtre de signature aurait fait signer sur place — un bon seul, plusieurs
bons, ou le rapport d'intervention avec ses bons. Vous choisissez dans la fenêtre, comme d'habitude.

## Envoyer la demande

1. Dans le ticket, onglet **Signatures (BL)**, ouvrez la fenêtre de signature et faites votre choix (bon seul,
   rapport + bon, bons cochés).
2. Dans **Mail client**, choisissez ou saisissez l'adresse du client.
3. Cliquez **Faire signer à distance**, à droite de l'adresse.

![Le bouton, à droite de l'adresse du client](../images/distance_bouton.png)

Un rond de chargement tourne sur le bouton le temps de l'envoi, puis la page se recharge : le ticket affiche
« Demande de signature envoyée ». Le bon reste **non signé** tant que le client n'a pas répondu.

Une seule demande à la fois par ticket : tant qu'une demande attend la réponse du client, le bouton est remplacé
par **Demande déjà en attente**. Annulez la demande en cours pour en envoyer une nouvelle.

{: .note }
D'origine, le lien est valable 7 jours et le client est relancé deux fois, tous les 2 jours. L'administrateur règle
la validité du lien, le nombre de relances et leur rythme.

### Les adresses proposées

Le champ **Mail client** propose l'adresse de l'entité du ticket, celles de ses utilisateurs et celles des
**demandeurs du ticket** (utilisateur GLPI, ou adresse ajoutée à la main parmi les demandeurs). Les adresses de vos
propres domaines n'y figurent pas (réglage de l'administrateur). Une autre adresse se saisit toujours à la main.

## Un rapport et des bons ensemble

Depuis la fenêtre « Rapport + BL », ou avec plusieurs bons cochés, **une seule demande** part : le client lit tous
les documents et les signe en une fois.

## Plusieurs bons du même client

Depuis **Gestion → Bons de livraison**, cochez les bons, puis **Actions → Faire signer à distance**. La fenêtre
donne le compte par client ; un bon déjà signé, rattaché à aucun ticket, ou dont le ticket n'a pas d'adresse de
client, est laissé de côté avec la raison.

![Le compte avant l'envoi](../images/distance_masse.png)

**Envoyer les demandes** : les bons d'un même client partent dans **un seul mail, avec un seul code**. L'adresse
est celle du premier demandeur du ticket qui en a une, hors des adresses de vos propres domaines.

Sur sa page, un menu à gauche liste ses bons, chacun *À signer*, *Signé* ou *Refusé* ; il confirme son adresse une
fois, puis signe les bons l'un après l'autre, son nom prérempli. Il peut en refuser un et signer les autres.

![Le menu des bons, à gauche](../images/distance_groupe.png)

Chaque bon reste une demande à part (une ligne dans le suivi, sa preuve) et suit le traitement habituel une fois
signé. **Relancer** envoie un nouveau lien pour tous les bons encore à signer ; **Annuler la demande** retire ce
seul bon. Vous recevez un seul e-mail quand le client a terminé.

## Ce que voit le client

Il n'a besoin ni d'un compte GLPI, ni d'une application : un navigateur suffit, sur téléphone ou sur ordinateur.

| 1. Le code reçu par e-mail | 2. La lecture |
|---|---|
| ![Saisie du code de vérification](../images/distance_code.png) | ![Le document affiché dans la page](../images/distance_lecture.png) |

| 3. La signature | 4. La fin |
|---|---|
| ![Signature par le nom](../images/distance_signature.png) | ![Le document signé affiché dans la page](../images/distance_termine.png) |

1. **Le code** : un code à 6 chiffres part à la même adresse. Il prouve que c'est bien cette personne qui ouvre le
   lien.
2. **La lecture** : chaque document est affiché directement dans la page. Il continue quand il a lu.
3. **La signature** : il saisit son nom, et l'aperçu de sa signature se dessine, avec la mention
   « Signature électronique » dessous. Le bouton **Signer** reste grisé
   tant que la case « J'ai lu les documents et je les approuve » n'est pas cochée. Il peut demander une copie par e-mail.
   **Refuser de signer** ouvre le champ du motif (facultatif), puis **Confirmer le refus**.
4. **La fin** : un message lui confirme que sa signature électronique est apposée ; le PDF signé est affiché,
   et il peut le télécharger.

Sur le PDF, le cadre du client porte son nom, sa signature suivie de la mention « Signature électronique » (on
voit ainsi qu'elle a été donnée à distance), et la date et l'heure : « Signature (15/11/2026 19:53) ».

Une fois signé, le bon suit le traitement habituel, comme pour une signature sur place : il est rangé, joint au
ticket, envoyé au client s'il a demandé une copie, et une copie part à l'archivage par mail (ZenDoc) quand son
adresse est réglée dans la configuration.

## Suivre les demandes

**Dans le ticket.** Tant que le client n'a pas répondu, le bloc **Signature à distance en attente** s'affiche en
haut de l'onglet **Signatures (BL)** :

![La demande en attente, en haut de l'onglet](../images/signatures_onglet.png)

- **État** : Envoyée, Ouverte par le client, puis Code validé ;
- **Relancer** : envoie un nouveau lien, l'ancien cesse de fonctionner ;
- **Annuler la demande** : le lien ne fonctionne plus.

Le bloc disparaît dès que la demande est signée, refusée, annulée ou expirée.

**Toutes les demandes.** **Gestion → Bons de livraison** → **Demandes envoyées** (module **Signature à distance** de
l'accueil) — ou la vignette *Signatures à distance en attente* des compteurs.

![Le suivi des demandes](../images/suivi_demandes.png)

- les vignettes (En attente, Signées, Refusées, Expirées ou annulées) filtrent la liste d'un clic ;
- c'est une liste GLPI ordinaire : recherche, tri, colonnes, recherches sauvegardées, export ;
- la colonne **Documents** ouvre la fiche du bon (le PDF, son historique), la colonne **Preuve** ouvre
  directement sa preuve ; pour un rapport signé avec des bons, chaque document mène à sa propre fiche ;
- pour relancer ou annuler, cochez la ou les demandes, puis **Actions** (case *Mettre à jour* du droit
  *Signature à distance*) ;
- pour faire le ménage, **Actions → Supprimer définitivement** (case *Purger*) : une demande close part telle
  quelle ; une demande en attente est d'abord annulée, son lien ne fonctionne plus ; une demande signée ne se
  supprime pas, elle se garde avec la preuve du document.

Vous recevez un e-mail quand le client signe ou refuse, et chaque étape est inscrite dans l'historique du ticket
(le refus avec son motif).

Une fois signé, le bon passe à **Signé** dans l'onglet et dans la liste. Sa preuve se consulte depuis la liste des
bons : voir [Les preuves de signature](preuves.md).

{: .note }
Avec le plugin RP, les demandes envoyées depuis la fenêtre d'un rapport seul se suivent dans la liste de RP : une
vignette y mène.

## Questions fréquentes

**Je ne vois pas le bouton Faire signer à distance.** Votre profil n'a pas *Signature à distance → Créer*, ou le
module **Signature à distance** est coupé dans les réglages du plugin.

**Je ne vois pas la liste Demandes envoyées.** Elle demande *Signature à distance → Lecture*. Sans elle, vous
envoyez, relancez et annulez depuis le ticket (bloc **Signature à distance en attente**).

**Le bouton affiche « Demande déjà en attente ».** Une demande attend la réponse du client sur ce ticket (envoyée
depuis l'un ou l'autre plugin). Annulez-la depuis le bloc en attente, puis renvoyez.

**Le client n'a pas reçu le mail.** Vérifiez l'adresse dans le bloc en attente, puis cliquez **Relancer**.

**Le client refuse.** Vous recevez son motif par e-mail, et il est inscrit dans l'historique du ticket. Le bon
reste non signé : corrigez ce qu'il faut et renvoyez une demande, ou faites-le signer sur place.

**Le bon a été signé sur place entre-temps.** Annulez la demande : le lien ne servira plus.
