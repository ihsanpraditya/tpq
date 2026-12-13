<?php

use App\Libraries\QuranPageCalculator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class QuranPageCalculatorTest extends CIUnitTestCase
{
    private QuranPageCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new QuranPageCalculator();
    }

    private function page604Segments(): array
    {
        return [
            (object) ['page_number' => 604, 'surah_id' => 112, 'start_ayah' => 1, 'end_ayah' => 4],
            (object) ['page_number' => 604, 'surah_id' => 113, 'start_ayah' => 1, 'end_ayah' => 5],
            (object) ['page_number' => 604, 'surah_id' => 114, 'start_ayah' => 1, 'end_ayah' => 6],
        ];
    }

    public function testAlIkhlasOnlyOnPage604(): void
    {
        $result = $this->calculator->calculatePages($this->page604Segments(), 112, 1, 112, 4);

        $this->assertSame(604, $result['start_page']);
        $this->assertSame(604, $result['end_page']);
        $this->assertSame('0.27', $result['page_count']);
        $this->assertFalse($result['meets_minimum_sabaq']);
    }

    public function testAnNasOnlyOnPage604(): void
    {
        $result = $this->calculator->calculatePages($this->page604Segments(), 114, 1, 114, 6);

        $this->assertSame('0.40', $result['page_count']);
        $this->assertFalse($result['meets_minimum_sabaq']);
    }

    public function testFullPage604AllThreeSurahs(): void
    {
        $result = $this->calculator->calculatePages($this->page604Segments(), 112, 1, 114, 6);

        $this->assertSame('1.00', $result['page_count']);
        $this->assertTrue($result['meets_minimum_sabaq']);
    }

    public function testSingleAyahFullPageAlBaqarah282(): void
    {
        $segments = [
            ['page_number' => 48, 'surah_id' => 2, 'start_ayah' => 282, 'end_ayah' => 282],
        ];

        $result = $this->calculator->calculatePages($segments, 2, 282, 2, 282);

        $this->assertSame(48, $result['start_page']);
        $this->assertSame(48, $result['end_page']);
        $this->assertSame('1.00', $result['page_count']);
        $this->assertTrue($result['meets_minimum_sabaq']);
    }

    public function testMultiPagePartialCrossSurah(): void
    {
        $segments = [
            (object) ['page_number' => 603, 'surah_id' => 109, 'start_ayah' => 1, 'end_ayah' => 6],
            (object) ['page_number' => 603, 'surah_id' => 110, 'start_ayah' => 1, 'end_ayah' => 3],
            (object) ['page_number' => 603, 'surah_id' => 111, 'start_ayah' => 1, 'end_ayah' => 5],
            (object) ['page_number' => 604, 'surah_id' => 112, 'start_ayah' => 1, 'end_ayah' => 4],
            (object) ['page_number' => 604, 'surah_id' => 113, 'start_ayah' => 1, 'end_ayah' => 5],
            (object) ['page_number' => 604, 'surah_id' => 114, 'start_ayah' => 1, 'end_ayah' => 6],
        ];

        // Setor dari 110:1 sampai 112:4 -> halaman 603: (3+5)/14 = 8/14, halaman 604: 4/15
        // Total = 0.5714285714 + 0.2666666666 = 0.8380952380 -> 0.84
        $result = $this->calculator->calculatePages($segments, 110, 1, 112, 4);

        $this->assertSame(603, $result['start_page']);
        $this->assertSame(604, $result['end_page']);
        $this->assertSame('0.84', $result['page_count']);
        $this->assertFalse($result['meets_minimum_sabaq']);
    }

    public function testEmptySegmentsReturnsZero(): void
    {
        $result = $this->calculator->calculatePages([], 112, 1, 112, 4);

        $this->assertNull($result['start_page']);
        $this->assertNull($result['end_page']);
        $this->assertSame('0.00', $result['page_count']);
        $this->assertFalse($result['meets_minimum_sabaq']);
    }
}
