# Conformité aux règles de base

## Besoin 1 : Authentification

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Mot de passe conservé en clair | Hachage avec `password_hash`, vérification avec `password_verify`, aucune écriture du mot de passe dans les journaux. | `app/services/UserService.php`, `app/controllers/AuthController.php`, `app/controllers/ProfileController.php` |
| Jeton sans expiration | Jetons de réinitialisation hachés, limités dans le temps et marqués comme utilisés ; expiration d’inactivité de session. | `app/repositories/PasswordResetRepository.php`, `app/bootstrap.php` |
| Erreur de connexion trop précise | Même message d’échec pour un compte inconnu ou un mot de passe faux ; vérification d’un hash généré pour un compte absent. | `app/controllers/AuthController.php` |
| Absence de limite de tentatives | Enregistrement des échecs par adresse et IP, fenêtre et seuil configurés, effacement à la connexion réussie. | `app/repositories/LoginAttemptRepository.php`, `app/controllers/AuthController.php`, `app/config.php` |
| Secret JWT dans le code | Aucun JWT ; l’application utilise les sessions PHP. | `app/bootstrap.php`, `app/controllers/AuthController.php` |

## Besoin 2 : Autorisation

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Contrôle limité à l’interface | Chaque action contrôlée vérifie le rôle et la connexion dans le contrôleur. | `app/services/AuthService.php`, `app/controllers/` |
| Rôle fourni par le navigateur | L’inscription impose `membre`, le profil n’a pas de champ rôle et les services ignorent les valeurs entrantes. | `app/controllers/AuthController.php`, `app/controllers/ProfileController.php`, `app/services/UserService.php` |
| Route d’API oubliée | L’unique route API est explicitement publique pour la validation de l’inscription ; elle ne fournit que des erreurs de validation. | `app/routes.php`, `app/controllers/AuthController.php` |
| Accès aux emprunts d’un autre membre | La lecture et l’annulation vérifient la propriété dans la requête préparée ; une ressource étrangère répond 404. | `app/repositories/LoanRepository.php`, `app/controllers/LoanController.php` |
| Trop de rôles | Le schéma accepte seulement `admin` et `membre`. | `database/schema.sql` |

## Besoin 3 : Navigation

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Menu identique pour tous | Le layout adapte ses liens au visiteur, au membre ou à l’administrateur. | `app/views/layout.php` |
| Aucun retour vers la liste | Les fiches, formulaires et confirmations proposent un retour ou une annulation. | `app/views/books/`, `app/views/categories/`, `app/views/loans/` |
| Liens menant à une page absente | Routes de menu enregistrées et parcours des liens du menu par le script de fumée. | `app/routes.php`, `tests/smoke.sh` |
| État perdu au rafraîchissement | Recherche, filtres, tri et pagination utilisent les paramètres GET. | `app/controllers/BookController.php`, `app/repositories/BookRepository.php`, `app/views/books/` |
| Trop de niveaux dans le fil d’Ariane | Les pages affichent au plus trois niveaux et l’accueil est omis sur la page d’accueil. | `app/helpers/functions.php`, `app/views/layout.php` |

## Besoin 4 : Liste

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Tout charger avant pagination | Les listes utilisent `LIMIT`, `OFFSET` et des comptes SQL préparés. | `app/services/Pagination.php`, `app/repositories/BookRepository.php`, `app/repositories/LoanRepository.php`, `app/repositories/UserRepository.php` |
| Recherche à chaque frappe | Le JavaScript attend 300 ms avant le chargement partiel ; le formulaire GET fonctionne sans JavaScript. | `public/js/app.js`, `app/controllers/BookController.php` |
| Tri limité aux lignes visibles | Les tris autorisés sont appliqués par SQL sur l’ensemble filtré. | `app/repositories/BookRepository.php`, `app/repositories/LoanRepository.php` |
| Liste vide sans explication | Chaque liste présente un message adapté et le catalogue propose une remise à zéro des filtres. | `app/views/books/table.php`, `app/views/loans/`, `app/views/admin/`, `app/views/categories/` |
| Filtres perdus en revenant | Le catalogue transmet un chemin local de retour avec sa chaîne de requête. | `app/views/books/table.php`, `app/controllers/BookController.php` |

## Besoin 5 : Détail

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Identifiant absent ou invalide non géré | Les identifiants sont vérifiés et les ressources absentes renvoient la page 404. | `app/controllers/BookController.php`, `app/helpers/functions.php`, `app/views/errors/404.php` |
| Requêtes répétées pour chaque ligne | Le livre et sa catégorie sont chargés par jointure ; l’historique complet est chargé par une requête jointe. | `app/repositories/BookRepository.php`, `app/controllers/BookController.php` |
| Données sensibles exposées | L’historique administrateur n’inclut que le prénom et le nom des membres. | `app/controllers/BookController.php`, `app/views/books/show.php` |
| Action visible ou exécutable sans droit | Les commandes affichées dépendent du rôle et les contrôleurs vérifient de nouveau le rôle. | `app/views/books/show.php`, `app/controllers/BookController.php` |
| Lien de détail impossible à partager | La fiche est accessible à l’identifiant et le garde renvoie le visiteur vers la connexion avec un `next` local validé. | `app/controllers/BookController.php`, `app/services/AuthService.php`, `app/controllers/AuthController.php` |

