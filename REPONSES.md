##### **Partie 1:**

**Question 5:**

**a- Pourquoi conserver l'identifiant en session plutôt que l'objet Profil lui-même ?**

**b- Pourquoi relire le profil en base à chaque requête ?**

a -> C'est le profil a un instant donné,  donc si une donnée comme la ville change ensuite on verrait encore l'ancienne. Mais l'id ne change pas car il permet de retrouver le Profil.

b-> Si il y a un changement de données dans le profil, on relit le profil pour pouvoir s'en apercevoir. Et si il est dés activité ou supprimer on aurait alors null.



**Question 6:**

**Pourquoi les routes qui modifient la session sont-elles en POST avec un jeton CSRF, alors qu'elles n'écrivent rien en base ?**

\-> Premièrement, le Jeton CSRF, c'est une question de sécurité. Un autre site pourrait changer le profil sans qu'on l'aperçois.
Et pour le POST, la session change tout de même donc les routes ont un impact, alors qu'un GET lit seulement.



##### **Partie 2:**

**Question 2:Quel est le type PHP de la propriété $emetteur : un entier ou un objet ?**
Le type PHP de $emetteur est un objet -> Profil. (La personne qui envoi le cœur).



**Question 6:**

**a- Que sont devenues les propriétés emetteur et destinataire ?**

Dans la table, les propriétés emetteur et destinataire sont devenus des colonnes (emetteur\_id et 

destinataire\_id), des Int (les id des Profil concernés). Qui sont des clés étrangères vers profil.id.
Si on supprime le profil alors les cœurs sont supprimés en conséquence.



