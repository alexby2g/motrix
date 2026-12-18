<template>
  <q-page class="q-pa-sm q-pa-md-md motrix-solicitud-page" :class="{ 'motrix-pasajero-viaje-activo': Boolean(viajeActivo), 'motrix-passenger-trip-page': mostrarMapaPasajero }">
    <!-- Seguimiento inmersivo: la misma API y el mismo mapa que usa la ficha original. -->
    <section v-if="mostrarMapaPasajero" class="motrix-passenger-live" aria-label="Seguimiento de tu viaje">
      <div class="motrix-passenger-map-stage">
        <div id="mapa-seguimiento-pasajero" class="motrix-passenger-map-canvas" />
        <div class="motrix-passenger-map-status">
          <q-icon name="two_wheeler" size="20px" color="positive" />
          <div class="min-width-zero">
            <div class="motrix-passenger-map-trip">Viaje #{{ viajeActivo.id }}</div>
            <div class="motrix-passenger-map-state">{{ estadoSeguimientoTexto }}</div>
          </div>
          <q-btn flat round dense icon="refresh" aria-label="Actualizar viaje" :loading="cargandoViaje" @click="cargarViajeActivo(true)" />
        </div>
        <div class="motrix-passenger-map-controls">
          <q-btn unelevated round icon="my_location" color="white" text-color="green-9" aria-label="Centrar mapa" @click="centrarMapaSeguimiento" />
        </div>
        <div v-if="!tieneUbicacionConductor" class="motrix-passenger-gps-warning">
          <q-icon name="gps_off" size="19px" /> Esperando GPS del conductor. Recogida y destino señalados.
        </div>
        <div v-else-if="edadUbicacion !== null && edadUbicacion >= 60" class="motrix-passenger-gps-warning">
          <q-icon name="gps_off" size="19px" /> Ubicación del conductor sin actualizar.
        </div>
        <div class="motrix-passenger-map-legend">
          <span><i class="motrix-passenger-dot motrix-passenger-dot--blue" /> Conductor</span>
          <span><i class="motrix-passenger-dot motrix-passenger-dot--green" /> Recogida</span>
          <span><i class="motrix-passenger-dot motrix-passenger-dot--red" /> Destino</span>
        </div>
      </div>
      <div class="motrix-passenger-sheet">
        <div class="motrix-passenger-handle" />
        <div class="motrix-passenger-sheet-scroll">
          <div class="motrix-passenger-sheet-title">
            <div class="min-width-zero">
              <div class="motrix-passenger-eyebrow">{{ estadoNormalizado === 'aceptado' ? 'Tu conductor está en camino' : estadoNormalizado === 'llegó' ? 'Tu conductor llegó' : 'En camino al destino' }}</div>
              <div class="motrix-passenger-driver-name">{{ nombreConductor || 'Mototaxista MOTRIX' }}</div>
            </div>
            <div class="motrix-passenger-fare">{{ formatearPrecio(viajeActivo.precio) }}</div>
          </div>
          <div class="motrix-passenger-places">
            <div class="motrix-passenger-place"><q-icon name="radio_button_checked" color="positive" size="19px" /><span>{{ viajeActivo.origen || 'Punto de recogida' }}</span></div>
            <div class="motrix-passenger-place"><q-icon name="location_on" color="negative" size="19px" /><span>{{ viajeActivo.destino || 'Destino' }}</span></div>
          </div>
          <div class="motrix-passenger-metrics">
            <div><q-icon name="route" color="positive" size="18px" /> {{ distanciaSeguimientoTexto }}</div>
            <div><q-icon name="schedule" color="orange-8" size="18px" /> {{ tiempoSeguimientoTexto }}</div>
            <div><q-icon name="gps_fixed" :color="edadUbicacion === null || edadUbicacion >= 60 ? 'warning' : 'positive'" size="18px" /> {{ ultimaActualizacionTexto }}</div>
          </div>
          <div v-if="incidenciaActiva" class="motrix-passenger-incident"><q-icon name="warning" /> Incidente {{ incidenciaActiva.codigo || '' }}: {{ incidenciaActiva.estado }}</div>
        </div>
        <!-- Sólo las tres acciones solicitadas. Las demás funciones
             permanecen implementadas sin ocupar el mapa del viaje. -->
        <div class="motrix-passenger-contact-row motrix-passenger-three-actions">
          <LlamadaPrivadaPrueba :viaje-id="viajeActivo.id" :estado="viajeActivo.estado" class="motrix-passenger-contact" />
          <ViajeChat :viaje-id="viajeActivo.id" :estado="viajeActivo.estado" rol="pasajero" class="motrix-passenger-contact" />
          <q-btn unelevated no-caps color="positive" icon="share_location"
            label="Compartir viaje" :loading="compartiendoViaje" @click="compartirViaje" />
        </div>
      </div>
    </section>

    <div v-show="!mostrarMapaPasajero" class="row justify-center">
      <div class="col-12 col-xl-10">
        <q-card class="solicitud-card shadow-2 motrix-solicitud-card"
          :class="{ 'motrix-modo-solicitud': !cargandoInicial && !viajeActivo && !viajeFinalizado }">
          <!-- ENCABEZADO -->
          <q-card-section class="bg-positive text-white motrix-solicitud-header">
            <div class="row items-center no-wrap">
              <q-btn
                flat
                round
                icon="arrow_back"
                color="white"
                class="q-mr-sm"
                @click="volver"
              />

              <q-avatar
                color="white"
                text-color="positive"
                icon="two_wheeler"
                size="52px"
                class="q-mr-md"
              />

              <div class="col">
                <div class="text-h5 text-weight-bold">
                  {{ viajeActivo ? 'Mi viaje' : 'Solicitar mototaxi' }}
                </div>

                <div class="text-caption text-green-1">
                  {{ viajeActivo ? 'Consulta el estado y seguimiento de tu viaje' : 'Marca tu origen y destino en el mapa' }}
                </div>
              </div>

              <q-btn
                flat
                round
                icon="map"
                color="white"
                v-if="mostrarDetallesPasajero && puedeMostrarSeguimiento && vistaSeguimientoMovil"
                aria-label="Volver al seguimiento en mapa"
                @click="mostrarDetallesPasajero = false"
              />
              <q-btn
                flat
                round
                icon="refresh"
                color="white"
                :loading="cargandoViaje"
                @click="cargarViajeActivo"
              >
                <q-tooltip>
                  Actualizar información
                </q-tooltip>
              </q-btn>
            </div>
          </q-card-section>

          <!-- CARGANDO -->
          <q-card-section
            v-if="cargandoInicial"
            class="column flex-center q-pa-xl"
          >
            <q-spinner
              color="positive"
              size="52px"
            />

            <div class="text-grey-7 q-mt-md">
              Consultando tus viajes...
            </div>
          </q-card-section>

          <!-- VIAJE ACTIVO -->
          <template v-else-if="viajeActivo">
            <q-card-section class="q-pa-md q-pa-lg-md motrix-active-content">
              <q-banner
                rounded
                :class="bannerEstadoClase"
              >
                <template #avatar>
                  <q-spinner-dots
                    v-if="estaBuscando"
                    color="orange-9"
                    size="36px"
                  />

                  <q-icon
                    v-else
                    :name="estadoIcono"
                    :color="estadoColor"
                    size="36px"
                  />
                </template>

                <div class="text-subtitle1 text-weight-bold">
                  {{ tituloEstado }}
                </div>

                <div class="text-body2">
                  {{ descripcionEstado }}
                </div>
              </q-banner>

              <div class="row q-col-gutter-md q-mt-sm motrix-active-grid">
                <!-- DATOS DEL VIAJE -->
                <div class="col-12 col-md-7">
                  <q-card
                    flat
                    bordered
                    class="full-height"
                  >
                    <q-card-section>
                      <div class="row items-center justify-between q-mb-md">
                        <div>
                          <div class="text-h6 text-weight-bold">
                            Viaje #{{ viajeActivo.id }}
                          </div>

                          <div class="text-caption text-grey-6">
                            {{ formatearFecha(viajeActivo.fecha) }}
                          </div>
                        </div>

                        <q-chip
                          :color="estadoColor"
                          text-color="white"
                          class="text-weight-bold text-uppercase"
                        >
                          {{ viajeActivo.estado }}
                        </q-chip>
                      </div>

