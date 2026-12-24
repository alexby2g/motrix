<template>
  <q-page
    :class="[
      vistaConductorMovil ? 'q-pa-sm bg-grey-2 motrix-conductor-page' : 'q-pa-md bg-grey-2 motrix-conductor-page',
      { 'motrix-driver-trip-page': vistaConductorMovil && tieneViajeActivo }
    ]"
  >
    <!-- ENCABEZADO -->
    <q-card v-if="!(vistaConductorMovil && tieneViajeActivo)" class="bg-primary text-white border-radius-lg shadow-2 q-mb-md">
      <q-card-section class="row items-center q-col-gutter-md">
        <div class="col">
          <div class="row items-center no-wrap">
            <div class="panel-motrix-logo q-mr-md"><img src="/motrix-logo-oficial.png" alt="MOTRIX" /></div>

            <div class="min-width-zero">
              <div class="text-h6 text-bold">
                Panel Mototaxista
              </div>

              <div class="text-caption text-blue-1 ellipsis">
                {{ nombreMototaxista }}
              </div>
            </div>
          </div>
        </div>

        <div class="col-auto">
          <q-btn
            flat
            round
            icon="refresh"
            :loading="loading"
            @click="cargarTodo(true)"
          >
            <q-tooltip>Actualizar panel</q-tooltip>
          </q-btn>
        </div>
      </q-card-section>
    </q-card>

    <!-- ESTADO DEL CONDUCTOR -->
    <q-card v-if="!(vistaConductorMovil && tieneViajeActivo)" class="border-radius-lg shadow-1 q-mb-md motrix-conductor-estado">
      <q-card-section>
        <div class="row items-center q-col-gutter-md">
          <div class="col-12 col-sm">
            <div class="row items-center no-wrap">
              <q-avatar
                :color="estadoConductorColor"
                text-color="white"
                :icon="estadoConductorIcono"
                size="48px"
                class="q-mr-md"
              />

              <div>
                <div class="text-subtitle1 text-weight-bold text-grey-9">
                  {{ estadoConductorTexto }}
                </div>

                <div class="text-caption text-grey-6">
                  {{ estadoConductorDescripcion }}
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-auto">
            <div class="row items-center justify-between no-wrap">
              <span
                class="text-body2 text-weight-medium q-mr-md"
                :class="disponible ? 'text-positive' : 'text-grey-7'"
              >
                {{ disponible ? 'En línea' : 'Fuera de línea' }}
              </span>

              <q-toggle
                :model-value="disponible"
                color="positive"
                checked-icon="check"
                unchecked-icon="power_settings_new"
                size="lg"
                :disable="tieneViajeActivo || cambiandoDisponibilidad"
                @update:model-value="cambiarDisponibilidad"
              />
            </div>
          </div>
        </div>

        <q-separator class="q-my-md" />

        <div class="row q-col-gutter-sm">
          <div class="col-12 col-sm-6">
            <div class="status-info-box">
              <q-icon name="gps_fixed" :color="gpsColor" size="22px" />

              <div>
                <div class="text-caption text-grey-6">Ubicación GPS</div>
                <div
                  class="text-body2 text-weight-medium"
                  :class="`text-${gpsColor}`"
                >
                  {{ gpsTexto }}
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6">
            <div class="status-info-box">
              <q-icon name="schedule" color="primary" size="22px" />

              <div>
                <div class="text-caption text-grey-6">Última conexión</div>
                <div class="text-body2 text-weight-medium text-grey-9">
                  {{ formatearUltimaConexion(mototaxista?.ultima_conexion) }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- VIAJE ACTIVO EN CELULAR: mapa visible desde el primer segundo.
         Las acciones llaman a los mismos metodos del flujo original. -->
    <section v-if="vistaConductorMovil && tieneViajeActivo" class="motrix-driver-live" aria-label="Viaje activo del mototaxista">
      <div class="motrix-driver-map-stage">
        <div id="mapa-navegacion-conductor" class="mapa-navegacion motrix-driver-map-canvas" />
        <div class="motrix-driver-map-status">
          <q-icon name="two_wheeler" size="19px" color="positive" />
          <div class="min-width-zero">
            <div class="text-weight-bold">Viaje #{{ viajeActivo.id }}</div>
            <div class="text-caption">{{ viajeActivo.estado }} · {{ proveedorMapaConductor }}</div>
          </div>
          <q-btn flat dense round icon="refresh" aria-label="Actualizar viaje" :loading="loading" @click="cargarTodo(true)" />
        </div>
        <div class="motrix-driver-map-controls">
          <q-btn round unelevated icon="bug_report" color="white" text-color="green-9"
            aria-label="Diagnóstico de Google Maps" @click="mostrarDiagnosticoConductor" />
          <q-btn round unelevated :icon="seguimientoAutomaticoMapa ? 'gps_fixed' : 'gps_off'"
            :color="seguimientoAutomaticoMapa ? 'positive' : 'grey-7'" text-color="white"
            :aria-label="seguimientoAutomaticoMapa ? 'Seguimiento automático activado' : 'Seguimiento automático pausado'"
            @click="alternarSeguimientoMapa" />
          <q-btn round unelevated icon="my_location" color="white" text-color="green-9"
            aria-label="Volver a seguir mi ubicación" @click="centrarMapaNavegacion" />
          <q-btn v-if="!esAppNativa" round unelevated icon="layers" color="white" text-color="green-9"
            :loading="cambiandoMapa" :aria-label="usarMapaAlternativo ? 'Usar Google Maps' : 'Usar mapa alternativo'"
            @click="cambiarProveedorMapaConductor" />
        </div>
        <div v-if="!ubicacionConductorDisponible" class="motrix-driver-gps-alert">
          <q-icon name="gps_off" size="19px" />
          Esperando GPS. Activa la ubicación del teléfono.
        </div>
        <div class="motrix-driver-map-legend">
          <span><i class="motrix-driver-dot motrix-driver-dot--blue" /> Tú</span>
          <span><i class="motrix-driver-dot motrix-driver-dot--green" /> Pasajero</span>
          <span><i class="motrix-driver-dot motrix-driver-dot--red" /> Destino</span>
        </div>
      </div>

      <div class="motrix-driver-sheet">
        <div class="motrix-driver-handle" />
        <div class="motrix-driver-sheet-scroll">
          <div class="motrix-driver-trip-title">
            <div class="min-width-zero">
              <div class="motrix-driver-eyebrow">{{ tituloNavegacion }}</div>
              <div class="motrix-driver-passenger">{{ getPasajeroNombre(viajeActivo) }}</div>
            </div>
            <div class="motrix-driver-fare">{{ formatearMonto(viajeActivo.precio) }}</div>
          </div>

          <div class="motrix-driver-places">
            <div class="motrix-driver-place"><q-icon name="radio_button_checked" color="positive" size="19px" />
              <span class="ellipsis">{{ viajeActivo.origen || 'Punto de recogida sin registrar' }}</span></div>
            <div class="motrix-driver-place"><q-icon name="location_on" color="negative" size="19px" />
              <span class="ellipsis">{{ viajeActivo.destino || 'Destino sin registrar' }}</span></div>
          </div>
          <div class="motrix-driver-metrics">
            <span><q-icon name="route" color="green-8" /> {{ distanciaNavegacionTexto }}</span>
            <span><q-icon name="schedule" color="orange-8" /> {{ tiempoNavegacionTexto }}</span>
            <span><q-icon name="payments" color="green-8" /> {{ viajeActivo.metodo_pago || 'Pago por confirmar' }}</span>
          </div>
          <div v-if="navegacionError" class="motrix-driver-route-warning">
            {{ navegacionError }} Puedes utilizar el icono de capas del mapa para cambiar de proveedor.
          </div>

          <div v-if="incidenciaActiva" class="motrix-driver-incident">
            <q-icon name="warning" color="negative" /> Incidencia {{ incidenciaActiva.codigo || '' }}: {{ incidenciaActiva.estado }}
          </div>
          <div class="motrix-driver-contact-row">
            <LlamadaPrivadaPrueba
              v-if="['Aceptado','Llegó','En Curso'].includes(viajeActivo.estado)"
              :viaje-id="viajeActivo.id" :estado="viajeActivo.estado" class="motrix-driver-contact" />
            <ViajeChat
              v-if="['Aceptado','Llegó','En Curso'].includes(viajeActivo.estado)"
              :viaje-id="viajeActivo.id" :estado="viajeActivo.estado" rol="conductor"
              class="motrix-driver-contact" />
          </div>
        </div>

        <div class="motrix-driver-primary-actions">
          <template v-if="viajeActivo.estado === 'Aceptado'">
            <q-btn outline no-caps color="negative" icon="close" label="Cancelar"
              :loading="accionando === `cancelar-${viajeActivo.id}`"
              @click="confirmarCancelacion(viajeActivo)" />
            <q-btn unelevated no-caps color="positive" icon="done_all" label="Llegué"
              :loading="accionando === `llegue-${viajeActivo.id}`"
              @click="marcarLlegada(viajeActivo)" />
          </template>
          <template v-else-if="viajeActivo.estado === 'Llegó'">
            <q-btn outline no-caps color="negative" icon="close" label="Cancelar"
              :loading="accionando === `cancelar-${viajeActivo.id}`"
              @click="confirmarCancelacion(viajeActivo)" />
            <q-btn unelevated no-caps color="positive" icon="play_arrow" label="Iniciar viaje"
              :loading="accionando === `iniciar-${viajeActivo.id}`"
              @click="iniciarViaje(viajeActivo)" />
          </template>
          <template v-else-if="viajeActivo.estado === 'En Curso'">
            <q-btn unelevated no-caps class="full-width" color="positive" icon="payments" label="Finalizar y cobrar"
              @click="abrirModalCobro(viajeActivo)" />
          </template>
        </div>
      </div>
    </section>


    <q-dialog v-model="dialogDiagnosticoConductor">
      <q-card style="width: min(94vw, 460px); max-width: 94vw">
        <q-card-section class="row items-center justify-between">
          <div class="text-subtitle1 text-weight-bold">Diagnóstico de Google Maps</div>
          <q-btn flat round dense icon="close" v-close-popup />
        </q-card-section>
        <q-separator />
        <q-card-section>
          <q-spinner v-if="cargandoDiagnosticoConductor" color="positive" size="28px" />
          <template v-else-if="diagnosticoConductor">
            <div><strong>Motor:</strong> {{ diagnosticoConductor.motor }}</div>
            <div><strong>Carga de calles:</strong> {{ diagnosticoConductor.cargaCalles }}</div>
            <div><strong>Mapa:</strong> {{ diagnosticoConductor.vista }}</div>
            <div><strong>Internet:</strong> {{ diagnosticoConductor.conexion }}</div>
            <div><strong>GPS:</strong> {{ diagnosticoConductor.gps }}</div>
            <div><strong>Paquete Android:</strong> {{ diagnosticoConductor.paquete }}</div>
            <div><strong>Clave instalada:</strong> {{ diagnosticoConductor.claveConfigurada ? 'Sí' : 'No detectada' }}</div>
            <div><strong>Servicios Google:</strong> {{ diagnosticoConductor.serviciosGoogle }}</div>
            <div style="overflow-wrap:anywhere"><strong>Firma SHA-1:</strong> {{ diagnosticoConductor.firmaSha1 }}</div>
            <div v-if="diagnosticoConductor.error" class="text-negative">{{ diagnosticoConductor.error }}</div>
            <div class="text-caption q-mt-md">Si Google Maps no carga calles, verifica que la clave Android autorice este paquete y la firma SHA-1 en Google Cloud.</div>
          </template>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat color="positive" label="Cambiar mapa" v-close-popup @click="cambiarProveedorMapaConductor" />
          <q-btn flat color="primary" label="Cerrar" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
    <!-- VIAJE ACTIVO: diseño de escritorio conservado -->
    <div v-if="!vistaConductorMovil && tieneViajeActivo" class="q-mb-md">
      <div class="row items-center q-mb-sm">
        <q-icon
          name="navigation"
          color="primary"
          size="24px"
          class="q-mr-sm"
        />

        <div class="text-h6 text-weight-bold text-grey-9">
          Viaje actual
        </div>

        <q-space />

        <q-chip
          :color="getEstadoColor(viajeActivo.estado)"
          text-color="white"
          class="text-weight-bold text-uppercase"
        >
          {{ viajeActivo.estado }}
        </q-chip>
      </div>

      <q-card class="viaje-activo-card border-radius-lg shadow-3 motrix-conductor-viaje">
        <q-card-section class="bg-dark text-white motrix-conductor-viaje-header">
          <div class="row items-center no-wrap">
            <q-avatar
              color="positive"
              text-color="white"
              size="46px"
              class="q-mr-md"
            >
              {{ getIniciales(getPasajeroNombre(viajeActivo)) }}
            </q-avatar>

            <div class="col min-width-zero">
              <div class="text-caption text-grey-4">Pasajero</div>
              <div class="text-h6 text-weight-bold ellipsis">
                {{ getPasajeroNombre(viajeActivo) }}
              </div>
              <div class="text-caption text-grey-4">
                Viaje #{{ viajeActivo.id }}
              </div>
            </div>

            <div class="text-right">
              <div class="text-caption text-grey-4">Tarifa</div>
              <div class="text-h5 text-weight-bold text-amber">
                {{ formatearMonto(viajeActivo.precio) }}
              </div>
            </div>
          </div>
        </q-card-section>

        <!-- SOS E INCIDENCIAS DEL VIAJE -->
        <q-card-section
          v-if="sosDisponible"
          class="q-py-sm bg-red-1"
        >
          <q-banner
            v-if="incidenciaActiva"
            rounded
            class="bg-white text-negative q-mb-sm"
          >
            <template #avatar>
              <q-icon name="warning" color="negative" />
            </template>

            <div class="text-weight-bold">
              Alerta {{ incidenciaActiva.codigo || '' }} en {{ incidenciaActiva.estado }}
            </div>
            <div class="text-caption text-grey-8">
              {{ incidenciaActiva.tipo }} · La central MOTRIX ya puede visualizarla.
            </div>
          </q-banner>

          <q-btn
            color="negative"
            icon="sos"
            :label="incidenciaActiva ? 'Reportar otra emergencia' : 'SOS / Reportar incidente'"
            class="full-width text-weight-bold"
            unelevated
            @click="abrirDialogoSos"
          />
        </q-card-section>

        <q-card-section class="q-gutter-y-md motrix-conductor-ruta">
          <div class="route-row">
            <div class="route-point route-point-origin" />
            <div class="min-width-zero">
              <div class="text-caption text-grey-6">Punto de recogida</div>
              <div class="text-body1 text-weight-medium text-grey-9">
                {{ viajeActivo.origen || 'Origen no registrado' }}
              </div>
            </div>
          </div>

          <div class="route-connector" />

          <div class="route-row">
            <div class="route-point route-point-destination" />
            <div class="min-width-zero">
              <div class="text-caption text-grey-6">Destino</div>
              <div class="text-body1 text-weight-medium text-grey-9">
                {{ viajeActivo.destino || 'Destino no registrado' }}
              </div>
            </div>
          </div>

          <q-separator />

          <div class="row q-col-gutter-md">
            <div class="col-6 col-sm-4">
              <div class="detail-box">
                <q-icon name="route" color="primary" size="22px" />
                <div>
                  <div class="text-caption text-grey-6">Distancia</div>
                  <div class="text-body2 text-weight-bold">
                    {{ formatearDistancia(viajeActivo.distancia_km) }}
                  </div>
                </div>
              </div>
            </div>

            <div class="col-6 col-sm-4">
              <div class="detail-box">
                <q-icon
                  :name="getMetodoPagoIcono(viajeActivo.metodo_pago)"
                  color="positive"
                  size="22px"
                />
                <div>
                  <div class="text-caption text-grey-6">Pago</div>
                  <div class="text-body2 text-weight-bold">
                    {{ viajeActivo.metodo_pago || 'Por confirmar' }}
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12 col-sm-4">
              <div class="detail-box">
                <q-icon name="event" color="indigo" size="22px" />
                <div>
                  <div class="text-caption text-grey-6">Fecha</div>
                  <div class="text-body2 text-weight-bold">
                    {{ formatearFecha(viajeActivo.fecha) }}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </q-card-section>

        <!-- MAPA DE NAVEGACIÓN DEL CONDUCTOR -->
        <q-card-section class="q-pt-none motrix-conductor-mapa">
          <q-card
            flat
            bordered
            class="navegacion-card motrix-conductor-navegacion"
          >
            <q-card-section class="row items-center q-col-gutter-sm q-pb-sm">
              <div class="col">
                <div class="row items-center no-wrap">
                  <q-avatar
                    :color="
                      viajeActivo.estado === 'En Curso'
                        ? 'indigo-1'
                        : viajeActivo.estado === 'Llegó'
                          ? 'green-1'
                          : 'blue-1'
                    "
                    :text-color="
                      viajeActivo.estado === 'En Curso'
                        ? 'indigo-9'
                        : viajeActivo.estado === 'Llegó'
                          ? 'positive'
                          : 'primary'
                    "
                    :icon="
                      viajeActivo.estado === 'Llegó'
                        ? 'person_pin_circle'
                        : 'map'
                    "
                    size="42px"
                    class="q-mr-sm"
                  />

                  <div class="min-width-zero">
                    <div class="text-subtitle1 text-weight-bold text-grey-9">
                      {{ tituloNavegacion }}
                    </div>

                    <div class="text-caption text-grey-6 ellipsis">
                      {{ descripcionNavegacion }}
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-auto">
                <q-btn
                  flat
                  round
                  color="primary"
                  icon="my_location"
                  @click="centrarMapaNavegacion"
                >
                  <q-tooltip>Centrar el mapa</q-tooltip>
                </q-btn>
              </div>
            </q-card-section>

            <div class="row q-col-gutter-sm q-px-md q-pb-md">
              <div class="col-6 col-sm-4">
                <div class="navigation-stat">
                  <q-icon name="route" color="primary" size="21px" />

                  <div>
                    <div class="text-caption text-grey-6">Distancia restante</div>
                    <div class="text-body2 text-weight-bold text-grey-9">
                      {{ distanciaNavegacionTexto }}
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-6 col-sm-4">
                <div class="navigation-stat">
                  <q-icon name="schedule" color="orange-8" size="21px" />

                  <div>
                    <div class="text-caption text-grey-6">Tiempo estimado</div>
                    <div class="text-body2 text-weight-bold text-grey-9">
                      {{ tiempoNavegacionTexto }}
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-12 col-sm-4">
                <div class="navigation-stat">
                  <q-icon
                    :name="
                      viajeActivo.estado === 'En Curso'
                        ? 'flag'
                        : viajeActivo.estado === 'Llegó'
                          ? 'done_all'
                          : 'person_pin_circle'
                    "
                    :color="
                      viajeActivo.estado === 'En Curso'
                        ? 'negative'
                        : 'positive'
                    "
                    size="21px"
                  />

                  <div class="min-width-zero">
                    <div class="text-caption text-grey-6">Objetivo actual</div>
                    <div class="text-body2 text-weight-bold text-grey-9 ellipsis">
                      {{ objetivoNavegacionTexto }}
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="mapa-navegacion-wrapper">
              <div
                id="mapa-navegacion-conductor"
                class="mapa-navegacion"
              />

              <q-inner-loading
                :showing="navegacionCargando"
                label="Calculando la mejor ruta..."
                label-class="text-primary text-weight-bold"
                color="primary"
              />

              <div
                v-if="!ubicacionConductorDisponible"
                class="mapa-aviso bg-white text-grey-8 shadow-2"
              >
                <q-icon name="gps_off" color="orange-8" size="22px" />
                <span>Esperando la ubicación GPS del conductor.</span>
              </div>
            </div>

            <q-card-section class="q-py-sm">
              <div class="row items-center justify-center q-gutter-md">
                <div class="row items-center no-wrap">
                  <span class="map-legend conductor" />
                  <span class="text-caption">Tu ubicación</span>
                </div>

                <div class="row items-center no-wrap">
                  <span class="map-legend origen" />
                  <span class="text-caption">Pasajero</span>
                </div>

                <div class="row items-center no-wrap">
                  <span class="map-legend destino" />
                  <span class="text-caption">Destino</span>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </q-card-section>

        <LlamadaPrivadaPrueba
          v-if="viajeActivo && ['Aceptado', 'Llegó', 'En Curso'].includes(viajeActivo.estado)"
          :viaje-id="viajeActivo.id"
          :estado="viajeActivo.estado"
          class="q-pa-md motrix-conductor-comunicacion"
        />
        <ViajeChat
          v-if="viajeActivo && ['Aceptado', 'Llegó', 'En Curso'].includes(viajeActivo.estado)"
          :viaje-id="viajeActivo.id"
          :estado="viajeActivo.estado"
          rol="conductor"
          class="q-px-md q-pb-md motrix-conductor-comunicacion"
        />
<q-card-actions
          v-if="viajeActivo.estado === 'Aceptado'"
          class="q-pa-md bg-grey-1"
        >
          <div class="row full-width q-col-gutter-sm">
            <div class="col-12 col-sm-4">
              <q-btn
                outline
                color="negative"
                icon="close"
                label="Cancelar"
                class="full-width"
                :loading="accionando === `cancelar-${viajeActivo.id}`"
                @click="confirmarCancelacion(viajeActivo)"
              />
            </div>

            <div class="col-12 col-sm-4">
              <q-btn
                outline
                color="primary"
                icon="near_me"
                label="Ir al pasajero"
                class="full-width"
                @click="abrirNavegacion(viajeActivo, 'origen')"
              />
            </div>

            <div class="col-12 col-sm-4">
              <q-btn
                color="positive"
                icon="done_all"
                label="Llegué al punto"
                class="full-width text-weight-bold"
                :loading="accionando === `llegue-${viajeActivo.id}`"
                @click="marcarLlegada(viajeActivo)"
              />
            </div>
          </div>
        </q-card-actions>

        <q-card-actions
          v-if="viajeActivo.estado === 'Llegó'"
          class="q-pa-md bg-green-1"
        >
          <div class="full-width">
            <q-banner
              dense
              rounded
              class="bg-white text-positive q-mb-sm"
            >
              <template #avatar>
                <q-icon name="person_pin_circle" color="positive" />
              </template>

              Ya estás en el punto de recogida. El pasajero fue informado.
            </q-banner>

            <div class="row full-width q-col-gutter-sm">
              <div class="col-12 col-sm-6">
                <q-btn
                  outline
                  color="negative"
                  icon="close"
                  label="Cancelar"
                  class="full-width"
                  :loading="accionando === `cancelar-${viajeActivo.id}`"
                  @click="confirmarCancelacion(viajeActivo)"
                />
              </div>

              <div class="col-12 col-sm-6">
                <q-btn
                  color="primary"
                  icon="navigation"
                  label="Iniciar viaje"
                  class="full-width text-weight-bold"
                  :loading="accionando === `iniciar-${viajeActivo.id}`"
                  @click="iniciarViaje(viajeActivo)"
                />
              </div>
            </div>
          </div>
        </q-card-actions>

        <q-card-actions
          v-if="viajeActivo.estado === 'En Curso'"
          class="q-pa-md bg-grey-1"
        >
          <div class="row full-width q-col-gutter-sm">
            <div class="col-12 col-sm-6">
              <q-btn
                outline
                color="primary"
                icon="map"
                label="Navegar al destino"
                class="full-width"
                @click="abrirNavegacion(viajeActivo, 'destino')"
              />
            </div>

            <div class="col-12 col-sm-6">
              <q-btn
                color="dark"
                icon="payments"
                label="Finalizar y cobrar"
                class="full-width text-weight-bold"
                @click="abrirModalCobro(viajeActivo)"
              />
            </div>
          </div>
        </q-card-actions>
      </q-card>
    </div>

    <!-- SOLICITUDES DISPONIBLES -->
    <div v-if="!tieneViajeActivo" class="q-mb-lg">
      <div class="row items-center q-mb-sm">
        <q-icon
          name="notifications_active"
          color="positive"
          size="24px"
          class="q-mr-sm"
        />

        <div class="text-h6 text-weight-bold text-grey-9">
          Solicitudes disponibles
        </div>

        <q-space />

        <q-badge
          v-if="disponible"
          color="positive"
          rounded
          class="q-pa-sm text-weight-bold"
        >
          {{ solicitudesVisibles.length }}
        </q-badge>
      </div>

      <q-card
        v-if="!disponible"
        flat
        bordered
        class="border-radius-lg"
      >
        <q-card-section class="column items-center text-center q-pa-xl">
          <q-avatar
            color="grey-3"
            text-color="grey-7"
            icon="power_settings_new"
            size="72px"
            class="q-mb-md"
          />

          <div class="text-h6 text-weight-bold text-grey-8">
            Estás fuera de línea
          </div>

          <div class="text-body2 text-grey-6 q-mt-xs">
            Activa el interruptor para comenzar a recibir solicitudes.
          </div>

          <q-btn
            color="positive"
            icon="play_arrow"
            label="Conectarme"
            class="q-mt-lg q-px-xl"
            :loading="cambiandoDisponibilidad"
            @click="cambiarDisponibilidad(true)"
          />
        </q-card-section>
      </q-card>

      <q-card
        v-else-if="solicitudesVisibles.length === 0"
        flat
        bordered
        class="border-radius-lg"
      >
        <q-card-section class="column items-center text-center q-pa-xl">
          <q-spinner-radio
            color="positive"
            size="64px"
            class="q-mb-md"
          />

          <div class="text-h6 text-weight-bold text-grey-8">
            Esperando solicitudes
          </div>

          <div class="text-body2 text-grey-6 q-mt-xs">
            Estás disponible. Te mostraremos los nuevos viajes automáticamente.
          </div>
        </q-card-section>
      </q-card>

      <div v-else class="row q-col-gutter-md">
        <div
          v-for="viaje in solicitudesVisibles"
          :key="viaje.id"
          class="col-12 col-md-6"
        >
          <q-card class="solicitud-card border-radius-lg shadow-2 full-height">
            <q-card-section class="q-pb-sm">
              <div class="row items-start no-wrap">
                <q-avatar
                  color="positive"
                  text-color="white"
                  size="44px"
                  class="q-mr-sm"
                >
                  {{ getIniciales(getPasajeroNombre(viaje)) }}
                </q-avatar>

                <div class="col min-width-zero">
                  <div class="text-caption text-grey-6">
                    Nueva solicitud #{{ viaje.id }}
                  </div>
                  <div class="text-subtitle1 text-weight-bold text-grey-9 ellipsis">
                    {{ getPasajeroNombre(viaje) }}
                  </div>
                </div>

                <q-chip
                  color="orange-8"
                  text-color="white"
                  icon="timer"
                  dense
                  class="text-weight-bold"
                >
                  {{ tiempoRespuestaRestante(viaje) }}
                </q-chip>
              </div>
            </q-card-section>

            <q-separator />

            <q-card-section class="q-gutter-y-md">
              <div class="route-row">
                <div class="route-point route-point-origin" />
                <div class="min-width-zero">
                  <div class="text-caption text-grey-6">Recoger en</div>
                  <div class="text-body2 text-weight-medium text-grey-9">
                    {{ viaje.origen || 'Origen no registrado' }}
                  </div>

                </div>
              </div>

              <div class="route-connector small" />

              <div class="route-row">
                <div class="route-point route-point-destination" />
                <div class="min-width-zero">
                  <div class="text-caption text-grey-6">Llevar hasta</div>
                  <div class="text-body2 text-weight-medium text-grey-9">
                    {{ viaje.destino || 'Destino no registrado' }}
                  </div>
                </div>
              </div>

              <div class="row q-col-gutter-sm">
                <div class="col-6">
                  <div class="request-detail">
                    <q-icon name="near_me" color="primary" size="20px" />
                    <div>
                      <div class="text-caption text-grey-6">Hasta pasajero</div>
                      <div class="text-weight-bold">
                        {{ formatearDistancia(viaje.distancia_recogida_km) }}
                      </div>
                    </div>
                  </div>
                </div>

                <div class="col-6">
                  <div class="request-detail">
                    <q-icon name="route" color="indigo" size="20px" />
                    <div>
                      <div class="text-caption text-grey-6">Recorrido</div>
                      <div class="text-weight-bold">
                        {{ formatearDistancia(viaje.distancia_km) }}
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <q-separator />

              <div class="row items-end justify-between">
                <div>
                  <div class="text-caption text-grey-6">Método de pago</div>
                  <div class="row items-center text-weight-medium">
                    <q-icon
                      :name="getMetodoPagoIcono(viaje.metodo_pago)"
                      color="positive"
                      size="20px"
                      class="q-mr-xs"
                    />
                    {{ viaje.metodo_pago || 'Por confirmar' }}
                  </div>
                </div>

                <div class="text-right">
                  <div class="text-caption text-grey-6">Tarifa</div>
                  <div class="text-subtitle1 text-weight-bold text-positive">
                    La defines tú
                  </div>
                </div>
              </div>
              <q-banner
                rounded
                class="bg-amber-1 text-amber-10"
              >
                <template #avatar>
                  <q-icon name="info" color="amber-9" />
                </template>
                <div class="text-weight-bold">Referencia de cobro habitual en Trinidad</div>
                <div class="text-caption q-mt-xs">
                  Centro/casco viejo aprox. Bs. 6 · zonas intermedias Bs. 7–8 · barrios alejados Bs. 10 · periferia Bs. 12 · aeropuerto o zonas especiales Bs. 12–15.
                  Cobra responsablemente y evita sobreprecios.
                </div>
              </q-banner>

              <q-input
                v-model.number="tarifasPropuestas[viaje.id]"
                type="number"
                min="1"
                max="100"
                step="1"
                outlined
                prefix="Bs."
                label="Tu tarifa para este viaje"
                class="q-mt-md"
              >
                <template #prepend>
                  <q-icon name="request_quote" color="positive" />
                </template>
              </q-input>
            </q-card-section>

            <q-card-actions class="q-pa-md bg-grey-1">
              <div class="row full-width q-col-gutter-sm">
                <div class="col-5">
                  <q-btn
                    outline
                    color="grey-7"
                    icon="close"
                    label="Rechazar"
                    class="full-width"
                    :loading="accionando === `rechazar-${viaje.id}`"
                    :disable="Boolean(accionando) || turnoRespuestaVencido(viaje)"
                    @click="rechazarViaje(viaje)"
                  />
                </div>

                <div class="col-7">
                  <q-btn
                    color="positive"
                    icon="send"
                    label="Proponer tarifa"
                    class="full-width text-weight-bold"
                    :loading="accionando === `proponer-${viaje.id}`"
                    :disable="Boolean(accionando) || turnoRespuestaVencido(viaje) || !Number(tarifasPropuestas[viaje.id] || 0)"
                    @click="proponerTarifa(viaje)"
                  />
                </div>
              </div>
            </q-card-actions>
          </q-card>
        </div>
      </div>
    </div>

    <!-- GANANCIAS Y REPUTACIÓN -->
    <div v-if="!tieneViajeActivo" class="row q-col-gutter-md q-mb-md">
      <div class="col-12 col-md-7">
        <q-card class="bg-dark text-white border-radius-lg shadow-2 full-height">
          <q-card-section class="row items-center justify-between">
            <div>
              <div class="text-caption text-grey-4">
                Total recaudado
              </div>

              <div class="text-h4 text-bold text-amber">
                {{ formatearMonto(ganancias.total_recaudado) }}
              </div>

              <div class="text-caption text-grey-4">
                {{ ganancias.viajes_totales }}
                viajes completados
              </div>
            </div>

            <q-avatar
              color="amber"
              text-color="dark"
              icon="account_balance_wallet"
              size="58px"
            />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-md-5">
        <q-card class="reputacion-card border-radius-lg shadow-2 full-height">
          <q-card-section class="row items-center no-wrap">
            <q-avatar
              color="amber-1"
              text-color="amber-9"
              icon="workspace_premium"
              size="62px"
              class="q-mr-md"
            />

            <div class="col min-width-zero">
              <div class="text-caption text-grey-6 text-uppercase text-weight-bold">
                Mi reputación
              </div>

              <div class="row items-center no-wrap q-mt-xs">
                <q-rating
                  :model-value="promedioEstrellas"
                  :max="5"
                  size="25px"
                  color="amber"
                  icon="star_border"
                  icon-selected="star"
                  readonly
                />

                <span class="text-h6 text-weight-bold text-amber-9 q-ml-sm">
                  {{ ganancias.promedio_calificacion.toFixed(2) }}/5
                </span>
              </div>

              <div class="text-caption text-grey-7 q-mt-xs">
                {{ textoTotalCalificaciones }}
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6">
        <q-card class="bg-green-1 border-radius-lg shadow-1 full-height">
          <q-card-section class="text-center">
            <q-icon
              name="payments"
              color="positive"
              size="28px"
            />

            <div class="text-caption text-weight-medium q-mt-xs">
              En efectivo
            </div>

            <div class="text-h6 text-bold text-positive">
              {{ formatearMonto(ganancias.ganancia_efectivo) }}
            </div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6">
        <q-card class="bg-indigo-1 border-radius-lg shadow-1 full-height">
          <q-card-section class="text-center">
            <q-icon
              name="qr_code_2"
              color="indigo-7"
              size="28px"
            />

            <div class="text-caption text-weight-medium q-mt-xs">
              Digital / QR
            </div>

            <div class="text-h6 text-bold text-indigo-7">
              {{ formatearMonto(ganancias.ganancia_qr) }}
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- HISTORIAL Y CALIFICACIONES RECIBIDAS -->
    <q-expansion-item v-if="!tieneViajeActivo"
      icon="history"
      label="Historial de viajes completados"
      header-class="bg-white text-grey-9 text-bold shadow-1 border-radius-lg"
      class="overflow-hidden q-mb-md"
    >
      <q-card class="bg-grey-2 q-pa-sm">
        <div
          v-if="historial.length === 0"
          class="column items-center q-pa-lg text-grey-6"
        >
          <q-icon
            name="history_toggle_off"
            size="48px"
            class="q-mb-sm"
          />

          <div class="text-body2">
            Todavía no existen viajes completados.
          </div>
        </div>

        <div
          v-else
          class="column q-gutter-sm"
        >
          <q-card
            v-for="item in historial"
            :key="item.id"
            flat
            bordered
            class="historial-viaje-card border-radius-md shadow-1"
          >
            <q-card-section class="q-pa-md">
              <div class="row items-start no-wrap">
                <q-avatar
                  :color="
                    item.metodo === 'Efectivo'
                      ? 'green-1'
                      : 'indigo-1'
                  "
                  :text-color="
                    item.metodo === 'Efectivo'
                      ? 'positive'
                      : 'indigo-7'
                  "
                  :icon="getMetodoPagoIcono(item.metodo)"
                  class="q-mr-md"
                />

                <div class="col min-width-zero">
                  <div class="row items-start justify-between no-wrap">
                    <div class="col min-width-zero">
                      <div class="text-subtitle1 text-bold text-grey-9 ellipsis">
                        {{ item.destino || 'Destino no registrado' }}
                      </div>

                      <div class="text-caption text-grey-6">
                        Viaje #{{ item.solicitud_id || item.id }}
                        · {{ formatearFecha(item.fecha) }}
                      </div>
                    </div>

                    <q-badge
                      color="positive"
                      class="text-bold text-subtitle2 q-pa-sm q-ml-sm"
                    >
                      {{ formatearMonto(item.monto) }}
                    </q-badge>
                  </div>

                  <div class="text-caption text-grey-7 q-mt-xs">
                    Desde:
                    <strong>
                      {{ item.origen || 'Origen no registrado' }}
                    </strong>
                  </div>

                  <div class="text-caption text-grey-7">
                    Pago mediante
                    <strong>
                      {{ item.metodo || 'No especificado' }}
                    </strong>
                  </div>

                  <div
                    v-if="item.metodo === 'Mixto'"
                    class="text-caption text-grey-7 q-mt-xs"
                  >
                    Efectivo:
                    <strong>{{ formatearMonto(item.monto_efectivo) }}</strong>
                    · QR:
                    <strong>{{ formatearMonto(item.monto_qr) }}</strong>
                  </div>
                </div>
              </div>

              <q-separator class="q-my-sm" />

              <div
                v-if="tieneCalificacion(item)"
                class="calificacion-recibida"
              >
                <div class="row items-center no-wrap">
                  <q-avatar
                    color="amber-1"
                    text-color="amber-9"
                    icon="star"
                    size="38px"
                    class="q-mr-sm"
                  />

                  <div class="col">
                    <div class="text-caption text-grey-6">
                      Calificación recibida
                    </div>

                    <div class="row items-center no-wrap">
                      <q-rating
                        :model-value="obtenerCalificacion(item)"
                        :max="5"
                        size="21px"
                        color="amber"
                        icon="star_border"
                        icon-selected="star"
                        readonly
                      />

                      <span class="text-weight-bold text-amber-9 q-ml-sm">
                        {{ obtenerCalificacion(item).toFixed(1) }}/5
                      </span>
                    </div>
                  </div>
                </div>

                <div
                  v-if="item.comentario_calificacion"
                  class="comentario-recibido q-mt-sm"
                >
                  “{{ item.comentario_calificacion }}”
                </div>

                <div
                  v-if="item.calificado_en"
                  class="text-caption text-grey-6 q-mt-xs"
                >
                  Recibida el
                  {{ formatearFechaHora(item.calificado_en) }}
                </div>
              </div>

              <q-banner
                v-else
                dense
                rounded
                class="bg-grey-2 text-grey-7"
              >
                <template #avatar>
                  <q-icon
                    name="star_outline"
                    color="grey-6"
                  />
                </template>

                Este viaje todavía no recibió una calificación.
              </q-banner>
            </q-card-section>
          </q-card>
        </div>
      </q-card>
    </q-expansion-item>

    <!-- ALERTA DESTACADA DE NUEVA SOLICITUD -->
    <q-dialog
      v-model="dialogNuevaSolicitud"
      persistent
      transition-show="jump-down"
      transition-hide="jump-up"
    >
      <q-card
        v-if="solicitudDestacada"
        class="nueva-solicitud-dialog border-radius-lg shadow-10"
      >
        <q-card-section class="bg-positive text-white">
          <div class="row items-center no-wrap">
            <q-avatar
              color="white"
              text-color="positive"
              icon="notifications_active"
              size="54px"
              class="q-mr-md solicitud-alerta-avatar"
            />

            <div class="col min-width-zero">
              <div class="text-h6 text-weight-bold">
                Nueva solicitud de viaje
              </div>

              <div class="text-caption text-green-1 ellipsis">
                Solicitud #{{ solicitudDestacada.id }} · responde antes de que expire
              </div>
            </div>

            <q-chip
              color="orange-9"
              text-color="white"
              icon="timer"
              class="text-weight-bold"
            >
              {{ tiempoRespuestaRestante(solicitudDestacada) }}
            </q-chip>
          </div>
        </q-card-section>

        <q-card-section class="nueva-solicitud-body">
          <div class="row items-center no-wrap q-mb-md">
            <q-avatar
              color="green-1"
              text-color="positive"
              size="48px"
              class="q-mr-md"
            >
              {{ getIniciales(getPasajeroNombre(solicitudDestacada)) }}
            </q-avatar>

            <div class="col min-width-zero">
              <div class="text-caption text-grey-6">Pasajero</div>
              <div class="text-subtitle1 text-weight-bold text-grey-9 ellipsis">
                {{ getPasajeroNombre(solicitudDestacada) }}
              </div>
            </div>

            <div class="text-right q-ml-md">
              <div class="text-caption text-grey-6">Tarifa</div>
              <div class="text-subtitle1 text-weight-bold text-positive">
                Propón tu precio
              </div>
            </div>
          </div>

          <div class="route-row">
            <div class="route-point route-point-origin" />
            <div class="min-width-zero">
              <div class="text-caption text-grey-6">Recoger en</div>
              <div class="text-body1 text-weight-medium text-grey-9">
                {{ solicitudDestacada.origen || 'Origen no registrado' }}
              </div>
            </div>
          </div>

          <div class="route-connector small" />

          <div class="route-row">
            <div class="route-point route-point-destination" />
            <div class="min-width-zero">
              <div class="text-caption text-grey-6">Destino</div>
              <div class="text-body1 text-weight-medium text-grey-9">
                {{ solicitudDestacada.destino || 'Destino no registrado' }}
              </div>
            </div>
          </div>

          <q-banner
            v-if="String(
              solicitudDestacada.observacion_pasajero || ''
            ).trim()"
            rounded
            class="bg-blue-1 text-blue-10 q-mt-md"
          >
            <template #avatar>
              <q-icon
                name="speaker_notes"
                color="blue-8"
              />
            </template>

            <div class="text-weight-bold">
              Nota del pasajero
            </div>

            <div class="text-body2">
              {{ solicitudDestacada.observacion_pasajero }}
            </div>
          </q-banner>

          <div class="row q-col-gutter-sm q-mt-md">
            <div class="col-6">
              <div class="request-detail">
                <q-icon name="near_me" color="primary" size="22px" />
                <div>
                  <div class="text-caption text-grey-6">Hasta el pasajero</div>
                  <div class="text-weight-bold">
                    {{ formatearDistancia(solicitudDestacada.distancia_recogida_km) }}
                  </div>
                </div>
              </div>
            </div>

            <div class="col-6">
              <div class="request-detail">
                <q-icon name="route" color="indigo" size="22px" />
                <div>
                  <div class="text-caption text-grey-6">Recorrido</div>
                  <div class="text-weight-bold">
                    {{ formatearDistancia(solicitudDestacada.distancia_km) }}
                  </div>
                </div>
              </div>
            </div>
          </div>
          <q-banner
            rounded
            class="bg-amber-1 text-amber-10 q-mt-md"
          >
            <template #avatar>
              <q-icon name="info" color="amber-9" />
            </template>
            <div class="text-weight-bold">Referencia de cobro habitual</div>
            <div class="text-caption">
              Centro Bs. 6 aprox. · intermedias Bs. 7–8 · alejadas Bs. 10 · periferia Bs. 12 · aeropuerto/especiales Bs. 12–15. Evita sobreprecios.
            </div>
          </q-banner>

          <q-input
            v-model.number="tarifasPropuestas[solicitudDestacada.id]"
            type="number"
            min="1"
            max="100"
            step="1"
            outlined
            prefix="Bs."
            label="Tu tarifa para este viaje"
            class="q-mt-md"
          >
            <template #prepend>
              <q-icon name="request_quote" color="positive" />
            </template>
          </q-input>
        </q-card-section>

        <q-card-actions class="q-pa-md bg-grey-1">
          <div class="row full-width q-col-gutter-sm">
            <div class="col-5">
              <q-btn
                outline
                color="negative"
                icon="close"
                label="Rechazar"
                class="full-width"
                :loading="accionando === `rechazar-${solicitudDestacada.id}`"
                :disable="Boolean(accionando) || turnoRespuestaVencido(solicitudDestacada)"
                @click="rechazarViaje(solicitudDestacada)"
              />
            </div>

            <div class="col-7">
              <q-btn
                color="positive"
                icon="send"
                label="Proponer tarifa"
                class="full-width text-weight-bold"
                :loading="accionando === `proponer-${solicitudDestacada.id}`"
                :disable="Boolean(accionando) || turnoRespuestaVencido(solicitudDestacada) || !Number(tarifasPropuestas[solicitudDestacada.id] || 0)"
                @click="proponerTarifa(solicitudDestacada)"
              />
            </div>
          </div>
        </q-card-actions>
      </q-card>
    </q-dialog>


    <!-- MODAL SOS DEL CONDUCTOR -->
    <q-dialog
      v-model="dialogSos"
      persistent
      :maximized="$q.screen.lt.sm"
    >
      <q-card class="sos-dialog-card">
        <q-card-section class="bg-negative text-white row items-center no-wrap">
          <q-avatar
            color="white"
            text-color="negative"
            icon="sos"
            size="50px"
            class="q-mr-md"
          />

          <div class="col min-width-zero">
            <div class="text-h6 text-weight-bold">
              Reportar una incidencia
            </div>
            <div class="text-caption">
              Viaje #{{ viajeActivo?.id || '—' }} · Alerta interna MOTRIX
            </div>
          </div>

          <q-btn
            flat
            round
            dense
            icon="close"
            :disable="sosEnviando"
            @click="dialogSos = false"
          />
        </q-card-section>

        <q-card-section>
          <q-banner rounded class="bg-red-1 text-red-10 q-mb-md">
            <template #avatar>
              <q-icon name="emergency" color="negative" />
            </template>
            Usa este botón cuando necesites ayuda de la central MOTRIX. Esta alerta no reemplaza una llamada directa a la Policía, ambulancia o bomberos.
          </q-banner>

          <q-select
            v-model="sosTipo"
            :options="tiposIncidenciaConductor"
            outlined
            label="Tipo de incidente *"
            class="q-mb-md"
          >
            <template #prepend>
              <q-icon name="report_problem" color="negative" />
            </template>
          </q-select>

          <q-input
            v-model="sosDescripcion"
            outlined
            type="textarea"
            autogrow
            maxlength="500"
            counter
            label="Describe brevemente lo ocurrido"
            placeholder="Ejemplo: tuve una falla en la motocicleta y estoy detenido..."
            class="q-mb-md"
          />

          <q-card flat bordered class="sos-location-card">
            <q-card-section class="row items-center no-wrap">
              <q-avatar
                :color="sosUbicacion.latitud !== null ? 'green-1' : 'orange-1'"
                :text-color="sosUbicacion.latitud !== null ? 'positive' : 'orange-9'"
                :icon="sosUbicacion.latitud !== null ? 'my_location' : 'location_off'"
                class="q-mr-md"
              />

              <div class="col min-width-zero">
                <div class="text-weight-bold text-grey-9">
                  Ubicación de la alerta
                </div>
                <div class="text-caption text-grey-7">
                  {{ sosEstadoGps }}
                </div>
                <div
                  v-if="sosUbicacion.latitud !== null"
                  class="text-caption text-grey-6 ellipsis"
                >
                  {{ Number(sosUbicacion.latitud).toFixed(6) }},
                  {{ Number(sosUbicacion.longitud).toFixed(6) }}
                  <span v-if="sosUbicacion.precision_metros !== null">
                    · precisión {{ Math.round(sosUbicacion.precision_metros) }} m
                  </span>
                </div>
              </div>

              <q-btn
                flat
                round
                color="primary"
                icon="gps_fixed"
                :loading="sosObteniendoUbicacion"
                @click="obtenerUbicacionSos"
              >
                <q-tooltip>Actualizar ubicación</q-tooltip>
              </q-btn>
            </q-card-section>
          </q-card>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md bg-grey-1">
          <q-btn
            flat
            label="Cancelar"
            color="grey-7"
            :disable="sosEnviando"
            @click="dialogSos = false"
          />
          <q-btn
            color="negative"
            icon="send"
            label="Enviar alerta SOS"
            unelevated
            class="text-weight-bold"
            :loading="sosEnviando"
            :disable="!sosTipo"
            @click="enviarAlertaSos"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- MODAL DE COBRO -->
    <q-dialog v-model="dialogCobro" persistent>
      <q-card class="q-pa-sm border-radius-lg cobro-dialog">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6 text-bold text-grey-9">Confirmar finalización</div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section
          v-if="viajeSeleccionado"
          class="q-pt-sm text-center"
        >
          <div class="text-subtitle1 text-grey-7">Monto total a cobrar</div>
          <div class="text-h3 text-bold text-positive q-my-sm">
            {{ formatearMonto(viajeSeleccionado.precio) }}
          </div>
          <div class="text-caption text-grey-6">
            Selecciona cómo pagó el pasajero
          </div>
        </q-card-section>

        <q-card-section class="q-py-md cobro-dialog-body">
          <q-banner rounded class="bg-grey-2 text-grey-8 q-mb-md cobro-ayuda">
            <template #avatar>
              <q-icon name="verified_user" color="green-8" />
            </template>
            Elige cómo pagó el pasajero. MOTRIX registra el método declarado;
            no verifica automáticamente la transferencia bancaria.
          </q-banner>

          <div class="cobro-metodos-grid">
            <q-btn
              unelevated
              color="green-7"
              icon="payments"
              label="Efectivo"
              class="metodo-cobro-btn"
              :loading="procesandoCobro"
              @click="procesarFinalizacionConPago('Efectivo')"
            />

            <q-btn
              unelevated
              color="indigo-7"
              icon="qr_code_2"
              label="Transferencia / QR"
              class="metodo-cobro-btn"
              :disable="procesandoCobro"
              @click="activarPagoQr"
            />

            <q-btn
              outline
              color="orange-9"
              icon="account_balance_wallet"
              label="Mixto: efectivo + QR"
              class="metodo-cobro-btn"
              :disable="procesandoCobro"
              @click="activarPagoMixto"
            />
          </div>

          <q-slide-transition>
            <div
              v-if="pagoQrActivo"
              class="q-mt-md q-pa-md cobro-panel cobro-panel-qr"
            >
              <div class="text-subtitle2 text-weight-bold text-indigo-10 text-center">
                QR de cobro del mototaxista
              </div>

              <div class="text-caption text-grey-7 text-center q-mb-md">
                Muestra este QR al pasajero y confirma el pago cuando lo recibas.
              </div>

              <img
                v-if="qrPagoConductorUrl"
                :src="qrPagoConductorUrl"
                alt="QR de cobro MOTRIX"
                class="cobro-qr-image"
                  role="button"
                  tabindex="0"
                  aria-label="Ampliar QR de cobro"
                  @click="visorQrPago = true"
                  @keydown.enter="visorQrPago = true"
              >

              <q-banner
                v-else
                rounded
                class="bg-orange-2 text-orange-10"
              >
                No tienes un QR de cobro registrado. Cárgalo desde Mi perfil
                antes de registrar un pago digital.
              </q-banner>

              <q-btn v-if="qrPagoConductorUrl" flat no-caps color="indigo-8" icon="zoom_in"
                label="Ver QR en grande" class="full-width q-mt-sm" @click="visorQrPago = true" />
              <div
                v-if="qrPagoConductorUrl"
                class="text-center q-mt-sm"
              >
                <div class="text-weight-bold">
                  {{ qrPagoMetodoConductor }}
                </div>
                <div class="text-caption text-grey-7">
                  Titular: {{ qrPagoTitularConductor }}
                </div>
              </div>

              <q-btn
                v-if="qrPagoConductorUrl"
                color="indigo-7"
                icon="check_circle"
                label="Confirmar pago QR"
                class="full-width text-bold q-mt-md"
                :loading="procesandoCobro"
                @click="procesarFinalizacionConPago('Transferencia / QR')"
              />

              <q-btn
                v-else
                flat
                color="green-8"
                icon="account_circle"
                label="Ir a Mi perfil"
                class="full-width q-mt-sm"
                @click="irAPerfilQr"
              />
            </div>
          </q-slide-transition>

          <q-slide-transition>
            <div
              v-if="pagoMixtoActivo"
              class="q-mt-md q-pa-md cobro-panel cobro-panel-mixto"
            >
              <div class="text-subtitle2 text-weight-bold text-orange-10 q-mb-sm">
                Divide la tarifa entre efectivo y QR
              </div>

              <q-input
                v-model.number="montoEfectivoMixto"
                outlined
                dense
                type="number"
                min="0.01"
                :max="montoTotalCobro - 0.01"
                step="0.50"
                prefix="Bs."
                label="Monto recibido en efectivo"
              />

              <q-input
                :model-value="montoQrMixto.toFixed(2)"
                outlined
                dense
                readonly
                prefix="Bs."
                label="Monto restante por QR"
                class="q-mt-sm"
              />

              <div class="q-mt-md text-center">
                <img
                  v-if="qrPagoConductorUrl"
                  :src="qrPagoConductorUrl"
                  alt="QR de cobro MOTRIX"
                  class="cobro-qr-image"
                  role="button"
                  tabindex="0"
                  aria-label="Ampliar QR de cobro"
                  @click="visorQrPago = true"
                  @keydown.enter="visorQrPago = true"
                >

                <q-banner
                  v-else
                  rounded
                  class="bg-orange-2 text-orange-10 text-left"
                >
                  Registra tu QR de cobro en Mi perfil para utilizar pago mixto.
                </q-banner>

                <q-btn v-if="qrPagoConductorUrl" flat no-caps color="indigo-8" icon="zoom_in"
                  label="Ver QR en grande" class="full-width q-mt-sm" @click="visorQrPago = true" />
                <div
                  v-if="qrPagoConductorUrl"
                  class="q-mt-sm"
                >
                  <div class="text-weight-bold">
                    {{ qrPagoMetodoConductor }}
                  </div>
                  <div class="text-caption text-grey-7">
                    Titular: {{ qrPagoTitularConductor }}
                  </div>
                </div>
              </div>

              <div class="row q-col-gutter-sm q-mt-sm">
                <div class="col-4">
                  <div class="cobro-resumen-box">
                    <span>Efectivo</span>
                    <strong>{{ formatearMonto(montoEfectivoMixto || 0) }}</strong>
                  </div>
                </div>
                <div class="col-4">
                  <div class="cobro-resumen-box">
                    <span>Por QR</span>
                    <strong>{{ formatearMonto(montoQrMixto) }}</strong>
                  </div>
                </div>
                <div class="col-4">
                  <div class="cobro-resumen-box total">
                    <span>Total</span>
                    <strong>{{ formatearMonto(montoTotalCobro) }}</strong>
                  </div>
                </div>
              </div>

              <q-btn
                color="orange-9"
                icon="check_circle"
                label="Confirmar pago mixto"
                class="full-width text-bold q-mt-md"
                :loading="procesandoCobro"
                :disable="!pagoMixtoValido || !qrPagoConductorUrl"
                @click="procesarFinalizacionMixta"
              />
            </div>
          </q-slide-transition>
        </q-card-section>

        <q-card-actions align="center" class="q-pb-md">
          <q-btn
            flat
            label="Volver al viaje"
            color="grey-7"
            class="text-bold"
            v-close-popup
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
      <q-dialog v-model="visorQrPago" :maximized="$q.screen.lt.sm">
      <q-card class="motrix-qr-ampliado">
        <q-card-section class="row items-center justify-between">
          <div class="text-subtitle1 text-weight-bold">QR para pagar el viaje</div>
          <q-btn flat round dense icon="close" v-close-popup aria-label="Cerrar QR" />
        </q-card-section>
        <q-card-section class="text-center q-pt-none">
          <img v-if="qrPagoConductorUrl" :src="qrPagoConductorUrl" alt="Código QR de pago ampliado" class="motrix-qr-imagen-grande">
          <div class="q-mt-sm text-weight-medium">{{ qrPagoMetodoConductor }}</div>
          <div class="text-caption text-grey-7">{{ qrPagoTitularConductor }}</div>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import LlamadaPrivadaPrueba from 'src/components/LlamadaPrivadaPrueba.vue'
