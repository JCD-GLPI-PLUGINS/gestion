---
title: Questions fréquentes
parent: Guide utilisateur
nav_order: 6
---

# Questions fréquentes et petit lexique

## Questions fréquentes

**Je ne vois pas l'onglet Signatures (BL) dans le ticket.**
Votre profil n'a pas le droit **Documents à signer → Lecture**. Demandez-le à votre administrateur.

**La fenêtre de signature affiche « Accès refusé ».**
Vous ne pouvez pas lire le ticket de ce bon, et vous n'avez pas accès à son entité. Pour valider, il faut aussi le
droit **Documents à signer → Signer** ; pour signer avec le rapport d'intervention, le droit de produire ce rapport
suffit. Voyez avec votre administrateur.

**Le bon écrit dans le ticket n'a pas été rattaché tout seul.**
Quand le client crée le ticket (ou l'envoie par mail), le bon est rattaché à la première ouverture du ticket par un
technicien. Rechargez l'onglet **Signatures (BL)**.

**L'aperçu d'un bon ne s'ouvre plus.**
Le lien d'aperçu a une durée limitée, et ceux créés avant la version 1.8.9 ne marchent plus.
Rechargez la page : un nouveau lien est créé.

**Le bon n'est pas trouvé quand je tape son numéro.**
Tapez au moins deux caractères. Le bon doit être dans Sage (si la recherche Sage est activée) ou déposé dans le
dossier des bons du serveur (`Documents`), pas dans un sous-dossier. Depuis la version 1.8.9, les PDF déjà signés ne
sont plus proposés. S'il vient d'être créé dans Sage, réessayez dans quelques minutes.

**« Document déjà existant » quand j'ajoute un bon.**
Ce bon est déjà enregistré, avec ou sans ticket : le message donne le lien vers sa fiche. Un bon ne s'enregistre
qu'une fois.

**« Ce BL est déjà enregistré pour un ticket ou un client auquel vous n'avez pas accès. »**
En ajoutant un bon (*Ajouter*, *Signature BL*) ou en le cherchant avec le bouton **Scanner / Rechercher** : ce bon
est déjà dans GLPI, pour un ticket ou un client que vous ne voyez pas. GLPI n'en donne ni la fiche ni le lien.
Voyez avec votre administrateur.

**Je ne trouve pas le choix « Signature BL ».**
Il n'est proposé que lorsque le rapport d'intervention est déjà signé et que le ticket n'a pas changé depuis. Sinon,
choisissez **Signature Rapport + BL**.

**Un seul bon était coché, je voulais tous les signer.**
Le bouton **Signer** d'une ligne ne coche que ce bon : cochez les autres dans la fenêtre, ou passez par le bandeau
**Continuer**, qui coche tout.

**J'ai perdu le réseau en validant.**
La signature est gardée et repart toute seule au retour du réseau : voir [Sur le terrain](terrain.md).

**La signature n'est pas au bon endroit sur le bon.**
L'emplacement est réglé par l'administrateur pour le modèle de vos bons : signalez-le-lui avec un exemple.

**Le client n'a pas reçu le mail.**
Vérifiez l'adresse saisie dans la fenêtre et la case **Envoyer le PDF par email**. Depuis la fiche du bon signé,
**Renvoyer par mail** le renvoie.

**J'ai signé le mauvais bon.**
Une signature ne s'annule pas. Prévenez votre administrateur : il peut supprimer le bon et le rattacher de nouveau.

## Petit lexique

| Mot | Ce qu'il veut dire |
|---|---|
| **BL / BC** | Bon de livraison / bon de commande : le document PDF à faire signer. |
| **Rattacher** | Lier un bon à un ticket. |
| **Sage** | Le logiciel de gestion d'où viennent les bons. |
| **Dossier local** | Un dossier du serveur GLPI où des bons ont été déposés. |
| **Rapport** | Le rapport d'intervention du plugin RP, signé avec les bons ou seul. |
| **Signataire** | Le client qui signe : son nom est écrit sur le bon. |
| **Signature déportée** | Signature faite sur une tablette de l'accueil plutôt que sur votre écran. |
| **Règlement au comptoir** | Le client a payé sur place : le bon est marqué comme tel. |
| **GED** | Gestion électronique de documents : l'archivage des documents signés, alimenté par mail. |