<div class="route-item">
                        <q-icon
                          name="radio_button_checked"
                          color="positive"
                          size="22px"
                        />

                        <div>
                          <div class="text-caption text-grey-6">
                            Origen
                          </div>

                          <div class="text-body1 text-weight-medium">
                            {{ viajeActivo.origen }}
                          </div>
                        </div>
                      </div>

                      <div class="route-connector" />

                      <div class="route-item">
                        <q-icon
                          name="location_on"
                          color="negative"
                          size="24px"
                        />

                        <div>
                          <div class="text-caption text-grey-6">
                            Destino
                          </div>

                          <div class="text-body1 text-weight-medium">
                            {{ viajeActivo.destino }}
                          </div>
                        </div>
                      </div>

                      <q-separator class="q-my-md" />

                      <div class="row q-col-gutter-md">
                        <div class="col-6">
                          <div class="text-caption text-grey-6">
                            Distancia
                          </div>

                          <div class="text-subtitle1 text-weight-bold">
                            {{ formatearDistancia(viajeActivo.distancia_km) }}
                          </div>
                        </div>

                        <div class="col-6">
                          <div class="text-caption text-grey-6">
                            Tarifa
                          </div>

                          <div class="text-h6 text-weight-bold text-positive">
                            {{ Number(viajeActivo.precio || 0) > 0
                              ? formatearPrecio(viajeActivo.precio)
                              : 'Por definir'
                            }}
                          </div>
                        </div>

                        <div class="col-12">
                          <div class="text-caption text-grey-6">
                            Método de pago
                          </div>

                          <div class="text-subtitle1 text-weight-medium">
                            {{ viajeActivo.metodo_pago || 'Efectivo' }}
                          </div>
                        </div>
                      </div>

                      <q-card
                        v-if="requiereQrViajeActivo && viajeActivo?.mototaxista_id"
                        flat
                        bordered
                        class="qr-pago-card q-mt-md"
                      >
                        <q-card-section class="text-center">
                          <div class="text-subtitle1 text-weight-bold text-indigo-9">
                            QR de cobro del mototaxista
                          </div>
                          <div class="text-caption text-grey-7 q-mb-md">
                            Usa este QR para la parte digital del pago.
                          </div>

                          <img
                            v-if="qrPagoConductorUrl"
                            :src="qrPagoConductorUrl"
                            alt="QR de cobro del mototaxista"
                            class="qr-pago-image cursor-pointer"
                            role="button"
                            tabindex="0"
                            aria-label="Ampliar QR de cobro"
                            @click="visorQrPago = true"
                            @keydown.enter="visorQrPago = true"
                          >

                          <q-banner
                            v-else
                            rounded
                            class="bg-orange-1 text-orange-10 text-left"
                          >
                            Este mototaxista aún no registró un QR de cobro.
                            Coordina el pago directamente con el conductor.
                          </q-banner>

                          <q-btn v-if="qrPagoConductorUrl" flat no-caps color="indigo-8"
                            icon="zoom_in" label="Ampliar QR" class="full-width q-mt-sm"
                            @click="visorQrPago = true" />
                          <div
                            v-if="qrPagoConductorUrl"
                            class="q-mt-md"
                          >
                            <div class="text-weight-bold">
                              {{ qrPagoMetodoConductor }}
                            </div>
                            <div class="text-caption text-grey-7">
                              Titular: {{ qrPagoTitularConductor }}
                            </div>
                          </div>
                        </q-card-section>
                      </q-card>
                    </q-card-section>
                  </q-card>
                </div>

                <!-- CONDUCTOR -->
                <div class="col-12 col-md-5">
                  <q-card
                    flat
                    bordered
                    class="full-height"
                  >
                    <q-card-section class="conductor-resumen-card">
                      <div class="row items-center no-wrap q-col-gutter-md">
                        <div class="col-auto">
                          <q-avatar
                            size="96px"
                            :color="nombreConductor ? 'green-1' : 'grey-4'"
                            :text-color="nombreConductor ? 'green-9' : 'grey-7'"
                            class="conductor-avatar conductor-avatar-destacado"
                            :class="{ 'cursor-pointer': Boolean(fotoConductorUrl) }"
                            @click="abrirFotoConductor"
                          >
                            <img
                              v-if="fotoConductorUrl"
                              :src="fotoConductorUrl"
                              :alt="`Foto de ${nombreConductor || 'mototaxista'}`"
                            >
                            <q-icon v-else name="two_wheeler" size="46px" />
                          </q-avatar>
                        </div>

                        <div class="col min-width-zero text-left">
                          <div class="text-caption text-grey-6 text-uppercase text-weight-bold">
                            Tu mototaxista
                          </div>

                          <div
                            v-if="nombreConductor"
                            class="text-h6 text-weight-bold text-green-9 ellipsis"
                          >
                            {{ nombreConductor }}
                          </div>

                          <div v-else class="text-subtitle1 text-grey-7">
                            Buscando conductor cercano...
                          </div>

                          <div
                            v-if="nombreConductor"
                            class="row items-center q-gutter-xs q-mt-xs"
                          >
                            <q-rating
                              v-if="totalCalificacionesConductor > 0"
                              :model-value="promedioCalificacionConductor"
                              readonly
                              size="19px"
                              color="amber-7"
                              icon="star_border"
                              icon-selected="star"
                            />
                            <span
                              v-if="totalCalificacionesConductor > 0"
                              class="text-caption text-weight-bold text-grey-9"
                            >
                              {{ promedioCalificacionConductor.toFixed(1) }}
                              · {{ totalCalificacionesConductor }} opiniones
                            </span>
                            <span v-else class="text-caption text-grey-6">
                              Sin calificaciones todavía
                            </span>
                          </div>
                        </div>
                      </div>

                      <div
                        v-if="nombreConductor"
                        class="row q-gutter-xs q-mt-md"
                      >
                        <q-chip
                          v-if="sindicatoConductor"
                          dense
                          color="green-1"
                          text-color="green-9"
                          icon="groups"
                        >
                          {{ sindicatoConductor }}
                        </q-chip>
                        <q-chip
                          v-if="chalecoConductor"
                          dense
                          color="blue-1"
                          text-color="blue-9"
                          icon="badge"
                        >
                          Chaleco {{ chalecoConductor }}
                        </q-chip>
                        <q-chip
                          dense
                          color="grey-2"
                          text-color="grey-8"
                          icon="tag"
                        >
                          Conductor #{{ viajeActivo.mototaxista_id }}
                        </q-chip>
                      </div>

                      <div
                        v-if="nombreConductor"
                        class="vehiculo-conductor-box q-mt-md"
                      >
                        <q-icon name="two_wheeler" color="green-8" size="30px" />
                        <div class="col min-width-zero">
                          <div class="text-caption text-grey-6">Motocicleta</div>
                          <div class="text-body2 text-weight-bold text-grey-9">
                            {{ descripcionMotocicletaConductor || 'Datos de motocicleta no registrados' }}
                          </div>
                          <div class="text-caption text-grey-7">
                            Placa: {{ placaMotocicletaConductor }}
                          </div>
                        </div>
                      </div>

                      <q-card
                        v-if="hayOfertaPendiente"
                        flat
                        bordered
                        class="bg-green-1 q-mt-md"
                      >
                        <q-card-section>
                          <div class="text-caption text-green-9 text-uppercase text-weight-bold">
                            Tarifa propuesta por el mototaxista
                          </div>
                          <div class="text-h4 text-weight-bold text-positive q-mt-xs">
                            {{ formatearPrecio(viajeActivo.precio) }}
                          </div>
                          <div class="text-body2 text-grey-8 q-mt-sm">
                            Revisa el recorrido. Si estás de acuerdo, confirma el viaje. Si no, MOTRIX buscará otro mototaxista.
                          </div>

                          <div class="row q-col-gutter-sm q-mt-md">
                            <div class="col-5">
                              <q-btn
                                outline
                                color="negative"
                                icon="close"
                                label="Rechazar"
                                class="full-width"
                                :loading="rechazandoOferta"
                                :disable="aceptandoOferta || rechazandoOferta"
                                @click="rechazarOferta"
                              />
                            </div>
                            <div class="col-7">
                              <q-btn
                                color="positive"
                                icon="check_circle"
                                label="Aceptar tarifa"
                                class="full-width text-weight-bold"
                                unelevated
                                :loading="aceptandoOferta"
                                :disable="aceptandoOferta || rechazandoOferta"
                                @click="aceptarOferta"
                              />
                            </div>
                          </div>
                        </q-card-section>
                      </q-card>

                      <q-separator class="q-my-md" />

                      <q-banner
                        v-if="incidenciaActiva"
                        rounded
                        class="bg-red-1 text-red-10 q-mt-sm text-left"
                      >
                        <template #avatar>
                          <q-icon name="warning" color="negative" />
                        </template>
                        <div class="text-weight-bold">
                          Alerta {{ incidenciaActiva.codigo || '' }} en {{ incidenciaActiva.estado }}
                        </div>
                        <div class="text-caption">
                          {{ incidenciaActiva.tipo }} · La central MOTRIX fue informada.
                        </div>
                      </q-banner>

                      <LlamadaPrivadaPrueba
                        v-if="viajeActivo && ['Aceptado', 'Llegó', 'En Curso'].includes(viajeActivo.estado)"
                        :viaje-id="viajeActivo.id"
                        :estado="viajeActivo.estado"
                        class="q-pa-md"
                      />
                      <ViajeChat
                        v-if="puedeMostrarSeguimiento"
                        :viaje-id="viajeActivo.id"
                        :estado="viajeActivo.estado"
                        rol="pasajero"
                        class="q-mt-sm"
                      />

                      <q-btn
                        v-if="sosDisponible"
                        color="negative"
                        icon="sos"
                        :label="incidenciaActiva ? 'Reportar otra emergencia' : 'SOS / Reportar incidente'"
                        class="full-width text-weight-bold q-mt-sm"
                        unelevated
                        @click="abrirDialogoSos"
                      />

                      <q-btn
                        v-if="puedeMostrarSeguimiento"
                        outline
                        color="green-8"
                        icon="share_location"
                        label="Compartir seguimiento"
                        class="full-width q-mt-sm"
                        :loading="compartiendoViaje"
                        @click="compartirViaje"
                      />

                      <q-btn
                        outline
                        color="primary"
                        icon="refresh"
                        label="Actualizar estado"
                        class="full-width q-mt-sm"
                        :loading="cargandoViaje"
                        @click="cargarViajeActivo"
                      />

                      <q-btn
                        v-if="puedeCancelar"
                        outline
                        color="negative"
                        icon="cancel"
                        label="Cancelar solicitud"
                        class="full-width q-mt-sm"
                        :loading="cancelando"
                        @click="confirmarCancelacion"
                      />
                    </q-card-section>
                  </q-card>
                </div>
              </div>

              <!-- SEGUIMIENTO DEL MOTOTAXISTA -->
              <q-card
                v-if="puedeMostrarSeguimiento"
                flat
                bordered
                class="seguimiento-card q-mt-md motrix-seguimiento-card"
              >
                <q-card-section class="row items-center q-col-gutter-sm motrix-seguimiento-cabecera">
                  <div class="col">
                    <div class="row items-center no-wrap">
                      <q-avatar
                        color="blue-1"
                        text-color="primary"
                        icon="two_wheeler"
                        size="46px"
                        class="q-mr-md"
                      />

                      <div class="min-width-zero">
                        <div class="text-h6 text-weight-bold text-grey-9 motrix-seguimiento-titulo">
                          {{ estadoNormalizado === 'aceptado' ? 'Conductor acercándose' : 'Seguimiento de tu viaje' }}
                        </div>

                        <div class="text-caption text-grey-6 motrix-seguimiento-subtitulo">
                          {{ tituloSeguimiento }}
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="col-auto">
                    <q-chip
                      :color="estadoColor"
                      text-color="white"
                      icon="two_wheeler"
                      class="text-weight-bold motrix-seguimiento-estado"
                    >
                      {{ estadoSeguimientoTexto }}
                    </q-chip>
                  </div>
                </q-card-section>

                <q-separator />

                <q-card-section>
                  <div class="row q-col-gutter-sm q-mb-md">
                    <div class="col-6 col-md-4">
                      <div class="tracking-info-box">
                        <q-icon name="route" color="primary" size="24px" />

                        <div>
                          <div class="text-caption text-grey-6">
                            Distancia restante
                          </div>

                          <div class="text-subtitle1 text-weight-bold">
                            {{ distanciaSeguimientoTexto }}
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="col-6 col-md-4">
                      <div class="tracking-info-box">
                        <q-icon name="schedule" color="orange-8" size="24px" />

                        <div>
                          <div class="text-caption text-grey-6">
                            Tiempo aproximado
                          </div>

                          <div class="text-subtitle1 text-weight-bold">
                            {{ tiempoSeguimientoTexto }}
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="col-12 col-md-4">
                      <div class="tracking-info-box">
                        <q-icon name="gps_fixed" :color="edadUbicacion === null ? 'grey-6' : edadUbicacion >= 60 ? 'warning' : 'positive'" size="24px" />

                        <div>
                          <div class="text-caption text-grey-6">
                            Actualización del GPS
                          </div>

                          <div class="text-body2 text-weight-bold">
                            {{ ultimaActualizacionTexto }}
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <q-banner
                    v-if="!tieneUbicacionConductor"
                    rounded
                    class="bg-orange-1 text-orange-10"
                  >
                    <template #avatar>
                      <q-spinner-dots color="orange-9" size="34px" />
                    </template>

                    Esperando la ubicación GPS del mototaxista. El mapa se
                    mostrará automáticamente cuando el conductor comparta su
                    posición.
                  </q-banner>

                  <template v-else>
                    <div v-if="!mostrarMapaPasajero" class="map-wrapper seguimiento-map-wrapper">
                      <div
                        id="mapa-seguimiento-pasajero"
                        class="mapa-viaje"
                      />

                      <div class="map-actions">
                        <q-btn
                          round
                          color="primary"
                          icon="center_focus_strong"
                          size="sm"
                          @click="centrarMapaSeguimiento"
                        >
                          <q-tooltip>
                            Centrar la ruta
                          </q-tooltip>
                        </q-btn>
                      </div>
                    </div>

                    <div class="row items-center justify-center q-gutter-md q-mt-sm">
                      <div class="row items-center">
                        <span class="leyenda leyenda-conductor" />
                        <span class="text-caption">Mototaxista</span>
                      </div>

                      <div class="row items-center">
                        <span class="leyenda leyenda-origen" />
                        <span class="text-caption">Tu ubicación</span>
                      </div>

                      <div class="row items-center">
                        <span class="leyenda leyenda-destino" />
                        <span class="text-caption">Destino</span>
                      </div>

                      <div class="row items-center">
                        <span class="leyenda-ruta" />
                        <span class="text-caption">Ruta actual</span>
                      </div>
                    </div>
                  </template>
                </q-card-section>
              </q-card>
            </q-card-section>
          </template>

          <!-- VIAJE FINALIZADO PENDIENTE DE CALIFICACIÓN -->
          <template v-else-if="viajeFinalizado">
            <q-card-section class="q-pa-md q-pa-lg-md">
              <q-banner
                rounded
                class="bg-green-1 text-green-10 q-mb-md"
              >
                <template #avatar>
                  <q-icon
                    name="check_circle"
                    color="positive"
                    size="38px"
                  />
                </template>

                <div class="text-h6 text-weight-bold">
                  Viaje finalizado correctamente
                </div>

                <div class="text-body2">
                  Revisa el resumen y califica la atención del mototaxista.
                </div>
              </q-banner>

              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-7">
                  <q-card
                    flat
                    bordered
                    class="resumen-final-card full-height"
                  >
                    <q-card-section>
                      <div class="row items-center justify-between q-mb-md">
                        <div>
                          <div class="text-h6 text-weight-bold">
                            Resumen del viaje #{{ viajeFinalizado.id }}
                          </div>

                          <div class="text-caption text-grey-6">
                            {{ formatearFecha(viajeFinalizado.fecha) }}
                          </div>
                        </div>

                        <q-chip
                          color="positive"
                          text-color="white"
                          icon="done_all"
                          class="text-weight-bold"
                        >
                          FINALIZADO
                        </q-chip>
                      </div>

                      <div class="route-item">
                        <q-icon
                          name="radio_button_checked"
                          color="positive"
                          size="22px"
                        />

                        <div>
                          <div class="text-caption text-grey-6">
                            Origen
                          </div>

                          <div class="text-body1 text-weight-medium">
                            {{ viajeFinalizado.origen }}
                          </div>
                        </div>
                      </div>

                      <div class="route-connector" />

                      <div class="route-item">
                        <q-icon
                          name="location_on"
                          color="negative"
                          size="24px"
                        />

                        <div>
                          <div class="text-caption text-grey-6">
                            Destino
                          </div>

                          <div class="text-body1 text-weight-medium">
                            {{ viajeFinalizado.destino }}
                          </div>
                        </div>
                      </div>

                      <q-separator class="q-my-md" />

                      <div class="row q-col-gutter-md">
                        <div class="col-6">
                          <div class="text-caption text-grey-6">
                            Distancia
                          </div>

                          <div class="text-subtitle1 text-weight-bold">
                            {{
                              formatearDistancia(
                                viajeFinalizado.distancia_km
                              )
                            }}
                          </div>
                        </div>

                        <div class="col-6">
                          <div class="text-caption text-grey-6">
                            Monto pagado
                          </div>

                          <div class="text-h6 text-weight-bold text-positive">
                            {{ formatearPrecio(viajeFinalizado.precio) }}
                          </div>
                        </div>

                        <div class="col-12">
                          <div class="text-caption text-grey-6">
                            Método de pago
                          </div>

                          <div class="text-subtitle1 text-weight-medium">
                            {{
                              viajeFinalizado.metodo_pago
                              || 'Efectivo'
                            }}
                          </div>
                        </div>
                      </div>

                      <q-separator class="q-my-md" />

                      <div class="row items-center no-wrap">
                        <q-avatar
                          color="blue-1"
                          text-color="primary"
                          icon="two_wheeler"
                          size="48px"
                          class="q-mr-md"
                        />

                        <div>
                          <div class="text-caption text-grey-6">
                            Mototaxista
                          </div>

                          <div class="text-subtitle1 text-weight-bold text-primary">
                            {{ nombreConductorFinalizado }}
                          </div>
                        </div>
                      </div>
                    </q-card-section>
                  </q-card>
                </div>

                <div class="col-12 col-md-5">
                  <q-card
                    flat
                    bordered
                    class="calificacion-card full-height"
                  >
                    <q-card-section class="text-center">
                      <q-avatar
                        color="amber-1"
                        text-color="amber-9"
                        icon="star"
                        size="64px"
                      />

                      <div class="text-h6 text-weight-bold q-mt-md">
                        ¿Cómo estuvo tu viaje?
                      </div>

                      <div class="text-body2 text-grey-6 q-mt-xs">
                        Selecciona de una a cinco estrellas.
                      </div>

                      <q-rating
                        v-model="calificacion"
                        :max="5"
                        size="44px"
                        color="amber"
                        icon="star_border"
                        icon-selected="star"
                        class="q-my-lg"
                      />

                      <q-input
                        v-model="comentarioCalificacion"
                        outlined
                        type="textarea"
                        autogrow
                        maxlength="500"
                        counter
                        label="Comentario opcional"
                        placeholder="Cuéntanos cómo fue la atención"
                      />

                      <q-btn
                        color="positive"
                        icon="send"
                        label="Enviar calificación"
                        class="full-width q-mt-md text-weight-bold"
                        unelevated
                        :loading="enviandoCalificacion"
                        :disable="calificacion < 1"
                        @click="enviarCalificacion"
                      />

                      <q-btn
                        flat
                        color="grey-7"
                        label="Calificar después"
                        class="full-width q-mt-sm"
                        :disable="enviandoCalificacion"
                        @click="omitirCalificacion"
                      />
                    </q-card-section>
                  </q-card>
                </div>
              </div>
            </q-card-section>
          </template>

          <!-- FORMULARIO NUEVA SOLICITUD -->
          <template v-else>
            <q-form class="motrix-request-form" @submit.prevent="enviarSolicitud">
              <q-card-section class="q-pa-md q-pa-lg-md motrix-request-form-section">
                <q-banner
                  rounded
                  class="bg-blue-1 text-primary q-mb-md motrix-request-intro"
                >
                  <template #avatar>
                    <q-icon
                      name="touch_app"
                      size="30px"
                    />
                  </template>

                  Marca tu <strong>origen</strong> en el mapa o usa tu
                  ubicación actual. Para el <strong>destino</strong>, escribe
                  una calle, barrio o lugar y MOTRIX te mostrará sugerencias
                  automáticamente. También puedes usar la lupa o marcar el
                  destino directamente en el mapa.
                </q-banner>

                <div class="row q-col-gutter-lg motrix-request-grid">
                  <!-- FORMULARIO -->
                  <div class="col-12 col-md-5 motrix-request-fields">
                    <div class="q-gutter-y-md">
                      <div class="motrix-hoja-servicio row items-center no-wrap">
                        <q-avatar icon="two_wheeler" color="green-1" text-color="positive" size="42px" class="q-mr-sm" />
                        <div class="col min-width-zero">
                          <div class="text-subtitle1 text-weight-bold motrix-ruta-titulo">¿A dónde vamos?</div>
                        </div>
                        <q-badge rounded color="green-1" text-color="green-9" class="motrix-servicio-distintivo">Trinidad</q-badge>
                      </div>
                      <div class="motrix-origen-grupo row items-center no-wrap">
                        <q-input
                          v-model="form.origen"
                          outlined
                          dense
                          readonly
                          hide-bottom-space
                          lazy-rules="ondemand"
                          label="Tu punto de partida"
                          @click="usarUbicacionActual"
                          class="col motrix-origen-input"
                          :rules="[
                            valor => Boolean(valor) ||
                              'Marca el punto de origen en el mapa'
                          ]"
                        >
                          <template #prepend>
                            <q-icon name="radio_button_checked" color="positive" />
                          </template>
                        </q-input>
                        <q-btn
                          round
                          unelevated
                          color="green-1"
                          text-color="positive"
                          icon="my_location"
                          :loading="obteniendoUbicacion"
                          aria-label="Usar mi ubicación actual"
                          @click="usarUbicacionActual"
                        >
                          <q-tooltip>Usar mi ubicación actual</q-tooltip>
                        </q-btn>
                      </div>

                      <q-input
                        v-model="busquedaDestino"
                        outlined
                        dense
                        clearable
                        hide-bottom-space
                        lazy-rules="ondemand"
                        class="motrix-destino-input"
                        label="Punto de destino"
                        placeholder="Escribe una calle, barrio o lugar…"
                        :loading="buscandoDestino"
                        :rules="[
                          () => Boolean(form.destino) ||
                            'Busca y selecciona un destino o márcalo en el mapa'
                        ]"
                        @update:model-value="alEditarBusquedaDestino"
                        @keydown.enter.prevent="buscarDestino"
                        @clear="limpiarDestinoSeleccionado(true)"
                      >
                        <template #prepend>
                          <q-icon
                            name="location_on"
                            color="negative"
                          />
                        </template>

                        <template #append>
                          <q-btn
                            round
                            flat
                            dense
                            color="primary"
                            icon="search"
                            :loading="buscandoDestino"
                            :disable="buscandoDestino"
                            @click="buscarDestino"
                          >
                            <q-tooltip>Buscar destino en Trinidad</q-tooltip>
                          </q-btn>
                        </template>
                      </q-input>


                      <q-card
                        v-if="resultadosDestino.length"
                        flat
                        bordered
                        class="destino-resultados"
                      >
                        <q-list separator>
                          <q-item
                            v-for="resultado in resultadosDestino"
                            :key="resultado.id"
                            clickable
                            v-ripple
                            class="destino-resultado"
                            @click="seleccionarResultadoDestino(resultado)"
                          >
                            <q-item-section avatar>
                              <q-avatar
                                color="red-1"
                                text-color="negative"
                                icon="place"
                              />
                            </q-item-section>

                            <q-item-section>
                              <q-item-label class="text-weight-medium">
                                {{ resultado.nombre }}
                              </q-item-label>

                              <q-item-label caption lines="2">
                                {{ resultado.direccion }}
                              </q-item-label>
                            </q-item-section>
                          </q-item>
                        </q-list>
                      </q-card>

                      <q-banner
                        v-else-if="busquedaDestinoRealizada && !buscandoDestino"
                        dense
                        rounded
                        class="bg-orange-1 text-orange-10"
                      >
                        <template #avatar>
                          <q-icon name="search_off" color="orange-9" />
                        </template>

                        No encontramos ese destino cerca de Trinidad. Prueba
                        con otra referencia o márcalo manualmente en el mapa.
                      </q-banner>

                      <q-btn
                        outline
                        no-caps
                        icon="place"
                        :label="seleccionandoDestinoMapa ? 'Toca el mapa para marcar el destino' : 'Marcar destino en el mapa'"
                        class="motrix-elegir-destino full-width"
                        color="primary"
                        @click="activarSeleccionDestinoMapa"
                      />

                      <div class="motrix-tarifa-resumen row items-center no-wrap">
                        <q-icon name="payments" size="20px" color="positive" />
                        <span class="col">Tarifa propuesta por el mototaxista</span>
                        <strong>{{ distanciaKm > 0 ? `${distanciaKm} km` : '' }}</strong>
                      </div>

                      <q-input
                        v-model="form.observacion_pasajero"
                        outlined
                        dense
                        type="textarea"
                        autogrow
                        maxlength="200"
                        label="Comentario para el mototaxista (opcional)"
                        placeholder="Ej.: Llevo equipaje o somos dos personas"
                        class="motrix-comentario-viaje"
                      >
                        <template #prepend>
                          <q-icon name="speaker_notes" color="grey-6" />
                        </template>
                      </q-input>

                    </div>
                  </div>

                  <!-- MAPA -->
                  <div class="col-12 col-md-7 motrix-request-map">
                    <div class="map-wrapper">
                      <div
                        id="mapa-viaje-pasajero"
                        class="mapa-viaje"
                      />

                      <div class="map-actions">
                        <q-btn
                          v-if="mapaProveedor === 'Google Maps (Android)'"
                          round
                          flat
                          icon="help_outline"
                          color="primary"
                          size="sm"
                          aria-label="Comprobar Google Maps sin conectar el celular"
                          @click="mostrarDiagnosticoMapa"
                        >
                          <q-tooltip>¿Google Maps está en blanco? Comprobar</q-tooltip>
                        </q-btn>
                        <q-btn
                          v-if="!esAppNativa"
                          round
                          flat
                          icon="layers"
                          color="primary"
                          size="sm"
                          class="motrix-cambiar-mapa"
                          :aria-label="mapaAlternativo ? 'Probar Google Maps' : 'Usar mapa alternativo'"
                          @click="cambiarProveedorMapa"
                        >
                          <q-tooltip>
                            {{ mapaAlternativo ? 'Probar Google Maps' : 'Si el mapa aparece en blanco, usa el mapa alternativo' }}
                          </q-tooltip>
                        </q-btn>
                        <q-btn
                          round
                          color="negative"
                          icon="restart_alt"
                          size="sm"
                          @click="limpiarMapa"
                        >
                          <q-tooltip>
                            Reiniciar origen y destino
                          </q-tooltip>
                        </q-btn>
                      </div>
                      <div class="motrix-mapa-cinta">
                        <span class="motrix-mapa-punto" />
                        MOTRIX · Trinidad
                        <span class="motrix-mapa-proveedor">{{ mapaProveedor }}</span>
                      </div>
                      <q-btn
                        round
                        unelevated
                        icon="my_location"
                        color="white"
                        text-color="positive"
                        class="motrix-mapa-gps"
                        :loading="obteniendoUbicacion"
                        aria-label="Centrar en mi ubicación"
                        @click="usarUbicacionActual"
                      />
                    </div>

                    <div class="row items-center justify-center q-gutter-md q-mt-sm">
                      <div class="row items-center">
                        <span class="leyenda leyenda-origen" />
                        <span class="text-caption">Origen</span>
                      </div>

                      <div class="row items-center">
                        <span class="leyenda leyenda-destino" />
                        <span class="text-caption">Destino</span>
                      </div>

                      <div class="row items-center">
                        <span class="leyenda-ruta" />
                        <span class="text-caption">Ruta estimada</span>
                      </div>
                    </div>
                  </div>
                </div>
              </q-card-section>

              <q-card-actions
                align="right"
                class="q-pa-md bg-grey-1 motrix-request-actions"
              >
                <q-btn
                  flat
                  color="grey-7"
                  label="Volver"
                  @click="volver"
                />

                <q-btn
                  type="submit"
                  color="positive"
                  icon="two_wheeler"
                  label="Solicitar mototaxi"
                  :loading="enviando"
                  :disable="!rutaCompleta"
                  unelevated
                />
              </q-card-actions>
            </q-form>
          </template>
        </q-card>
      </div>
    </div>


    <!-- MODAL SOS DEL PASAJERO -->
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
              Reportar una emergencia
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
            La central MOTRIX recibirá esta alerta y los datos del viaje. Para una emergencia inmediata, comunícate también con el servicio público correspondiente.
          </q-banner>

          <q-select
            v-model="sosTipo"
            :options="tiposIncidenciaPasajero"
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
            placeholder="Ejemplo: no puedo localizar al conductor..."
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

    <!-- NOTIFICACIÓN DESTACADA DEL ESTADO DEL VIAJE -->
    <q-dialog
      v-model="dialogNotificacion"
      persistent
    >
      <q-card class="notificacion-viaje-card">
        <q-card-section
          :class="[
            `bg-${notificacionActual.color}`,
            'text-white'
          ]"
        >
          <div class="row items-center no-wrap">
            <q-avatar
              color="white"
              :text-color="notificacionActual.color"
              :icon="notificacionActual.icono"
              size="58px"
              class="q-mr-md"
            />

            <div class="col">
              <div class="text-h6 text-weight-bold">
                {{ notificacionActual.titulo }}
              </div>

              <div class="text-caption text-white">
                Viaje #{{ notificacionActual.solicitudId || '—' }}
              </div>
            </div>
          </div>
        </q-card-section>

        <q-card-section class="q-pa-lg">
          <div class="text-body1 text-grey-9">
            {{ notificacionActual.mensaje }}
          </div>

          <q-banner
            v-if="notificacionActual.conductor"
            rounded
            class="bg-blue-1 text-primary q-mt-md"
          >
            <template #avatar>
              <q-avatar
                size="58px"
                color="white"
                text-color="primary"
                class="text-weight-bold"
              >
                <img
                  v-if="notificacionActual.foto && !notificacionFotoError"
                  :src="notificacionActual.foto"
                  :alt="`Foto de ${notificacionActual.conductor}`"
                  @error="notificacionFotoError = true"
                />

                <span v-else>
                  {{ notificacionActual.iniciales || 'MT' }}
                </span>
              </q-avatar>
            </template>

            <div class="text-caption">
              Mototaxista asignado
            </div>

            <div class="text-subtitle1 text-weight-bold">
              {{ notificacionActual.conductor }}
            </div>

            <div
              v-if="notificacionActual.sindicato"
              class="text-body2 q-mt-xs"
            >
              <q-icon name="groups" size="17px" class="q-mr-xs" />
              Sindicato {{ notificacionActual.sindicato }}
            </div>

            <div
              v-if="notificacionActual.chaleco"
              class="text-caption q-mt-xs"
            >
              N.º de chaleco: {{ notificacionActual.chaleco }}
            </div>

            <div
              v-if="notificacionActual.motocicleta || notificacionActual.placa"
              class="notificacion-vehiculo q-mt-sm"
            >
              <q-icon name="two_wheeler" size="19px" />
              <span>
                {{ notificacionActual.motocicleta || 'Motocicleta registrada' }}
                <template v-if="notificacionActual.placa">
                  · Placa {{ notificacionActual.placa }}
                </template>
              </span>
            </div>

            <div
              v-if="notificacionActual.totalCalificaciones > 0"
              class="row items-center q-gutter-xs q-mt-sm"
            >
              <q-icon name="star" color="amber-8" size="18px" />
              <span class="text-caption text-weight-bold">
                {{ Number(notificacionActual.promedio).toFixed(1) }}
                · {{ notificacionActual.totalCalificaciones }} calificaciones
              </span>
            </div>
          </q-banner>
        </q-card-section>

        <q-card-actions
          align="right"
          class="q-pa-md bg-grey-1"
        >
          <q-btn
            color="primary"
            icon="check"
            label="Entendido"
            unelevated
            @click="dialogNotificacion = false"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="dialogDiagnosticoMapa">
      <q-card style="width: min(94vw, 410px)">
        <q-card-section class="row items-center justify-between">
          <div class="text-subtitle1 text-weight-bold">Comprobar Google Maps</div>
          <q-btn flat round dense icon="close" v-close-popup />
        </q-card-section>
        <q-separator />
        <q-card-section>
          <div v-if="cargandoDiagnosticoMapa" class="row items-center q-gutter-sm">
            <q-spinner color="primary" size="24px" />
            <span>Comprobando Android...</span>
          </div>
          <template v-else-if="diagnosticoMapa">
            <div class="q-mb-sm text-caption text-grey-7">
              Haz una captura de esta ventana y envíamela. No muestra tu clave API.
            </div>
            <div class="q-mb-xs"><b>Paquete:</b> {{ diagnosticoMapa.paquete || 'No disponible' }}</div>
            <div class="q-mb-xs"><b>Clave de Google Maps:</b> {{ diagnosticoMapa.claveConfigurada ? 'Configurada' : 'No detectada' }}</div>
            <div class="q-mb-xs"><b>Servicios de Google:</b> {{ diagnosticoMapa.serviciosGoogle || 'No disponible' }}</div>
            <div class="q-mb-xs"><b>Motor:</b> {{ diagnosticoMapa.motor || 'No disponible' }}</div>
            <div class="q-mb-xs"><b>Calles de Google:</b> {{ diagnosticoMapa.cargaCalles || 'No disponible' }}</div>
            <div class="q-mb-xs"><b>Tamaño del mapa:</b> {{ diagnosticoMapa.vista || 'No disponible' }}</div>
            <div class="q-mb-xs"><b>Internet:</b> {{ diagnosticoMapa.conexion || 'No disponible' }}</div>
            <div class="q-mb-xs" style="overflow-wrap:anywhere"><b>Firma SHA-1:</b> {{ diagnosticoMapa.firmaSha1 || 'No disponible' }}</div>
            <div v-if="diagnosticoMapa.error" class="text-negative q-mt-sm">
              {{ diagnosticoMapa.error }}
            </div>
          </template>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat color="primary" label="Cerrar" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="visorQrPago" :maximized="$q.screen.lt.sm">
      <q-card class="motrix-qr-visor-pasajero">
        <q-card-section class="row items-center justify-between">
          <div class="text-h6 text-weight-bold">QR para pagar el viaje</div>
          <q-btn round dense flat icon="close" v-close-popup aria-label="Cerrar QR" />
        </q-card-section>
        <q-card-section class="column items-center">
          <img v-if="qrPagoConductorUrl" :src="qrPagoConductorUrl"
            alt="Código QR de cobro ampliado" class="motrix-qr-pasajero-grande" />
          <div class="text-weight-bold q-mt-md">{{ qrPagoMetodoConductor }}</div>
          <div class="text-caption text-grey-7">Titular: {{ qrPagoTitularConductor }}</div>
          <div class="text-caption text-grey-7 q-mt-sm">Verifica con el conductor antes de pagar.</div>
        </q-card-section>
      </q-card>
    </q-dialog>
  <PhotoViewerDialog
      v-model="visorFotoConductor"
      :src="fotoConductorUrl"
      :title="nombreConductor || 'Mototaxista MOTRIX'"
    />
  </q-page>
