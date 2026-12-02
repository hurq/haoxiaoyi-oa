<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Support\UserAgent;

class ExampleTest extends TestCase
{
    public function test_parses_iphone_mobile(): void
    {
        $r = UserAgent::parse('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari');
        $this->assertSame('mobile', $r['device_type']);
        $this->assertSame('iOS', $r['os']);
    }

    public function test_parses_windows_desktop_chrome(): void
    {
        $r = UserAgent::parse('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        $this->assertSame('desktop', $r['device_type']);
        $this->assertSame('Windows', $r['os']);
        $this->assertSame('Chrome', $r['browser']);
    }

    public function test_fingerprint_is_stable(): void
    {
        $a = UserAgent::fingerprint('UA-STRING', '223.104.3.1');
        $b = UserAgent::fingerprint('UA-STRING', '223.104.3.9');
        $this->assertSame($a, $b, '同一 /24 网段+同 UA 应得到相同指纹');
    }
}
