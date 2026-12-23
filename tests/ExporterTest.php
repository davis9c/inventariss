<?php

use App\Libraries\Exporter;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * @internal
 */
final class ExporterTest extends CIUnitTestCase
{
    public function testCsvHasBomAndEscapesFormulas(): void
    {
        $response = (new Exporter())->table('csv', 'data-test', ['Kode', 'Nama'], [
            ['A-1', '=SUM(1,2)'],
            ['A-2', 'Barang <x>'],
        ]);

        $body = $response->getBody();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString("'=SUM(1,2)", $body);
        $this->assertStringContainsString('Barang <x>', $body);
        $this->assertStringContainsString('text/csv', $response->getHeaderLine('Content-Type'));
    }

    public function testXlsxCanBeReadBack(): void
    {
        $response = (new Exporter())->table('xlsx', 'data-test', ['Kode', 'Nama'], [
            ['A-1', 'Barang'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
        file_put_contents($path, $response->getBody());

        $sheet = IOFactory::load($path)->getActiveSheet();

        $this->assertSame('Kode', $sheet->getCell('A1')->getValue());
        $this->assertSame('A-1', $sheet->getCell('A2')->getValue());
        $this->assertSame('Barang', $sheet->getCell('B2')->getValue());

        @unlink($path);
    }

    public function testPdfReturnsPdfDocument(): void
    {
        $response = (new Exporter())->pdf('report-test', '<h1>Report</h1><p>Isi</p>');

        $this->assertStringStartsWith('%PDF-', $response->getBody());
        $this->assertStringContainsString('application/pdf', $response->getHeaderLine('Content-Type'));
    }
}