import ViajeChat from 'src/components/ViajeChat.vue'
import { fechaDDMMYYYY, fechaHoraDDMMYYYY, fechaHoraUtcBolivia } from 'src/utils/motrixDate.js'

import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch
} from 'vue'

import { useQuasar } from 'quasar'
import { registerPlugin } from '@capacitor/core'
import { useRouter } from 'vue-router'
import axios from 'axios'
import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import L, { prepararGoogleMaps, crearMapaMotrix, alternarMapaAlternativo, mapaAlternativoActivo } from 'src/utils/mapaMotrix.js'
import { estadoCargaGoogleMapsNativo } from 'src/utils/mapaNativoCapacitor.js'
import 'leaflet/dist/leaflet.css'
import { api } from '../../boot/axios.js'
import { iniciarUbicacionEnSegundoPlano, detenerUbicacionEnSegundoPlano } from '../../services/backgroundLocation.js'
import { solicitarPermisoUbicacion } from '../../services/motrixLocationPermission.js'
import { BROADCAST_AUTH_URL, echoOptions } from '../../config/runtime.js'
// Hostinger está usando sincronización REST; no iniciar Reverb en Android.
const REVERB_HABILITADO = false
window.Pusher = Pusher

const $q = useQuasar()
const router = useRouter()
const esAppNativa = Boolean(window.__MOTRIX_NATIVE_APP__)

