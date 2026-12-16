<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Services\MonthlyFeeService;
use App\Support\Money;
class MoneyAndFeeTest extends TestCase
{
    public function test_count_and_discount_rounding():void
    {
        $this->assertSame(['total_units'=>10,'amount_cents'=>4500],MonthlyFeeService::calculate(6,2,500,10));
        $this->assertSame(713,MonthlyFeeService::calculate(1,0,950,25)['amount_cents']);
        $this->assertSame(0,MonthlyFeeService::calculate(2,1,450,100)['amount_cents']);
        $this->assertSame(1235,Money::cents('12.35'));
        $this->assertSame('0.05',Money::decimal(5));
    }
}