</template>

<script setup>
import LlamadaPrivadaPrueba from 'src/components/LlamadaPrivadaPrueba.vue'
import ViajeChat from 'src/components/ViajeChat.vue'
import { fechaDDMMYYYY, fechaISOHoyBolivia } from 'src/utils/motrixDate.js'
import catalogoTrinidad from 'src/data/trinidad/catalogoFinalTrinidad.json'
import { direccionOrigenTrinidad } from 'src/utils/origenDireccion.js'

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
import { useRouter } from 'vue-router'
import { registerPlugin } from '@capacitor/core'
import axios from 'axios'
import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import L, { prepararGoogleMaps, proveedorMapa, crearMapaMotrix, mapaAlternativoActivo, alternarMapaAlternativo } from 'src/utils/mapaMotrix.js'
import { estadoCargaGoogleMapsNativo } from 'src/utils/mapaNativoCapacitor.js'
// Hostinger usa la API REST; no abrir WebSocket Reverb desde la APK.
const REVERB_HABILITADO = false
import { obtenerRutaCallesMotrix } from 'src/utils/rutasViajeMotrix.js'
import 'leaflet/dist/leaflet.css'

import { api } from '../../boot/axios.js'
import { BROADCAST_AUTH_URL, echoOptions } from '../../config/runtime.js'
import PhotoViewerDialog from '../../components/PhotoViewerDialog.vue'
window.Pusher = Pusher

const $q = useQuasar()
const router = useRouter()
const esAppNativa = Boolean(window.__MOTRIX_NATIVE_APP__)

const PASAJERO_ID = Number(
  leerUsuario()?.pasajero_id || 0
)

const LAT_TRINIDAD = -14.8308
const LNG_TRINIDAD = -64.9024


const RADIO_BUSQUEDA_TRINIDAD_KM = 35
const NOMINATIM_SEARCH_URL = 'https://nominatim.openstreetmap.org/search'

const cargandoInicial = ref(true)
const mostrarDetallesPasajero = ref(false)
const vistaSeguimientoMovil = computed(() => $q.screen.lt.md || Boolean(window.__MOTRIX_NATIVE_APP__))
const mostrarMapaPasajero = computed(() =>
  vistaSeguimientoMovil.value && puedeMostrarSeguimiento.value && !mostrarDetallesPasajero.value
)
const cargandoViaje = ref(false)
const enviando = ref(false)
const aceptandoOferta = ref(false)
const rechazandoOferta = ref(false)
const cancelando = ref(false)
const obteniendoUbicacion = ref(false)
const buscandoDestino = ref(false)
const busquedaDestino = ref('')
const resultadosDestino = ref([])
const destinoLocalSeleccionado = ref(null)
const busquedaDestinoRealizada = ref(false)
let temporizadorBusquedaDestino = null
let secuenciaBusquedaDestino = 0

const viajeActivo = ref(null)
const viajeFinalizado = ref(null)
const calificacion = ref(0)
const comentarioCalificacion = ref('')
const enviandoCalificacion = ref(false)
const distanciaKm = ref(0)
const mapaProveedor = ref('OpenStreetMap')
const dialogDiagnosticoMapa = ref(false)
const cargandoDiagnosticoMapa = ref(false)
const diagnosticoMapa = ref(null)
const motrixMapsDiagnostico = registerPlugin('MotrixMapsDiagnostico')
const mapaAlternativo = ref(mapaAlternativoActivo())
const seleccionandoDestinoMapa = ref(false)

const dialogNotificacion = ref(false)
const websocketConectado = ref(false)
const visorQrPago = ref(false)
const visorFotoConductor = ref(false)
const compartiendoViaje = ref(false)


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

const tiposIncidenciaPasajero = [
  'Accidente',
  'Emergencia médica',
  'Situación de inseguridad',
  'Conductor no localizado',
  'Otro'
]

const notificacionActual = ref({
  solicitudId: null,
  titulo: '',
  mensaje: '',
  conductor: '',
  sindicato: '',
  chaleco: '',
  foto: '',
  iniciales: '',
  motocicleta: '',
  placa: '',
  promedio: 0,
  totalCalificaciones: 0,
  icono: 'notifications_active',
  color: 'primary'
})
const notificacionFotoError = ref(false)

const distanciaSeguimientoKm = ref(null)
const tiempoSeguimientoMin = ref(null)
const rutaSeguimientoAproximada = ref(false)
const rutaSeguimientoBuscando = ref(false)
const actualizandoSeguimiento = ref(false)

const origenCoords = ref(null)
const destinoCoords = ref(null)

let mapa = null
let inicializandoMapa = false
let marcadorOrigen = null
let secuenciaDireccionOrigen = 0
let marcadorDestino = null
let lineaRuta = null

let mapaSeguimiento = null
// Primer encuadre solamente. Después el usuario puede explorar libremente
// sin que la actualización del GPS o de OSRM le robe la cámara.
let vistaSeguimientoCentrada = false
let inicializandoMapaSeguimiento = false
let marcadorConductorSeguimiento = null
let marcadorOrigenSeguimiento = null
let marcadorDestinoSeguimiento = null
let lineaRutaSeguimiento = null
let ultimaClaveRutaSeguimiento = null
let ultimaRutaSeguimientoEn = 0
let rutaSeguimientoEnCurso = false
let generacionRutaSeguimiento = 0
let animacionMarcadorConductor = null
let intervaloActualizacion = null
let intervaloIncidencias = null
let cargaViajeEnCurso = false
let ultimaSincronizacionViaje = 0
let canalIncidenciasSolicitudId = null
let echoInstance = null
let audioContexto = null
let notificacionesHabilitadas = false

const firmasNotificadas = new Set()

function obtenerFechaActual() {
  return fechaISOHoyBolivia()
}

const form = reactive({
  origen: '',
  destino: '',
  fecha: obtenerFechaActual(),
  precio: 0,
  metodo_pago: 'Efectivo',
  observacion_pasajero: ''
})

const rutaCompleta = computed(() => {
  return Boolean(
    form.origen
    && form.destino
    && origenCoords.value
    && destinoCoords.value
    && distanciaKm.value > 0
  )
})

const estadoNormalizado = computed(() => {
  return String(viajeActivo.value?.estado || '')
    .trim()
    .toLowerCase()
})

const estaBuscando = computed(() => {
  return ['pendiente', 'buscando conductor']
    .includes(estadoNormalizado.value)
})

const hayOfertaPendiente = computed(() => {
  return estadoNormalizado.value === 'oferta enviada'
})

const puedeCancelar = computed(() => {
  return [
    'pendiente',
    'buscando conductor',
    'oferta enviada',
    'aceptado',
    'llegó'
  ].includes(estadoNormalizado.value)
})

const estadoColor = computed(() => {
  if (estadoNormalizado.value === 'pendiente') {
    return 'orange-8'
  }

  if (estadoNormalizado.value === 'buscando conductor') {
    return 'orange-8'
  }

  if (estadoNormalizado.value === 'oferta enviada') {
    return 'green-8'
  }

  if (estadoNormalizado.value === 'aceptado') {
    return 'blue-7'
  }

  if (estadoNormalizado.value === 'llegó') {
    return 'positive'
  }

  if (estadoNormalizado.value === 'en curso') {
    return 'indigo-9'
  }

  if (estadoNormalizado.value === 'finalizado') {
    return 'positive'
  }

  if (estadoNormalizado.value === 'cancelado') {
    return 'negative'
  }

  return 'grey-7'
})

const estadoIcono = computed(() => {
  if (estadoNormalizado.value === 'oferta enviada') {
    return 'request_quote'
  }

  if (estadoNormalizado.value === 'aceptado') {
    return 'person_pin_circle'
  }

  if (estadoNormalizado.value === 'llegó') {
    return 'where_to_vote'
  }

  if (estadoNormalizado.value === 'en curso') {
    return 'navigation'
  }

  return 'two_wheeler'
})

const tituloEstado = computed(() => {
  if (estaBuscando.value) {
    return 'Buscando un mototaxista cercano'
  }

  if (estadoNormalizado.value === 'oferta enviada') {
    return 'Tu mototaxista propuso una tarifa'
  }

  if (estadoNormalizado.value === 'aceptado') {
    return 'Viaje confirmado'
  }

  if (estadoNormalizado.value === 'llegó') {
    return 'Tu mototaxista llegó'
  }

  if (estadoNormalizado.value === 'en curso') {
    return 'Tu viaje está en curso'
  }

  return 'Estado del viaje'
})

const descripcionEstado = computed(() => {
  if (estaBuscando.value) {
    return 'MOTRIX está localizando al conductor disponible más cercano.'
  }

  if (estadoNormalizado.value === 'oferta enviada') {
    return 'Revisa el precio propuesto y decide si deseas confirmar el viaje.'
  }

  if (estadoNormalizado.value === 'aceptado') {
    return 'Aceptaste la tarifa. El conductor se dirige hacia el punto de origen.'
  }

  if (estadoNormalizado.value === 'llegó') {
    return 'El conductor te espera en el punto de recogida. Acércate para iniciar el viaje.'
  }

  if (estadoNormalizado.value === 'en curso') {
    return 'Te encuentras en camino hacia tu destino.'
  }

  return 'Actualiza la pantalla para consultar los cambios.'
})

const bannerEstadoClase = computed(() => {
  if (estaBuscando.value) {
    return 'bg-orange-1 text-orange-10'
  }

  if (estadoNormalizado.value === 'oferta enviada') {
    return 'bg-green-1 text-green-10'
  }

  if (estadoNormalizado.value === 'aceptado') {
    return 'bg-blue-1 text-primary'
  }

  if (estadoNormalizado.value === 'llegó') {
    return 'bg-green-1 text-green-10'
  }

  if (estadoNormalizado.value === 'en curso') {
    return 'bg-indigo-1 text-indigo-10'
  }

  return 'bg-grey-2 text-grey-9'
})

function nombreCompletoPersona(persona) {
  const nombreCompleto = String(
    persona?.nombre_completo || ''
  ).trim()

  if (nombreCompleto) return nombreCompleto

  const nombre = String(persona?.nombre || '').trim()
  const apellidos = String(persona?.apellidos || '').trim()

  return [nombre, apellidos]
    .filter(Boolean)
    .join(' ')
    .trim()
}

