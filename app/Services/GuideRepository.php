<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

class GuideRepository
{
    public function categories(): Collection
    {
        $catalog = require base_path('content/catalog.php');
        return collect($catalog['categories']);
    }

    public function all(): Collection
    {
        $catalog = require base_path('content/catalog.php');
        return collect($catalog['articles'])->map(function (array $row) use ($catalog) {
            [$id, $slug, $title, $category, $description, $badge, $pinned] = $row;
            $markdown = file_get_contents(base_path(sprintf('content/guides/%02d.md', $id)));
            $paths = $id === 7 ? require base_path('content/power-paths.php') : [];
            $skillText = collect($paths)->flatten()->implode(' ');
            return compact('paths', 'skillText', 'id', 'slug', 'title', 'category', 'description', 'badge', 'pinned', 'markdown') + [
                'category_info' => $catalog['categories'][$category],
                'minutes' => max(2, (int) ceil(Str::wordCount(strip_tags($markdown.' '.$skillText)) / 220)),
                'updated_at' => $row[7] ?? config('portal.content_updated_at'),
                'image' => [1 => '419.png', 2 => '4028.png', 3 => '5005.png', 4 => '5004.png', 5 => '32512.png', 6 => '419.png', 7 => 'kaioken.png', 8 => '6467.png', 9 => '6467.png', 10 => '7993.png', 11 => '2164.png', 12 => '32505.png', 13 => '5004.png', 14 => 'boss.png', 15 => '8618.png', 16 => '419.png', 17 => '32512.png', 18 => '8618.png', 19 => '8618.png', 20 => '4028.png', 21 => '419.png', 22 => 'boss.png', 23 => '5004.png', 24 => '419.png', 25 => '419.png', 26 => 'boss.png',
                    27 => '32512.png', 28 => '28815.png', 29 => '24001.png', 30 => '4028.png',
                ][$id],
            ];
        });
    }

    public function find(string $slug): array
    {
        return $this->all()->firstWhere('slug', $slug) ?? abort(404);
    }

    public function search(string $query = '', string $category = ''): Collection
    {
        $needle = Str::lower(Str::ascii($query));
        return $this->all()->filter(fn (array $article) =>
            (!$category || $article['category'] === $category) &&
            (!$needle || str_contains(Str::lower(Str::ascii($article['title'].' '.$article['description'].' '.$article['markdown'].' '.$article['skillText'])), $needle)))
            ->values();
    }

    public function render(string $markdown): array
    {
        $environment = new Environment([
            'html_input' => 'strip', 'allow_unsafe_links' => false,
            'heading_permalink' => ['symbol' => '', 'insert' => 'after', 'title' => 'Liên kết mục này', 'id_prefix' => 'muc-'],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);
        $environment->addExtension(new HeadingPermalinkExtension);
        $html = (string) (new MarkdownConverter($environment))->convert($markdown);
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $toc = [];
        foreach ($document->getElementsByTagName('h3') as $heading) {
            $anchor = $heading->getElementsByTagName('a')->item(0);
            if ($anchor) {
                $toc[] = ['id' => $anchor->getAttribute('id'), 'title' => trim($heading->textContent)];
            }
        }
        return compact('html', 'toc');
    }

    public function faqs(): Collection
    {
        preg_match_all('/\*\*([^\n]+?)\*\*\s*\n(.+?)(?=\n\s*\*\*|\n---|\z)/su', $this->find('cau-hoi-thuong-gap')['markdown'], $matches, PREG_SET_ORDER);
        return collect($matches)->map(fn ($match) => ['question' => $match[1], 'answer' => trim($match[2])]);
    }
}
