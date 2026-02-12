<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Console\Command;

class SyncGuestOrdersToClients extends Command
{
    protected $signature = 'orders:sync-guests-to-clients
                            {--dry-run : Afficher sans modifier la base}';

    protected $description = 'Crée ou met à jour les clients à partir des commandes avec guest_info (pour afficher tous les clients dans l’onglet Clients)';

    public function handle(OrderService $orderService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $orders = Order::whereNotNull('guest_info')->get();

        if ($orders->isEmpty()) {
            $this->info('Aucune commande avec guest_info à synchroniser.');
            return self::SUCCESS;
        }

        $this->info(sprintf('%d commande(s) à traiter.', $orders->count()));
        if ($dryRun) {
            $this->warn('Mode dry-run : aucune modification.');
        }

        $synced = 0;
        $errors = 0;

        foreach ($orders as $order) {
            $guestInfo = $order->guest_info;
            if (! is_array($guestInfo) || empty($guestInfo)) {
                continue;
            }

            try {
                $client = $orderService->findOrCreateClientFromGuestInfo($guestInfo);
                if (! $dryRun) {
                    $order->client_id = $client->id;
                    $order->saveQuietly();
                }
                $synced++;
                $this->line(sprintf('  Commande #%d → Client "%s" (id %d)', $order->id, $client->name, $client->id));
            } catch (\Throwable $e) {
                $errors++;
                $this->error(sprintf('  Commande #%d : %s', $order->id, $e->getMessage()));
            }
        }

        $this->newLine();
        $this->info(sprintf('Terminé : %d synchronisée(s), %d erreur(s).', $synced, $errors));
        if ($dryRun && $synced > 0) {
            $this->comment('Relancez sans --dry-run pour appliquer les changements.');
        }

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
