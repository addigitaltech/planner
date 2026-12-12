<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    #[Test]
    public function it_converts_decimal_naira_strings_to_kobo(): void
    {
        $this->assertSame(1234, Money::toKobo('12.34'));
    }

    #[Test]
    public function it_converts_integer_naira_to_kobo(): void
    {
        $this->assertSame(12000000, Money::toKobo(120000));
    }
}
