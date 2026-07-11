<?php

namespace Tests\Feature;

use App\Services\ReferenceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReferenceGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_unscoped_allocation_uses_year_zero_and_leaves_no_null_row(): void
    {
        $generator = app(ReferenceGenerator::class);

        // Donor codes are unscoped (not year-scoped). Two allocations should
        // share a single sequence row, stored under the sentinel year 0.
        $first = $generator->donorCode();
        $second = $generator->donorCode();

        $this->assertSame('PETRA-D-000001', $first);
        $this->assertSame('PETRA-D-000002', $second);

        $rows = DB::table('reference_sequences')->where('prefix', 'PETRA-D')->get();

        $this->assertCount(1, $rows);
        $this->assertSame(0, (int) $rows->first()->year);
        $this->assertSame(2, (int) $rows->first()->next_number);

        // No NULL-year row exists for any scheme after an unscoped allocation.
        $this->assertSame(0, DB::table('reference_sequences')->whereNull('year')->count());
    }
}
