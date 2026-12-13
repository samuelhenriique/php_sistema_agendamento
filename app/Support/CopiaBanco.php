<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;

/**
 * Cópias de segurança do banco SQLite, compactadas em storage/app/backups (fora da pasta pública).
 * - diária: as últimas 14 ficam guardadas;
 * - antes de cada atualização do site: as últimas 5;
 * - pelo painel: gerada na hora para baixar e não fica guardada.
 */
class CopiaBanco
{
    public const MANTER = ['diaria' => 14, 'atualizacao' => 5];

    /** Nome aceito para baixar: impede pedir arquivos fora da pasta (../.env etc.). */
    public const PADRAO_NOME = 'banco-\d{4}-\d{2}-\d{2}-\d{6}-(diaria|atualizacao|painel)\.sqlite\.gz';

    public static function pasta(): string
    {
        // Nos testes aponta para uma pasta temporária (tests/TestCase.php).
        return config('negocio.pasta_backup') ?: storage_path('app/backups');
    }

    public static function disponivel(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }

    /** Cria a cópia e devolve o caminho do arquivo .sqlite.gz. */
    public static function criar(string $tipo = 'diaria'): string
    {
        if (! self::disponivel()) {
            throw new RuntimeException('O backup automático funciona com o banco SQLite. Com MySQL, use o backup da hospedagem.');
        }

        File::ensureDirectoryExists(self::pasta(), 0750);
        $nome = 'banco-'.now()->format('Y-m-d-His')."-{$tipo}.sqlite";
        $copia = self::pasta().'/'.$nome;
        File::delete($copia);

        try {
            // VACUUM INTO tira uma foto consistente do banco, mesmo com o site em uso.
            DB::connection()->statement('VACUUM INTO ?', [$copia]);

            $check = (new PDO('sqlite:'.$copia))->query('PRAGMA quick_check')->fetchColumn();
            if ($check !== 'ok') {
                throw new RuntimeException("A cópia do banco saiu com problema ({$check}).");
            }

            $gz = $copia.'.gz';
            $in = fopen($copia, 'rb');
            $out = gzopen($gz, 'wb6');
            while (! feof($in)) {
                gzwrite($out, fread($in, 1024 * 512));
            }
            fclose($in);
            gzclose($out);
        } finally {
            File::delete($copia);
        }

        self::limpar();

        return $gz;
    }

    /** Apaga as cópias mais antigas de cada tipo, além das que devem ficar. */
    public static function limpar(): void
    {
        foreach (self::MANTER as $tipo => $manter) {
            self::listar()->where('tipo', $tipo)->slice($manter)->each(fn (array $c) => File::delete($c['caminho']));
        }
        // Cópias do painel são só para baixar na hora; se alguma sobrou, vai embora.
        self::listar()->where('tipo', 'painel')->filter(fn (array $c) => $c['data']->lt(now()->subHour()))
            ->each(fn (array $c) => File::delete($c['caminho']));
    }

    /** @return Collection<int, array{nome: string, caminho: string, tipo: string, tamanho: int, data: Carbon}> */
    public static function listar(): Collection
    {
        if (! File::isDirectory(self::pasta())) {
            return collect();
        }

        return collect(File::files(self::pasta()))
            ->filter(fn ($f) => preg_match('/^'.self::PADRAO_NOME.'$/', $f->getFilename()))
            ->map(function ($f) {
                preg_match('/^banco-(\d{4}-\d{2}-\d{2}-\d{6})-(\w+)\.sqlite\.gz$/', $f->getFilename(), $m);

                return [
                    'nome' => $f->getFilename(),
                    'caminho' => $f->getPathname(),
                    'tipo' => $m[2],
                    'tamanho' => $f->getSize(),
                    'data' => Carbon::createFromFormat('Y-m-d-His', $m[1]),
                ];
            })
            ->sortByDesc('nome')
            ->values();
    }

    /** Caminho de uma cópia pelo nome, ou null se o nome não for de uma cópia válida. */
    public static function caminho(string $nome): ?string
    {
        if (! preg_match('/^'.self::PADRAO_NOME.'$/', $nome)) {
            return null;
        }
        $caminho = self::pasta().'/'.$nome;

        return File::isFile($caminho) ? $caminho : null;
    }

    public static function tamanhoLegivel(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }
}
