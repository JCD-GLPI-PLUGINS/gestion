---
title: Faire signer sur une tablette
parent: Guide utilisateur
nav_order: 3
---

# Faire signer sur une tablette

À l'accueil ou à l'atelier, le client signe sur une **tablette posée devant lui**, pendant que vous gardez votre poste.
C'est la **signature déportée**. Elle n'apparaît que si l'administrateur l'a activée et vous a autorisé à la
déclencher, et qu'au moins une tablette active (non bannie) est enregistrée. Il faut aussi pouvoir lire le ticket.

## Pas à pas

1. Ouvrez la fenêtre de signature du bon, comme d'habitude (voir [Faire signer un bon](signer.md)), et saisissez le
   **nom du client**.
2. Dans la carte **Signature déportée (tablette)**, choisissez la tablette (*Tablette accueil*…), puis cliquez sur
   **Demander la signature**.

   ![La carte Signature déportée](../images/signer_bl_bas.png)

3. Le message « En attente de la tablette… » s'affiche. Sur la tablette, le client voit le bon et signe.
4. Dès que la signature revient, le message devient « Signature reçue. » et la signature apparaît dans le cadre de la
   fenêtre.
5. Vérifiez, puis cliquez sur **Signer les BL sélectionnés** comme pour une signature à l'écran.

Si le client refuse de signer sur la tablette, le message « Signature refusée par le client. » s'affiche. Sans
réponse au bout de 8 minutes, la fenêtre arrête d'attendre (« Aucune signature reçue ») : redemandez la signature.
Si la tablette ne reçoit jamais la demande, elle est peut-être reliée à un compte qui ne voit pas ce client :
prévenez l'administrateur. Si la demande est refusée, la carte dit pourquoi en une phrase (par exemple « Ticket
introuvable ou non accessible ») : transmettez-la à l'administrateur.

> **Ce qui se passe en coulisses**
> Chaque tablette fait tourner l'application de signature, qui s'enregistre toute seule auprès de GLPI. Quand vous
> demandez une signature, la demande est mise en attente pour cette tablette ; l'application la récupère, affiche le
> bon au client et renvoie la signature. Le PDF est ensuite signé par GLPI exactement comme pour une signature à
> l'écran.
