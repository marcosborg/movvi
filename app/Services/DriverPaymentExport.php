<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DriverPaymentExport
{
    private const NS = 'urn:iso:std:iso:20022:tech:xsd:pain.001.001.09';

    public static function cents($amount): int
    {
        if (!preg_match('/^(\d{1,13})(?:\.(\d{1,2}))?$/D', (string) $amount, $parts)) {
            return 0;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    private function money(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function iban(?string $value, string $owner): string
    {
        $iban = strtoupper(preg_replace('/\s+/', '', (string) $value));
        $lengths = [
            'AD'=>24,'AL'=>28,'AT'=>20,'BE'=>16,'BG'=>22,'CH'=>21,'CY'=>28,'CZ'=>24,
            'DE'=>22,'DK'=>18,'EE'=>20,'ES'=>24,'FI'=>18,'FR'=>27,'GB'=>22,'GI'=>23,
            'GR'=>27,'HR'=>21,'HU'=>28,'IE'=>22,'IS'=>26,'IT'=>27,'LI'=>21,'LT'=>20,
            'LU'=>20,'LV'=>21,'MC'=>27,'MD'=>24,'ME'=>22,'MK'=>19,'MT'=>31,'NL'=>18,
            'NO'=>15,'PL'=>28,'PT'=>25,'RO'=>24,'RS'=>22,'SE'=>24,'SI'=>19,'SK'=>24,
            'SM'=>27,'VA'=>22,
        ];
        $country = substr($iban, 0, 2);
        if (strlen($iban) === ($lengths[$country] ?? -1)
            && preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]+$/D', $iban)
            && ($country !== 'PT' || preg_match('/^PT50[0-9]{21}$/D', $iban))) {
            $mod = 0;
            foreach (str_split(substr($iban, 4).substr($iban, 0, 4)) as $char) {
                $mod = (ctype_digit($char) ? $mod * 10 + (int) $char : $mod * 100 + ord($char) - 55) % 97;
            }
            if ($mod === 1) {
                return $iban;
            }
        }

        throw ValidationException::withMessages(['iban' => "Verifique o IBAN de {$owner}. O XML não foi gerado."]);
    }

    private function field(DOMElement $parent, string $name, ?string $value = null): DOMElement
    {
        $doc = $parent->ownerDocument;
        $element = $doc->createElementNS(self::NS, $name);
        if ($value !== null) {
            $element->appendChild($doc->createTextNode($value));
        }
        $parent->appendChild($element);
        return $element;
    }

    private function name(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        if ($name === '' || mb_strlen($name) > 70 || preg_match('/[\x00-\x1F]/', $name)) {
            throw ValidationException::withMessages(['name' => 'Verifique os nomes da empresa e dos beneficiários (1 a 70 caracteres).']);
        }
        return $name;
    }

    public function xml(array $batch, string $debtorIban): string
    {
        $account = $this->iban($debtorIban, 'origem');
        $company = $this->name($batch['company']);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $root = $doc->appendChild($doc->createElementNS(self::NS, 'Document'));
        $init = $this->field($root, 'CstmrCdtTrfInitn');
        $header = $this->field($init, 'GrpHdr');
        $this->field($header, 'MsgId', $batch['id']);
        $this->field($header, 'CreDtTm', $batch['created']);
        $this->field($header, 'NbOfTxs', (string) count($batch['rows']));
        $this->field($header, 'CtrlSum', $this->money($batch['total']));
        $this->field($this->field($header, 'InitgPty'), 'Nm', $company);
        $info = $this->field($init, 'PmtInf');
        $this->field($info, 'PmtInfId', $batch['id']);
        $this->field($info, 'PmtMtd', 'TRF');
        $this->field($info, 'BtchBookg', 'true');
        $this->field($info, 'NbOfTxs', (string) count($batch['rows']));
        $this->field($info, 'CtrlSum', $this->money($batch['total']));
        $this->field($this->field($this->field($info, 'PmtTpInf'), 'SvcLvl'), 'Cd', 'SEPA');
        $this->field($this->field($info, 'ReqdExctnDt'), 'Dt', $batch['date']);
        $this->field($this->field($info, 'Dbtr'), 'Nm', $company);
        $this->field($this->field($this->field($info, 'DbtrAcct'), 'Id'), 'IBAN', $account);
        $agent = $this->field($this->field($info, 'DbtrAgt'), 'FinInstnId');
        $this->field($this->field($agent, 'Othr'), 'Id', 'NOTPROVIDED');
        $this->field($info, 'ChrgBr', 'SLEV');
        foreach ($batch['rows'] as $row) {
            $iban = $this->iban($row['iban'], $row['name']);
            if ($iban === $account || $row['cents'] < 1 || $row['cents'] > 99999999999) {
                throw ValidationException::withMessages(['selectedReceipts' => 'Verifique a conta de destino e o valor do recibo '.$row['receipt'].'.']);
            }
            $tx = $this->field($info, 'CdtTrfTxInf');
            $this->field($this->field($tx, 'PmtId'), 'EndToEndId', 'MOVVI-R'.$row['receipt']);
            $this->field($this->field($tx, 'Amt'), 'InstdAmt', $this->money($row['cents']))->setAttribute('Ccy', 'EUR');
            $this->field($this->field($tx, 'Cdtr'), 'Nm', $this->name($row['name']));
            $this->field($this->field($this->field($tx, 'CdtrAcct'), 'Id'), 'IBAN', $iban);
            $this->field($this->field($tx, 'RmtInf'), 'Ustrd', 'Movvi recibo '.$row['receipt'].' '.$row['week']);
        }

        return $doc->saveXML();
    }

    public function excel(array $batch, array $paidIds): string
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Conferência');
        $text = static fn ($cell, $value) => $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
        $text('A1', 'Lote');
        $text('B1', $batch['id']);
        $text('A2', 'Empresa');
        $text('B2', $batch['company']);
        $text('A3', 'Pagamentos');
        $sheet->setCellValue('B3', count($batch['rows']));
        $text('C3', 'Total EUR');
        $sheet->setCellValue('D3', $batch['total'] / 100);
        $text('A4', 'Data prevista');
        $text('B4', $batch['date'] ?? 'Sem XML associado');
        $text('C4', 'Pagos no Movvi');
        $sheet->setCellValue('D4', count($paidIds));
        $sheet->fromArray(['Recibo', 'Motorista', 'Semana', 'Valor EUR', 'Estado no Movvi', 'Referência'], null, 'A6');
        $line = 7;
        foreach ($batch['rows'] as $row) {
            $text('A'.$line, $row['receipt']);
            $text('B'.$line, $row['name']);
            $text('C'.$line, $row['week']);
            $sheet->setCellValue('D'.$line, $row['cents'] / 100);
            $text('E'.$line, in_array($row['receipt'], $paidIds, true) ? 'Pago' : 'Por pagar');
            $text('F'.$line, 'MOVVI-R'.$row['receipt']);
            $line++;
        }
        $end = $line - 1;
        $sheet->setAutoFilter('A6:F'.$end)->freezePane('A7');
        $sheet->getStyle('D3')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('D7:D'.$end)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('A6:F6')->getFont()->setBold(true);
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $totals = $book->createSheet()->setTitle('Por motorista');
        $totals->fromArray(['ID', 'Motorista', 'Pagamentos', 'Total EUR'], null, 'A1');
        $line = 2;
        foreach (collect($batch['rows'])->groupBy('driver') as $id => $group) {
            $totals->setCellValue('A'.$line, $id);
            $totals->setCellValueExplicit('B'.$line, $group->first()['name'], DataType::TYPE_STRING);
            $totals->setCellValue('C'.$line, $group->count());
            $totals->setCellValue('D'.$line, $group->sum('cents') / 100);
            $line++;
        }
        $totals->getStyle('D2:D'.($line - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        foreach (range('A', 'D') as $col) {
            $totals->getColumnDimension($col)->setAutoSize(true);
        }
        $stream = fopen('php://temp', 'w+b');
        try {
            (new Xlsx($book))->save($stream);
            rewind($stream);
            return stream_get_contents($stream);
        } finally {
            fclose($stream);
            $book->disconnectWorksheets();
        }
    }
}
