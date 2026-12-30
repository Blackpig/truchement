<?php

arch('no debugging calls')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->each->not->toBeUsed();

arch('the core does not depend on Filament')
    ->expect('BlackpigCreatif\Truchement')
    ->not->toUse('Filament')
    ->ignoring(['BlackpigCreatif\Truchement\Filament', 'BlackpigCreatif\Truchement\TruchementServiceProvider']);
