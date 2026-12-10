<?php

namespace Tests\Unit;

use App\Support\PaymentAllocator;
use PHPUnit\Framework\TestCase;

/**
 * Los mismos casos que tests/lib/allocator.test.js de la app (tests/fixtures/payment_allocations.json): el celular reparte
 * sin señal y el servidor al recibir; tienen que dar igual.
 */
class PaymentAllocatorFixtureTest extends TestCase
{
    public function test_reparte_igual_que_la_app(): void
    {
        $fixture = json_decode(file_get_contents(__DIR__.'/../Fixtures/payment_allocations.json'), true);

        foreach ($fixture['cases'] as $case) {
            $this->assertSame(
                $case['expected'],
                PaymentAllocator::allocate($fixture['installments'], $case['amount'], $case['today'], $case['mode']),
                $case['name'],
            );
        }
    }
}
