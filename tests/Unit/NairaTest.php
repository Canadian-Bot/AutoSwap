<?php

namespace Tests\Unit;

use App\Support\Naira;
use App\Support\WhatsApp;
use PHPUnit\Framework\TestCase;

class NairaTest extends TestCase
{
    public function test_formats_kobo_as_naira_with_thousands_separators(): void
    {
        $this->assertSame('₦12,500,000', Naira::format(1_250_000_000));
        $this->assertSame('₦0', Naira::format(0));
        $this->assertSame('₦0', Naira::format(null));
        $this->assertSame('₦1,500.50', Naira::format(150_050));
        $this->assertSame('₦2,000.00', Naira::format(200_000, showKobo: true));
    }

    public function test_compact_format(): void
    {
        $this->assertSame('₦12.5M', Naira::compact(1_250_000_000));
        $this->assertSame('₦850K', Naira::compact(85_000_000));
        $this->assertSame('₦1B', Naira::compact(100_000_000_000));
    }

    public function test_converts_between_naira_and_kobo(): void
    {
        $this->assertSame(1_250_000_000, Naira::toKobo(12_500_000));
        $this->assertSame(150_050, Naira::toKobo('1500.50'));
        $this->assertSame(12_500_000.0, Naira::toNaira(1_250_000_000));
    }

    public function test_whatsapp_links_normalise_nigerian_numbers(): void
    {
        $this->assertSame('https://wa.me/2348031234567', WhatsApp::link('0803 123 4567'));
        $this->assertSame('https://wa.me/2348031234567?text=Hi%20there', WhatsApp::link('+234 803 123 4567', 'Hi there'));
        $this->assertNull(WhatsApp::link(''));
        $this->assertNull(WhatsApp::link(null));
    }
}
