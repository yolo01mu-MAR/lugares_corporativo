
<?php

require_once __DIR__ . '/../../config/bootstrap.php';

requerirAdministrador();

$plano = obtenerPlanoActivo($db);

$lugares = obtenerLugares($db);

$celdasGuardadas = $plano
    ? obtenerCeldasPlano($db, (int)$plano['id'])
    : [];

$page_title = '<h1 class="text-h6 font-weight-medium text-grey-darken-3 mb-0">
    <v-icon icon="mdi-map-marker-radius" color="var(--principal)" size="20" class="mr-3"></v-icon>
    Reserva de Salas de Juntas
</h1>';

include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="../../libs/css/styles.css">

<!-- CONTENEDOR PRINCIPAL EDITAR PLANO -->
<v-container fluid class="pa-4 desktop-container">

    <v-row class="h-100 position-relative">

        <!-- -------------------------
        COLUMNA 1: CANVA DEL PLANO (DERECHA)
        ----------------------------- -->
        <v-col cols="12" md="8" lg="9" class="h-100 pb-0 order-1 order-md-2">
            <v-card class="rounded-lg elevation-2 pa-3 h-100 d-flex flex-column">
                <div class="d-flex align-center justify-space-between mb-2 flex-wrap gap-2">
                    <div class="d-flex align-center">
                        <v-icon icon="mdi-map-outline" color="primary" size="22" class="mr-2"></v-icon>
                        <div>
                            <h3 class="text-subtitle-1 font-weight-bold text-primary mb-0">Plano General - Editor de lugares</h3>
                            <div class="text-caption text-medium-emphasis"><?= $plano ? htmlspecialchars($plano['nombre']) : 'No hay un plano registrado' ?></div>
                        </div>
                    </div>

                    <div class="d-flex align-center gap-2">
                        <input type="file" id="input-plano" accept="image/png,image/jpeg,image/webp" hidden>
                        <v-btn id="btn-subir-plano" size="small" color="primary" variant="flat" prepend-icon="mdi-image-plus">Subir imagen</v-btn>
                        <v-chip size="small" variant="outlined" color="primary" class="font-weight-medium">
                            <v-icon icon="mdi-cursor-default-click" start></v-icon>
                            Modo Interactivo (Edición)
                        </v-chip>
                    </div>
                </div>

                <v-divider class="mb-2"></v-divider>

                <!-- HERRAMIENTAS DE PINTADO POR CUADRÍCULA -->
                <div class="d-flex align-center flex-wrap ga-2 mb-2">
                    <select id="area-pintar" class="form-select form-select-sm" style="max-width:220px">
                        <option value="">Selecciona un área...</option>
                        <?php foreach ($lugares as $lugar): ?>
                            <option value="<?= (int)$lugar['ID'] ?>" data-color="<?= htmlspecialchars($lugar['color'] ?? '#4F8FC0', ENT_QUOTES) ?>"><?= htmlspecialchars($lugar['nombre']) ?> (<?= htmlspecialchars($lugar['prefijo']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <label class="d-flex align-center ga-1 text-caption mb-0">Color <input type="color" id="color-area" value="#4F8FC0" class="form-control form-control-color form-control-sm" title="Color del área"></label>
                    <v-btn id="btn-pintar" size="small" color="primary" variant="flat" prepend-icon="mdi-brush">Pintar</v-btn>
                    <v-btn id="btn-borrar" size="small" color="error" variant="tonal" prepend-icon="mdi-eraser">Borrador</v-btn>
                    <v-btn id="btn-mover" size="small" color="secondary" variant="tonal" prepend-icon="mdi-cursor-move">Mover</v-btn>
                    <v-btn id="btn-guardar-celdas" size="small" color="success" variant="flat" prepend-icon="mdi-content-save">Guardar zonas</v-btn>
                    <span id="estado-celdas" class="text-caption text-medium-emphasis">Cuadrícula 10 × 10 px</span>
                </div>

                <!-- CONTENEDOR DEL CANVA -->
                <div id="mensaje-plano" class="text-center text-medium-emphasis py-3 <?= $plano && !empty($plano['imagen']) ? 'd-none' : '' ?>">No hay una imagen cargada. Utiliza “Subir imagen” para comenzar.</div>
                <div id="canvas-wrapper" class="canvas-container bg-grey-lighten-4 rounded-lg d-flex justify-center align-center position-relative overflow-hidden border pa-1 flex-grow-1" style="min-height: 280px;">
                    <div class="position-relative w-100 h-100 d-flex justify-center align-center" style="line-height: 0;">
                        <canvas id="plano-canvas" style="cursor: grab; max-width: 100%; max-height: 100%; object-fit: contain;"></canvas>

                        <!-- CARTA FLOTANTE DEL MOUSE TOOLTIP -->
                        <div id="coord-tooltip" class="position-absolute bg-black text-white px-2 py-1 rounded text-caption d-none" style="pointer-events: none; z-index: 10; opacity: 0.85;">
                            X: <span id="tip-x">0</span>, Y: <span id="tip-y">0</span>
                        </div>
                    </div>

                    <!-- CONTROLES DEL ZOOM FLOTANTE -->
                    <div class="position-absolute d-flex align-center gap-1 bg-surface px-2 py-1 rounded-lg elevation-3 border" style="bottom: 8px; right: 8px; z-index: 20;">
                        <v-btn size="x-small" color="primary" variant="text" id="btn-zoom-out" title="Alejar">
                            <v-icon icon="mdi-magnify-minus-outline" size="small"></v-icon>
                        </v-btn>
                        <v-chip size="x-small" variant="text" id="zoom-level" class="font-weight-bold px-1">100%</v-chip>
                        <v-btn size="x-small" color="primary" variant="text" id="btn-zoom-in" title="Acercar">
                            <v-icon icon="mdi-magnify-plus-outline" size="small"></v-icon>
                        </v-btn>
                        <v-btn size="x-small" color="secondary" variant="text" id="btn-zoom-reset" title="Restablecer vista">
                            <v-icon icon="mdi-reload" size="small"></v-icon>
                        </v-btn>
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
                        <h3 class="text-h6 font-weight-bold text-primary mb-0">Información del Asiento</h3>
                    </div>

                    <v-divider class="mb-3"></v-divider>

                    <!-- Mensaje por defecto (sin área seleccionada) -->
                    <div id="default-info" class="text-center py-4 text-medium-emphasis">
                        <v-icon icon="mdi-chair-rolling" size="52" class="mb-2 text-grey-lighten-1"></v-icon>
                        <p class="text-body-2 mb-1">Ningún área seleccionada.</p>
                        <span class="text-caption d-block">
                            Haz clic en una zona pintada del plano o elige un área de la lista.
                        </span>
                    </div>

                    <!-- Asientos del área (visible en cuanto hay un área seleccionada) -->
                    <div id="bloque-asientos" class="d-none">
                        <div class="d-flex align-center mb-2">
                            <span id="nombre-area-color" class="rounded-circle mr-2"
                                  style="width:12px;height:12px;display:inline-block;"></span>
                            <div id="nombre-area" class="text-subtitle-2 font-weight-bold"></div>
                        </div>

                        <div id="lista-asientos" class="d-flex flex-column ga-2 mb-3"></div>
                    </div>

                    <!-- Editor de posición (solo cuando hay un asiento seleccionado) -->
                    <div id="selected-info" class="d-none">
                        <v-divider class="mb-3"></v-divider>

                        <div class="bg-grey-lighten-4 rounded-lg pa-3 mb-3">
                            <div class="text-caption text-medium-emphasis mb-2">Posición seleccionada</div>
                            <div class="d-flex ga-2">
                                <div class="flex-grow-1">
                                    <label class="text-caption">Coordenada X</label>
                                    <input type="number" id="coord-x" class="form-control form-control-sm">
                                </div>
                                <div class="flex-grow-1">
                                    <label class="text-caption">Coordenada Y</label>
                                    <input type="number" id="coord-y" class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex ga-2">
                            <v-btn id="btn-guardar-posicion" color="success" size="small" block>
                                <v-icon icon="mdi-content-save" start></v-icon> Guardar
                            </v-btn>
                            <v-btn id="btn-cancelar-posicion" color="secondary" variant="tonal" size="small" block>
                                Cancelar
                            </v-btn>
                        </div>
                    </div>
                </div>
            </v-card>
        </v-col>

    </v-row>
</v-container>

<script>
    window.planoEditorConfig = {
        planoId: <?= $plano ? (int)$plano['id'] : 'null' ?>,

        rutaPlano: <?= $plano && !empty($plano['imagen'])
            ? json_encode('../../' . ltrim($plano['imagen'], '/'))
            : 'null' ?>,

        celdasGuardadas: <?= json_encode(
            $celdasGuardadas,
            JSON_UNESCAPED_UNICODE
        ) ?>
    };
</script>

<script src="../assets/js/edit_plano.js"></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>