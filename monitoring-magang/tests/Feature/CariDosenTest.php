<?php

namespace Tests\Feature;

use App\Services\CisService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CariDosenTest extends TestCase
{
    public function test_cari_dosen_berdasarkan_username_lewat_endpoint_pegawai(): void
    {
        Cache::put('cis_api_token', 't', 60);
        config(['sdi.cis_api_url' => 'https://cis.test/api']);
        $hernawati = ['pegawai_id' => 75, 'dosen_id' => 136, 'nama' => 'Hernawati Susanti Samosir, SST., M.Kom.', 'prodi' => 'DIII Teknologi Informasi', 'user_id' => 1440];
        Http::fake(function ($request) use ($hernawati) {
            $url = $request->url();
            if (str_contains($url, '/pegawai')) {
                return Http::response(['result' => 'Ok', 'data' => ['pegawai' => str_contains($url, 'username=hernawati')
                    ? [['pegawai_id' => 75, 'nama' => $hernawati['nama'], 'user_name' => 'hernawati', 'user_id' => 1440]] : []]]);
            }
            if (str_contains($url, '/dosen') && str_contains($url, 'nama=Hernawati')) {
                return Http::response(['result' => 'Ok', 'data' => ['dosen' => [$hernawati]]]);
            }

            return Http::response(['result' => 'Ok', 'data' => ['dosen' => [], 'mahasiswa' => []]]);
        });

        $cis = app(CisService::class);
        $hasil = $cis->cariDosen('hernawati');
        $this->assertCount(1, $hasil);
        $this->assertSame(1440, $hasil[0]['user_id']);
        $this->assertSame('hernawati', $hasil[0]['user_name']);
        $this->assertSame([], $cis->cariDosen('zzzzqq'));
        $this->assertTrue($cis->usernameTerdaftar('hernawati'));
        $this->assertFalse($cis->usernameTerdaftar('zzzzqq'));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/dosen') && str_contains($r->url(), 'username='));
    }
}
