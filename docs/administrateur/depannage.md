---
title: Dépannage
parent: Guide administrateur
nav_order: 6
---

# Dépannage

## Par où commencer

1. **Le journal du plugin** : `files/_log/plugin-gestion.log`. Chaque signature, envoi de mail, erreur de Sage ou de
   fichier y est écrite, avec son contexte.
2. **Le journal PHP de GLPI** : `files/_log/php-errors.log`.
3. **Les journaux des mails** : `files/_log/mail.log` et `mail-error.log`.
4. **Le journal de la signature à distance** : `files/_log/plugin-gestion-esign.log` (demandes, relances, preuves).

## Les cas les plus courants

| Symptôme | Cause probable | Que faire |
|---|---|---|
| Pas d'onglet **Signatures (BL)** dans les tickets | Droit *Documents à signer → Lecture* absent | [Droits](droits.md) |
| Aucun bon trouvé à la recherche | Aucune source active, ou Sage injoignable (message « Sage est injoignable ») | Carte *Gestion* : recherche locale, connexion Sage ; tester l'URL et le jeton Sage |
| Le champ du jeton Sage le signale illisible ; « Secret illisible » dans le journal | La clé de chiffrement de GLPI a changé ou a été perdue | Ressaisir le jeton, sauvegarder |
| La signature recouvre du texte, ou tombe à côté | Positions réglées pour un autre modèle de bon | [Positionnement des éléments](configuration.md) : X depuis la gauche, Y depuis le bas, en millimètres, sur la dernière page |
| « Fichier introuvable sur le disque » | Le document GLPI pointe vers un fichier absent (ancien bon, dossier déplacé) | Vérifier `files/_plugins/gestion/` ; rattacher de nouveau le bon |
| La signature s'arrête avec un message de dossier | Le dossier *client / année / mois* n'a pas pu être créé | Droits d'écriture du serveur web sur `files/_plugins/gestion/` |
| Le mail au client ne part pas | *Envoi des PDF par mail* sur Non, case non cochée, ou adresse vide | Carte *Gestion* ; `mail-error.log` |
| Le client ne reçoit pas le lien de signature à distance | Notifications de GLPI coupées (le lien est alors montré au technicien), ou adresse erronée | Activer les notifications ; **Relancer** depuis le bloc en attente du ticket |
| Le lien de signature n'est plus valable, ou ne s'ouvre pas chez le client | Lien expiré, annulé ou remplacé par une relance ; *URL de l'application* de GLPI injoignable de l'extérieur | Renvoyer une demande ; **Configuration → Générale**, *URL de l'application* |
| Pas de relance, des demandes jamais expirées | La tâche automatique **esign** ne tourne pas | **Configuration → Actions automatiques** |
| Un bon signé avant le 16/11/2026 affiche une heure de signature en retard d'une ou deux heures | Signé seul, depuis une application ou une tablette, il était daté à l'heure du serveur (UTC) | Rien à faire : les signatures suivantes sont datées à l'heure locale ; l'heure enregistrée des anciens bons n'est pas modifiée |
| Aucune tablette dans la fenêtre de signature | Signature déportée inactive, utilisateur non autorisé, ou tablette bannie | [Tablettes](options.md) |
| Fiches ticket ou utilisateur en erreur après une mise à jour | Cache de GLPI à vider | `php bin/console cache:clear` (voir [Installation](installation.md)) |
| Un ancien comportement persiste après une mise à jour | Le navigateur garde l'ancien script | La révision des fichiers JS est montée à chaque correction : recharger la page suffit en général |

## Les signatures hors ligne

Une signature validée sans réseau est gardée dans le navigateur de l'appareil et renvoyée au retour du réseau. Si un
technicien signale une signature « perdue », elle attend peut-être encore sur son téléphone : il suffit qu'il ouvre
GLPI sur cet appareil. Côté serveur, la table `glpi_plugin_gestion_offline_queue` retient chaque signature rejouée,
pour qu'un rejeu ne signe pas deux fois (ni n'envoie deux mails) quand la première tentative avait en fait abouti ;
ses incidents vont au journal du plugin (« File hors-ligne : … »).
