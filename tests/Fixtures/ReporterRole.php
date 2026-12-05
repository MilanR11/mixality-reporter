<?php

namespace Mixality\Reporter\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;

class ReporterRole
{
    public function __invoke(Authenticatable $user): ?string
    {
        return 'majiteľ';
    }
}
