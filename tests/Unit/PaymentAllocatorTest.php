<?php

namespace Tests\Unit;

use App\Support\PaymentAllocator;
use PHPUnit\Framework\TestCase;

class PaymentAllocatorTest extends TestCase
{
    private function plan(): array
    {
        return [
            ['number' => 1, 'due_date' => '2026-12-08', 'amount' => 25000, 'paid' => 25000],
            ['number' => 2, 'due_date' => '2026-12-09', 'amount' => 25000, 'paid' => 10000],
            ['number' => 3, 'due_date' => '2026-12-10', 'amount' => 25000, 'paid' => 0],
            ['number' => 4, 'due_date' => '2026-12-11', 'amount' => 25000, 'paid' => 0],
            ['number' => 5, 'due_date' => '2026-12-12', 'amount' => 20000, 'paid' => 0],
        ];
    }

    public function test_pays_overdue_and_today_first(): void
    {
        $this->assertSame(
            [['number' => 2, 'amount' => 15000], ['number' => 3, 'amount' => 25000]],
            PaymentAllocator::allocate($this->plan(), 40000, '2026-12-10'),
        );
    }

    public function test_extra_goes_to_next_installments(): void
    {
        $this->assertSame(
            [['number' => 2, 'amount' => 15000], ['number' => 3, 'amount' => 25000], ['number' => 4, 'amount' => 10000]],
            PaymentAllocator::allocate($this->plan(), 50000, '2026-12-10', PaymentAllocator::MODE_NEXT),
        );
    }

    public function test_extra_goes_to_last_installments(): void
    {
        $this->assertSame(
            [['number' => 2, 'amount' => 15000], ['number' => 3, 'amount' => 25000], ['number' => 5, 'amount' => 20000], ['number' => 4, 'amount' => 5000]],
            PaymentAllocator::allocate($this->plan(), 65000, '2026-12-10', PaymentAllocator::MODE_LAST),
        );
    }

    public function test_partial_payment_stays_in_oldest(): void
    {
        $this->assertSame([['number' => 2, 'amount' => 5000]], PaymentAllocator::allocate($this->plan(), 5000, '2026-12-10'));
    }

    public function test_distance_in_meters(): void
    {
        $this->assertSame(0, PaymentAllocator::distance(10.0, -74.0, 10.0, -74.0));
        $this->assertEqualsWithDelta(111, PaymentAllocator::distance(10.0, -74.0, 10.001, -74.0), 1);
        $this->assertNull(PaymentAllocator::distance(null, null, 10.0, -74.0));
    }
}
