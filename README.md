# Affinités

Site de rencontres fait avec Symfony 6.4, Twig, Doctrine et MySQL.

Auteur : Fares Affes

## Informations

J'ai utilisé l'IA (Claude) pour :

- CSS : la feuille de style a été écrite avec l'IA.
- README : ce fichier a été rédigé et optimisé avec l'IA, pour que le
  lancement du projet soit le plus clair possible.
- Commentaires : les commentaires du code et quelques corrections de texte
  ont été faits par l'IA.

Le fichier `REPONSES.md` contient mes réponses personnelles, écrites avec mes
mots.

## Lancer le projet

Il faut Docker Desktop lancé, et les ports 8000 et 8081 libres.

1. Récupérer le projet et démarrer les conteneurs :

```bash
git clone https://github.com/Fares-Co/affinites.git
cd affinites
docker compose up -d --build
```

2. Entrer dans le conteneur PHP :

```bash
docker exec -it symfony_app bash
cd apptuteur
```

3. Dans le conteneur, installer les dépendances et indiquer la base :

```bash
composer install
echo 'DATABASE_URL="mysql://user:password@db:3306/symfony_db?charset=utf8mb4"' > .env.local
```

4. Créer les tables et charger les 10 profils de démonstration :

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:charger-profils
```

Si la connexion est refusée, MySQL n'a pas fini de démarrer : attendre
30 secondes et relancer la commande.

5. Ouvrir http://localhost:8000/demo/connexion et choisir un profil.
   phpMyAdmin est sur http://localhost:8081.


## Routes du projet

Extrait de `php bin/console debug:router` :

| Nom | Méthode | Chemin |
|---|---|---|
| demo_connexion | GET | /demo/connexion |
| demo_choisir | POST | /demo/connexion/{id} |
| demo_deconnexion | POST | /demo/deconnexion |
| profil_index | GET | /profils |
| profil_show | GET | /profils/{id} |
| profil_nouveau | GET, POST | /profils/nouveau |
| profil_modifier | GET, POST | /profils/{id}/modifier |
| profil_decouvrir | GET | /decouvrir |
| coeur_envoyer | POST | /profils/{id}/coeur |
| coeur_mes_coeurs | GET | /mes-coeurs |
| coeur_retirer | POST | /coeurs/{id}/retirer |
| stats_index | GET | /statistiques |
| tuteur_index | GET | /tuteurs |

Les autres routes (`/index`, `/bonjour`, `/calcul`, formulaires de tuteurs)
viennent des TP précédents.

## Choix

- La session garde seulement l'id et le pseudo du profil. Le profil est relu
  en base à chaque requête, pour avoir des données à jour.
- Les actions qui modifient quelque chose sont en POST avec un jeton CSRF.
- Une contrainte unique empêche d'envoyer deux cœurs au même profil.
- Si un profil est supprimé, ses cœurs le sont aussi (CASCADE).
- Un match n'est pas enregistré : il est calculé à partir des deux cœurs.

## Limites

- Il n'y a pas de mot de passe : on choisit son profil dans une liste.
- N'importe qui peut modifier n'importe quel profil.
- La méthode `profilCourant()` est écrite dans deux contrôleurs : un service
  éviterait cette répétition.
- Les refus s'affichent dans le même style que les messages de réussite.
- Le lien « Détail » de la page Tuteurs ne mène nulle part.
- L'exercice facultatif (blocage, pagination, tri) n'est pas fait.