function resolverUrlImagenPersona(ruta) {
  const valor = String(ruta || '').trim()

  if (!valor) return ''

  if (/^https?:\/\//i.test(valor)) {
    return valor
  }

  const baseApi = String(api.defaults.baseURL || '')
    .replace(/\/api\/?$/i, '')
    .replace(/\/$/, '')

  let limpia = valor
    .replace(/^\/+/, '')
    .replace(/^public\//i, '')

  if (limpia.startsWith('storage/')) {
    return `${baseApi}/${limpia}`
  }

  return `${baseApi}/storage/${limpia}`
}

function fotoPersonaUrl(persona) {
  const imagenes = Array.isArray(persona?.imagenes)
    ? [...persona.imagenes]
    : []

  imagenes.sort(
    (a, b) => Number(b?.id || 0) - Number(a?.id || 0)
  )

  const ruta = (
    imagenes[0]?.ruta
    || persona?.foto
    || persona?.imagen
    || persona?.foto_url
    || persona?.imagen_url
    || ''
  )

  return resolverUrlImagenPersona(ruta)
}

function inicialesNombre(nombre) {
  const partes = String(nombre || '')
    .trim()
    .split(/\s+/)
    .filter(Boolean)

  if (!partes.length) return 'MT'

  return (
    (partes[0]?.charAt(0) || '')
    + (partes.length > 1
      ? partes[partes.length - 1]?.charAt(0)
      : '')
  ).toUpperCase()
}

const nombreConductor = computed(() => {
  const persona = viajeActivo.value?.mototaxista?.persona

  return (
    nombreCompletoPersona(persona)
    || viajeActivo.value?.mototaxista?.nombre
    || null
  )
})

const fotoConductorUrl = computed(() => {
  return fotoPersonaUrl(viajeActivo.value?.mototaxista?.persona)
})

const sindicatoConductor = computed(() => {
  return String(
    viajeActivo.value?.mototaxista?.sindicato?.nombre || ''
  ).trim()
})

const chalecoConductor = computed(() => {
  return String(
    viajeActivo.value?.mototaxista?.nro_chaleco || ''
  ).trim()
})

const motocicletaConductor = computed(() => {
  const motos = viajeActivo.value?.mototaxista?.motocicletas
  return Array.isArray(motos) && motos.length ? motos[0] : null
})

const descripcionMotocicletaConductor = computed(() => {
  const moto = motocicletaConductor.value
  if (!moto) return ''

  return [moto.modelo, moto.color]
    .map(valor => String(valor || '').trim())
    .filter(Boolean)
    .join(' · ')
})

const placaMotocicletaConductor = computed(() => {
  const placa = String(motocicletaConductor.value?.placa || '').trim()
  return placa || 'Sin placa registrada'
})

const requiereQrViajeActivo = computed(() => {
  return ['QR', 'Transferencia / QR', 'Mixto'].includes(
    String(viajeActivo.value?.metodo_pago || '')
  )
})

const qrPagoConductorUrl = computed(() => {
  return resolverUrlImagenPersona(
    viajeActivo.value?.mototaxista?.qr_pago_ruta
  )
})

const qrPagoMetodoConductor = computed(() => {
  return String(
    viajeActivo.value?.mototaxista?.qr_pago_metodo
    || 'QR / billetera móvil'
  )
})

const qrPagoTitularConductor = computed(() => {
  return String(
    viajeActivo.value?.mototaxista?.qr_pago_titular
    || nombreConductor.value
    || 'Mototaxista MOTRIX'
  )
})

const promedioCalificacionConductor = computed(() => {
  return Number(viajeActivo.value?.mototaxista?.promedio_calificacion || 0)
})

const totalCalificacionesConductor = computed(() => {
  return Number(viajeActivo.value?.mototaxista?.total_calificaciones || 0)
})

function abrirFotoConductor() {
  if (fotoConductorUrl.value) {
    visorFotoConductor.value = true
  }
}

const sosDisponible = computed(() => {
  const estado = String(viajeActivo.value?.estado || '')

  return Boolean(
    viajeActivo.value?.id
    && ['Aceptado', 'Llegó', 'En Curso'].includes(estado)
  )
})

const nombreConductorFinalizado = computed(() => {
  const persona = viajeFinalizado.value?.mototaxista?.persona

  return (
    nombreCompletoPersona(persona)
    || viajeFinalizado.value?.mototaxista?.nombre
    || 'Mototaxista no identificado'
  )
})

const puedeMostrarSeguimiento = computed(() => {
  return Boolean(
    viajeActivo.value?.mototaxista_id
    && ['aceptado', 'llegó', 'en curso'].includes(estadoNormalizado.value)
  )
})

const coordenadasConductor = computed(() => {
  const latitud = numeroSeguro(
    viajeActivo.value?.mototaxista?.latitud
    ?? viajeActivo.value?.latitud_mototaxista
  )

  const longitud = numeroSeguro(
    viajeActivo.value?.mototaxista?.longitud
    ?? viajeActivo.value?.longitud_mototaxista
  )

  if (latitud === null || longitud === null) {
    return null
  }

  return [latitud, longitud]
})

const tieneUbicacionConductor = computed(() => {
  return Boolean(coordenadasConductor.value)
})

const tituloSeguimiento = computed(() => {
  if (estadoNormalizado.value === 'aceptado') {
    return 'El mototaxista se dirige hacia tu punto de recogida.'
  }

  if (estadoNormalizado.value === 'llegó') {
    return 'El mototaxista ya está esperando en tu punto de recogida.'
  }

  if (estadoNormalizado.value === 'en curso') {
    return 'Estás avanzando junto al mototaxista hacia el destino.'
  }

  return 'Consultando la ubicación del mototaxista.'
})

const estadoSeguimientoTexto = computed(() => {
  if (estadoNormalizado.value === 'aceptado') {
    return 'Conductor acercándose'
  }

  if (estadoNormalizado.value === 'llegó') {
    return 'Conductor llegó'
  }

  if (estadoNormalizado.value === 'en curso') {
    return 'Viaje en curso'
  }

  return 'Actualizando'
})

const distanciaSeguimientoTexto = computed(() => {
  if (!tieneUbicacionConductor.value) return 'Esperando GPS'
  const distancia = distanciaSeguimientoKm.value
  if (distancia === null || !Number.isFinite(Number(distancia))) {
    return rutaSeguimientoBuscando.value ? 'Calculando ruta...' : 'Ruta pendiente'
  }
  return rutaSeguimientoAproximada.value
    ? `${Number(distancia).toFixed(2)} km en línea recta`
    : `${Number(distancia).toFixed(2)} km por calles`
})

const tiempoSeguimientoTexto = computed(() => {
  if (!tieneUbicacionConductor.value) return 'Esperando GPS'
  if (rutaSeguimientoAproximada.value) return 'Tiempo no disponible'
  const minutos = tiempoSeguimientoMin.value
  return minutos !== null && Number.isFinite(Number(minutos))
    ? `${Math.max(1, Number(minutos))} min aprox.`
    : 'Sin estimación'
})

const relojSeguimiento = ref(Date.now())
const edadUbicacion = computed(() => {
  const fecha = viajeActivo.value?.mototaxista?.ultima_conexion
  if (!fecha) return null
  let texto = String(fecha).replace(' ', 'T')
  // El backend almacena ultima_conexion en UTC; ISO con zona se respeta.
  if (!/(Z|[+-]\d{2}:?\d{2})$/i.test(texto)) texto += 'Z'
  const valor = new Date(texto).getTime()
  return Number.isFinite(valor) ? Math.max(0, Math.floor((relojSeguimiento.value - valor) / 1000)) : null
})
const ultimaActualizacionTexto = computed(() => {
  const segundos = edadUbicacion.value
  if (segundos === null) return 'Sin ubicación confirmada'
  if (segundos < 60) return `Actualizada hace ${segundos} s`
  return `Hace ${Math.floor(segundos / 60)} min · ubicación antigua`
})

function leerUsuario() {
  try {
    return JSON.parse(
      localStorage.getItem('motrix_user') || 'null'
    )
  } catch {
    return null
  }
}

function validarSesion() {
  const usuario = leerUsuario()

  if (
    usuario?.role !== 'pasajero'
    || !usuario?.pasajero_id
  ) {
    $q.notify({
      type: 'negative',
      message: 'Debes iniciar sesión con una cuenta de pasajero.'
    })

    router.replace('/login')
    return false
  }

  return true
}

function formatearPrecio(precio) {
  const numero = Number.parseFloat(precio)

  return `Bs. ${Number.isFinite(numero)
    ? numero.toFixed(2)
    : '0.00'
  }`
}

function formatearDistancia(distancia) {
  const numero = Number.parseFloat(distancia)

  return Number.isFinite(numero)
    ? `${numero.toFixed(2)} km`
    : 'No registrada'
}

function formatearFecha(fecha) {
  return fechaDDMMYYYY(fecha, 'Fecha no registrada')
}

function extraerMensajeError(error) {
  const erroresValidacion = error?.response?.data?.errors

  if (erroresValidacion) {
    const primerGrupo = Object.values(erroresValidacion)[0]

    if (Array.isArray(primerGrupo) && primerGrupo.length) {
      return primerGrupo[0]
    }
  }

  return (
    error?.response?.data?.mensaje
    || error?.response?.data?.message
    || 'Ocurrió un error al procesar la solicitud.'
  )
}

function calcularTarifa() {
  // Nuevo flujo: el conductor propone la tarifa después de recibir la solicitud.
  form.precio = 0
}

function numeroSeguro(valor) {
  const numero = Number.parseFloat(valor)
  return Number.isFinite(numero) ? numero : null
}

function obtenerCoordenadasViaje(tipo) {
  const esOrigen = tipo === 'origen'

  const latitud = numeroSeguro(
    esOrigen
      ? viajeActivo.value?.latitud_origen
      : viajeActivo.value?.latitud_destino
  )

  const longitud = numeroSeguro(
    esOrigen
      ? viajeActivo.value?.longitud_origen
      : viajeActivo.value?.longitud_destino
  )

  if (latitud === null || longitud === null) {
    return null
  }

  return [latitud, longitud]
}

function crearIconoSeguimiento(tipo) {
  const configuracion = {
    conductor: {
      clase: 'pin-conductor-seguimiento',
      icono: 'two_wheeler',
      tamano: [52, 52],
      ancla: [26, 26]
    },
    origen: {
      clase: 'pin-origen-seguimiento',
      icono: 'person_pin_circle',
      tamano: [38, 38],
      ancla: [19, 38]
    },
    destino: {
      clase: 'pin-destino-seguimiento',
      icono: 'location_on',
      tamano: [38, 38],
      ancla: [19, 38]
    }
  }

  const opcion = configuracion[tipo] || configuracion.conductor

  return L.divIcon({
    className: 'marcador-seguimiento',
    html: `
      <div class="${opcion.clase}">
        <span class="material-icons">${opcion.icono}</span>
      </div>
    `,
    iconSize: opcion.tamano,
    iconAnchor: opcion.ancla,
    popupAnchor: [0, -30]
  })
}

function calcularDistanciaRecta(origen, destino) {
  const radioTierra = 6371
  const convertirRadianes = valor => valor * Math.PI / 180

  const diferenciaLatitud = convertirRadianes(destino[0] - origen[0])
  const diferenciaLongitud = convertirRadianes(destino[1] - origen[1])

  const latitudOrigen = convertirRadianes(origen[0])
  const latitudDestino = convertirRadianes(destino[0])

  const a = (
    Math.sin(diferenciaLatitud / 2) ** 2
    + Math.cos(latitudOrigen)
      * Math.cos(latitudDestino)
      * Math.sin(diferenciaLongitud / 2) ** 2
  )

  return radioTierra * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))
}

function destruirMapaSeguimiento() {
  generacionRutaSeguimiento += 1
  if (animacionMarcadorConductor) {
    window.cancelAnimationFrame(animacionMarcadorConductor)
    animacionMarcadorConductor = null
  }

  if (mapaSeguimiento) {
    mapaSeguimiento.remove()
  }

  mapaSeguimiento = null
  vistaSeguimientoCentrada = false
  inicializandoMapaSeguimiento = false
  marcadorConductorSeguimiento = null
  marcadorOrigenSeguimiento = null
  marcadorDestinoSeguimiento = null
  lineaRutaSeguimiento = null
  ultimaClaveRutaSeguimiento = null
  ultimaRutaSeguimientoEn = 0
  rutaSeguimientoEnCurso = false

  distanciaSeguimientoKm.value = null
  tiempoSeguimientoMin.value = null
  rutaSeguimientoAproximada.value = false
  rutaSeguimientoBuscando.value = false
}

async function inicializarMapaSeguimiento() {
  if (
    mapaSeguimiento
    || inicializandoMapaSeguimiento
    || !puedeMostrarSeguimiento.value
  ) {
    return
  }

  const contenedor = document.getElementById(
    'mapa-seguimiento-pasajero'
  )

  if (!contenedor) return

  inicializandoMapaSeguimiento = true

  try {
    if (contenedor._leaflet_id) {
      contenedor._leaflet_id = null
    }

    await prepararGoogleMaps()
    if (!contenedor.isConnected || !puedeMostrarSeguimiento.value) return
    mapaProveedor.value = proveedorMapa()

    const creado = await crearMapaMotrix(
      contenedor,
      { zoomControl: true }
    )
    // Si la pantalla cambió durante la carga de Android, no dejar
    // una segunda instancia nativa invisible detrás del viaje.
    if (!contenedor.isConnected || !puedeMostrarSeguimiento.value) {
      creado.remove()
      return
    }
    mapaSeguimiento = creado.setView(
      coordenadasConductor.value
        || obtenerCoordenadasViaje('origen')
        || [LAT_TRINIDAD, LNG_TRINIDAD],
      14
    )

    L.tileLayer(
      'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
      { attribution: '© OpenStreetMap' }
    ).addTo(mapaSeguimiento)

    setTimeout(() => {
      mapaSeguimiento?.invalidateSize()
    }, 200)
  } finally {
    inicializandoMapaSeguimiento = false
  }
}

function animarMarcadorConductorHasta(marcador, coordenadas) {
  if (!marcador || !coordenadas) return

  if (marcador.isNative) {
    // No recrear un marcador Android 60 veces por segundo durante la animacion.
    marcador.setLatLng(coordenadas)
    return
  }

  const actual = marcador.getLatLng()
  const origen = [actual.lat, actual.lng]
  const destino = [coordenadas[0], coordenadas[1]]
  const distanciaKm = calcularDistanciaRecta(origen, destino)

  if (animacionMarcadorConductor) {
    window.cancelAnimationFrame(animacionMarcadorConductor)
    animacionMarcadorConductor = null
  }

  // Un salto grande suele significar GPS recién adquirido o corregido.
  // En ese caso no animamos para no simular un recorrido inexistente.
  if (!Number.isFinite(distanciaKm) || distanciaKm > 1.5) {
    marcador.setLatLng(destino)
    return
  }

  const inicio = performance.now()
  const duracion = 1200

  const paso = (ahora) => {
    const progreso = Math.min(1, (ahora - inicio) / duracion)
    const suavizado = 1 - Math.pow(1 - progreso, 3)
    const lat = origen[0] + (destino[0] - origen[0]) * suavizado
    const lng = origen[1] + (destino[1] - origen[1]) * suavizado

    marcador.setLatLng([lat, lng])

    if (progreso < 1) {
      animacionMarcadorConductor = window.requestAnimationFrame(paso)
    } else {
      animacionMarcadorConductor = null
    }
  }

  animacionMarcadorConductor = window.requestAnimationFrame(paso)
}

function actualizarMarcadorSeguimiento(
  marcadorActual,
  coordenadas,
  tipo,
  textoPopup
) {
  if (!mapaSeguimiento || !coordenadas) {
    return marcadorActual
  }

  if (!marcadorActual) {
    return L.marker(
      coordenadas,
      {
        icon: crearIconoSeguimiento(tipo)
      }
    )
      .addTo(mapaSeguimiento)
      .bindPopup(textoPopup)
  }

  if (tipo === 'conductor') {
    animarMarcadorConductorHasta(marcadorActual, coordenadas)
  } else {
    marcadorActual.setLatLng(coordenadas)
  }

  marcadorActual.setPopupContent(textoPopup)
  return marcadorActual
}

function puntosRelevantesSeguimiento() {
  const conductor = coordenadasConductor.value
  const objetivo = estadoNormalizado.value === 'en curso'
    ? obtenerCoordenadasViaje('destino')
    : obtenerCoordenadasViaje('origen')

  return [conductor, objetivo].filter(Boolean)
}

function centrarMapaSeguimiento() {
  if (!mapaSeguimiento) {
    return
  }

  if (lineaRutaSeguimiento) {
    mapaSeguimiento.fitBounds(
      lineaRutaSeguimiento.getBounds(),
      {
        padding: [35, 35]
      }
    )
    return
  }

  const puntos = puntosRelevantesSeguimiento()

  if (puntos.length === 1) {
    mapaSeguimiento.setView(puntos[0], 16)
    return
  }

  if (puntos.length > 1) {
    mapaSeguimiento.fitBounds(
      L.latLngBounds(puntos),
      {
        padding: [35, 35]
      }
    )
  }
}

async function dibujarRutaSeguimiento(conductor, objetivo) {
  if (!mapaSeguimiento || !conductor || !objetivo || rutaSeguimientoEnCurso) return

  const fase = estadoNormalizado.value
  const viajeId = viajeActivo.value?.id
  const clave = [
    viajeId,
    fase,
    conductor[0].toFixed(4),
    conductor[1].toFixed(4),
    objetivo[0].toFixed(5),
    objetivo[1].toFixed(5)
  ].join('|')

  // No inundar los servidores comunitarios. Un trazado por calles válido
  // se conserva mientras el conductor no haya avanzado ~11 m.
  const ahora = Date.now()
  if (clave === ultimaClaveRutaSeguimiento && lineaRutaSeguimiento
    && (!rutaSeguimientoAproximada.value || ahora - ultimaRutaSeguimientoEn < 30000)) {
    return
  }

  rutaSeguimientoEnCurso = true
  rutaSeguimientoBuscando.value = true
  const version = generacionRutaSeguimiento
  const mapaAlIniciar = mapaSeguimiento

  try {
    // Esta consulta tiene timeout y un proveedor alternativo. No se espera
    // desde la actualización de los marcadores, que siguen mostrando GPS.
    const ruta = await obtenerRutaCallesMotrix(conductor, objetivo)
    if (version !== generacionRutaSeguimiento
      || mapaAlIniciar !== mapaSeguimiento
      || viajeId !== viajeActivo.value?.id
      || fase !== estadoNormalizado.value) return

    if (lineaRutaSeguimiento) {
      mapaSeguimiento.removeLayer(lineaRutaSeguimiento)
      lineaRutaSeguimiento = null
    }

    if (ruta.disponible) {
      lineaRutaSeguimiento = L.geoJSON(ruta.geometria, {
        style: {
          color: fase === 'en curso' ? '#303f9f' : '#1976d2',
          weight: 7,
          opacity: 0.92
        }
      }).addTo(mapaSeguimiento)
      distanciaSeguimientoKm.value = ruta.distanciaKm
      tiempoSeguimientoMin.value = ruta.duracionMin
      rutaSeguimientoAproximada.value = false
    } else {
      // Línea punteada explícitamente provisional: nunca afirmar que
      // es una ruta vial o estimar minutos de recorrido ficticios.
      lineaRutaSeguimiento = L.polyline([conductor, objetivo], {
        color: '#1976d2',
        weight: 5,
        opacity: 0.75,
        dashArray: '10 9'
      }).addTo(mapaSeguimiento)
      distanciaSeguimientoKm.value = Number(
        calcularDistanciaRecta(conductor, objetivo).toFixed(2)
      )
      tiempoSeguimientoMin.value = null
      rutaSeguimientoAproximada.value = true
    }

    ultimaClaveRutaSeguimiento = clave
    ultimaRutaSeguimientoEn = Date.now()
    // No utilizar fitBounds aquí: se respetan los gestos del usuario.
  } catch (error) {
    console.warn('No se pudo dibujar la ruta del viaje:', error)
  } finally {
    if (version === generacionRutaSeguimiento) {
      rutaSeguimientoEnCurso = false
      rutaSeguimientoBuscando.value = false
    }
  }
}

async function actualizarMapaSeguimiento() {
  if (!puedeMostrarSeguimiento.value) {
    destruirMapaSeguimiento()
    return
  }

  // Mostrar recogida y destino incluso cuando el GPS aun no esta disponible.
  if (actualizandoSeguimiento.value) {
    return
  }

  actualizandoSeguimiento.value = true

  try {
    await nextTick()
    await inicializarMapaSeguimiento()

    if (!mapaSeguimiento) {
      return
    }

    const conductor = coordenadasConductor.value
    const origen = obtenerCoordenadasViaje('origen')
    const destino = obtenerCoordenadasViaje('destino')

    marcadorConductorSeguimiento = actualizarMarcadorSeguimiento(
      marcadorConductorSeguimiento,
      conductor,
      'conductor',
      nombreConductor.value
        ? `Mototaxista: ${nombreConductor.value}`
        : 'Ubicación del mototaxista'
    )

    marcadorOrigenSeguimiento = actualizarMarcadorSeguimiento(
      marcadorOrigenSeguimiento,
      origen,
      'origen',
      viajeActivo.value?.origen || 'Punto de recogida'
    )

    marcadorDestinoSeguimiento = actualizarMarcadorSeguimiento(
      marcadorDestinoSeguimiento,
      destino,
      'destino',
      viajeActivo.value?.destino || 'Destino del viaje'
    )

    const objetivo = estadoNormalizado.value === 'en curso'
      ? destino
      : origen

    // Hacer el encuadre inicial ANTES de solicitar la ruta por red,
    // nunca varios segundos después cuando el usuario ya está navegando.
    if (!vistaSeguimientoCentrada && (conductor || objetivo)) {
      vistaSeguimientoCentrada = true
      centrarMapaSeguimiento()
    }
    if (conductor && objetivo) {
      // La red nunca bloquea la actualización del GPS cada dos segundos.
      void dibujarRutaSeguimiento(conductor, objetivo)
    }

    mapaSeguimiento.invalidateSize()
  } finally {
    actualizandoSeguimiento.value = false
  }
}

function crearIconoMarcador(tipo) {
  const esOrigen = tipo === 'origen'

  return L.divIcon({
    className: 'marcador-personalizado',
    html: `
      <div class="pin-mapa ${esOrigen ? 'pin-origen' : 'pin-destino'}">
        <span></span>
      </div>
    `,
    iconSize: [30, 38],
    iconAnchor: [15, 38],
    popupAnchor: [0, -38]
  })
}

