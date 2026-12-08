<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PublikController;
use App\Support\BerkasPersyaratan;
use App\Support\NimMahasiswa;
use App\Support\Peran;
use App\Support\Query;
use App\Support\Sql;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Pendaftaran lowongan oleh mahasiswa (applications), query SQL langsung. */
class PendaftaranController extends Controller
{
    public function index()
    {
        $user = Peran::user();
        $pendaftaran = Sql::all(
            Query::PENDAFTARAN . ' WHERE ap.user_id = ? OR (? IS NOT NULL AND ap.nim = ?) ORDER BY ap.created_at DESC',
            [$user?->id ?? 0, $user?->nim, $user?->nim]
        );

        return view('mahasiswa.pendaftaran.index', [
            'pendaftaran' => $pendaftaran,
            'berkas' => BerkasPersyaratan::milikPendaftar($pendaftaran->pluck('id')),
        ]);
    }

    public function create(string $slug, NimMahasiswa $nimMahasiswa)
    {
        $lowongan = PublikController::cariLowongan($slug);

        if ($redirect = $this->tolakJikaTidakBisa($lowongan)) {
            return $redirect;
        }

        $user = Peran::user();
        $nim = $nimMahasiswa->sesiIni();

        if ($this->sudahMendaftar($lowongan->id, $user?->id, $nim)) {
            return redirect($this->halamanSetelahDaftar())
                ->with('warning', 'Anda sudah mendaftar pada lowongan ini.');
        }

        $user = Peran::user();
        $cis = session('cis_user', []);

        return view('mahasiswa.pendaftaran.create', [
            'lowongan' => $lowongan,
            'fields' => $this->fields($lowongan->id),
            'syarat' => BerkasPersyaratan::persyaratan($lowongan->id),
            'prodiList' => Query::opsiProdi(),
            'awal' => [
                'nim' => $nim,
                'nama' => $cis['nama'] ?? $user?->name,
                'email' => $cis['email'] ?? $user?->email,
                'study_program_id' => $user?->study_program_id,
            ],
        ]);
    }

    public function store(Request $request, string $slug, NimMahasiswa $nimMahasiswa)
    {
        $lowongan = PublikController::cariLowongan($slug);

        if ($redirect = $this->tolakJikaTidakBisa($lowongan)) {
            return $redirect;
        }

        // Nomor HP ditulis setelah awalan +62. Bila tetap diketik 08…, 62… atau +62…, awalannya dibuang.
        $request->merge([
            'phone' => self::nomorTanpaAwalan($request->input('phone')),
            'gpa' => str_replace(',', '.', trim((string) $request->input('gpa'))), // 3,45 -> 3.45
        ]);


        // Lowongan dengan daftar persyaratan: 1 PDF per persyaratan. Lowongan lama: 1 PDF gabungan.
        $syarat = BerkasPersyaratan::persyaratan($lowongan->id);
        $aturanBerkas = $syarat->isEmpty()
            ? ['dokumen' => ['required', 'file', 'mimes:pdf', 'max:9216']]
            : $syarat->mapWithKeys(fn ($b) => ["berkas.{$b->id}" => [
                $b->is_required ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:' . BerkasPersyaratan::MAKS_KB,
            ]])->all();
        $pesanBerkas = [];
        foreach ($syarat as $b) {
            $pesanBerkas["berkas.{$b->id}.required"] = "Berkas {$b->name} wajib diunggah.";
            $pesanBerkas["berkas.{$b->id}.mimes"] = "Berkas {$b->name} harus berupa file PDF.";
            $pesanBerkas["berkas.{$b->id}.max"] = "Ukuran berkas {$b->name} maksimal 2 MB.";
            $pesanBerkas["berkas.{$b->id}.uploaded"] = "Berkas {$b->name} gagal diunggah. Pastikan ukurannya maksimal 2 MB.";
        }

        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'study_program_id' => ['required', 'exists:study_programs,id'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'gpa' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:4'],
            'phone' => ['required', 'string', 'regex:/^8[0-9]{7,12}$/'],
            'email' => ['required', 'email', 'max:150'],
            'berkas' => ['nullable', 'array'],
            'tambahan' => ['nullable', 'array'],
            'tambahan.*' => ['nullable', 'string', 'max:2000'],
            'persetujuan' => ['accepted'],
        ] + $aturanBerkas, $pesanBerkas + [
            'phone.regex' => 'Nomor HP tidak valid. Tulis setelah +62 tanpa angka 0, contoh: 81234567890.',
            'dokumen.mimes' => 'Dokumen harus berupa satu file PDF.',
            'dokumen.max' => 'Ukuran dokumen maksimal 9 MB.',
            'persetujuan.accepted' => 'Centang pernyataan bahwa data yang diisi sudah benar.',
            'gpa.max' => 'IPK maksimal 4.00.',
            'gpa.decimal' => 'IPK ditulis dengan paling banyak dua angka di belakang titik, contoh: 3.45.',
        ]);

        // NIM harus milik akun yang sedang login (dicek ke CIS).
        $cek = $nimMahasiswa->verifikasi(trim($data['nim']));

        if (!$cek['ok']) {
            return back()->withErrors(['nim' => $cek['pesan']])->withInput();
        }

