<?php

namespace FacturaScripts\Test\Plugins\SpiderTPV;

use FacturaScripts\Dinamic\Model\TicketPrinter;
use FacturaScripts\Dinamic\Model\TpvTerminal;
use FacturaScripts\Plugins\SpiderTPV\Lib\SpiderTPV\SaleTicket;
use FacturaScripts\Plugins\SpiderTPV\Lib\Tickets\BoxClosure;
use FacturaScripts\Plugins\SpiderTPV\Model\TpvCaja;
use PHPUnit\Framework\TestCase;

class BoxClosureTicketTest extends TestCase
{
    public function testBoxClosureBodyIsBase64EscPosAndKeepsContent(): void
    {
        $caja = new TpvCaja();
        $caja->fechafin = '2026-10-22 15:00:00';
        $caja->nick = 'admin';
        $caja->dineroini = 100.0;
        $caja->ingresos = 50.0;
        $caja->dinerofin = 140.0;
        $caja->totalmovi = -10.0;
        $caja->totaltickets = 50.0;
        $caja->numtickets = 3;
        $caja->observaciones = 'Arqueo de prueba';

        $terminal = new TpvTerminal();
        $terminal->name = 'Caja 1';
        $terminal->coddivisa = 'USD';
        $terminal->codpago = 'CONT';

        $printer = new TicketPrinter();
        $printer->linelen = 48;
        $printer->font_size = 1;

        $entrada = new \stdClass();
        $entrada->codpago = '';
        $entrada->amount = 5.0;

        $salida = new \stdClass();
        $salida->codpago = '';
        $salida->amount = -15.0;

        $body = BoxClosure::buildBody($caja, $terminal, $printer, [$entrada, $salida], [
            'sales' => [
                'CONT' => ['descripcion' => 'Efectivo', 'total' => 40.0],
            ],
            'collections' => [],
            'totals' => [
                'CONT' => ['descripcion' => 'Efectivo', 'total' => 40.0],
            ],
            'received_total' => 40.0,
            'pending' => [
                'descripcion' => 'Pendiente',
                'total' => 10.0,
                'documents' => [
                    ['codigo' => 'FAC1', 'total' => 10.0],
                ],
            ],
        ]);

        $this->assertNotSame('', $body);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9+\/]+=*$/', $body);

        $decoded = base64_decode($body, true);
        $this->assertNotFalse($decoded);
        $this->assertStringContainsString("\x1b", $decoded);
        $this->assertStringContainsString('RESUMEN DE CAJA', $decoded);
        $this->assertStringContainsString('Caja 1', $decoded);
        $this->assertStringContainsString('Efectivo', $decoded);
        $this->assertStringContainsString('FAC1', $decoded);
        $this->assertStringContainsString('Arqueo de prueba', $decoded);
        $this->assertStringContainsString('SALDO NO COBRADO', $decoded);
    }

    public function testOpenDrawerBodyUsesCustomCommandWithoutLosingNullBytes(): void
    {
        $printer = new TicketPrinter();
        $printer->opencommand = '27.112.0.48.255';

        $body = SaleTicket::buildOpenDrawerBody($printer);
        $decoded = base64_decode($body, true);

        $this->assertNotFalse($decoded);
        $this->assertStringContainsString("\x1b\x70\x00\x30\xff", $decoded);
    }

    public function testOpenDrawerBodyFallsBackToEscPosPulse(): void
    {
        $printer = new TicketPrinter();
        $printer->opencommand = '';

        $body = SaleTicket::buildOpenDrawerBody($printer);
        $decoded = base64_decode($body, true);

        $this->assertNotFalse($decoded);
        $this->assertStringContainsString("\x1bp", $decoded);
    }
}
