<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Créer l'administrateur par défaut
        User::updateOrCreate(
            ['email' => 'admin@reineafrique.com'],
            [
                'name' => 'Administrateur',
                'first_name' => 'Admin',
                'last_name' => 'Reine d\'Afrique',
                'email' => 'admin@reineafrique.com',
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
            ]
        );

        // Créer les catégories
        $categories = [
            ['name' => 'Bazin', 'description' => 'Tissus Bazin Riche de première qualité'],
            ['name' => 'Soie', 'description' => 'Soie légère et raffinée'],
            ['name' => 'Dentelle', 'description' => 'Dentelles fines pour occasions spéciales'],
            ['name' => 'Accessoires', 'description' => 'Accessoires de mode africaine'],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(
                ['name' => $cat['name']],
                $cat
            );
        }

        // Récupérer les ids
        $bazinId = Category::where('name', 'Bazin')->first()->id;
        $soieId = Category::where('name', 'Soie')->first()->id;

        // Créer quelques produits
        if (Product::count() == 0) {
            Product::create([
                'name' => 'Bazin Riche Getzner - Bleu Roi',
                'description' => 'Magnifique Bazin riche Getzner authentique, couleur bleu roi éclatante.',
                'image' => 'https://via.placeholder.com/400x400.png?text=Bazin+Bleu',
                'category_id' => $bazinId,
                'stock' => 50,
                'price_per_meter' => 5000,
                'is_available' => true,
                'is_promo' => false,
            ]);

            Product::create([
                'name' => 'Soie Italienne - Motifs Floraux',
                'description' => 'Soie fluide avec des motifs floraux délicats.',
                'image' => 'https://via.placeholder.com/400x400.png?text=Soie+Fleur',
                'category_id' => $soieId,
                'stock' => 30,
                'price_per_meter' => 3500,
                'is_available' => true,
                'is_promo' => true,
            ]);
        }
    }
}
