<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SinkronHariLibur extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hari-libur:sinkron {tahun? : Default: tahun ini dan tahun depan}';
    protected $description = 'Sinkronkan hari libur nasional dan cuti bersama dari API ke tabel lokal';

        public function handle(\App\Services\HariLiburService $service): int
            {
            $tahuns = $this->argument('tahun') ? [(int) $this->argument('tahun')] : [now()->year];
            $gagal = false;

            foreach ($tahuns as $t) {
                try {
                    $h = $service->sinkron($t);
                    $this->info("{$t}: {$h['ditambah']} ditambah, {$h['diperbarui']} diperbarui, {$h['dilewati']} dilewati.");
                } catch (\Throwable $e) {
                    $gagal = true;
                    $this->error("{$t}: {$e->getMessage()}");
                    \Illuminate\Support\Facades\Log::warning('Sinkron hari libur gagal', ['tahun' => $t, 'pesan' => $e->getMessage()]);
                }
            }
            return $gagal ? self::FAILURE : self::SUCCESS;
        }
}
