<?php

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Models\Page;
use Workbench\App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Admin', 'password' => 'password']);

        $d = Document::empty()->addRow(Document::newRow([12]))->addRow(Document::newRow([8, 4]));
        [$hero] = array_column($d->rows[0]['children'], 'id');
        [$main, $side] = array_column($d->rows[1]['children'], 'id');
        $d = $d
            ->insertBlock($hero, Document::newBlock('heading', ['text' => 'One page, any site', 'level' => 'h1', 'align' => 'start']))
            ->insertBlock($hero, Document::newBlock('text', ['content' => '<p>These blocks never mention a colour or a font. Switch the page theme and watch them become someone else.</p>']))
            ->insertBlock($hero, Document::newBlock('button', ['label' => 'Get started', 'url' => '#', 'variant' => 'primary', 'align' => 'start']))
            ->insertBlock($main, Document::newBlock('heading', ['text' => 'Why it works', 'level' => 'h2', 'align' => 'start']))
            ->insertBlock($main, Document::newBlock('text', ['content' => '<p>Structure belongs to the package. Appearance belongs to your site.</p>']))
            ->insertBlock($side, Document::newBlock('button', ['label' => 'Read the docs', 'url' => '#', 'variant' => 'outline', 'align' => 'start']));

        Page::query()->firstOrCreate(['slug' => 'home'], ['title' => 'Home', 'status' => 'published', 'content' => $d]);
    }
}