const usuarioAutenticado = (() => {
  try {
    return JSON.parse(localStorage.getItem('motrix_user') || 'null')
  } catch {
    return null
  }
})()

const MOTOTAXISTA_ID = Number(
  usuarioAutenticado?.mototaxista_id
  || localStorage.getItem('mototaxista_id')
  || 0
)

const validarSesionConductor = () => {
  if (
    usuarioAutenticado?.role !== 'conductor'
    || !MOTOTAXISTA_ID
  ) {
    $q.notify({
      type: 'negative',
      message: 'Debes iniciar sesión con una cuenta de conductor.'
    })

    router.replace('/login')
    return false
  }

  return true
}

const mototaxista = ref(null)
const disponible = ref(false)
const solicitudes = ref([])
const tarifasPropuestas = reactive({})
const viajeActivo = ref(null)
const loading = ref(false)
const cambiandoDisponibilidad = ref(false)
const accionando = ref(null)
const historial = ref([])
const dialogNuevaSolicitud = ref(false)
const solicitudDestacada = ref(null)
const websocketConectado = ref(false)


const dialogSos = ref(false)
const sosTipo = ref('')
const sosDescripcion = ref('')
const sosEnviando = ref(false)
const sosObteniendoUbicacion = ref(false)
const sosEstadoGps = ref('La ubicación se capturará al abrir esta ventana.')
const sosUbicacion = ref({
  latitud: null,
  longitud: null,
  precision_metros: null
})
const incidenciasViaje = ref([])
const incidenciaActiva = ref(null)

