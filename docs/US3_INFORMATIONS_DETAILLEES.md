# US3 - Informations détaillées

## Description
Cette User Story implémente la fonctionnalité d'affichage des informations détaillées d'un projecteur spécifique avec synchronisation en temps réel des données via le protocole PJLink.

## Fonctionnalités implémentées

### 1. Endpoint API détaillé (`GET /api/projectors/{id}`)
L'endpoint `show()` du `ProjectorController` a été amélioré pour retourner des informations enrichies :
- **Données de base** : ID, nom, adresse IP, port, emplacement, fabricant, modèle
- **Données en temps réel** :
  - Statut d'alimentation (allumé, éteint, en chauffe, en refroidissement)
  - Source d'entrée actuelle
  - État des lampes avec heures d'utilisation
  - État des erreurs (ventilateur, lampe, température, couvercle, filtre)
  - Informations du projecteur (nom du fabricant, nom du produit, classe PJLink)
- **État de connexion** : indicateur en ligne/hors ligne, timestamp de la dernière vérification

### 2. Composant React `ProjectorDetails`
Un composant React complet qui affiche les informations détaillées :
- **Interface utilisateur responsive** avec Tailwind CSS
- **Actualisation automatique** toutes les 30 secondes
- **Bouton d'actualisation manuel** pour rafraîchir les données à la demande
- **Gestion des états** :
  - Loading pendant le chargement
  - Affichage des erreurs avec possibilité de réessayer
  - Affichage adapté pour projecteurs en ligne/hors ligne
- **Visualisation claire** :
  - Badges de statut colorés
  - Sections organisées (connexion, matériel, état en temps réel, lampes, erreurs)
  - Heures d'utilisation des lampes
  - Détails des erreurs système

### 3. Tests unitaires

#### Tests PHP (PHPUnit)
Fichier : `tests/Feature/ProjectorDetailsTest.php`
- ✅ Test de l'endpoint avec projecteur en ligne
- ✅ Test de l'endpoint avec projecteur hors ligne
- ✅ Test du retour 404 pour projecteur inexistant
- ✅ Test de la structure complète des données
- ✅ Test du timestamp de vérification
- ✅ Création d'une factory `ProjectorFactory` pour faciliter les tests

#### Tests React (Jest + React Testing Library)
Fichier : `resources/js/components/ProjectorDetails.test.jsx`
- ✅ Test d'affichage du loader pendant le chargement
- ✅ Test d'affichage des informations d'un projecteur en ligne
- ✅ Test des badges de statut d'alimentation
- ✅ Test d'affichage des heures d'utilisation des lampes
- ✅ Test d'affichage des erreurs système
- ✅ Test du message pour projecteur hors ligne
- ✅ Test de gestion des erreurs de requête
- ✅ Test du bouton réessayer
- ✅ Test du bouton actualiser
- ✅ Test des différents états de statut
- ✅ Test de la gestion des informations optionnelles manquantes

## Structure des fichiers créés/modifiés

```
app/Http/Controllers/
  └── ProjectorController.php (modifié)

resources/js/components/
  ├── ProjectorDetails.jsx (créé)
  └── ProjectorDetails.test.jsx (créé)

tests/Feature/
  └── ProjectorDetailsTest.php (créé)

database/factories/
  └── ProjectorFactory.php (créé)

Configuration:
├── vite.config.js (modifié - ajout plugin React)
├── jest.config.js (créé)
├── jest.setup.js (créé)
├── babel.config.json (créé)
└── package.json (modifié - ajout scripts test)
```

## Dépendances ajoutées

### Production
- `react` : ^18.3.1
- `react-dom` : ^18.3.1
- `@vitejs/plugin-react` : ^4.3.4

### Développement
- `jest` : ^29.7.0
- `@testing-library/react` : ^16.3.2
- `@testing-library/jest-dom` : ^6.9.1
- `@testing-library/user-event` : ^14.6.1
- `jest-environment-jsdom` : ^29.7.0
- `@babel/preset-env` : ^7.29.0
- `@babel/preset-react` : ^7.28.5
- `babel-jest` : ^29.7.0
- `axios-mock-adapter` : ^2.1.0
- `identity-obj-proxy` : ^3.0.0

## Commandes de test

### Tests PHP (PHPUnit)
```bash
php artisan test --filter ProjectorDetailsTest
```

### Tests React (Jest)
```bash
npm test                    # Exécuter tous les tests
npm run test:watch          # Mode watch
npm run test:coverage       # Avec couverture de code
```

## Exemple d'utilisation du composant React

```jsx
import ProjectorDetails from './components/ProjectorDetails';

function App() {
  return (
    <div>
      <ProjectorDetails projectorId={1} />
    </div>
  );
}
```

## Réponse API exemple

```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Projecteur Salle A101",
    "ip_address": "192.168.1.100",
    "port": 4352,
    "location": "Salle A101",
    "manufacturer": "Epson",
    "model": "EB-2250U",
    "is_active": true,
    "created_at": "2026-01-01T10:00:00.000000Z",
    "updated_at": "2026-01-01T10:00:00.000000Z",
    "live_status": {
      "power": "1",
      "input": "31"
    },
    "live_info": {
      "manufacturer_name": "EPSON",
      "product_name": "EB-2250U",
      "class": "1"
    },
    "lamp_status": {
      "lamp1_hours": 1250,
      "lamp2_hours": 850
    },
    "error_status": {
      "fan": "0",
      "lamp": "0",
      "temperature": "0",
      "cover": "0",
      "filter": "0",
      "other": "0"
    },
    "is_online": true,
    "last_check": "2026-02-26T12:00:00+00:00"
  }
}
```

## Commits réalisés

1. ✅ `feat: amélioration endpoint show pour informations détaillées en temps réel`
2. ✅ `feat: configuration React avec Vite`
3. ✅ `feat: création composant React pour détails projecteur`
4. ✅ `test: ajout tests unitaires pour endpoint détails projecteur`
5. ✅ `test: configuration Jest et tests unitaires pour composant React`

## Prochaines étapes

Pour compléter l'intégration :
1. Créer une route dans l'application web pour afficher le composant
2. Ajouter un lien depuis la liste des projecteurs vers la page de détails
3. Implémenter un système de navigation (React Router)
4. Ajouter des contrôles d'action (allumer/éteindre, changer source) sur la page de détails

## Notes techniques

- Le composant React utilise `axios` pour les appels API
- L'actualisation automatique se fait toutes les 30 secondes
- Les tests utilisent `MockAdapter` pour simuler les réponses API
- Les badges de statut sont codés par couleur pour une meilleure UX
- La gestion des erreurs est robuste avec possibilité de retry
- Le composant est fully responsive avec Tailwind CSS
