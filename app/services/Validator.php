<?php
class Validator
{
    public static function normalizeTelephone($telephone)
    {
        return preg_replace('/\s+/', '', trim(self::inputString($telephone)));
    }

    public static function inputString($value)
    {
        return is_scalar($value) ? (string)$value : '';
    }

    public static function validateRegister(array $input, UserRepository $repo = null)
    {
        $values = array(
            'nom' => trim(self::inputString($input['nom'] ?? '')),
            'prenom' => trim(self::inputString($input['prenom'] ?? '')),
            'email' => trim(self::inputString($input['email'] ?? '')),
            'telephone' => self::normalizeTelephone($input['telephone'] ?? '')
        );
        $errors = array('nom' => '', 'prenom' => '', 'email' => '', 'password' => '',
            'confirm_password' => '', 'telephone' => '');
        self::personFields($values, $errors);
        $password = self::inputString($input['password'] ?? '');
        $confirmation = self::inputString($input['confirm_password'] ?? '');
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($confirmation === '' || $password !== $confirmation) {
            $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($repo && $errors['email'] === '' && $repo->emailExists($values['email'])) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        return self::result($values, $errors);
    }

    public static function validateBook(array $input, CategoryRepository $categories)
    {
        $values = array(
            'titre' => trim(self::inputString($input['titre'] ?? '')),
            'auteur' => trim(self::inputString($input['auteur'] ?? '')),
            'annee' => trim(self::inputString($input['annee'] ?? '')),
            'description' => trim(self::inputString($input['description'] ?? '')),
            'category_id' => trim(self::inputString($input['category_id'] ?? ''))
        );
        $errors = array('titre' => '', 'auteur' => '', 'annee' => '', 'description' => '', 'category_id' => '');
        self::length($values['titre'], 2, 200, 'Le titre doit contenir entre 2 et 200 caractères.', $errors, 'titre');
        self::length($values['auteur'], 2, 150, 'L’auteur doit contenir entre 2 et 150 caractères.', $errors, 'auteur');
        if ($values['annee'] !== '' && (!ctype_digit($values['annee']) || (int)$values['annee'] < 1000 || (int)$values['annee'] > 2100)) {
            $errors['annee'] = 'L’année doit être vide ou comprise entre 1000 et 2100.';
        }
        if (mb_strlen($values['description'], 'UTF-8') > 2000) {
            $errors['description'] = 'La description ne peut pas dépasser 2000 caractères.';
        }
        if (!ctype_digit($values['category_id']) || !$categories->find((int)$values['category_id'])) {
            $errors['category_id'] = 'Choisissez une catégorie existante.';
        }
        return self::result($values, $errors);
    }

    public static function validateCategory(array $input, CategoryRepository $repository, $excludeId = 0)
    {
        $values = array('nom' => trim(self::inputString($input['nom'] ?? '')));
        $errors = array('nom' => '');
        self::length($values['nom'], 2, 80, 'Le nom de la catégorie doit contenir entre 2 et 80 caractères.', $errors, 'nom');
        if ($errors['nom'] === '' && $repository->nameExists($values['nom'], $excludeId)) {
            $errors['nom'] = 'Cette catégorie existe déjà.';
        }
        return self::result($values, $errors);
    }

    public static function validateProfileInfo(array $input)
    {
        $values = array('nom' => trim(self::inputString($input['nom'] ?? '')),
            'prenom' => trim(self::inputString($input['prenom'] ?? '')),
            'telephone' => self::normalizeTelephone($input['telephone'] ?? ''));
        $errors = array('nom' => '', 'prenom' => '', 'telephone' => '');
        self::personFields($values, $errors, false);
        return self::result($values, $errors);
    }

    public static function validateEmail(array $input, UserRepository $users, $excludeId)
    {
        $values = array('email' => trim(self::inputString($input['email'] ?? '')));
        $errors = array('email' => '');
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif ($users->emailExists($values['email'], $excludeId)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        return self::result($values, $errors);
    }

    public static function validatePassword(array $input)
    {
        $values = array();
        $errors = array('password' => '', 'confirm_password' => '');
        $password = self::inputString($input['password'] ?? '');
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== self::inputString($input['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        }
        return self::result($values, $errors);
    }

    public static function validateLogin(array $input)
    {
        $values = array('email' => trim(self::inputString($input['email'] ?? '')));
        $errors = array('email' => '', 'password' => '');
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (self::inputString($input['password'] ?? '') === '') {
            $errors['password'] = 'Le mot de passe est obligatoire.';
        }
        return self::result($values, $errors);
    }

    public static function validateRefusal(array $input)
    {
        $values = array('refusal_reason' => trim(self::inputString($input['refusal_reason'] ?? '')));
        $errors = array('refusal_reason' => mb_strlen($values['refusal_reason'], 'UTF-8') > 255
            ? 'Le motif ne peut pas dépasser 255 caractères.' : '');
        return self::result($values, $errors);
    }

    private static function personFields(array $values, array &$errors, $email = true)
    {
        self::length($values['nom'], 2, 100, 'Le nom doit contenir entre 2 et 100 caractères.', $errors, 'nom');
        self::length($values['prenom'], 2, 100, 'Le prénom doit contenir entre 2 et 100 caractères.', $errors, 'prenom');
        if ($email && isset($errors['email'])) {
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            }
        }
        if (isset($values['telephone'])) {
            $phone = $values['telephone'];
            if (strlen($phone) < 8 || strlen($phone) > 15 || !preg_match('/^[0-9]+$/', $phone)) {
                $errors['telephone'] = 'Le téléphone doit contenir entre 8 et 15 chiffres.';
            }
        }
    }

    private static function length($value, $min, $max, $message, array &$errors, $field)
    {
        $length = mb_strlen((string)$value, 'UTF-8');
        if ($length < $min || $length > $max) {
            $errors[$field] = $message;
        }
    }

    private static function result(array $values, array $errors)
    {
        return array('ok' => !count(array_filter($errors, function ($message) { return $message !== ''; })),
            'errors' => $errors, 'values' => $values);
    }
}
