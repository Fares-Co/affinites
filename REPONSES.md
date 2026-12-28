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

**Que sont devenues les propriétés emetteur et destinataire ?**

Dans la table, les propriétés emetteur et destinataire sont devenus des colonnes (emetteur\_id et

destinataire\_id), des Int (les id des Profil concernés). Qui sont des clés étrangères vers profil.id.
Si on supprime le profil alors les cœurs sont supprimés en conséquence.

**Question 10:**

**Que compare Doctrine en réalité ?**

Avec findOneBy, Doctrine compare seulement les id des objets Profil aux colonnes emetteur\_id et destinataire\_id de la table cœur.

**Question 11:**

On sait qu'un GET sert a lire, or lors de l'envoi d'un cœur, on viens écrire une ligne en base.

Mais la route utilisée n'accepte que en POST (Si le GET été autorisé la simple ouverture du lien nous permettrait d'envoyer un cœur sans le vouloir).


##### **Partie 3:**

**Question 3: Que représentent c et r ? Pourquoi la condition de jointure inverse-t-elle émetteur et destinataire ?**
c représente le cœur envoyé par l'emetteur et r est celui du destinataire (inverse).


##### **Partie 4:**

**Question5: Pourquoi ne peut-on pas écrire p.age dans la requête alors que profil.age fonctionne dans Twig ?**
Twig travaille sur l'objet PHP, qui sait calculer l'âge, alors que la requête ($qb) travaille dans la base de données, qui n'a que la date de naissance.





