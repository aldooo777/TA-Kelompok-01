<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Support\Query;
use App\Support\Sql;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Pengumuman hasil seleksi: selection_results (satu lowongan satu pengumuman)
 * + daftar mahasiswa yang lulus (selection_result_items).
 */
class HasilController extends Controller
{
    public function index()
    {
        return view('kelola.hasil.index', [
            'hasil' => Sql::paginate(
                "SELECT r.*, v.title AS lowongan_title,
                        (SELECT COUNT(*) FROM selection_result_items i WHERE i.selection_result_id = r.id AND i.is_active) AS jumlah
                 FROM selection_results r
                 LEFT JOIN vacancies v ON v.id = r.vacancy_id
                 WHERE r.is_active
                 ORDER BY r.created_at DESC", [], 15
            ),
        ]);
    }

    public function create(Request $request)
    {
        $sumber = $request->query('lowongan') ? $this->lowonganAsal((int) $request->query('lowongan')) : null;

        return view('kelola.hasil.form', [
            'hasil' => null,
            'items' => $sumber ? $this->lulusDariPendaftaran($sumber->id) : collect(),
            'sumber' => $sumber,
        ] + $this->opsi());
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $id = Sql::transaction(function () use ($request, $data) {
            $id = Sql::insert('selection_results', $data['hasil'] + [
                'slug' => Query::slugUnik($data['hasil']['title'], 'selection_results'),
                'published_at' => $data['hasil']['status'] === 'published' ? now() : null,
                'attachment_path' => $request->hasFile('lampiran_pdf') ? $request->file('lampiran_pdf')->store('hasil-seleksi', 'public') : null,
            ]);
            $this->simpanItem($id, $data['items']);

            return $id;
        });

        return redirect()->route('kelola.hasil.edit', $id)->with('success', 'Pengumuman hasil disimpan.');
    }

    public function edit(int $id)
    {
        $hasil = $this->cari($id);

        return view('kelola.hasil.form', [
            'hasil' => $hasil,
            'items' => Sql::all('SELECT * FROM selection_result_items WHERE selection_result_id = ? AND is_active ORDER BY display_order, id', [$id]),
            'sumber' => $hasil->vacancy_id ? Sql::one('SELECT id, title FROM vacancies WHERE id = ?', [$hasil->vacancy_id]) : null,
        ] + $this->opsi());
    }

    public function update(Request $request, int $id)
    {
        $hasil = $this->cari($id);
        $data = $this->validasi($request, $id);

        if ($data['hasil']['status'] === 'published' && !$hasil->published_at) {
            $data['hasil']['published_at'] = now();
        }

        // Lampiran PDF: ganti bila ada file baru, hapus bila dicentang.
        if ($request->hasFile('lampiran_pdf') || $request->boolean('hapus_lampiran_pdf')) {
            if ($hasil->attachment_path) {
                Storage::disk('public')->delete($hasil->attachment_path);
            }
            $data['hasil']['attachment_path'] = $request->hasFile('lampiran_pdf')
                ? $request->file('lampiran_pdf')->store('hasil-seleksi', 'public')
                : null;
        }

        Sql::transaction(function () use ($data, $id) {
            Sql::update('selection_results', $id, $data['hasil']);
            DB::delete('DELETE FROM selection_result_items WHERE selection_result_id = ?', [$id]);
            $this->simpanItem($id, $data['items']);
        });

        return back()->with('success', 'Pengumuman hasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->cari($id);
        Sql::update('selection_results', $id, ['status' => 'archived', 'is_active' => false]);

        return redirect()->route('kelola.hasil.index')->with('success', 'Pengumuman hasil dihapus dari daftar.');
    }

    private function cari(int $id): object
    {
        return Sql::oneOrFail('SELECT * FROM selection_results WHERE id = ? AND is_active = true', [$id]);
    }

    private function lowonganAsal(int $vacancyId): object
    {
        return Sql::oneOrFail('SELECT id, title, registration_type FROM vacancies WHERE id = ?', [$vacancyId]);
    }

    /** Untuk lowongan internal: isi otomatis dari pendaftar berstatus Lulus. */
    private function lulusDariPendaftaran(int $vacancyId): \Illuminate\Support\Collection
    {
        return Sql::all(
            "SELECT ap.id AS application_id, ap.name AS student_name, ap.nim, ap.study_program_id
             FROM applications ap
             WHERE ap.vacancy_id = ? AND ap.status = 'passed' AND ap.is_active
             ORDER BY ap.name", [$vacancyId]
        );
    }

    private function opsi(): array
    {
        return [
            'lowonganList' => Sql::all(
                "SELECT v.id, v.title || CASE v.registration_type WHEN 'external' THEN ' (eksternal)' ELSE '' END AS label
                 FROM vacancies v
                 WHERE v.is_active ORDER BY v.created_at DESC"
            ),
            'prodiList' => Query::opsiProdi(),
        ];
    }

    private function validasi(Request $request, ?int $id = null): array
    {
        \App\Support\TeksKaya::rapikanRequest($request, ['content']);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['nullable', 'string', 'max:20000'],
            'vacancy_id' => ['nullable', 'exists:vacancies,id', Rule::unique('selection_results', 'vacancy_id')->ignore($id)],
            'lampiran_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'items' => ['nullable', 'array', 'max:500'],
            'items.*.application_id' => ['nullable', 'exists:applications,id'],
            'items.*.nim' => ['nullable', 'string', 'max:30'],
            'items.*.student_name' => ['nullable', 'string', 'max:150'],
            'items.*.study_program_id' => ['nullable', 'exists:study_programs,id'],
        ], [
            'vacancy_id.unique' => 'Lowongan ini sudah memiliki pengumuman hasil. Ubah pengumuman yang sudah ada.',
            'lampiran_pdf.mimes' => 'Lampiran harus berupa file PDF.',
        ]);

        return [
            'hasil' => [
                'title' => $data['title'],
                'content' => $data['content'] ?? '',
                'vacancy_id' => $data['vacancy_id'] ?? null,
                'status' => $request->boolean('terbit') ? 'published' : 'draft',
            ],
            'items' => collect($data['items'] ?? [])->filter(fn ($i) => trim((string) ($i['student_name'] ?? '')) !== '')->values()->all(),
        ];
    }

    private function simpanItem(int $hasilId, array $items): void
    {
        foreach ($items as $n => $i) {
            Sql::insert('selection_result_items', [
                'selection_result_id' => $hasilId,
                'application_id' => ($i['application_id'] ?? null) ?: null,
                'student_name' => trim($i['student_name']),
                'nim' => trim((string) ($i['nim'] ?? '')),
                'study_program_id' => $i['study_program_id'] ?? null,
                'display_order' => $n + 1,
            ]);
        }
    }
}