        $mhs = $cek['mahasiswa'];
        $user = Peran::user();

        if ($this->sudahMendaftar($lowongan->id, $user?->id, (string) $mhs['nim'])) {
            return redirect($this->halamanSetelahDaftar())->with('warning', 'Anda sudah mendaftar pada lowongan ini.');
        }

        // Simpan sebagai label => jawaban agar tetap terbaca walau isian tambahan diubah.
        $jawaban = [];
        foreach ($this->fields($lowongan->id) as $field) {
            $nilai = trim((string) ($data['tambahan'][$field->id] ?? ''));
            if ($nilai !== '') {
                $jawaban[$field->label] = $nilai;
            }
        }

        $file = $syarat->isEmpty() ? $request->file('dokumen') : null;

        Sql::transaction(function () use ($request, $lowongan, $user, $mhs, $data, $jawaban, $file, $syarat) {
            $appId = Sql::insert('applications', [
                'vacancy_id' => $lowongan->id,
                'user_id' => $user?->id,
                'nim' => (string) $mhs['nim'],
                'name' => $mhs['nama'] ?? (session('cis_user')['nama'] ?? $user?->name),
                'study_program_id' => $data['study_program_id'],
                'semester' => $data['semester'],
                'gpa' => $data['gpa'],
                'phone' => '+62' . $data['phone'],
                'email' => $data['email'],
                'document_path' => $file?->store("pendaftaran/{$lowongan->id}", 'local'),
                'document_original_name' => $file ? mb_substr($file->getClientOriginalName(), 0, 255) : null,
                'additional_answers' => $jawaban ?: null,
                'status' => 'registered',
            ]);

            // Satu baris application_documents untuk setiap berkas persyaratan yang diunggah.
            foreach ($syarat as $b) {
                $berkas = $request->file("berkas.{$b->id}");
                if (! $berkas) {
                    continue;
                }
                Sql::insert('application_documents', [
                    'application_id' => $appId,
                    'vacancy_document_id' => $b->id,
                    'document_name' => $b->name,
                    'file_path' => $berkas->store("pendaftaran/{$lowongan->id}/{$appId}", 'local'),
                    'original_name' => mb_substr($berkas->getClientOriginalName(), 0, 255),
                    'file_size' => $berkas->getSize(),
                ]);
            }
        });

        if ($user && !$user->study_program_id) {
            Sql::update('users', $user->id, ['study_program_id' => $data['study_program_id']]);
        }

        return redirect($this->halamanSetelahDaftar())
            ->with('success', 'Pendaftaran berhasil dikirim. Status awal: Terdaftar.');
    }

    /** "0812-3456 7890", "62812…" atau "+62812…" menjadi "81234567890". */
    public static function nomorTanpaAwalan(?string $nomor): string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);

        if (str_starts_with($angka, '62')) {
            $angka = substr($angka, 2);
        } elseif (str_starts_with($angka, '0')) {
            $angka = substr($angka, 1);
        }

        return $angka;
    }

    /** Setelah mendaftar, mahasiswa diarahkan ke halaman status pendaftaran (PB-07, Sprint 1). */
    private function halamanSetelahDaftar(): string
    {
        return route('mahasiswa.pendaftaran.index');
    }

    public function dokumen(int $id)
    {
        $user = Peran::user();
        $ap = Sql::oneOrFail('SELECT * FROM applications WHERE id = ?', [$id]);

        abort_unless((int) $ap->user_id === (int) $user?->id || ($user?->nim && $ap->nim === $user->nim), 403);

        return Storage::disk('local')->download($ap->document_path, $ap->document_original_name);
    }

    /** Unduh satu berkas persyaratan milik pendaftaran sendiri. */
    public function berkas(int $id, int $berkasId)
    {
        $user = Peran::user();
        $ap = Sql::oneOrFail('SELECT * FROM applications WHERE id = ?', [$id]);

        abort_unless((int) $ap->user_id === (int) $user?->id || ($user?->nim && $ap->nim === $user->nim), 403);

        $d = Sql::oneOrFail('SELECT * FROM application_documents WHERE id = ? AND application_id = ? AND is_active = true', [$berkasId, $ap->id]);

        return Storage::disk('local')->download($d->file_path, $d->original_name);
    }

    private function fields(int $vacancyId): \Illuminate\Support\Collection
    {
        return Sql::all('SELECT * FROM vacancy_additional_fields WHERE vacancy_id = ? AND is_active = true ORDER BY display_order', [$vacancyId]);
    }

    private function tolakJikaTidakBisa(object $lowongan)
    {
        if ($lowongan->registration_type === 'external') {
            return redirect()->away($lowongan->external_url);
        }

        if (!lowongan_dibuka($lowongan)) {
            return redirect()->route('portal.lowongan.show', $lowongan->slug)->with('warning', 'Pendaftaran untuk lowongan ini sudah ditutup.');
        }

        return null;
    }

    private function sudahMendaftar(int $vacancyId, ?int $userId, ?string $nim): bool
    {
        return (bool) Sql::value(
            'SELECT EXISTS (SELECT 1 FROM applications WHERE vacancy_id = ? AND (user_id = ? OR nim = ?))',
            [$vacancyId, $userId ?? 0, $nim ?? '']
        );
    }
}
