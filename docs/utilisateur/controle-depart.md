---
title: Avec Contrôle départ
parent: Guide utilisateur
nav_order: 4.5
---

# Avec Contrôle départ

**Contrôle départ** est un autre plugin. Il vérifie qu'un PC a été contrôlé avant de partir. S'il est installé, un bon ne se signe
pas tant qu'un PC suivi dans Contrôle départ n'est pas validé. Un PC jamais saisi dans Contrôle départ n'est pas arrêté. Sans ce
plugin, rien ne change.

## Dans la fenêtre de signature

![Trois PC, dont un en attente : la signature est fermée](../images/controle_depart_bons.png)

Une carte **Contrôle départ** montre l'état de chaque PC concerné :

| Ce que montre la carte | Ce que vous faites |
|---|---|
| **Validé** | Faites signer |
| **En attente d'un responsable** | La signature est fermée. Elle s'ouvre toute seule dès la validation : gardez la fenêtre ouverte |
| Une liste à remplir | Répondez, puis **Demander la validation** |
| **Refusé** | Corrigez, puis refaites le contrôle dans la carte |

Rien à scanner : le PC est retrouvé par le bon rattaché à sa fiche, par son numéro de série lu dans le PDF, ou par le ticket.
Un bon sans PC (toner, câble) se signe comme avant.

**Plusieurs bons** : un seul contrôle pour tout l'envoi, avant d'enregistrer quoi que ce soit. Le message nomme le bon en cause.
Décochez-le pour faire signer les autres, même avec le rapport d'intervention.

**Un autre numéro de PC est écrit sur le bon** : la signature reste fermée. Vérifiez l'étiquette. Si le bon est juste, un responsable
choisit **Forcer** sur la fiche du PC.

Quand le bon est signé, ses PC sont notés **partis**.

## Les autres façons de signer

| Façon | Un PC n'est pas validé |
|---|---|
| **Tablette** | La demande ne part pas, et la carte dit pourquoi. Une signature déjà faite sur la tablette est gardée |
| **À distance** | La demande ne part pas. Avec plusieurs bons, ceux qui sont prêts partent et le message dit lesquels restent |
| **À distance, validation annulée après l'envoi** | La page du client dit que le document n'est pas encore prêt. Le même lien resservira. La relance attend aussi |
| **Hors ligne** | La signature est **toujours gardée**. Au niveau 4, le départ est noté « non contrôlé » et les responsables sont prévenus |
| **Transporteur** | Le bon part **toujours**. Le départ est noté. Au niveau 4, les responsables sont prévenus si le PC n'était pas validé |
| **« Signé = Oui »** par les actions de la liste | Le bon reste non signé. Les autres passent, et le message dit lesquels et pourquoi |
| **Bon déjà signé, ajouté après coup** | Le bon est ajouté. L'historique du PC le note. Au niveau 4, les responsables sont prévenus s'il n'était pas validé |

Un départ urgent ? Un responsable peut le **forcer** sur la fiche du PC, avec un motif.
