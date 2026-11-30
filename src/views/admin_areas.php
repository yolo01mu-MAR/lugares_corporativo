<?php

require_once __DIR__ . '/../../config/bootstrap.php';

requerirAdministrador();

$plano = obtenerPlanoActivo($db);

$lugares = obtenerLugares($db);

$celdasGuardadas = $plano
    ? obtenerCeldasPlano($db, (int)$plano['id'])
    : [];

$page_title = '<h1 class="text-h6 font-weight-medium text-grey-darken-3 mb-0"><v-icon icon="mdi-map-marker-radius" color="var(--principal)" size="20" class="mr-3"></v-icon>Administración de áreas y asientos</h1>';

include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="../../libs/css/styles.css">

<v-container fluid class="pa-4 desktop-container">

    <v-row class="h-100 position-relative">

        <!-- -------------------------
        COLUMNA DERECHA: CANVAS DEL PLANO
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

                <!-- HERRAMIENTAS -->
                <div class="d-flex align-center flex-wrap ga-2 mb-2">
                    <v-btn id="btn-nueva-area" size="small" color="success" variant="tonal" prepend-icon="mdi-map-marker-plus">Nueva área</v-btn>
                    <select id="area-pintar" class="form-select form-select-sm" style="max-width:220px">
                        <option value="">Seleccionar área...</option>

                        <?php foreach ($lugares as $area): ?>
                            <option
                                value="<?= (int)$area['ID'] ?>"
                                data-color="<?= htmlspecialchars($area['color'] ?: '#4F8FC0', ENT_QUOTES) ?>"
                                data-prefijo="<?= htmlspecialchars($area['prefijo'], ENT_QUOTES) ?>"
                                data-cupo="<?= (int)$area['cupo'] ?>"
                            >
                                <?= htmlspecialchars($area['nombre']) ?>
                                (<?= htmlspecialchars($area['prefijo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <label class="d-flex align-center ga-1 text-caption mb-0">Color <input type="color" id="color-area" value="#4F8FC0" class="form-control form-control-color form-control-sm" title="Color del área"></label>
                    <v-btn id="btn-pintar" size="small" color="primary" variant="flat" prepend-icon="mdi-brush">Pintar</v-btn>
                    <v-btn id="btn-borrar" size="small" color="error" variant="tonal" prepend-icon="mdi-eraser">Borrador</v-btn>
                    <v-btn id="btn-mover" size="small" color="secondary" variant="tonal" prepend-icon="mdi-cursor-move">Mover</v-btn>
                    <v-btn id="btn-guardar-celdas" size="small" color="success" variant="flat" prepend-icon="mdi-content-save">Guardar zonas</v-btn>
                    <span id="estado-celdas" class="text-caption text-medium-emphasis">Cuadrícula 10 × 10 px</span>
                </div>

                <!-- CONTENEDOR DEL CANVAS -->
                <div id="mensaje-plano" class="text-center text-medium-emphasis py-3 <?= $plano && !empty($plano['imagen']) ? 'd-none' : '' ?>">No hay una imagen cargada. Utiliza “Subir imagen” para comenzar.</div>
                <div id="canvas-wrapper" class="canvas-container bg-grey-lighten-4 rounded-lg d-flex justify-center align-center position-relative overflow-hidden border pa-1 flex-grow-1" style="min-height: 280px;">
                    <div class="position-relative w-100 h-100 d-flex justify-center align-center" style="line-height: 0;">
                        <canvas id="plano-canvas" style="cursor: grab; max-width: 100%; max-height: 100%; object-fit: contain;"></canvas>

                        <div id="coord-tooltip" class="position-absolute bg-black text-white px-2 py-1 rounded text-caption d-none" style="pointer-events: none; z-index: 10; opacity: 0.85;">
                            X: <span id="tip-x">0</span>, Y: <span id="tip-y">0</span>
                        </div>
                    </div>

                    <!-- CONTROLES DEL ZOOM -->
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
            COLUMNA IZQUIERDA: PANEL DE ÁREA / ASIENTOS
        -------------------------------------->
        <v-col cols="12" md="4" lg="3" class="h-100 pb-0 order-2 order-md-1" id="panel-detalles">
            <v-card class="rounded-lg elevation-2 pa-4 h-100 d-flex flex-column bg-surface" style="overflow-y:auto;">
                <div>
                    <!-- Indicador móvil -->
                    <div class="d-flex justify-center mb-2 d-md-none">
                        <div style="width: 38px; height: 4px; background-color: #cbd5e1; border-radius: 2px;"></div>
                    </div>

                    <div class="d-flex align-center mb-3">
                        <v-icon icon="mdi-information-outline" color="primary" size="24" class="mr-2"></v-icon>
                        <h3 class="text-h6 font-weight-bold text-primary mb-0">Áreas y asientos</h3>
                    </div>

                    <v-divider class="mb-3"></v-divider>

                    <!-- LISTADO PERMANENTE DE ÁREAS -->
                    <div class="mb-3">
                        <div class="d-flex align-center justify-space-between mb-2">
                            <span class="text-caption font-weight-bold text-medium-emphasis">
                                ÁREAS REGISTRADAS
                            </span>
                            <span class="text-caption text-medium-emphasis">
                                <?= count($lugares) ?> áreas
                            </span>
                        </div>

                        <v-btn
                            id="btn-nueva-area-panel"
                            color="success"
                            variant="tonal"
                            block
                            size="small"
                            prepend-icon="mdi-plus"
                            class="mb-3"
                        >
                            Nueva área
                        </v-btn>

                        <div id="lista-areas" class="d-flex flex-column ga-2">
                            <?php foreach ($lugares as $area): ?>
                                <div
                                    class="area-card border rounded-lg pa-3"
                                    data-lugar-id="<?= (int)$area['ID'] ?>"
                                    style="cursor:pointer;"
                                >
                                    <div class="d-flex align-center justify-space-between">
                                        <div class="d-flex align-center ga-2">
                                            <span
                                                class="rounded-circle"
                                                style="
                                                    width:11px;
                                                    height:11px;
                                                    background:<?= htmlspecialchars($area['color'] ?: '#4F8FC0') ?>;
                                                "
                                            ></span>

                                            <strong class="text-body-2">
                                                <?= htmlspecialchars($area['nombre']) ?>
                                            </strong>
                                        </div>

                                        <div class="d-flex ga-1">
                                            <v-btn
                                                icon="mdi-pencil"
                                                size="x-small"
                                                variant="text"
                                                color="primary"
                                                class="btn-editar-area"
                                                data-id="<?= (int)$area['ID'] ?>"
                                            ></v-btn>

                                            <v-btn
                                                icon="mdi-delete-outline"
                                                size="x-small"
                                                variant="text"
                                                color="error"
                                                class="btn-eliminar-area"
                                                data-id="<?= (int)$area['ID'] ?>"
                                            ></v-btn>
                                        </div>
                                    </div>

                                    <div class="text-caption text-medium-emphasis mt-1">
                                        <?= htmlspecialchars($area['prefijo']) ?>
                                        · Cupo: <?= (int)$area['cupo'] ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <v-divider class="mb-3"></v-divider>

                    <!-- Sin área seleccionada -->
                    <div id="default-info" class="text-center py-4 text-medium-emphasis">
                        <v-icon icon="mdi-chair-rolling" size="52" class="mb-2 text-grey-lighten-1"></v-icon>
                        <p class="text-body-2 mb-1">Ningún área seleccionada.</p>
                        <span class="text-caption d-block">
                            Haz clic en una zona pintada del plano, elige un área de la lista o crea una nueva.
                        </span>
                    </div>

                    <!-- NUEVA ÁREA: datos + dibujo -->
                    <div id="bloque-nueva-area" class="d-none">
                        <v-alert type="info" variant="tonal" density="compact" class="mb-3">
                            1. Dibuja el espacio en el plano.<br>
                            2. Llena los datos.<br>
                            3. Guarda y ubica sus asientos.
                        </v-alert>

                        <div class="mb-3">
                            <label class="form-label text-body-2 font-weight-medium">Nombre del área</label>
                            <input type="text" id="nombre-nueva" class="form-control form-control-sm" maxlength="100" placeholder="Ej. Sala de juntas A">
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-body-2 font-weight-medium">Prefijo</label>
                            <input type="text" id="prefijo-nueva" class="form-control form-control-sm text-uppercase" maxlength="20" placeholder="Ej. SJA">
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-body-2 font-weight-medium">Cupo de personas</label>
                            <input type="number" id="cupo-nueva" class="form-control form-control-sm" min="1" step="1" placeholder="Ej. 12">
                            <div class="form-text">Se generarán los asientos automáticamente.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-body-2 font-weight-medium">Color del área</label>
                            <input type="color" id="color-nueva" class="form-control form-control-color" value="#4F8FC0">
                        </div>

                        <v-divider class="mb-3"></v-divider>

                        <div class="d-flex justify-space-between align-center mb-3">
                            <span class="text-body-2 text-medium-emphasis">Superficie dibujada</span>
                            <strong id="resumen-celdas">0 celdas</strong>
                        </div>

                        <v-btn id="btn-guardar-area" color="success" block size="large" disabled>
                            <v-icon start>mdi-content-save</v-icon>
                            Guardar área
                        </v-btn>

                        <v-btn id="btn-cancelar-nueva" color="secondary" variant="text" block class="mt-2">
                            Cancelar
                        </v-btn>
                    </div>

                    <!-- Asientos del área seleccionada -->
                    <div id="bloque-asientos" class="d-none">
                        <div class="d-flex align-center mb-1">
                            <span id="nombre-area-color" class="rounded-circle mr-2"
                                  style="width:12px;height:12px;display:inline-block;"></span>
                            <div id="nombre-area" class="text-subtitle-2 font-weight-bold"></div>
                        </div>
                        <div id="progreso-asientos" class="text-caption text-medium-emphasis mb-3"></div>

                        <!-- DATOS DEL ÁREA -->
                        <div class="border rounded-lg pa-3 mb-3">

                            <div class="d-flex align-center justify-space-between mb-3">
                                <span class="text-caption font-weight-bold text-medium-emphasis">
                                    DATOS DEL ÁREA
                                </span>

                                <v-icon icon="mdi-pencil-outline" size="small" color="primary"></v-icon>
                            </div>

                            <div class="mb-2">
                                <label class="form-label text-caption mb-1">Nombre</label>
                                <input type="text" id="editar-nombre-area"
                                    class="form-control form-control-sm" maxlength="100">
                            </div>

                            <div class="mb-2">
                                <label class="form-label text-caption mb-1">Prefijo</label>
                                <input type="text" id="editar-prefijo-area"
                                    class="form-control form-control-sm text-uppercase" maxlength="20">
                            </div>

                            <div class="mb-2">
                                <label class="form-label text-caption mb-1">Cupo</label>
                                <input type="number" id="editar-cupo-area"
                                    class="form-control form-control-sm" min="1" step="1">
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-caption mb-1">Color</label>
                                <input type="color" id="editar-color-area"
                                    class="form-control form-control-color" value="#4F8FC0">
                            </div>

                            <v-btn id="btn-actualizar-area" color="primary" block size="small">
                                <v-icon icon="mdi-content-save-outline" start></v-icon>
                                Guardar cambios
                            </v-btn>

                        </div>

                        <!-- ASIENTOS -->
                        <div class="d-flex align-center justify-space-between mb-2">
                            <span class="text-caption font-weight-bold text-medium-emphasis">
                                ASIENTOS DEL ÁREA
                            </span>
                        </div>

                        <div id="lista-asientos" class="d-flex flex-column ga-2 mb-3"></div>
                    </div>

                    <!-- Editor de posición (solo con un asiento seleccionado) -->
                    <div id="selected-info" class="d-none">
                        <v-divider class="mb-3"></v-divider>

                        <div class="text-caption text-medium-emphasis mb-2">
                            Haz clic en el plano para colocar el asiento.
                        </div>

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
    window.adminAreasConfig = {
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

<script src="../assets/js/admin_areas.js"></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>