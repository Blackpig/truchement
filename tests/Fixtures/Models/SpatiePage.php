<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class SpatiePage extends Model
{
    use HasTranslations;

    protected $table = 'pages';

    protected $guarded = [];

    public array $translatable = ['title', 'subtitle'];
}
