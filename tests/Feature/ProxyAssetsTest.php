<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProxyAssetsTest extends TestCase
{
    public function test_https_tunnel_generates_same_origin_assets_forms_and_redirects(): void
    {
        $origin = 'https://preview.example.test';
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_PROTO' => 'https']);
        $response = $this->get('http://preview.example.test/')->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('src="'.$origin.'/images/hero.webp"', $html);
        $this->assertStringContainsString('href="'.$origin.'/dang-nhap"', $html);
        $this->assertStringNotContainsString('http://127.0.0.1', $html);
        $this->assertStringNotContainsString('http://preview.example.test', $html);
        preg_match_all('/(?:src|href)="([^"]*\/build\/[^\"]+)"/', $html, $assets);
        $this->assertNotEmpty($assets[1]);
        foreach ($assets[1] as $asset) {
            $this->assertStringStartsWith('/build/', $asset);
            $this->assertFileExists(public_path(ltrim($asset, '/')));
        }
        $this->get('http://preview.example.test/dang-nhap')->assertOk()->assertSee('action="'.$origin.'/dang-nhap"', false);
        $this->get('http://preview.example.test/tai-khoan/giftcode')->assertRedirect($origin.'/dang-nhap');
    }

    public function test_direct_local_http_stays_local_and_untrusted_clients_cannot_spoof_https(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->get('http://127.0.0.1:8792/')->assertOk()->assertSee('src="http://127.0.0.1:8792/images/hero.webp"', false)->assertDontSee('https://127.0.0.1');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_HOST' => 'spoofed.example']);
        $this->get('http://direct.example.test/')->assertOk()->assertSee('src="http://direct.example.test/images/hero.webp"', false)->assertDontSee('https://direct.example.test')->assertDontSee('spoofed.example');
    }
}
