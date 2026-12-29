<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    #[DataProvider('numbers')]
    public function test_it_normalises_what_people_type(?string $typed, ?string $stored): void
    {
        $this->assertSame($stored, PhoneNumber::normalise($typed));
    }

    public static function numbers(): array
    {
        return [
            'local with spaces' => ['0759 130 250', '+256759130250'],
            'no-break spaces' => ["0759\u{00A0}130\u{00A0}250", '+256759130250'],
            'direction marks' => ["\u{202A}+256759130250\u{202C}", '+256759130250'],
            'broken encoding' => ["0759\xB1130250", null],
            'dots' => ['0759.130.250', '+256759130250'],
            'country code' => ['256759130250', '+256759130250'],
            'plus' => ['+256 (759) 130-250', '+256759130250'],
            'international prefix' => ['00256759130250', '+256759130250'],
            'bracketed zero' => ['+256 (0) 759 130 250', '+256759130250'],
            'unbracketed zero' => ['+2560759130250', '+256759130250'],
            'British with a bracketed zero' => ['+44 (0) 7911 123456', '+447911123456'],
            'landline' => ['0414 123 456', '+256414123456'],
            'Kenyan' => ['+254712345678', '+254712345678'],
            'too short' => ['12', null],
            'Ugandan with a digit missing' => ['+25675913025', null],
            'letters' => ['0759abc250', null],
            'empty' => ['', null],
            'missing' => [null, null],
        ];
    }

    public function test_it_displays_local_numbers_the_ugandan_way(): void
    {
        $this->assertSame('0759 130 250', PhoneNumber::display('+256759130250'));
        $this->assertSame('+254712345678', PhoneNumber::display('+254712345678'));
    }
}
