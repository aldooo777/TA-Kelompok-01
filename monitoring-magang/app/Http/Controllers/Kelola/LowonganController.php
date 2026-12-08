<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Support\BerkasPersyaratan;
use App\Support\Label;
use App\Support\Query;
use App\Support\Sql;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Lowongan PDLK oleh Staf UPT, query SQL langsung:
 * vacancies + vacancy_additional_fields + vacancy_documents.
 */
class LowonganController extends Controller
{
    public function index()
    {
        $lowongan = Sql::paginate(
            "SELECT x.*,
                    (SELECT COUNT(*) FROM applications ap WHERE ap.vacancy_id = x.id AND ap.is_active) AS jumlah_pendaftar,
                    (SELECT COUNT(*) FROM applications ap WHERE ap.vacancy_id = x.id AND ap.is_active AND ap.status = 'registered') AS jumlah_baru
             FROM (" . Query::LOWONGAN . " WHERE v.is_active = true) AS x
             ORDER BY x.created_at DESC",
            [], 15
        );

        return view('kelola.lowongan.index', compact('lowongan'));
    }

    public function create()
    {
        return view('kelola.lowongan.form', $this->dataForm(null));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        Sql::transaction(function () use ($request, $data) {
            $vId = Sql::insert('vacancies', $data + [
                'slug' => Query::slugUnik($data['title'], 'vacancies'),
                'published_at' => $data['status'] === 'published' ? now() : null,
            ]);
            $this->simpanFieldTambahan($vId, $request->input('field_tambahan', []));
            BerkasPersyaratan::simpanPersyaratan($vId, $request->input('berkas_syarat', []));
        });

        return redirect()->route('kelola.lowongan.index')->with('success', 'Lowongan berhasil disimpan.');
    }

    public function edit(int $id)
    {
        return view('kelola.lowongan.form', $this->dataForm($this->cari($id)));
    }

    public function update(Request $request, int $id)
    {
        $lowongan = $this->cari($id);
        $data = $this->validasi($request, $lowongan);

        if ($data['status'] === 'published' && !$lowongan->published_at) {
            $data['published_at'] = now();
        }

        Sql::transaction(function () use ($request, $data, $lowongan) {
            Sql::update('vacancies', $lowongan->id, $data);
            $this->simpanFieldTambahan($lowongan->id, $request->input('field_tambahan', []));
            BerkasPersyaratan::simpanPersyaratan($lowongan->id, $request->input('berkas_syarat', []));
        });

        return redirect()->route('kelola.lowongan.index')->with('success', 'Lowongan berhasil diperbarui.');
    }

    /** Diarsipkan agar data pendaftar tetap utuh. */
    public function destroy(int $id)
    {
        $lowongan = $this->cari($id);

        Sql::update('vacancies', $lowongan->id, ['status' => 'archived', 'is_active' => false, 'is_closed' => true]);

        return back()->with('success', 'Lowongan diarsipkan dan tidak tampil lagi di halaman publik.');
    }

    private function cari(int $id): object
    {
        return Sql::oneOrFail(Query::LOWONGAN . ' WHERE v.id = ?', [$id]);
    }

    private function dataForm(?object $lowongan): array
    {
        return [
            'lowongan' => $lowongan,
            'fields' => $lowongan
                ? Sql::all('SELECT label, field_type FROM vacancy_additional_fields WHERE vacancy_id = ? AND is_active = true ORDER BY display_order', [$lowongan->id])
                : collect(),
            // Lowongan baru langsung berisi persyaratan awal; staf menentukan mana yang wajib.
            'berkasSyarat' => $lowongan
                ? BerkasPersyaratan::persyaratan($lowongan->id)
                    ->map(fn ($b) => ['id' => $b->id, 'nama' => $b->name, 'wajib' => (bool) $b->is_required])->all()
                : collect(BerkasPersyaratan::AWAL)->map(fn ($n) => ['id' => null, 'nama' => $n, 'wajib' => false])->all(),
            'jenisKegiatan' => Query::opsi('activity_types', 'name', 'display_order, name'),
            'periodeList' => Query::opsi('periods', 'name', 'start_date DESC'),
            'mitraList' => Sql::all('SELECT name FROM partners WHERE is_active = true ORDER BY name')->pluck('name'),
        ];
    }

