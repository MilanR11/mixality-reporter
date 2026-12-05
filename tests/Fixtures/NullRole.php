<?php

namespace Mixality\Reporter\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;

class NullRole
{
    public function __invoke(Authenticatable $user): ?string
    {
        return null;
    }
}