const tiposIncidenciaConductor = [
  'Accidente',
  'Emergencia médica',
  'Situación de inseguridad',
  'Falla de la motocicleta',
  'Pasajero no localizado',
  'Otro'
]


const ganancias = ref({
  viajes_totales: 0,
  ganancia_efectivo: 0,
  ganancia_qr: 0,
  total_recaudado: 0,
  promedio_calificacion: 0,
  total_calificaciones: 0
})

const dialogCobro = ref(false)
const viajeSeleccionado = ref(null)
const procesandoCobro = ref(false)
const pagoQrActivo = ref(false)
const pagoMixtoActivo = ref(false)
const montoEfectivoMixto = ref(null)

const montoTotalCobro = computed(() => {
  const monto = Number.parseFloat(
    viajeSeleccionado.value?.precio
  )

  return Number.isFinite(monto)
    ? Math.max(0, monto)
    : 0
})

const montoQrMixto = computed(() => {
  const efectivo = Number.parseFloat(
    montoEfectivoMixto.value
  )

  if (!Number.isFinite(efectivo)) {
    return montoTotalCobro.value
  }

  return Math.max(
    0,
    Number(
      (montoTotalCobro.value - efectivo).toFixed(2)
    )
  )
})

const pagoMixtoValido = computed(() => {
  const efectivo = Number.parseFloat(
    montoEfectivoMixto.value
  )

  return Boolean(
    Number.isFinite(efectivo)
    && efectivo > 0
    && montoQrMixto.value > 0
    && Math.abs(
      efectivo
      + montoQrMixto.value
      - montoTotalCobro.value
    ) <= 0.01
  )
})
const gpsEstado = ref('inactivo')
const gpsMensaje = ref('GPS desactivado')
const ultimaUbicacion = ref(null)
const ahora = ref(Date.now())

const navegacionCargando = ref(false)
const navegacionDistanciaKm = ref(0)
const navegacionDuracionMin = ref(0)
const navegacionError = ref(null)
const seguimientoAutomaticoMapa = ref(true)

let gpsWatchId = null
let intervaloActualizacion = null
let intervaloIncidencias = null
let refrescoOperacionEnCurso = false
let ultimaSincronizacionOperacion = 0
let ultimaSincronizacionGanancias = 0
let intervaloReloj = null
let canalIncidenciasSolicitudId = null
let ultimaUbicacionEnviada = 0
let echoInstance = null
let audioContexto = null
let solicitudesInicializadas = false
const solicitudesNotificadas = new Set()

let mapaNavegacion = null
// Se encuadra una sola vez al crear el mapa. El GPS y las rutas nunca
// interrumpen los gestos de zoom o desplazamiento del conductor.
let vistaNavegacionCentrada = false
let ultimaCamaraConductor = null
let inicializacionMapaNavegacion = null
let generacionMapaNavegacion = 0
let temporizadorMapaConductor = null
let marcadorConductor = null
let marcadorOrigenViaje = null
let marcadorDestinoViaje = null
let lineaRutaNavegacion = null
let ultimaRutaCalculadaEn = 0
let ultimoObjetivoRuta = ''

const tieneViajeActivo = computed(() => {
  return Boolean(viajeActivo.value && viajeActivo.value.id)
})

// Android debe usar el panel de navegacion movil incluso en telefonos
// que exponen un viewport mayor a 600px. No altera la vista de escritorio.
const vistaConductorMovil = computed(() =>
  $q.screen.lt.md || Boolean(window.__MOTRIX_NATIVE_APP__)
)

const nombreMototaxista = computed(() => {
  return mototaxista.value?.persona?.nombre || `Mototaxista #${MOTOTAXISTA_ID}`
})


const visorQrPago = ref(false)
const cambiandoMapa = ref(false)
const usarMapaAlternativo = ref(mapaAlternativoActivo())
const dialogDiagnosticoConductor = ref(false)
const cargandoDiagnosticoConductor = ref(false)
const diagnosticoConductor = ref(null)
const proveedorMapaConductor = ref('Preparando mapa...')
const pluginDiagnosticoConductor = registerPlugin('MotrixMapsDiagnostico')
const qrPagoConductorUrl = computed(() => {
  return String(
    mototaxista.value?.qr_pago_ruta || ''
  ).trim()
})

const qrPagoMetodoConductor = computed(() => {
  return String(
    mototaxista.value?.qr_pago_metodo
    || 'QR / billetera móvil'
  )
})

const qrPagoTitularConductor = computed(() => {
  const persona = mototaxista.value?.persona
  const nombre = [
    persona?.nombre,
    persona?.apellidos
  ]
    .filter(Boolean)
    .join(' ')
    .trim()

  return String(
    mototaxista.value?.qr_pago_titular
    || nombre
    || nombreMototaxista.value
  )
})


const sosDisponible = computed(() => {
  const estado = String(viajeActivo.value?.estado || '')

  return Boolean(
    viajeActivo.value?.id
    && ['Aceptado', 'Llegó', 'En Curso'].includes(estado)
  )
})

const solicitudesVisibles = computed(() => {
  ahora.value

  return solicitudes.value.filter(
    (solicitud) => !turnoRespuestaVencido(solicitud)
  )
})

const promedioEstrellas = computed(() => {
  const promedio = Number(
    ganancias.value.promedio_calificacion
  )

  return Number.isFinite(promedio)
    ? Math.round(
      Math.min(5, Math.max(0, promedio))
    )
    : 0
})

const textoTotalCalificaciones = computed(() => {
  const total = Number(
    ganancias.value.total_calificaciones
  ) || 0

  if (total === 0) {
    return 'Todavía no recibiste calificaciones'
  }

  if (total === 1) {
    return '1 calificación recibida'
  }

  return `${total} calificaciones recibidas`
})

const ubicacionConductorDisponible = computed(() => {
  return Boolean(
    Number.isFinite(Number(ultimaUbicacion.value?.latitud))
    && Number.isFinite(Number(ultimaUbicacion.value?.longitud))
  )
})

const tituloNavegacion = computed(() => {
  if (viajeActivo.value?.estado === 'En Curso') {
    return 'Ruta hacia el destino'
  }

  if (viajeActivo.value?.estado === 'Llegó') {
    return 'Llegaste al punto de recogida'
  }

  return 'Ruta para recoger al pasajero'
})

const descripcionNavegacion = computed(() => {
  if (viajeActivo.value?.estado === 'En Curso') {
    return 'Sigue la línea azul hasta el destino solicitado.'
  }

  if (viajeActivo.value?.estado === 'Llegó') {
    return 'Espera al pasajero y comienza el viaje cuando suba.'
  }

  return 'Sigue la línea azul hasta el punto donde espera el pasajero.'
})

const objetivoNavegacionTexto = computed(() => {
  if (!viajeActivo.value) return 'Sin viaje activo'

  if (viajeActivo.value.estado === 'En Curso') {
    return viajeActivo.value.destino || 'Destino del viaje'
  }

  if (viajeActivo.value.estado === 'Llegó') {
    return 'Pasajero notificado'
  }

  return viajeActivo.value.origen || 'Punto de recogida'
})

const distanciaNavegacionTexto = computed(() => {
  if (!ubicacionConductorDisponible.value) return 'Esperando GPS'
  return navegacionDistanciaKm.value > 0
    ? `${navegacionDistanciaKm.value.toFixed(2)} km`
    : navegacionCargando.value ? 'Calculando...' : 'Sin ruta disponible'
})

const tiempoNavegacionTexto = computed(() => {
  if (!ubicacionConductorDisponible.value) return 'Esperando GPS'
  if (navegacionDuracionMin.value <= 0) {
    return navegacionCargando.value ? 'Calculando...' : 'Sin estimación'
  }

  const minutos = Math.max(1, Math.round(navegacionDuracionMin.value))
  return `${minutos} min aprox.`
})

const estadoConductorTexto = computed(() => {
  if (tieneViajeActivo.value) return 'Conductor ocupado'
  return disponible.value
    ? 'Disponible para recibir viajes'
    : 'No disponible para solicitudes'
})

const estadoConductorDescripcion = computed(() => {
  if (tieneViajeActivo.value) {
    return `Viaje #${viajeActivo.value.id} en proceso`
  }

  if (disponible.value) {
    return 'MOTRIX está buscando solicitudes cercanas.'
  }

  return 'No recibirás solicitudes mientras estés fuera de línea.'
})

const estadoConductorColor = computed(() => {
  if (tieneViajeActivo.value) return 'primary'
  return disponible.value ? 'positive' : 'grey-6'
})

const estadoConductorIcono = computed(() => {
  if (tieneViajeActivo.value) return 'navigation'
  return disponible.value ? 'wifi' : 'wifi_off'
})

const gpsColor = computed(() => {
  if (gpsEstado.value === 'activo') return 'positive'
  if (gpsEstado.value === 'error') return 'negative'
  if (gpsEstado.value === 'buscando') return 'orange-8'
  return 'grey-6'
})

const gpsTexto = computed(() => gpsMensaje.value)

const obtenerMensajeError = (error, mensajeDefecto) => {
  return (
    error?.response?.data?.mensaje
    || error?.response?.data?.message
    || mensajeDefecto
  )
}

const convertirFechaJavaScript = (fecha) => {
  if (!fecha) return null

  if (fecha instanceof Date) {
    return Number.isNaN(fecha.getTime()) ? null : fecha
  }

  let textoFecha = String(fecha).trim().replace(' ', 'T')

  if (
    /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?$/.test(textoFecha)
  ) {
    textoFecha += 'Z'
  }

  const objetoFecha = new Date(textoFecha)
  return Number.isNaN(objetoFecha.getTime()) ? null : objetoFecha
}

