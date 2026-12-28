<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

// The archive keeps the original allocation, never the XML or complete bank details.
class DriverPaymentArchive
{
    private function folder(int $company): string
    {
        return "driver-payment-batches/{$company}";
    }

    public function history(int $company): array
    {
        $disk = Storage::disk('local');
        $batches = [];
        foreach ($disk->files($this->folder($company)) as $path) {
            if (str_ends_with($path, '.enc')) {
                $batch = json_decode(Crypt::decryptString($disk->get($path)), true, 512, JSON_THROW_ON_ERROR);
                abort_unless($batch['company_id'] === $company, 500);
                $batches[$batch['id']] = $batch;
            }
        }
        uasort($batches, fn ($a, $b) => strcmp($b['created'], $a['created']));
        return $batches;
    }

    public function record(array $batch): void
    {
        $disk = Storage::disk('local');
        $folder = $this->folder($batch['company_id']);
        $disk->makeDirectory($folder);
        $lock = fopen($disk->path($folder.'/.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            abort(503, 'Não foi possível bloquear o arquivo dos lotes.');
        }
        try {
            $ids = array_column($batch['rows'], 'receipt');
            foreach ($this->history($batch['company_id']) as $previous) {
                if (array_intersect($ids, array_column($previous['rows'], 'receipt'))) {
                    throw ValidationException::withMessages([
                        'selectedReceipts' => 'Já existe um XML para pelo menos um destes recibos. Confira o lote '.$previous['id'].' antes de voltar a pagar.',
                    ]);
                }
            }
            foreach ($batch['rows'] as &$row) {
                unset($row['iban']);
            }
            unset($row);
            $payload = Crypt::encryptString(json_encode($batch, JSON_THROW_ON_ERROR));
            $temp = $folder.'/'.$batch['id'].'.tmp';
            if (!$disk->put($temp, $payload) || !$disk->move($temp, $folder.'/'.$batch['id'].'.enc')) {
                abort(503, 'Não foi possível guardar o lote.');
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
