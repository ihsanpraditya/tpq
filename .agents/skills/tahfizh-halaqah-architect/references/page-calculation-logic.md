# Algoritma Perhitungan Halaman Otomatis

## Rumus Proporsional Per Halaman

Karena jumlah ayat per halaman mushaf bervariasi antara 1 hingga >30 ayat, perhitungan jumlah halaman (`page_count`) dihitung dengan menjumlahkan rasio ayat yang disetor terhadap total ayat di setiap halaman yang dilewati:

$$\text{Total Halaman} = \sum_{p = P_{\text{awal}}}^{P_{\text{akhir}}} \frac{\text{Ayat Disetor pada Halaman } p}{\text{Total Ayat pada Halaman } p}$$

## Pseudocode / Implementasi Backend

```php
<?php

namespace App\Libraries;

class QuranPageCalculator
{
    /**
     * @param array $dbSegments Seluruh baris dari tabel quran_page_ayahs
     *                          di antara titik start dan end, urut per page_number.
     *                          Format tiap baris: object/array dengan
     *                          page_number, surah_id, start_ayah, end_ayah
     */
    public function calculatePages(array $dbSegments, int $startSurah, int $startAyah, int $endSurah, int $endAyah): array
    {
        $pagesMap = [];

        foreach ($dbSegments as $seg) {
            // Support object (dari Model returnType object) atau array
            $p          = (int) (is_array($seg) ? $seg['page_number'] : $seg->page_number);
            $surahId    = (int) (is_array($seg) ? $seg['surah_id'] : $seg->surah_id);
            $segStart   = (int) (is_array($seg) ? $seg['start_ayah'] : $seg->start_ayah);
            $segEnd     = (int) (is_array($seg) ? $seg['end_ayah'] : $seg->end_ayah);

            if (!isset($pagesMap[$p])) {
                $pagesMap[$p] = [
                    'total_ayahs_on_page'   => 0,
                    'recited_ayahs_on_page' => 0,
                ];
            }

            // Hitung total ayat asli di halaman p
            $pagesMap[$p]['total_ayahs_on_page'] += ($segEnd - $segStart + 1);

            // Tentukan irisan (overlap)
            $recitedStart = $segStart;
            $recitedEnd   = $segEnd;

            if ($surahId === $startSurah && $startAyah > $recitedStart) {
                $recitedStart = $startAyah;
            }
            if ($surahId === $endSurah && $endAyah < $recitedEnd) {
                $recitedEnd = $endAyah;
            }

            if ($recitedEnd >= $recitedStart) {
                $pagesMap[$p]['recited_ayahs_on_page'] += ($recitedEnd - $recitedStart + 1);
            }
        }

        if (empty($pagesMap)) {
            return [
                'start_page'         => null,
                'end_page'           => null,
                'page_count'         => '0.00',
                'meets_minimum_sabaq' => false,
            ];
        }

        // total_pages = sum(recited / total) per halaman, pakai BCMath skala 10
        $totalPages = '0';
        foreach ($pagesMap as $counts) {
            if ($counts['total_ayahs_on_page'] > 0) {
                $ratio = bcdiv(
                    (string) $counts['recited_ayahs_on_page'],
                    (string) $counts['total_ayahs_on_page'],
                    10
                );
                $totalPages = bcadd($totalPages, $ratio, 10);
            }
        }

        // quantize 0.01 ROUND_HALF_UP
        $finalPageCount = $this->roundHalfUp($totalPages, 2);

        $pageNumbers = array_keys($pagesMap);
        sort($pageNumbers);

        return [
            'start_page'          => $pageNumbers[0],
            'end_page'            => $pageNumbers[count($pageNumbers) - 1],
            'page_count'          => $finalPageCount, // string "1.25" biar presisi, cast ke float kalau perlu
            'meets_minimum_sabaq' => bccomp($finalPageCount, '1.00', 2) >= 0,
        ];
    }

    private function roundHalfUp(string $number, int $precision = 2): string
    {
        // Trik ROUND_HALF_UP untuk angka positif: tambah 0.005 lalu truncate
        $factor = bcpow('10', (string) $precision, 0); // 100
        $half   = bcdiv('0.5', $factor, $precision + 2); // 0.0050
        $added  = bcadd($number, $half, $precision + 2);
        
        // Truncate ke precision
        $truncated = bcadd($added, '0', $precision);
        
        return number_format((float) $truncated, $precision, '.', '');
    }
}
```
