<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Support\Sql;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pengelolaan dokumen Pedoman PDLK oleh Staf UPT (tabel guidelines).
 */
class PedomanController extends Controller
{
    public function index()
    {
        $pedoman = Sql::paginate(
            'SELECT * FROM guidelines
             ORDER BY display_order IS NULL, display_order ASC, document_year DESC, id DESC',
            [],
            15
        );

        return view('kelola.pedoman.index', compact('pedoman'));
    }

    public function create()
    {
        return view('kelola.pedoman.form', ['pedoman' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        Sql::insert('guidelines', $data);

        return redirect()->route('kelola.pedoman.index')->with('success', 'Pedoman PDLK berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        return view('kelola.pedoman.form', [
            'pedoman' => $this->cari($id),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $pedoman = $this->cari($id);
        $data = $this->validasi($request, $pedoman);

        Sql::update('guidelines', $id, $data);

        return redirect()->route('kelola.pedoman.index')->with('success', 'Pedoman PDLK berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $g = $this->cari($id);
        $aktifBaru = ! (bool) $g->is_active;

        Sql::update('guidelines', $id, ['is_active' => $aktifBaru]);

        return redirect()->route('kelola.pedoman.index')
            ->with('success', $aktifBaru ? 'Pedoman ditampilkan di halaman publik.' : 'Pedoman disembunyikan dari halaman publik.');
    }

    public function destroy(int $id)
    {
        $g = $this->cari($id);

        if ($g->file_path) {
            Storage::disk('public')->delete($g->file_path);
        }

        DB::table('guidelines')->where('id', $id)->delete();

        return redirect()->route('kelola.pedoman.index')->with('success', 'Pedoman berhasil dihapus.');
    }

    private function cari(int $id): object
    {
        return Sql::oneOrFail('SELECT * FROM guidelines WHERE id = ?', [$id]);
    }

    private function validasi(Request $request, ?object $pedoman = null): array
    {
        \App\Support\TeksKaya::rapikanRequest($request, ['description']);

        $fileRule = $pedoman ? ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'] : ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'];

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'document_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'file' => $fileRule,
        ], [
            'title.required' => 'Judul pedoman wajib diisi.',
            'file.required' => 'File pedoman wajib diunggah.',
            'file.mimes' => 'File harus berformat PDF, DOC, atau DOCX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $hasil = [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'document_year' => $data['document_year'] ?? null,
            'display_order' => $data['display_order'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('file')) {
            if ($pedoman?->file_path) {
                Storage::disk('public')->delete($pedoman->file_path);
            }
            $file = $request->file('file');
            $hasil['file_path'] = $file->store('pedoman', 'public');
            $hasil['file_name'] = $file->getClientOriginalName();
            $hasil['file_size'] = $file->getSize();
        }

        return $hasil;
    }
}
