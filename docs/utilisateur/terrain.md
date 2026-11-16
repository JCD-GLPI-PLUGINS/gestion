---
title: Sur le terrain
parent: Guide utilisateur
nav_order: 5
---

# Sur le terrain

Quatre aides pour le technicien en intervention.

## Sans réseau : la signature part plus tard

Vous êtes dans un sous-sol, le réseau ne passe pas, et le client a déjà signé ? **Rien n'est perdu.** Quand
l'envoi échoue, la signature est gardée dans le navigateur du téléphone ou de l'ordinateur, puis **renvoyée toute
seule** dès que le réseau revient, à la première page GLPI ouverte, même un autre ticket. Le PDF est alors produit
comme si l'envoi avait marché du premier coup.

Seule condition : rouvrir GLPI **sur le même appareil et le même navigateur** que celui de la signature.

## Les boutons flottants

Quand le plugin RP n'est **pas** installé, Gestion affiche ses propres boutons ronds en bas de l'écran :

- sur l'**accueil** : scanner un bon ou le rechercher par mot-clé ;
- dans un **ticket** : ouvrir la signature des bons du ticket.

Vous choisissez où ils apparaissent dans **Mes préférences → onglet Boutons flottants** : jamais, sur téléphone seulement
(recommandé) ou partout. Quand RP est installé, ce sont ses boutons qui s'affichent, avec les mêmes fonctions et les
rapports en plus.

## Depuis le planning

Si l'administrateur l'a activé, un numéro de bon écrit dans un événement du **planning** de GLPI devient cliquable : un
clic ouvre la fenêtre de signature de ce bon.

## À l'ajout d'une tâche

Si l'administrateur vous y a autorisé, la fenêtre de signature s'ouvre **toute seule** quand vous enregistrez une
tâche dans l'état choisi (**Fait**, par défaut) sur un ticket qui a des bons à signer : la fin de l'intervention
enchaîne directement sur la signature du client.
