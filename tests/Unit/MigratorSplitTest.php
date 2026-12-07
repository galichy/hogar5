<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Migrator;
use PHPUnit\Framework\TestCase;

final class MigratorSplitTest extends TestCase
{
    public function testSplitsRespectingQuotesAndComments(): void
    {
        $sql = "-- comentario; con punto y coma\nCREATE TABLE a (x INT);\n"
             . "INSERT INTO a VALUES ('uno;dos'), ('it''s');  # otro; comentario\n"
             . "/* bloque; */ SELECT \"x;y\";";
        $st = Migrator::splitSql($sql);
        $this->assertCount(3, $st);
        $this->assertStringContainsString("'uno;dos'", $st[1]);
        $this->assertStringContainsString("'it''s'", $st[1]);
        $this->assertStringContainsString('"x;y"', $st[2]);
    }

    public function testRealMigrationsParse(): void
    {
        foreach (glob(BASE_PATH . '/database/migrations/*.sql') as $f) {
            $this->assertNotEmpty(Migrator::splitSql((string) file_get_contents($f)), basename($f));
        }
    }
}