function formatearDireccionNominatim(datos) {
  const direccion = datos?.address || {}

  const via = String(
    direccion.road
    || direccion.pedestrian
    || direccion.residential
    || direccion.footway
    || direccion.path
    || ''
  ).trim()

  const numero = String(
    direccion.house_number || ''
  ).trim()

  const zona = String(
    direccion.neighbourhood
    || direccion.suburb
    || direccion.quarter
    || direccion.city_district
    || direccion.borough
    || ''
  ).trim()

  const referencia = String(
    datos?.name
    || direccion.amenity
    || direccion.shop
    || direccion.tourism
    || direccion.leisure
    || direccion.building
    || direccion.place
    || ''
  ).trim()

  const ciudad = String(
    direccion.city
    || direccion.town
    || direccion.village
    || direccion.municipality
    || 'Trinidad'
  ).trim()

  const calle = [via, numero]
    .filter(Boolean)
    .join(' ')
    .trim()

  const partes = [calle, referencia, zona, ciudad]
    .filter(Boolean)
    .filter(
      (valor, indice, lista) =>
        lista.findIndex(
          (otro) =>
            otro.toLocaleLowerCase('es')
            === valor.toLocaleLowerCase('es')
        ) === indice
    )

  if (partes.length >= 2) {
    return partes.join(', ')
  }

  const displayName = String(
    datos?.display_name || ''
  ).trim()

  if (displayName) {
    return displayName
      .split(',')
      .map((parte) => parte.trim())
      .filter(Boolean)
      .slice(0, 3)
      .join(', ')
  }

  return ''
}

function referenciaCercanaOrigen(lat, lng) {
  const lugares = Array.isArray(catalogoTrinidad?.lugares)
    ? catalogoTrinidad.lugares
    : []

  let mejor = null
  let mejorPuntaje = Infinity

  for (const lugar of lugares) {
    if (lugar.lat == null || lugar.lng == null) continue

    const la = Number(lugar.lat)
    const lo = Number(lugar.lng)

    if (!Number.isFinite(la) || !Number.isFinite(lo)) continue

    const dy = (lat - la) * 111320
    const dx = (lng - lo) * 111320
      * Math.cos(lat * Math.PI / 180)

    const metros = Math.hypot(dx, dy)
    const tipo = String(lugar.tipo || '')

    let limite = 0
    let penalizacion = 0

    if (tipo === 'Calle') {
      limite = 60
    } else if (tipo === 'Barrio' || tipo === 'Urbanización') {
      limite = 300
      penalizacion = 100
    } else if (tipo === 'Referencia') {
      limite = 100
      penalizacion = 60
    } else if ([
      'Institución',
      'Unidad Educativa',
      'Universidad',
      'Salud',
      'Mercado',
      'Parque',
      'Comercio',
      'Turismo',
      'Transporte',
      'Banco'
    ].includes(tipo)) {
      limite = 60
      penalizacion = 25
    } else {
      continue
    }

    if (metros > limite) continue

    const puntaje = metros + penalizacion

    if (puntaje < mejorPuntaje) {
      mejorPuntaje = puntaje
      mejor = { lugar, metros, tipo }
    }
  }

  if (!mejor) return ''

  return `Cerca de ${mejor.lugar.nombre} (aprox. ${Math.round(mejor.metros)} m)`
}

async function obtenerDireccion(lat, lng) {
  const lugares = Array.isArray(catalogoTrinidad?.lugares)
    ? catalogoTrinidad.lugares
    : []

  // La ubicacion GPS nunca cambia por la direccion textual.
  try {
    const respuesta = await axios.get(
      'https://nominatim.openstreetmap.org/reverse',
      {
        params: {
          lat,
          lon: lng,
          format: 'jsonv2',
          addressdetails: 1,
          zoom: 18,
          'accept-language': 'es'
        },
        timeout: 5000
      }
    )

    const direccion = direccionOrigenTrinidad(respuesta.data, lugares, lat, lng)
    if (direccion) return direccion
  } catch (error) {
    console.warn('No se pudo identificar la direccion del origen:', error)
  }

  const local = direccionOrigenTrinidad(null, lugares, lat, lng)
  if (local) return local

  const referencia = referenciaCercanaOrigen(lat, lng)
  if (referencia) return `${referencia}, Trinidad`

  return 'Ubicacion seleccionada, Trinidad'
}

function eliminarMarcador(marcador) {
  if (mapa && marcador) {
    mapa.removeLayer(marcador)
  }
}

async function colocarOrigen(lat, lng) {
  const secuencia = ++secuenciaDireccionOrigen
  origenCoords.value = [lat, lng]
  form.origen = 'Obteniendo dirección...'

  eliminarMarcador(marcadorOrigen)

  marcadorOrigen = L.marker(
    [lat, lng],
    {
      draggable: true,
      icon: crearIconoMarcador('origen')
    }
  ).addTo(mapa)

  marcadorOrigen.on('dragend', async () => {
    const posicion = marcadorOrigen.getLatLng()
    await colocarOrigen(posicion.lat, posicion.lng)
  })

  const direccion = await obtenerDireccion(lat, lng)
  // La respuesta del GPS anterior no debe sobrescribir el ultimo marcador.
  if (secuencia !== secuenciaDireccionOrigen) return
  form.origen = direccion

  marcadorOrigen
    .bindPopup(form.origen)
    .openPopup()

  if (destinoCoords.value) {
    await obtenerRuta()
  }
}

function nombreResultadoDestino(resultado) {
  const direccion = resultado?.address || {}

  return String(
    resultado?.namedetails?.name
    || direccion?.neighbourhood
    || direccion?.suburb
    || direccion?.quarter
    || resultado?.name
    || direccion?.road
    || direccion?.pedestrian
    || direccion?.amenity
    || direccion?.shop
    || resultado?.display_name?.split(',')?.[0]
    || 'Destino encontrado'
  ).trim()
}

function direccionResultadoDestino(resultado) {
  const direccionCorta = formatearDireccionNominatim(resultado)

  if (direccionCorta) {
    return direccionCorta
  }

  return 'Trinidad, Beni, Bolivia'
}

function limpiarDestinoSeleccionado(limpiarBusqueda = true) {
  eliminarMarcador(marcadorDestino)

  if (mapa && lineaRuta) {
    mapa.removeLayer(lineaRuta)
  }

  marcadorDestino = null
  lineaRuta = null
  destinoCoords.value = null
  distanciaKm.value = 0
  form.destino = ''
  form.precio = 0

  resultadosDestino.value = []
  busquedaDestinoRealizada.value = false

  if (limpiarBusqueda) {
    busquedaDestino.value = ''
  }

  if (mapa && origenCoords.value) {
    mapa.setView(origenCoords.value, 16)
  }
}

function alEditarBusquedaDestino(valor) {
  secuenciaBusquedaDestino += 1
  if (temporizadorBusquedaDestino) {
    window.clearTimeout(temporizadorBusquedaDestino)
    temporizadorBusquedaDestino = null
  }

  const texto = String(valor || '').trim()
  const destinoActual = String(form.destino || '').trim()
  if (destinoActual && texto === destinoActual) {
    resultadosDestino.value = []
    busquedaDestinoRealizada.value = false
    return
  }
  if (destinoActual && texto !== destinoActual) {
    limpiarDestinoSeleccionado(false)
  }

  // La lista local aparece al escribir, sin depender de internet.
  // Ejemplo: "villa" ofrece Villa Magdalena, Villa Marin, etc.
  resultadosDestino.value = texto.length >= 2
    ? buscarLugaresLocalesTrinidad(texto)
    : []
  busquedaDestinoRealizada.value = false
  buscandoDestino.value = false
}

function normalizarTextoBusqueda(texto) {
  return String(texto || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLocaleLowerCase('es')
    .trim()
}

function buscarLugaresLocalesTrinidad(consulta) {
  const texto = normalizarTextoBusqueda(consulta)

  if (texto.length < 2) {
    return []
  }

  const lugares = Array.isArray(
    catalogoTrinidad?.lugares
  )
    ? catalogoTrinidad.lugares
    : []

  return lugares
    .map((lugar) => {
      const nombre =
        normalizarTextoBusqueda(
          lugar.nombre
        )

      const aliases =
        Array.isArray(lugar.aliases)
          ? lugar.aliases.map(
              alias =>
                normalizarTextoBusqueda(
                  alias
                )
            )
          : []

      let puntaje = 0

      if (nombre === texto) {
        puntaje += 1000
      } else if (
        nombre.startsWith(texto)
      ) {
        puntaje += 700
      } else if (
        nombre.includes(texto)
      ) {
        puntaje += 500
      }

      for (const alias of aliases) {
        if (alias === texto) {
          puntaje = Math.max(
            puntaje,
            900
          )
        } else if (
          alias.startsWith(texto)
        ) {
          puntaje = Math.max(
            puntaje,
            650
          )
        } else if (
          alias.includes(texto)
        ) {
          puntaje = Math.max(
            puntaje,
            450
          )
        }
      }

      if (puntaje === 0) {
        return null
      }

      puntaje += Number(
        lugar.prioridad || 0
      )

      const lat =
        Number.parseFloat(
          lugar.lat
        )

      const lng =
        Number.parseFloat(
          lugar.lng
        )

      // SIN_COORDENADAS_OCULTO
      // Barrios y urbanizaciones sin
      // coordenadas verificadas no se
      // muestran en el buscador local.
      if (
        ['Barrio', 'Urbanización'].includes(
          lugar.tipo
        )
        && (
          !Number.isFinite(lat)
          || !Number.isFinite(lng)
        )
      ) {
        return null
      }

      return {
        id:
          lugar.id
          || `local-${lugar.nombre}`,

        esLocal: true,

        nombre:
          lugar.nombre,

        direccion: [
          lugar.nombre,
          lugar.tipo,
          'Trinidad'
        ]
          .filter(Boolean)
          .join(' · '),

        tipo:
          lugar.tipo
          || 'Lugar',

        distrito:
          lugar.distrito
          || null,

        lat:
          Number.isFinite(lat)
            ? lat
            : null,

        lng:
          Number.isFinite(lng)
            ? lng
            : null,

        puntaje
      }
    })
    .filter(Boolean)
    .sort(
      (a, b) =>
        b.puntaje - a.puntaje
    )
    .slice(0, 8)
}

async function buscarDestino(opciones = {}) {
  const consulta = String(
    opciones?.consulta ?? busquedaDestino.value ?? ''
  ).trim()
  const silencioso = opciones?.silencioso === true

  if (consulta.length < 3) {
    if (!silencioso) {
      $q.notify({
        type: 'warning',
        message: 'Escribe al menos 3 caracteres para buscar el destino.'
      })
    }
    return
  }

  const resultadosLocales = buscarLugaresLocalesTrinidad(consulta)

  // Autocompletado 100% local. La lupa o Enter solicitan una
  // busqueda puntual en OSM cuando el lugar no esta en el catalogo.
  if (opciones?.soloLocal === true) {
    ++secuenciaBusquedaDestino
    resultadosDestino.value = resultadosLocales
    busquedaDestinoRealizada.value = true
    buscandoDestino.value = false
    return
  }

  const secuencia = ++secuenciaBusquedaDestino
  buscandoDestino.value = true
  // No ocultar las coincidencias locales mientras consulta Nominatim.
  resultadosDestino.value = resultadosLocales
  busquedaDestinoRealizada.value = false

  try {
    const respuesta = await axios.get(
      NOMINATIM_SEARCH_URL,
      {
        params: {
          q: `${consulta}, Trinidad, Beni, Bolivia`,
          format: 'jsonv2',
          addressdetails: 1,
          namedetails: 1,
          limit: 8,
          countrycodes: 'bo',
          'accept-language': 'es',
          viewbox: '-65.02,-14.74,-64.80,-14.95'
        }
      }
    )

    let resultados = Array.isArray(respuesta.data)
      ? respuesta.data
      : []

    // Una sola consulta puntual por busqueda explicita. La API publica
    // no admite autocompletado ni rafagas de peticiones.

    if (secuencia !== secuenciaBusquedaDestino) {
      return
    }

    const resultadosExternos = resultados
      .map((resultado) => {
        const lat = Number.parseFloat(resultado?.lat)
        const lng = Number.parseFloat(resultado?.lon)

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
          return null
        }

        const distanciaCentro = calcularDistanciaRecta(
          [LAT_TRINIDAD, LNG_TRINIDAD],
          [lat, lng]
        )

        if (distanciaCentro > RADIO_BUSQUEDA_TRINIDAD_KM) {
          return null
        }

        return {
          id: resultado?.place_id || `${lat}-${lng}`,
          lat,
          lng,
          nombre: nombreResultadoDestino(resultado),
          direccion: direccionResultadoDestino(resultado)
        }
      })
      .filter(Boolean)

    resultadosDestino.value = [...resultadosLocales, ...resultadosExternos].slice(0, 10)

    busquedaDestinoRealizada.value = true
  } catch (error) {
    console.error('Error buscando destino:', error)

    if (secuencia === secuenciaBusquedaDestino) {
      busquedaDestinoRealizada.value = true
    }

    if (!silencioso) {
      $q.notify({
        type: 'warning',
        message: 'No se pudo buscar el destino en este momento. Puedes marcarlo manualmente en el mapa.'
      })
    }
  } finally {
    if (secuencia === secuenciaBusquedaDestino) {
      buscandoDestino.value = false
    }
  }
}

async function resolverDestinoLocalAutomaticamente(resultado) {
  const nombre = String(
    resultado?.nombre || ''
  ).trim()

  if (!nombre) {
    return null
  }

  const consultas = [
    `${nombre}, Trinidad, Beni, Bolivia`,
    `Barrio ${nombre}, Trinidad, Beni, Bolivia`,
    `${nombre}, Beni, Bolivia`
  ]

  let candidatos = []

  for (const consulta of consultas) {
    try {
      const respuesta = await axios.get(
        NOMINATIM_SEARCH_URL,
        {
          params: {
            q: consulta,
            format: 'jsonv2',
            addressdetails: 1,
            namedetails: 1,
            limit: 8,
            countrycodes: 'bo',
            'accept-language': 'es',
            viewbox:
              '-65.02,-14.74,-64.80,-14.95'
          },
          timeout: 4500
        }
      )

      const encontrados =
        Array.isArray(respuesta.data)
          ? respuesta.data
          : []

      candidatos.push(
        ...encontrados
      )

      if (encontrados.length > 0) {
        break
      }
    } catch (error) {
      console.warn(
        'No se pudo resolver destino local:',
        consulta,
        error
      )
    }
  }

  if (!candidatos.length) {
    return null
  }

  const nombreBuscado =
    normalizarTextoBusqueda(nombre)

  const validos = candidatos
    .map((item) => {
      const lat =
        Number.parseFloat(item?.lat)

      const lng =
        Number.parseFloat(item?.lon)

      if (
        !Number.isFinite(lat)
        || !Number.isFinite(lng)
      ) {
        return null
      }

      const distanciaCentro =
        calcularDistanciaRecta(
          [LAT_TRINIDAD, LNG_TRINIDAD],
          [lat, lng]
        )

      if (
        distanciaCentro
        > RADIO_BUSQUEDA_TRINIDAD_KM
      ) {
        return null
      }

      const textoResultado =
        normalizarTextoBusqueda(
          [
            item?.name,
            item?.display_name,
            item?.namedetails?.name,
            item?.address?.neighbourhood,
            item?.address?.suburb,
            item?.address?.quarter
          ]
            .filter(Boolean)
            .join(' ')
        )

      let puntaje = 0

      if (
        textoResultado.includes(
          nombreBuscado
        )
      ) {
        puntaje += 100
      }

      if (
        normalizarTextoBusqueda(
          item?.name
        ) === nombreBuscado
      ) {
        puntaje += 100
      }

      return {
        lat,
        lng,
        puntaje,
        item
      }
    })
    .filter(Boolean)
    .sort(
      (a, b) =>
        b.puntaje - a.puntaje
    )

  if (!validos.length) {
    return null
  }

  return {
    lat: validos[0].lat,
    lng: validos[0].lng,
    direccion: nombre
  }
}

async function seleccionarResultadoDestino(resultado) {
  if (!resultado) {
    return
  }

  if (temporizadorBusquedaDestino) {
    window.clearTimeout(
      temporizadorBusquedaDestino
    )

    temporizadorBusquedaDestino = null
  }

  secuenciaBusquedaDestino += 1
  buscandoDestino.value = false

  resultadosDestino.value = []
  busquedaDestinoRealizada.value = false

  let lat =
    Number.parseFloat(
      resultado.lat
    )

  let lng =
    Number.parseFloat(
      resultado.lng
    )

  /*
   * Lugar local con coordenadas conocidas.
   */
  if (
    resultado.esLocal
    && Number.isFinite(lat)
    && Number.isFinite(lng)
  ) {
    destinoLocalSeleccionado.value = null

    busquedaDestino.value =
      resultado.nombre

    await colocarDestino(
      lat,
      lng,
      resultado.nombre
    )

    mapa?.setView(
      [lat, lng],
      16
    )

    return
  }

  /*
   * Lugar local SIN coordenadas.
   *
   * MOTRIX intenta resolverlo solo.
   * El pasajero NO tiene que marcar
   * manualmente el mapa.
   */
  if (resultado.esLocal) {
    buscandoDestino.value = true

    try {
      const resuelto =
        await resolverDestinoLocalAutomaticamente(
          resultado
        )

      if (!resuelto) {
        busquedaDestino.value =
          resultado.nombre

        form.destino = ''

        $q.notify({
          type: 'warning',
          message:
            `No pudimos ubicar automáticamente ${resultado.nombre}. Prueba escribiendo una calle, colegio, mercado o referencia cercana.`
        })

        return
      }

      lat = resuelto.lat
      lng = resuelto.lng

      destinoLocalSeleccionado.value = null

      busquedaDestino.value =
        resultado.nombre

      await colocarDestino(
        lat,
        lng,
        resultado.nombre
      )

      mapa?.setView(
        [lat, lng],
        16
      )

      return
    } finally {
      buscandoDestino.value = false
    }
  }

  /*
   * Resultado externo normal.
   */
  destinoLocalSeleccionado.value = null

  if (
    !Number.isFinite(lat)
    || !Number.isFinite(lng)
  ) {
    $q.notify({
      type: 'warning',
      message:
        'No pudimos obtener la ubicación de este destino.'
    })

    return
  }

  busquedaDestino.value =
    resultado.direccion

  await colocarDestino(
    lat,
    lng,
    resultado.direccion
  )

  mapa?.setView(
    [lat, lng],
    16
  )
}

async function colocarDestino(lat, lng, direccionConocida = null) {
  destinoCoords.value = [lat, lng]
  form.destino = 'Obteniendo dirección...'

  eliminarMarcador(marcadorDestino)

  marcadorDestino = L.marker(
    [lat, lng],
    {
      draggable: true,
      icon: crearIconoMarcador('destino')
    }
  ).addTo(mapa)

  marcadorDestino.on('dragend', async () => {
    const posicion = marcadorDestino.getLatLng()
    await colocarDestino(posicion.lat, posicion.lng)
  })

  form.destino = direccionConocida
    || await obtenerDireccion(lat, lng)

  busquedaDestino.value = form.destino
  resultadosDestino.value = []
  busquedaDestinoRealizada.value = false

  marcadorDestino
    .bindPopup(form.destino)
    .openPopup()

  if (origenCoords.value) {
    await obtenerRuta()
  }
}

async function mostrarDiagnosticoMapa() {
  dialogDiagnosticoMapa.value = true
  cargandoDiagnosticoMapa.value = true
  diagnosticoMapa.value = null
  try {
    const estado = window.__MOTRIX_NATIVE_APP__
      ? await motrixMapsDiagnostico.estado()
      : { paquete: 'Navegador web', claveConfigurada: false, serviciosGoogle: 'No aplica', firmaSha1: 'No aplica' }
    const elemento = document.querySelector('.motrix-google-map-element')
    const dimensiones = elemento?.getBoundingClientRect()
    diagnosticoMapa.value = {
      ...estado,
      motor: mapa?.isNative ? 'Google Maps Android' : proveedorMapa(),
      cargaCalles: estadoCargaGoogleMapsNativo(),
      vista: dimensiones
        ? Math.round(dimensiones.width) + ' × ' + Math.round(dimensiones.height) + ' px'
        : 'No se encontró el mapa nativo',
      conexion: navigator.onLine ? 'Conectado' : 'Sin conexión'
    }
  } catch (error) {
    diagnosticoMapa.value = { error: String(error?.message || error) }
  } finally {
    cargandoDiagnosticoMapa.value = false
  }
}

