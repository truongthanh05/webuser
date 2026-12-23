<?php

namespace Tests\Feature;

use App\Services\DownloadCatalog;
use Illuminate\Support\Facades\Http;
use Tests\Support\AccountSchema;
use Tests\TestCase;

class DeploymentConfigTest extends TestCase
{
    use AccountSchema;

    public function test_downloads_require_an_explicit_flag_and_link_directly_to_https_assets(): void
    {
        Http::preventStrayRequests();
        $url = 'https://github.com/example/downloads/releases/latest/download/game.apk';
        config(['portal.downloads.android.url' => $url, 'portal.downloads.android.enabled' => false]);
        $this->get('/tai-game')->assertOk()->assertSee('Đang cập nhật')->assertSee('Chưa hỗ trợ')->assertDontSee('href="'.$url.'"', false);
        config(['portal.downloads.android.enabled' => true]);
        foreach (['/', '/tai-game'] as $path) {
            $this->get($path)->assertOk()->assertSee('href="'.$url.'"', false);
            $this->assertGuest();
        }
        config(['portal.downloads.android.url' => 'http://example.test/game.apk']);
        $this->assertFalse(app(DownloadCatalog::class)->all()['android']['available']);
        config(['portal.downloads.android.url' => 'javascript:alert(1)']);
        $this->assertFalse(app(DownloadCatalog::class)->all()['android']['available']);
        $this->assertFalse(app(DownloadCatalog::class)->all()['ios']['available']);
        $ipa = 'https://github.com/example/downloads/releases/latest/download/NROVIPXYZ-iOS.ipa';
        config(['portal.downloads.ios.url' => $ipa, 'portal.downloads.ios.enabled' => false]);
        $this->get('/tai-game')->assertOk()->assertDontSee('href="'.$ipa.'"', false);
        config(['portal.downloads.ios.enabled' => true]);
        foreach (['/', '/tai-game'] as $path) {
            $this->get($path)->assertOk()->assertSee('href="'.$ipa.'"', false)->assertSee('Tải IPA');
            $this->assertGuest();
        }
        foreach (['http://example.test/game.ipa', 'javascript:alert(1)', ''] as $invalid) {
            config(['portal.downloads.ios.url' => $invalid]);
            $this->assertFalse(app(DownloadCatalog::class)->all()['ios']['available']);
            $this->get('/tai-game')->assertOk()->assertDontSee('Tải IPA');
        }
        $jar = 'https://github.com/example/downloads/releases/latest/download/NROVIPXYZ-Classic.jar';
        config(['portal.downloads.jar.url' => $jar, 'portal.downloads.jar.enabled' => false]);
        $this->get('/tai-game')->assertOk()->assertSee('JAR')->assertDontSee($jar);
        config(['portal.downloads.jar.enabled' => true]);
        foreach (['/', '/tai-game'] as $path) {
            $this->get($path)->assertOk()->assertSee('href="'.$jar.'"', false)->assertSee('Tải JAR');
            $this->assertGuest();
        }
        config(['portal.downloads.jar.url' => 'http://example.test/game.jar']);
        $this->assertFalse(app(DownloadCatalog::class)->all()['jar']['available']);
        Http::assertNothingSent();
    }

    public function test_each_contact_group_contains_only_the_two_requested_links(): void
    {
        $html = $this->get('/ho-tro')->assertOk()->getContent();
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new \DOMXPath($dom);
        $groups = $xpath->query('//div[contains(concat(" ",normalize-space(@class)," ")," contact-buttons ")]');
        $this->assertGreaterThan(0, $groups->length);
        foreach ($groups as $group) {
            $links = $xpath->query('.//a', $group);
            $this->assertSame(2, $links->length);
            $this->assertSame(config('portal.contacts.zalo'), $links->item(0)->getAttribute('href'));
            $this->assertSame(config('portal.contacts.telegram'), $links->item(1)->getAttribute('href'));
        }
    }

    public function test_https_proxy_preserves_secure_session_and_csrf_login_flow(): void
    {
        $this->prepareAccountSchema();
        config(['session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax', 'session.domain' => null]);
        $this->app['env'] = 'production';
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_PROTO' => 'https']);
        $origin = 'https://portal.example.test';
        $response = $this->get('http://portal.example.test/dang-nhap')->assertOk()
            ->assertSee('action="'.$origin.'/dang-nhap"', false);
        $cookies = array_values(array_filter($response->headers->getCookies(), fn ($cookie) => $cookie->getName() === config('session.cookie')));
        $this->assertCount(1, $cookies);
        $this->assertTrue($cookies[0]->isSecure());
        $this->assertTrue($cookies[0]->isHttpOnly());
        $this->assertSame('lax', $cookies[0]->getSameSite());
        $this->assertEmpty($cookies[0]->getDomain());

        $credentials = ['username' => 'player-one', 'password' => 'fixture-password'];
        $this->post('http://portal.example.test/dang-nhap', $credentials)->assertStatus(419);
        $this->withSession(['_token' => 'deployment-test-token'])
            ->post('http://portal.example.test/dang-nhap', $credentials + ['_token' => 'deployment-test-token'])
            ->assertRedirect($origin.'/tai-khoan');
        $this->assertAuthenticated();
        $this->get('http://portal.example.test/tai-khoan/giftcode')->assertOk();
        $token = session()->token();
        $this->post('http://portal.example.test/dang-xuat', ['_token' => $token])->assertRedirect($origin);
        $this->assertGuest();
    }
}
