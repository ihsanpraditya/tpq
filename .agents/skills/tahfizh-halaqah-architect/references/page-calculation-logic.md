# Algoritma Perhitungan Halaman Otomatis

## Rumus Proporsional Per Halaman

Karena jumlah ayat per halaman mushaf bervariasi antara 1 hingga >30 ayat, perhitungan jumlah halaman (`page_count`) dihitung dengan menjumlahkan rasio ayat yang disetor terhadap total ayat di setiap halaman yang dilewati:

$$\text{Total Halaman} = \sum_{p = P_{\text{awal}}}^{P_{\text{akhir}}} \frac{\text{Ayat Disetor pada Halaman } p}{\text{Total Ayat pada Halaman } p}$$

## 1. Pengambilan Segmen Halaman Utuh (Model Query)

Agar `total_ayahs_on_page` akurat untuk halaman yang memuat beberapa surat (contoh: halaman 604 memuat QS. Al-Ikhlas, Al-Falaq, dan An-Nas), query ke tabel `quran_page_ayahs` **wajib mengambil seluruh segmen pada rentang `page_number` yang dilewati**, bukan hanya segmen yang beririsan dengan surat/ayat yang disetor.

Contoh method pada `App\Models\QuranAyahPageModel`:

```php
public function getSegmentsBetween(int $startSurah, int $startAyah, int $endSurah, int $endAyah): array
{
    $startPage = $this->db->table($this->table)
        ->select('page_number')
        ->where('surah_id', $startSurah)
        ->where('start_ayah <=', $startAyah)
        ->where('end_ayah >=', $startAyah)
        ->get()->getRow()?->page_number;

    $endPage = $this->db->table($this->table)
        ->select('page_number')
        ->where('surah_id', $endSurah)
        ->where('start_ayah <=', $endAyah)
        ->where('end_ayah >=', $endAyah)
        ->get()->getRow()?->page_number;

    if (!$startPage || !$endPage || (int) $startPage > (int) $endPage) {
        return [];
    }

    return $this->where('page_number >=', $startPage)
                ->where('page_number <=', $endPage)
                ->orderBy('page_number', 'ASC')
                ->orderBy('surah_id', 'ASC')
                ->orderBy('start_ayah', 'ASC')
                ->findAll();
}
```

## 2. Pseudocode / Implementasi Backend (`QuranPageCalculator`)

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

            // Abaikan segmen surat di luar rentang setoran untuk recited_ayahs_on_page
            if ($surahId < $startSurah || $surahId > $endSurah) {
                continue;
            }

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

        // total_pages = sum(recited / total) per halaman
        $totalPages = 0.0;
        foreach ($pagesMap as $counts) {
            if ($counts['total_ayahs_on_page'] > 0) {
                $totalPages += $counts['recited_ayahs_on_page'] / $counts['total_ayahs_on_page'];
            }
        }

        // quantize 0.01 ROUND_HALF_UP
        $rounded        = round($totalPages, 2, PHP_ROUND_HALF_UP);
        $finalPageCount = number_format($rounded, 2, '.', '');

        $pageNumbers = array_keys($pagesMap);
        sort($pageNumbers);

        return [
            'start_page'          => $pageNumbers[0],
            'end_page'            => $pageNumbers[count($pageNumbers) - 1],
            'page_count'          => $finalPageCount, // string "1.25" biar presisi format desimal
            'meets_minimum_sabaq' => $rounded >= 1.00,
        ];
    }
}
```