function cambiarProveedorMapa() {
  if (esAppNativa) return
  alternarMapaAlternativo()
  window.location.reload()
}

function activarSeleccionDestinoMapa() {
  seleccionandoDestinoMapa.value = !seleccionandoDestinoMapa.value
  if (seleccionandoDestinoMapa.value) {
    $q.notify({ type: 'info', message: 'Toca el punto de destino directamente en el mapa.', timeout: 2800 })
  }
}

function destruirMapaSolicitud() {
  if (mapa) {
    mapa.remove()
    mapa = null
  }
  inicializandoMapa = false
  marcadorOrigen = null
  marcadorDestino = null
  lineaRuta = null
}

async function inicializarMapa() {
  if (
    mapa
    || inicializandoMapa
    || viajeActivo.value
  ) {
    return
  }

  const contenedor = document.getElementById(
    'mapa-viaje-pasajero'
  )

  if (!contenedor) return

  inicializandoMapa = true

  try {
    if (contenedor._leaflet_id) {
      contenedor._leaflet_id = null
    }

    await prepararGoogleMaps()
    if (!contenedor.isConnected || viajeActivo.value) return
    const creado = await crearMapaMotrix(contenedor)
    // No reactivar el mapa de búsqueda si se aceptó el viaje
    // mientras Google Maps estaba terminando de inicializar.
    if (!contenedor.isConnected || viajeActivo.value) {
      creado.remove()
      return
    }
    mapa = creado.setView(
      [LAT_TRINIDAD, LNG_TRINIDAD],
      14
    )
    mapaProveedor.value = proveedorMapa()

    L.tileLayer(
      'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
      { attribution: '© OpenStreetMap' }
    ).addTo(mapa)

    mapa.on('click', async (evento) => {
      const { lat, lng } = evento.latlng

      if (seleccionandoDestinoMapa.value) {
        seleccionandoDestinoMapa.value = false
        await colocarDestino(lat, lng, destinoLocalSeleccionado.value?.nombre || null)
        destinoLocalSeleccionado.value = null
        return
      }

      if (!origenCoords.value) {
        await colocarOrigen(lat, lng)
        return
      }

      if (!destinoCoords.value) {
        await colocarDestino(lat, lng, destinoLocalSeleccionado.value?.nombre || null)
        destinoLocalSeleccionado.value = null
        return
      }

      $q.notify({
        type: 'info',
        message: 'Reinicia el mapa para seleccionar una nueva ruta.'
      })
    })

    setTimeout(() => {
      mapa?.invalidateSize()
    }, 200)
  } catch (error) {
    console.error('No se pudo inicializar el mapa del pasajero:', error)
    $q.notify({
      type: 'negative',
      position: 'top',
      timeout: 8000,
      message: esAppNativa
        ? 'Google Maps no pudo iniciarse. Comprueba conexión, permisos y configuración de Google Maps.'
        : 'No se pudo cargar el mapa. Intenta nuevamente.'
    })
  } finally {
    inicializandoMapa = false
  }
}

async function obtenerRuta() {
  if (
    !mapa
    || !origenCoords.value
    || !destinoCoords.value
  ) {
    return
  }

  try {
    const origen = (
      `${origenCoords.value[1]},${origenCoords.value[0]}`
    )

    const destino = (
      `${destinoCoords.value[1]},${destinoCoords.value[0]}`
    )

    const url = (
      'https://router.project-osrm.org/route/v1/driving/'
      + `${origen};${destino}`
    )

    const respuesta = await axios.get(url, {
      params: {
        overview: 'full',
        geometries: 'geojson'
      }
    })

    const ruta = respuesta.data?.routes?.[0]

    if (!ruta) {
      throw new Error('No se encontró una ruta.')
    }

    distanciaKm.value = Number.parseFloat(
      (ruta.distance / 1000).toFixed(2)
    )

    calcularTarifa()

    if (lineaRuta) {
      mapa.removeLayer(lineaRuta)
    }

    lineaRuta = L.geoJSON(
      ruta.geometry,
      {
        style: {
          color: '#1976d2',
          weight: 6,
          opacity: 0.85
        }
      }
    ).addTo(mapa)

    mapa.fitBounds(
      lineaRuta.getBounds(),
      {
        padding: [35, 35]
      }
    )
  } catch (error) {
    console.error('Error calculando ruta:', error)

    distanciaKm.value = 0

    $q.notify({
      type: 'warning',
      message: 'No se pudo calcular la ruta. Vuelve a marcar los puntos.'
    })
  }
}

function limpiarMapa() {
  seleccionandoDestinoMapa.value = false
  eliminarMarcador(marcadorOrigen)
  eliminarMarcador(marcadorDestino)

  if (mapa && lineaRuta) {
    mapa.removeLayer(lineaRuta)
  }

  marcadorOrigen = null
  marcadorDestino = null
  lineaRuta = null

  origenCoords.value = null
  destinoCoords.value = null
  distanciaKm.value = 0

  form.origen = ''
  form.destino = ''
  form.precio = 0
  form.observacion_pasajero = ''
  busquedaDestino.value = ''
  resultadosDestino.value = []
  busquedaDestinoRealizada.value = false

  mapa?.setView(
    [LAT_TRINIDAD, LNG_TRINIDAD],
    14
  )
}

async function usarUbicacionActual() {
  if (obteniendoUbicacion.value) return
  obteniendoUbicacion.value = true

  try {
    let posicion

    const gpsNativo =
      window.__MOTRIX_NATIVE_GEOLOCATION__

    if (gpsNativo) {
      let permisos =
        await gpsNativo.checkPermissions()

      if (
        permisos.location !== 'granted'
        && permisos.coarseLocation !== 'granted'
      ) {
        permisos =
          await gpsNativo.requestPermissions({
            permissions: [
              'location',
              'coarseLocation'
            ]
          })
      }

      if (
        permisos.location !== 'granted'
        && permisos.coarseLocation !== 'granted'
      ) {
        throw new Error(
          'Permiso de ubicación denegado'
        )
      }

      try {
        posicion =
          await gpsNativo.getCurrentPosition({
            enableHighAccuracy: true,
            timeout: 30000,
            maximumAge: 10000
          })
      } catch (primerError) {
        console.warn(
          'Primer intento GPS:',
          primerError
        )

        posicion =
          await gpsNativo.getCurrentPosition({
            enableHighAccuracy: false,
            timeout: 20000,
            maximumAge: 60000
          })
      }
    } else {
      if (!navigator.geolocation) {
        throw new Error(
          'Geolocalización no disponible'
        )
      }

      posicion = await new Promise(
        (resolve, reject) => {
          navigator.geolocation.getCurrentPosition(
            resolve,
            reject,
            {
              enableHighAccuracy: true,
              timeout: 20000,
              maximumAge: 30000
            }
          )
        }
      )
    }

    const lat =
      Number(posicion?.coords?.latitude)

    const lng =
      Number(posicion?.coords?.longitude)

    if (
      !Number.isFinite(lat)
      || !Number.isFinite(lng)
    ) {
      throw new Error(
        'GPS sin coordenadas válidas'
      )
    }



    await colocarOrigen(
      lat,
      lng
    )

    mapa?.setView(
      [lat, lng],
      16
    )
  } catch (error) {
    console.error(
      'Error de GPS:',
      error
    )

    $q.notify({
      type: 'negative',
      timeout: 6000,
      message:
        'No se pudo obtener tu ubicación. Verifica que la ubicación del teléfono esté activada.',
      caption: String(
        error?.code
        || error?.message
        || ''
      )
    })
  } finally {
    obteniendoUbicacion.value = false
  }
}

function normalizarEstadoSolicitud(solicitud) {
  return String(solicitud?.estado || '')
    .trim()
    .toLowerCase()
}

function obtenerPasajeroIdSolicitud(solicitud) {
  return Number(
    solicitud?.id_pasajero
    ?? solicitud?.pasajero_id
    ?? 0
  )
}

function obtenerDetalleConductorSolicitud(solicitud) {
  const mototaxista = solicitud?.mototaxista || {}
  const persona = mototaxista?.persona || {}
  const nombre = (
    nombreCompletoPersona(persona)
    || mototaxista?.nombre
    || ''
  )

  const motos = Array.isArray(mototaxista?.motocicletas)
    ? mototaxista.motocicletas
    : []
  const moto = motos[0] || null

  return {
    nombre,
    sindicato: String(
      mototaxista?.sindicato?.nombre || ''
    ).trim(),
    chaleco: String(
      mototaxista?.nro_chaleco || ''
    ).trim(),
    foto: fotoPersonaUrl(persona),
    iniciales: inicialesNombre(nombre),
    motocicleta: [moto?.modelo, moto?.color]
      .map(valor => String(valor || '').trim())
      .filter(Boolean)
      .join(' · '),
    placa: String(moto?.placa || '').trim(),
    promedio: Number(mototaxista?.promedio_calificacion || 0),
    totalCalificaciones: Number(mototaxista?.total_calificaciones || 0)
  }
}

function firmaEstadoSolicitud(solicitud) {
  return [
    Number(solicitud?.id || 0),
    normalizarEstadoSolicitud(solicitud),
    Number(solicitud?.mototaxista_id || 0)
  ].join('|')
}

function registrarFirmaSolicitud(solicitud) {
  const firma = firmaEstadoSolicitud(solicitud)

  if (!firma.startsWith('0|')) {
    firmasNotificadas.add(firma)
  }
}

async function prepararAudioNotificaciones() {
  try {
    const AudioContexto = (
      window.AudioContext
      || window.webkitAudioContext
    )

    if (!AudioContexto) {
      return false
    }

    if (!audioContexto) {
      audioContexto = new AudioContexto()
    }

    if (audioContexto.state === 'suspended') {
      await audioContexto.resume()
    }

    return audioContexto.state === 'running'
  } catch (error) {
    console.warn(
      'No se pudo habilitar el audio del pasajero:',
      error
    )

    return false
  }
}

async function reproducirSonidoEstado(estado) {
  const audioDisponible = await prepararAudioNotificaciones()

  if (!audioDisponible || !audioContexto) {
    return
  }

  const tonosPorEstado = {
    'buscando conductor': [659, 784],
    aceptado: [659, 784, 988],
    'llegó': [880, 1046, 1318],
    'en curso': [523, 659, 784],
    finalizado: [784, 988, 1175],
    cancelado: [392, 330],
    expirado: [392, 330]
  }

  const tonos = tonosPorEstado[estado] || [659, 784]

  try {
    const inicio = audioContexto.currentTime

    tonos.forEach((frecuencia, indice) => {
      const oscilador = audioContexto.createOscillator()
      const ganancia = audioContexto.createGain()
      const empieza = inicio + (indice * 0.22)
      const termina = empieza + 0.16

      oscilador.type = estado === 'cancelado'
        || estado === 'expirado'
        ? 'triangle'
        : 'sine'

      oscilador.frequency.setValueAtTime(
        frecuencia,
        empieza
      )

      ganancia.gain.setValueAtTime(
        0.0001,
        empieza
      )

      ganancia.gain.exponentialRampToValueAtTime(
        0.28,
        empieza + 0.025
      )

      ganancia.gain.exponentialRampToValueAtTime(
        0.0001,
        termina
      )

      oscilador.connect(ganancia)
      ganancia.connect(audioContexto.destination)
      oscilador.start(empieza)
      oscilador.stop(termina)
    })

    if (
      typeof navigator.vibrate === 'function'
      && ['llegó', 'finalizado'].includes(estado)
    ) {
      navigator.vibrate([300, 120, 300])
    }
  } catch (error) {
    console.warn(
      'No se pudo reproducir el sonido del viaje:',
      error
    )
  }
}

function construirNotificacionEstado(
  solicitud,
  tipo = 'estado_actualizado'
) {
  const estado = normalizarEstadoSolicitud(solicitud)
  const detalleConductor = obtenerDetalleConductorSolicitud(solicitud)
  const conductor = detalleConductor.nombre
  const solicitudId = Number(solicitud?.id || 0)
  const datosConductorNotificacion = {
    conductor,
    sindicato: detalleConductor.sindicato,
    chaleco: detalleConductor.chaleco,
    foto: detalleConductor.foto,
    iniciales: detalleConductor.iniciales
  }

  if (
    estado === 'buscando conductor'
    || estado === 'pendiente'
  ) {
    if (solicitud?.mototaxista_id) {
      return {
        solicitudId,
        titulo: tipo === 'conductor_reasignado'
          ? 'Nuevo conductor asignado'
          : 'Conductor asignado',
        mensaje: conductor
          ? `${conductor} recibió tu solicitud y debe confirmarla.`
          : 'Un mototaxista recibió tu solicitud y debe confirmarla.',
        ...datosConductorNotificacion,
        icono: 'person_search',
        color: 'orange-8',
        destacada: true
      }
    }

    return {
      solicitudId,
      titulo: tipo === 'conductor_rechazo'
        ? 'Buscando otro conductor'
        : 'Buscando conductor cercano',
      mensaje: tipo === 'conductor_rechazo'
        ? 'El conductor anterior no pudo atenderte. MOTRIX continúa buscando otro mototaxista.'
        : 'Tu solicitud fue enviada. Estamos buscando al conductor disponible más cercano.',
      conductor: '',
      sindicato: '',
      chaleco: '',
      foto: '',
      iniciales: '',
      motocicleta: '',
      placa: '',
      promedio: 0,
      totalCalificaciones: 0,
      icono: 'travel_explore',
      color: 'orange-8',
      destacada: false
    }
  }

  if (estado === 'oferta enviada') {
    return {
      solicitudId,
      titulo: 'Tarifa propuesta',
      mensaje: `El mototaxista propuso ${formatearPrecio(solicitud?.precio)}. Revisa la oferta y confirma si estás de acuerdo.`,
      icono: 'request_quote',
      color: 'positive'
    }
  }

  if (estado === 'aceptado') {
    return {
      solicitudId,
      titulo: 'Conductor en camino',
      mensaje: conductor
        ? `${conductor} aceptó el viaje y se dirige a recogerte.`
        : 'El mototaxista aceptó el viaje y se dirige a recogerte.',
      ...datosConductorNotificacion,
      icono: 'two_wheeler',
      color: 'primary',
      destacada: true
    }
  }

  if (estado === 'llegó') {
    return {
      solicitudId,
      titulo: 'Tu mototaxi llegó',
      mensaje: conductor
        ? `${conductor} ya está en el punto de recogida.`
        : 'El mototaxista ya está en el punto de recogida.',
      ...datosConductorNotificacion,
      icono: 'person_pin_circle',
      color: 'positive',
      destacada: true
    }
  }

  if (estado === 'en curso') {
    return {
      solicitudId,
      titulo: 'Viaje iniciado',
      mensaje: 'Tu viaje está en curso. Puedes seguir el recorrido desde el mapa.',
      ...datosConductorNotificacion,
      icono: 'navigation',
      color: 'indigo-9',
      destacada: true
    }
  }

  if (estado === 'finalizado') {
    return {
      solicitudId,
      titulo: 'Viaje finalizado',
      mensaje: 'El viaje terminó correctamente. Revisa el resumen y califica la atención.',
      ...datosConductorNotificacion,
      icono: 'check_circle',
      color: 'positive',
      destacada: true
    }
  }

  if (estado === 'cancelado') {
    return {
      solicitudId,
      titulo: 'Viaje cancelado',
      mensaje: solicitud?.motivo_cancelacion
        || 'El viaje fue cancelado.',
      ...datosConductorNotificacion,
      icono: 'cancel',
      color: 'negative',
      destacada: true
    }
  }

  if (estado === 'expirado') {
    return {
      solicitudId,
      titulo: 'Solicitud expirada',
      mensaje: 'No se confirmó un conductor dentro del tiempo disponible. Puedes realizar una nueva solicitud.',
      conductor: '',
      sindicato: '',
      chaleco: '',
      foto: '',
      iniciales: '',
      icono: 'timer_off',
      color: 'negative',
      destacada: true
    }
  }

  return null
}

async function mostrarNotificacionEstado(
  solicitud,
  tipo = 'estado_actualizado'
) {
  if (!solicitud?.id) {
    return
  }

  const firma = firmaEstadoSolicitud(solicitud)

  if (firmasNotificadas.has(firma)) {
    return
  }

  firmasNotificadas.add(firma)

  if (!notificacionesHabilitadas) {
    return
  }

  const notificacion = construirNotificacionEstado(
    solicitud,
    tipo
  )

  if (!notificacion) {
    return
  }

  notificacionFotoError.value = false
  notificacionActual.value = notificacion

  if (notificacion.destacada) {
    // Para estados importantes usamos el modal enriquecido.
    // Evita mostrar a la vez un toast con la misma información.
    dialogNotificacion.value = true
  } else {
    $q.notify({
      color: notificacion.color,
      textColor: 'white',
      icon: notificacion.icono,
      message: notificacion.titulo,
      caption: notificacion.mensaje,
      position: 'top',
      timeout: 7000
    })
  }

  await reproducirSonidoEstado(
    normalizarEstadoSolicitud(solicitud)
  )
}

async function aplicarSolicitudTiempoReal(
  solicitud,
  tipo = 'estado_actualizado',
  notificar = true
) {
  if (
    !solicitud?.id
    || obtenerPasajeroIdSolicitud(solicitud) !== PASAJERO_ID
  ) {
    return
  }

  const estado = normalizarEstadoSolicitud(solicitud)
  ultimaSincronizacionViaje = Date.now()

  if (estado === 'finalizado') {
    viajeActivo.value = null
    viajeFinalizado.value = solicitud
    destruirMapaSeguimiento()
  } else if (
    estado === 'cancelado'
    || estado === 'expirado'
  ) {
    viajeActivo.value = null
    viajeFinalizado.value = null
    destruirMapaSeguimiento()

    await nextTick()
    inicializarMapa()
  } else {
    viajeActivo.value = solicitud
    viajeFinalizado.value = null

    await nextTick()
    await actualizarMapaSeguimiento()
  }

  if (notificar) {
    await mostrarNotificacionEstado(
      solicitud,
      tipo
    )
  } else {
    registrarFirmaSolicitud(solicitud)
  }
}

async function procesarEventoSolicitud(
  solicitud,
  tipo = 'estado_actualizado'
) {
  if (
    !solicitud?.id
    || obtenerPasajeroIdSolicitud(solicitud) !== PASAJERO_ID
  ) {
    return
  }

  /*
   * Los eventos de Echo se usan solo como señal de actualización.
   * La solicitud vigente siempre se vuelve a consultar al backend para
   * evitar que un evento atrasado reemplace un viaje ya aceptado por
   * otro conductor.
   */
  const notificar = tipo !== 'cancelado_por_pasajero'

  await cargarViajeActivo(true, notificar, tipo)
}


function obtenerEndpointAutorizacionRealtime() {
  const baseConfigurada = String(
    api?.defaults?.baseURL || ''
  ).trim().replace(/\/+$/, '')

  if (/^https?:\/\//i.test(baseConfigurada)) {
    return `${baseConfigurada}/broadcasting/auth`
  }

  return BROADCAST_AUTH_URL
}

