<?php

namespace Tests\Feature;

use App\Services\GuideRepository;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_public_pages_work_without_any_database_query(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });
        foreach (['/', '/cam-nang', '/dien-dan', '/hoi-dap', '/tai-game', '/thong-bao', '/ho-tro', '/chinh-sach', '/up', '/sitemap.xml'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->assertSame([], $queries);
    }

    public function test_all_updated_articles_render_with_valid_toc_and_no_private_appendix(): void
    {
        $repository = app(GuideRepository::class);
        $this->assertCount(25, $repository->all());
        foreach ($repository->all() as $article) {
            $this->get('/cam-nang/'.$article['slug'])->assertOk()->assertSee($article['title'])->assertDontSee('SRC_NRO/src/')->assertDontSee('Phụ lục dành cho chủ server');
            $rendered = $repository->render($article['markdown']);
            foreach ($rendered['toc'] as $item) {
                $this->assertNotEmpty($item['id']);
                $this->assertStringContainsString('id="'.$item['id'].'"', $rendered['html']);
            }
        }
    }

    public function test_search_works_without_accents_and_filters_before_paginating(): void
    {
        $this->get('/cam-nang?q=chuyen+sinh&category=suc-manh')->assertOk()->assertSee('2 bài viết')->assertSee('Chọn sư phụ');
        $this->get('/cam-nang?category=de-tu')->assertOk()->assertSee('4 bài viết');
        $this->get('/cam-nang?page=2')->assertOk()->assertSee('Pha lê hóa')->assertDontSee('Nên đọc đầu tiên');
        $this->get('/cam-nang?q=zzzzzzzzzzzz')->assertOk()->assertSee('Chưa tìm thấy bài phù hợp');
    }

    public function test_user_supplied_search_is_escaped_and_unsafe_links_are_not_rendered(): void
    {
        $this->get('/cam-nang?q='.urlencode('"><script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $rendered = app(GuideRepository::class)->render('<script>alert(1)</script>' . "\n\n" . '[bad](javascript:alert%281%29)');
        $this->assertStringNotContainsString('<script>', $rendered['html']);
        $this->assertStringNotContainsString('href="javascript:', $rendered['html']);
    }

    public function test_downloads_wait_for_release_and_only_two_contacts_are_shown(): void
    {
        $this->get('/tai-game')->assertOk()->assertSee('APK')->assertSee('iOS')->assertSee('PC')->assertSee('Đang cập nhật')->assertSee('Chưa hỗ trợ')->assertSee('aria-disabled="true"', false)->assertDontSee('download="', false);
        $this->get('/ho-tro')->assertOk()->assertSee('https://zalo.me/g/hiuutmdymhjhamkchmbh')->assertSee('https://t.me/Thuyenkhongchim')->assertDontSee('Box Zalo 2')->assertDontSee('Fanpage NROVIPXYZ')->assertDontSee('Box Discord');
    }

    public function test_real_content_rules_and_faq_count_are_preserved(): void
    {
        $repository = app(GuideRepository::class);
        $this->assertCount(24, $repository->faqs());
        $this->get('/')->assertOk()->assertSee('Thỏ Đại Ca')->assertSee('Nhiệm vụ đầu')->assertSee('Thiên Sứ · Hủy Diệt · Cực Hạn');
        $this->get('/cam-nang/chuyen-sinh')->assertOk()->assertSee('kể cả thất bại');
        $this->get('/cam-nang/set-kich-hoat-capsule')->assertOk()->assertSee('Thỏ Đại Ca')->assertSee('Một Capsule cho một món')->assertDontSee('0,5%');
        $this->get('/cam-nang/de-tu-va-trung-vip')->assertOk()->assertSee('Đệ cũ bị thay toàn bộ');
    }

    public function test_unknown_routes_return_a_real_404_and_security_headers_are_set(): void
    {
        $this->get('/cam-nang/khong-ton-tai')->assertNotFound()->assertSee('Có vẻ bạn đã lạc đường');
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Content-Security-Policy');
        $this->get('/sitemap.xml')->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee('/cam-nang/lo-trinh-khoi-dau');
    }
}
