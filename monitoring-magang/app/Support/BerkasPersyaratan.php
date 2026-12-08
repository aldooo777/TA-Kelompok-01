<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Berkas persyaratan pendaftaran: daftar persyaratan per lowongan (vacancy_documents)
 * dan berkas PDF yang diunggah pendaftar untuk tiap persyaratan (application_documents).
 *
 * Lowongan lama yang belum memiliki persyaratan tetap memakai 1 file PDF gabungan
 * (applications.document_path).
 */
class BerkasPersyaratan
{
    /** Batas ukuran satu berkas (KB). Total satu kiriman tetap dibatasi 9 MB di browser. */
    public const MAKS_KB = 2048;

    /** Persyaratan awal saat staf membuat lowongan baru; staf menentukan mana yang wajib. */
    public const AWAL = [
        'KTM (Kartu Tanda Mahasiswa)',
        'KTP',
        'Curriculum Vitae (CV)',
        'Portofolio',
        'Transkrip nilai',
        'Surat pengantar',
    ];

    /** Persyaratan aktif sebuah lowongan, urut tampil. */
    public static function persyaratan(int $vacancyId): Collection
    {
        return Sql::all(
            'SELECT id, name, is_required FROM vacancy_documents
             WHERE vacancy_id = ? AND is_active = true ORDER BY display_order, id',
            [$vacancyId]
        );
    }

    /**
     * Simpan daftar persyaratan dari formulir lowongan.
     * Baris lama diperbarui (id tetap, berkas pendaftar tetap terhubung), baris baru ditambah,
     * baris yang dihapus dinonaktifkan agar berkas pendaftar lama tetap utuh.
     *
     * @param array<int, array{id?: mixed, nama?: mixed, wajib?: mixed}> $rows
     */
    public static function simpanPersyaratan(int $vacancyId, array $rows): void
    {
        $dipakai = [];
        $urutan = 0;

        foreach ($rows as $row) {
            $nama = trim((string) ($row['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }

            $data = [
                'name' => mb_substr($nama, 0, 150),
                'is_required' => filter_var($row['wajib'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'display_order' => ++$urutan,
                'is_active' => true,
            ];

            $id = (int) ($row['id'] ?? 0);
            $ada = $id && Sql::value('SELECT id FROM vacancy_documents WHERE id = ? AND vacancy_id = ?', [$id, $vacancyId]);

            if ($ada) {
                Sql::update('vacancy_documents', $id, $data);
                $dipakai[] = $id;
            } else {
                $dipakai[] = Sql::insert('vacancy_documents', $data + ['vacancy_id' => $vacancyId]);
            }
        }

        $sisa = 'UPDATE vacancy_documents SET is_active = false, updated_at = CURRENT_TIMESTAMP WHERE vacancy_id = ? AND is_active = true';
        $bind = [$vacancyId];
        if ($dipakai) {
            $sisa .= ' AND id NOT IN (' . implode(',', array_fill(0, count($dipakai), '?')) . ')';
            $bind = array_merge($bind, $dipakai);
        }
        DB::update($sisa, $bind);
    }

    /**
     * Berkas yang diunggah, dikelompokkan per pendaftaran.
     *
     * @param iterable<int> $applicationIds
     * @return Collection<int, Collection> application_id => daftar berkas
     */
    public static function milikPendaftar(iterable $applicationIds): Collection
    {
        $ids = collect($applicationIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Sql::all(
            'SELECT d.id, d.application_id, d.document_name, d.original_name, d.file_size
             FROM application_documents d
             LEFT JOIN vacancy_documents vd ON vd.id = d.vacancy_document_id
             WHERE d.is_active = true AND d.application_id IN (' . $ids->map(fn () => '?')->implode(',') . ')
             ORDER BY d.application_id, vd.display_order, d.id',
            $ids->all()
        )->groupBy('application_id');
    }
}
