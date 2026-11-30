<?php

namespace App\Support;

/** Potongan query SQL yang dipakai di beberapa halaman. */
class Query
{
    /**
     * Lowongan: vacancies + partners + activity_types + periods.
     * description dan poster_image diberi alias content dan cover_image agar
     * tampilan memakai nama kolom yang sama dengan berita.
     */
    public const LOWONGAN = "
        SELECT v.id, v.partner_id, v.activity_type_id, v.period_id,
               v.position, v.location, v.quota, v.criteria, v.registration_type, v.external_url,
               v.registration_start_date, v.registration_deadline, v.is_closed, v.created_at,
               v.title, v.slug, v.description, v.description AS content, v.poster_image,
               v.poster_image AS cover_image, NULL AS summary, v.status, v.published_at,
               p.name AS partner_name, t.name AS activity_name, t.slug AS activity_slug,
               pr.name AS period_name
        FROM vacancies v
        JOIN partners p ON p.id = v.partner_id
        JOIN activity_types t ON t.id = v.activity_type_id
        LEFT JOIN periods pr ON pr.id = v.period_id";

    /** Syarat lowongan tampil di halaman publik (NOW() = jam saat ini, zona +07:00). */
    public const LOWONGAN_TERBIT = "
        v.is_active = true AND v.status = 'published'
        AND (v.published_at IS NULL OR v.published_at <= NOW())";

    /**
     * Gabungan berita (news) dan pengumuman hasil seleksi (selection_results)
     * untuk halaman Pengumuman, dibedakan dengan kolom type ('news' / 'result').
     * Pakai sebagai: FROM " . Query::PENGUMUMAN . " a
     */
    public const PENGUMUMAN = "(
        SELECT n.id, 'news' AS type, n.title, n.slug, n.summary, n.content, n.cover_image,
               n.status, n.published_at, n.created_at, n.is_active, NULL AS vacancy_id,
               (SELECT COUNT(*) FROM news_attachments x WHERE x.news_id = n.id AND x.is_active = true) AS jumlah_lampiran,
               (SELECT x.file_name FROM news_attachments x WHERE x.news_id = n.id AND x.is_active = true ORDER BY x.id LIMIT 1) AS nama_lampiran
        FROM news n
        UNION ALL
        SELECT r.id, 'result', r.title, r.slug, NULL, r.content, NULL,
               r.status, r.published_at, r.created_at, r.is_active, r.vacancy_id,
               CASE WHEN r.attachment_path IS NULL THEN 0 ELSE 1 END, NULL
        FROM selection_results r
    )";

    /** Syarat berita / hasil seleksi tampil di halaman publik (dipakai dengan alias a). */
    public const BERITA_TERBIT = "
        a.is_active = true AND a.type = 'news' AND a.status = 'published'
        AND (a.published_at IS NULL OR a.published_at <= NOW())";

    /** Peserta PDLK + prodi + jenis kegiatan + mitra + periode. */
    public const PESERTA = "
        SELECT pp.*, sp.code AS prodi_code, sp.level AS prodi_level, sp.name AS prodi_name,
               t.name AS activity_name, p.name AS partner_name, pr.name AS period_name
        FROM pdlk_participants pp
        LEFT JOIN study_programs sp ON sp.id = pp.study_program_id
        LEFT JOIN activity_types t ON t.id = pp.activity_type_id
        LEFT JOIN partners p ON p.id = pp.partner_id
        LEFT JOIN periods pr ON pr.id = pp.period_id";

    /** Pendaftaran + lowongan + prodi. */
    public const PENDAFTARAN = "
        SELECT ap.*, v.title AS vacancy_title, v.slug AS vacancy_slug, p.name AS partner_name,
               t.name AS activity_name, sp.code AS prodi_code, sp.level AS prodi_level, sp.name AS prodi_name
        FROM applications ap
        JOIN vacancies v ON v.id = ap.vacancy_id
        JOIN partners p ON p.id = v.partner_id
        JOIN activity_types t ON t.id = v.activity_type_id
        LEFT JOIN study_programs sp ON sp.id = ap.study_program_id";

    public static function opsi(string $table, string $label = 'name', string $order = 'name'): \Illuminate\Support\Collection
    {
        return Sql::all("SELECT id, $label AS label FROM $table WHERE is_active = true ORDER BY $order");
    }

    public static function opsiProdi(?array $hanyaId = null): \Illuminate\Support\Collection
    {
        $where = $hanyaId !== null ? ' AND id IN (' . (implode(',', array_map('intval', $hanyaId)) ?: '0') . ')' : '';

        return Sql::all("SELECT id, level || ' ' || name AS label FROM study_programs WHERE is_active = true$where ORDER BY level, name");
    }

    /** Cari mitra berdasarkan nama; buat baru bila belum ada. Mengembalikan id. */
    public static function mitraDariNama(string $nama): int
    {
        $nama = trim(preg_replace('/\s+/', ' ', $nama));
        $id = Sql::value('SELECT id FROM partners WHERE LOWER(name) = LOWER(?)', [$nama]);

        return $id ? (int) $id : Sql::insert('partners', ['name' => $nama]);
    }

    /** Slug unik pada tabel news, vacancies, atau selection_results. */
    public static function slugUnik(string $judul, string $tabel): string
    {
        abort_unless(in_array($tabel, ['news', 'vacancies', 'selection_results'], true), 500);
        $dasar = \Illuminate\Support\Str::slug($judul) ?: 'pengumuman';
        $slug = $dasar;
        $i = 2;

        while (Sql::value("SELECT EXISTS (SELECT 1 FROM $tabel WHERE slug = ?)", [$slug])) {
            $slug = $dasar . '-' . $i++;
        }

        return $slug;
    }
}
