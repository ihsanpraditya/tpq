# Algoritma Perhitungan Halaman Otomatis

## Rumus Proporsional Per Halaman

Karena jumlah ayat per halaman mushaf bervariasi antara 1 hingga >30 ayat, perhitungan jumlah halaman (`page_count`) dihitung dengan menjumlahkan rasio ayat yang disetor terhadap total ayat di setiap halaman yang dilewati:

$$\text{Total Halaman} = \sum_{p = P_{\text{awal}}}^{P_{\text{akhir}}} \frac{\text{Ayat Disetor pada Halaman } p}{\text{Total Ayat pada Halaman } p}$$

## Pseudocode / Implementasi Backend

```python
from decimal import Decimal, ROUND_HALF_UP

def calculate_pages(db_segments, start_surah: int, start_ayah: int, end_surah: int, end_ayah: int) -> dict:
    """
    db_segments: Seluruh baris dari tabel `quran_page_ayahs` yang berada di antara
                 titik (start_surah, start_ayah) dan (end_surah, end_ayah), diurutkan per page_number.
    """
    # Kelompokkan segmen berdasarkan page_number
    pages_map = {}
    for seg in db_segments:
        p = seg.page_number
        if p not in pages_map:
            pages_map[p] = {"total_ayahs_on_page": 0, "recited_ayahs_on_page": 0}
        
        # Hitung total ayat asli di halaman p (ambil dari seluruh segmen di halaman p)
        pages_map[p]["total_ayahs_on_page"] += (seg.end_ayah - seg.start_ayah + 1)
        
        # Tentukan irisan (overlap) antara segmen halaman dengan input setoran siswa
        recited_start = seg.start_ayah
        recited_end = seg.end_ayah
        
        if seg.surah_id == start_surah and start_ayah > recited_start:
            recited_start = start_ayah
        if seg.surah_id == end_surah and end_ayah < recited_end:
            recited_end = end_ayah
            
        if recited_end >= recited_start:
            pages_map[p]["recited_ayahs_on_page"] += (recited_end - recited_start + 1)

    total_pages = Decimal("0.00")
    for p, counts in pages_map.items():
        if counts["total_ayahs_on_page"] > 0:
            ratio = Decimal(counts["recited_ayahs_on_page"]) / Decimal(counts["total_ayahs_on_page"])
            total_pages += ratio

    final_page_count = total_pages.quantize(Decimal("0.01"), rounding=ROUND_HALF_UP)
    page_numbers = sorted(pages_map.keys())

    return {
        "start_page": page_numbers[0],
        "end_page": page_numbers[-1],
        "page_count": final_page_count,
        "meets_minimum_sabaq": final_page_count >= Decimal("1.00")
    }
