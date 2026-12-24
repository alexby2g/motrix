<?php

namespace Tests\Feature;

use App\Models\Mototaxista;
use App\Models\Pasajero;
use App\Models\Persona;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\AsignacionConductorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MotrixSolicitudAsignacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $pdo = DB::connection()->getPdo();

        if (method_exists($pdo, 'sqliteCreateFunction')) {
            $pdo->sqliteCreateFunction(
                'LEAST',
                static fn (...$values) => min($values),
                -1
            );

            $pdo->sqliteCreateFunction(
                'GREATEST',
                static fn (...$values) => max($values),
                -1
            );

            $pdo->sqliteCreateFunction(
                'RADIANS',
                static fn ($value) => deg2rad((float) $value),
                1
            );

            $pdo->sqliteCreateFunction(
                'COS',
                static fn ($value) => cos((float) $value),
                1
            );

            $pdo->sqliteCreateFunction(
                'SIN',
                static fn ($value) => sin((float) $value),
                1
            );

            $pdo->sqliteCreateFunction(
                'ACOS',
                static fn ($value) => acos((float) $value),
                1
            );
        }
    }

    public function test_un_segundo_conductor_no_puede_proponer_tarifa_a_una_solicitud_reservada_a_otro(): void
    {
        $pasajero = $this->crearPasajero();

        [$paul] = $this->crearConductor(
            'Paul',
            'Prueba',
            'PAUL-001',
            '70001011'
        );

        [$manuel, $usuarioManuel] = $this->crearConductor(
            'Manuel',
            'Prueba',
            'MANUEL-001',
            '70001012'
        );

        $this->aceptarLegal($usuarioManuel);

        Event::fake();

        $solicitud = $this->crearSolicitud(
            $pasajero,
            $paul
        );

        Sanctum::actingAs($usuarioManuel);

        $this->postJson(
            "/api/conductor/solicitudes/{$solicitud->id}/proponer-tarifa",
            ['precio' => 10]
        )->assertForbidden();

        $this->assertDatabaseHas('solicitudes', [
            'id' => $solicitud->id,
            'estado' => 'Buscando conductor',
            'mototaxista_id' => $paul->id,
        ]);

        $this->assertDatabaseMissing('solicitudes', [
            'id' => $solicitud->id,
            'mototaxista_id' => $manuel->id,
        ]);

        $this->assertDatabaseCount('servicios', 0);
    }

    public function test_despues_de_enviar_una_oferta_otro_conductor_no_puede_proponer_tarifa(): void
    {
        $pasajero = $this->crearPasajero();

        [$paul, $usuarioPaul] = $this->crearConductor(
            'Paul',
            'Prueba',
            'PAUL-002',
            '70001021'
        );

        [$manuel, $usuarioManuel] = $this->crearConductor(
            'Manuel',
            'Prueba',
            'MANUEL-002',
            '70001022'
        );

        $this->aceptarLegal($usuarioPaul);
        $this->aceptarLegal($usuarioManuel);

        Event::fake();

        $solicitud = $this->crearSolicitud(
            $pasajero,
            $paul
        );

        Sanctum::actingAs($usuarioPaul);

        $this->postJson(
            "/api/conductor/solicitudes/{$solicitud->id}/proponer-tarifa",
            ['precio' => 12]
        )->assertOk();

        $this->assertDatabaseHas('solicitudes', [
            'id' => $solicitud->id,
            'estado' => 'Oferta enviada',
            'mototaxista_id' => $paul->id,
        ]);

        Sanctum::actingAs($usuarioManuel);

        $this->postJson(
            "/api/conductor/solicitudes/{$solicitud->id}/proponer-tarifa",
            ['precio' => 15]
        )->assertForbidden();

        $this->assertDatabaseHas('solicitudes', [
            'id' => $solicitud->id,
            'estado' => 'Oferta enviada',
            'mototaxista_id' => $paul->id,
        ]);

        $this->assertDatabaseMissing('solicitudes', [
            'id' => $solicitud->id,
            'mototaxista_id' => $manuel->id,
        ]);

        $this->assertSame(
            0,
            (int) DB::table('servicios')
                ->where('id_solicitud', $solicitud->id)
                ->count()
        );
    }

    public function test_si_el_conductor_no_responde_en_45_segundos_se_reasigna_al_siguiente(): void
    {
        $inicio = Carbon::create(
            2026,
            9,
            11,
            19,
            0,
            0,
            'UTC'
        );

        Carbon::setTestNow($inicio);

        try {
            $pasajero = $this->crearPasajero();

            [$paul] = $this->crearConductor(
                'Paul',
                'Timeout',
                'PAUL-003',
                '70001031'
            );

            [$manuel] = $this->crearConductor(
                'Manuel',
                'Timeout',
                'MANUEL-003',
                '70001032'
            );

            $solicitud = $this->crearSolicitud(
                $pasajero,
                $paul
            );

            /** @var AsignacionConductorService $servicio */
            $servicio = app(AsignacionConductorService::class);

            $servicio->registrarSeguimientoAsignacion(
                $solicitud->id,
                $paul->id
            );

            Carbon::setTestNow(
                $inicio->copy()->addSeconds(44)
            );

            $antesDelTimeout = $servicio
                ->revisarAsignacionPendiente($solicitud->id);

            $this->assertSame(
                'esperando_respuesta',
                $antesDelTimeout['motivo']
            );
            $this->assertFalse($antesDelTimeout['cambio']);

            $this->assertDatabaseHas('solicitudes', [
                'id' => $solicitud->id,
                'estado' => 'Buscando conductor',
                'mototaxista_id' => $paul->id,
            ]);

            Carbon::setTestNow(
                $inicio->copy()->addSeconds(46)
            );

            $despuesDelTimeout = $servicio
                ->revisarAsignacionPendiente($solicitud->id);

            $this->assertTrue($despuesDelTimeout['cambio']);
            $this->assertSame(
                'timeout_reasignado',
                $despuesDelTimeout['motivo']
            );
            $this->assertNotNull(
                $despuesDelTimeout['conductor']
            );
            $this->assertSame(
                $manuel->id,
                (int) $despuesDelTimeout['conductor']->id
            );

            $this->assertDatabaseHas('solicitudes', [
                'id' => $solicitud->id,
                'estado' => 'Buscando conductor',
                'mototaxista_id' => $manuel->id,
            ]);

            $this->assertDatabaseMissing('solicitudes', [
                'id' => $solicitud->id,
                'mototaxista_id' => $paul->id,
            ]);

            $this->assertDatabaseCount('servicios', 0);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_panel_conductor_recibe_contador_de_45_segundos_y_reasigna_al_vencer(): void
    {
        $inicio = Carbon::create(
            2026,
            9,
            11,
            20,
            0,
            0,
            'UTC'
        );

        Carbon::setTestNow($inicio);

        try {
            $pasajero = $this->crearPasajero();

            [$paul, $usuarioPaul] = $this->crearConductor(
                'Paul',
                'Panel',
                'PAUL-004',
                '70001041'
            );

            [$manuel] = $this->crearConductor(
                'Manuel',
                'Panel',
                'MANUEL-004',
                '70001042'
            );

            $this->aceptarLegal($usuarioPaul);
            Event::fake();

            $solicitud = $this->crearSolicitud(
                $pasajero,
                $paul
            );

            /** @var AsignacionConductorService $servicio */
            $servicio = app(AsignacionConductorService::class);

            $servicio->registrarSeguimientoAsignacion(
                $solicitud->id,
                $paul->id
            );

            Carbon::setTestNow(
                $inicio->copy()->addSeconds(5)
            );

            Sanctum::actingAs($usuarioPaul);

            $respuesta = $this->getJson(
                '/api/conductor/solicitudes-disponibles'
            )->assertOk();

            $respuesta
                ->assertJsonPath('0.id', $solicitud->id)
                ->assertJsonPath('0.segundos_respuesta_total', 45)
                ->assertJsonPath('0.segundos_respuesta_restantes', 40);

            $this->assertNotEmpty(
                $respuesta->json('0.respuesta_expira_en')
            );

            Carbon::setTestNow(
                $inicio->copy()->addSeconds(46)
            );

            $this->getJson(
                '/api/conductor/solicitudes-disponibles'
            )
                ->assertOk()
                ->assertExactJson([]);

            $this->assertDatabaseHas('solicitudes', [
                'id' => $solicitud->id,
                'estado' => 'Buscando conductor',
                'mototaxista_id' => $manuel->id,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }


    public function test_asigna_al_conductor_mas_cercano_aunque_este_a_mas_de_cuatro_kilometros(): void
    {
        $pasajero = $this->crearPasajero();
        [$conductorCercano] = $this->crearConductor(
            'Cercano',
            'Global',
            'CERCA-001',
            '70001051'
        );
        [$conductorLejano] = $this->crearConductor(
            'Lejano',
            'Global',
            'LEJOS-001',
            '70001052'
        );

        // Aproximadamente 8 km del origen: supera el antiguo radio de 4 km.
        $conductorLejano->latitud = -14.8333000;
        $conductorLejano->longitud = -64.8260000;
        $conductorLejano->save();

        $solicitud = $this->crearSolicitud($pasajero, $conductorCercano);
        $solicitud->mototaxista_id = null;
        $solicitud->estado = 'Pendiente';
        $solicitud->save();

        $asignado = app(AsignacionConductorService::class)
            ->asignarConductorMasCercano($solicitud->id);

        $this->assertNotNull($asignado);
        $this->assertSame($conductorCercano->id, $asignado->id);
    }

    public function test_busqueda_global_no_descarta_a_un_conductor_activo_a_mas_de_cuatro_kilometros(): void
    {
        $pasajero = $this->crearPasajero();
        [$conductor] = $this->crearConductor(
            'Distante',
            'Global',
            'DIST-001',
            '70001053'
        );
        $conductor->latitud = -14.8333000;
        $conductor->longitud = -64.8260000;
        $conductor->save();

        $solicitud = $this->crearSolicitud($pasajero, $conductor);
        $solicitud->mototaxista_id = null;
        $solicitud->estado = 'Pendiente';
        $solicitud->save();

        $asignado = app(AsignacionConductorService::class)
            ->asignarConductorMasCercano($solicitud->id);

        $this->assertSame($conductor->id, $asignado?->id);
        $this->assertDatabaseHas('solicitudes', [
            'id' => $solicitud->id,
            'mototaxista_id' => $conductor->id,
            'estado' => 'Buscando conductor',
        ]);
    }


    public function test_una_actualizacion_gps_en_segundo_plano_reasigna_si_el_conductor_no_responde(): void
    {
        $inicio = Carbon::create(2026, 9, 11, 21, 0, 0, 'UTC');
        Carbon::setTestNow($inicio);

        try {
            $pasajero = $this->crearPasajero();
            [$paul, $usuarioPaul] = $this->crearConductor(
                'Paul',
                'SegundoPlano',
                'PAUL-BG-001',
                '70001061'
            );
            [$manuel] = $this->crearConductor(
                'Manuel',
                'SegundoPlano',
                'MANUEL-BG-001',
                '70001062'
            );

            $this->aceptarLegal($usuarioPaul);
            Event::fake();

            $solicitud = $this->crearSolicitud($pasajero, $paul);
            $servicio = app(AsignacionConductorService::class);
            $servicio->registrarSeguimientoAsignacion(
                $solicitud->id,
                $paul->id
            );

            Carbon::setTestNow($inicio->copy()->addSeconds(46));
            Sanctum::actingAs($usuarioPaul);

            $this->patchJson('/api/conductor/ubicacion', [
                'latitud' => -14.8333000,
                'longitud' => -64.9000000,
            ])->assertOk();

            $this->assertDatabaseHas('solicitudes', [
                'id' => $solicitud->id,
                'estado' => 'Buscando conductor',
                'mototaxista_id' => $manuel->id,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }


    public function test_el_conductor_puede_cancelar_y_queda_disponible_nuevamente(): void
    {
        $pasajero = $this->crearPasajero();
        [$conductor, $usuarioConductor] = $this->crearConductor(
            'Conductor',
            'Cancelacion',
            'CANCEL-001',
            '70001071'
        );
        $usuarioPasajero = User::factory()->create([
            'name' => 'Pasajero Prueba',
            'nickname' => '70001001',
            'email' => 'pasajero.cancelacion@motrix.test',
            'role' => 'pasajero',
            'mototaxista_id' => null,
            'pasajero_id' => $pasajero->id,
            'persona_id' => $pasajero->id_persona,
            'federacion_id' => null,
            'sindicato_id' => null,
        ]);

        $this->aceptarLegal($usuarioConductor);
        $this->aceptarLegal($usuarioPasajero);
        Event::fake();

        $solicitud = $this->crearSolicitud($pasajero, $conductor);

        Sanctum::actingAs($usuarioConductor);
        $this->postJson(
            "/api/conductor/solicitudes/{$solicitud->id}/proponer-tarifa",
            ['precio' => 12]
        )->assertOk();

        Sanctum::actingAs($usuarioPasajero);
        $this->postJson(
            "/api/pasajero/solicitudes/{$solicitud->id}/oferta/aceptar"
        )->assertOk();

        Sanctum::actingAs($usuarioConductor);
        $this->putJson(
            "/api/conductor/solicitudes/{$solicitud->id}/estado",
            [
                'estado' => 'Cancelado',
                'motivo_cancelacion' => 'Prueba de cancelación',
            ]
        )->assertOk();

        $this->assertDatabaseHas('solicitudes', [
            'id' => $solicitud->id,
            'estado' => 'Cancelado',
            'motivo_cancelacion' => 'Prueba de cancelación',
        ]);

        $this->assertDatabaseHas('mototaxistas', [
            'id' => $conductor->id,
            'disponible' => true,
        ]);

        $this->assertDatabaseHas('servicios', [
            'id_solicitud' => $solicitud->id,
            'id_mototaxista' => $conductor->id,
            'estado' => 'Cancelado',
        ]);
    }


    public function test_asigna_a_conductor_activo_sin_coordenadas_si_no_hay_otro_con_gps(): void
    {
        $pasajero = $this->crearPasajero();
        [$conductor] = $this->crearConductor(
            'Activo',
            'SinGps',
            'GPS-NULL-001',
            '70001091'
        );

        $conductor->latitud = null;
        $conductor->longitud = null;
        $conductor->save();

        $solicitud = $this->crearSolicitud($pasajero, $conductor);
        $solicitud->mototaxista_id = null;
        $solicitud->estado = 'Pendiente';
        $solicitud->save();

        $asignado = app(AsignacionConductorService::class)
            ->asignarConductorMasCercano($solicitud->id);

        $this->assertNotNull($asignado);
        $this->assertSame($conductor->id, $asignado->id);
        $this->assertDatabaseHas('solicitudes', [
            'id' => $solicitud->id,
            'mototaxista_id' => $conductor->id,
            'estado' => 'Buscando conductor',
        ]);
    }

    private function aceptarLegal(User $usuario): void
    {
        Sanctum::actingAs($usuario);

        $this->postJson('/api/legal/accept', [
            'accepted_terms' => true,
            'accepted_privacy' => true,
            'terms_version' => '1.0',
            'privacy_version' => '1.0',
            'channel' => 'web',
        ])->assertOk();
    }

    private function crearPasajero(): Pasajero
    {
        $persona = Persona::query()->create([
            'nombre' => 'Pasajero',
            'apellidos' => 'Prueba',
            'telefono' => '70001001',
            'ci' => 'PAS-001',
            'direccion' => 'Trinidad',
        ]);

        return Pasajero::query()->create([
            'email' => 'pasajero.prueba@motrix.test',
            'password' => null,
            'id_persona' => $persona->id,
        ]);
    }

    private function crearConductor(
        string $nombre,
        string $apellido,
        string $ci,
        string $telefono
    ): array {
        $persona = Persona::query()->create([
            'nombre' => $nombre,
            'apellidos' => $apellido,
            'telefono' => $telefono,
            'ci' => $ci,
            'direccion' => 'Trinidad',
        ]);

        $mototaxista = Mototaxista::query()->create([
            'nro_chaleco' => null,
            'codigo_qr' => null,
            'telefono' => $telefono,
            'estado' => 'Activo',
            'documentacion_en_regla' => true,
            'aportes_al_dia' => true,
            'estado_sindical' => 'Habilitado',
            'disponible' => true,
            'latitud' => -14.8333000,
            'longitud' => -64.9000000,
            'ultima_conexion' => Carbon::now('UTC')
                ->format('Y-m-d H:i:s'),
            'id_persona' => $persona->id,
            'id_sindicato' => null,
        ]);

        $usuario = User::factory()->create([
            'name' => "{$nombre} {$apellido}",
            'nickname' => $telefono,
            'email' => strtolower($nombre)
                . '.'
                . strtolower($ci)
                . '@motrix.test',
            'role' => 'conductor',
            'mototaxista_id' => $mototaxista->id,
            'pasajero_id' => null,
            'persona_id' => $persona->id,
            'federacion_id' => null,
            'sindicato_id' => null,
        ]);

        return [$mototaxista, $usuario];
    }

    private function crearSolicitud(
        Pasajero $pasajero,
        Mototaxista $mototaxista
    ): Solicitud {
        return Solicitud::query()->create([
            'origen' => 'Punto de origen de prueba',
            'latitud_origen' => -14.8333000,
            'longitud_origen' => -64.9000000,
            'destino' => 'Punto de destino de prueba',
            'latitud_destino' => -14.8300000,
            'longitud_destino' => -64.8950000,
            'fecha' => Carbon::now('America/La_Paz')
                ->toDateString(),
            'estado' => 'Buscando conductor',
            'id_pasajero' => $pasajero->id,
            'precio' => 6.00,
            'distancia_km' => 1.00,
            'mototaxista_id' => $mototaxista->id,
            'metodo_pago' => 'Efectivo',
            'expira_en' => Carbon::now('UTC')
                ->addMinutes(3)
                ->format('Y-m-d H:i:s'),
        ]);
    }
}
