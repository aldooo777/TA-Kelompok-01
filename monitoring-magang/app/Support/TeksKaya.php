<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Teks berformat dari editor (CKEditor): tebal, miring, garis bawah, daftar, dan tautan.
 *
 * - bersihkan(): dipakai saat MENYIMPAN. Hanya tag aman yang dipertahankan, sehingga
 *   kode berbahaya (mis. <script>, onclick) tidak pernah masuk ke basis data.
 * - html() / inline() / paragraf() / poin(): dipakai saat MENAMPILKAN. Teks lama yang
 *   masih polos (tanpa tag) tetap tampil rapi per baris.
 */
class TeksKaya
{
    /** Tag yang boleh ada. Tag lain (div, span, font, ...) dibuka: isinya tetap, tag-nya dibuang. */
    private const TAG_BOLEH = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'a', 'blockquote', 'h2', 'h3', 'h4'];

    /** Tag yang dibuang beserta seluruh isinya. */
    private const TAG_BUANG = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link'];

    /** Ganti isian berformat pada request dengan versi yang sudah dibersihkan (null bila kosong). */
    public static function rapikanRequest(Request $request, array $kolom): void
    {
        $bersih = [];
        foreach ($kolom as $k) {
            if ($request->has($k)) {
                $bersih[$k] = self::bersihkan($request->input($k));
            }
        }
        $request->merge($bersih);
    }

    public static function bersihkan(?string $teks): ?string
    {
        $teks = trim((string) $teks);

        if ($teks === '') {
            return null;
        }

        if (!self::adalahHtml($teks)) {
            return $teks; // teks polos dibiarkan apa adanya
        }

        $html = class_exists(\DOMDocument::class) ? self::bersihkanDom($teks) : self::bersihkanSederhana($teks);

        return self::polos($html) === '' ? null : $html;
    }

    public static function adalahHtml(?string $teks): bool
    {
        // hanya tag HTML yang dikenal; teks seperti "IPK <3" atau "<nama>" tetap dianggap teks polos
        return (bool) preg_match('/<\/?(p|br|strong|b|em|i|u|s|ul|ol|li|a|blockquote|h[1-6]|div|span|font|table|img|script|style|iframe|object|embed|form|input|button|svg|math|template|noscript|link|meta)\b[^>]*>/i', (string) $teks);
    }

    /** Teks tanpa format, untuk ringkasan dan pencarian. */
    public static function polos(?string $teks): string
    {
        $t = preg_replace('/<\/(p|li|h[2-4]|blockquote)>|<br\s*\/?>/i', ' ', (string) $teks);
        $t = html_entity_decode(strip_tags((string) $t), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{A0}", ' ', $t)));
    }

    /** Tampilan lengkap (blok paragraf dan daftar), dibungkus elemen .teks-kaya. */
    public static function html(?string $teks): HtmlString
    {
        if (trim((string) $teks) === '') {
            return new HtmlString('');
        }

        $isi = self::adalahHtml($teks)
            ? self::bersihkan($teks)
            : collect(preg_split('/\r?\n/', trim($teks)))
                ->map(fn ($b) => trim($b) === '' ? '' : '<p>' . e(trim($b)) . '</p>')
                ->filter()->implode('');

        return new HtmlString('<div class="teks-kaya">' . $isi . '</div>');
    }

    /** Untuk ditaruh di dalam <p>: blok digabung dengan <br>, butir daftar diberi tanda "•". */
    public static function inline(?string $teks): HtmlString
    {
        return new HtmlString(self::paragraf($teks)->map(fn ($b) => $b->toHtml())->implode('<br>'));
    }

    /**
     * Daftar paragraf (HtmlString), dipakai halaman yang menampilkan setiap paragraf sendiri.
     *
     * @return Collection<int, HtmlString>
     */
    public static function paragraf(?string $teks): Collection
    {
        return collect(self::blok($teks))
            ->map(fn ($b) => new HtmlString(($b['tag'] === 'li' ? '• ' : '') . $b['html']))
            ->values();
    }

    /**
     * Daftar poin, mis. kriteria atau tujuan. Bila ada daftar (ul/ol), setiap butir menjadi satu poin;
     * bila tidak, setiap paragraf/baris menjadi satu poin (awalan "1." atau "-" dibuang).
     *
     * @return Collection<int, HtmlString>
     */
    public static function poin(?string $teks): Collection
    {
        $blok = collect(self::blok($teks));
        $butir = $blok->where('tag', 'li');
        $sumber = $butir->isNotEmpty() ? $butir : $blok;

        return $sumber
            ->map(fn ($b) => trim(preg_replace('/^(\d+[\.\)]\s*|[-•*]\s*)/u', '', $b['html'])))
            ->filter(fn ($h) => self::polos($h) !== '')
            ->map(fn ($h) => new HtmlString($h))
            ->values();
    }

    /** @return array<int, array{tag: string, html: string}> */
    private static function blok(?string $teks): array
    {
        $teks = trim((string) $teks);

        if ($teks === '') {
            return [];
        }

        if (!self::adalahHtml($teks)) {
            return collect(preg_split('/\r?\n+/', $teks))
                ->map(fn ($b) => trim($b))->filter()
                ->map(fn ($b) => ['tag' => 'p', 'html' => e($b)])
                ->values()->all();
        }

        $html = (string) self::bersihkan($teks);
        preg_match_all('/<(p|li|h[2-4]|blockquote)>(.*?)<\/\1>/is', $html, $m, PREG_SET_ORDER);

        if (!$m) {
            return [['tag' => 'p', 'html' => $html]];
        }

        return collect($m)
            ->map(fn ($x) => ['tag' => strtolower($x[1]) === 'li' ? 'li' : 'p', 'html' => trim(preg_replace('/<\/?(ul|ol|li|p)>/i', ' ', $x[2]))])
            ->filter(fn ($b) => self::polos($b['html']) !== '')
            ->values()->all();
    }

    private static function bersihkanDom(string $html): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"?><div id="akar-teks">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        $akar = $dom->getElementById('akar-teks') ?? $dom->documentElement;
        self::rapikanNode($akar);

        $hasil = '';
        foreach (iterator_to_array($akar->childNodes) as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }

        return trim($hasil);
    }

    private static function rapikanNode(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $anak) {
            if ($anak instanceof \DOMComment || $anak instanceof \DOMProcessingInstruction) {
                $node->removeChild($anak);
                continue;
            }
            if (!$anak instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($anak->nodeName);

            if (in_array($tag, self::TAG_BUANG, true)) {
                $node->removeChild($anak);
                continue;
            }

            self::rapikanNode($anak);

            if (!in_array($tag, self::TAG_BOLEH, true)) {
                // buka tag: pindahkan isinya ke posisi tag lalu hapus tag-nya
                while ($anak->firstChild) {
                    $node->insertBefore($anak->firstChild, $anak);
                }
                $node->removeChild($anak);
                continue;
            }

            $href = $tag === 'a' ? trim($anak->getAttribute('href')) : '';
            foreach (iterator_to_array($anak->attributes) as $atribut) {
                $anak->removeAttribute($atribut->nodeName);
            }
            if ($tag === 'a') {
                if (preg_match('#^(https?://|mailto:|/)#i', $href)) {
                    $anak->setAttribute('href', $href);
                    $anak->setAttribute('target', '_blank');
                    $anak->setAttribute('rel', 'noopener noreferrer');
                }
            }
        }
    }

    /** Cadangan bila ekstensi DOM PHP tidak tersedia di server. */
    private static function bersihkanSederhana(string $html): string
    {
        foreach (self::TAG_BUANG as $tag) {
            $html = preg_replace('#<' . $tag . '\b.*?</' . $tag . '>#is', '', $html);
        }
        $html = strip_tags($html, '<' . implode('><', self::TAG_BOLEH) . '>');

        return preg_replace_callback('#<(/?)([a-z0-9]+)\b([^>]*)>#i', function ($m) {
            if ($m[1] === '' && strtolower($m[2]) === 'a' && preg_match('#href\s*=\s*["\']((https?://|mailto:|/)[^"\'\s]*)["\']#i', $m[3], $h)) {
                return '<a href="' . e($h[1]) . '" target="_blank" rel="noopener noreferrer">';
            }

            return '<' . $m[1] . strtolower($m[2]) . '>';
        }, $html);
    }
}
