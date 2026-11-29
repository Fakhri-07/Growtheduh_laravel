<?php

namespace Tests\Unit;

use App\Support\WhatsApp;
use PHPUnit\Framework\TestCase;

class WhatsAppTest extends TestCase
{
    public function test_normalizes_indonesian_numbers(): void
    {
        $this->assertSame('6289524141255', WhatsApp::normalize('089524141255'));
        $this->assertSame('6289524141255', WhatsApp::normalize('+62 895-2414-1255'));
        $this->assertSame('6289524141255', WhatsApp::normalize('89524141255'));
        $this->assertNull(WhatsApp::normalize('12'));
        $this->assertNull(WhatsApp::normalize(null));
    }

    public function test_builds_link_or_null(): void
    {
        $this->assertSame('https://wa.me/6289524141255?text=Halo%20GROWTHEDUH', WhatsApp::url('089524141255', 'Halo GROWTHEDUH'));
        $this->assertSame('https://wa.me/6289524141255', WhatsApp::url('089524141255'));
        $this->assertNull(WhatsApp::url('abc', 'Halo'));
    }
}
