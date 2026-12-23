<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Pembuat berkas unduhan: tabel (Excel/CSV) dan report PDF.
 *
 * Semua data berasal dari database lokal (sudah difilter controller),
 * jadi PDF tidak perlu akses jaringan.
 */
class Exporter
{
    /**
     * Unduh tabel mentah sebagai .xlsx atau .csv.
     *
     * @param list<string>        $headers
     * @param list<list<mixed>>   $rows
     */
    public function table(string $format, string $basename, array $headers, array $rows): \CodeIgniter\HTTP\ResponseInterface
    {
        $filename = $this->safeFilename($basename) . '.' . $format;

        $body = match ($format) {
            'xlsx'  => $this->buildXlsx($headers, $rows),
            'csv'   => $this->buildCsv($headers, $rows),
            default => throw new \InvalidArgumentException('Format export tidak didukung: ' . $format),
        };

        $mime = $format === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=UTF-8';

        return service('response')
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($body);
    }

    /**
     * Render HTML menjadi PDF dan kirim sebagai unduhan.
     */
    public function pdf(string $basename, string $html, string $orientation = 'portrait'): \CodeIgniter\HTTP\ResponseInterface
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        $filename = $this->safeFilename($basename) . '.pdf';

        return service('response')
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($dompdf->output());
    }

    /**
     * Data URI gambar barang pertama untuk disematkan di PDF.
     * Null bila gambar tidak ada atau berkasnya hilang.
     */
    public function imageDataUri(?array $image): ?string
    {
        if ($image === null || empty($image['stored_name'])) {
            return null;
        }

        $path = AttachmentStorage::images()->resolve((string) $image['stored_name']);

        if ($path === null) {
            return null;
        }

        $mime = $image['mime_type'] ?? 'image/jpeg';
        if (! in_array($mime, ['image/jpeg', 'image/png'], true)) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    private function buildCsv(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new \RuntimeException('Tidak bisa membuat berkas CSV.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers, ',', '"', '', "\r\n");

        foreach ($rows as $row) {
            fputcsv(
                $handle,
                array_map(fn ($value) => $this->csvSafe($value), $row),
                ',',
                '"',
                '',
                "\r\n"
            );
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return (string) $content;
    }

    /**
     * Cegah cell dieksekusi sebagai formula saat CSV dibuka di Excel.
     */
    private function csvSafe(mixed $value): string
    {
        $text = $value === null ? '' : (string) $value;

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $text;
        }

        return $text;
    }

    private function buildXlsx(array $headers, array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');

        $widths = [];

        foreach (array_merge([$headers], $rows) as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;

            foreach (array_values($row) as $colIndex => $value) {
                $cell = $sheet->getCell([$colIndex + 1, $excelRow]);

                if (is_int($value) || is_float($value)) {
                    $cell->setValue($value);
                } else {
                    $text = $value === null ? '' : (string) $value;
                    $cell->setValueExplicit($text, DataType::TYPE_STRING);

                    $widths[$colIndex] = max(
                        $widths[$colIndex] ?? 0,
                        min(60, mb_strlen($text)) + 2
                    );
                }
            }
        }

        $lastColumn = max(1, count($headers));
        $lastRow = max(1, count($rows) + 1);

        $headerRange = [1, 1, $lastColumn, 1];
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('E9ECEF');
        $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        for ($i = 1; $i <= $lastColumn; $i++) {
            if (isset($widths[$i - 1])) {
                $sheet->getColumnDimensionByColumn($i)->setWidth($widths[$i - 1]);
            }
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter([1, 1, $lastColumn, $lastRow]);

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');

        if ($tempFile === false) {
            throw new \RuntimeException('Tidak bisa membuat berkas Excel.');
        }

        try {
            $writer->save($tempFile);
            $content = (string) file_get_contents($tempFile);
        } finally {
            @unlink($tempFile);
            $spreadsheet->disconnectWorksheets();
        }

        return $content;
    }

    private function safeFilename(string $name): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?? 'export';

        return trim($safe, '-.') ?: 'export';
    }
}
