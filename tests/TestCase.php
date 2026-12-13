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

        // Agenda fixa nos testes (08h às 18h, sábado até 16h, sem limite de chegada), independente
        // do horário real da loja em config/negocio.php.
        config([
            'negocio.hours' => [0 => null, 1 => ['08:00', '18:00'], 2 => ['08:00', '18:00'], 3 => ['08:00', '18:00'], 4 => ['08:00', '18:00'], 5 => ['08:00', '18:00'], 6 => ['08:00', '16:00']],
            'negocio.last_start' => null,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pastaBackup);
        parent::tearDown();
    }
}
