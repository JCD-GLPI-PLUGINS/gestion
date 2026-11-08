---
title: Droits par profil
parent: Guide administrateur
nav_order: 2
---

# Droits par profil

**Où :** Administration → Profils → *le profil* → onglet **GESTION**.

![La grille des droits Gestion d'un profil](../images/admin_droits.png)

## Ce que donne chaque droit

| Ligne de la grille | Case | Ce qu'elle ouvre |
|---|---|---|
| **Ajout de documents à signer** | Lecture | La section *Gestion des documents liés non signé(s)* du ticket. |
| | Mettre à jour / ajouter / supprimer | Son bouton **Lier des documents**. |
| **Documents à signer** | Lecture | L'onglet **Gestion** des tickets et le bandeau *Étape suivante*. |
| | Signer | Le bouton de validation de la fenêtre de signature. |
| | Purger | L'action **Supprimer définitivement** dans l'onglet du ticket. |
| **Tous les Documents** | Lecture | Sans effet aujourd'hui (droit historique, vérifié nulle part). |
| **Gestion** | Lecture | Le menu **Gestion → Signature des documents** et sa liste. |
| | Mettre à jour | Modifier la fiche d'un bon (client, ticket). |
| | Créer | Les boutons **Ajouter** et **Signature BL**. |
| | Purger | Supprimer un bon depuis la liste. |
| **Boutons flottants** | Bouton d'accueil | Le bouton rond de l'accueil (scanner, rechercher). Sans le plugin RP seulement. |
| | Bouton sur les tickets | Le bouton rond des tickets. Sans le plugin RP seulement. |

Trois réglages de la configuration filtrent en plus **par utilisateur** : qui peut demander une signature sur
tablette, qui voit le règlement au comptoir, et quels techniciens ont la signature à l'ajout de tâche (voir
[Tablettes, comptoir, tâches](options.md)).

## Droits GLPI à ne pas oublier

- **Tickets** (lecture, modification) : l'onglet Gestion vit dans le ticket.
- **Documents** (lecture) : pour ouvrir les PDF rattachés au ticket.
- L'**entité** : chacun ne voit que les bons des entités de son profil.

## Profils types

| Profil | Droits conseillés |
|---|---|
| **Technicien** | Documents à signer : Lecture, Signer · Ajout de documents : Lecture, Mettre à jour · Boutons flottants : les deux |
| **Accueil / comptoir** | Documents à signer : Lecture, Signer · Gestion : Lecture, Créer |
| **Secrétariat / facturation** | Gestion : Lecture · Documents à signer : Lecture |
| **Administrateur** | Tout |
