<?php

namespace Tests\Unit;

use App\Support\NilaiRapor;
use PHPUnit\Framework\TestCase;

final class NilaiRaporTest extends TestCase
{
    public function test_pembagi_mengikuti_rerata_terisi_dan_bobot_yang_dipilih(): void
    {
        self::assertSame(20, NilaiRapor::akhir([0, 80, null], [3, 1, 1]));
        self::assertSame(85, NilaiRapor::akhir([70, 90, null], [1, 3, 2]));
        self::assertSame(81, NilaiRapor::akhir([80, 81, null], [1, 1, 1]));
        self::assertNull(NilaiRapor::akhir([null, null, null], [1, 1, 1]));
        self::assertSame(0, NilaiRapor::akhir([80, 0, null], [0, 1, 1]));
    }
}
