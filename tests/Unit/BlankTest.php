<?php

use BlackpigCreatif\Truchement\Support\Blank;

it('treats empty values and empty rich text as blank', function (mixed $value): void {
    expect(Blank::check($value))->toBeTrue();
})->with([
    'null' => [null],
    'empty string' => [''],
    'whitespace' => ["  \n\t "],
    'empty paragraph' => ['<p></p>'],
    'nbsp paragraph' => ['<p>&nbsp;</p>'],
    'raw nbsp' => ["<p>\u{00A0}</p>"],
    'line break' => ['<p><br></p>'],
    'zero-width space' => ["<p>\u{200B}</p>"],
    'nested empty markup' => ['<div><p> </p><p><br/></p></div>'],
    'empty array' => [[]],
]);

it('treats text and media as content', function (mixed $value): void {
    expect(Blank::check($value))->toBeFalse();
})->with([
    'text' => ['Été'],
    'zero' => ['0'],
    'integer zero' => [0],
    'false' => [false],
    'rich text' => ['<p>Hello</p>'],
    'image only' => ['<p><img src="a.jpg"></p>'],
    'iframe only' => ['<iframe src="https://example.com"></iframe>'],
    'entity text' => ['<p>&amp;</p>'],
]);
