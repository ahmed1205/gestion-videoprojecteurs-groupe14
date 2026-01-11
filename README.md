# Gestion Projecteurs HEG

Système de gestion et contrôle de projecteurs pour la HEG via protocole PJLink.

## Description

Cette application Laravel permet de gérer et contrôler des projecteurs via le protocole PJLink. Elle offre une API RESTful complète pour :

- Gérer une liste de projecteurs (CRUD)
- Contrôler l'alimentation (allumer/éteindre)
- Changer les sources d'entrée
- Obtenir le statut et les informations des projecteurs
- Gérer le mute vidéo
- Consulter l'état des lampes et les erreurs
- Opérations par lots sur plusieurs projecteurs

## Protocole PJLink

PJLink est un protocole standardisé de communication avec les projecteurs développé par JBMIA (Japan Business Machine and Information System Industries Association). Cette implémentation supporte les commandes PJLink Class 1.

## Prérequis

- PHP 8.1 ou supérieur
- Composer
- MySQL/MariaDB
- Laravel 10

## Installation

1. Cloner le projet :
```bash
git clone <repository-url>
cd projector-control-backend
```

2. Installer les dépendances :
```bash
composer install
```

3. Configurer l'environnement :
```bash
cp .env.example .env
php artisan key:generate
```

4. Configurer la base de données dans le fichier `.env` :
```
DB_DATABASE=projector_control_heg
DB_USERNAME=votre_utilisateur
DB_PASSWORD=votre_mot_de_passe
```

5. Exécuter les migrations :
```bash
php artisan migrate
```

6. Lancer le serveur de développement :
```bash
php artisan serve
```

## API Endpoints

### Gestion des projecteurs

- `GET /api/projectors` - Liste tous les projecteurs
- `GET /api/projectors/{id}` - Détails d'un projecteur
- `POST /api/projectors` - Créer un projecteur
- `PUT /api/projectors/{id}` - Mettre à jour un projecteur
- `DELETE /api/projectors/{id}` - Supprimer un projecteur

### Test de connexion

- `POST /api/projectors/test-connection` - Tester la connexion à un projecteur

### Contrôle de l'alimentation

- `POST /api/projectors/{id}/power/on` - Allumer le projecteur
- `POST /api/projectors/{id}/power/off` - Éteindre le projecteur
- `GET /api/projectors/{id}/status` - Obtenir le statut d'alimentation

### Informations

- `GET /api/projectors/{id}/info` - Informations complètes du projecteur
- `POST /api/projectors/{id}/sync` - Synchroniser les infos depuis le projecteur

### Contrôle des entrées

- `POST /api/projectors/{id}/input` - Changer la source d'entrée
- `GET /api/projectors/{id}/input` - Obtenir l'entrée actuelle
- `GET /api/projectors/{id}/inputs/available` - Liste des entrées disponibles

### Contrôle vidéo

- `POST /api/projectors/{id}/mute` - Activer/désactiver le mute vidéo

### État du système

- `GET /api/projectors/{id}/lamp` - État des lampes
- `GET /api/projectors/{id}/errors` - État des erreurs

### Opérations par lots

- `POST /api/projectors/batch/power-on` - Allumer plusieurs projecteurs
- `POST /api/projectors/batch/power-off` - Éteindre plusieurs projecteurs

## Structure du projet

```
app/
├── Http/
│   └── Controllers/
│       └── ProjectorController.php    # Contrôleur API
├── Models/
│   └── Projector.php                   # Modèle Eloquent
└── Services/
    ├── PJLinkClient.php                # Client PJLink
    └── ProjectorService.php            # Service de gestion
```

## Exemple d'utilisation

### Créer un projecteur

```bash
POST /api/projectors
{
  "name": "Projecteur Salle A101",
  "ip_address": "192.168.1.100",
  "port": 4352,
  "password": "secret",
  "location": "Salle A101"
}
```

### Allumer un projecteur

```bash
POST /api/projectors/1/power/on
```

### Changer la source d'entrée

```bash
POST /api/projectors/1/input
{
  "type": "1",    # 1=RGB, 2=Video, 3=Digital, 4=Storage, 5=Network
  "number": 1
}
```

## Configuration PJLink

Le port par défaut pour PJLink est **4352**. Assurez-vous que ce port est accessible sur vos projecteurs.

### Types d'entrées PJLink

- `1` : RGB (VGA, DVI-A)
- `2` : Vidéo (Composite, S-Video, Component)
- `3` : Digital (DVI-D, HDMI, SDI)
- `4` : Storage (USB, SD Card)
- `5` : Network (LAN, Network Display)

## Sécurité

