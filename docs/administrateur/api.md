---
title: API et applications
parent: Guide administrateur
nav_order: 5
---

# API et applications

Les applications mobiles (application du technicien, application de signature des tablettes) parlent à GLPI par des
**points d'entrée** du plugin, dans `plugins/gestion/public/api/`.

## Prérequis

- Au moins une **API de GLPI** activée (Configuration → Générale → API) : l'API High-Level (OAuth 2) ou l'API legacy.
  La carte *Gestion* de la configuration montre leur état.
- Un **compte GLPI** par application, avec les droits du plugin : l'API agit au nom de cet utilisateur.

Deux façons de s'authentifier :

| Méthode | Comment |
|---|---|
| **OAuth 2** (recommandée) | Jeton *Bearer* obtenu auprès de GLPI, lié à un utilisateur (*grant_type* `password` ou `authorization_code`). |
| **Legacy** | En-têtes `App-Token` et `user_token` (jeton personnel de l'utilisateur), ou `Session-Token`. |

Les tablettes envoient en plus leur numéro de série (`X-Device-Serial`) : une tablette bannie est refusée.

## La documentation intégrée

Le bouton **Voir la documentation API** de la configuration ouvre une page qui détaille chaque point d'entrée, les
champs attendus, des exemples JSON, et un **outil de test** : il génère un script PowerShell qui s'authentifie et
appelle l'API sur un bon de test.

## Les points d'entrée

| Point d'entrée | Rôle |
|---|---|
| `bl_prepare.php` | Prépare un bon pour la signature : recherche, informations, options. |
| `bl_sign.php` | Enregistre la signature (nom, adresse mail, image) et produit le PDF, comme le formulaire. |
| `combined_sign.php` | Bon et rapport (plugin RP) en un appel : modes `auto`, `bl`, `report`, `both`. |
| `ticket_bls.php` | Les bons d'un ticket (numéros, état, date, lien d'aperçu). |
| `bl_tracker.php` | Le numéro de suivi (tracker) lu dans un bon de Sage. |
| `bl_transport_dispatch.php` | Bon envoyé par transporteur : appose « Envoyé par transporteur », archive et transmet à ZenDoc. Un bon déjà signé est ignoré ; un identifiant de requête évite les doublons. |
| `device_checkin.php` | Une tablette se signale (enregistrement automatique, dernière connexion). |
| `device_poll_v2.php` | La tablette récupère les demandes de signature en attente. |
| `device_submit_v2.php` / `device_refuse_v2.php` | La tablette renvoie la signature, ou le refus du client. |
| `device_direct_sign.php` | Signature lancée depuis la tablette elle-même. |
| `device_send_invoice.php` | Document scanné à la tablette, transmis par mail aux destinataires *Envoi facture par mail* (rien n'est stocké dans GLPI). |

Ces adresses sont déclarées à GLPI comme accessibles sans session de navigateur : chacune vérifie elle-même le jeton.
