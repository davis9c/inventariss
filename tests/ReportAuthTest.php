<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Halaman laporan dan seluruh endpoint export wajib login.
 *
 * @internal
 */
final class ReportAuthTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testReportRequiresLogin(): void
    {
        $this->get('/reports/assets')->assertRedirectTo('/login');
    }

    public function testReportExportRequiresLogin(): void
    {
        $this->get('/reports/assets/export?format=csv')->assertRedirectTo('/login');
    }

    public function testTableExportRequiresLogin(): void
    {
        $this->get('/assets/export?format=csv')->assertRedirectTo('/login');
    }

    public function testItemReportRequiresLogin(): void
    {
        $this->get('/assets/1/report')->assertRedirectTo('/login');
        $this->get('/stock-items/1/report')->assertRedirectTo('/login');
    }
}
