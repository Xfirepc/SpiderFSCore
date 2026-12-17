<?php

namespace FacturaScripts\Test\Core;

use FacturaScripts\Core\Base\TenantMenuPolicy;
use PHPUnit\Framework\TestCase;

final class TenantMenuGuestTest extends TestCase
{
    public function testElMenuPublicoAdmiteUnUsuarioSinIdentificador(): void
    {
        foreach ([null, (object) ['nick' => null], (object) ['nick' => '']] as $invitado) {
            self::assertSame([], TenantMenuPolicy::navigationPages($invitado));
        }
    }
}
