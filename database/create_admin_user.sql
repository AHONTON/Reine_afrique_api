-- Script SQL pour créer l'utilisateur admin directement dans la base de données
-- Pour MySQL/MariaDB
-- Mot de passe: admin123

-- Supprimer l'utilisateur s'il existe déjà (optionnel)
DELETE FROM `users` WHERE `email` = 'admin@reineafrique.com';

-- Créer l'utilisateur admin
INSERT INTO `users` (
    `name`,
    `first_name`,
    `last_name`,
    `email`,
    `password`,
    `email_verified_at`,
    `created_at`,
    `updated_at`
) VALUES (
    'Administrateur',
    'Admin',
    'Reine d''Afrique',
    'admin@reineafrique.com',
    '$2y$10$pFBXFCtcMqfpKNbh5psoC.FeEKaPoD9xwIpsHJAhOG91e2v81Wsgi',
    NOW(),
    NOW(),
    NOW()
);
