<?php

namespace Mixality\Reporter\Tests\Fixtures;

use Illuminate\Support\Facades\Blade;

class PageController
{
    public function show(): string
    {
        return Blade::render('<x-mixality-reporter::button />');
    }

    public function boom(): never
    {
        throw new \RuntimeException('tajna sprava');
    }
}
