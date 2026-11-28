<?php

namespace App\Console\Commands;

use App\Models\ApiCredential;
use Illuminate\Console\Command;

class ExpireApiCredentials extends Command
{
    protected $signature = 'credentials:expire';

    protected $description = 'Menonaktifkan (is_active = 0) API Key dan JWT Token yang sudah melewati expires_at';

    public function handle(): int
    {
        $updated = ApiCredential::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['is_active' => false]);

        $this->info("Selesai. {$updated} kredensial kadaluarsa dinonaktifkan.");

        return self::SUCCESS;
    }
}
