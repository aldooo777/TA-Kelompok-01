<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Berkas yang sudah dipilih tidak hilang saat formulir gagal validasi.
 *
 * Browser selalu mengosongkan input file setelah halaman dimuat ulang. Karena itu,
 * setiap berkas yang diunggah disimpan sementara di storage/app/sementara. Bila
 * formulir kembali dengan pesan error, tampilan menampilkan nama berkas tersebut
 * dan mengirim penanda _unggahan_lama[kunci]. Pada pengiriman berikutnya berkas
 * dipasang kembali ke request seolah-olah diunggah lagi, sehingga controller dan
 * aturan validasi tidak perlu diubah. Setelah formulir berhasil disimpan, berkas
 * sementara dihapus.
 */
class SimpanUnggahanSementara
{
    private const DISK = 'local';
    private const FOLDER = 'sementara';
    private const SESI = 'unggahan_sementara';

    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true) || ! $request->hasSession()) {
            return $next($request);
        }

        $sesi = $request->session();
        $simpanan = $sesi->get(self::SESI, []);

        // 1. Pasang kembali berkas lama yang tetap dipakai (tidak memilih berkas baru).
        $berkas = Arr::dot($request->files->all());
        foreach (array_keys((array) $request->input('_unggahan_lama', [])) as $kunci) {
            $kunci = (string) $kunci;
            if (isset($berkas[$kunci]) || ! isset($simpanan[$kunci])) {
                continue;
            }
            $d = $simpanan[$kunci];
            if (Storage::disk(self::DISK)->exists($d['path'])) {
                $berkas[$kunci] = new \Illuminate\Http\UploadedFile(Storage::disk(self::DISK)->path($d['path']), $d['nama'], $d['mime'], null, true);   
            }
        }
        $susun = [];
        foreach ($berkas as $kunci => $file) {
            if ($file instanceof UploadedFile) {
                Arr::set($susun, $kunci, $file);
            }
        }
        $request->files->replace($susun);

        // 2. Simpan salinan sementara semua berkas pada request ini.
        $baru = [];
        foreach (Arr::dot($susun) as $kunci => $file) {
            if (! $file->isValid()) {
                continue;
            }
            if (isset($simpanan[$kunci]) && Storage::disk(self::DISK)->path($simpanan[$kunci]['path']) === $file->getPathname()) {
                $baru[$kunci] = $simpanan[$kunci]; // berkas lama yang dipasang kembali
                continue;
            }
            $path = self::FOLDER . '/' . uniqid('', true);
            Storage::disk(self::DISK)->put($path, file_get_contents($file->getPathname()));
            $baru[$kunci] = [
                'path' => $path,
                'nama' => mb_substr($file->getClientOriginalName(), 0, 200),
                'mime' => $file->getClientMimeType(),
                'ukuran' => $file->getSize(),
            ];
        }

        $response = $next($request);

        // 3. Gagal validasi: simpan berkas yang tidak bermasalah untuk percobaan berikutnya.
        //    Berhasil: hapus semua berkas sementara.
        $errors = $sesi->get('errors');
        $hapus = $simpanan + $baru;
        $pertahankan = [];
        if ($errors) {
            $bag = $errors->getBag('default');
            foreach ($baru as $kunci => $d) {
                $induk = explode('.', $kunci)[0];
                if (! $bag->has($kunci) && ! $bag->has($induk) && ! $bag->has($induk . '.*')) {
                    $pertahankan[$kunci] = $d;
                }
            }
        }
        foreach ($hapus as $kunci => $d) {
            if (! isset($pertahankan[$kunci]) || $pertahankan[$kunci]['path'] !== $d['path']) {
                Storage::disk(self::DISK)->delete($d['path']);
            }
        }
        $pertahankan ? $sesi->put(self::SESI, $pertahankan) : $sesi->forget(self::SESI);

        $this->bersihkanYangLama();

        return $response;
    }

    /** Berkas sementara yang ditinggalkan lebih dari sehari dihapus. */
    private function bersihkanYangLama(): void
    {
        if (random_int(1, 20) !== 1) {
            return;
        }
        $disk = Storage::disk(self::DISK);
        foreach ($disk->files(self::FOLDER) as $f) {
            if ($disk->lastModified($f) < now()->subDay()->getTimestamp()) {
                $disk->delete($f);
            }
        }
    }
}
