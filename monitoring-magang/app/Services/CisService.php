<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CisService
{
    /**
     * Login ke CIS API.
     */
    public function login(string $username, string $password): array
    {
        $response = Http::asForm()
            ->post(config('sdi.cis_api_url') . '/jwt-api/do-auth', [
                'username' => $username,
                'password' => $password,
            ]);

        $response->throw();

        return $response->json();
    }

    /**
     * Mengambil JWT CIS.
     *
     * Token disimpan sementara di cache
     * agar tidak login ulang pada setiap request.
     */
    public function getToken(): string
    {
        return Cache::remember('cis_api_token', now()->addMinutes(30), function () {
            $login = $this->login(
                config('sdi.cis_api_username'),
                config('sdi.cis_api_password')
            );

            if (empty($login['token'])) {
                throw new \RuntimeException('Token CIS tidak ditemukan pada response login.');
            }

            return $login['token'];
        });
    }

    /**
     * Mengambil data mahasiswa berdasarkan NIM.
     */
    public function getStudentByNim(string $nim, string $token): array
    {
        $response = Http::withToken($token)
            ->acceptJson()
            ->get(config('sdi.cis_api_url') . '/library-api/get-student-by-nim', [
                'nim' => $nim,
            ]);

        return [
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }

    public function findStudentByNim(string $nim): ?array
    {
        $response = $this->getStudentByNim($nim, $this->getToken());
        $student = $response['body']['data'] ?? null;

        if ($response['status'] !== 200) {
            return null;
        }

        if (! is_array($student) || empty($student['nim'])) {
            return null;
        }

        if ((string) $student['nim'] !== (string) $nim) {
            return null;
        }

        return $student;
    }

    /**
     * Apakah username terdaftar di CIS (mahasiswa, dosen, atau pegawai)?
     * true = ada, false = tidak ada, null = tidak dapat diperiksa (mis. CIS gangguan).
     * Dipakai setelah login gagal untuk memberi tahu kolom mana yang salah.
     */
    public function usernameTerdaftar(string $username): ?bool
    {
        $u = mb_strtolower(trim($username));

        try {
            // Endpoint dosen tidak mendukung pencarian username; dosen juga tercatat sebagai pegawai.
            foreach ([['/library-api/mahasiswa', 'data.mahasiswa'], ['/library-api/pegawai', 'data.pegawai']] as [$path, $kunci]) {
                foreach ($this->ambilDaftar($path, ['username' => $username], $kunci) as $d) {
                    if (mb_strtolower((string) ($d['user_name'] ?? $d['username'] ?? '')) === $u) {
                        return true;
                    }
                }
            }

            return false;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Mencari dosen di CIS berdasarkan nama lengkap atau username.
     * Endpoint dosen hanya dapat mencari berdasarkan nama, sehingga username dicari lewat
     * endpoint pegawai, lalu data dosennya diambil berdasarkan nama dan user_id.
     */
    public function cariDosen(string $kata): array
    {
        $kata = trim($kata);
        $hasil = collect($this->ambilDaftar('/library-api/dosen', ['nama' => $kata], 'data.dosen'))
            ->filter(fn ($d) => $this->cocok($d, $kata));

        if (! str_contains($kata, ' ')) {
            foreach ($this->ambilDaftar('/library-api/pegawai', ['username' => $kata], 'data.pegawai') as $p) {
                if (mb_strtolower((string) ($p['user_name'] ?? '')) !== mb_strtolower($kata) || empty($p['nama'])) {
                    continue;
                }
                $namaDepan = strtok((string) $p['nama'], ' ,');
                $hasil = $hasil->merge(
                    collect($this->ambilDaftar('/library-api/dosen', ['nama' => $namaDepan], 'data.dosen'))
                        ->filter(fn ($d) => (string) ($d['user_id'] ?? '') === (string) ($p['user_id'] ?? ''))
                        ->map(fn ($d) => $d + ['user_name' => $p['user_name']])
                );
            }
        }

        return $hasil->unique('user_id')->take(20)->values()->all();
    }

    /**
     * Mencari mahasiswa di CIS berdasarkan NIM, username (mis. if324032), atau nama lengkap.
     */
    public function cariMahasiswa(string $kata): array
    {
        $kata = trim($kata);

        // NIM: hanya angka
        if (ctype_digit($kata)) {
            $mhs = $this->findStudentByNim($kata);

            return $mhs ? [$this->rapikanMahasiswa($mhs)] : [];
        }

        // Username (huruf diikuti angka) atau nama lengkap
        $param = preg_match('/^[a-z]+\d+$/i', $kata) ? 'username' : 'nama';
        $daftar = $this->ambilDaftar('/library-api/mahasiswa', [$param => $kata], 'data.mahasiswa');

        return collect($daftar)
            ->map(fn ($m) => $this->rapikanMahasiswa($m))
            ->filter(fn ($m) => $this->cocok($m, $kata))
            ->take(20)->values()->all();
    }

    /** Ambil daftar dari CIS; satu objek dijadikan array. */
    private function ambilDaftar(string $path, array $query, string $kunci): array
    {
        $response = Http::withToken($this->getToken())
            ->acceptJson()
            ->timeout(15)
            ->get(config('sdi.cis_api_url') . $path, $query);

        if (! $response->successful()) {
            return [];
        }

        $data = $response->json($kunci) ?? [];

        return isset($data['nama']) ? [$data] : (array) $data;
    }

    /** Saring ulang di aplikasi, jaga-jaga parameter diabaikan CIS. */
    private function cocok(array $d, string $kata): bool
    {
        $k = mb_strtolower($kata);
        $nama = mb_strtolower((string) ($d['nama'] ?? ''));

        if (mb_strtolower((string) ($d['user_name'] ?? '')) === $k || (string) ($d['nim'] ?? '') === $kata) {
            return true;
        }

        // Semua kata yang diketik harus ada di nama (urutan bebas)
        foreach (preg_split('/\s+/', $k) as $kataNama) {
            if (! str_contains($nama, $kataNama)) {
                return false;
            }
        }

        return true;
    }

    /** Samakan nama field mahasiswa dari endpoint CIS yang berbeda. */
    private function rapikanMahasiswa(array $m): array
    {
        return [
            'nim' => (string) ($m['nim'] ?? ''),
            'nama' => (string) ($m['nama'] ?? ''),
            'user_name' => (string) ($m['user_name'] ?? $m['username'] ?? ''),
            'email' => $m['email'] ?? null,
            'prodi' => $m['prodi'] ?? $m['prodi_name'] ?? null,
        ];
    }
}
