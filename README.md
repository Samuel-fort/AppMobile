# Mini-bibliothèque

Application web PHP avec Flight 2, SQLite et deux rôles : administrateur et membre.

## Prérequis

- PHP 7.2 ou ultérieur avec `pdo_sqlite` et `mbstring`
- Composer
- `curl` pour le script de vérification

## Installation

À la racine du projet :

```sh
composer install
php database/init.php --demo
```

Le script demande les informations du premier administrateur. Le mot de passe est saisi dans le terminal, puis stocké sous forme hachée. Il ne faut pas placer de mot de passe dans le code ou dans le dépôt. L’option `--demo` ajoute six catégories et vingt-huit ouvrages ; aucun membre ou emprunt de démonstration n’est créé.

Le script est réexécutable : il ne crée pas un second administrateur et ne duplique pas les ouvrages de démonstration.

## Lancement

```sh
php -S localhost:8000 -t public public/router.php
```

Ouvrir ensuite `http://localhost:8000/`. Le catalogue et les journaux SQLite résident sous `storage/`, en dehors du dossier public.

## Vérification

Avec le serveur actif et la base initialisée :

```sh
tests/smoke.sh
```

Le script utilise des comptes temporaires aux mots de passe générés pendant son exécution, puis les supprime. L’URL du serveur peut être modifiée avec la variable `BASE_URL`.

Vérification syntaxique PHP :

```sh
find app database public -type f -name '*.php' -print0 | xargs -0 -n1 php -l
```

## Comptes

Le premier compte administrateur est créé par `database/init.php`. Les membres s’inscrivent depuis l’écran d’inscription. Les mots de passe ne sont ni fournis par défaut ni conservés dans le dépôt.

## Structure

- `app/controllers/` : contrôleurs des routes
- `app/services/` : validation, authentification, pagination et règles métier
- `app/repositories/` : accès PDO préparé à SQLite
- `app/views/` : pages, layout et fragments partagés
- `database/` : schéma et initialisation
- `public/` : point d’entrée, CSS local et JavaScript natif
- `storage/` : base SQLite et journaux générés
- `tests/smoke.sh` : vérifications HTTP et des règles transversales

Flight est distribué sous le nom Composer `mikecao/flight` en version 2. Le nom `flight/flight` présent dans le squelette n’est pas publié sur Packagist ; le manifeste utilise donc le nom officiel du même framework.
