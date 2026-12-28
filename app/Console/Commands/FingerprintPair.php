<?php

namespace App\Console\Commands;

use App\Models\FingerprintDevice;
use App\Models\Office;
use Illuminate\Console\Command;

class FingerprintPair extends Command
{
    protected $signature = 'fingerprint:pair {name} {--office=} {--serial=}';

    protected $description = 'Daftarkan perangkat sidik jari baru dan terbitkan token aksesnya';

    public function handle(): int
    {
        $name = trim($this->argument('name'));

        if ($name === '') {
            $this->error('Nama perangkat tidak boleh kosong.');

            return self::FAILURE;
        }

        $office = $this->resolveOffice();

        if (! $office) {
            $this->error('Kantor tidak ditemukan. Berikan --office=<id>.');

            return self::FAILURE;
        }

        $serial = $this->option('serial') ? trim($this->option('serial')) : null;
        $token = FingerprintDevice::issueToken();

        $device = FingerprintDevice::query()->create([
            'name' => $name,
            'office_id' => $office->id,
            'serial_no' => $serial,
            'token_hash' => $token['hash'],
            'is_active' => true,
        ]);

        $this->info('Perangkat sidik jari dibuat.');
        $this->line("ID     : {$device->id}");
        $this->line('Nama   : '.$device->name);
        $this->line('Serial : '.($device->serial_no ?? '-'));
        $this->line('Token  : '.$token['plain']);
        $this->warn('Simpan token sekarang — token tidak bisa dilihat lagi.');

        return self::SUCCESS;
    }

    private function resolveOffice(): ?Office
    {
        $officeId = $this->option('office');

        if ($officeId && ctype_digit((string) $officeId)) {
            return Office::query()->find((int) $officeId);
        }

        return Office::query()->where('site_code', 'HO')->first();
    }
}
