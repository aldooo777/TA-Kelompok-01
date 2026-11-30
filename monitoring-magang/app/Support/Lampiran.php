<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Lampiran berita (news_attachments). */
class Lampiran
{
    public const RULES = [
        'lampiran' => ['nullable', 'array', 'max:10'],
        'lampiran.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png', 'max:10240'],
        'hapus_lampiran' => ['nullable', 'array'],
    ];

    public static function simpan(Request $request, int $newsId): void
    {
        foreach ($request->file('lampiran', []) as $file) {
            Sql::insert('news_attachments', [
                'news_id' => $newsId,
                'file_path' => $file->store("lampiran/berita-$newsId", 'public'),
                'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'file_size' => $file->getSize(),
            ]);
        }

        foreach ((array) $request->input('hapus_lampiran', []) as $id) {
            $l = Sql::one('SELECT * FROM news_attachments WHERE id = ? AND news_id = ?', [$id, $newsId]);
            if ($l) {
                Storage::disk('public')->delete($l->file_path);
                Sql::delete('news_attachments', $l->id);
            }
        }
    }

    public static function daftar(int $newsId): \Illuminate\Support\Collection
    {
        return Sql::all('SELECT * FROM news_attachments WHERE news_id = ? AND is_active = true ORDER BY id', [$newsId]);
    }
}
