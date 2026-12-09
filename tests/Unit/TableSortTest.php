<?php

namespace Tests\Unit;

use App\Support\TableSort;
use PHPUnit\Framework\TestCase;

class TableSortTest extends TestCase
{
    public function test_it_reads_an_allowed_field_and_direction(): void
    {
        $this->assertSame(['end_date', 'desc'], TableSort::parse('end_date_desc', ['tenant', 'end_date']));
        $this->assertSame(['tenant', 'asc'], TableSort::parse('tenant_asc', ['tenant', 'end_date']));
    }

    public function test_it_ignores_unknown_fields_directions_and_raw_sql(): void
    {
        $fields = ['tenant', 'end_date'];

        $this->assertNull(TableSort::parse(null, $fields));
        $this->assertNull(TableSort::parse('', $fields));
        $this->assertNull(TableSort::parse('password_asc', $fields));
        $this->assertNull(TableSort::parse('tenant_sideways', $fields));
        $this->assertNull(TableSort::parse('tenant', $fields));
        $this->assertNull(TableSort::parse('(select 1)_asc', $fields));
    }
}
