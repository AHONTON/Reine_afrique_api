<?php

/**
 * Script standalone pour créer l'utilisateur admin directement dans la base de données
 * 
 * Usage: php create_admin.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

try {
    $email = 'admin@reineafrique.com';
    $password = 'admin123';

    // Vérifier quelles colonnes existent dans la table users
    $columns = Schema::getColumnListing('users');
    
    // Préparer les données de base (obligatoires)
    $userData = [
        'name' => 'Administrateur',
        'email' => $email,
        'password' => Hash::make($password),
        'email_verified_at' => now(),
    ];
    
    // Ajouter les colonnes optionnelles seulement si elles existent
    if (in_array('first_name', $columns)) {
        $userData['first_name'] = 'Admin';
    }
    
    if (in_array('last_name', $columns)) {
        $userData['last_name'] = 'Reine d\'Afrique';
    }
    
    if (in_array('avatar', $columns)) {
        $userData['avatar'] = null;
    }
    
    if (in_array('photo', $columns)) {
        $userData['photo'] = null;
    }
    
    if (in_array('image', $columns)) {
        $userData['image'] = null;
    }

    $user = User::updateOrCreate(
        ['email' => $email],
        $userData
    );

    echo "✅ Utilisateur admin créé/mis à jour avec succès!\n\n";
    echo "Identifiants de connexion:\n";
    echo "Email: {$email}\n";
    echo "Mot de passe: {$password}\n\n";
    echo "⚠️  N'oubliez pas de changer le mot de passe en production!\n";
    
} catch (\Illuminate\Database\QueryException $e) {
    echo "❌ Erreur SQL: " . $e->getMessage() . "\n";
    echo "\nDétails de l'erreur:\n";
    echo "Code SQL: " . $e->getCode() . "\n";
    if ($e->getPrevious()) {
        echo "Erreur précédente: " . $e->getPrevious()->getMessage() . "\n";
    }
    echo "\nVérifiez que:\n";
    echo "1. La base de données est configurée dans le fichier .env\n";
    echo "2. Les migrations ont été exécutées (php artisan migrate)\n";
    echo "3. Le serveur de base de données est démarré\n";
    echo "4. La structure de la table 'users' correspond à la migration\n";
    exit(1);
} catch (\Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "\nType d'erreur: " . get_class($e) . "\n";
    echo "\nVérifiez que:\n";
    echo "1. La base de données est configurée dans le fichier .env\n";
    echo "2. Les migrations ont été exécutées (php artisan migrate)\n";
    echo "3. Le serveur de base de données est démarré\n";
    exit(1);
}
