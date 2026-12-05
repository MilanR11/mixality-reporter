<?php

namespace Mixality\Reporter\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;

class ThrowingRole
{
    public function __invoke(Authenticatable $user): ?string
    {
        throw new \LogicException('chyba zákazníka');
    }
}
