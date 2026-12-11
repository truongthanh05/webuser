<?php
namespace Tests\Feature;
use Tests\TestCase;

class PaymentHttpTest extends TestCase {
    public function test_payment_routes_require_login_and_top_is_public(): void {
        $this->get('/tai-khoan/donate')->assertRedirect('/dang-nhap');
        $this->post('/tai-khoan/doi-coin')->assertRedirect('/dang-nhap');
        $this->get('/tai-khoan/donate/1')->assertRedirect('/dang-nhap');
        $this->get('/top-nap')->assertOk()->assertSee('Top 10 nạp');
    }
    public function test_disabled_webhook_does_not_accept_money(): void {
        config(['payments.enabled'=>false]);
        $this->postJson('/api/webhooks/sepay',[])->assertStatus(503)->assertJson(['success'=>false]);
    }
    public function test_webhook_requires_its_own_secret_and_limits_payload(): void {
        config(['payments.enabled'=>true,'payments.webhook_key'=>str_repeat('a',64)]);
        $this->postJson('/api/webhooks/sepay',[])->assertUnauthorized()->assertJson(['success'=>false]);
        $this->withHeader('Authorization','Apikey '.str_repeat('b',64))->postJson('/api/webhooks/sepay',[])->assertUnauthorized();
        $this->withHeader('Authorization','Apikey '.str_repeat('a',64))->postJson('/api/webhooks/sepay',[])->assertStatus(422);
        $this->withHeader('Authorization','Apikey '.str_repeat('a',64))->postJson('/api/webhooks/sepay',['huge'=>str_repeat('x',66000)])->assertStatus(413);
    }
    public function test_csrf_exception_is_only_for_the_webhook(): void {
        $this->app['env']='csrf-check';config(['payments.enabled'=>true,'payments.webhook_key'=>str_repeat('a',64)]);
        $this->post('/tai-khoan/doi-coin',['sku'=>'bars-10000'])->assertStatus(419);
        $this->withHeader('Authorization','Apikey '.str_repeat('a',64))->postJson('/api/webhooks/sepay',[])->assertStatus(422);
    }
}
