<?php

namespace Tests\Unit;

use App\Models\Mototaxista;
use PHPUnit\Framework\TestCase;

class MototaxistaUltimaConexionTimezoneTest extends TestCase
{
    public function test_ultima_conexion_se_serializa_como_utc_explicito(): void
    {
        $mototaxista = new Mototaxista();
        $mototaxista->setRawAttributes([
            'ultima_conexion' => '2026-12-24 20:19:00',
        ]);

        $this->assertSame(
            '2026-12-24T20:19:00.000000Z',
            json_decode($mototaxista->toJson(), true)['ultima_conexion']
        );
    }

    public function test_ultima_conexion_nula_se_conserva_como_nula(): void
    {
        $mototaxista = new Mototaxista();
        $mototaxista->setRawAttributes(['ultima_conexion' => null]);

        $this->assertNull($mototaxista->toArray()['ultima_conexion']);
    }
}
