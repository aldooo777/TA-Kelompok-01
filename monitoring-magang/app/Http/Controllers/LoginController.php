<?php

namespace App\Http\Controllers;

use App\Services\CisService;
use App\Support\Peran;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function login(Request $request, CisService $cisService)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        try {
            /*
            |--------------------------------------------------------------------------
            | Login melalui API CIS (cis.del.ac.id)
            | Berlaku untuk semua akun: mahasiswa, dosen, dan staf.
            |--------------------------------------------------------------------------
            */
            $response = $cisService->login(
                $request->username,
                $request->password
            );

            if (!($response['result'] ?? false)) {
                // CIS hanya menjawab "Akun user tidak valid!", jadi periksa sendiri apakah username-nya ada.
                return match ($cisService->usernameTerdaftar($request->username)) {
                    true => $this->gagal($request, 'password', 'Kata sandi salah. Periksa kembali kata sandi CIS Anda.'),
                    false => $this->gagal($request, 'username', 'Username "' . $request->username . '" tidak terdaftar di CIS. Periksa kembali username Anda.'),
                    null => $this->gagal($request, 'password', trim((string) ($response['error'] ?? '')) ?: 'Username atau kata sandi salah.'),
                };
            }

            $user = $response['user'];

            session([
                'cis_user' => $user,
                'cis_token' => $response['token'],
            ]);

            $tujuan = $this->selesaiLogin($request, $user);

            return $request->expectsJson() ? response()->json(['redirect' => $tujuan->getTargetUrl()]) : $tujuan;

        } catch (ConnectionException $e) {
            // Server CIS tidak terjangkau (biasanya hanya dapat diakses dari jaringan kampus).
            report($e);

            return $this->gagal($request, null, 'Server CIS (' . (parse_url((string) config('sdi.cis_api_url'), PHP_URL_HOST) ?: 'CIS')
                . ') tidak dapat dihubungi dari jaringan ini. Gunakan jaringan kampus IT Del atau VPN, lalu coba lagi.');
        } catch (\Throwable $e) {
            report($e);

            return $this->gagal($request, null, 'Login ke CIS gagal. Silakan coba lagi.');
        }
    }

    /**
     * Login gagal. $kolom = isian yang salah ('username' / 'password'), null bila bukan salah isian.
     * Form login mengirim lewat JavaScript (JSON) sehingga isian yang benar tetap ada di layar;
     * tanpa JavaScript, halaman dimuat ulang seperti biasa.
     */
    private function gagal(Request $request, ?string $kolom, string $pesan)
    {
        if ($request->expectsJson()) {
            return response()->json(['kolom' => $kolom, 'pesan' => $pesan], 422);
        }

        $kembali = back()->withErrors([$kolom ?? 'username' => $pesan]);

        // Username yang salah tidak ditampilkan lagi; selain itu username tetap terisi.
        return $kolom === 'username' ? $kembali : $kembali->withInput($request->only('username'));
    }

    /**
     * Simpan identitas ke tabel users, hitung peran PDLK, lalu arahkan
     * ke halaman yang tadinya ingin dibuka (misalnya form pendaftaran).
     */
    private function selesaiLogin(Request $request, array $user)
    {
        $request->session()->regenerate();

        Peran::masuk(Peran::sinkronDariCis($user));

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        $request->session()->forget([
            'cis_user',
            'cis_token',
            'pdlk_user_id',
            'pdlk_peran',
            'peran_aktif',
        ]);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }
}
