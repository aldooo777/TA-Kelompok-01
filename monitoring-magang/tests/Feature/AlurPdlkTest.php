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
class AlurPdlkTest extends TestCase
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

    public function test_skema_dan_data_referensi_sesuai_query(): void
    {
        $this->assertSame(28, $this->id(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (
              'roles','study_programs','users','user_roles','periods','activity_types','partners','organization_positions',
              'contacts','galleries','gallery_items','guidelines','news','news_attachments','vacancies','vacancy_additional_fields',
              'vacancy_documents','applications','application_documents','selection_results','selection_result_items','pdlk_participants',
              'participant_status_histories','monev_questionnaires','monev_questions','monev_schedules','monev_responses','monev_answers')"
        ));
        $this->assertSame(28, $this->id(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
        ));
        $this->assertSame(0, $this->id(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()
             AND table_name IN ('announcements','vacancy_details','announcement_attachments','announcement_result_items','notifications')"
        ));
        $this->assertEqualsCanonicalizing(
            ['student', 'upt_staff', 'pdlk_coordinator', 'program_head'],
            Sql::all('SELECT code FROM roles')->pluck('code')->all()
        );
        $this->assertSame(7, $this->id('SELECT COUNT(*) FROM activity_types'));
    }

    public function test_guest_dapat_melihat_halaman_publik_tanpa_login(): void
    {
        [, $slug] = $this->lowongan();
        usleep(1200000); // jeda > 1 detik: berita tetap tampil walau dibuat setelah transaksi dimulai
        Sql::insert('news', ['title' => 'Pembekalan Magang', 'slug' => 'pembekalan', 'content' => 'Isi berita', 'status' => 'published', 'published_at' => now()]);
        Sql::insert('news', ['title' => 'Masih Draf', 'slug' => 'draf', 'content' => 'x', 'status' => 'draft']);
        Sql::insert('organization_positions', ['position_name' => 'Kepala UPT', 'officer_name' => 'Ibu Kepala']);
        Sql::insert('contacts', ['name' => 'Email UPT', 'contact_type' => 'email', 'contact_value' => 'upt@del.ac.id']);
        $g = Sql::insert('galleries', ['title' => 'Pembekalan 2026', 'status' => 'published']);

        $this->get('/')->assertOk()->assertSee('Magang Backend')->assertSee('Pembekalan Magang')->assertDontSee('Masih Draf')->assertSee('Pembekalan 2026');
        $this->get('/lowongan')->assertOk()->assertSee('PT Mitra Uji');
        $this->get("/lowongan/$slug")->assertOk()->assertSee('IPK minimal 3.00')->assertSee('Login untuk Mendaftar');
        $this->get('/berita/pembekalan')->assertOk()->assertSee('Isi berita');
        $this->get('/berita/draf')->assertNotFound();
        $this->get('/tentang-pdlk')->assertOk()->assertSee('upt@del.ac.id')->assertSee(route('struktur'), false);
        $this->get('/struktur-organisasi')->assertOk()->assertSee('Ibu Kepala');
        $this->get("/galeri/$g")->assertOk()->assertSee('Pembekalan 2026');
    }

    public function test_guest_yang_mendaftar_diarahkan_ke_login(): void
    {
        [, $slug] = $this->lowongan();

        $this->get("/lowongan/$slug/daftar")->assertRedirect('/login');
        $this->get('/kelola/postingan')->assertRedirect('/login');
    }

    public function test_login_cis_menyimpan_user_dan_peran(): void
    {
        $lama = Mockery::mock(CisService::class);
        $lama->shouldReceive('login')->andReturn([
            'result' => true, 'token' => 't',
            'user' => ['user_id' => 77, 'username' => 'aldo', 'email' => 'aldo@students.del.ac.id', 'role' => 'Mahasiswa', 'jabatan' => 'Mahasiswa'],
        ]);
        $this->app->instance(CisService::class, $lama);

        $this->post('/login', ['username' => 'aldo', 'password' => 'rahasia'])->assertRedirect('/dashboard');

        $u = Sql::one("SELECT * FROM users WHERE username = 'aldo'");
        $this->assertSame(77, (int) $u->cis_user_id);
        $this->assertSame(['Mahasiswa'], json_decode($u->cis_position, true));
        $this->assertSame('student', session('peran_aktif'));
    }

    public function test_login_memberi_pesan_jelas_bila_server_cis_tidak_terjangkau(): void
    {
        config(['sdi.cis_api_url' => 'https://cis.del.ac.id/api']);

        $lama = Mockery::mock(CisService::class);
        $lama->shouldReceive('login')->andThrow(new \Illuminate\Http\Client\ConnectionException('cURL error 28: timeout'));
        $this->app->instance(CisService::class, $lama);

        $this->from('/login')->post('/login', ['username' => 'mhs', 'password' => 'rahasia'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => 'Server CIS (cis.del.ac.id) tidak dapat dihubungi dari jaringan ini. Gunakan jaringan kampus IT Del atau VPN, lalu coba lagi.']);
        $this->assertFalse(session()->has('cis_user'));
    }

    public function test_staf_upt_membuat_berita_dan_lowongan_dengan_kolom_audit(): void
    {
        $staf = $this->sebagai('Pegawai', ['upt_staff' => null]);

        $this->post('/kelola/postingan', [
            'title' => 'Pembukaan Magang',
            'content' => 'Silakan cek lowongan.',
            'foto' => UploadedFile::fake()->image('foto.jpg'),
            'lampiran' => [UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf')],
            'terbit' => 1,
        ])->assertRedirect('/kelola/postingan');

        $b = Sql::one('SELECT * FROM news');
        Storage::disk('public')->assertExists($b->cover_image);
        $this->assertSame('published', $b->status);
        $this->assertNotNull($b->published_at);
        $this->assertSame($staf, (int) $b->created_by);
        $this->assertSame($staf, (int) $b->updated_by);
        $this->assertSame(1, $this->id('SELECT COUNT(*) FROM news_attachments WHERE news_id = ?', [$b->id]));

        $this->post('/kelola/lowongan', [
            'title' => 'Magang Data',
            'content' => 'Deskripsi',
            'nama_mitra' => 'PT Baru Sekali',
            'activity_type_id' => $this->id("SELECT id FROM activity_types WHERE slug = 'magang'"),
            'criteria' => 'Kriteria',
            'registration_type' => 'internal',
            'period_id' => Sql::insert('periods', ['name' => 'Genap 2026', 'academic_year' => '2025/2026', 'semester' => 'genap', 'start_date' => '2026-02-01', 'end_date' => '2026-06-30']),
            'terbit' => 1,
            'field_tambahan' => [['label' => 'Link GitHub', 'field_type' => 'url'], ['label' => '', 'field_type' => 'text']],
        ])->assertRedirect('/kelola/lowongan');

        $v = Sql::one(\App\Support\Query::LOWONGAN . " WHERE v.title = 'Magang Data'");
        $this->assertSame('PT Baru Sekali', $v->partner_name);
        $this->assertSame($staf, $this->id('SELECT created_by FROM partners WHERE id = ?', [$v->partner_id]));
        $f = Sql::all('SELECT * FROM vacancy_additional_fields WHERE vacancy_id = ?', [$v->id]);
        $this->assertCount(1, $f);
        $this->assertFalse((bool) $f->first()->is_required);

        $this->get("/kelola/lowongan/{$v->id}/edit")->assertOk()->assertSee('Link GitHub');
    }

    public function test_crud_data_master_dan_galeri(): void
    {
        $this->sebagai('Pegawai', ['upt_staff' => null]);

        $this->get('/kelola/master/mitra')->assertOk();
        $this->post('/kelola/master/mitra', ['name' => 'PT Master', 'cooperation_status' => 'cooperating'])->assertRedirect('/kelola/master/mitra');
        $id = $this->id("SELECT id FROM partners WHERE name = 'PT Master'");
        $this->post('/kelola/master/mitra', ['name' => 'PT Master'])->assertSessionHasErrors('name');
        $this->put("/kelola/master/mitra/$id", ['name' => 'PT Master Baru', 'cooperation_status' => 'in_process'])->assertRedirect();
        $this->assertSame('in_process', Sql::value('SELECT cooperation_status FROM partners WHERE id = ?', [$id]));
        $this->patch("/kelola/master/mitra/$id/status")->assertRedirect();
        $this->assertFalse((bool) Sql::value('SELECT is_active FROM partners WHERE id = ?', [$id]));

        $this->post('/kelola/master/periode', [
            'name' => 'Genap 2026', 'academic_year' => '2025/2026', 'semester' => 'genap',
            'start_date' => '2026-06-01', 'end_date' => '2026-02-01',
        ])->assertSessionHasErrors('end_date');

        $this->get('/kelola/master/peran/tambah')->assertNotFound();

        $this->post('/kelola/galeri', [
            'title' => 'Galeri Uji', 'status' => 'published',
            'items' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertRedirect();
        $g = $this->id("SELECT id FROM galleries WHERE title = 'Galeri Uji'");
        $this->assertSame(2, $this->id('SELECT COUNT(*) FROM gallery_items WHERE gallery_id = ?', [$g]));
    }

    public function test_staf_upt_memberi_dan_mencabut_peran_lewat_halaman(): void
    {
        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $target = Sql::insert('users', ['username' => 'hernawati', 'name' => 'Hernawati', 'cis_role' => 'Dosen']);
        $head = $this->id("SELECT id FROM roles WHERE code = 'program_head'");

        $this->get('/kelola/pengguna')->assertOk()->assertSee('Hernawati');
        $this->post("/kelola/pengguna/$target/peran", ['role_id' => $head])->assertSessionHasErrors('study_program_id');
        $this->post("/kelola/pengguna/$target/peran", ['role_id' => $head, 'study_program_id' => $this->prodi('D3TI')])->assertSessionHas('success');
        $this->post("/kelola/pengguna/$target/peran", ['role_id' => $head, 'study_program_id' => $this->prodi('D3TI')]);
        $this->assertSame(1, $this->id('SELECT COUNT(*) FROM user_roles WHERE user_id = ?', [$target]));

        $ur = $this->id('SELECT id FROM user_roles WHERE user_id = ?', [$target]);
        $this->delete("/kelola/pengguna/$target/peran/$ur")->assertSessionHas('success');
        $this->assertSame(0, $this->id('SELECT COUNT(*) FROM user_roles WHERE user_id = ?', [$target]));
    }

    public function test_lowongan_eksternal_mengarah_ke_situs_mitra(): void
    {
        [, $slug] = $this->lowongan(['registration_type' => 'external', 'external_url' => 'https://mitra.example/daftar']);

        $this->get("/lowongan/$slug")->assertOk()->assertSee('Daftar di Situs Mitra')->assertSee('https://mitra.example/daftar');

        $this->sebagai('Mahasiswa');
        $this->get("/lowongan/$slug/daftar")->assertRedirect('https://mitra.example/daftar');
    }

    public function test_mahasiswa_tidak_dapat_membuka_menu_staf(): void
    {
        $this->sebagai('Mahasiswa');

        $this->get('/kelola/lowongan')->assertForbidden();
        $this->get('/kelola/master/mitra')->assertForbidden();
        $this->get('/peserta-pdlk')->assertForbidden();
        $this->get('/peserta-pdlk/tambah')->assertForbidden();
    }

    public function test_mahasiswa_mendaftar_lalu_lulus_menjadi_mahasiswa_aktif(): void
    {
        [$vId, $slug] = $this->lowongan();
        $fieldId = Sql::insert('vacancy_additional_fields', ['vacancy_id' => $vId, 'label' => 'Link GitHub', 'field_type' => 'url', 'display_order' => 1]);
        $prodi = $this->prodi('D3TI');

        $this->cisPalsu('11324001', 'aldo@students.del.ac.id');
        $mhs = $this->sebagai('Mahasiswa', [], ['email' => 'aldo@students.del.ac.id']);

        $this->get('/monitoring')->assertRedirect('/dashboard');
        $this->get("/lowongan/$slug/daftar")->assertOk()->assertSee('Link GitHub');

        $data = [
            'nim' => '11324001', 'study_program_id' => $prodi, 'semester' => 5, 'gpa' => '3.45',
            'phone' => '081234567890', 'email' => 'aldo@students.del.ac.id',
            'dokumen' => UploadedFile::fake()->create('berkas.pdf', 500, 'application/pdf'),
            'tambahan' => [$fieldId => 'https://github.com/aldo'],
            'persetujuan' => 1,
        ];

        $this->post("/lowongan/$slug/daftar", $data)->assertRedirect('/pendaftaran-saya');

        $app = Sql::one('SELECT * FROM applications');
        $this->assertSame('registered', $app->status);
        $this->assertSame('Aldo Uji', $app->name);
        $this->assertSame(['Link GitHub' => 'https://github.com/aldo'], json_decode($app->additional_answers, true));
        $this->assertSame('+6281234567890', $app->phone); // 0812… disimpan dengan awalan +62
        $this->assertSame($mhs, (int) $app->created_by);
        $this->assertSame('11324001', Sql::value('SELECT nim FROM users WHERE id = ?', [$mhs]));

        $this->post("/lowongan/$slug/daftar", $data);
        $this->assertSame(1, $this->id('SELECT COUNT(*) FROM applications'));

        $this->get('/pendaftaran-saya')->assertOk()->assertSee('Terdaftar');

        $staf = $this->sebagai('Pegawai', ['upt_staff' => null]);
        $this->patch('/kelola/pendaftaran/status-massal', ['ids' => [$app->id], 'status' => 'processing'])->assertSessionHas('success');
        $this->patch("/kelola/pendaftaran/{$app->id}/status", ['status' => 'passed'])->assertSessionHas('success');

        $app = Sql::one('SELECT * FROM applications WHERE id = ?', [$app->id]);
        $this->assertSame($staf, (int) $app->processed_by);
        $this->assertSame($staf, (int) $app->updated_by);

        $p = Sql::one("SELECT * FROM pdlk_participants WHERE nim = '11324001'");
        $this->assertSame('active', $p->status);
        $this->assertSame('application', $p->source);
        $this->assertSame((int) $app->id, (int) $p->application_id);
        $this->assertSame($prodi, (int) $p->study_program_id);
        $this->assertSame(1, $this->id('SELECT COUNT(*) FROM participant_status_histories WHERE participant_id = ?', [$p->id]));

        $this->patch("/kelola/pendaftaran/{$app->id}/status", ['status' => 'failed', 'notes' => 'Uji batal'])->assertSessionHas('warning');
        $this->assertSame('passed', Sql::value('SELECT status FROM applications WHERE id = ?', [$app->id]));

        $csv = $this->get('/kelola/pendaftaran/ekspor')->assertOk()->streamedContent();
        $this->assertStringContainsString('11324001', $csv);
        $this->assertStringContainsString('Link GitHub', $csv);

        // Mahasiswa aktif: monitoring terbuka dan dapat memperbarui progres
        $this->cisPalsu('11324001', 'aldo@students.del.ac.id');
        $this->sebagai('Mahasiswa', [], ['email' => 'aldo2@students.del.ac.id', 'nim' => '11324001']);
        $this->get('/monitoring')->assertOk();
        $this->get('/progres')->assertOk();
        $this->put('/progres', ['stage' => 'ongoing', 'work_mode' => 'remote', 'location' => 'Rumah, Balige'])->assertRedirect('/dashboard');
        $this->put('/progres', [
            'stage' => 'ongoing', 'work_mode' => 'remote', 'location' => 'Rumah, Balige',
            'mentor_name' => 'Pak Mentor', 'advisor_name' => 'Bu Dosen',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertSee('Pak Mentor')->assertSee('Bu Dosen');
        $p = Sql::one('SELECT * FROM pdlk_participants WHERE id = ?', [$p->id]);
        $this->assertSame(['ongoing', 'remote', 'Rumah, Balige'], [$p->stage, $p->work_mode, $p->location]);
    }

    public function test_nim_milik_orang_lain_ditolak(): void
    {
        [, $slug] = $this->lowongan();
        $this->cisPalsu('11324999', 'orang.lain@students.del.ac.id');
        $this->sebagai('Mahasiswa', [], ['email' => 'aldo@students.del.ac.id']);

        $this->post("/lowongan/$slug/daftar", [
            'nim' => '11324999', 'study_program_id' => $this->prodi('D3TI'),
            'semester' => 5, 'gpa' => '3.1', 'phone' => '081234567890', 'email' => 'aldo@students.del.ac.id',
            'dokumen' => UploadedFile::fake()->create('b.pdf', 100, 'application/pdf'),
            'persetujuan' => 1,
        ])->assertSessionHasErrors('nim');

        $this->assertSame(0, $this->id('SELECT COUNT(*) FROM applications'));
    }

    public function test_lowongan_ditutup_tidak_menerima_pendaftaran(): void
    {
        [, $lewat] = $this->lowongan(['registration_deadline' => now()->subDay()->toDateString()]);
        [, $manual] = $this->lowongan(['is_closed' => true], ['title' => 'Ditutup Manual']);
        $this->sebagai('Mahasiswa');

        $this->get("/lowongan/$lewat/daftar")->assertRedirect("/portal/lowongan/$lewat");
        $this->get("/lowongan/$manual/daftar")->assertRedirect("/portal/lowongan/$manual");
    }

    public function test_koordinator_hanya_melihat_dan_menginput_mahasiswa_prodinya(): void
    {
        $ti = $this->prodi('D3TI');
        $if = $this->prodi('S1IF');
        Sql::insert('pdlk_participants', ['nim' => '1', 'name' => 'Mahasiswa TI', 'study_program_id' => $ti]);
        $lain = Sql::insert('pdlk_participants', ['nim' => '2', 'name' => 'Mahasiswa IF', 'study_program_id' => $if]);

        $this->sebagai('Dosen', ['program_head' => $ti]);
        $this->get('/peserta-pdlk')->assertOk()->assertSee('Mahasiswa TI')->assertDontSee('Mahasiswa IF');
        $this->get("/peserta-pdlk/$lain")->assertNotFound();
        $this->get('/peserta-pdlk/tambah')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertSee('Koordinator Program Studi');

        $this->sebagai('Dosen', ['pdlk_coordinator' => $ti]);
        $form = [
            'nim' => '11324777', 'name' => 'Mandiri Uji', 'activity_type_id' => $this->id("SELECT id FROM activity_types WHERE slug = 'magang'"),
            'nama_mitra' => 'PT Mandiri', 'mentor_name' => 'Pak Mentor',
        ];
        $this->post('/peserta-pdlk', $form + ['study_program_id' => $if])->assertSessionHasErrors('study_program_id');
        $this->post('/peserta-pdlk', $form + ['study_program_id' => $ti])->assertRedirect();

        $p = Sql::one("SELECT * FROM pdlk_participants WHERE nim = '11324777'");
        $this->assertSame(['manual', 'active', 'Pak Mentor'], [$p->source, $p->status, $p->mentor_name]);
        $this->get("/peserta-pdlk/{$p->id}")->assertOk()->assertSee('Mandiri Uji')->assertSee('Diinput manual');
    }

    public function test_staf_upt_mengubah_status_tidak_aktif_karena_force_majeure(): void
    {
        $id = Sql::insert('pdlk_participants', ['nim' => '3', 'name' => 'Mahasiswa Sakit']);
        $this->assertSame('active', Sql::value('SELECT status FROM pdlk_participants WHERE id = ?', [$id]));

        $staf = $this->sebagai('Pegawai', ['upt_staff' => null]);

        $this->patch("/peserta-pdlk/$id/tidak-aktif", ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->patch("/peserta-pdlk/$id/tidak-aktif", ['alasan' => 'Sakit, rawat inap'])->assertSessionHas('success');

        $p = Sql::one('SELECT * FROM pdlk_participants WHERE id = ?', [$id]);
        $this->assertSame('inactive', $p->status);
        $this->assertSame('Sakit, rawat inap', $p->inactive_reason);
        $r = Sql::one('SELECT * FROM participant_status_histories WHERE participant_id = ?', [$id]);
        $this->assertSame('active', $r->old_status);
        $this->assertSame($staf, (int) $r->created_by);
    }

    public function test_dashboard_setiap_peran_dapat_dibuka(): void
    {
        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $this->get('/dashboard')->assertOk()->assertSee('Kelola Pelamar');

        $this->sebagai('Dosen');
        $this->get('/dashboard')->assertOk()->assertSee('belum memiliki peran');

        $this->cisPalsu('x', 'x');
        $this->sebagai('Mahasiswa');
        $this->get('/dashboard')->assertOk()->assertSee('belum terdaftar sebagai peserta PDLK');
    }

    public function test_mahasiswa_input_manual_tidak_tampil_belum_mendaftar(): void
    {
        Sql::insert('pdlk_participants', ['nim' => '42324032', 'name' => 'Aldo Steven Dion Sitorus', 'source' => 'manual']);
        $this->cisPalsu('42324032', 'x@x');
        $this->sebagai('Mahasiswa', [], ['nim' => '42324032', 'username' => 'if324032']);

        $this->get('/dashboard')->assertOk()
            ->assertDontSee('belum terdaftar sebagai peserta PDLK')
            ->assertSee('Aldo Steven Dion Sitorus');
    }

    public function test_prodi_kosong_dilengkapi_dari_cis(): void
    {
        $ti = $this->prodi('D3TI');
        Sql::insert('pdlk_participants', ['nim' => '42324032', 'name' => 'Aldo Lama']);
        $this->cisPalsu('42324032', 'a@b', 'Aldo Lama', 'DIII Teknologi Informasi');

        $this->artisan('pdlk:lengkapi-prodi')->assertSuccessful();
        $this->assertSame($ti, $this->id('SELECT study_program_id FROM pdlk_participants'));

        $this->sebagai('Dosen', ['program_head' => $ti]);
        $this->get('/peserta-pdlk')->assertSee('Aldo Lama');
    }

    public function test_satu_akun_dua_peran_dan_ganti_peran(): void
    {
        $this->sebagai('Mahasiswa', ['upt_staff' => null]);
        $this->assertSame('upt_staff', session('peran_aktif'));

        $this->post('/peran/student')->assertRedirect('/dashboard');
        $this->assertSame('student', session('peran_aktif'));

        $this->post('/peran/program_head')->assertForbidden();
    }

    public function test_perintah_beri_peran(): void
    {
        $this->artisan('pdlk:beri-peran', ['username' => 'monalisa', 'peran' => 'upt_staff'])->assertSuccessful();
        $this->artisan('pdlk:beri-peran', ['username' => 'monalisa', 'peran' => 'upt_staff'])->assertSuccessful();
        $this->artisan('pdlk:beri-peran', ['username' => 'kaprodi', 'peran' => 'program_head'])->assertFailed();
        $this->artisan('pdlk:beri-peran', ['username' => 'kaprodi', 'peran' => 'program_head', '--prodi' => 'd3ti'])->assertSuccessful();

        $this->assertSame(2, $this->id('SELECT COUNT(*) FROM user_roles'), 'Peran Staf UPT tidak boleh tersimpan dobel (NULLS NOT DISTINCT).');
    }

    public function test_alur_monev_kunci_dashboard_sampai_selesai(): void
    {
        $ti = $this->prodi('D3TI');
        $periode = Sql::insert('periods', ['name' => 'Genap 2026', 'academic_year' => '2025/2026', 'semester' => 'genap', 'start_date' => '2026-02-01', 'end_date' => '2026-06-30']);

        // Staf UPT menyiapkan kuesioner, pertanyaan, dan jadwal
        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $this->post('/kelola/kuesioner', ['type' => 'mid', 'title' => 'Monev Tengah Uji'])->assertRedirect();
        $mid = $this->id("SELECT id FROM monev_questionnaires WHERE type = 'mid'");
        $this->post("/kelola/kuesioner/$mid/pertanyaan", ['section_title' => 'Umum', 'question_text' => 'Kepuasan terhadap mitra', 'question_type' => 'scale', 'skala_min' => 1, 'skala_max' => 5, 'is_required' => 1])->assertRedirect();
        $this->post("/kelola/kuesioner/$mid/pertanyaan", ['question_text' => 'Kendala yang dihadapi', 'question_type' => 'textarea', 'is_required' => 1]);
        $this->post("/kelola/kuesioner/$mid/pertanyaan", ['question_text' => 'Bukti meeting', 'question_type' => 'file', 'is_required' => 1]);
        $this->post("/kelola/kuesioner/$mid/pertanyaan", ['question_text' => 'Mode', 'question_type' => 'choice', 'is_required' => 0])->assertSessionHasErrors('pilihan');
        $this->post('/kelola/kuesioner', ['type' => 'final', 'title' => 'Monev Akhir Uji']);
        $final = $this->id("SELECT id FROM monev_questionnaires WHERE type = 'final'");
        $this->post("/kelola/kuesioner/$final/pertanyaan", ['question_text' => 'Kesan', 'question_type' => 'text', 'is_required' => 1]);

        $buka = now()->subDay()->format('Y-m-d\\TH:i');
        $this->post('/kelola/jadwal-monev', ['questionnaire_id' => $mid, 'period_id' => $periode, 'open_at' => $buka, 'deadline_at' => now()->addWeek()->format('Y-m-d\\TH:i')])->assertRedirect('/kelola/jadwal-monev');
        $this->post('/kelola/jadwal-monev', ['questionnaire_id' => $mid, 'period_id' => $periode, 'open_at' => $buka, 'deadline_at' => now()->addWeek()->format('Y-m-d\\TH:i')])->assertSessionHasErrors('questionnaire_id');
        $this->post('/kelola/jadwal-monev', ['questionnaire_id' => $final, 'period_id' => $periode, 'open_at' => now()->addMonth()->format('Y-m-d\\TH:i'), 'deadline_at' => now()->addMonths(2)->format('Y-m-d\\TH:i')]);
        $jMid = $this->id('SELECT id FROM monev_schedules WHERE questionnaire_id = ?', [$mid]);
        $jFinal = $this->id('SELECT id FROM monev_schedules WHERE questionnaire_id = ?', [$final]);

        $pid = Sql::insert('pdlk_participants', ['nim' => '11324001', 'name' => 'Aldo Monev', 'study_program_id' => $ti, 'period_id' => $periode, 'source' => 'manual']);
        Sql::insert('pdlk_participants', ['nim' => '11324002', 'name' => 'Belum Isi', 'study_program_id' => $ti, 'period_id' => $periode, 'source' => 'manual']);

        // Mahasiswa: dashboard terkunci sampai monev tengah dikirim
        $this->cisPalsu('11324001', 'aldo@x');
        $this->sebagai('Mahasiswa', [], ['nim' => '11324001']);
        $this->get('/dashboard')->assertRedirect("/monitoring/$jMid");
        $this->get('/pendaftaran-saya')->assertRedirect("/monitoring/$jMid");
        $this->get("/monitoring/$jMid")->assertOk()->assertSee('Kepuasan terhadap mitra')->assertSee('Umum');

        $q = Sql::all('SELECT id, question_type FROM monev_questions WHERE questionnaire_id = ? ORDER BY display_order', [$mid])->pluck('id', 'question_type');
        $this->post("/monitoring/$jMid", ['aksi' => 'draf', 'jawaban' => [$q['scale'] => 4]])->assertRedirect("/monitoring/$jMid");
        $this->assertSame('draft', Sql::value('SELECT status FROM monev_responses WHERE participant_id = ?', [$pid]));
        $this->get('/dashboard')->assertRedirect("/monitoring/$jMid");

        $this->post("/monitoring/$jMid", ['aksi' => 'kirim', 'jawaban' => [$q['scale'] => 4]])->assertSessionHasErrors(["jawaban.{$q['textarea']}", "jawaban.{$q['file']}"]);
        $this->post("/monitoring/$jMid", ['aksi' => 'kirim', 'jawaban' => [
            $q['scale'] => 4, $q['textarea'] => 'Tidak ada kendala', $q['file'] => UploadedFile::fake()->image('meeting.jpg'),
        ]])->assertRedirect('/monitoring');

        $r = Sql::one('SELECT * FROM monev_responses WHERE participant_id = ?', [$pid]);
        $this->assertSame('submitted', $r->status);
        $this->assertNotNull($r->submitted_at);
        $this->assertSame(4, $this->id('SELECT answer_number FROM monev_answers WHERE response_id = ? AND question_id = ?', [$r->id, $q['scale']]));
        $this->post("/monitoring/$jMid", ['aksi' => 'kirim'])->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertSee('Terkirim');
        $this->assertSame('active', Sql::value('SELECT status FROM pdlk_participants WHERE id = ?', [$pid]));

        // Rekap: koordinator melihat siapa yang belum mengirim
        $this->sebagai('Dosen', ['program_head' => $ti]);
        $this->get("/rekap-monev?jadwal=$jMid")->assertOk()->assertSee('Belum Isi')->assertSee('50%');
        $this->get("/rekap-monev?jadwal=$jMid&isi=belum")->assertOk()->assertDontSee('Aldo Monev');
        $this->get("/rekap-monev/jawaban/{$r->id}")->assertOk()->assertSee('Tidak ada kendala');
        $this->assertStringContainsString('Tidak ada kendala', $this->get("/rekap-monev/$jMid/ekspor")->streamedContent());

        // Monev akhir dibuka, lalu dikirim -> status Selesai otomatis
        \DB::update('UPDATE monev_schedules SET open_at = ? WHERE id = ?', [now()->subHour(), $jFinal]);
        $this->cisPalsu('11324001', 'aldo@x');
        $this->sebagai('Mahasiswa', [], ['nim' => '11324001']);
        $this->get('/dashboard')->assertRedirect("/monitoring/$jFinal");
        $qf = $this->id('SELECT id FROM monev_questions WHERE questionnaire_id = ?', [$final]);
        $this->post("/monitoring/$jFinal", ['aksi' => 'kirim', 'jawaban' => [$qf => 'Sangat bermanfaat']])->assertRedirect('/monitoring');

        $this->assertSame('completed', Sql::value('SELECT status FROM pdlk_participants WHERE id = ?', [$pid]));
        $this->assertSame('completed', Sql::value('SELECT new_status FROM participant_status_histories WHERE participant_id = ? ORDER BY id DESC LIMIT 1', [$pid]));
        $this->get('/dashboard')->assertOk()->assertSee('Selesai');
        $this->get('/monitoring')->assertOk();
    }

    public function test_pengumuman_hasil_dari_pendaftar_lulus(): void
    {
        [$vId, $slug] = $this->lowongan();
        Sql::insert('applications', [
            'vacancy_id' => $vId, 'nim' => '11324555', 'name' => 'Lulus Uji', 'study_program_id' => $this->prodi('D3TI'),
            'semester' => 5, 'gpa' => 3.5, 'phone' => '0812', 'email' => 'a@b', 'document_path' => 'x.pdf',
            'document_original_name' => 'x.pdf', 'status' => 'passed',
        ]);

        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $this->get("/kelola/hasil/create?lowongan=$vId")->assertOk()->assertSee('Lulus Uji');
        $this->post('/kelola/hasil', [
            'title' => 'Hasil Seleksi Magang Backend', 'vacancy_id' => $vId, 'terbit' => 1,
            'items' => [['nim' => '11324555', 'student_name' => 'Lulus Uji', 'study_program_id' => $this->prodi('D3TI')], ['nim' => '', 'student_name' => '']],
        ])->assertRedirect();

        $h = Sql::one('SELECT * FROM selection_results');
        $this->assertSame($vId, (int) $h->vacancy_id);
        $this->assertSame(1, $this->id('SELECT COUNT(*) FROM selection_result_items WHERE selection_result_id = ?', [$h->id]));

        $this->get('/pengumuman-hasil')->assertOk()->assertSee('Hasil Seleksi Magang Backend');
        $this->get("/pengumuman-hasil/{$h->slug}")->assertOk()->assertSee('Lulus Uji')->assertSee('11324555');
        $this->get("/lowongan/$slug")->assertOk()->assertSee('Hasil seleksi telah diumumkan');
    }

    public function test_mode_sprint_1_hanya_menampilkan_pb01_sampai_pb07(): void
    {
        config(['pdlk.sprint' => 1]);
        [$vId, $slug] = $this->lowongan();
        $prodi = $this->prodi('D3TI');

        // Guest: lowongan (PB-06) dan mitra terbuka; konten Sprint 3 (PB-13 s.d. PB-17) belum ada.
        $this->get('/')->assertOk()->assertSee('Magang Backend')->assertDontSee('Hasil Seleksi');
        $this->get('/lowongan')->assertOk();
        $this->get("/lowongan/$slug")->assertOk();
        $this->get('/mitra')->assertOk();
        foreach (['/berita', '/pengumuman-hasil', '/galeri', '/tentang-pdlk', '/struktur-organisasi', '/jenis-pdlk', '/rekapitulasi-data'] as $url) {
            $this->get($url)->assertNotFound();
        }

        // Staf UPT: PB-04 s.d. PB-07 ada; menu Sprint 2 dan 3 tersembunyi dan halamannya 404.
        $this->sebagai('Staf', ['upt_staff' => null]);
        $this->get('/dashboard')->assertOk()->assertSee('Data Master')->assertSee('Kelola Pelamar')->assertSee('Pengguna &amp; Peran', false)
            ->assertDontSee('Kuesioner')->assertDontSee('Galeri Kegiatan')->assertDontSee('Ekspor Data Pendaftar');
        foreach (['/kelola/lowongan', '/kelola/master/mitra', '/kelola/master/periode', '/kelola/pengguna'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/kelola/pendaftaran')->assertOk()->assertDontSee('Unduh Spreadsheet');
        foreach (['/kelola/kuesioner', '/kelola/jadwal-monev', '/peserta-pdlk', '/peserta-pdlk/tambah', '/rekap-monev',
                  '/kelola/hasil', '/kelola/postingan', '/kelola/galeri', '/kelola/master/kontak', '/kelola/master/struktur-organisasi',
                  '/kelola/pendaftaran/ekspor'] as $url) {
            $this->get($url)->assertNotFound();
        }

        // Koordinator prodi: belum ada menu pemantauan (PB-12, Sprint 2).
        $this->sebagai('Dosen', ['pdlk_coordinator' => $prodi]);
        $this->get('/dashboard')->assertOk()->assertDontSee('Mahasiswa PDLK Prodi');

        // Mahasiswa: mendaftar lalu melihat status pendaftarannya (PB-07).
        $this->cisPalsu('11324009', 'mhs9@students.del.ac.id', 'Mahasiswa Sprint');
        $this->sebagai('Mahasiswa', [], ['email' => 'mhs9@students.del.ac.id']);
        $this->get('/dashboard')->assertOk()->assertSee('Status Pendaftaran')->assertDontSee('Kegiatan Saya');
        $this->get('/progres')->assertNotFound();
        $this->get('/monitoring')->assertNotFound();

        $this->post("/lowongan/$slug/daftar", [
            'nim' => '11324009', 'study_program_id' => $prodi, 'semester' => 5, 'gpa' => '3.50',
            'phone' => '081234567899', 'email' => 'mhs9@students.del.ac.id',
            'dokumen' => UploadedFile::fake()->create('berkas.pdf', 300, 'application/pdf'),
            'persetujuan' => 1,
        ])->assertRedirect('/pendaftaran-saya');

        $this->assertSame('registered', Sql::value('SELECT status FROM applications WHERE nim = ?', ['11324009']));
        $this->get('/pendaftaran-saya')->assertOk()->assertSee('Magang Backend');
        $this->get('/dashboard')->assertOk()->assertSee('Terdaftar')->assertSee('Magang Backend');
    }

    public function test_mode_sprint_2_membuka_peserta_dan_monev_tanpa_konten_sprint_3(): void
    {
        config(['pdlk.sprint' => 2]);
        $this->sebagai('Staf', ['upt_staff' => null]);
        $this->get('/dashboard')->assertOk()->assertSee('Kuesioner')->assertSee('Rekap Hasil Monev')->assertDontSee('Galeri Kegiatan');
        foreach (['/peserta-pdlk', '/peserta-pdlk/tambah', '/kelola/kuesioner', '/kelola/jadwal-monev'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/rekap-monev')->assertOk()->assertDontSee('Unduh CSV');
        foreach (['/kelola/hasil', '/kelola/postingan', '/kelola/galeri', '/kelola/pendaftaran/ekspor', '/berita', '/rekapitulasi-data'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_halaman_pengguna_dengan_jabatan_cis_bertingkat(): void
    {
        $target = Sql::insert('users', [
            'username' => 'dosenjabatan', 'name' => 'Dosen Jabatan', 'cis_role' => 'Dosen',
            'cis_position' => [['struktur_jabatan_id' => 7, 'jabatan' => 'Koordinator PDLK D3TI'], ['jabatan' => 'Dosen']],
        ]);

        $this->sebagai('Staf', ['upt_staff' => null]);
        $this->get("/kelola/pengguna/$target")->assertOk()->assertSee('Koordinator PDLK D3TI, Dosen');
    }

    public function test_mahasiswa_melihat_lowongan_tetap_di_tampilan_dashboard(): void
    {
        config(['pdlk.sprint' => 1]);
        [, $slug] = $this->lowongan();
        $this->sebagai('Mahasiswa', [], ['nim' => '11324010']);

        // Menu "Lowongan PDLK" mengarah ke halaman portal yang memakai layout dashboard.
        $this->get('/dashboard')->assertOk()->assertSee(route('portal.lowongan.index'), false);
        $this->get('/portal/lowongan')->assertOk()->assertSee('Sistem Informasi PDLK')->assertSee('Magang Backend')
            ->assertSee(route('portal.lowongan.show', $slug), false)->assertSee(route('portal.lowongan.show', $slug), false)->assertDontSee('mobile-nav-menu');
        $this->get("/portal/lowongan/$slug")->assertOk()->assertSee('Sistem Informasi PDLK')->assertSee('IPK minimal 3.00')
            ->assertSee('Daftar Sekarang')->assertSee('Semua lowongan');

        // Halaman publik untuk guest tetap memakai tampilan publik.
        session()->flush();
        $this->flushSession();
        $this->get('/lowongan')->assertOk()->assertSee('mobile-nav-menu');
        $this->get('/portal/lowongan')->assertRedirect('/login');
    }

    public function test_validasi_formulir_pendaftaran_pb04(): void
    {
        config(['pdlk.sprint' => 1]);
        [, $slug] = $this->lowongan();
        $prodi = $this->prodi('D3TI');
        $this->cisPalsu('11324011', 'mhs11@students.del.ac.id');
        $this->sebagai('Mahasiswa', [], ['email' => 'mhs11@students.del.ac.id']);

        $this->get("/lowongan/$slug/daftar")->assertOk()
            ->assertSee('KTM, KTP, CV, portofolio, transkrip nilai,', false)->assertSee('surat pengantar');

        $sah = [
            'nim' => '11324011', 'study_program_id' => $prodi, 'semester' => 5, 'gpa' => '3.50',
            'phone' => '081234567811', 'email' => 'mhs11@students.del.ac.id', 'persetujuan' => 1,
        ];
        $pdf = fn () => UploadedFile::fake()->create('berkas.pdf', 300, 'application/pdf');

        // Berkas wajib, harus PDF, maksimal 9 MB
        $this->post("/lowongan/$slug/daftar", $sah)->assertSessionHasErrors('dokumen');
        $this->post("/lowongan/$slug/daftar", $sah + ['dokumen' => UploadedFile::fake()->create('berkas.docx', 100)])->assertSessionHasErrors('dokumen');
        $this->post("/lowongan/$slug/daftar", $sah + ['dokumen' => UploadedFile::fake()->create('besar.pdf', 9217, 'application/pdf')])->assertSessionHasErrors('dokumen');
        // Batas nilai IPK dan semester (Boundary Value Analysis)
        $this->post("/lowongan/$slug/daftar", ['gpa' => '4.01', 'dokumen' => $pdf()] + $sah)->assertSessionHasErrors('gpa');
        $this->post("/lowongan/$slug/daftar", ['semester' => 0, 'dokumen' => $pdf()] + $sah)->assertSessionHasErrors('semester');
        // Pernyataan wajib dicentang
        $this->post("/lowongan/$slug/daftar", array_diff_key($sah, ['persetujuan' => 1]) + ['dokumen' => $pdf()])->assertSessionHasErrors('persetujuan');
        $this->assertSame(0, $this->id('SELECT COUNT(*) FROM applications'));

        // Nilai batas yang sah diterima
        $this->post("/lowongan/$slug/daftar", ['gpa' => '4.00', 'semester' => 14, 'dokumen' => $pdf()] + $sah)->assertRedirect('/pendaftaran-saya');
        $this->assertSame(1, $this->id('SELECT COUNT(*) FROM applications'));
    }

    public function test_berita_lowongan_dan_hasil_seleksi_skema_v3(): void
    {
        Storage::fake('public');
        [$vId, $slug] = $this->lowongan();
        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $this->post('/kelola/postingan', ['title' => 'Berita Satu', 'content' => 'Isi satu', 'terbit' => 1,
            'lampiran' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]])->assertRedirect();
        $nId = $this->id('SELECT id FROM news');
        $this->get("/kelola/postingan/$nId/edit")->assertOk()->assertSee('a.pdf');
        $this->get('/kelola/postingan')->assertOk()->assertSee('Berita Satu');
        $this->get("/kelola/lowongan/$vId/edit")->assertOk()->assertSee('Deskripsi kegiatan');
        $this->put("/kelola/lowongan/$vId", ['title' => 'Magang Backend Ubah', 'content' => 'Desk baru', 'nama_mitra' => 'PT Mitra Uji',
            'activity_type_id' => $this->id("SELECT id FROM activity_types WHERE slug = 'magang'"), 'criteria' => 'K', 'registration_type' => 'internal',
            'period_id' => Sql::insert('periods', ['name' => 'Genap 2026', 'academic_year' => '2025/2026', 'semester' => 'genap', 'start_date' => '2026-02-01', 'end_date' => '2026-06-30']),
            'terbit' => 1, 'cover' => UploadedFile::fake()->image('p.jpg')])->assertRedirect('/kelola/lowongan');
        $this->assertSame('Desk baru', Sql::value('SELECT description FROM vacancies WHERE id = ?', [$vId]));
        $this->assertNotNull(Sql::value('SELECT poster_image FROM vacancies WHERE id = ?', [$vId]));
        $this->post('/kelola/hasil', ['title' => 'Hasil A', 'vacancy_id' => $vId, 'terbit' => 1,
            'lampiran_pdf' => UploadedFile::fake()->create('nama.pdf', 10, 'application/pdf'),
            'items' => [['student_name' => 'Manual', 'nim' => '1']]])->assertRedirect();
        $r = Sql::one('SELECT * FROM selection_results');
        $this->assertNotNull($r->attachment_path);
        $this->post('/kelola/hasil', ['title' => 'Hasil B', 'vacancy_id' => $vId, 'terbit' => 1])->assertSessionHasErrors('vacancy_id');
        $this->get("/kelola/hasil/{$r->id}/edit")->assertOk()->assertSee('Lihat lampiran saat ini');
        $this->get('/kelola/hasil')->assertOk()->assertSee('Magang Backend Ubah');
        $this->get('/berita')->assertOk()->assertSee('Berita Satu')->assertSee('Hasil A');
        $this->get('/berita?kategori=hasil')->assertOk()->assertSee('Hasil A');
        $berita = Sql::one('SELECT slug FROM news');
        $this->get("/berita/{$berita->slug}")->assertOk()->assertSee('Isi satu')->assertSee('a.pdf');
        $this->get("/pengumuman-hasil/{$r->slug}")->assertOk()->assertSee('Manual')->assertSee('Daftar nama (PDF)');
        $this->get('/')->assertOk()->assertSee('Berita Satu');
        $this->get('/dashboard')->assertOk();
        $this->get('/kelola/pendaftaran')->assertOk();
        $this->delete("/kelola/lowongan/$vId")->assertRedirect();
        $this->assertSame('archived', Sql::value('SELECT status FROM vacancies WHERE id = ?', [$vId]));
        $this->get("/lowongan/$slug")->assertNotFound();
    }

    public function test_pendaftar_tidak_lulus_wajib_disertai_alasan(): void
    {
        [$vId] = $this->lowongan();
        $this->sebagai('Mahasiswa', [], ['nim' => '11324021']);
        $mhs = \App\Support\Peran::userId();
        $apId = Sql::insert('applications', [
            'vacancy_id' => $vId, 'user_id' => $mhs, 'nim' => '11324021', 'name' => 'Pendaftar Uji', 'study_program_id' => $this->prodi('D3TI'),
            'semester' => 5, 'gpa' => 3.1, 'phone' => '0812', 'email' => 'p@b', 'document_path' => 'x.pdf', 'document_original_name' => 'x.pdf',
        ]);

        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $this->patch("/kelola/pendaftaran/$apId/status", ['status' => 'failed'])->assertSessionHasErrors('notes');
        $this->patch('/kelola/pendaftaran/status-massal', ['ids' => [$apId], 'status' => 'failed'])->assertSessionHasErrors('notes');
        $this->assertSame('registered', Sql::value('SELECT status FROM applications WHERE id = ?', [$apId]));

        $this->patch("/kelola/pendaftaran/$apId/status", ['status' => 'failed', 'notes' => 'IPK belum memenuhi syarat mitra'])->assertSessionHasNoErrors();
        $this->assertSame('failed', Sql::value('SELECT status FROM applications WHERE id = ?', [$apId]));

        $this->sebagai('Mahasiswa', [], ['nim' => '11324021']);
        $this->get('/pendaftaran-saya')->assertOk()->assertSee('Alasan: IPK belum memenuhi syarat mitra');
        $this->get('/dashboard')->assertOk()->assertSee('IPK belum memenuhi syarat mitra');

        // Bila status diubah lagi selain Tidak Lulus, alasan lama dihapus.
        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $this->get('/kelola/pendaftaran')->assertOk()->assertSee('data-status-alasan', false)->assertSee('Pilih status');
        $this->patch("/kelola/pendaftaran/$apId/status", ['status' => 'processing', 'notes' => 'abaikan'])->assertSessionHasNoErrors();
        $this->assertNull(Sql::value('SELECT notes FROM applications WHERE id = ?', [$apId]));
    }

    public function test_berkas_tidak_hilang_saat_formulir_gagal_validasi(): void
    {
        [, $slug] = $this->lowongan();
        $prodi = $this->prodi('D3TI');
        $this->cisPalsu('11324031', 'mhs31@students.del.ac.id');
        $this->sebagai('Mahasiswa', [], ['email' => 'mhs31@students.del.ac.id']);
        $sah = ['nim' => '11324031', 'study_program_id' => $prodi, 'semester' => 5, 'gpa' => '3.50',
            'phone' => '081234567831', 'email' => 'mhs31@students.del.ac.id', 'persetujuan' => 1];

        // IPK salah, tetapi PDF sudah dipilih
        $this->from("/lowongan/$slug/daftar")->post("/lowongan/$slug/daftar", ['gpa' => '5'] + $sah + [
            'dokumen' => UploadedFile::fake()->createWithContent('berkas-aldo.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
        ])->assertSessionHasErrors('gpa')->assertSessionMissing('errors.dokumen');
        $simpanan = session('unggahan_sementara');
        $this->assertSame('berkas-aldo.pdf', $simpanan['dokumen']['nama']);
        Storage::disk('local')->assertExists($simpanan['dokumen']['path']);

        // Halaman formulir menampilkan berkas yang sudah terunggah
        $this->get("/lowongan/$slug/daftar")->assertOk()->assertSee('berkas-aldo.pdf')->assertSee('_unggahan_lama[dokumen]', false);

        // Kirim ulang tanpa memilih PDF lagi: berhasil memakai berkas sebelumnya
        $this->post("/lowongan/$slug/daftar", $sah + ['_unggahan_lama' => ['dokumen' => 1]])
            ->assertSessionHasNoErrors()->assertRedirect('/pendaftaran-saya');
        $ap = Sql::one("SELECT * FROM applications WHERE nim = '11324031'");
        $this->assertSame('berkas-aldo.pdf', $ap->document_original_name);
        Storage::disk('local')->assertExists($ap->document_path);
        Storage::disk('local')->assertMissing($simpanan['dokumen']['path']);
        $this->assertNull(session('unggahan_sementara'));

        // Berkas yang justru salah (bukan PDF) tidak dipertahankan
        [, $slug2] = $this->lowongan([], ['title' => 'Magang Lain']);
        $this->from("/lowongan/$slug2/daftar")->post("/lowongan/$slug2/daftar", $sah + [
            'dokumen' => UploadedFile::fake()->create('salah.docx', 50),
        ])->assertSessionHasErrors('dokumen');
        $this->assertNull(session('unggahan_sementara'));
    }

    public function test_teks_berformat_dibersihkan_dan_tampil_rapi(): void
    {
        config(['pdlk.sprint' => 3]);
        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $jenis = $this->id("SELECT id FROM activity_types WHERE slug = 'magang'");
        $periode = Sql::insert('periods', ['name' => 'Genap 2026', 'academic_year' => '2025/2026', 'semester' => 'genap', 'start_date' => '2026-02-01', 'end_date' => '2026-06-30']);

        // Editor kosong dianggap belum diisi
        $this->post('/kelola/lowongan', [
            'title' => 'Magang Kosong', 'content' => '<p>&nbsp;</p>', 'criteria' => '<p></p>',
            'nama_mitra' => 'PT Format', 'activity_type_id' => $jenis, 'registration_type' => 'internal', 'period_id' => $periode,
        ])->assertSessionHasErrors(['content', 'criteria']);

        // Periode wajib dipilih
        $this->post('/kelola/lowongan', [
            'title' => 'Magang Tanpa Periode', 'content' => 'Isi', 'criteria' => 'Isi',
            'nama_mitra' => 'PT Format', 'activity_type_id' => $jenis, 'registration_type' => 'internal',
        ])->assertSessionHasErrors(['period_id' => 'Periode wajib dipilih.']);

        $this->post('/kelola/lowongan', [
            'title' => 'Magang Format',
            'content' => '<p><strong>Tebal</strong> dan <em>miring</em><script>alert(1)</script>'
                . '<a href="javascript:alert(1)" onclick="x()">jahat</a> <a href="https://del.ac.id">IT Del</a></p>'
                . '<div style="color:red"><span>dibuka</span></div><iframe src="https://x.test"></iframe>',
            'criteria' => '<ul><li>IPK minimal <strong>3.00</strong></li><li>Semester 5 ke atas</li></ul>',
            'nama_mitra' => 'PT Format', 'activity_type_id' => $jenis, 'registration_type' => 'internal', 'period_id' => $periode, 'terbit' => 1,
        ])->assertRedirect('/kelola/lowongan');

        $v = Sql::one("SELECT * FROM vacancies WHERE title = 'Magang Format'");
        $this->assertStringContainsString('<strong>Tebal</strong>', $v->description);
        $this->assertStringContainsString('<a href="https://del.ac.id" target="_blank" rel="noopener noreferrer">IT Del</a>', $v->description);
        foreach (['<script', 'alert(1)', 'onclick', 'javascript:', '<iframe', 'style=', '<div', '<span'] as $bahaya) {
            $this->assertStringNotContainsString($bahaya, $v->description);
        }
        $this->assertStringContainsString('dibuka', $v->description);

        // Halaman publik: format tampil, kriteria menjadi dua poin
        $this->get("/lowongan/{$v->slug}")->assertOk()
            ->assertSee('<strong>Tebal</strong>', false)
            ->assertSee('IPK minimal <strong>3.00</strong>', false)
            ->assertSee('Semester 5 ke atas')
            ->assertDontSee('&lt;strong&gt;', false);

        // Teks lama (polos, per baris) tetap tampil per paragraf / poin
        [, $slug] = $this->lowongan(['description' => "Baris satu\nBaris <dua>", 'criteria' => "- IPK 3.00\n- Semester 5"]);
        $this->get("/lowongan/$slug")->assertOk()->assertSee('<p>Baris satu</p>', false)->assertSee('Baris &lt;dua&gt;', false)
            ->assertSee('IPK 3.00')->assertDontSee('- IPK 3.00');

        // Ringkasan di daftar memakai teks tanpa tag
        $this->assertSame('Tebal dan miring', \Illuminate\Support\Str::limit(\App\Support\TeksKaya::polos('<p><strong>Tebal</strong> dan <em>miring</em></p>'), 100));
        $this->get('/kelola/lowongan/' . $v->id . '/edit')->assertOk()->assertSee('data-editor', false);
    }

    public function test_nomor_hp_pendaftaran_memakai_awalan_62(): void
    {
        $this->assertSame('81234567890', \App\Http\Controllers\Mahasiswa\PendaftaranController::nomorTanpaAwalan('0812-3456-7890'));
        $this->assertSame('81234567890', \App\Http\Controllers\Mahasiswa\PendaftaranController::nomorTanpaAwalan('+62 812 3456 7890'));
        $this->assertSame('81234567890', \App\Http\Controllers\Mahasiswa\PendaftaranController::nomorTanpaAwalan('81234567890'));

        [, $slug] = $this->lowongan();
        $prodi = $this->prodi('D3TI');
        $this->cisPalsu('11324012', 'mhs12@students.del.ac.id');
        $this->sebagai('Mahasiswa', [], ['email' => 'mhs12@students.del.ac.id']);
        $this->get("/lowongan/$slug/daftar")->assertOk()->assertSee('+62');

        $data = ['nim' => '11324012', 'study_program_id' => $prodi, 'semester' => 5, 'gpa' => '3.50',
            'email' => 'mhs12@students.del.ac.id', 'persetujuan' => 1];
        $pdf = fn () => UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf');

        $this->post("/lowongan/$slug/daftar", $data + ['phone' => '12345', 'dokumen' => $pdf()])->assertSessionHasErrors('phone');
        $this->post("/lowongan/$slug/daftar", $data + ['phone' => '812 3456 7891', 'dokumen' => $pdf()])->assertRedirect('/pendaftaran-saya');
        $this->assertSame('+6281234567891', Sql::value('SELECT phone FROM applications WHERE nim = ?', ['11324012']));
    }

        public function test_cari_nama_mahasiswa_dibatasi_prodi_koordinator(): void
    {
        $ti = $this->prodi('D3TI');
        $cis = Mockery::mock(CisService::class);
        $cis->shouldReceive('cariMahasiswa')->andReturn([
            ['nim' => '11324001', 'nama' => 'Aldo Steven', 'user_name' => 'if324001', 'email' => 'a@x', 'prodi' => 'DIII Teknologi Informasi'],
            ['nim' => '11424002', 'nama' => 'Aldo Lain', 'user_name' => 'tk424002', 'email' => 'b@x', 'prodi' => 'DIII Teknologi Komputer'],
        ]);
        $this->app->instance(CisService::class, $cis);
        Sql::insert('pdlk_participants', ['nim' => '11324001', 'name' => 'Aldo Steven', 'study_program_id' => $ti, 'source' => 'manual']);

        // Koordinator PDLK D3TI hanya mendapat mahasiswa D3TI
        $this->sebagai('Dosen', ['pdlk_coordinator' => $ti]);
        $this->get('/peserta-pdlk/tambah')->assertOk()->assertSee('data-cari', false);
        $this->getJson('/peserta-pdlk/cari-mahasiswa?q=aldo')->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.nim', '11324001')
            ->assertJsonPath('0.prodi_id', $ti)
            ->assertJsonPath('0.sudah_aktif', true);

        // Staf UPT mendapat semua prodi; Kaprodi tidak boleh memakai pencarian
        $this->sebagai('Pegawai', ['upt_staff' => null]);
        $this->getJson('/peserta-pdlk/cari-mahasiswa?q=aldo')->assertOk()->assertJsonCount(2);
        $this->sebagai('Dosen', ['program_head' => $ti]);
        $this->getJson('/peserta-pdlk/cari-mahasiswa?q=aldo')->assertForbidden();
    }

        public function test_login_memberi_tahu_kolom_yang_salah(): void
    {
        $cis = Mockery::mock(CisService::class);
        $cis->shouldReceive('login')->andReturnUsing(fn ($u, $p) => $u === 'if324032' && $p === 'benar'
            ? ['result' => true, 'token' => 't', 'user' => ['user_id' => 9, 'username' => 'if324032', 'email' => 'if324032@students.del.ac.id', 'role' => 'Mahasiswa']]
            : ['result' => false, 'error' => 'Akun user tidak valid!']);
        $cis->shouldReceive('usernameTerdaftar')->andReturnUsing(fn ($u) => match ($u) { 'if324032' => true, 'cisgangguan' => null, default => false });
        $this->app->instance(CisService::class, $cis);
        $json = ['Accept' => 'application/json'];

        // Kata sandi salah -> kolom password
        $this->post('/login', ['username' => 'if324032', 'password' => 'salah'], $json)->assertStatus(422)
            ->assertExactJson(['kolom' => 'password', 'pesan' => 'Kata sandi salah. Periksa kembali kata sandi CIS Anda.']);
        // Username salah -> kolom username
        $this->post('/login', ['username' => 'if999999', 'password' => 'apa'], $json)->assertStatus(422)
            ->assertJsonPath('kolom', 'username')
            ->assertJsonPath('pesan', 'Username "if999999" tidak terdaftar di CIS. Periksa kembali username Anda.');
        // CIS tidak bisa diperiksa -> pesan dari CIS, kata sandi dikosongkan
        $this->post('/login', ['username' => 'cisgangguan', 'password' => 'apa'], $json)->assertStatus(422)
            ->assertExactJson(['kolom' => 'password', 'pesan' => 'Akun user tidak valid!']);
        // Isian kosong -> validasi biasa
        $this->post('/login', ['username' => 'if324032'], $json)->assertStatus(422)->assertJsonValidationErrors('password');

        // Tanpa JavaScript: username salah tidak dikembalikan, kata sandi salah tetap menyimpan username
        $this->from('/login')->post('/login', ['username' => 'if999999', 'password' => 'apa'])
            ->assertRedirect('/login')->assertSessionHasErrors('username')->assertSessionMissing('_old_input');
        $this->from('/login')->post('/login', ['username' => 'if324032', 'password' => 'salah'])
            ->assertRedirect('/login')->assertSessionHasErrors('password')->assertSessionHasInput('username', 'if324032');

        // Berhasil -> JSON berisi alamat tujuan
        $this->post('/login', ['username' => 'if324032', 'password' => 'benar'], $json)->assertOk()
            ->assertJsonPath('redirect', url('/dashboard'));
        $this->assertTrue(session()->has('cis_user'));
    }

        public function test_teks_prodi_dari_cis_dikenali(): void
    {
        $this->assertSame($this->prodi('D4TRPL'), \App\Support\Prodi::dariTeksCis('D IV Sarjana Terapan Teknologi Rekayasa Perangkat Lunak'));
        $this->assertSame($this->prodi('D3TI'), \App\Support\Prodi::dariTeksCis('DIII Teknologi Informasi'));
        $this->assertSame($this->prodi('D3TK'), \App\Support\Prodi::dariTeksCis('DIII Teknologi Komputer'));
        $this->assertSame($this->prodi('S1IF'), \App\Support\Prodi::dariTeksCis('S1 Informatika'));
        $this->assertNull(\App\Support\Prodi::dariTeksCis('DIII Manajemen Informatika'));
    }
        public function test_pesan_notifikasi_tidak_tampil_ganda(): void
    {
        [, $slug] = $this->lowongan();
        $this->sebagai('Mahasiswa', [], ['nim' => '11324010']);

        // Layout mahasiswa dan halamannya sama-sama memanggil partials.flash; pesan harus tetap tampil sekali.
        foreach (['/portal/lowongan', "/portal/lowongan/$slug", '/pendaftaran-saya'] as $url) {
            $html = $this->withSession(['success' => 'PESAN-UJI-SUKSES', 'warning' => 'PESAN-UJI-PERINGATAN'])
                ->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'PESAN-UJI-SUKSES'), "Pesan sukses ganda di $url");
            $this->assertSame(1, substr_count($html, 'PESAN-UJI-PERINGATAN'), "Pesan peringatan ganda di $url");
        }
    }

        public function test_dosen_tanpa_email_dari_cis_tidak_tertukar(): void
    {
        \Illuminate\Support\Facades\Cache::put('cis_api_token', 't', 60);
        config(['sdi.cis_api_url' => 'https://cis.test/api']);
        $dosen = [
            ['user_id' => 901, 'nama' => 'Monalisa Pasaribu, SS., M.Ed (TESOL)', 'prodi' => 'DIII Teknologi Informasi', 'email' => '-'],
            ['user_id' => 902, 'nama' => 'Oppir Hutapea, S.Tr.Kom., M.Kom', 'prodi' => 'Sarjana Terapan Teknologi Rekayasa Perangkat Lunak', 'email' => '-'],
        ];
        \Illuminate\Support\Facades\Http::fake(function ($request) use ($dosen) {
            $url = urldecode($request->url());
            $cocok = array_values(array_filter($dosen, fn ($d) => str_contains($url, 'nama=' . strtok($d['nama'], ' '))));

            return \Illuminate\Support\Facades\Http::response(['result' => 'Ok', 'data' => ['dosen' => $cocok, 'pegawai' => []]]);
        });
        $this->sebagai('Dosen', ['upt_staff' => null]);

        // Email CIS "-" bukan alamat email: kedua dosen harus menjadi dua pengguna berbeda
        $this->post('/kelola/pengguna/dari-cis', ['jenis' => 'dosen', 'kata' => 'Monalisa', 'id' => '901'])
            ->assertSessionHas('success');
        $this->post('/kelola/pengguna/dari-cis', ['jenis' => 'dosen', 'kata' => 'Oppir', 'id' => '902'])
            ->assertSessionHas('success');

        $oppir = Sql::one('SELECT * FROM users WHERE cis_user_id = 902');
        $this->assertSame('Oppir Hutapea, S.Tr.Kom., M.Kom', $oppir->name);
        $this->assertNull($oppir->email);
        $this->assertNull(Sql::one('SELECT email FROM users WHERE cis_user_id = 901')->email);

        // Menambahkan Oppir lagi membuka data Oppir sendiri, bukan pengguna lain
        $this->post('/kelola/pengguna/dari-cis', ['jenis' => 'dosen', 'kata' => 'Oppir', 'id' => '902'])
            ->assertRedirect(route('kelola.pengguna.edit', $oppir->id))->assertSessionHas('warning');

        $this->assertSame('budi@del.ac.id', email_cis('budi@gmail.com; Budi@Del.ac.id'));
        $this->assertNull(email_cis('-'));
        $this->assertNull(email_cis(''));
    }

    public function test_berkas_persyaratan_satu_pdf_per_persyaratan(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $staf = $this->sebagai('Staf', ['upt_staff' => null]);
        $periode = Sql::insert('periods', ['name' => 'Genap 2026', 'academic_year' => '2025/2026', 'semester' => 'genap', 'start_date' => '2026-02-01', 'end_date' => '2026-06-30']);
        $form = [
            'title' => 'Magang Berkas', 'content' => 'Deskripsi', 'criteria' => 'Kriteria', 'nama_mitra' => 'PT Berkas',
            'activity_type_id' => $this->id("SELECT id FROM activity_types WHERE slug = 'magang'"),
            'registration_type' => 'internal', 'period_id' => $periode, 'terbit' => 1,
        ];

        // Formulir lowongan baru langsung berisi 6 persyaratan awal, belum ada yang wajib
        $this->get('/kelola/lowongan/create')->assertOk()->assertSee('Berkas Persyaratan')
            ->assertSee('KTM (Kartu Tanda Mahasiswa)')->assertSee('Surat pengantar');

        // Staf menentukan persyaratan dan mana yang wajib
        $this->post('/kelola/lowongan', $form + ['berkas_syarat' => [
            ['nama' => 'KTM', 'wajib' => '1'], ['nama' => 'CV', 'wajib' => '1'],
            ['nama' => 'Portofolio', 'wajib' => '0'], ['nama' => '', 'wajib' => '1'],
        ]])->assertRedirect('/kelola/lowongan');
        $vId = $this->id("SELECT id FROM vacancies WHERE title = 'Magang Berkas'");
        $slug = Sql::value('SELECT slug FROM vacancies WHERE id = ?', [$vId]);
        $syarat = Sql::all('SELECT * FROM vacancy_documents WHERE vacancy_id = ? AND is_active ORDER BY display_order', [$vId]);
        $this->assertSame(['KTM', 'CV', 'Portofolio'], $syarat->pluck('name')->all());
        $this->assertSame([1, 1, 0], $syarat->map(fn ($b) => (int) $b->is_required)->all());
        $this->assertSame($staf, (int) $syarat[0]->created_by);
        [$ktm, $cv, $porto] = $syarat->pluck('id')->all();

        // Ubah: CV jadi tidak wajib, Portofolio dihapus, Transkrip ditambah (id lama tetap)
        $this->put("/kelola/lowongan/$vId", $form + ['berkas_syarat' => [
            ['id' => $ktm, 'nama' => 'KTM', 'wajib' => '1'], ['id' => $cv, 'nama' => 'CV', 'wajib' => '0'],
            ['nama' => 'Transkrip nilai', 'wajib' => '1'],
        ]])->assertRedirect('/kelola/lowongan');
        $syarat = Sql::all('SELECT * FROM vacancy_documents WHERE vacancy_id = ? AND is_active ORDER BY display_order', [$vId]);
        $this->assertSame(['KTM', 'CV', 'Transkrip nilai'], $syarat->pluck('name')->all());
        $this->assertSame([$ktm, $cv], $syarat->take(2)->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame(0, (int) $syarat[1]->is_required);
        $this->assertSame(0, (int) Sql::value('SELECT is_active FROM vacancy_documents WHERE id = ?', [$porto]));
        $transkrip = (int) $syarat[2]->id;

        // Halaman lowongan menampilkan daftar persyaratan beserta keterangan wajib
        $this->get("/lowongan/$slug")->assertOk()->assertSee('Transkrip nilai')->assertSee('Tidak wajib')->assertDontSee('Portofolio');

        // Mahasiswa melihat satu kolom PDF per persyaratan
        $prodi = $this->prodi('D3TI');
        $this->cisPalsu('11324021', 'mhs21@students.del.ac.id');
        $mhs = $this->sebagai('Mahasiswa', [], ['email' => 'mhs21@students.del.ac.id']);
        $this->get("/lowongan/$slug/daftar")->assertOk()
            ->assertSee("name=\"berkas[$ktm]\"", false)->assertSee("name=\"berkas[$cv]\"", false)
            ->assertSee("name=\"berkas[$transkrip]\"", false)->assertDontSee('name="dokumen"', false);

        $sah = ['nim' => '11324021', 'study_program_id' => $prodi, 'semester' => 5, 'gpa' => '3.50',
            'phone' => '81234567821', 'email' => 'mhs21@students.del.ac.id', 'persetujuan' => 1];
        $pdf = fn ($nama, $kb = 200) => \Illuminate\Http\UploadedFile::fake()->create($nama, $kb, 'application/pdf');

        // Berkas wajib kosong, bukan PDF, dan lebih dari 2 MB ditolak
        $this->post("/lowongan/$slug/daftar", $sah + ['berkas' => [$cv => $pdf('cv.pdf')]])
            ->assertSessionHasErrors(["berkas.$ktm" => 'Berkas KTM wajib diunggah.', "berkas.$transkrip"]);
        $this->post("/lowongan/$slug/daftar", $sah + ['berkas' => [
            $ktm => \Illuminate\Http\UploadedFile::fake()->create('ktm.docx', 100), $transkrip => $pdf('t.pdf', 2049),
        ]])->assertSessionHasErrors(["berkas.$ktm" => 'Berkas KTM harus berupa file PDF.', "berkas.$transkrip" => 'Ukuran berkas Transkrip nilai maksimal 2 MB.']);
        $this->assertSame(0, $this->id('SELECT COUNT(*) FROM applications WHERE vacancy_id = ?', [$vId]));

        // Berkas tidak wajib (CV) boleh kosong
        $this->post("/lowongan/$slug/daftar", $sah + ['berkas' => [$ktm => $pdf('ktm.pdf'), $transkrip => $pdf('transkrip.pdf', 2048)]])
            ->assertRedirect('/pendaftaran-saya');
        $ap = Sql::one('SELECT * FROM applications WHERE vacancy_id = ?', [$vId]);
        $this->assertNull($ap->document_path);
        $berkas = Sql::all('SELECT * FROM application_documents WHERE application_id = ? ORDER BY id', [$ap->id]);
        $this->assertSame(['KTM', 'Transkrip nilai'], $berkas->pluck('document_name')->all());
        $this->assertSame([$ktm, $transkrip], $berkas->pluck('vacancy_document_id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame($mhs, (int) $berkas[0]->created_by);
        foreach ($berkas as $b) {
            \Illuminate\Support\Facades\Storage::disk('local')->assertExists($b->file_path);
        }

        // Pemilik dapat mengunduh berkasnya; mahasiswa lain tidak
        $this->get('/pendaftaran-saya')->assertOk()->assertSee('Transkrip nilai');
        $this->get("/pendaftaran-saya/{$ap->id}/berkas/{$berkas[0]->id}")->assertOk()->assertDownload('ktm.pdf');
        $this->sebagai('Mahasiswa', [], ['nim' => '11324099']);
        $this->get("/pendaftaran-saya/{$ap->id}/berkas/{$berkas[0]->id}")->assertForbidden();

        // Staf melihat dan mengunduh tiap berkas; berkas dari pendaftaran lain tidak bisa ditukar
        $this->sebagai('Staf', ['upt_staff' => null]);
        $this->get('/kelola/pendaftaran')->assertOk()->assertSee('Transkrip nilai')
            ->assertSee(route('kelola.pendaftaran.berkas', [$ap->id, $berkas[1]->id]), false);
        $this->get("/kelola/pendaftaran/{$ap->id}/berkas/{$berkas[1]->id}")->assertOk()->assertDownload('11324021-transkrip.pdf');
        $this->get("/kelola/pendaftaran/" . ($ap->id + 1) . "/berkas/{$berkas[1]->id}")->assertNotFound();
    }
}
