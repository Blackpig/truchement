<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures\Models;

use BlackpigCreatif\Truchement\Casts\AsLocalised;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'title' => AsLocalised::class,
            'slug' => AsLocalised::class,
            'subtitle' => AsLocalised::class,
            'items' => AsLocalised::structure(),
            'content' => AsLocalised::structure(),
        ];
    }
}
