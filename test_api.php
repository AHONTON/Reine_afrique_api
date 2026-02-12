<?php

/**
 * Script de test pour vérifier que l'API fonctionne correctement
 * 
 * Usage: php test_api.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "🧪 TEST DE L'API REINE AFRIQUE\n";
echo str_repeat("=", 50) . "\n\n";

$errors = [];
$success = [];

// Test 1: Vérifier la connexion à la base de données
echo "1. Test de connexion à la base de données...\n";
try {
    \Illuminate\Support\Facades\DB::connection()->getPdo();
    echo "   ✅ Connexion à la base de données OK\n";
    $success[] = "Connexion DB";
} catch (\Exception $e) {
    echo "   ❌ Erreur de connexion: " . $e->getMessage() . "\n";
    $errors[] = "Connexion DB: " . $e->getMessage();
}

// Test 2: Vérifier que l'utilisateur admin existe
echo "\n2. Vérification de l'utilisateur admin...\n";
try {
    $admin = User::where('email', 'admin@reineafrique.com')->first();
    if ($admin) {
        echo "   ✅ Utilisateur admin trouvé (ID: {$admin->id})\n";
        $success[] = "Utilisateur admin";
    } else {
        echo "   ⚠️  Utilisateur admin non trouvé\n";
        $errors[] = "Utilisateur admin non trouvé";
    }
} catch (\Exception $e) {
    echo "   ❌ Erreur: " . $e->getMessage() . "\n";
    $errors[] = "Vérification admin: " . $e->getMessage();
}

// Test 3: Vérifier les tables principales
echo "\n3. Vérification des tables...\n";
$tables = ['users', 'clients', 'categories', 'products', 'orders', 'order_items', 'transactions'];
foreach ($tables as $table) {
    try {
        $exists = \Illuminate\Support\Facades\Schema::hasTable($table);
        if ($exists) {
            echo "   ✅ Table '{$table}' existe\n";
            $success[] = "Table $table";
        } else {
            echo "   ❌ Table '{$table}' n'existe pas\n";
            $errors[] = "Table $table manquante";
        }
    } catch (\Exception $e) {
        echo "   ❌ Erreur pour '{$table}': " . $e->getMessage() . "\n";
        $errors[] = "Table $table: " . $e->getMessage();
    }
}

// Test 4: Vérifier la configuration CORS
echo "\n4. Vérification de la configuration CORS...\n";
try {
    $corsConfig = config('cors');
    $allowedOrigins = $corsConfig['allowed_origins'] ?? [];
    echo "   ✅ CORS configuré avec " . count($allowedOrigins) . " origines autorisées\n";
    foreach ($allowedOrigins as $origin) {
        echo "      - {$origin}\n";
    }
    $success[] = "Configuration CORS";
} catch (\Exception $e) {
    echo "   ❌ Erreur: " . $e->getMessage() . "\n";
    $errors[] = "CORS: " . $e->getMessage();
}

// Test 5: Vérifier Sanctum
echo "\n5. Vérification de Sanctum...\n";
try {
    $sanctumConfig = config('sanctum');
    $statefulDomains = $sanctumConfig['stateful'] ?? [];
    echo "   ✅ Sanctum configuré avec " . count($statefulDomains) . " domaines stateful\n";
    $success[] = "Configuration Sanctum";
} catch (\Exception $e) {
    echo "   ❌ Erreur: " . $e->getMessage() . "\n";
    $errors[] = "Sanctum: " . $e->getMessage();
}

// Test 6: Test de création de token
echo "\n6. Test de création de token...\n";
try {
    $admin = User::where('email', 'admin@reineafrique.com')->first();
    if ($admin) {
        $token = $admin->createToken('test-token')->plainTextToken;
        if ($token) {
            echo "   ✅ Token créé avec succès\n";
            $success[] = "Création de token";
            // Supprimer le token de test
            $admin->tokens()->where('name', 'test-token')->delete();
        } else {
            echo "   ❌ Échec de création de token\n";
            $errors[] = "Création de token échouée";
        }
    } else {
        echo "   ⚠️  Impossible de tester (admin non trouvé)\n";
    }
} catch (\Exception $e) {
    echo "   ❌ Erreur: " . $e->getMessage() . "\n";
    $errors[] = "Test token: " . $e->getMessage();
}

// Résumé
echo "\n" . str_repeat("=", 50) . "\n";
echo "📊 RÉSUMÉ\n";
echo str_repeat("=", 50) . "\n";
echo "✅ Tests réussis: " . count($success) . "\n";
echo "❌ Tests échoués: " . count($errors) . "\n\n";

if (count($errors) > 0) {
    echo "⚠️  ERREURS DÉTECTÉES:\n";
    foreach ($errors as $error) {
        echo "   - {$error}\n";
    }
    echo "\n";
    exit(1);
} else {
    echo "✅ Tous les tests sont passés avec succès!\n";
    echo "\n💡 Pour démarrer le serveur API:\n";
    echo "   php artisan serve\n";
    echo "\n💡 L'API sera accessible sur: http://localhost:8000/api\n";
    echo "\n💡 Identifiants de test:\n";
    echo "   Email: admin@reineafrique.com\n";
    echo "   Mot de passe: admin123\n";
    exit(0);
}
