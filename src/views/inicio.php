<?php
require_once __DIR__ . '/../../config/bootstrap.php';

requerirLogin();

$usuario = obtenerUsuarioSesion();
$usuarioId = (int)($usuario['ID'] ?? 0);

if ($usuarioId <= 0) {
    throw new Exception('No se pudo identificar al usuario.');
}

$plano = obtenerPlanoActivo($db);

$imagenPlano = null;

if ($plano && !empty($plano['imagen'])) {
    $imagenPlano = appUrl($plano['imagen']);
}

$areas = [];
$celdas = [];
$asientos = [];

if ($plano) {
    $areas = obtenerAreasPlano($db, (int)$plano['id']);

    $celdas = obtenerCeldasPlano(
        $db,
        (int)$plano['id']
    );

    foreach ($areas as $area) {
        $asientos[$area['ID']] = obtenerCoordenadasLugar(
            $db,
            (int)$area['ID']
        );
    }
}

$datosPlano = [];

foreach ($areas as $area) {
    $idArea = (int)$area['ID'];

    $celdasArea = array_values(array_filter(
        $celdas,
        fn($celda) => (int)$celda['lugar_id'] === $idArea
    ));

    $asientosArea = array_map(function ($asiento) {
        return [
            'id' => (int)$asiento['ID'],
            'consecutivo' => (string)$asiento['consecutivo'],
            'x' => (int)$asiento['pos_x'],
            'y' => (int)$asiento['pos_y'],
            'estado' => 'libre'
        ];
    }, $asientos[$idArea] ?? []);

    $datosPlano[] = [
        'id' => $idArea,
        'nombre' => $area['nombre'],
        'prefijo' => $area['prefijo'],
        'color' => $area['color'],
        'celdas' => array_map(function ($celda) {
            return [
                'x' => (int)$celda['celda_x'],
                'y' => (int)$celda['celda_y']
            ];
        }, $celdasArea),
        'asientos' => $asientosArea
    ];
}

$page_title = '<h1 class="text-h6 font-weight-medium text-grey-darken-3 mb-0"><v-icon icon="mdi-map-marker-radius" color="var(--principal)" size="20" class="mr-3"></v-icon>Reserva de Lugares</h1>';

?>
<script>
    window.DATOS_PLANO = <?= json_encode(
        $datosPlano,
        JSON_UNESCAPED_UNICODE |
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
    ) ?>;

    window.IMAGEN_PLANO = <?= json_encode($imagenPlano) ?>;
</script>

<?php
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= appUrl('libs/css/styles.css') ?>">

<!-- CONTENEDOR PRINCIPAL -->
<v-container fluid class="pa-4 desktop-container">

    <v-row class="h-100 position-relative">

        <!-- -------------------------
        COLUMNA 1: CANVA DEL PLANO (DERECHA)
        ----------------------------- -->
        <v-col cols="12" md="8" lg="9" class="h-100 pb-0 order-1 order-md-2">
            <v-card class="rounded-lg elevation-2 pa-3 h-100 d-flex flex-column">
                <div class="d-flex align-center justify-space-between mb-2 flex-wrap gap-2">
                    <div class="d-flex align-center">
                        <v-icon icon="mdi-floor-plan" color="primary" size="22" class="mr-2"></v-icon>
                        <h3 class="text-subtitle-1 font-weight-bold text-primary mb-0" id="view-title">Plano General - Seleccione una Sección</h3>
                    </div>

                    <!-- SIMBOLOGIA DE COLORES PARA EL CANVA -->
                    <div class="d-flex align-center px-3 py-1 rounded-pill border" style="gap: 20px;">
                        <div class="d-flex align-center" style="gap: 8px;">
                            <span style="width: 12px; height: 12px; background-color: #10b981; border-radius: 50%; display: inline-block;"></span>
                            <span class="text-caption font-weight-medium text-grey-darken-2">Desocupado</span>
                        </div>
                        <div class="d-flex align-center" style="gap: 8px;">
                            <span style="width: 12px; height: 12px; background-color: #3b82f6; border-radius: 50%; display: inline-block;"></span>
                            <span class="text-caption font-weight-medium text-grey-darken-2">Seleccionado</span>
                        </div>
                        <div class="d-flex align-center" style="gap: 8px;">
                            <span style="width: 12px; height: 12px; background-color: #ef4444; border-radius: 50%; display: inline-block;"></span>
                            <span class="text-caption font-weight-medium text-grey-darken-2">Ocupado</span>
                        </div>
                    </div>
                </div>

                <v-divider class="mb-2"></v-divider>

                <!-- CONTENEDOR DEL CANVA -->
                <div class="canvas-container bg-grey-lighten-4 rounded-lg d-flex justify-center align-center position-relative overflow-hidden border pa-1 flex-grow-1" style="min-height: 280px;">
                    <div class="position-relative w-100 h-100 d-flex justify-center align-center" style="line-height: 0;">
                        <canvas id="plano-inicio-canvas" style="cursor: grab; max-width: 100%; max-height: 100%; object-fit: contain; touch-action: none;"></canvas>
                    </div>

                    <!-- CONTENEDOR FLOTANTE DENTRO DEL CANVA -->
                    <div class="position-absolute d-flex align-center gap-2 bg-surface px-3 py-2 rounded-lg elevation-3 border" style="bottom: 12px; right: 12px; z-index: 20;">
                        <!-- BOTON REGRESAR -->
                        <button id="btn-back" class="d-none align-center px-3 rounded bg-secondary text-white text-body-2 font-weight-bold border-0" style="cursor: pointer; height: 40px;">
                            <v-icon icon="mdi-arrow-left" size="small" class="mr-2"></v-icon> Regresar
                        </button>

                        <div id="divider-back" class="d-none" style="width: 1px; height: 28px; background-color: rgba(0,0,0,0.15);"></div>

                    </div>
                </div>
            </v-card>
        </v-col>

        <!-- --------------------------------
            COLUMNA 2: DETALLES DEL ASIENTO 
        -------------------------------------->
        <v-col cols="12" md="4" lg="3" class="h-100 pb-0 order-2 order-md-1" id="panel-detalles">
            <v-card class="rounded-lg elevation-2 pa-4 h-100 d-flex flex-column bg-surface">
                <div>
                    <!-- Indicador móvil -->
                    <div class="d-flex justify-center mb-2 d-md-none">
                        <div style="width: 38px; height: 4px; background-color: #cbd5e1; border-radius: 2px;"></div>
                    </div>

                    <div class="d-flex align-center mb-3">
                        <v-icon icon="mdi-information-outline" color="primary" size="24" class="mr-2"></v-icon>
                        <h3 class="text-h6 font-weight-bold text-primary mb-0">Detalles de Reserva</h3>
                    </div>

                    <v-divider class="mb-3"></v-divider>

                    <!-- TEXTO CUANDO NO ESTA SELECCIONADO DINGUN ASIENTO -->
                    <div class="text-center py-4 text-medium-emphasis" id="default-info">
                        <v-icon icon="mdi-chair-rolling" size="52" class="mb-2 text-grey-lighten-1"></v-icon>
                        <p class="text-body-2 mb-1">Ningún asiento seleccionado.</p>
                        <span class="text-caption d-block" style="line-height: 1.3;">Haz clic en una sección del plano y selecciona un asiento.</span>
                    </div>

                    <!-- TEXTO CUANDO ESTA SELECCIONADO UN ASIENTO -->
                    <div class="seat-details d-none" id="selected-info">
                        <v-card variant="flat" class="bg-grey-lighten-4 pa-3 rounded-lg mb-3">
                            <div class="mb-2">
                                <span class="text-caption text-grey-darken-1 d-block font-weight-medium">Sección Activa:</span>
                                <span class="text-subtitle-1 font-weight-bold text-primary" id="info-sala">-</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-caption text-grey-darken-1 d-block font-weight-medium">Asiento Seleccionado:</span>
                                <span class="text-h6 font-weight-bold text-success" id="info-asiento">-</span>
                            </div>
                            <!-- FECHA DE RESERVA -->
