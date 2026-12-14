# Déploiement de Pincée

Ce document décrit comment l'application est construite, testée et mise en ligne.

## Vue d'ensemble

| Élément | Service | Rôle |
|---|---|---|
| Code et pipeline | GitHub + GitHub Actions | Tests, construction de l'image, déclenchement du déploiement |
| Application | Render (offre gratuite, Docker) | Exécute l'image `Dockerfile.prod` |
| Base de données | Neon (PostgreSQL, offre gratuite) | Données de l'application |
| Photos des recettes | Cloudinary (offre gratuite) | Stockage des images (le disque de Render est éphémère) |

Flux : un `push` sur `dev` ou `main` (ou une pull request) lance les tests. Sur `main`, si les tests et la
construction de l'image réussissent, GitHub Actions appelle le *deploy hook* de Render, qui reconstruit
et redémarre l'application. Au démarrage, les migrations Doctrine sont appliquées automatiquement.

## Fichiers du déploiement

- `Dockerfile.prod` : image de production (FrankenPHP : serveur web et PHP 8.4 dans un seul conteneur).
- `docker/prod/entrypoint.sh` : applique les migrations, ajoute les en-têtes de sécurité, démarre le serveur.
- `render.yaml` : description du service Render.
- `.github/workflows/ci-cd.yml` : pipeline d'intégration et de livraison continues.
- `.dockerignore` : fichiers exclus de l'image.

Le `Dockerfile` et le `compose.yaml` existants restent réservés au développement.

## Variables d'environnement de production

| Variable | Valeur | Remarque |
|---|---|---|
| `APP_ENV` | `prod` | Définie dans `render.yaml` |
| `APP_SECRET` | générée par Render | Ne jamais réutiliser la valeur de `.env.dev` |
| `TRUSTED_PROXIES` | `REMOTE_ADDR` | Render termine le HTTPS |
| `DATABASE_URL` | chaîne de connexion Neon | À saisir dans Render (secret) |
| `CLOUDINARY_URL` | `cloudinary://clé:secret@nom` | À saisir dans Render (secret) |

Aucun secret n'est enregistré dans le dépôt.

## Mise en place (une seule fois)

### 1. Base de données (Neon)

1. Créer un compte sur neon.tech et un projet (région Europe).
2. Dans « Connection details », décocher « Pooled connection » et copier la chaîne de connexion.
3. Ajouter `&serverVersion=16&charset=utf8` à la fin. Résultat attendu :
   `postgresql://utilisateur:motdepasse@ep-xxxx.eu-central-1.aws.neon.tech/neondb?sslmode=require&serverVersion=16&charset=utf8`

### 2. Photos (Cloudinary)

1. Créer un compte sur cloudinary.com.
2. Dans le tableau de bord, copier la valeur « API environment variable » : `cloudinary://clé:secret@nom`.

### 3. Application (Render)

1. Fusionner `dev` dans `main` (Render lit `render.yaml` sur `main`).
2. Sur render.com : *New* → *Blueprint*, choisir le dépôt `pincee`, branche `main`.
3. Renseigner `DATABASE_URL` et `CLOUDINARY_URL` quand Render les demande.
4. Attendre la fin du premier déploiement, puis ouvrir l'adresse `https://pincee-xxxx.onrender.com`.

### 4. Livraison continue (GitHub)

1. Dans Render : service `pincee` → *Settings* → *Deploy Hook* : copier l'adresse.
2. Dans GitHub : dépôt → *Settings* → *Secrets and variables* → *Actions* → *New repository secret*.
   Nom : `RENDER_DEPLOY_HOOK_URL`, valeur : l'adresse copiée.

### 5. Premier administrateur

Render gratuit n'offre pas de terminal. La commande se lance depuis l'ordinateur, vers la base Neon :

1. Créer un compte depuis le site en ligne.
2. Puis, dans le dossier du projet (conteneurs de développement lancés) :

```bash
docker compose exec -e DATABASE_URL="<chaîne Neon>" php php bin/console app:create-admin adresse@exemple.fr
```

3. Se connecter, puis créer les catégories et les ingrédients depuis l'espace d'administration.

## Sauvegarde et restauration

La base est sauvegardée à la demande avec `pg_dump` :

```bash
pg_dump "<chaîne Neon sans serverVersion ni charset>" --no-owner --format=custom --file=pincee-$(date +%F).dump
```

Restauration vers une base vide :

```bash
pg_restore --no-owner --dbname="<chaîne de la nouvelle base>" pincee-AAAA-MM-JJ.dump
```

Les photos restent chez Cloudinary et ne sont pas concernées par cette sauvegarde.

## Retour arrière

Dans Render, onglet *Events* : choisir un déploiement précédent et cliquer sur *Rollback*.
Les migrations déjà appliquées ne sont pas annulées : une migration doit donc rester compatible
avec la version précédente de l'application.

## Limites de l'offre gratuite

- Le service s'endort après 15 minutes sans visite : la première page met environ une minute à s'afficher.
- Les sessions sont stockées sur le disque du serveur : après un réveil, les utilisateurs doivent se reconnecter.
- La base Neon se met en veille quand elle n'est pas utilisée et se réveille à la requête suivante.
