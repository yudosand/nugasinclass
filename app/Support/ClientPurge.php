<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/**
 * Safely delete client accounts for the "tutup buku" semester rollover.
 * Orders, courses, progress and profile cascade with the user; Cuanin
 * settlements/entries and referral conversions are separate tables and are
 * preserved, so admin earnings history survives the wipe.
 *
 * Call inside a DB transaction with the Cuanin lock held when the schema is ready.
 */
class ClientPurge
{
    /**
     * Delete one client. Returns its payment-proof file paths for later cleanup.
     */
    public static function delete(User $client): array
    {
        $orderIds = $client->orders()->pluck('id');

        // Remove cash-ledger reconciliation rows for this client's orders before the
        // orders cascade away. Earnings already recorded in Cuanin are not touched.
        if (CashSchema::installed()) {
            DB::table('cash_accounts')->whereIn('order_id', $orderIds)->delete();
        }

        $paths = $client->orders()->whereNotNull('payment_proof')->pluck('payment_proof')->unique()->all();

        Password::broker()->deleteToken($client);
        DB::table('sessions')->where('user_id', $client->id)->delete();
        $client->delete(); // cascades profile, orders, courses, progress

        return $paths;
    }

    /**
     * Delete every client (role = client). Returns all payment-proof paths to clean up.
     */
    public static function deleteAll(): array
    {
        $paths = [];
        foreach (User::where('role', 'client')->lockForUpdate()->get() as $client) {
            $paths = array_merge($paths, self::delete($client));
        }

        return array_values(array_unique($paths));
    }

    /**
     * Remove payment-proof files that no surviving order or cash receipt still references.
     */
    public static function cleanupProofs(array $paths): void
    {
        foreach ($paths as $path) {
            if (!PaymentProofFiles::location($path) || \App\Models\Order::where('payment_proof', $path)->exists()) {
                continue;
            }
            if (CashSchema::installed() && DB::table('cash_receipts')->where('proof', $path)->exists()) {
                continue;
            }
            try {
                PaymentProofFiles::delete($path);
            } catch (\Throwable $e) {
                // Best-effort; a leftover file is not worth failing the rollover.
            }
        }
    }
}
