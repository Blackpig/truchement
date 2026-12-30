<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures;

use BlackpigCreatif\Truchement\Tests\Fixtures\Models\Page;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\User;
use Illuminate\Database\Seeder;

class WorkbenchSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Claude', 'email' => 'claude@blackpig.eu', 'password' => bcrypt('password')]);

        Page::create([
            'title' => ['en' => 'Summer', 'fr' => 'Été', 'nl' => 'Zomer'],
            'items' => [
                ['image' => 'a.jpg', 'caption' => ['_t' => ['en' => 'Hello', 'fr' => 'Bonjour']], 'ctas' => [
                    ['url' => '/x', 'label' => ['_t' => ['en' => 'Go']]],
                ]],
            ],
            'content' => [
                ['type' => 'text', 'data' => ['heading' => ['_t' => ['en' => 'Intro']], 'body' => ['_t' => ['en' => '<p>Body</p>']]]],
            ],
        ]);
    }
}