const normalizarViajeActivo = (respuesta) => {
  let datos = respuesta

  if (
    datos === null
    || datos === undefined
    || datos === ''
    || datos === 'null'
  ) {
    return null
  }

  if (Array.isArray(datos)) {
    datos = datos.length > 0 ? datos[0] : null
  }

  if (
    datos
    && typeof datos === 'object'
    && !Array.isArray(datos)
    && !datos.id
  ) {
    if (Object.prototype.hasOwnProperty.call(datos, 'viaje')) {
      datos = datos.viaje
    } else if (Object.prototype.hasOwnProperty.call(datos, 'solicitud')) {
      datos = datos.solicitud
    } else if (Object.prototype.hasOwnProperty.call(datos, 'data')) {
      datos = datos.data
    }
  }

  if (Array.isArray(datos)) {
    datos = datos.length > 0 ? datos[0] : null
  }

  if (!datos || typeof datos !== 'object' || !datos.id) {
    return null
  }

  return datos
}

const getPasajeroNombre = (viaje) => {
  return (
    viaje?.pasajero?.persona?.nombre
    || viaje?.pasajero?.persona?.nombre_completo
    || viaje?.pasajero?.nombre
    || 'Pasajero no identificado'
  )
}

const getIniciales = (nombre = '') => {
  const partes = String(nombre)
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)

  return partes
    .map((parte) => parte.charAt(0).toUpperCase())
    .join('') || 'P'
}

const formatearMonto = (monto) => {
  const numero = Number.parseFloat(monto)
  return `Bs. ${Number.isFinite(numero) ? numero.toFixed(2) : '0.00'}`
}

const formatearDistancia = (distancia) => {
  const numero = Number.parseFloat(distancia)

  if (!Number.isFinite(numero)) {
    return 'Por calcular'
  }

  return `${numero.toFixed(2)} km`
}

/*
 * CORRECCIÓN: las fechas tipo YYYY-MM-DD se muestran directamente,
 * sin convertirlas a UTC ni restar un día en Bolivia.
 */
const formatearFecha = (fecha) =>
  fechaDDMMYYYY(fecha, 'Sin fecha')

const formatearFechaHora = (fecha) =>
  fechaHoraDDMMYYYY(fecha, 'Sin registro')

const formatearUltimaConexion = (fecha) =>
  fechaHoraUtcBolivia(fecha, 'Sin registro')

const getMetodoPagoIcono = (metodo) => {
  if (!metodo) return 'account_balance_wallet'
  if (metodo === 'Efectivo') return 'payments'
  if (metodo === 'Mixto') return 'account_balance_wallet'
  return 'qr_code_2'
}

const getEstadoColor = (estado) => {
  const valor = String(estado || '').trim().toLowerCase()

  if (valor === 'pendiente' || valor === 'buscando conductor') {
    return 'orange-8'
  }

  if (valor === 'aceptado') return 'primary'
  if (valor === 'llegó' || valor === 'llego') return 'positive'
  if (valor === 'en curso') return 'indigo-9'
  if (valor === 'finalizado') return 'positive'
  if (valor === 'cancelado') return 'negative'
  return 'grey-7'
}

const segundosRespuestaRestantes = (solicitud) => {
  ahora.value

  const vencimiento = convertirFechaJavaScript(
    solicitud?.respuesta_expira_en
  )

  if (!vencimiento) {
    const segundosBackend = Number(
      solicitud?.segundos_respuesta_restantes
    )

    return Number.isFinite(segundosBackend)
      ? Math.max(0, Math.ceil(segundosBackend))
      : 0
  }

  return Math.max(
    0,
    Math.ceil(
      (vencimiento.getTime() - ahora.value) / 1000
    )
  )
}

const turnoRespuestaVencido = (solicitud) => {
  return segundosRespuestaRestantes(solicitud) <= 0
}

const tiempoRespuestaRestante = (solicitud) => {
  const segundos = segundosRespuestaRestantes(solicitud)
  const minutos = Math.floor(segundos / 60)
  const restoSegundos = segundos % 60

  return `${minutos}:${String(restoSegundos).padStart(2, '0')}`
}

const numeroSeguro = (valor) => {
  const numero = Number.parseFloat(valor)
  return Number.isFinite(numero) ? numero : null
}

const obtenerCoordenadasConductor = () => {
  const latitud = numeroSeguro(ultimaUbicacion.value?.latitud)
  const longitud = numeroSeguro(ultimaUbicacion.value?.longitud)

  if (latitud === null || longitud === null) {
    return null
  }

  return [latitud, longitud]
}

const obtenerCoordenadasOrigenViaje = () => {
  const latitud = numeroSeguro(viajeActivo.value?.latitud_origen)
  const longitud = numeroSeguro(viajeActivo.value?.longitud_origen)

  if (latitud === null || longitud === null) {
    return null
  }

  return [latitud, longitud]
}

const obtenerCoordenadasDestinoViaje = () => {
  const latitud = numeroSeguro(viajeActivo.value?.latitud_destino)
  const longitud = numeroSeguro(viajeActivo.value?.longitud_destino)

  if (latitud === null || longitud === null) {
    return null
  }

  return [latitud, longitud]
}

const obtenerObjetivoNavegacion = () => {
  return viajeActivo.value?.estado === 'En Curso'
    ? obtenerCoordenadasDestinoViaje()
    : obtenerCoordenadasOrigenViaje()
}

const crearIconoNavegacion = (tipo) => {
  const configuracion = {
    conductor: {
      clase: 'driver',
      contenido: '🛵'
    },
    origen: {
      clase: 'pickup',
      contenido: 'P'
    },
    destino: {
      clase: 'destination',
      contenido: 'D'
    }
  }

  const datos = configuracion[tipo] || configuracion.conductor

  return L.divIcon({
    className: 'motrix-map-marker-wrapper',
    html: `
      <div class="motrix-map-marker ${datos.clase}">
        <span>${datos.contenido}</span>
      </div>
    `,
    iconSize: [38, 44],
    iconAnchor: [19, 42],
    popupAnchor: [0, -40]
  })
}

const eliminarCapaMapa = (capa) => {
  if (mapaNavegacion && capa) {
    mapaNavegacion.removeLayer(capa)
  }
}

const destruirMapaNavegacion = () => {
  proveedorMapaConductor.value = 'Preparando mapa...'
  // Invalida una creación pendiente al cambiar de viaje o proveedor.
  generacionMapaNavegacion += 1
  if (temporizadorMapaConductor) {
    window.clearTimeout(temporizadorMapaConductor)
    temporizadorMapaConductor = null
  }
  document.body.classList.remove('motrix-conductor-google-native')
  if (mapaNavegacion) {
    mapaNavegacion.remove()
  }

  mapaNavegacion = null
  vistaNavegacionCentrada = false
  ultimaCamaraConductor = null
  seguimientoAutomaticoMapa.value = true
  marcadorConductor = null
  marcadorOrigenViaje = null
  marcadorDestinoViaje = null
  lineaRutaNavegacion = null
  navegacionDistanciaKm.value = 0
  navegacionDuracionMin.value = 0
  navegacionCargando.value = false
  navegacionError.value = null
  ultimaRutaCalculadaEn = 0
  ultimoObjetivoRuta = ''
}

const colocarMarcadoresFijos = () => {
  if (!mapaNavegacion || !viajeActivo.value) return

  const origen = obtenerCoordenadasOrigenViaje()
  const destino = obtenerCoordenadasDestinoViaje()

  eliminarCapaMapa(marcadorOrigenViaje)
  eliminarCapaMapa(marcadorDestinoViaje)

  marcadorOrigenViaje = null
  marcadorDestinoViaje = null

  if (origen) {
    marcadorOrigenViaje = L.marker(origen, {
      icon: crearIconoNavegacion('origen')
    })
      .addTo(mapaNavegacion)
      .bindPopup(
        `<b>Punto de recogida</b><br>${viajeActivo.value.origen || 'Origen del pasajero'}`
      )
  }

  if (destino) {
    marcadorDestinoViaje = L.marker(destino, {
      icon: crearIconoNavegacion('destino')
    })
      .addTo(mapaNavegacion)
      .bindPopup(
        `<b>Destino</b><br>${viajeActivo.value.destino || 'Destino del viaje'}`
      )
  }
}

const actualizarMarcadorConductor = () => {
  if (!mapaNavegacion) return

  const ubicacion = obtenerCoordenadasConductor()

  if (!ubicacion) {
    eliminarCapaMapa(marcadorConductor)
    marcadorConductor = null
    return
  }

  if (!marcadorConductor) {
    marcadorConductor = L.marker(ubicacion, {
      icon: crearIconoNavegacion('conductor'),
      zIndexOffset: 1000
    })
      .addTo(mapaNavegacion)
      .bindPopup('<b>Tu ubicación actual</b>')
  } else {
    marcadorConductor.setLatLng(ubicacion)
  }
}

const calcularDistanciaLineaRecta = (origen, destino) => {
  if (!origen || !destino) return 0

  return Number.parseFloat(
    (L.latLng(origen).distanceTo(L.latLng(destino)) / 1000).toFixed(2)
  )
}

const dibujarRutaAlternativa = (origen, destino) => {
  eliminarCapaMapa(lineaRutaNavegacion)

  lineaRutaNavegacion = L.polyline(
    [origen, destino],
    {
      color: '#1976d2',
      weight: 5,
      opacity: 0.8,
      dashArray: '10, 8'
    }
  ).addTo(mapaNavegacion)

  navegacionDistanciaKm.value = calcularDistanciaLineaRecta(
    origen,
    destino
  )

  navegacionDuracionMin.value = navegacionDistanciaKm.value > 0
    ? (navegacionDistanciaKm.value / 25) * 60
    : 0
}

const calcularRutaNavegacion = async (forzar = false) => {
  if (!mapaNavegacion || !viajeActivo.value) return

  const origen = obtenerCoordenadasConductor()
  const destino = obtenerObjetivoNavegacion()

  if (!origen || !destino) {
    navegacionDistanciaKm.value = 0
    navegacionDuracionMin.value = 0
    return
  }

  const objetivoActual = [
    viajeActivo.value.id,
    viajeActivo.value.estado,
    destino[0].toFixed(5),
    destino[1].toFixed(5)
  ].join('|')

  const ahoraRuta = Date.now()
  const rutaReciente = ahoraRuta - ultimaRutaCalculadaEn < 15000

  if (
    !forzar
    && rutaReciente
    && ultimoObjetivoRuta === objetivoActual
  ) {
    return
  }

  navegacionCargando.value = true
  navegacionError.value = null

  try {
    const coordenadas = (
      `${origen[1]},${origen[0]};${destino[1]},${destino[0]}`
    )

    const response = await axios.get(
      `https://router.project-osrm.org/route/v1/driving/${coordenadas}`,
      {
        params: {
          overview: 'full',
          geometries: 'geojson',
          steps: false
        },
        timeout: 12000
      }
    )

    const ruta = response.data?.routes?.[0]

    if (!ruta?.geometry) {
      throw new Error('OSRM no devolvió una ruta válida.')
    }

    eliminarCapaMapa(lineaRutaNavegacion)

    lineaRutaNavegacion = L.geoJSON(
      ruta.geometry,
      {
        style: {
          color: viajeActivo.value.estado === 'En Curso'
            ? '#303f9f'
            : '#1976d2',
          weight: 6,
          opacity: 0.88
        }
      }
    ).addTo(mapaNavegacion)

    navegacionDistanciaKm.value = Number.parseFloat(
      (Number(ruta.distance || 0) / 1000).toFixed(2)
    )

    navegacionDuracionMin.value = Number.parseFloat(
      (Number(ruta.duration || 0) / 60).toFixed(1)
    )

    ultimaRutaCalculadaEn = ahoraRuta
    ultimoObjetivoRuta = objetivoActual
  } catch (error) {
    console.error('Error calculando navegación interna:', error)
    navegacionError.value = 'No se pudo cargar la ruta por calles.'
    dibujarRutaAlternativa(origen, destino)
  } finally {
    navegacionCargando.value = false
  }
}

const ajustarVistaMapaNavegacion = () => {
  if (!mapaNavegacion) return

  // En curso: enfocar al conductor y el destino, no la recogida anterior.
  const puntos = [
    obtenerCoordenadasConductor(),
    obtenerObjetivoNavegacion()
  ].filter(Boolean)

  if (puntos.length >= 2) {
    mapaNavegacion.fitBounds(
      L.latLngBounds(puntos),
      {
        padding: [35, 35],
        maxZoom: 16
      }
    )
    return
  }

  if (puntos.length === 1) {
    mapaNavegacion.setView(puntos[0], 16)
    return
  }

  mapaNavegacion.setView([-14.8308, -64.9024], 14)
}

const actualizarMapaNavegacion = async (forzarRuta = false) => {
  if (!mapaNavegacion || !tieneViajeActivo.value) return

  colocarMarcadoresFijos()
  actualizarMarcadorConductor()
  if (!vistaNavegacionCentrada) {
    vistaNavegacionCentrada = true
    ajustarVistaMapaNavegacion()
  } else if (seguimientoAutomaticoMapa.value) {
    const ubicacion = obtenerCoordenadasConductor()
    const cambioSuficiente = ubicacion && (
      !ultimaCamaraConductor
      || Math.abs(ubicacion[0] - ultimaCamaraConductor[0]) >= 0.00015
      || Math.abs(ubicacion[1] - ultimaCamaraConductor[1]) >= 0.00015
    )
    if (cambioSuficiente) {
      mapaNavegacion.setView(ubicacion, 16)
      ultimaCamaraConductor = [...ubicacion]
    }
  }
  await calcularRutaNavegacion(forzarRuta)
}

const inicializarMapaNavegacion = async (forzarRuta = true) => {
  if (!tieneViajeActivo.value) {
    destruirMapaNavegacion()
    return
  }

  // El cambio de estado, el GPS y el montaje pueden activar este método juntos.
  // Se serializa la creación para no montar dos mapas en el mismo contenedor.
  if (inicializacionMapaNavegacion) {
    try {
      await inicializacionMapaNavegacion
    } catch (error) {
      console.warn('No se pudo completar la creación anterior del mapa:', error)
    }
    if (!tieneViajeActivo.value) return
    if (mapaNavegacion) {
      await actualizarMapaNavegacion(forzarRuta)
      return
    }
  }

  const generacion = generacionMapaNavegacion
  const tarea = async () => {
  await nextTick()

  const contenedor = document.getElementById(
    'mapa-navegacion-conductor'
  )

  if (!contenedor) return

  if (!mapaNavegacion) {
    await prepararGoogleMaps()
    if (!contenedor.isConnected || !tieneViajeActivo.value || generacion !== generacionMapaNavegacion) return
    const creado = await crearMapaMotrix(contenedor, {
      zoomControl: true,
      attributionControl: true
    })
    if (!contenedor.isConnected || !tieneViajeActivo.value || generacion !== generacionMapaNavegacion) {
      creado.remove()
      return
    }
    mapaNavegacion = creado.setView([-14.8308, -64.9024], 14)
    mapaNavegacion.on('dragstart', () => {
      seguimientoAutomaticoMapa.value = false
    })
    proveedorMapaConductor.value = mapaNavegacion.isNative ? 'Google Maps Android' : 'Mapa de respaldo'

    document.body.classList.toggle('motrix-conductor-google-native', Boolean(mapaNavegacion.isNative))
    // En Android mantenemos Google Maps nativo. No mostramos avisos ni
    // cambiamos de proveedor por un retraso temporal de descarga de calles:
    // el SDK continúa cargando el mapa en el mismo contenedor.
    if (!mapaNavegacion.isNative && vistaConductorMovil.value) {
      temporizadorMapaConductor = window.setTimeout(async () => {
        if (mapaNavegacion && !cambiandoMapa.value) {
          await cambiarProveedorMapaConductor()
        }
      }, 14000)
    }
    if (!mapaNavegacion.isNative) {
      L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
          attribution: '© OpenStreetMap',
          maxZoom: 19
        }
      ).addTo(mapaNavegacion)
    }
  }

  window.setTimeout(() => {
    mapaNavegacion?.invalidateSize()
  }, 150)

  await actualizarMapaNavegacion(forzarRuta)
  }
  const proceso = tarea()
  inicializacionMapaNavegacion = proceso
  try {
    await proceso
  } catch (error) {
    console.error('No se pudo inicializar el mapa de navegación:', error)
    $q.notify({
      type: 'negative',
      position: 'top',
      timeout: 8000,
      message: esAppNativa
        ? 'Google Maps no pudo iniciarse. Comprueba conexión, permisos y configuración de Google Maps.'
        : 'No se pudo cargar el mapa. Intenta nuevamente.'
    })
  } finally {
    if (inicializacionMapaNavegacion === proceso) {
      inicializacionMapaNavegacion = null
    }
  }
}