- Les projecteurs peuvent nécessiter un mot de passe pour l'authentification PJLink
- Il est recommandé d'utiliser l'authentification Sanctum pour sécuriser l'API
- Les mots de passe des projecteurs sont stockés en clair dans la base de données (considérez le chiffrement pour la production)

## Règles de développement & Gestion Git

### Structure des branches

Le projet utilise une organisation inspirée de GitFlow :

#### Branches principales

- **main**
  - Contient uniquement du code stable, validé, testé et approuvé en Comité de Pilotage (COPIL)
  - Chaque version déployable provient de cette branche
  - Toute mise à jour passe obligatoirement par une Pull Request (PR) validée par au moins un autre développeur

- **develop**
  - Réunit l'ensemble des développements en cours pour préparer les versions futures
  - Chaque fonctionnalité doit provenir d'une feature branch

#### Branches secondaires

- **feature/[nom]**
  - Pour chaque nouvelle fonctionnalité (ex: `feature/gestion-salles`, `feature/authentification`)
  - Créée depuis `develop`
  - Fusionnée dans `develop` via PR une fois validée

- **fix/[nom]**
  - Utilisée uniquement pour corriger un bug identifié (ex: `fix/erreur-affichage`, `fix/connexion-api`)
  - Si le bug concerne une fonctionnalité en cours : fusion vers `develop`
  - Si le bug concerne une version en production : fusion vers `main` puis `develop`

- **hotfix/[nom]**
  - Pour les corrections urgentes en production (ex: `hotfix/probleme-securite`, `hotfix/downtime-projecteurs`)
  - Fusion immédiate vers `main` et `develop` après validation

### Règles de nommage des branches

**Format standardisé :** `type/courte-description`

**Types autorisés :**
- `feature` : nouvelle fonctionnalité
- `fix` : bug non urgent
- `hotfix` : bug critique
- `refactor` : amélioration du code
- `docs` : documentation
- `test` : tests unitaires / intégration

**Exemples :**
```
feature/etat-projecteurs
fix/filtrage-salles
docs/mise-a-jour-planification
refactor/api-authentication
```

### Pull Requests (PR) et validation du code

#### Exigences obligatoires

- Description claire des modifications apportées
- Lien avec l'User Story correspondante
- Tests locaux passés et validés
- Revue obligatoire par au moins un autre développeur
- Le RAQ peut refuser une PR si elle ne respecte pas le PAQ, la sécurité ou les normes ISO 27001

#### Processus

1. Le développeur crée une PR depuis sa branche vers `develop` ou `main`
2. Les autres développeurs effectuent une revue (commentaires, suggestions)
3. Une approbation minimale requise avant fusion
4. Le RAQ vérifie la conformité technique et documentaire
5. Fusion autorisée uniquement quand toutes les conditions sont remplies

### Règles de développement

#### Commits

- Commits courts et fréquents
- Format recommandé : `type: description courte`

**Types possibles :**
- `feat` : nouvelle fonctionnalité
- `fix` : correction de bug
- `docs` : documentation
- `refactor` : refonte sans changement de logique
- `test` : ajout/maj de tests

**Exemples :**
```
feat: ajout du tableau de bord des projecteurs
fix: correction du filtre par bâtiment
docs: ajout du guide d'installation
```

#### Qualité du code

- Respect des conventions de code Laravel
- Pas de code commenté inutile
- Vérification préalable (lint, tests)

### Gestion des versions et intégration continue

Chaque fusion vers `main` génère :
- Une version X.Y.Z selon le document Versioning
- Une validation en COPIL
- Une mise à jour du changelog si nécessaire

Des pipelines d'intégration continue (CI/CD) pourront être ajoutés pour automatiser :
- Les tests
- L'analyse de qualité
- La génération des versions

### Création et gestion du dépôt Git

**Informations du projet :**
- **Responsable de la création :** Faïssal ZAW
- **Plateforme :** GitHub (organisation du groupe)
- **Nom du dépôt :** `gestion-videoprojecteurs-groupe14`
- **Responsable des droits d'accès :** Ahmed BEN ABDESSELEM

**Rôles sur le dépôt :**
- **Maintainers :** Ahmed BEN ABDESSELEM, Faïssal ZAW, Fatma AYDIN
- **Developers :** Fatma AYDIN, Ahmed BEN ABDESSELEM, Faïssal ZAW

**Procédure initiale :**
1. Création du dépôt Git par Faïssal ZAW
2. Ajout des membres avec les bons rôles par Ahmed BEN ABDESSELEM
3. Création des branches principales : `main` et `develop`
4. Mise en place des règles de protection des branches (merge obligatoire via PR)

## Support

Pour toute question ou problème, contactez l'équipe de développement HEG.

## Licence

MIT License
