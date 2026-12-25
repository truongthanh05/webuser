<?php

namespace Tests\Feature;

use App\Services\GuideRepository;
use Tests\TestCase;

class GuideContentTest extends TestCase
{
    public function test_every_paragraph_list_and_table_from_the_twenty_source_sections_is_published(): void
    {
        $source = str_replace("\r\n", "\n", file_get_contents(base_path('content/sources/huong-dan-2026-12-07.md')));
        $sections = preg_split('/^## \d+\. [^\n]+\n/m', $source);
        array_shift($sections);
        $this->assertCount(20, $sections);

        $mapping = [1 => [1], 2 => [3], 3 => [4, 5], 4 => [6], 5 => [7], 6 => [8], 7 => [9], 8 => [11], 9 => [12], 10 => [13], 11 => [10], 12 => [14], 13 => [17], 14 => [18], 15 => [19], 16 => [20], 17 => [21], 18 => [22], 19 => [23], 20 => [24]];
        $articles = app(GuideRepository::class)->all()->keyBy('id');
        foreach ($sections as $index => $section) {
            $number = $index + 1;
            $published = collect($mapping[$number])->map(fn ($id) => $articles[$id]['markdown'])->implode("\n\n");
            foreach (preg_split('/\n\s*\n/', trim($section)) as $block) {
                if (preg_match('/^### /', $block)) { continue; }
                $this->assertStringContainsString(trim($block), $published, 'Missing content in source section '.$number);
            }
        }
    }

    public function test_guide_links_icons_categories_and_update_dates_are_valid(): void
    {
        $repository = app(GuideRepository::class);
        $articles = $repository->all();
        $this->assertCount(30, $articles);
        $this->assertCount(30, $articles->pluck('slug')->unique());
        foreach ($articles as $article) {
            $this->assertFileExists(public_path('images/game/'.$article['image']));
            $this->assertTrue($repository->categories()->has($article['category']));
            $this->assertSame(match ($article['id']) { 7, 27, 28, 29, 30 => '2026-12-25', 26 => '2026-12-15', 25 => '2026-12-08', default => '2026-12-07' }, $article['updated_at']);
            $rendered = $repository->render($article['markdown']);
            if ($article['id'] !== 16) { $this->assertNotEmpty($rendered['toc']); }
            preg_match_all('~href="/cam-nang/([^"#?]+)~', $rendered['html'], $links);
            foreach ($links[1] as $slug) {
                $this->assertTrue($articles->contains('slug', $slug), 'Broken guide link: '.$slug);
            }
        }
    }

    public function test_new_systems_can_be_browsed_searched_and_read_by_guests(): void
    {
        foreach ([
            'noi-tai' => 'Đá Ngũ Sắc',
            'che-tao-nang-cap-boi' => 'Phân rã đá',
            'chan-menh' => 'Ngục Xiền Xích',
            'vong-quay-thuong-de' => 'Rương phụ',
            'bang-hoi' => 'Capsule Bang Hội',
            'doanh-trai' => 'Lính Canh',
            'ban-do-kho-bau' => '110 cấp',
            'ngoc-rong-dieu-uoc' => 'Điều ước khác',
        ] as $slug => $content) {
            $this->get('/cam-nang/'.$slug)->assertOk()->assertSee($content)->assertSee('07/12/2026');
            $this->assertGuest();
        }
        $this->get('/cam-nang?category=bang-hoi')->assertOk()->assertSee('4 bài viết');
        $this->get('/cam-nang?q=Huyet+An+Gohan')->assertOk()->assertSee('Đệ Gohan');
        $this->get('/cam-nang?q=phap+ban+khong+ton+tai')->assertOk()->assertSee('Chưa tìm thấy bài phù hợp');
        $this->get('/hoi-dap')->assertOk()->assertSee('24 câu hỏi')->assertSee('Chân Mệnh')->assertSee('Bản Đồ Kho Báu');
    }