const cambiarProveedorMapaConductor = async () => {
  if (esAppNativa || cambiandoMapa.value) return
  cambiandoMapa.value = true
  try {
    destruirMapaNavegacion()
    alternarMapaAlternativo()
    usarMapaAlternativo.value = mapaAlternativoActivo()
    await prepararGoogleMaps()
    await nextTick()
    await inicializarMapaNavegacion(true)
  } finally {
    cambiandoMapa.value = false
  }
}

const mostrarDiagnosticoConductor = async () => {
  dialogDiagnosticoConductor.value = true
  cargandoDiagnosticoConductor.value = true
  diagnosticoConductor.value = null
  try {
    const estado = window.__MOTRIX_NATIVE_APP__
      ? await pluginDiagnosticoConductor.estado()
      : { paquete: 'Navegador web', claveConfigurada: false, serviciosGoogle: 'No aplica', firmaSha1: 'No aplica' }
    const elemento = document.querySelector('#mapa-navegacion-conductor capacitor-google-map')
    const dimensiones = elemento?.getBoundingClientRect()
    diagnosticoConductor.value = {
      ...estado,
      motor: proveedorMapaConductor.value,
      cargaCalles: estadoCargaGoogleMapsNativo(),
      vista: dimensiones ? Math.round(dimensiones.width) + ' x ' + Math.round(dimensiones.height) + ' px' : 'Sin mapa nativo visible',
      conexion: navigator.onLine ? 'Conectado' : 'Sin conexión',
      gps: gpsMensaje.value
    }
  } catch (error) {
    diagnosticoConductor.value = { error: String(error?.message || error) }
  } finally {
    cargandoDiagnosticoConductor.value = false
  }
}

const centrarMapaNavegacion = async () => {
  seguimientoAutomaticoMapa.value = true
  if (!mapaNavegacion) {
    await inicializarMapaNavegacion(true)
    return
  }

  const ubicacion = obtenerCoordenadasConductor()
  if (ubicacion) {
    mapaNavegacion.setView(ubicacion, 16)
    ultimaCamaraConductor = [...ubicacion]
  } else {
    ajustarVistaMapaNavegacion()
  }
  await calcularRutaNavegacion(true)
}

const alternarSeguimientoMapa = () => {
  seguimientoAutomaticoMapa.value = !seguimientoAutomaticoMapa.value
  if (seguimientoAutomaticoMapa.value) {
    centrarMapaNavegacion()
  }
}

const esperar = (milisegundos) => {
  return new Promise((resolve) => {
    window.setTimeout(resolve, milisegundos)
  })
}

const prepararAudioNotificaciones = async () => {
  try {
    const AudioContexto = window.AudioContext || window.webkitAudioContext

    if (!AudioContexto) return false

    if (!audioContexto) {
      audioContexto = new AudioContexto()
    }

    if (audioContexto.state === 'suspended') {
      await audioContexto.resume()
    }

    return audioContexto.state === 'running'
  } catch (error) {
    console.warn('No se pudo habilitar el audio de notificaciones:', error)
    return false
  }
}

const reproducirSonidoSolicitud = async () => {
  // El aviso se reproduce desde un gesto previo del conductor que habilitó audio.
  // Un sonido local permite una alerta más reconocible que tres pitidos simples.
  try {
    await prepararAudioNotificaciones()

    const audio = new Audio('/sounds/motrix_solicitud.wav')
    audio.volume = 1
    await audio.play()

    if (typeof navigator.vibrate === 'function') {
      navigator.vibrate([300, 120, 300, 120, 450])
    }
  } catch (error) {
    // Respaldo cuando el navegador impide reproducir archivos de sonido.
    // El sistema seguirá mostrando la alerta visual aunque se bloquee el audio.
    console.warn('MOTRIX: sonido de solicitud no disponible:', error)
    if (audioContexto?.state === 'running') {
      const inicio = audioContexto.currentTime
      ;[880, 1175, 1480, 1175, 1480].forEach((frecuencia, indice) => {
        const oscilador = audioContexto.createOscillator()
        const ganancia = audioContexto.createGain()
        const empieza = inicio + indice * 0.22
        oscilador.type = 'triangle'
        oscilador.frequency.setValueAtTime(frecuencia, empieza)
        ganancia.gain.setValueAtTime(0.0001, empieza)
        ganancia.gain.exponentialRampToValueAtTime(0.62, empieza + 0.02)
        ganancia.gain.exponentialRampToValueAtTime(0.0001, empieza + 0.19)
        oscilador.connect(ganancia)
        ganancia.connect(audioContexto.destination)
        oscilador.start(empieza)
        oscilador.stop(empieza + 0.20)
      })
    }
  }
}

const cerrarAlertaSolicitud = (solicitudId = null) => {
  if (
    solicitudId
    && Number(solicitudDestacada.value?.id) !== Number(solicitudId)
  ) {
    return
  }

  dialogNuevaSolicitud.value = false
  solicitudDestacada.value = null
}

const mostrarAlertaSolicitud = async (solicitud) => {
  const solicitudId = Number(solicitud?.id)

  if (
    !solicitudId
    || !disponible.value
    || tieneViajeActivo.value
    || solicitudesNotificadas.has(solicitudId)
  ) {
    return
  }

  solicitudesNotificadas.add(solicitudId)
  solicitudDestacada.value = solicitud
  dialogNuevaSolicitud.value = true

  $q.notify({
    color: 'positive',
    textColor: 'white',
    icon: 'notifications_active',
    message: `Nueva solicitud de ${getPasajeroNombre(solicitud)}.`,
    caption: `${formatearDistancia(solicitud.distancia_recogida_km)} hasta el pasajero · revisa el recorrido y propone tu tarifa`,
    position: 'top',
    timeout: 7000,
    actions: [
      {
        label: 'VER',
        color: 'white',
        handler: () => {
          solicitudDestacada.value = solicitud
          dialogNuevaSolicitud.value = true
        }
      }
    ]
  })

  await reproducirSonidoSolicitud()
}

const sincronizarSolicitudRecibida = async (solicitudEvento) => {
  if (!disponible.value || tieneViajeActivo.value) return

  const solicitudId = Number(solicitudEvento?.id)

  for (let intento = 0; intento < 5; intento += 1) {
    await cargarSolicitudesDisponibles()

    const solicitudAsignada = solicitudes.value.find(
      (item) => Number(item?.id) === solicitudId
    )

    if (solicitudAsignada) {
      await mostrarAlertaSolicitud(solicitudAsignada)
      return
    }

    if (intento < 4) {
      await esperar(550)
    }
  }
}


const procesarEventoSolicitudConductor = async (data) => {
  const solicitud = data?.solicitud || null

  if (
    !solicitud?.id
    || Number(solicitud?.mototaxista_id || 0) !== MOTOTAXISTA_ID
  ) {
    return
  }

  ultimaSincronizacionOperacion = Date.now()

  const estado = String(solicitud?.estado || '')
    .trim()
    .toLowerCase()

  if (
    estado === 'pendiente'
    || estado === 'buscando conductor'
  ) {
    await sincronizarSolicitudRecibida(solicitud)
    return
  }

  await refrescarOperacion()

  if (
    estado === 'finalizado'
    || estado === 'cancelado'
  ) {
    await obtenerGanancias()
  }
}


const obtenerEndpointAutorizacionRealtime = () => {
  const baseConfigurada = String(
    api?.defaults?.baseURL || ''
  ).trim().replace(/\/+$/, '')

  if (/^https?:\/\//i.test(baseConfigurada)) {
    return `${baseConfigurada}/broadcasting/auth`
  }

  return BROADCAST_AUTH_URL
}

const obtenerCabecerasAutorizacionRealtime = () => {
  const token = localStorage.getItem('motrix_token') || ''

  return {
    Accept: 'application/json',
    ...(token
      ? { Authorization: `Bearer ${token}` }
      : {})
  }
}

const normalizarIncidenciaActiva = () => {
  incidenciaActiva.value = incidenciasViaje.value.find((item) => {
    return ['Reportado', 'Recibido', 'En atención'].includes(
      String(item?.estado || '')
    )
  }) || null
}

const agregarOActualizarIncidencia = (incidencia) => {
  if (!incidencia?.id) return

  const indice = incidenciasViaje.value.findIndex(
    (item) => Number(item?.id) === Number(incidencia.id)
  )

  if (indice >= 0) {
    incidenciasViaje.value.splice(indice, 1, incidencia)
  } else {
    incidenciasViaje.value.unshift(incidencia)
  }

  normalizarIncidenciaActiva()
}

const cargarIncidenciasViaje = async (silencioso = false) => {
  if (!viajeActivo.value?.id) {
    incidenciasViaje.value = []
    incidenciaActiva.value = null
    return
  }

  try {
    const response = await api.get(
      `/conductor/solicitudes/${viajeActivo.value.id}/incidencias`,
      { params: { _t: Date.now() } }
    )

    incidenciasViaje.value = Array.isArray(response.data?.incidencias)
      ? response.data.incidencias
      : []

    incidenciaActiva.value = response.data?.incidencia_activa || null
  } catch (error) {
    if (!silencioso) {
      $q.notify({
        type: 'negative',
        message: obtenerMensajeError(
          error,
          'No se pudieron consultar las incidencias del viaje.'
        )
      })
    }
  }
}

const obtenerUbicacionSos = async () => {
  if (!navigator.geolocation) {
    sosEstadoGps.value = 'Este dispositivo no permite obtener la ubicación.'
    return
  }

  sosObteniendoUbicacion.value = true
  sosEstadoGps.value = 'Obteniendo ubicación actual...'

  await new Promise((resolve) => {
    navigator.geolocation.getCurrentPosition(
      (posicion) => {
        sosUbicacion.value = {
          latitud: posicion.coords.latitude,
          longitud: posicion.coords.longitude,
          precision_metros: posicion.coords.accuracy ?? null
        }
        sosEstadoGps.value = 'Ubicación capturada correctamente.'
        resolve()
      },
      (error) => {
        console.warn('No se pudo obtener la ubicación SOS:', error)

        const latitudGuardada = Number(ultimaUbicacion.value?.latitud)
        const longitudGuardada = Number(ultimaUbicacion.value?.longitud)

        if (
          Number.isFinite(latitudGuardada)
          && Number.isFinite(longitudGuardada)
        ) {
          sosUbicacion.value = {
            latitud: latitudGuardada,
            longitud: longitudGuardada,
            precision_metros: null
          }
          sosEstadoGps.value = 'Se utilizará la última ubicación registrada del conductor.'
        } else {
          sosEstadoGps.value = 'No se pudo obtener el GPS. La alerta se enviará sin ubicación.'
        }

        resolve()
      },
      {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 15000
      }
    )
  })

  sosObteniendoUbicacion.value = false
}

const abrirDialogoSos = async () => {
  if (!sosDisponible.value) {
    $q.notify({
      type: 'warning',
      message: 'El botón SOS solo está disponible durante un viaje activo.'
    })
    return
  }

  sosTipo.value = ''
  sosDescripcion.value = ''
  sosUbicacion.value = {
    latitud: null,
    longitud: null,
    precision_metros: null
  }
  sosEstadoGps.value = 'Obteniendo ubicación actual...'
  dialogSos.value = true
  await obtenerUbicacionSos()
}

const enviarAlertaSos = async () => {
  if (!sosTipo.value || !viajeActivo.value?.id || sosEnviando.value) {
    return
  }

  sosEnviando.value = true

  try {
    const payload = {
      tipo: sosTipo.value,
      descripcion: String(sosDescripcion.value || '').trim() || null,
      latitud: sosUbicacion.value.latitud,
      longitud: sosUbicacion.value.longitud,
      precision_metros: sosUbicacion.value.precision_metros
    }

    const response = await api.post(
      `/conductor/solicitudes/${viajeActivo.value.id}/incidencias`,
      payload
    )

    agregarOActualizarIncidencia(response.data?.incidencia)
    dialogSos.value = false

    $q.notify({
      color: 'negative',
      textColor: 'white',
      icon: 'sos',
      message: response.data?.mensaje || 'La alerta fue enviada a la central MOTRIX.',
      caption: response.data?.advertencia,
      position: 'top',
      timeout: 10000
    })
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: obtenerMensajeError(
        error,
        'No se pudo enviar la alerta SOS.'
      )
    })
  } finally {
    sosEnviando.value = false
  }
}

const procesarIncidenciaTiempoReal = async (data, actualizada = false) => {
  const incidencia = data?.incidencia

  if (
    !incidencia
    || Number(incidencia.solicitud_id) !== Number(viajeActivo.value?.id)
  ) {
    return
  }

  agregarOActualizarIncidencia(incidencia)

  if (actualizada) {
    $q.notify({
      color: incidencia.estado === 'Resuelto' ? 'positive' : 'orange-9',
      textColor: 'white',
      icon: incidencia.estado === 'Resuelto' ? 'check_circle' : 'support_agent',
      message: `La alerta ${incidencia.codigo || ''} está ${incidencia.estado}.`,
      caption: incidencia.nota_administrador || 'La central MOTRIX actualizó la atención.',
      position: 'top',
      timeout: 7000
    })
  }
}

const salirCanalIncidencias = () => {
  if (!echoInstance || !canalIncidenciasSolicitudId) return

  echoInstance.leave(`viajes.incidencias.${canalIncidenciasSolicitudId}`)
  canalIncidenciasSolicitudId = null
}

const sincronizarCanalIncidencias = async () => {
  const solicitudId = Number(viajeActivo.value?.id || 0)

  if (!solicitudId) {
    salirCanalIncidencias()
    incidenciasViaje.value = []
    incidenciaActiva.value = null
    return
  }

  if (!REVERB_HABILITADO || !echoInstance) {
    // Mantener el historial y estado de incidencias SOS aun sin Reverb.
    await cargarIncidenciasViaje(true)
    return
  }

  if (Number(canalIncidenciasSolicitudId) === solicitudId) {
    await cargarIncidenciasViaje(true)
    return
  }

  salirCanalIncidencias()
  canalIncidenciasSolicitudId = solicitudId

  echoInstance
    .private(`viajes.incidencias.${solicitudId}`)
    .listen('.IncidenciaViajeReportada', (data) => {
      procesarIncidenciaTiempoReal(data, false).catch(console.error)
    })
    .listen('.IncidenciaViajeActualizada', (data) => {
      procesarIncidenciaTiempoReal(data, true).catch(console.error)
    })

  await cargarIncidenciasViaje(true)
}

const inicializarWebsocket = () => {
  if (!REVERB_HABILITADO || echoInstance) return

  try {
    echoInstance = new Echo({
      ...echoOptions(),
      authEndpoint: obtenerEndpointAutorizacionRealtime(),
      auth: {
        headers: obtenerCabecerasAutorizacionRealtime()
      }
    })

    const conexion = echoInstance.connector?.pusher?.connection

    conexion?.bind('connected', () => {
      websocketConectado.value = true
      refrescarOperacion().catch(() => {})
    })

    conexion?.bind('disconnected', () => {
      websocketConectado.value = false
    })

    conexion?.bind('error', (error) => {
      console.error('Error de conexión con Reverb:', error)
      websocketConectado.value = false
    })

    echoInstance
      .private(`conductor.${MOTOTAXISTA_ID}.solicitudes`)
      .listen('.SolicitudCreada', (data) => {
        procesarEventoSolicitudConductor(data).catch((error) => {
          console.error('Error procesando solicitud en tiempo real:', error)
        })
      })
      .listen('.SolicitudActualizada', (data) => {
        procesarEventoSolicitudConductor(data).catch((error) => {
          console.error('Error procesando estado de viaje en tiempo real:', error)
        })
      })
  } catch (error) {
    console.error('Error inicializando Laravel Echo:', error)
    websocketConectado.value = false
  }
}

const desconectarWebsocket = () => {
  if (!echoInstance) return

  salirCanalIncidencias()
  echoInstance.leave(`conductor.${MOTOTAXISTA_ID}.solicitudes`)
  echoInstance.disconnect()
  echoInstance = null
  websocketConectado.value = false
}

const cargarMototaxista = async () => {
  const response = await api.get(
    '/conductor/perfil',
    { params: { _t: Date.now() } }
  )

  mototaxista.value = response.data || null
  disponible.value = Boolean(response.data?.disponible)

  const latitud = numeroSeguro(response.data?.latitud)
  const longitud = numeroSeguro(response.data?.longitud)

  if (latitud !== null && longitud !== null) {
    ultimaUbicacion.value = {
      latitud,
      longitud
    }
  }
}

const obtenerViajeActivo = async () => {
  try {
    const response = await api.get(
      '/conductor/viaje-activo',
      { params: { _t: Date.now() } }
    )

    viajeActivo.value = normalizarViajeActivo(response.data)
  } catch (error) {
    console.error('Error obteniendo viaje activo:', error)
    viajeActivo.value = null
  }
}

