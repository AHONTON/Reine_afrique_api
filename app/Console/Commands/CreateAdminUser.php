<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Créer l\'utilisateur administrateur par défaut';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = 'admin@reineafrique.com';
        $password = 'admin123';

        // Préparer toutes les données nécessaires selon la migration
        $userData = [
            'name' => 'Administrateur',
            'first_name' => 'Admin',
            'last_name' => 'Reine d\'Afrique',
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            // Colonnes nullable - définies explicitement pour éviter les erreurs
            'avatar' => null,
            'photo' => null,
            'image' => null,
            'remember_token' => null,
            // Les timestamps seront gérés automatiquement par Laravel
        ];

        try {
            $user = User::updateOrCreate(
                ['email' => $email],
                $userData
            );

            if ($user->wasRecentlyCreated) {
                $this->info('✅ Utilisateur admin créé avec succès!');
            } else {
                $this->info('✅ Utilisateur admin mis à jour avec succès!');
            }

            $this->line('');
            $this->line('Identifiants de connexion:');
            $this->line('Email: ' . $email);
            $this->line('Mot de passe: ' . $password);
            $this->line('');
            $this->warn('⚠️  N\'oubliez pas de changer le mot de passe en production!');

            return Command::SUCCESS;
        } catch (\Illuminate\Database\QueryException $e) {
            $this->error('❌ Erreur SQL: ' . $e->getMessage());
            $this->line('');
            $this->line('Détails de l\'erreur:');
            $this->line('Code SQL: ' . $e->getCode());
            if ($e->getPrevious()) {
                $this->line('Erreur précédente: ' . $e->getPrevious()->getMessage());
            }
            $this->line('');
            $this->line('Vérifiez que:');
            $this->line('1. La base de données est configurée dans le fichier .env');
            $this->line('2. Les migrations ont été exécutées (php artisan migrate)');
            $this->line('3. Le serveur de base de données est démarré');
            $this->line('4. La structure de la table \'users\' correspond à la migration');
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error('❌ Erreur: ' . $e->getMessage());
            $this->line('');
            $this->line('Type d\'erreur: ' . get_class($e));
            $this->line('');
            $this->line('Vérifiez que:');
            $this->line('1. La base de données est configurée dans le fichier .env');
            $this->line('2. Les migrations ont été exécutées (php artisan migrate)');
            $this->line('3. Le serveur de base de données est démarré');
            return Command::FAILURE;
        }
    }
}