    public function test_power_guide_is_featured_and_searchable_with_all_nine_skill_totals(): void
    {
        foreach (['/', '/cam-nang', '/dien-dan'] as $url) {
            $this->get($url)->assertOk()
                ->assertSeeInOrder(['Sự kiện Noel', 'Chọn sư phụ', 'Lộ trình khởi đầu'])
                ->assertSee('power-row')->assertSee('player-notice.js')
                ->assertSee('đăng ký tối đa 3 tài khoản')->assertSee('đăng nhập tối đa 5 tài khoản')
                ->assertSee('kiếm Hồng Ngọc');
        }
        $this->get('/cam-nang?q=Pikkoro+Daimao')->assertOk()->assertSee('Chọn sư phụ');
        $guide = $this->get('/cam-nang/su-phu-va-nac-suc-manh')->assertOk();
        $guide->assertSeeInOrder([
            'Kaioken', '+534,92%', 'Dịch chuyển → Kame', '+700%', 'Quả cầu Kênh Khí', '+620%',
            'Liên Hoàn', '+441,2%', 'Masenko', '+1.134,85%', 'Đẻ trứng', '549%', 'sức đánh của chủ',
            'Tự phát nổ', '942%', 'HP tối đa', 'Antomic', '+802,14%', 'Hóa khỉ → Galick', '+428%',
        ])->assertDontSee('+549%')->assertDontSee('+942%');
        $paths = require base_path('content/power-paths.php');
        foreach ($paths as $planet) {
            $this->assertCount(3, $planet['skills']);
            foreach ($planet['skills'] as $skill) {
                $this->assertFileExists(public_path('images/game/'.$skill['icon'].'.png'));
                $guide->assertSee($skill['set'])->assertSee($skill['passive']);
            }
        }
    }

    public function test_update_guides_and_compact_ticker_are_available_to_guests(): void
    {
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Thông báo cập nhật phiên bản mới', 'Sự kiện Noel', 'Chọn sư phụ', 'Pet Rồng Nhí', 'Thần Ấn', 'Nội tại Tài Lộc'])
            ->assertDontSee('notice-toggle')->assertDontSee('notice-label');
        $this->get('/thong-bao')->assertOk()->assertSee('cap-nhat-phien-ban-moi')->assertSee('pet-rong-nhi')->assertSee('than-an')->assertSee('noi-tai-tai-loc');
        $this->get('/cam-nang/cap-nhat-phien-ban-moi')->assertOk()->assertSee('Cánh Sấm Sét Hoàng Kim')->assertSee('Biệt đội Mũ Rơm')->assertSee('38 khu');
        $this->get('/cam-nang/pet-rong-nhi')->assertOk()->assertSeeInOrder(['90%', '80%', '65%', '50%', '35%', '20%'])->assertSee('Thẻ Khai Ấn');
        $this->get('/cam-nang/than-an')->assertOk()->assertSee('80 tỷ sức mạnh')->assertSee('5,5 tỷ')->assertSee('Ấn III')->assertSee('45 hiệu ứng');
        $this->get('/cam-nang/noi-tai-tai-loc')->assertOk()->assertSee('10.000 Coin')->assertSee('75 mảnh')->assertSee('không áp dụng cho boss');
        $this->get('/cam-nang?q=bot+tinh+luyen')->assertOk()->assertSee('Thần Ấn');
    }

    public function test_obsolete_rates_costs_and_unimplemented_upgrade_claims_are_removed(): void
    {
        $all = app(GuideRepository::class)->all()->pluck('markdown')->implode("\n");
        foreach (['Capsule Bạc 5%', 'Capsule Vàng 0,5%', 'Mỗi Capsule quay riêng 10%', '1.378 triệu', 'nấc II đến X chỉ xét cấp chuyển sinh và vàng', 'Thời gian bùa đệ chỉ giảm khi online', 'không có nghĩa đã mở một công thức rèn đầy đủ'] as $obsolete) {
            $this->assertStringNotContainsString($obsolete, $all);
        }
        $this->get('/cam-nang/su-phu-va-nac-suc-manh')->assertOk()->assertSee('Tinh Hoa Đột Phá')->assertSee('Zamasus');
        $this->get('/cam-nang/cay-suc-manh-tiem-nang')->assertOk()->assertSee('50 tỷ')->assertSee('HP thực đánh mất');
    }
}