const cargarSolicitudesDisponibles = async () => {
  if (!disponible.value || tieneViajeActivo.value) {
    solicitudes.value = []
    solicitudesInicializadas = true
    cerrarAlertaSolicitud()
    return
  }

  const idsAnteriores = new Set(
    solicitudes.value.map((item) => Number(item?.id)).filter(Boolean)
  )

  try {
    const response = await api.get(
      '/conductor/solicitudes-disponibles',
      { params: { _t: Date.now() } }
    )

    const datos = response.data
    let solicitudesActuales = []

    if (Array.isArray(datos)) {
      solicitudesActuales = datos
    } else if (Array.isArray(datos?.data)) {
      solicitudesActuales = datos.data
    } else if (Array.isArray(datos?.solicitudes)) {
      solicitudesActuales = datos.solicitudes
    }

    solicitudes.value = solicitudesActuales

    const idsActuales = new Set(
      solicitudesActuales.map((item) => Number(item?.id)).filter(Boolean)
    )

    if (
      solicitudDestacada.value?.id
      && !idsActuales.has(Number(solicitudDestacada.value.id))
    ) {
      cerrarAlertaSolicitud(solicitudDestacada.value.id)
    }

    if (solicitudesInicializadas) {
      const nuevaSolicitud = solicitudesActuales.find((item) => {
        const itemId = Number(item?.id)
        return itemId && !idsAnteriores.has(itemId)
      })

      if (nuevaSolicitud) {
        await mostrarAlertaSolicitud(nuevaSolicitud)
      }
    }

    solicitudesInicializadas = true
  } catch (error) {
    console.error('Error cargando solicitudes disponibles:', error)
    solicitudes.value = []
  }
}

const obtenerCalificacion = (item) => {
  const numero = Number.parseFloat(
    item?.calificacion
  )

  return Number.isFinite(numero)
    ? Math.min(5, Math.max(1, numero))
    : 0
}

const tieneCalificacion = (item) => {
  return obtenerCalificacion(item) > 0
}

const obtenerGanancias = async () => {
  try {
    const response = await api.get(
      '/conductor/ganancias',
      { params: { _t: Date.now() } }
    )

    ganancias.value = {
      viajes_totales:
        Number(response.data?.viajes_totales) || 0,

      ganancia_efectivo:
        Number(response.data?.ganancia_efectivo) || 0,

      ganancia_qr:
        Number(response.data?.ganancia_qr) || 0,

      total_recaudado:
        Number(response.data?.total_recaudado) || 0,

      promedio_calificacion:
        Number(response.data?.promedio_calificacion) || 0,

      total_calificaciones:
        Number(response.data?.total_calificaciones) || 0
    }

    historial.value = Array.isArray(response.data?.detalles_pagos)
      ? response.data.detalles_pagos
      : []

    ultimaSincronizacionGanancias = Date.now()
  } catch (error) {
    console.error('Error cargando ganancias:', error)
  }
}

const refrescarOperacion = async () => {
  if (refrescoOperacionEnCurso) return

  refrescoOperacionEnCurso = true

  try {
    await cargarMototaxista()
    await obtenerViajeActivo()
    await cargarSolicitudesDisponibles()
    ultimaSincronizacionOperacion = Date.now()
  } finally {
    refrescoOperacionEnCurso = false
  }
}

const cargarTodo = async (mostrarCarga = false) => {
  if (mostrarCarga) loading.value = true

  try {
    await refrescarOperacion()
    await obtenerGanancias()
  } catch (error) {
    console.error('Error actualizando el panel:', error)

    if (mostrarCarga) {
      $q.notify({
        type: 'negative',
        message: obtenerMensajeError(error, 'No se pudo actualizar el panel.')
      })
    }
  } finally {
    loading.value = false
  }
}

const cambiarDisponibilidad = async (nuevoEstado) => {
  if (cambiandoDisponibilidad.value) return

  if (nuevoEstado) {
    await prepararAudioNotificaciones()
  }

  const estadoAnterior = disponible.value
  cambiandoDisponibilidad.value = true

  try {
    if (nuevoEstado) {
      // Solicitar el permiso mediante Android/Capacitor antes de usar Geolocation
      // evita que el WebView gestione el diálogo y pierda el flujo del panel.
      if (esAppNativa) {
        const permisoUbicacion = await solicitarPermisoUbicacion()
        if (!permisoUbicacion) {
          $q.notify({
            type: 'warning',
            timeout: 7000,
            message: 'Para conectarte necesitas permitir la ubicación mientras usas MOTRIX. Tu sesión seguirá abierta.'
          })
          return
        }
      }

      const posicion = await obtenerPosicionActual()
      await enviarUbicacion(posicion)

      await api.patch(
        '/conductor/disponibilidad',
        { disponible: true }
      )

      disponible.value = true
      iniciarSeguimientoGPS()

      // Iniciar el servicio nativo una sola vez, después de confirmar
      // la disponibilidad en el servidor. No depende del refresco periódico.
      const seguimientoPersistente = await iniciarUbicacionEnSegundoPlano()
      if (!seguimientoPersistente && window?.Capacitor?.isNativePlatform?.()) {
        $q.notify({
          type: 'warning',
          timeout: 7000,
          message: 'Quedaste en línea, pero no se pudo activar la ubicación en segundo plano. Revisa los permisos de ubicación.'
        })
      }

      $q.notify({
        type: 'positive',
        icon: 'wifi',
        message: 'Estás en línea y disponible para recibir viajes.',
        position: 'top'
      })
    } else {
      await api.patch(
        '/conductor/disponibilidad',
        { disponible: false }
      )

      disponible.value = false
      solicitudes.value = []
      detenerSeguimientoGPS()
      await detenerUbicacionEnSegundoPlano()

      $q.notify({
        type: 'info',
        icon: 'wifi_off',
        message: 'Ahora estás fuera de línea.',
        position: 'top'
      })
    }

      try {
        await refrescarOperacion()
      } catch (errorRefresco) {
        console.error('Error refrescando panel tras disponibilidad:', errorRefresco)
        $q.notify({
          type: 'warning',
          message: 'Disponibilidad cambiada, pero no se pudo actualizar el panel.'
        })
      }
  } catch (error) {
    console.error('Error cambiando disponibilidad:', error)
    disponible.value = estadoAnterior

    $q.notify({
      type: 'negative',
      message: obtenerMensajeError(
        error,
        nuevoEstado
          ? 'No se pudo activar el modo en línea. Verifica el GPS.'
          : 'No se pudo cambiar la disponibilidad.'
      )
    })
  } finally {
    cambiandoDisponibilidad.value = false
  }
}

const obtenerPosicionActual = () => {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) {
      reject(new Error('El navegador no admite geolocalización.'))
      return
    }

    gpsEstado.value = 'buscando'
    gpsMensaje.value = 'Obteniendo ubicación...'

    navigator.geolocation.getCurrentPosition(
      (posicion) => {
        gpsEstado.value = 'activo'
        gpsMensaje.value = 'Ubicación activa'
        resolve(posicion)
      },
      (error) => {
        gpsEstado.value = 'error'

        if (error.code === 1) {
          gpsMensaje.value = 'Permiso de ubicación denegado'
        } else if (error.code === 2) {
          gpsMensaje.value = 'Ubicación no disponible'
        } else if (error.code === 3) {
          gpsMensaje.value = 'Tiempo de espera agotado'
        } else {
          gpsMensaje.value = 'No se pudo obtener el GPS'
        }

        reject(error)
      },
      {
        enableHighAccuracy: true,
        timeout: 15000,
        maximumAge: 5000
      }
    )
  })
}

const enviarUbicacion = async (posicion) => {
  const latitud = posicion.coords.latitude
  const longitud = posicion.coords.longitude

  // El marcador propio responde al GPS antes de recibir la respuesta HTTP.
  // El pasajero solo recibe esta posicion despues de que la API la confirme.
  ultimaUbicacion.value = { latitud, longitud }
  gpsEstado.value = 'activo'
  gpsMensaje.value = 'Sincronizando ubicación...'

  await api.patch(
    '/conductor/ubicacion',
    { latitud, longitud }
  )

  gpsMensaje.value = 'Ubicación compartida'
  ultimaUbicacionEnviada = Date.now()
}

const iniciarSeguimientoGPS = () => {
  if (!navigator.geolocation || gpsWatchId !== null) return

  gpsEstado.value = 'buscando'
  gpsMensaje.value = 'Activando seguimiento GPS...'

  gpsWatchId = navigator.geolocation.watchPosition(
    async (posicion) => {
      gpsEstado.value = 'activo'
      gpsMensaje.value = 'Ubicación activa'

      if (Date.now() - ultimaUbicacionEnviada < 10000) return

      try {
        await enviarUbicacion(posicion)
      } catch (error) {
        console.error('Error enviando ubicación:', error)
        gpsEstado.value = 'error'
        gpsMensaje.value = 'Error sincronizando ubicación'
      }
    },
    (error) => {
      console.error('Error de seguimiento GPS:', error)
      gpsEstado.value = 'error'

      if (error.code === 1) {
        gpsMensaje.value = 'Permiso de ubicación denegado'
      } else {
        gpsMensaje.value = 'Seguimiento GPS interrumpido'
      }
    },
    {
      enableHighAccuracy: true,
      timeout: 15000,
      maximumAge: 5000
    }
  )
}

const detenerSeguimientoGPS = () => {
  if (gpsWatchId !== null && navigator.geolocation) {
    navigator.geolocation.clearWatch(gpsWatchId)
  }

  gpsWatchId = null
  gpsEstado.value = 'inactivo'
  gpsMensaje.value = 'GPS desactivado'
}

const proponerTarifa = async (viaje) => {
  if (turnoRespuestaVencido(viaje)) {
    cerrarAlertaSolicitud(viaje.id)
    await cargarSolicitudesDisponibles()
    return
  }

  const precio = Number(tarifasPropuestas[viaje.id] || 0)

  if (!Number.isFinite(precio) || precio <= 0) {
    $q.notify({
      type: 'warning',
      message: 'Ingresa una tarifa válida antes de enviarla.',
      position: 'top'
    })
    return
  }

  accionando.value = `proponer-${viaje.id}`

  try {
    const response = await api.post(
      `/conductor/solicitudes/${viaje.id}/proponer-tarifa`,
      { precio }
    )

    solicitudes.value = []
    disponible.value = false
    cerrarAlertaSolicitud(viaje.id)
    delete tarifasPropuestas[viaje.id]

    $q.notify({
      type: 'positive',
      icon: 'request_quote',
      message: response.data?.mensaje || 'Tarifa enviada. Espera la respuesta del pasajero.',
      position: 'top'
    })

    await refrescarOperacion()
  } catch (error) {
    console.error('Error proponiendo tarifa:', error)

    $q.notify({
      type: 'negative',
      message: obtenerMensajeError(error, 'No se pudo enviar la tarifa.')
    })

    await refrescarOperacion()
  } finally {
    accionando.value = null
  }
}

const rechazarViaje = async (viaje) => {
  if (turnoRespuestaVencido(viaje)) {
    cerrarAlertaSolicitud(viaje.id)
    await cargarSolicitudesDisponibles()
    return
  }

  accionando.value = `rechazar-${viaje.id}`

  try {
    const response = await api.post(
      `/conductor/solicitudes/${viaje.id}/rechazar`,
      {}
    )

    solicitudes.value = []
    cerrarAlertaSolicitud(viaje.id)

    $q.notify({
      type: response.data?.reasignado ? 'info' : 'warning',
      message: response.data?.mensaje || 'Solicitud rechazada.',
      position: 'top'
    })

    await refrescarOperacion()
  } catch (error) {
    console.error('Error rechazando viaje:', error)

    $q.notify({
      type: 'negative',
      message: obtenerMensajeError(
        error,
        'No se pudo rechazar la solicitud.'
      )
    })

    await refrescarOperacion()
  } finally {
    accionando.value = null
  }
}

const cambiarEstadoViaje = async (
  viaje,
  nuevoEstado,
  datosAdicionales = {}
) => {
  await api.put(
    `/conductor/solicitudes/${viaje.id}/estado`,
    {
      estado: nuevoEstado,
      ...datosAdicionales
    }
  )

  await refrescarOperacion()
  await obtenerGanancias()
}

const marcarLlegada = async (viaje) => {
  accionando.value = `llegue-${viaje.id}`

  try {
    await cambiarEstadoViaje(viaje, 'Llegó')

    $q.notify({
      type: 'positive',
      icon: 'person_pin_circle',
      message: 'Llegada confirmada. El pasajero fue notificado.',
      position: 'top'
    })
  } catch (error) {
    console.error('Error confirmando llegada:', error)

    $q.notify({
      type: 'negative',
      message: obtenerMensajeError(
        error,
        'No se pudo confirmar la llegada.'
      )
    })
  } finally {
    accionando.value = null
  }
}

const iniciarViaje = async (viaje) => {
  accionando.value = `iniciar-${viaje.id}`

  try {
    await cambiarEstadoViaje(viaje, 'En Curso')

    $q.notify({
      type: 'positive',
      icon: 'navigation',
      message: 'Viaje iniciado. Dirígete al destino.',
      position: 'top'
    })
  } catch (error) {
    console.error('Error iniciando viaje:', error)

    $q.notify({
      type: 'negative',
      message: obtenerMensajeError(error, 'No se pudo iniciar el viaje.')
    })
  } finally {
    accionando.value = null
  }
}

const confirmarCancelacion = (viaje) => {
  $q.dialog({
    title: 'Cancelar viaje',
    message: 'Indica brevemente el motivo de cancelación.',
    prompt: {
      model: '',
      type: 'text',
      isValid: (valor) => String(valor || '').trim().length >= 3
    },
    cancel: {
      label: 'Volver',
      flat: true
    },
    ok: {
      label: 'Cancelar viaje',
      color: 'negative'
    },
    persistent: true
  }).onOk(async (motivo) => {
    accionando.value = `cancelar-${viaje.id}`

    try {
      await cambiarEstadoViaje(
        viaje,
        'Cancelado',
        { motivo_cancelacion: String(motivo).trim() }
      )

      $q.notify({
        type: 'warning',
        message: 'El viaje fue cancelado.',
        position: 'top'
      })
    } catch (error) {
      console.error('Error cancelando viaje:', error)

      $q.notify({
        type: 'negative',
        message: obtenerMensajeError(error, 'No se pudo cancelar el viaje.')
      })
    } finally {
      accionando.value = null
    }
  })
}

const abrirModalCobro = (viaje) => {
  viajeSeleccionado.value = viaje
  pagoQrActivo.value = ['QR', 'Transferencia / QR'].includes(
    String(viaje?.metodo_pago || '')
  )
  pagoMixtoActivo.value = String(
    viaje?.metodo_pago || ''
  ) === 'Mixto'
  montoEfectivoMixto.value = null
  dialogCobro.value = true
}

const activarPagoQr = () => {
  pagoQrActivo.value = true
  pagoMixtoActivo.value = false
  montoEfectivoMixto.value = null
}

const activarPagoMixto = () => {
  pagoMixtoActivo.value = !pagoMixtoActivo.value
  pagoQrActivo.value = false

  if (!pagoMixtoActivo.value) {
    montoEfectivoMixto.value = null
  }
}

const irAPerfilQr = () => {
  dialogCobro.value = false
  router.push('/conductor/perfil')
}

const procesarFinalizacionMixta = async () => {
  if (!qrPagoConductorUrl.value) {
    $q.notify({
      type: 'warning',
      message: 'Registra primero tu QR de cobro desde Mi perfil.'
    })
    return
  }

  if (!pagoMixtoValido.value) {
    $q.notify({
      type: 'warning',
      message: 'Indica cuánto recibió en efectivo. El resto se calculará automáticamente para QR.'
    })
    return
  }

  await procesarFinalizacionConPago(
    'Mixto',
    {
      monto_efectivo: Number(
        Number.parseFloat(montoEfectivoMixto.value).toFixed(2)
      ),
      monto_qr: montoQrMixto.value
    }
  )
}

const procesarFinalizacionConPago = async (
  metodoPago,
  desglose = {}
) => {
  if (!viajeSeleccionado.value?.id) return

  procesandoCobro.value = true

  try {
    await cambiarEstadoViaje(
      viajeSeleccionado.value,
      'Finalizado',
      {
        metodo_pago: metodoPago,
        ...desglose
      }
    )

    dialogCobro.value = false
    viajeSeleccionado.value = null
    pagoQrActivo.value = false
    pagoMixtoActivo.value = false
    montoEfectivoMixto.value = null

    $q.notify({
      type: 'positive',
      icon: 'payments',
      message: `Viaje finalizado. Pago registrado: ${metodoPago}.`,
      position: 'top'
    })

    if (disponible.value) {
      iniciarSeguimientoGPS()
    }
  } catch (error) {
    console.error('Error finalizando viaje:', error)

    $q.notify({
      type: 'negative',
      message: obtenerMensajeError(error, 'No se pudo finalizar el viaje.')
    })
  } finally {
    procesandoCobro.value = false
  }
}