    /** @return array kolom tabel vacancies */
    private function validasi(Request $request, ?object $lowongan = null): array
    {
        \App\Support\TeksKaya::rapikanRequest($request, ['content', 'criteria']);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:20000'],
            'nama_mitra' => ['required', 'string', 'max:200'],
            'activity_type_id' => ['required', 'exists:activity_types,id'],
            'period_id' => ['required', 'exists:periods,id'],
            'position' => ['nullable', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
            'criteria' => ['required', 'string', 'max:20000'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'registration_type' => ['required', Rule::in(array_keys(Label::REGISTRATION_TYPE))],
            'external_url' => ['nullable', 'required_if:registration_type,external', 'url', 'max:255'],
            'registration_start_date' => ['nullable', 'date'],
            'registration_deadline' => ['nullable', 'date', 'after_or_equal:registration_start_date'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'field_tambahan' => ['nullable', 'array', 'max:10'],
            'field_tambahan.*.label' => ['nullable', 'string', 'max:150'],
            'field_tambahan.*.field_type' => ['nullable', Rule::in(array_keys(Label::FIELD_TYPE))],
            'berkas_syarat' => ['nullable', 'array', 'max:15'],
            'berkas_syarat.*.id' => ['nullable', 'integer'],
            'berkas_syarat.*.nama' => ['nullable', 'string', 'max:150'],
            'berkas_syarat.*.wajib' => ['nullable', 'boolean'],
        ], [
            'berkas_syarat.max' => 'Berkas persyaratan paling banyak 15.',
            'registration_deadline.after_or_equal' => 'Batas pendaftaran tidak boleh sebelum tanggal buka.',
            'nama_mitra.required' => 'Nama mitra wajib diisi.',
            'period_id.required' => 'Periode wajib dipilih.',
            'external_url.required_if' => 'Tautan pendaftaran mitra wajib diisi untuk pendaftaran eksternal.',
        ]);

        $eksternal = $data['registration_type'] === 'external';

        $hasil = [
            'title' => $data['title'],
            'description' => $data['content'],
            'status' => $request->boolean('terbit') ? 'published' : 'draft',
            'partner_id' => Query::mitraDariNama($data['nama_mitra']),
            'activity_type_id' => $data['activity_type_id'],
            'period_id' => $data['period_id'] ?? null,
            'position' => $data['position'] ?? null,
            'location' => $data['location'] ?? null,
            'criteria' => $data['criteria'],
            'quota' => $data['quota'] ?? null,
            'registration_type' => $data['registration_type'],
            'external_url' => $eksternal ? $data['external_url'] : null,
            'registration_start_date' => $data['registration_start_date'] ?? null,
            'registration_deadline' => $data['registration_deadline'] ?? null,
            'is_closed' => $request->boolean('is_closed'),
        ];

        $poster = $lowongan?->poster_image;
        if ($request->hasFile('cover')) {
            if ($poster) {
                Storage::disk('public')->delete($poster);
            }
            $hasil['poster_image'] = $request->file('cover')->store('lowongan', 'public');
        } elseif ($request->boolean('hapus_cover') && $poster) {
            Storage::disk('public')->delete($poster);
            $hasil['poster_image'] = null;
        }

        return $hasil;
    }

    /** Ganti daftar isian tambahan (selalu tidak wajib). Jawaban lama tetap aman (disimpan label => jawaban). */
    private function simpanFieldTambahan(int $vacancyId, array $rows): void
    {
        DB::delete('DELETE FROM vacancy_additional_fields WHERE vacancy_id = ?', [$vacancyId]);

        $urutan = 0;
        foreach ($rows as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            Sql::insert('vacancy_additional_fields', [
                'vacancy_id' => $vacancyId,
                'label' => $label,
                'field_type' => $row['field_type'] ?? 'text',
                'is_required' => false,
                'display_order' => ++$urutan,
            ]);
        }
    }
}
