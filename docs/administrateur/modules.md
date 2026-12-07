---
title: Accueil et modules
parent: Guide administrateur
nav_order: 2.5
---

# Accueil et modules

**Où :** **Gestion → Bons de livraison**. Depuis la version 1.8.6 (GLPI 11 et GLPI 12), ce menu ouvre un
accueil : les compteurs des bons, puis une carte par module.

![L'accueil : les compteurs, puis une carte par module](../images/accueil_modules.png)

## 1. Ouvrir les droits

**Administration → Profils**, le profil, onglet **GESTION**. Une ligne par module :

![Les deux lignes qui ouvrent les modules de l'accueil](../images/admin_droits_modules.png)

| Module de l'accueil | Pages et boutons | Il faut |
|---|---|---|
| **Bons de livraison** | **Tous les BL** | *Gestion* → Lecture |
| | **Ajouter un BL** et **Signature BL**, sur la carte et en haut des pages | *Gestion* → Créer |
| **Signature à distance** | **Demandes envoyées** | *Signature à distance* → Lecture |

L'action de masse **Faire signer à distance** de la liste des bons demande *Signature à distance → Créer* ; les
actions de masse **Relancer** et **Annuler la demande** de la liste des demandes, *Signature à distance → Mettre à
jour*. Sans le droit, ni carte ni bouton ; sans aucune de ces lignes, le menu **Gestion → Bons de livraison**
n'apparaît pas. Un changement de droit se voit après un changement de profil ou une reconnexion.

## 2. Allumer les modules et régler la signature à distance

**Configuration → Générale**, onglet **Gestion BL**, carte **Activation des modules** (tout en haut), un
interrupteur par module, tous deux allumés d'origine :

![La carte Activation des modules](../images/admin_config_modules.png)

| Module | Coupé, cela disparaît |
|---|---|
| **Bons de livraison** | Tout ce qui touche aux bons et documents à signer : onglet **Signatures (BL)** et documents à lier du ticket, liste **Tous les BL**, **+ Ajouter**, **Signature BL**, boutons flottants, application et tablette (l'API répond « module coupé »), signature à l'ajout de tâche, facturation comptoir. La signature à distance est coupée avec. RP et Print Gestion font comme si Gestion était absent. Les bons déjà signés restent dans les tickets. |
| **Signature à distance** | Le bouton **Faire signer à distance** de la fenêtre des bons (bon seul, ou rapport + bons), la liste **Demandes envoyées**, sa carte, l'envoi groupé, les relances. Les demandes en attente sont **annulées** (le lien du client ne fonctionne plus) : la page le demande, avec leur nombre, avant d'enregistrer. Il demande le module **Bons de livraison**. La signature déportée par tablette n'en dépend pas : elle suit le module **Bons de livraison** (depuis la 1.8.9). |

Un module coupé l'est pour tout le monde, quels que soient les droits : ses pages sont refusées même par leur
adresse, et ses lignes de droits sont grisées dans les profils (voir [Droits](droits.md)). Ses données restent.
L'interrupteur **Signature à distance** de Gestion ne règle que les bons ; celui de RP règle les rapports seuls.

Carte **Gestion**, **Mail client : domaines à ne pas proposer** : vos propres domaines. L'envoi en masse s'en sert pour
trouver l'adresse du client : celle d'un demandeur du ticket du bon, hors de ces domaines. Un bon sans ticket ou sans
adresse est laissé de côté, avec la raison. Le détail de ces réglages : [Configuration](configuration.md), partie
*Signature à distance*.

## 3. Vérifier

Avec un profil concerné, ouvrez **Gestion → Bons de livraison** : l'accueil montre les cartes permises, et **+
Ajouter** et **Signature BL** en haut de la page pour qui a le droit de créer. Mode d'emploi :
[Guide utilisateur](../utilisateur/index.md) et [Faire signer à distance](../utilisateur/signature-a-distance.md).

Avec le plugin **RP**, les rapports ont leur propre accueil (**Gestion → Rapports d'intervention**), réglé dans RP.