const abrirNavegacion = (viaje, punto) => {
  const esOrigen = punto === 'origen'

  const latitud = esOrigen
    ? viaje?.latitud_origen
    : viaje?.latitud_destino

  const longitud = esOrigen
    ? viaje?.longitud_origen
    : viaje?.longitud_destino

  const lat = Number(latitud)
  const lng = Number(longitud)

  const coordenadasValidas =
    latitud !== null
    && latitud !== undefined
    && longitud !== null
    && longitud !== undefined
    && String(latitud).trim() !== ''
    && String(longitud).trim() !== ''
    && Number.isFinite(lat)
    && Number.isFinite(lng)
    && lat >= -90
    && lat <= 90
    && lng >= -180
    && lng <= 180
    && !(lat === 0 && lng === 0)

  if (!coordenadasValidas) {
    $q.notify({
      type: 'warning',
      timeout: 7000,
      message: 'No hay coordenadas validas para navegar.',
      caption: 'Confirma el punto de recogida con el pasajero antes de continuar.'
    })
    return
  }

  const destino = `${lat},${lng}`

  const url =
    'https://www.google.com/maps/dir/?api=1'
    + `&destination=${encodeURIComponent(destino)}`
    + '&travelmode=driving'

  window.open(url, '_blank', 'noopener,noreferrer')
}

watch(
  () => [
    viajeActivo.value?.id || null,
    viajeActivo.value?.estado || null
  ],
  async ([nuevoId, nuevoEstado], [idAnterior, estadoAnterior]) => {
    if (!nuevoId) {
      destruirMapaNavegacion()
      return
    }

    const cambioViaje = nuevoId !== idAnterior
    const cambioEstado = nuevoEstado !== estadoAnterior

    await inicializarMapaNavegacion(
      cambioViaje || cambioEstado
    )
  }
)

watch(
  () => [
    ultimaUbicacion.value?.latitud || null,
    ultimaUbicacion.value?.longitud || null
  ],
  async () => {
    if (tieneViajeActivo.value) {
      await inicializarMapaNavegacion(false)
    }
  }
)


watch(
  () => {
    if (!solicitudDestacada.value?.id) return null

    return segundosRespuestaRestantes(solicitudDestacada.value)
  },
  (segundos, anteriores) => {
    if (
      segundos !== 0
      || anteriores === 0
      || !solicitudDestacada.value?.id
    ) {
      return
    }

    const solicitudId = solicitudDestacada.value.id
    cerrarAlertaSolicitud(solicitudId)

    cargarSolicitudesDisponibles().catch((error) => {
      console.error('Error reasignando solicitud vencida:', error)
    })
  }
)

watch(
  () => viajeActivo.value?.id || null,
  async () => {
    await sincronizarCanalIncidencias()

    if (!viajeActivo.value?.id) {
      dialogSos.value = false
    }
  }
)


// El modo viaje usa el mapa nativo como fondo de pantalla, sin tarjetas opacas.
watch(
  () => Boolean(tieneViajeActivo.value && vistaConductorMovil.value),
  (activo) => document.body.classList.toggle('motrix-driver-trip-screen', activo),
  { immediate: true, flush: 'sync' }
)

onMounted(async () => {
  if (!validarSesionConductor()) {
    return
  }

  window.addEventListener(
    'pointerdown',
    prepararAudioNotificaciones,
    { once: true }
  )

  inicializarWebsocket()
  await cargarTodo(true)
  await sincronizarCanalIncidencias()

  if (disponible.value || tieneViajeActivo.value) {
    iniciarSeguimientoGPS()
    await iniciarUbicacionEnSegundoPlano()
  }

  if (tieneViajeActivo.value) {
    await inicializarMapaNavegacion(true)
  }

  intervaloActualizacion = window.setInterval(async () => {
    try {
      const ahoraMs = Date.now()
      const operacionActiva = disponible.value || tieneViajeActivo.value
      const esperaOperacion = websocketConectado.value
        ? 30000
        : (operacionActiva ? 2000 : 10000)

      if (
        ahoraMs - ultimaSincronizacionOperacion >= esperaOperacion
      ) {
        await refrescarOperacion()
      }

      if (
        ahoraMs - ultimaSincronizacionGanancias >= 30000
      ) {
        await obtenerGanancias()
      }
    } catch (error) {
      console.error('Error en actualización automática:', error)
    }
  }, 1000)

  intervaloReloj = window.setInterval(() => {
    ahora.value = Date.now()
  }, 1000)

  intervaloIncidencias = window.setInterval(() => {
    if (viajeActivo.value?.id) {
      cargarIncidenciasViaje(true).catch(() => {})
    }
  }, 15000)
})

onBeforeUnmount(() => {
  document.body.classList.remove('motrix-driver-trip-screen')
  detenerSeguimientoGPS()
  destruirMapaNavegacion()
  desconectarWebsocket()
  cerrarAlertaSolicitud()

  if (audioContexto && audioContexto.state !== 'closed') {
    audioContexto.close().catch(() => {})
  }

  audioContexto = null

  if (intervaloActualizacion) {
    window.clearInterval(intervaloActualizacion)
  }

  if (intervaloReloj) {
    window.clearInterval(intervaloReloj)
  }

  if (intervaloIncidencias) {
    window.clearInterval(intervaloIncidencias)
  }
})
</script>

<style scoped>
.sos-dialog-card {
  width: min(94vw, 580px);
  border-radius: 18px;
  overflow: hidden;
}

.sos-location-card {
  border-radius: 14px;
  background: #fafafa;
}

.border-radius-md {
  border-radius: 10px;
}

.border-radius-lg {
  border-radius: 16px;
}

.overflow-hidden {
  overflow: hidden;
}

.min-width-zero {
  min-width: 0;
}

.nueva-solicitud-dialog {
  width: min(94vw, 560px);
  max-width: 560px;
  max-height: calc(100vh - 24px);
  overflow: hidden;
  border-top: 6px solid #21ba45;
  display: flex;
  flex-direction: column;
}

.nueva-solicitud-body {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
}

.nueva-solicitud-dialog > .q-card__actions {
  flex: 0 0 auto;
  position: sticky;
  bottom: 0;
  z-index: 5;
  border-top: 1px solid rgba(0, 0, 0, 0.08);
}

.solicitud-alerta-avatar {
  animation: pulso-solicitud 1.15s ease-in-out infinite;
}

@keyframes pulso-solicitud {
  0%,
  100% {
    transform: scale(1);
  }

  50% {
    transform: scale(1.1);
  }
}

.reputacion-card {
  overflow: hidden;
  border-left: 5px solid #ffb300;
  background:
    linear-gradient(
      135deg,
      #fffdf5 0%,
      #fff8e1 100%
    );
}

.historial-viaje-card {
  overflow: hidden;
  border-left: 4px solid #21ba45;
  background: #ffffff;
}

.calificacion-recibida {
  padding: 10px;
  border-radius: 10px;
  background: #fffdf5;
  border: 1px solid #ffe082;
}

.comentario-recibido {
  padding: 8px 10px;
  color: #5d4037;
  font-size: 13px;
  font-style: italic;
  line-height: 1.45;
  border-radius: 8px;
  background: #fff8e1;
}

.status-info-box {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 64px;
  padding: 12px;
  background: #f7f8fa;
  border-radius: 12px;
}

.viaje-activo-card {
  overflow: hidden;
  border-left: 6px solid #1976d2;
}

.solicitud-card {
  overflow: hidden;
  border-left: 5px solid #21ba45;
  transition:
    transform 0.2s ease,
    box-shadow 0.2s ease;
}

.solicitud-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.14);
}

.route-row {
  display: grid;
  grid-template-columns: 18px minmax(0, 1fr);
  gap: 10px;
  align-items: start;
}

.route-point {
  width: 14px;
  height: 14px;
  margin-top: 4px;
  border-radius: 50%;
  border: 3px solid white;
  box-shadow: 0 0 0 2px currentColor;
}

.route-point-origin {
  color: #21ba45;
  background: #21ba45;
}

.route-point-destination {
  color: #c10015;
  background: #c10015;
}

.route-connector {
  width: 2px;
  height: 24px;
  margin-left: 6px;
  background:
    repeating-linear-gradient(
      to bottom,
      #bdbdbd 0,
      #bdbdbd 4px,
      transparent 4px,
      transparent 8px
    );
}

.route-connector.small {
  height: 18px;
}

.detail-box,
.request-detail {
  display: flex;
  align-items: center;
  gap: 9px;
  min-height: 62px;
  padding: 10px;
  background: #f6f7f9;
  border-radius: 10px;
}

.navegacion-card {
  overflow: hidden;
  border-radius: 14px;
  background: #ffffff;
}

.navigation-stat {
  display: flex;
  align-items: center;
  gap: 9px;
  min-height: 58px;
  padding: 9px 10px;
  background: #f6f8fb;
  border-radius: 10px;
}

.mapa-navegacion-wrapper {
  position: relative;
  width: 100%;
  height: 430px;
  overflow: hidden;
  background: #eceff1;
  border-top: 1px solid #e0e0e0;
  border-bottom: 1px solid #e0e0e0;
}

.mapa-navegacion {
  width: 100%;
  height: 100%;
  z-index: 1;
}

.mapa-aviso {
  position: absolute;
  top: 12px;
  left: 50%;
  z-index: 500;
  display: flex;
  align-items: center;
  gap: 8px;
  max-width: calc(100% - 24px);
  padding: 9px 12px;
  border-radius: 10px;
  transform: translateX(-50%);
  font-size: 13px;
}

.map-legend {
  width: 12px;
  height: 12px;
  margin-right: 6px;
  border-radius: 50%;
  box-shadow: 0 0 0 2px #ffffff, 0 0 0 3px currentColor;
}

.map-legend.conductor {
  color: #1976d2;
  background: #1976d2;
}

.map-legend.origen {
  color: #21ba45;
  background: #21ba45;
}

.map-legend.destino {
  color: #c10015;
  background: #c10015;
}

:deep(.motrix-map-marker-wrapper) {
  background: transparent;
  border: 0;
}

:deep(.motrix-map-marker) {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  color: #ffffff;
  border: 3px solid #ffffff;
  border-radius: 50% 50% 50% 0;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.35);
  transform: rotate(-45deg);
}

:deep(.motrix-map-marker span) {
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  font-weight: 800;
  line-height: 1;
  transform: rotate(45deg);
}

:deep(.motrix-map-marker.driver) {
  background: #1976d2;
}

:deep(.motrix-map-marker.driver span) {
  font-size: 17px;
}

:deep(.motrix-map-marker.pickup) {
  background: #21ba45;
}

:deep(.motrix-map-marker.destination) {
  background: #c10015;
}

.cobro-dialog {
  width: min(94vw, 680px);
  max-width: 680px;
  max-height: calc(100vh - 32px);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border-radius: 22px;
}

.cobro-ayuda {
  font-size: 13px;
  line-height: 1.4;
}

.cobro-metodos-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.metodo-cobro-btn {
  min-height: 62px;
  padding: 10px 8px;
  font-weight: 800;
  border-radius: 14px;
}

.cobro-panel {
  border: 1px solid rgba(0, 0, 0, 0.08);
  border-radius: 16px;
}

.cobro-panel-qr {
  background: #eef0ff;
}

.cobro-panel-mixto {
  background: #fff7e8;
}

.cobro-resumen-box {
  display: flex;
  min-height: 72px;
  flex-direction: column;
  justify-content: center;
  padding: 9px;
  border: 1px solid #e2e5ea;
  border-radius: 12px;
  background: #ffffff;
  text-align: center;
}

.cobro-resumen-box span {
  color: #6b7280;
  font-size: 11px;
}

.cobro-resumen-box strong {
  margin-top: 3px;
  color: #263238;
  font-size: 14px;
}

.cobro-resumen-box.total {
  border-color: #f59e0b;
  background: #fffaf0;
}

.cobro-dialog-body {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
}

@media (max-width: 599px) {
  .mapa-navegacion-wrapper {
    height: 340px;
  }

  .navigation-stat {
    min-height: 54px;
  }

  .status-info-box {
    min-height: 58px;
  }

  .detail-box,
  .request-detail {
    min-height: 58px;
  }

  .cobro-metodos-grid {
    grid-template-columns: 1fr;
  }

  .metodo-cobro-btn {
    min-height: 54px;
  }
}


.cobro-qr-image {
  display: block;
  width: min(100%, 260px);
  max-height: 290px;
  object-fit: contain;
  margin: 0 auto;
  padding: 10px;
  border-radius: 14px;
  border: 1px solid #dfe3eb;
  background: #fff;
}

</style>

<style scoped>
.panel-motrix-logo{width:52px;height:52px;border-radius:16px;overflow:hidden;box-shadow:0 12px 26px rgba(0,0,0,.14)}.panel-motrix-logo img{width:100%;height:100%;display:block;object-fit:cover}.viaje-activo-card{overflow:hidden}.status-info-box{border-radius:14px!important;background:#f8fbf8!important;border:1px solid #e1ece3!important}.q-page>.q-card:first-of-type{background:linear-gradient(135deg,#0e5a30,#238a42)!important;border-radius:20px!important}

/* Cabina del conductor: prioridad al mapa y botones legibles en Android. */
.motrix-conductor-viaje { border: 1px solid #dfeae2; border-left: 0; border-radius: 20px; }
.motrix-conductor-viaje-header { background: #123e2b !important; }
.motrix-conductor-navegacion { border-radius: 20px; }
.motrix-conductor-estado { border-radius: 18px; }
.motrix-conductor-viaje .route-row > div:last-child { min-width: 0; overflow-wrap: break-word; }
@media (max-width: 599px) {
  .motrix-conductor-page { background: #f4f7f5 !important; }
  .motrix-conductor-viaje {
    display: flex; flex-direction: column;
    overflow: hidden; border-radius: 20px;
  }
  .motrix-conductor-viaje-header {
    padding: 14px !important;
    background: #123e2b !important;
  }
  .motrix-conductor-viaje-header .row > .col {
    min-width: 0;
    overflow-wrap: break-word;
  }
  .motrix-conductor-viaje-header .text-h6 {
    font-size: 16px;
    line-height: 1.3;
  }
  .motrix-conductor-viaje-header .text-h5 { font-size: 19px; }
  .motrix-conductor-viaje .motrix-conductor-mapa { order: 1; padding: 10px !important; }
  .motrix-conductor-viaje .motrix-conductor-ruta { order: 2; padding: 14px !important; }
  .motrix-conductor-viaje .motrix-conductor-comunicacion { order: 3; }
  .motrix-conductor-viaje > .q-card__actions { order: 4; }
  .motrix-conductor-navegacion { overflow: hidden; border-radius: 18px; }
  .motrix-conductor-navegacion .mapa-navegacion-wrapper {
    height: clamp(290px, 45dvh, 450px);
  }
  .motrix-conductor-navegacion .navigation-stat {
    min-width: 0;
    align-items: flex-start;
  }
  .motrix-conductor-navegacion .navigation-stat > div {
    min-width: 0;
    overflow-wrap: break-word;
  }
  .motrix-conductor-viaje > .q-card__actions :deep(.q-btn) {
    min-height: 46px;
    border-radius: 12px;
  }
}
</style>

<style>
body.motrix-conductor-google-native,
body.motrix-conductor-google-native #q-app,
body.motrix-conductor-google-native .q-layout,
body.motrix-conductor-google-native .q-page-container,
body.motrix-conductor-google-native .motrix-conductor-page,
body.motrix-conductor-google-native .motrix-conductor-viaje,
body.motrix-conductor-google-native .motrix-conductor-mapa,
body.motrix-conductor-google-native .motrix-conductor-navegacion,
body.motrix-conductor-google-native .motrix-conductor-navegacion > .q-card__section,
body.motrix-conductor-google-native .mapa-navegacion-wrapper,
body.motrix-conductor-google-native .mapa-navegacion {
  background: transparent !important;
  background-color: transparent !important;
  background-image: none !important;
}
body.motrix-conductor-google-native .motrix-conductor-viaje,
body.motrix-conductor-google-native .motrix-conductor-navegacion,
body.motrix-conductor-google-native .mapa-navegacion-wrapper {
  overflow: visible !important;
}
body.motrix-conductor-google-native .motrix-conductor-viaje > .q-card__section:not(.motrix-conductor-mapa) {
  background-color: #fff;
}
body.motrix-conductor-google-native .motrix-conductor-viaje > .motrix-conductor-viaje-header {
  background-color: #123e2b !important;
}
.motrix-qr-ampliado { width: min(94vw, 500px); border-radius: 18px; }
.motrix-qr-imagen-grande { display: block; width: 100%; max-height: 70vh; object-fit: contain; }
</style>
