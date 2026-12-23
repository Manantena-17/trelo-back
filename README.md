# Gestion de tickets UAZ — Vue 3 + Laravel 12 + MongoDB

## Installation (5 étapes)
1. Prérequis : MongoDB 7, PHP 8.3 + extension `mongodb`, Composer, Node 20, mongosh.
2. Base de données :
   `cd back_trello && for f in examen_taches 01_creation 02_donnees 03_migration 04_index 05_admin; do mongosh mongo/$f.js; done`
   (`05_admin.js` demande les mots de passe de `app_tickets` et `tableau_de_bord`.)
3. Backend : `cp .env.example .env`, renseigner le mot de passe d'`app_tickets` dans
   `MONGODB_URI`, puis `composer install && php artisan key:generate && php artisan serve`.
4. Frontend : `cd front_trello && cp .env.example .env && npm install && npm run dev`.
5. Ouvrir http://localhost:5173

## Comptes de test (mot de passe : `password`)
| Rôle | Email |
|---|---|
| Propriétaire (projet « Website Redesign ») | jean@test.com |
| Administrateur (même projet) | marie@test.com |
| Membre (même projet) | paul@test.com |
| Hors projet | zo@test.com |

## Organisation
- `back_trello/mongo/` : scripts de la base (parties A et E)
- `back_trello/app/Repositories/` : règles de gestion dans les filtres MongoDB (C) et agrégations (D)
- `back_trello/tests/refus.sh` : preuves des refus et de l'injection NoSQL
- Mot de passe oublié et notifications : envoyés par email (SMTP, configuré dans `.env`)
