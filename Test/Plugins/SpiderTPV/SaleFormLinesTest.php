<?php

namespace FacturaScripts\Test\Plugins\SpiderTPV;

use FacturaScripts\Plugins\SpiderTPV\Lib\SpiderTPV\SaleForm;
use PHPUnit\Framework\TestCase;

class SaleFormLinesTest extends TestCase
{
    public function testFormHasLinesRequiresADescription(): void
    {
        $this->assertFalse(SaleForm::formHasLines(['linesCart' => 0]));
        $this->assertFalse(SaleForm::formHasLines(['linesCart' => 2]));
        $this->assertFalse(SaleForm::formHasLines(['linesCart' => 1, 'descripcion_1' => '   ']));
        $this->assertTrue(SaleForm::formHasLines([
            'linesCart' => 2,
            'descripcion_2' => 'Gomita',
        ]));
    }
}