## Besoin 6 : Formulaire

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Validation uniquement côté navigateur | Les mêmes règles serveur sont appliquées aux POST ; la validation AJAX appelle également `Validator`. | `app/services/Validator.php`, `app/controllers/` |
| Message d’erreur vague | Les méthodes de validation associent une erreur à chaque champ. | `app/services/Validator.php`, `app/views/` |
| Double envoi | Les formulaires suivent PRG et le JavaScript désactive leur bouton pendant l’envoi. | `app/controllers/`, `public/js/app.js` |
| Saisie perdue après erreur | Les valeurs non sensibles sont réaffichées et les mots de passe ne sont jamais conservés. | `app/helpers/functions.php`, `app/views/` |
| Trop de champs simultanés | Le formulaire de livre reste limité à ses cinq champs ; les paramètres du profil sont séparés en formulaires indépendants. | `app/views/books/form.php`, `app/views/profile/index.php` |

## Besoin 7 : Suppression

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Absence de confirmation | La suppression et la purge disposent d’une page GET de confirmation puis d’un POST. | `app/controllers/BookController.php`, `app/controllers/CategoryController.php`, `app/views/books/`, `app/views/categories/delete.php` |
| Données liées orphelines | Clés étrangères activées, contraintes RESTRICT et contrôles métier avant suppression. | `database/schema.sql`, `app/bootstrap.php`, `app/controllers/BookController.php`, `app/controllers/CategoryController.php` |
| Suppression sans autorisation | Les contrôleurs exigent le rôle administrateur et la protection CSRF couvre chaque POST. | `app/controllers/BookController.php`, `app/controllers/CategoryController.php`, `app/bootstrap.php` |
| Restauration impossible | Les livres supprimés logiquement sont listés dans la corbeille et restaurables par POST. | `app/repositories/BookRepository.php`, `app/controllers/BookController.php`, `app/views/books/trash.php` |

## Besoin 8 : Tableau de bord

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Trop d’indicateurs | Le tableau présente les six indicateurs demandés, sans mesure supplémentaire. | `app/services/DashboardService.php`, `app/views/admin/dashboard.php` |
| Chiffres sans date ni source | Chaque ligne affiche sa table source et l’heure de calcul. | `app/views/admin/dashboard.php` |
| Calculs lourds à chaque ouverture | Les valeurs reposent sur des comptes SQL et des regroupements, sans requête par ligne. | `app/repositories/LoanRepository.php`, `app/repositories/BookRepository.php`, `app/services/DashboardService.php` |
| Graphique inadapté | Un histogramme SVG présente les demandes groupées par jour ou semaine, avec un tableau accessible. | `app/services/DashboardService.php`, `app/views/admin/dashboard.php` |
| Totaux différents des listes | Les indicateurs et les listes partagent les mêmes dépôts et les mêmes statuts SQL. | `app/services/DashboardService.php`, `app/repositories/LoanRepository.php` |

## Besoin 9 : Profil et paramètres

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Mot de passe changé sans l’ancien | Le mot de passe actuel est vérifié avant le changement. | `app/controllers/ProfileController.php` |
| Rôle modifiable depuis le profil | Aucun champ rôle n’est affiché ou traité. | `app/views/profile/index.php`, `app/controllers/ProfileController.php` |
| Préférence perdue à la déconnexion | Le nombre de lignes est persisté en base et relu avec le profil. | `app/repositories/UserRepository.php`, `app/controllers/ProfileController.php` |
| E-mail changé sans vérification | Le mot de passe actuel et l’unicité sont obligatoires. | `app/controllers/ProfileController.php`, `app/services/Validator.php` |
| Paramètres éparpillés | Les quatre formulaires indépendants sont regroupés sur une page Profil. | `app/views/profile/index.php` |

## Besoin 10 : Retour utilisateur

| Piège à éviter | Comment il est évité | Fichier concerné |
|---|---|---|
| Erreur technique visible | Les erreurs serveur sont journalisées hors du dossier public ; la page 500 reste générique. | `app/bootstrap.php`, `app/views/errors/500.php` |
| Chargement qui ne se termine pas | Les erreurs réseau de recherche affichent un message ; les états de chargement sont textuels. | `public/js/app.js`, `public/js/validation-ajax.js` |
| Message qui disparaît trop vite | Les messages flash ne sont pas temporisés. | `app/helpers/functions.php`, `app/views/layout.php` |
| Couleur seule comme signal | Chaque alerte possède un préfixe textuel et un rôle ARIA. | `app/views/layout.php` |
| Aucune confirmation d’action | Les contrôleurs ajoutent un message flash de succès ou d’échec après les actions. | `app/controllers/`, `app/views/partials/flash.php` |

## Choix d’interprétation

- Le squelette déclarait `flight/flight`, identifiant Composer introuvable. Le manifeste utilise `mikecao/flight` en version 2, publication Packagist du framework Flight demandé.
- La description du profil annonce trois sections, puis définit quatre formulaires distincts (informations, mot de passe, adresse e-mail, préférence). Les quatre sont présentés séparément sur la même page.
- L’initialisation de démonstration crée vingt-huit livres exactement, ce qui satisfait le minimum de données et la vérification des pages de 10, 10 et 8 lignes.
- La sélection de période du tableau de bord regroupe les demandes par semaine civile pour les périodes de 30 et 90 jours, et par jour pour la période de 7 jours.