function obtenerCabecerasAutorizacionRealtime() {
  const token = localStorage.getItem('motrix_token') || ''

  return {
    Accept: 'application/json',
    ...(token
      ? { Authorization: `Bearer ${token}` }
      : {})
  }
}

function normalizarIncidenciaActiva() {
  incidenciaActiva.value = incidenciasViaje.value.find((item) => {
    return ['Reportado', 'Recibido', 'En atención'].includes(
      String(item?.estado || '')
    )
  }) || null
}

function agregarOActualizarIncidencia(incidencia) {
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

async function cargarIncidenciasViaje(silencioso = false) {
  if (!viajeActivo.value?.id) {
    incidenciasViaje.value = []
    incidenciaActiva.value = null
    return
  }

  try {
    const respuesta = await api.get(
      `/pasajero/solicitudes/${viajeActivo.value.id}/incidencias`,
      { params: { _t: Date.now() } }
    )

    incidenciasViaje.value = Array.isArray(respuesta.data?.incidencias)
      ? respuesta.data.incidencias
      : []

    incidenciaActiva.value = respuesta.data?.incidencia_activa || null
  } catch (error) {
    if (!silencioso) {
      $q.notify({
        type: 'negative',
        message: extraerMensajeError(error)
      })
    }
  }
}

async function obtenerUbicacionSos() {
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

        const latitudOrigen = Number(viajeActivo.value?.latitud_origen)
        const longitudOrigen = Number(viajeActivo.value?.longitud_origen)

        if (
          Number.isFinite(latitudOrigen)
          && Number.isFinite(longitudOrigen)
        ) {
          sosUbicacion.value = {
            latitud: latitudOrigen,
            longitud: longitudOrigen,
            precision_metros: null
          }
          sosEstadoGps.value = 'Se utilizará el punto de origen del viaje como referencia.'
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

async function abrirDialogoSos() {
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

async function enviarAlertaSos() {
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

    const respuesta = await api.post(
      `/pasajero/solicitudes/${viajeActivo.value.id}/incidencias`,
      payload
    )

    agregarOActualizarIncidencia(respuesta.data?.incidencia)
    dialogSos.value = false

    $q.notify({
      color: 'negative',
      textColor: 'white',
      icon: 'sos',
      message: respuesta.data?.mensaje || 'La alerta fue enviada a la central MOTRIX.',
      caption: respuesta.data?.advertencia,
      position: 'top',
      timeout: 10000
    })
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: extraerMensajeError(error)
    })
  } finally {
    sosEnviando.value = false
  }
}

async function procesarIncidenciaTiempoReal(data, actualizada = false) {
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

function salirCanalIncidencias() {
  if (!echoInstance || !canalIncidenciasSolicitudId) return

  echoInstance.leave(`viajes.incidencias.${canalIncidenciasSolicitudId}`)
  canalIncidenciasSolicitudId = null
}

async function sincronizarCanalIncidencias() {
  const solicitudId = Number(viajeActivo.value?.id || 0)

  if (!solicitudId) {
    salirCanalIncidencias()
    incidenciasViaje.value = []
    incidenciaActiva.value = null
    return
  }
  if (!REVERB_HABILITADO || !echoInstance) {
    // Continuar recibiendo las novedades SOS mediante REST.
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

function inicializarWebsocketPasajero() {
  if (!REVERB_HABILITADO || echoInstance) {
    return
  }

  try {
    echoInstance = new Echo({
      ...echoOptions(),
      authEndpoint: obtenerEndpointAutorizacionRealtime(),
      auth: {
        headers: obtenerCabecerasAutorizacionRealtime()
      }
    })

    const conexion = echoInstance
      .connector
      ?.pusher
      ?.connection

    conexion?.bind('connected', () => {
      websocketConectado.value = true
      cargarViajeActivo(true).catch(() => {})
    })

    conexion?.bind('disconnected', () => {
      websocketConectado.value = false
    })

    conexion?.bind('error', (error) => {
      console.error(
        'Error de conexión del pasajero con Reverb:',
        error
      )

      websocketConectado.value = false
    })

    echoInstance
      .private(`pasajero.${PASAJERO_ID}.solicitudes`)
      .listen('.LlamadaEntrante', (data) => {
        const idRecibido = Number(data?.viaje_id)
        const idActual = Number(viajeActivo.value?.id)

        if (!idRecibido || idRecibido !== idActual) return

        if (!['Aceptado', 'Llegó', 'En Curso'].includes(
          viajeActivo.value?.estado
        )) return

        $q.dialog({
          title: 'Llamada entrante MOTRIX',
          message: 'Tu mototaxista quiere comunicarse contigo. Esta es una prueba de notificacion.',
          ok: { label: 'Entendido', color: 'primary' },
          persistent: false
        })
      })
      .listen('.SolicitudCreada', (data) => {
        procesarEventoSolicitud(
          data?.solicitud,
          'solicitud_creada'
        ).catch((error) => {
          console.error(
            'Error procesando la solicitud creada:',
            error
          )
        })
      })
      .listen('.SolicitudActualizada', (data) => {
        procesarEventoSolicitud(
          data?.solicitud,
          data?.tipo || 'estado_actualizado'
        ).catch((error) => {
          console.error(
            'Error procesando el estado del viaje:',
            error
          )
        })
      })
  } catch (error) {
    console.error(
      'Error inicializando Laravel Echo para pasajero:',
      error
    )

    websocketConectado.value = false
  }
}

function desconectarWebsocketPasajero() {
  if (!echoInstance) {
    return
  }

  salirCanalIncidencias()
  echoInstance.leave(`pasajero.${PASAJERO_ID}.solicitudes`)
  echoInstance.disconnect()
  echoInstance = null
  websocketConectado.value = false
}

function claveViajeOmitido(id) {
  return `motrix_calificacion_omitida_${id}`
}

async function cargarViajeFinalizado() {
  try {
    const respuesta = await api.get(
      '/pasajero/ultimo-viaje-finalizado'
    )

    const solicitud = respuesta.data?.solicitud || null

    if (
      solicitud
      && localStorage.getItem(
        claveViajeOmitido(solicitud.id)
      ) === '1'
    ) {
      viajeFinalizado.value = null
      return
    }

    viajeFinalizado.value = solicitud

    if (solicitud) {
      await mostrarNotificacionEstado(
        solicitud,
        'consulta'
      )

      calificacion.value = 0
      comentarioCalificacion.value = ''
    }
  } catch (error) {
    console.error(
      'Error consultando viaje finalizado:',
      error
    )

    viajeFinalizado.value = null
  }
}

async function enviarCalificacion() {
  if (
    !viajeFinalizado.value?.id
    || calificacion.value < 1
  ) {
    return
  }

  enviandoCalificacion.value = true

  try {
    const respuesta = await api.post(
      `/pasajero/solicitudes/${
        viajeFinalizado.value.id
      }/calificar`,
      {
        calificacion: Number(calificacion.value),
        comentario_calificacion:
          comentarioCalificacion.value.trim() || null
      }
    )

    const promedio = Number.parseFloat(
      respuesta.data?.promedio_mototaxista
    )

    localStorage.removeItem(
      claveViajeOmitido(viajeFinalizado.value.id)
    )

    viajeFinalizado.value = null
    calificacion.value = 0
    comentarioCalificacion.value = ''

    $q.notify({
      type: 'positive',
      icon: 'star',
      message: Number.isFinite(promedio)
        ? `Calificación registrada. Promedio del conductor: ${
          promedio.toFixed(2)
        }/5.`
        : 'Calificación registrada correctamente.'
    })

    await nextTick()
    inicializarMapa()
  } catch (error) {
    console.error(
      'Error enviando calificación:',
      error
    )

    $q.notify({
      type: 'negative',
      message: extraerMensajeError(error)
    })
  } finally {
    enviandoCalificacion.value = false
  }
}

async function omitirCalificacion() {
  if (!viajeFinalizado.value?.id) {
    return
  }

  localStorage.setItem(
    claveViajeOmitido(viajeFinalizado.value.id),
    '1'
  )

  viajeFinalizado.value = null
  calificacion.value = 0
  comentarioCalificacion.value = ''

  await nextTick()
  inicializarMapa()
}

async function cargarViajeActivo(
  silencioso = false,
  notificar = true,
  tipoNotificacion = 'consulta'
) {
  if (!validarSesion() || cargaViajeEnCurso) {
    return
  }

  cargaViajeEnCurso = true
  cargandoViaje.value = !silencioso
  const solicitudAnterior = viajeActivo.value

  try {
    // Evitar respuestas de seguimiento cacheadas: la posicion del
    // conductor cambia durante todo el trayecto.
    const respuesta = await api.get(
      '/pasajero/viaje-activo',
      { params: { _t: Date.now() } }
    )

    const solicitudActual = (
      respuesta.data?.solicitud || null
    )

    viajeActivo.value = solicitudActual

    if (solicitudActual) {
      viajeFinalizado.value = null

      if (notificar) {
        await mostrarNotificacionEstado(
          solicitudActual,
          tipoNotificacion
        )
      } else {
        registrarFirmaSolicitud(solicitudActual)
      }

      await nextTick()
      await actualizarMapaSeguimiento()
    } else {
      destruirMapaSeguimiento()

      if (solicitudAnterior?.id) {
        try {
          const respuestaEstado = await api.get(
            `/pasajero/solicitudes/${solicitudAnterior.id}`
          )

          const solicitudCerrada = respuestaEstado.data

          if (
            ['cancelado', 'expirado', 'finalizado']
              .includes(
                normalizarEstadoSolicitud(
                  solicitudCerrada
                )
              )
          ) {
            await aplicarSolicitudTiempoReal(
              solicitudCerrada,
              tipoNotificacion,
              notificar
            )
          }
        } catch (errorEstado) {
          console.warn(
            'No se pudo consultar el estado final del viaje:',
            errorEstado
          )
        }
      }

      if (!viajeFinalizado.value) {
        await cargarViajeFinalizado()
      }

      if (!viajeFinalizado.value) {
        await nextTick()
        inicializarMapa()
      }
    }
  } catch (error) {
    console.error('Error consultando viaje activo:', error)

    if (!silencioso && error?.response?.status !== 401) {
      $q.notify({
        type: 'negative',
        message: extraerMensajeError(error)
      })
    }
  } finally {
    ultimaSincronizacionViaje = Date.now()
    cargaViajeEnCurso = false
    cargandoViaje.value = false
  }
}


async function enviarSolicitud() {
  if (!rutaCompleta.value) {
    $q.notify({
      type: 'negative',
      message: 'Selecciona el origen y un destino válido antes de solicitar.'
    })

    return
  }

  enviando.value = true

  const payload = {
    origen: form.origen.trim(),
    latitud_origen: origenCoords.value[0],
    longitud_origen: origenCoords.value[1],

    destino: form.destino.trim(),
    latitud_destino: destinoCoords.value[0],
    longitud_destino: destinoCoords.value[1],

    fecha: form.fecha,
    distancia_km: Number.parseFloat(distanciaKm.value),
    metodo_pago: form.metodo_pago,
    observacion_pasajero:
      form.observacion_pasajero.trim() || null
  }

  try {
    const respuesta = await api.post(
      '/pasajero/solicitudes',
      payload
    )

    viajeActivo.value = respuesta.data?.solicitud || null
    viajeFinalizado.value = null
    destruirMapaSeguimiento()

    if (viajeActivo.value) {
      await mostrarNotificacionEstado(
        viajeActivo.value,
        'solicitud_creada'
      )
    }

    $q.notify({
      type: 'positive',
      message: (
        respuesta.data?.mensaje
        || 'Solicitud creada correctamente.'
      )
    })

    if (mapa) {
      mapa.remove()
      mapa = null
    }
  } catch (error) {
    console.error('Error creando solicitud:', error)

    if (
      error?.response?.status === 409
      && error?.response?.data?.solicitud
    ) {
      viajeActivo.value = error.response.data.solicitud
    }

    $q.notify({
      type: 'negative',
      message: extraerMensajeError(error)
    })
  } finally {
    enviando.value = false
  }
}

async function aceptarOferta() {
  if (!viajeActivo.value?.id || !hayOfertaPendiente.value) return

  aceptandoOferta.value = true

  try {
    const respuesta = await api.post(
      `/pasajero/solicitudes/${viajeActivo.value.id}/oferta/aceptar`,
      {}
    )

    viajeActivo.value = respuesta.data?.solicitud || viajeActivo.value

    $q.notify({
      type: 'positive',
      icon: 'check_circle',
      message: respuesta.data?.mensaje || 'Tarifa aceptada. Tu mototaxista va en camino.',
      position: 'top'
    })
  } catch (error) {
    console.error('Error aceptando oferta:', error)
    $q.notify({
      type: 'negative',
      message: extraerMensajeError(error)
    })
  } finally {
    aceptandoOferta.value = false
  }
}

async function rechazarOferta() {
  if (!viajeActivo.value?.id || !hayOfertaPendiente.value) return

  rechazandoOferta.value = true

  try {
    const respuesta = await api.post(
      `/pasajero/solicitudes/${viajeActivo.value.id}/oferta/rechazar`,
      {}
    )

    viajeActivo.value = respuesta.data?.solicitud || viajeActivo.value

    $q.notify({
      type: respuesta.data?.reasignado ? 'info' : 'warning',
      message: respuesta.data?.mensaje || 'Oferta rechazada. Buscando otro mototaxista.',
      position: 'top'
    })

    await cargarViajeActivo(true)
  } catch (error) {
    console.error('Error rechazando oferta:', error)
    $q.notify({
      type: 'negative',
      message: extraerMensajeError(error)
    })
  } finally {
    rechazandoOferta.value = false
  }
}

function confirmarCancelacion() {
  $q.dialog({
    title: 'Cancelar solicitud',
    message: '¿Confirmas que deseas cancelar esta solicitud?',
    prompt: {
      model: '',
      type: 'text',
      label: 'Motivo de cancelación (opcional)'
    },
    cancel: {
      label: 'Volver',
      flat: true
    },
    ok: {
      label: 'Cancelar solicitud',
      color: 'negative'
    },
    persistent: true
  }).onOk(async (motivo) => {
    await cancelarSolicitud(motivo)
  })
}

async function cancelarSolicitud(motivo) {
  if (!viajeActivo.value?.id) {
    return
  }

  cancelando.value = true

  try {
    const respuesta = await api.post(
      `/pasajero/solicitudes/${viajeActivo.value.id}/cancelar`,
      {
        motivo_cancelacion: motivo || 'Cancelado por el pasajero'
      }
    )

    viajeActivo.value = null
    destruirMapaSeguimiento()

    $q.notify({
      type: 'positive',
      message: (
        respuesta.data?.mensaje
        || 'Solicitud cancelada correctamente.'
      )
    })

    await nextTick()
    inicializarMapa()
  } catch (error) {
    console.error('Error cancelando solicitud:', error)

    $q.notify({
      type: 'negative',
      message: extraerMensajeError(error)
    })
  } finally {
    cancelando.value = false
  }
}

async function compartirViaje() {
  if (!viajeActivo.value?.id || compartiendoViaje.value) return

  compartiendoViaje.value = true

  try {
    const respuesta = await api.post(
      `/pasajero/solicitudes/${viajeActivo.value.id}/compartir`
    )

    const url = String(respuesta.data?.url || '').trim()
    if (!url) {
      throw new Error('El servidor no devolvió el enlace de seguimiento.')
    }

    if (navigator.share) {
      try {
        await navigator.share({
          title: 'Seguimiento de viaje MOTRIX',
          text: 'Puedes seguir temporalmente mi viaje MOTRIX desde este enlace:',
          url
        })
        return
      } catch (error) {
        if (error?.name === 'AbortError') return
      }
    }

    let enlaceCopiado = false
    try {
      if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(url)
        enlaceCopiado = true
      }
    } catch (error) {
      // Algunos WebView bloquean el portapapeles, pero el enlace sigue disponible.
      console.warn('No se pudo copiar el enlace de seguimiento:', error)
    }

    $q.dialog({
      title: 'Compartir seguimiento',
      message: `Enlace temporal de tu viaje (mantén pulsado para copiar): ${url}`,
      ok: { label: 'Entendido', color: 'green-8' }
    })

    $q.notify({
      type: 'positive',
      icon: 'link',
      message: enlaceCopiado
        ? 'Enlace de seguimiento creado y copiado.'
        : 'Enlace de seguimiento creado. Puedes copiarlo desde la ventana.'
    })
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: extraerMensajeError(error)
    })
  } finally {
    compartiendoViaje.value = false
  }
}

function volver() {
  router.push('/pasajero')
}


watch(() => viajeActivo.value?.id || null, (nuevoId, anteriorId) => {
  if (nuevoId !== anteriorId) mostrarDetallesPasajero.value = false
  if (nuevoId) {
    // Debe existir un único Google Maps nativo en el flujo activo.
    // El mapa de buscar/solicitar permanece oculto con v-show,
    // pero su capa Android seguiría visible si no se destruye.
    destruirMapaSolicitud()
  }
}, { flush: 'sync' })

watch(mostrarMapaPasajero, async () => {
  destruirMapaSeguimiento()
  await nextTick()
  if (puedeMostrarSeguimiento.value) await actualizarMapaSeguimiento()
})

watch(
  () => [
    viajeActivo.value?.id || null,
    viajeActivo.value?.mototaxista_id || null
  ],
  async () => {
    await sincronizarCanalIncidencias()

    if (!viajeActivo.value?.id) {
      dialogSos.value = false
    }
  }
)

// En pantallas pequenas, mostrar al menos los primeros resultados
// cuando el teclado o el panel compacto reduzcan el espacio disponible.
watch(resultadosDestino, async (resultados) => {
  if (!resultados.length || typeof document === 'undefined') return
  await nextTick()
  const panel = document.querySelector(
    'body.motrix-map-request-screen .motrix-request-fields'
  )
  const lista = panel?.querySelector('.destino-resultados')
  if (!panel || !lista) return

  const limite = panel.getBoundingClientRect().bottom - 10
  const primeraFila = Math.min(
    lista.getBoundingClientRect().top + 100,
    lista.getBoundingClientRect().bottom
  )
  if (primeraFila > limite) {
    panel.scrollTop += primeraFila - limite
  }
})

watch(mostrarMapaPasajero, (activo) => {
  document.body.classList.toggle('motrix-passenger-trip-screen', activo)
}, { immediate: true, flush: 'sync' })

watch(
  [cargandoInicial, viajeActivo, viajeFinalizado],
  () => {
    if (typeof document === 'undefined') return
    const enSolicitud = !cargandoInicial.value && !viajeActivo.value && !viajeFinalizado.value
    const esMovil = window.__MOTRIX_NATIVE_APP__ || window.innerWidth <= 900
    document.body.classList.toggle('motrix-map-request-screen', Boolean(enSolicitud && esMovil))
  },
  { immediate: true }
)

onMounted(async () => {
  if (!validarSesion()) {
    return
  }

  window.addEventListener(
    'pointerdown',
    prepararAudioNotificaciones,
    { once: true }
  )

  inicializarWebsocketPasajero()

  await cargarViajeActivo()
  await sincronizarCanalIncidencias()

  if (viajeActivo.value) {
    registrarFirmaSolicitud(viajeActivo.value)
  }

  if (viajeFinalizado.value) {
    registrarFirmaSolicitud(viajeFinalizado.value)
  }

  notificacionesHabilitadas = true
  cargandoInicial.value = false

  if (!viajeActivo.value && !viajeFinalizado.value) {
    await nextTick()
    inicializarMapa()
  }

  intervaloActualizacion = window.setInterval(() => {
    relojSeguimiento.value = Date.now()
    const espera = viajeActivo.value?.id ? 2000 : 10000

    if (
      Date.now() - ultimaSincronizacionViaje >= espera
    ) {
      cargarViajeActivo(true).catch(() => {})
    }
  }, 1000)

  intervaloIncidencias = window.setInterval(() => {
    if (viajeActivo.value?.id) {
      cargarIncidenciasViaje(true).catch(() => {})
    }
  }, 15000)
})

onBeforeUnmount(() => {
  document.body.classList.remove('motrix-passenger-trip-screen')
  document.body.classList.remove('motrix-map-request-screen')
  desconectarWebsocketPasajero()
  dialogNotificacion.value = false

  if (
    audioContexto
    && audioContexto.state !== 'closed'
  ) {
    audioContexto.close().catch(() => {})
  }

  audioContexto = null

  if (temporizadorBusquedaDestino) {
    window.clearTimeout(temporizadorBusquedaDestino)
    temporizadorBusquedaDestino = null
  }

  if (intervaloActualizacion) {
    window.clearInterval(intervaloActualizacion)
  }

  if (intervaloIncidencias) {
    window.clearInterval(intervaloIncidencias)
  }

  if (mapa) {
    mapa.remove()
    mapa = null
  }

  inicializandoMapa = false
  cargaViajeEnCurso = false
  destruirMapaSeguimiento()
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

.solicitud-card {
  border-radius: 16px;
  overflow: hidden;
}

.notificacion-viaje-card {
  width: min(92vw, 560px);
  border-radius: 20px;
  overflow: hidden;
}

.notificacion-vehiculo {
  display: flex;
  align-items: center;
  gap: 7px;
  padding: 8px 10px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.75);
}

.conductor-resumen-card {
  padding: 20px;
  background: linear-gradient(145deg, #ffffff 0%, #f4fbf5 100%);
}

.conductor-avatar-destacado {
  border: 4px solid #ffffff;
  box-shadow: 0 8px 24px rgba(20, 83, 45, 0.18);
}

.vehiculo-conductor-box {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid #dcebdd;
  border-radius: 14px;
  background: #ffffff;
  text-align: left;
}

.destino-resultados {
  max-height: 280px;
  overflow-y: auto;
  border-radius: 14px;
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.10);
}

.destino-resultado {
  min-height: 66px;
}

.map-wrapper {
  position: relative;
  width: 100%;
  height: 500px;
  overflow: hidden;
  border: 1px solid #cccccc;
  border-radius: 14px;
  background: #eeeeee;
}

.mapa-viaje {
  width: 100%;
  height: 100%;
  z-index: 1;
}

.map-actions {
  position: absolute;
  top: 12px;
  right: 12px;
  z-index: 500;
}

.tarifa-card {
  border-left: 5px solid var(--q-positive);
  border-radius: 12px;
}

.route-item {
  display: grid;
  grid-template-columns: 28px minmax(0, 1fr);
  gap: 10px;
  align-items: start;
}

.route-connector {
  width: 2px;
  height: 30px;
  margin: 3px 0 3px 10px;
  background: #bdbdbd;
}

.leyenda {
  width: 13px;
  height: 13px;
  margin-right: 6px;
  border-radius: 50%;
}

.leyenda-origen {
  background: #21ba45;
}

.leyenda-destino {
  background: #c10015;
}

.leyenda-ruta {
  width: 24px;
  height: 4px;
  margin-right: 6px;
  border-radius: 3px;
  background: #1976d2;
}

:deep(.marcador-personalizado) {
  background: transparent;
  border: none;
}

:deep(.pin-mapa) {
  position: relative;
  width: 28px;
  height: 28px;
  transform: rotate(45deg);
  border: 3px solid white;
  border-radius: 50% 50% 50% 0;
  box-shadow: 0 2px 7px rgba(0, 0, 0, 0.35);
}

:deep(.pin-mapa span) {
  position: absolute;
  top: 7px;
  left: 7px;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: white;
}

:deep(.pin-origen) {
  background: #21ba45;
}

:deep(.pin-destino) {
  background: #c10015;
}

.resumen-final-card {
  border-left: 5px solid var(--q-positive);
  border-radius: 14px;
}

.calificacion-card {
  border-left: 5px solid #ffb300;
  border-radius: 14px;
}

.seguimiento-card {
  overflow: hidden;
  border-left: 5px solid var(--q-primary);
  border-radius: 14px;
}

.tracking-info-box {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 70px;
  padding: 12px;
  background: #f5f7fa;
  border-radius: 12px;
}

.seguimiento-map-wrapper {
  height: 440px;
}

.min-width-zero {
  min-width: 0;
}

.leyenda-conductor {
  background: #1976d2;
}

:deep(.marcador-seguimiento) {
  background: transparent;
  border: none;
}

:deep(.pin-conductor-seguimiento),
:deep(.pin-origen-seguimiento),
:deep(.pin-destino-seguimiento) {
  display: flex;
  align-items: center;
  justify-content: center;
  border: 3px solid white;
  border-radius: 50%;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.38);
}

:deep(.pin-conductor-seguimiento) {
  position: relative;
  width: 52px;
  height: 52px;
  color: white;
  background: #1976d2;
  transition: transform 0.2s ease;
}

:deep(.pin-conductor-seguimiento::after) {
  position: absolute;
  inset: -9px;
  content: '';
  border: 3px solid rgba(25, 118, 210, 0.35);
  border-radius: 50%;
  animation: pulso-gps-motrix 1.8s ease-out infinite;
  pointer-events: none;
}

@keyframes pulso-gps-motrix {
  0% {
    opacity: 0.85;
    transform: scale(0.75);
  }
  70%, 100% {
    opacity: 0;
    transform: scale(1.35);
  }
}

:deep(.pin-origen-seguimiento),
:deep(.pin-destino-seguimiento) {
  width: 38px;
  height: 38px;
  color: white;
}

:deep(.pin-origen-seguimiento) {
  background: #21ba45;
}

:deep(.pin-destino-seguimiento) {
  background: #c10015;
}

:deep(.pin-conductor-seguimiento .material-icons) {
  font-size: 31px;
}

:deep(.pin-origen-seguimiento .material-icons),
:deep(.pin-destino-seguimiento .material-icons) {
  font-size: 23px;
}

@media (max-width: 1023px) {
  .map-wrapper {
    height: 420px;
  }
}

@media (max-width: 599px) {
  .map-wrapper {
    height: 340px;
  }

  .seguimiento-map-wrapper {
    height: 360px;
  }

  .tracking-info-box {
    min-height: 64px;
    padding: 10px;
  }

  .solicitud-card {
    border-radius: 10px;
  }
}


.qr-pago-card {
  border-radius: 16px;
  background: #fafaff;
}

.qr-pago-image {
  display: block;
  width: min(100%, 320px);
  max-height: 360px;
  object-fit: contain;
  margin: 0 auto;
  border-radius: 14px;
  background: #fff;
  border: 1px solid #e3e7ef;
  padding: 10px;
}


/* Rediseño MOTRIX: mapa primero en móviles, sin alterar la lógica de viajes. */
.motrix-solicitud-card { border: 1px solid #e2ebe5; box-shadow: 0 10px 28px rgba(12,64,38,.07); }
.motrix-solicitud-header { background: #116738 !important; }
.motrix-request-fields :deep(.q-field__control) { border-radius: 14px; }
.motrix-request-fields .tarifa-card, .motrix-seguimiento-card { border-radius: 18px; }
.motrix-seguimiento-titulo, .motrix-seguimiento-subtitulo {
  line-height: 1.4;
  overflow-wrap: break-word;
  word-break: normal;
}
.motrix-seguimiento-cabecera > .col { min-width: 0; }
.motrix-seguimiento-estado { max-width: 100%; }
@media (max-width: 599px) {
  .motrix-solicitud-page { padding: 0 !important; background: #f3f7f4 !important; }
  .motrix-solicitud-card { border: 0; border-radius: 0 !important; box-shadow: none !important; overflow: visible !important; }
  .motrix-solicitud-header {
    position: relative; z-index: 3; padding: 10px 12px;
    background: #fff !important; color: #163d2a !important;
    border-bottom: 1px solid #e5eee8;
  }
  .motrix-solicitud-header :deep(.q-btn) { color: #126338 !important; }
  .motrix-solicitud-header :deep(.q-avatar) {
    width: 42px !important; height: 42px !important;
    background: #e7f6eb !important; color: #126338 !important;
  }
  .motrix-solicitud-header .text-h5 { font-size: 18px; line-height: 1.25; }
  .motrix-solicitud-header .text-caption { color: #657c6c !important; }
  .motrix-request-form-section { padding: 0 !important; }
  .motrix-request-intro { display: none; }
  .motrix-request-grid { display: flex; flex-direction: column-reverse; margin: 0 !important; }
  .motrix-request-grid > .col-12 { width: 100%; max-width: 100%; flex: 0 0 auto; }
  .motrix-request-map { padding: 0 !important; }
  .motrix-request-map .map-wrapper {
    height: clamp(290px, 51dvh, 510px); border: 0; border-radius: 0;
  }
  .motrix-request-map .row.items-center.justify-center {
    padding: 7px 12px 23px; margin: 0 !important;
    background: #f5f8f6; gap: 12px;
  }
  .motrix-request-fields {
    position: relative; z-index: 2; padding: 25px 16px 16px !important;
    margin-top: -19px; background: #fff; border-radius: 25px 25px 0 0;
    box-shadow: 0 -7px 20px rgba(18,54,34,.09);
  }
  .motrix-request-fields::before {
    position: absolute; top: 9px; left: calc(50% - 19px);
    width: 38px; height: 4px; border-radius: 5px;
    background: #d9e1dc; content: '';
  }
  .motrix-request-fields .q-gutter-y-md > * { margin-top: 13px; }
  .motrix-request-actions {
    position: sticky; bottom: 0; z-index: 5; display: flex;
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom)) !important;
    background: #fff !important; box-shadow: 0 -6px 22px rgba(14,50,31,.08);
  }
  .motrix-request-actions :deep(.q-btn) { min-height: 50px; border-radius: 14px; }
  .motrix-request-actions :deep(.q-btn:last-child) { flex: 1 1 auto; }
  .motrix-active-content { display: flex; flex-direction: column; padding: 12px !important; gap: 12px; }
  .motrix-active-grid { order: 2; margin-top: 0 !important; }
  .motrix-seguimiento-card {
    order: 1; margin-top: 0 !important; border-left: 0; border-top: 4px solid #16854a;
  }
  .motrix-seguimiento-cabecera { display: flex; flex-wrap: wrap; gap: 10px; padding: 14px !important; }
  .motrix-seguimiento-cabecera > .col { flex: 1 1 100%; width: 100%; min-width: 0; }
  .motrix-seguimiento-cabecera > .col-auto { flex: 0 0 auto; width: auto; max-width: 100%; }
  .motrix-seguimiento-titulo { font-size: 18px; line-height: 1.3; white-space: normal; }
  .motrix-seguimiento-subtitulo { font-size: 13px; white-space: normal; }
  .motrix-seguimiento-estado { height: auto; min-height: 30px; margin: 0; white-space: normal; }
  .motrix-seguimiento-estado :deep(.q-chip__content) { white-space: normal; line-height: 1.35; }
  .conductor-resumen-card { padding: 14px; }
  .conductor-resumen-card .ellipsis {
    white-space: normal !important; overflow: visible;
    overflow-wrap: break-word; line-height: 1.35;
  }
  .conductor-avatar-destacado { width: 64px !important; height: 64px !important; }
  .conductor-avatar-destacado :deep(.q-icon) { font-size: 32px !important; }
  .tracking-info-box { align-items: flex-start; min-width: 0; }
  .tracking-info-box > div { min-width: 0; overflow-wrap: break-word; }
  .seguimiento-map-wrapper { height: clamp(300px, 44dvh, 440px); }
}

/* MOTRIX 2026 · solicitud inmersiva, adaptada al flujo de tarifa negociada.
   La capa de mapa conserva el selector de origen/destino y el seguimiento. */
.motrix-mapa-cinta,
.motrix-mapa-gps { display: none; }

@media (max-width: 599px) {
  .motrix-solicitud-page {
    padding: 0 !important;
    overflow-x: hidden;
  }
  .motrix-solicitud-card {
    position: relative;
    width: 100%;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
  }
  .motrix-modo-solicitud .motrix-solicitud-header {
    position: absolute !important;
    top: 0;
    right: 0;
    left: 0;
    z-index: 850;
    padding: 10px 14px !important;
    border: 0 !important;
    background: transparent !important;
    pointer-events: none;
  }
  .motrix-modo-solicitud .motrix-solicitud-header .row {
    justify-content: space-between;
  }
  .motrix-modo-solicitud .motrix-solicitud-header .row > .col,
  .motrix-modo-solicitud .motrix-solicitud-header :deep(.q-avatar) {
    display: none !important;
  }
  .motrix-modo-solicitud .motrix-solicitud-header :deep(.q-btn) {
    width: 46px;
    height: 46px;
    margin: 0 !important;
    border-radius: 50% !important;
    background: #fff !important;
    color: #135e3a !important;
    box-shadow: 0 4px 16px rgba(17, 50, 33, .17);
    pointer-events: auto;
  }
  .motrix-request-form {
    position: relative;
    height: calc(100dvh - 135px);
    min-height: 520px;
    overflow: hidden;
    background: #e7f1eb;
  }
  .motrix-request-form-section {
    height: 100%;
    padding: 0 !important;
  }
  .motrix-request-grid {
    position: relative;
    display: block !important;
    width: 100%;
    height: 100%;
    margin: 0 !important;
  }
  .motrix-request-grid > .col-12 {
    flex: none !important;
    max-width: none !important;
  }
  .motrix-request-map {
    position: absolute;
    inset: 0;
    z-index: 1;
    width: 100% !important;
    padding: 0 !important;
  }
  .motrix-request-map .map-wrapper {
    width: 100%;
    height: 100% !important;
    border: 0;
    border-radius: 0;
  }
  .motrix-request-map > .row.items-center.justify-center {
    display: none !important;
  }
  .motrix-mapa-cinta {
    position: absolute;
    top: 19px;
    left: 50%;
    z-index: 800;
    display: flex;
    align-items: center;
    gap: 6px;
    max-width: calc(100% - 160px);
    padding: 10px 12px;
    transform: translateX(-50%);
    border-radius: 999px;
    background: #fff;
    box-shadow: 0 4px 16px rgba(17, 50, 33, .14);
    color: #263a2e;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
  }
  .motrix-mapa-punto {
    width: 8px;
    height: 8px;
    flex: 0 0 auto;
    border-radius: 50%;
    background: #1bb785;
  }
  .motrix-mapa-proveedor {
    display: none;
  }
  .motrix-mapa-gps {
    position: absolute;
    top: 74px;
    right: 13px;
    z-index: 800;
    display: inline-flex;
    box-shadow: 0 5px 18px rgba(17, 50, 33, .17);
  }
  .motrix-request-map .map-actions {
    top: 18px;
    right: 14px;
    z-index: 800;
  }
  .motrix-request-map .map-actions :deep(.q-btn) {
    width: 46px;
    height: 46px;
    border-radius: 50%;
    background: #fff !important;
    color: #135e3a !important;
    box-shadow: 0 4px 16px rgba(17, 50, 33, .17);
  }
  .motrix-request-fields {
    position: absolute !important;
    right: 12px;
    bottom: 73px;
    left: 12px;
    z-index: 600;
    width: auto !important;
    max-width: none !important;
    max-height: min(54dvh, 470px);
    margin: 0 !important;
    padding: 27px 16px 16px !important;
    overflow-y: auto;
    overscroll-behavior: contain;
    border: 1px solid #e3eae5;
    border-radius: 25px 25px 17px 17px !important;
    background: #fff;
    box-shadow: 0 9px 34px rgba(17, 50, 33, .18);
  }
  .motrix-request-fields::before {
    position: absolute;
    top: 10px;
    left: calc(50% - 22px);
    width: 44px;
    height: 5px;
    border-radius: 999px;
    background: #d5ddd7;
    content: '';
  }
  .motrix-request-fields .q-gutter-y-md > * {
    margin-top: 10px;
  }
  .motrix-request-fields :deep(.q-field__control) {
    min-height: 47px;
    border-radius: 13px !important;
  }
  .motrix-request-fields .tarifa-card {
    border-left: 0;
    background: #f5f9f6;
  }
  .motrix-request-fields .tarifa-card :deep(.q-card__section) {
    padding: 12px;
  }
  .motrix-request-fields .tarifa-card .text-subtitle1 {
    font-size: 14px;
    line-height: 1.3;
  }
  .motrix-request-actions {
    position: absolute !important;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 700;
    display: flex;
    align-items: center;
    height: 73px;
    padding: 10px 16px calc(10px + env(safe-area-inset-bottom)) !important;
    border-top: 1px solid #e5ece7;
    background: #fff !important;
    box-shadow: 0 -5px 18px rgba(17, 50, 33, .09);
  }
  .motrix-request-actions :deep(.q-btn:first-child) {
    display: none;
  }
  .motrix-request-actions :deep(.q-btn:last-child) {
    flex: 1 1 auto;
    min-height: 50px;
    border-radius: 14px !important;
    background: #116738 !important;
    font-weight: 750;
  }
  /* Estado activo: el nombre nunca ocupa una columna de una palabra. */
  .motrix-active-content {
    padding: 10px !important;
    gap: 10px;
  }
  .motrix-active-content :deep(.q-card) {
    max-width: 100%;
  }
  .conductor-resumen-card {
    padding: 13px !important;
  }
  .conductor-resumen-card .row.items-center.no-wrap {
    gap: 12px;
  }
  .conductor-resumen-card .row.items-center.no-wrap > .col {
    flex: 1 1 0;
    width: 0;
    min-width: 0;
  }
  .conductor-resumen-card .text-h6 {
    display: -webkit-box;
    overflow: hidden !important;
    font-size: 16px !important;
    line-height: 1.3;
    overflow-wrap: anywhere;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
  }
  .conductor-avatar-destacado {
    width: 60px !important;
    height: 60px !important;
  }
  .motrix-seguimiento-cabecera {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    padding: 12px !important;
  }
  .motrix-seguimiento-cabecera > .col {
    flex: 1 1 100%;
    min-width: 0;
  }
  .motrix-seguimiento-titulo {
    font-size: 17px;
    line-height: 1.25;
  }
  .motrix-seguimiento-subtitulo {
    font-size: 12px;
    line-height: 1.4;
  }
  .motrix-seguimiento-estado {
    max-width: 100%;
    white-space: normal;
  }
  .motrix-seguimiento-estado :deep(.q-chip__content) {
    white-space: normal;
  }
  .tracking-info-box {
    min-width: 0;
    padding: 9px;
  }
  .tracking-info-box > div {
    min-width: 0;
  }
  .tracking-info-box .text-subtitle1 {
    font-size: 15px;
  }
  .seguimiento-map-wrapper {
    height: min(44dvh, 400px) !important;
    border-radius: 17px;
  }
}
</style>

<style>
.motrix-qr-visor-pasajero { width: min(94vw, 520px); border-radius: 18px; background: #fff; }
.motrix-qr-pasajero-grande { width: 100%; max-width: 440px; max-height: 70dvh; object-fit: contain; background: #fff; }
</style>
