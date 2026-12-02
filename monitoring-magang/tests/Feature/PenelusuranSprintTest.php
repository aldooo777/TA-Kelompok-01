<?php

namespace Tests\Feature;

use App\Services\CisService;
use App\Support\Peran;
use App\Support\Sql;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

/**
 * Skenario black box alur PDLK tanpa memanggil CIS asli.
 * Skema database dimuat dari database/sql/skema_pdlk.sql (lihat TestCase).
 */
class PenelusuranSprintTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function id(string $sql, array $b = []): int
    {
        return (int) Sql::value($sql, $b);
    }

    private function prodi(string $kode): int
    {
        return $this->id('SELECT id FROM study_programs WHERE code = ?', [$kode]);
    }

    /** Login tiruan: identitas CIS + peran PDLK di session. */
    private function sebagai(string $cisRole, array $peran = [], array $extra = []): int
    {
        session()->flush();
        $userId = Sql::insert('users', [
            'username' => $extra['username'] ?? 'u' . uniqid(),
            'name' => $extra['nama'] ?? 'Pengguna Uji',
            'email' => $extra['email'] ?? uniqid() . '@del.ac.id',
            'cis_role' => $cisRole,
            'nim' => $extra['nim'] ?? null,
        ]);

        foreach ($peran as $kode => $prodiId) {
            Sql::insert('user_roles', [
                'user_id' => $userId,
                'role_id' => $this->id('SELECT id FROM roles WHERE code = ?', [$kode]),
                'study_program_id' => $prodiId,
            ]);
        }

        $u = Sql::one('SELECT * FROM users WHERE id = ?', [$userId]);
        session(['cis_user' => ['username' => $u->username, 'email' => $u->email, 'role' => $cisRole]
            + (isset($extra['nama']) ? ['nama' => $extra['nama']] : [])
            + ($u->nim ? ['nim' => $u->nim] : [])]);
        Peran::masuk($userId);
        $this->withSession(session()->all());

        return $userId;
    }

    /** Membuat lowongan (tabel vacancies). Mengembalikan [vacancy_id, slug]. */
    private function lowongan(array $detail = [], array $pengumuman = []): array
    {
        $judul = $pengumuman['title'] ?? 'Magang Backend';
        $slug = \Illuminate\Support\Str::slug($judul) . '-' . uniqid();
        $vId = Sql::insert('vacancies', $detail + $pengumuman + [
            'title' => $judul, 'slug' => $slug,
            'description' => 'Deskripsi kegiatan', 'status' => 'published', 'published_at' => now()->subMinute(),
            'partner_id' => \App\Support\Query::mitraDariNama('PT Mitra Uji'),
            'activity_type_id' => $this->id("SELECT id FROM activity_types WHERE slug = 'magang'"),
            'criteria' => 'IPK minimal 3.00',
            'registration_type' => 'internal',
        ]);

        return [$vId, $slug];
    }

    private function cisPalsu(string $nim, string $email, string $nama = 'Aldo Uji', ?string $prodi = null): void
    {
        $cis = Mockery::mock(CisService::class);
        $cis->shouldReceive('findStudentByNim')->andReturnUsing(
            fn ($n) => $n === $nim ? ['nim' => $nim, 'nama' => $nama, 'email' => $email, 'prodi' => $prodi] : null
        );
        $this->app->instance(CisService::class, $cis);
    }


    /** Data contoh agar setiap halaman punya isi. */
    private function dataContoh(): array
    {
        [$vId, $slug] = $this->lowongan();
        $prodi = $this->prodi('D3TI');
        $per = Sql::insert('periods', ['name' => 'PDLK Genap 2026', 'academic_year' => '2025/2026', 'semester' => 'Genap', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        Sql::insert('news', ['title' => 'Berita Contoh', 'slug' => 'berita-contoh', 'content' => 'Isi', 'status' => 'published', 'published_at' => now()->subDay()]);
        $g = Sql::insert('galleries', ['title' => 'Galeri Contoh', 'status' => 'published']);
        $mhsUser = Sql::insert('users', ['username' => 'if324099', 'name' => 'Mhs Contoh', 'email' => 'mc@students.del.ac.id', 'cis_role' => 'Mahasiswa', 'nim' => '11324099', 'study_program_id' => $prodi]);
        $ap = Sql::insert('applications', ['vacancy_id' => $vId, 'user_id' => $mhsUser, 'nim' => '11324099', 'name' => 'Mhs Contoh', 'study_program_id' => $prodi,
            'semester' => 5, 'gpa' => 3.4, 'phone' => '08', 'email' => 'mc@students.del.ac.id', 'document_path' => 'x.pdf', 'document_original_name' => 'x.pdf', 'status' => 'passed']);
        $pp = Sql::insert('pdlk_participants', ['user_id' => $mhsUser, 'nim' => '11324099', 'name' => 'Mhs Contoh', 'study_program_id' => $prodi, 'period_id' => $per,
            'activity_type_id' => $this->id("SELECT id FROM activity_types WHERE slug='magang'"), 'partner_id' => $this->id('SELECT partner_id FROM vacancies WHERE id=?', [$vId]),
            'application_id' => $ap, 'source' => 'application', 'status' => 'active']);
        $r = Sql::insert('selection_results', ['vacancy_id' => $vId, 'title' => 'Hasil Contoh', 'slug' => 'hasil-contoh', 'content' => 'x', 'status' => 'published', 'published_at' => now()->subDay()]);
        Sql::insert('selection_result_items', ['selection_result_id' => $r, 'application_id' => $ap, 'student_name' => 'Mhs Contoh', 'nim' => '11324099']);
        $q = Sql::insert('monev_questionnaires', ['type' => 'mid', 'title' => 'Monev Tengah']);
        Sql::insert('monev_questions', ['questionnaire_id' => $q, 'question_text' => 'Apa kabar?', 'question_type' => 'text', 'display_order' => 1]);
        Sql::insert('monev_schedules', ['questionnaire_id' => $q, 'period_id' => $per, 'open_at' => now()->addMonth(), 'deadline_at' => now()->addMonths(2)]);
        Storage::disk('local')->put('x.pdf', '%PDF-1.4');
        return compact('vId', 'slug', 'prodi', 'mhsUser');
    }

    private function telusuri(string $peran, array $mulai, array &$hasil, int $sprint): void
    {
        $antre = $mulai; $sudah = [];
        while ($antre && count($sudah) < 120) {
            $url = array_shift($antre);
            if (isset($sudah[$url])) continue;
            $sudah[$url] = true;
            $res = $this->get($url);
            $kode = $res->getStatusCode();
            $hasil[] = [$sprint, $peran, $url, $kode];
            if ($kode !== 200) continue;
            $html = (string) $res->getContent();
            preg_match_all('/href="(https?:\/\/localhost[^"#]*|\/[^"#\/][^"#]*)"/', $html, $m);
            foreach ($m[1] as $h) {
                $h = html_entity_decode($h);
                $path = preg_replace('#^https?://localhost#', '', $h) ?: '/';
                if (preg_match('#^/(css|js|images|storage|build)/|logout|\.(css|js|png|jpg|svg|ico)$#', $path)) continue;
                if (!isset($sudah[$path])) $antre[] = $path;
            }
        }
    }

    /**
     * Membuka setiap tautan yang tampil di halaman (menu, kartu, tombol) untuk
     * guest, mahasiswa, staf UPT, koordinator, dan Kaprodi pada mode Sprint 1, 2, dan 3.
     */
    public function test_telusuri_semua_menu_setiap_sprint(): void
    {
        $d = $this->dataContoh();
        $hasil = [];
        foreach ([1, 2, 3] as $s) {
            config(['pdlk.sprint' => $s]);
            session()->flush(); $this->flushSession();
            $this->telusuri('guest', ['/'], $hasil, $s);
            $this->sebagai('Pegawai', ['upt_staff' => null]);
            $this->telusuri('staf', ['/dashboard'], $hasil, $s);
            $this->sebagai('Dosen', ['pdlk_coordinator' => $d['prodi']]);
            $this->telusuri('koordinator', ['/dashboard'], $hasil, $s);
            $this->sebagai('Dosen', ['program_head' => $d['prodi']]);
            $this->telusuri('kaprodi', ['/dashboard'], $hasil, $s);
            // mahasiswa yang sudah jadi peserta
            session()->flush();
            $u = Sql::one('SELECT * FROM users WHERE id = ?', [$d['mhsUser']]);
            session(['cis_user' => ['username' => $u->username, 'email' => $u->email, 'role' => 'Mahasiswa', 'nim' => $u->nim]]);
            \App\Support\Peran::masuk($u->id);
            $this->withSession(session()->all());
            $this->telusuri('mahasiswa', ['/dashboard'], $hasil, $s);
        }
        // Tidak boleh ada tautan yang berujung 403 (tidak boleh diakses peran itu),
        // 404 (route sprint belum aktif), atau 500 (error).
        $buruk = array_values(array_filter($hasil, fn ($r) => $r[3] >= 400));
        $this->assertSame([], $buruk, 'Halaman bermasalah: ' . json_encode($buruk));
        $this->assertGreaterThan(100, count($hasil));
    }
}