<div class="mt-4 mb-3">

    <div class="d-flex align-center mb-2">
        <v-icon color="primary" class="mr-2">
            mdi-calendar-month
        </v-icon>

        <span class="font-weight-medium">
            Fecha de reserva
        </span>
    </div>

    <v-date-picker
        v-model="fechaReserva"
        color="primary"
        elevation="0"
        rounded="lg"
        width="100%"
        :min="fechaHoy"
        :max="fechaManana"
        hide-header
        show-adjacent-months
        @update:model-value="actualizarFechaReserva"
    ></v-date-picker>

    <input
        type="hidden"
        id="fecha-reserva"
        :value="fechaReservaISO"
    >

</div>
                        </v-card>

                        <!-- BOTON PARA CONFIRMAR ASIENTO -->
                        <v-btn color="primary" block class="text-none font-weight-bold py-3 mb-3 elevation-1 rounded-pill" id="btn-confirmar">
                            <v-icon icon="mdi-check-circle" start></v-icon> Confirmar asiento
                        </v-btn>

                        <!-- NOTA INFORMATIVA -->
                        <div class="bg-blue-lighten-5 pa-3 rounded-lg border border-blue-lighten-3">
                            <p class="text-caption text-blue-darken-4 mb-0" style="line-height: 1.4;">
                                <strong>Nota:</strong> Si quieres cambiar de asiento selecciona otro. Para regresar da clic en el botón <strong>Regresar</strong>.
                            </p>
                        </div>
                    </div>
                </div>
            </v-card>
        </v-col>

    </v-row>
</v-container>

<!-- MODAL PARA CONFIRMAR ASIENTO SIN CONEXION A LA BD -->
<div id="modal-confirmacion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; justify-content: center; align-items: center;">
    <div style="background: white; padding: 24px; border-radius: 12px; width: 340px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.15);">
        <v-icon icon="mdi-help-circle-outline" color="primary" size="52" class="mb-2"></v-icon>
        <h3 class="text-h6 font-weight-bold mb-1">Confirmar asiento</h3>
        <p class="text-body-2 text-grey-darken-1 mb-4">¿Estás seguro de que deseas reservar el asiento <strong id="modal-asiento-txt" class="text-primary">-</strong> en la sección <strong id="modal-sala-txt" class="text-primary">-</strong>?</p>
        <div class="d-flex justify-center gap-3">
            <button id="btn-cancelar-modal" class="px-4 py-2 rounded border border-grey text-caption font-weight-bold bg-white" style="cursor: pointer;">Cancelar</button>
            <button id="btn-aceptar-reserva" class="px-4 py-2 rounded bg-success text-white text-caption font-weight-bold border-0" style="cursor: pointer;">Sí, Reservar</button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
    window.URL_GUARDAR_RESERVA = <?= json_encode(appUrl('src/ajax/reservas/guardar_reserva.php')) ?>;
    window.URL_OBTENER_DISPONIBILIDAD = <?= json_encode(appUrl('src/ajax/reservas/obtener_disponibilidad.php')) ?>;
    window.TOKEN_CSRF = <?= json_encode(generarTokenCSRF()) ?>;
</script>

<script src="<?= appUrl('src/assets/js/inicio.js') ?>"></script>