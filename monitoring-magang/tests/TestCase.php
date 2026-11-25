<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Pengujian memakai database TERPISAH (DB_DATABASE=monitoring_pdlk_pengujian
 * di phpunit.xml) agar data asli di monitoring_pdlk tidak tersentuh.
 * Database ini dibuat ulang dari database/sql/skema_pdlk.sql satu kali
 * setiap kali php artisan test dijalankan.
 * Setiap tes berjalan dalam transaksi yang di-rollback (DatabaseTransactions).
 */
abstract class TestCase extends BaseTestCase
{
    private static bool $skemaSiap = false;

    public function createApplication()
    {
        $app = parent::createApplication();

        // Dibuat sebelum transaksi tes dimulai, karena DROP/CREATE TABLE
        // di MySQL otomatis melakukan commit.
        if (!self::$skemaSiap) {
            $this->siapkanDatabasePengujian($app['config']->get('database.connections.mysql'));
            self::$skemaSiap = true;
        }

        return $app;
    }

    private function siapkanDatabasePengujian(array $c): void
    {
        if (!str_ends_with((string) $c['database'], '_pengujian')) {
            throw new \RuntimeException('Pengamanan: tes harus memakai database yang namanya diakhiri _pengujian.');
        }

        $pdo = new \PDO(
            "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4",
            $c['username'],
            $c['password'],
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );

        $db = '`' . $c['database'] . '`';
        $pdo->exec("DROP DATABASE IF EXISTS $db");
        $pdo->exec("CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE $db");

        // Jalankan skema per perintah (pisah di tanda ; akhir baris)
        $sql = str_replace("\r\n", "\n", file_get_contents(database_path('sql/skema_pdlk.sql')));
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);

        foreach (preg_split('/;[ \t]*(--[^\n]*)?\n/', $sql) as $perintah) {
            if (trim($perintah) !== '') {
                $pdo->exec($perintah);
            }
        }
    }
}
