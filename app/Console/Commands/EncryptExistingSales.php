<?php

namespace App\Console\Commands;

use App\Models\SupermarketSale;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class EncryptExistingSales extends Command
{
    protected $signature = 'sales:encrypt-existing {--chunk=500 : Jumlah baris per batch}';

    protected $description = 'Mengenkripsi kolom invoice dan customer_id yang masih plain text pada tabel supermarket_sales';

    public function handle(): int
    {
        $chunkSize = (int) $this->option('chunk');
        $updatedCount = 0;

        DB::table('supermarket_sales')
            ->orderBy('id')
            ->chunkById($chunkSize, function ($rows) use (&$updatedCount) {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach (['invoice', 'customer_id'] as $column) {
                        $val = $row->{$column};
                        if ($val !== null && $val !== '' && !$this->isEncrypted($val)) {
                            $updates[$column] = Crypt::encryptString((string) $val);
                        }
                    }

                    if (!empty($updates)) {
                        DB::table('supermarket_sales')
                            ->where('id', $row->id)
                            ->update($updates);
                        $updatedCount++;
                    }
                }
            });

        $this->info("Selesai. {$updatedCount} baris berhasil dienkripsi.");

        return self::SUCCESS;
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);
            return true;
        } catch (DecryptException) {
            return false;
        }
    }
}
