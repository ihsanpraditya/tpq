<?php

namespace App\Libraries;

/**
 * Menghitung jumlah halaman mushaf (skala 604 halaman) secara proporsional
 * berdasarkan rasio ayat yang disetor terhadap total ayat di setiap halaman.
 */
class QuranPageCalculator
{
    /**
     * Menghitung rentang halaman dan total halaman desimal dari segmen-segmen DB.
     *
     * @param array $dbSegments Seluruh baris dari tabel quran_page_ayahs
     *                          pada rentang halaman terkait, urut per page_number.
     */
    public function calculatePages(array $dbSegments, int $startSurah, int $startAyah, int $endSurah, int $endAyah): array
    {
        $pagesMap = [];

        foreach ($dbSegments as $seg) {
            $p        = (int) (is_array($seg) ? $seg['page_number'] : $seg->page_number);
            $surahId  = (int) (is_array($seg) ? $seg['surah_id'] : $seg->surah_id);
            $segStart = (int) (is_array($seg) ? $seg['start_ayah'] : $seg->start_ayah);
            $segEnd   = (int) (is_array($seg) ? $seg['end_ayah'] : $seg->end_ayah);

            if (!isset($pagesMap[$p])) {
                $pagesMap[$p] = [
                    'total_ayahs_on_page'   => 0,
                    'recited_ayahs_on_page' => 0,
                ];
            }

            // Seluruh segmen di halaman p wajib dihitung sebagai total ayat halaman tersebut.
            $pagesMap[$p]['total_ayahs_on_page'] += ($segEnd - $segStart + 1);

            // Surat lain di halaman yang sama di luar rentang setoran tidak dihitung sebagai ayat disetor.
            if ($surahId < $startSurah || $surahId > $endSurah) {
                continue;
            }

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
                'start_page'          => null,
                'end_page'            => null,
                'page_count'          => '0.00',
                'meets_minimum_sabaq' => false,
            ];
        }

        $totalPages = 0.0;
        foreach ($pagesMap as $counts) {
            if ($counts['total_ayahs_on_page'] > 0) {
                $totalPages += $counts['recited_ayahs_on_page'] / $counts['total_ayahs_on_page'];
            }
        }

        $rounded        = round($totalPages, 2, PHP_ROUND_HALF_UP);
        $finalPageCount = number_format($rounded, 2, '.', '');

        $pageNumbers = array_keys($pagesMap);
        sort($pageNumbers);

        return [
            'start_page'          => $pageNumbers[0],
            'end_page'            => $pageNumbers[count($pageNumbers) - 1],
            'page_count'          => $finalPageCount,
            'meets_minimum_sabaq' => $rounded >= 1.00,
        ];
    }
}
