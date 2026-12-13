<?php
namespace App\Models;
use CodeIgniter\Model;

class QuranPageAyahModel extends Model
{
    protected $table = 'quran_page_ayahs';
    protected $allowedFields = ['page_number','juz_number','surah_id','start_ayah','end_ayah'];

    public function getSegmentsBetween(int $startSurah, int $startAyah, int $endSurah, int $endAyah): array
    {
        // 1. Cari page_number dari titik awal
        $startPage = $this->db->table($this->table)
            ->select('page_number')
            ->where('surah_id', $startSurah)
            ->where('start_ayah <=', $startAyah)
            ->where('end_ayah >=', $startAyah)
            ->get()->getRow()?->page_number;

        // 2. Cari page_number dari titik akhir
        $endPage = $this->db->table($this->table)
            ->select('page_number')
            ->where('surah_id', $endSurah)
            ->where('start_ayah <=', $endAyah)
            ->where('end_ayah >=', $endAyah)
            ->get()->getRow()?->page_number;

        if (!$startPage || !$endPage) {
            return []; // surah/ayat gak valid
        }

        // 3. Ambil SEMUA segmen di halaman-halaman itu, bukan cuma yang overlap
        return $this->where('page_number >=', $startPage)
                    ->where('page_number <=', $endPage)
                    ->orderBy('page_number', 'ASC')
                    ->orderBy('surah_id', 'ASC')
                    ->findAll();
    }
}
