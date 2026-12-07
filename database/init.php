<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/repositories/UserRepository.php';
require_once dirname(__DIR__) . '/app/repositories/CategoryRepository.php';
require_once dirname(__DIR__) . '/app/services/Validator.php';

$storage = dirname(DB_PATH);
if (!is_dir($storage) && !mkdir($storage, 0775, true)) {
    fwrite(STDERR, "Impossible de créer le dossier storage.\n");
    exit(1);
}
$pdo = new PDO('sqlite:' . DB_PATH, null, null, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
$pdo->exec('PRAGMA foreign_keys = ON');
$schema = file_get_contents(__DIR__ . '/schema.sql');
if ($schema === false) {
    fwrite(STDERR, "Impossible de lire le schéma SQLite.\n");
    exit(1);
}
$pdo->exec($schema);
$users = new UserRepository($pdo);
$admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
if (!$admins) {
    $read = function ($label) {
        fwrite(STDOUT, $label . ' : ');
        $line = fgets(STDIN);
        return trim($line === false ? '' : $line);
    };
    $email = $read('Adresse e-mail');
    $nom = $read('Nom');
    $prenom = $read('Prénom');
    $telephone = $read('Téléphone');
    fwrite(STDOUT, 'Mot de passe : ');
    $masked = function_exists('stream_isatty') && stream_isatty(STDIN) && function_exists('shell_exec');
    if ($masked) {
        shell_exec('stty -echo');
    }
    $passwordLine = fgets(STDIN);
    if ($masked) {
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    $password = trim($passwordLine === false ? '' : $passwordLine);
    $validation = Validator::validateRegister(array('email' => $email, 'nom' => $nom, 'prenom' => $prenom,
        'telephone' => $telephone, 'password' => $password, 'confirm_password' => $password), $users);
    if (!$validation['ok']) {
        foreach ($validation['errors'] as $message) {
            if ($message !== '') { fwrite(STDERR, $message . PHP_EOL); }
        }
        exit(1);
    }
    $users->create($validation['values']['nom'], $validation['values']['prenom'], $validation['values']['email'],
        password_hash($password, PASSWORD_DEFAULT), $validation['values']['telephone'], 'admin');
    unset($password, $passwordLine);
    fwrite(STDOUT, "Le compte administrateur a été créé.\n");
} else {
    fwrite(STDOUT, "Un compte administrateur existe déjà.\n");
}

if (in_array('--demo', $argv, true)) {
    $seed = array(
        'Romans' => array(
            array('Les Misérables','Victor Hugo',1862), array('Notre-Dame de Paris','Victor Hugo',1831),
            array('Le Comte de Monte-Cristo','Alexandre Dumas',1844), array('Les Trois Mousquetaires','Alexandre Dumas',1844),
            array('Madame Bovary','Gustave Flaubert',1857)
        ),
        'Littérature étrangère' => array(
            array('Orgueil et Préjugés','Jane Austen',1813), array('Jane Eyre','Charlotte Brontë',1847),
            array('Les Hauts de Hurlevent','Emily Brontë',1847), array('Moby-Dick','Herman Melville',1851),
            array('David Copperfield','Charles Dickens',1850)
        ),
        'Science-fiction' => array(
            array('Vingt mille lieues sous les mers','Jules Verne',1870), array('De la Terre à la Lune','Jules Verne',1865),
            array('La Guerre des mondes','H. G. Wells',1898), array('La Machine à explorer le temps','H. G. Wells',1895),
            array('Frankenstein','Mary Shelley',1818)
        ),
        'Policier' => array(
            array('Le Chien des Baskerville','Arthur Conan Doyle',1902), array('Une étude en rouge','Arthur Conan Doyle',1887),
            array('Le Mystère de la chambre jaune','Gaston Leroux',1907), array('Le Crime de l’Orient-Express','Agatha Christie',1934),
            array('L’Affaire Protheroe','Agatha Christie',1930)
        ),
        'Essais' => array(
            array('Le Contrat social','Jean-Jacques Rousseau',1762), array('L’Esprit des lois','Montesquieu',1748),
            array('Discours de la méthode','René Descartes',1637), array('De la démocratie en Amérique','Alexis de Tocqueville',1835)
        ),
        'Poésie et théâtre' => array(
            array('Les Fleurs du mal','Charles Baudelaire',1857), array('Le Cid','Pierre Corneille',1637),
            array('Phèdre','Jean Racine',1677), array('Roméo et Juliette','William Shakespeare',1597)
        )
    );
    $categoryRepo = new CategoryRepository($pdo);
    $insertBook = $pdo->prepare('INSERT INTO books(titre,auteur,annee,description,category_id,created_at,updated_at) VALUES(?,?,?,?,?,?,?)');
    foreach ($seed as $categoryName => $items) {
        $statement = $pdo->prepare('SELECT id FROM categories WHERE nom=? COLLATE NOCASE');
        $statement->execute(array($categoryName));
        $categoryId = $statement->fetchColumn();
        if (!$categoryId) {
            $categoryRepo->create($categoryName);
            $categoryId = $pdo->lastInsertId();
        }
        foreach ($items as $item) {
            $statement = $pdo->prepare('SELECT 1 FROM books WHERE titre=? AND auteur=? LIMIT 1');
            $statement->execute(array($item[0], $item[1]));
            if (!$statement->fetchColumn()) {
                $now = date('Y-m-d H:i:s');
                $insertBook->execute(array($item[0], $item[1], $item[2], '', (int)$categoryId, $now, $now));
            }
        }
    }
    fwrite(STDOUT, "Les données de démonstration sont disponibles.\n");
}
