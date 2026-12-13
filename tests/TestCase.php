<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    /** Pasta temporária para as cópias do banco, para os testes não mexerem em storage/app/backups. */
    protected string $pastaBackup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pastaBackup = sys_get_temp_dir().'/fr-backups-teste-'.getmypid();
        config(['negocio.pasta_backup' => $this->pastaBackup]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pastaBackup);
        parent::tearDown();
    }
}
