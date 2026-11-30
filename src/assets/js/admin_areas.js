// admin_areas.js
// Lógica del editor de áreas, superficies y asientos.

document.addEventListener("DOMContentLoaded", function () {
        // =========================================================
        // ALERTAS CON SWEETALERT2
        // =========================================================
        function mostrarAlerta(mensaje, icono = "error") {
            return Swal.fire({
                icon: icono,
                title: icono === "success" ? "¡Listo!" : icono === "warning" ? "Atención" : "Ocurrió un problema",
                text: String(mensaje),
                confirmButtonText: "Aceptar"
            });
        }

        async function confirmarAccion(mensaje) {
            const resultado = await Swal.fire({
                icon: "question",
                title: "¿Estás seguro?",
                text: mensaje,
                showCancelButton: true,
                confirmButtonText: "Sí, continuar",
                cancelButtonText: "Cancelar",
                reverseButtons: true
            });
            return resultado.isConfirmed;
        }
        // =========================================================
        // ELEMENTOS Y VARIABLES GENERALES
        // =========================================================
        const canvas = document.getElementById("plano-canvas");
        const canvasWrapper = document.getElementById("canvas-wrapper");
        const ctx = canvas.getContext("2d");
        const tooltip = document.getElementById("coord-tooltip");
        const tipX = document.getElementById("tip-x");
        const tipY = document.getElementById("tip-y");

        const defaultInfo = document.getElementById("default-info");
        const selectedInfo = document.getElementById("selected-info");
        const panelDetalles = document.getElementById("panel-detalles");
        const textX = document.getElementById("coord-x");
        const textY = document.getElementById("coord-y");
        const listaAsientos = document.getElementById("lista-asientos");

        const bloqueAsientos = document.getElementById("bloque-asientos");
        const nombreArea = document.getElementById("nombre-area");
        const nombreAreaColor = document.getElementById("nombre-area-color");
        const progresoAsientos = document.getElementById("progreso-asientos");

        const bloqueNuevaArea = document.getElementById("bloque-nueva-area");
        const inputNombreNueva = document.getElementById("nombre-nueva");
        const inputPrefijoNueva = document.getElementById("prefijo-nueva");
        const inputCupoNueva = document.getElementById("cupo-nueva");
        const inputColorNueva = document.getElementById("color-nueva");
        const resumenCeldas = document.getElementById("resumen-celdas");
        const btnGuardarArea = document.getElementById("btn-guardar-area");
        const btnGuardarCeldas = document.getElementById("btn-guardar-celdas");

        const btnZoomIn = document.getElementById("btn-zoom-in");
        const btnZoomOut = document.getElementById("btn-zoom-out");
        const btnZoomReset = document.getElementById("btn-zoom-reset");
        const zoomLevelText = document.getElementById("zoom-level");

        const img = new Image();
        const inputPlano = document.getElementById("input-plano");
        const btnSubirPlano = document.getElementById("btn-subir-plano");
        const mensajePlano = document.getElementById("mensaje-plano");

        const planoId = window.adminAreasConfig?.planoId ?? null;
        const rutaPlano = window.adminAreasConfig?.rutaPlano ?? null;

        const selectArea = document.getElementById("area-pintar");

        const listaAreas = document.getElementById("lista-areas");

        listaAreas?.addEventListener("click", function(event) {

            const botonEditar = event.target.closest(".btn-editar-area");
            const botonEliminar = event.target.closest(".btn-eliminar-area");

            if (botonEditar) {
                event.stopPropagation();

                const id = botonEditar.dataset.id;
                seleccionarArea(id);

                editarNombreArea.focus();
                return;
            }

            if (botonEliminar) {
                event.stopPropagation();

                const id = botonEliminar.dataset.id;

                // La eliminación la conectaremos en la siguiente etapa.
                console.log("Preparar eliminación del área:", id);
                return;
            }

            const tarjeta = event.target.closest(".area-card");

            if (tarjeta) {
                seleccionarArea(tarjeta.dataset.lugarId);
            }
        });
document.getElementById("btn-nueva-area-panel")
    ?.addEventListener("click", entrarNuevaArea);


        const colorArea = document.getElementById("color-area");
        const estadoCeldas = document.getElementById("estado-celdas");

        // Edición de área
        const editarNombreArea = document.getElementById("editar-nombre-area");
        const editarPrefijoArea = document.getElementById("editar-prefijo-area");
        const editarCupoArea = document.getElementById("editar-cupo-area");
        const editarColorArea = document.getElementById("editar-color-area");
        const btnActualizarArea = document.getElementById("btn-actualizar-area");

        const gridSize = 10;
        let ultimaCoordenada = null;

        // Celdas de áreas existentes: "x,y" -> lugar_id
        const celdas = new Map();
        const celdasIniciales = window.adminAreasConfig?.celdasGuardadas || [];
        celdasIniciales.forEach(c => {
            celdas.set(`${c.celda_x},${c.celda_y}`, Number(c.lugar_id));
        });

        // Celdas del área NUEVA que se está dibujando.
        const celdasNuevas = new Set();
        let modoNuevaArea = false;

        // El relleno solo se muestra mientras se edita. Al guardar queda el contorno.
        let mostrarRelleno = false;

        let herramienta = "mover";
        let pintando = false;

        // Asientos del área seleccionada.
        let asientosArea = [];
        let asientosDibujados = [];

        // Asiento actualmente seleccionado para ubicar o mover.
        let asientoSeleccionado = null;
        let posicionTemporal = null;
        let esperandoPosicion = false;

        // Zoom y desplazamiento.
        let scale = 1;
        let panX = 0;
        let panY = 0;
        let isDragging = false;
        let startX = 0;
        let startY = 0;
        let hasMoved = false;

        const tienePos = a => Number(a.pos_x) !== 0 || Number(a.pos_y) !== 0;

        function posicionDentroArea(posX, posY, lugarId = Number(selectArea.value)) {

            if (!lugarId || posX < 0 || posY < 0) return false;

            const celdaX = Math.floor(posX / gridSize);
            const celdaY = Math.floor(posY / gridSize);

            const key = `${celdaX},${celdaY}`;

            return Number(celdas.get(key)) === Number(lugarId);
        }

        // =========================================================
        // CONTROL DE PANELES (lado izquierdo)
        // =========================================================
        function actualizarPaneles() {
            const hayArea = !!selectArea.value;

            defaultInfo.classList.toggle("d-none", modoNuevaArea || hayArea || !!asientoSeleccionado);
            bloqueNuevaArea.classList.toggle("d-none", !modoNuevaArea);
            bloqueAsientos.classList.toggle("d-none", modoNuevaArea || !hayArea);
            selectedInfo.classList.toggle("d-none", modoNuevaArea || !asientoSeleccionado);
            btnGuardarCeldas.classList.toggle("d-none", modoNuevaArea);

            if (hayArea && !modoNuevaArea) {
                const opt = selectArea.options[selectArea.selectedIndex];
                nombreArea.textContent = opt.textContent;
                nombreAreaColor.style.backgroundColor = opt.dataset.color || "#4F8FC0";
            }
        }

        // Selecciona un área por código (misma lógica que el <select>)
        function seleccionarArea(lugarId) {
            if (selectArea.value === String(lugarId)) return;
            selectArea.value = String(lugarId);
            selectArea.dispatchEvent(new Event("change"));
        }

        // =========================================================
        // NUEVA ÁREA: entrar / salir / resumen
        // =========================================================
        function actualizarResumenNueva() {

            const total = celdasNuevas.size;
            const deshabilitado = total === 0;

            resumenCeldas.textContent = `${total} celdas`;

            // Controlar el botón directamente.
            btnGuardarArea.disabled = deshabilitado;

            // Sincronizar el estado visual de Vuetify.
            btnGuardarArea.classList.toggle(
                "v-btn--disabled",
                deshabilitado
            );

            btnGuardarArea.setAttribute(
                "aria-disabled",
                String(deshabilitado)
            );

            btnGuardarArea.tabIndex = deshabilitado ? -1 : 0;
        }

        function entrarNuevaArea() {
            cancelarEdicionPosicion(false);

            selectArea.value = "";
            asientosArea = [];
            asientosDibujados = [];
            renderizarListaAsientos();

            modoNuevaArea = true;
            celdasNuevas.clear();
            actualizarResumenNueva();

            establecerHerramienta("pintar");
            actualizarPaneles();
            panelDetalles.classList.add("mobile-active");

            estadoCeldas.textContent = "Dibuja el espacio de la nueva área en el plano.";
            redrawCanvas();
        }

        function salirNuevaArea() {
            modoNuevaArea = false;
            celdasNuevas.clear();
            actualizarResumenNueva();

            establecerHerramienta("mover");
            actualizarPaneles();
            if (!selectArea.value) panelDetalles.classList.remove("mobile-active");

            estadoCeldas.textContent = "Cuadrícula 10 × 10 px";
            redrawCanvas();
        }

        document.getElementById("btn-nueva-area").addEventListener("click", entrarNuevaArea);

        document.getElementById("btn-cancelar-nueva").addEventListener("click", async () => {
            if (celdasNuevas.size && !(await confirmarAccion("¿Descartar el dibujo de la nueva área?"))) return;
            salirNuevaArea();
        });

        inputColorNueva.addEventListener("input", () => redrawCanvas());

        if (btnSubirPlano && inputPlano) {
            btnSubirPlano.addEventListener("click", () => inputPlano.click());

            inputPlano.addEventListener("change", async () => {
                const archivo = inputPlano.files[0];
                if (!archivo) return;

                if (!planoId) {
                    mostrarAlerta("Primero registra un plano en la tabla planos.");
                    inputPlano.value = "";
                    return;
                }

                const datos = new FormData();
                datos.append("imagen", archivo);
                datos.append("plano_id", planoId);

                btnSubirPlano.disabled = true;
                btnSubirPlano.textContent = "Subiendo...";

                try {
                    const respuesta = await fetch("../ajax/planos/guardar_plano.php", {
                        method: "POST",
                        body: datos
                    });
                    const resultado = await respuesta.json();

                    if (!respuesta.ok || !resultado.ok) {
                        throw new Error(resultado.mensaje || "No se pudo subir la imagen.");
                    }

                    img.onload = () => {
                        canvas.width = img.naturalWidth || 1000;
                        canvas.height = img.naturalHeight || 700;
                        scale = 1;
                        panX = 0;
                        panY = 0;
                        redrawCanvas();
                        mensajePlano?.classList.add("d-none");
                    };

                    img.src = resultado.url + "?v=" + Date.now();
                } catch (error) {
                    mostrarAlerta(error.message);
                } finally {
                    btnSubirPlano.disabled = false;
                    btnSubirPlano.textContent = "Subir imagen";
                    inputPlano.value = "";
                }
            });
        }

        // =========================================================
        // HERRAMIENTAS DE PINTADO
        // =========================================================
        function establecerHerramienta(valor) {
            herramienta = valor;

            canvas.style.cursor = valor === "pintar"
                ? "crosshair"
                : valor === "borrar" ? "cell" : "grab";

            ["btn-pintar", "btn-borrar", "btn-mover"].forEach(id => {
                document.getElementById(id)?.classList.remove("active");
            });

            const botonActivo = valor === "pintar"
                ? "btn-pintar"
                : valor === "borrar" ? "btn-borrar" : "btn-mover";

            document.getElementById(botonActivo)?.classList.add("active");
        }

        function pintarCelda(x, y) {

            if (
                x < 0 || y < 0 ||
                x * gridSize >= canvas.width ||
                y * gridSize >= canvas.height
            ) {
                return;
            }

            const key = `${x},${y}`;

            // ==========================================
            // CREACIÓN DE UNA NUEVA ÁREA
            // ==========================================
            if (modoNuevaArea) {

                if (herramienta === "pintar") {

                    // No permitir ocupar celdas de otra área.
                    if (celdas.has(key)) return;

                    celdasNuevas.add(key);
                }

                if (herramienta === "borrar") {
                    celdasNuevas.delete(key);
                }

                actualizarResumenNueva();
                redrawCanvas();
                return;
            }

            // ==========================================
            // EDICIÓN DE UN ÁREA EXISTENTE
            // ==========================================
            const lugarId = Number(selectArea.value);

            if (!lugarId) return;

            if (herramienta === "pintar") {

                const propietario = celdas.get(key);

                // Si pertenece a otra área, no permitir pintar.
                if (propietario && propietario !== lugarId) {
                    return;
                }

                celdas.set(key, lugarId);
                mostrarRelleno = true;
            }

            if (herramienta === "borrar") {

                const propietario = celdas.get(key);

                // Solo borrar celdas del área seleccionada.
                if (propietario === lugarId) {
                    celdas.delete(key);
                    mostrarRelleno = true;
                }
            }

            redrawCanvas();
        }

        document.getElementById("btn-pintar")?.addEventListener("click", () => {
            if (!modoNuevaArea && !selectArea.value) {
                mostrarAlerta("Selecciona primero un área o crea una nueva.");
                return;
            }
            establecerHerramienta("pintar");
        });

        document.getElementById("btn-borrar")?.addEventListener("click", () => {
            establecerHerramienta("borrar");
        });

        document.getElementById("btn-mover")?.addEventListener("click", () => {
            establecerHerramienta("mover");
        });

        // =========================================================
        // CONSULTAR ASIENTOS DEL ÁREA SELECCIONADA
        // =========================================================
        async function cargarAsientosArea(lugarId) {
            if (!lugarId) {
                asientosArea = [];
                asientosDibujados = [];
                renderizarListaAsientos();
                redrawCanvas();
                return;
            }

            try {
                const respuesta = await fetch(
                    `../ajax/planos/obtener_coordenadas.php?lugar_id=${encodeURIComponent(lugarId)}`
                );
                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.ok) {
                    throw new Error(resultado.mensaje || "No se pudieron cargar los asientos.");
                }

                // Conservamos todos los asientos, incluidos los pendientes.
                asientosArea = resultado.asientos || [];

                // En el canvas solamente dibujamos los que tienen coordenadas.
                asientosDibujados = asientosArea.filter(tienePos);

                renderizarListaAsientos();
                redrawCanvas();
            } catch (error) {
                console.error(error);
                mostrarAlerta(error.message);
            }
        }

        selectArea.addEventListener("change", async () => {
            // Si estaba dibujando una nueva área y elige otra existente, salimos del modo.
            if (modoNuevaArea && selectArea.value) {
                if (celdasNuevas.size && !(await confirmarAccion("Se perderá el dibujo de la nueva área. ¿Continuar?"))) {
                    selectArea.value = "";
                    return;
                }
                salirNuevaArea();
            }

            const opt = selectArea.options[selectArea.selectedIndex];

            if (opt && opt.value) {
                editarNombreArea.value = opt.textContent.replace(/\s*\([^)]*\)\s*$/, '').trim();
                editarPrefijoArea.value = opt.dataset.prefijo || '';
                editarCupoArea.value = opt.dataset.cupo || '';
                editarColorArea.value = opt.dataset.color || '#4F8FC0';
            }

            if (opt && opt.dataset.color) {
                colorArea.value = opt.dataset.color;
            }

            // Al cambiar de área cancelamos cualquier edición en curso.
            cancelarEdicionPosicion(false);
            actualizarPaneles();
            await cargarAsientosArea(selectArea.value);
        });

        // =========================================================
        // ACTUALIZAR DATOS DEL ÁREA
        // =========================================================
        btnActualizarArea.addEventListener("click", async () => {

            const lugarId = Number(selectArea.value);

            if (!lugarId) {
                mostrarAlerta("Selecciona un área.");
                return;
            }

            const datos = {
                lugar_id: lugarId,
                nombre: editarNombreArea.value.trim(),
                prefijo: editarPrefijoArea.value.trim().toUpperCase(),
                cupo: Number(editarCupoArea.value),
                color: editarColorArea.value
            };

            if (!datos.nombre || !datos.prefijo) {
                mostrarAlerta("Completa el nombre y el prefijo.");
                return;
            }

            if (!Number.isInteger(datos.cupo) || datos.cupo < 1) {
                mostrarAlerta("El cupo debe ser mayor que cero.");
                return;
            }

            btnActualizarArea.disabled = true;
            btnActualizarArea.textContent = "Guardando...";

            try {
                const respuesta = await fetch("../ajax/areas/actualizar_area.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(datos)
                });

                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.ok) {
                    throw new Error(resultado.mensaje || "No se pudo actualizar el área.");
                }

                const opcion = selectArea.options[selectArea.selectedIndex];

                opcion.textContent = `${datos.nombre} (${datos.prefijo})`;
                opcion.dataset.prefijo = datos.prefijo;
                opcion.dataset.cupo = datos.cupo;
                opcion.dataset.color = datos.color;

                colorArea.value = datos.color;

                nombreArea.textContent = `${datos.nombre} (${datos.prefijo})`;
                nombreAreaColor.style.backgroundColor = datos.color;

                await cargarAsientosArea(lugarId);

                mostrarAlerta(
                    `Área actualizada correctamente. Asientos activos: ${resultado.total_asientos}`,
                    "success"
                );

            } catch (error) {
                mostrarAlerta(error.message);
            } finally {
                btnActualizarArea.disabled = false;
                btnActualizarArea.innerHTML =
                    '<i class="mdi mdi-content-save-outline"></i> Guardar cambios';
            }
        });

        // =========================================================
        // LISTA DE ASIENTOS Y SELECCIÓN
        // =========================================================
        function renderizarListaAsientos() {
            if (!listaAsientos) return;

            if (!selectArea.value) {
                listaAsientos.innerHTML = "";
                progresoAsientos.textContent = "";
                return;
            }

            const ubicados = asientosArea.filter(tienePos).length;
            progresoAsientos.textContent = asientosArea.length
                ? `${ubicados} de ${asientosArea.length} asientos ubicados`
                : "";

            if (!asientosArea.length) {
                listaAsientos.innerHTML = `
                    <div class="text-caption text-medium-emphasis">
                        No hay asientos registrados en esta área.
                    </div>
                `;
                return;
            }

            listaAsientos.innerHTML = "";

            asientosArea.forEach(asiento => {
                const tienePosicion = tienePos(asiento);
                const activo = asientoSeleccionado &&
                    Number(asientoSeleccionado.ID) === Number(asiento.ID);

                const item = document.createElement("div");
                item.className = "d-flex align-center justify-space-between border rounded pa-2" +
                    (activo ? " border-warning" : "");

                const informacion = document.createElement("div");

                const nombre = document.createElement("div");
                nombre.className = "font-weight-bold text-body-2";
                nombre.textContent = `Asiento ${asiento.consecutivo}`;

                const detalle = document.createElement("div");
                detalle.className = "text-caption text-medium-emphasis";
                detalle.textContent = tienePosicion
                    ? `X: ${asiento.pos_x} | Y: ${asiento.pos_y}`
                    : "Sin posición asignada";

                informacion.append(nombre, detalle);

                const acciones = document.createElement("div");
                acciones.className = "d-flex align-center ga-1";

                const estado = document.createElement("span");
                estado.className = tienePosicion
                    ? "badge bg-success me-1"
                    : "badge bg-secondary me-1";
                estado.textContent = tienePosicion ? "Ubicado" : "Pendiente";

                const boton = document.createElement("button");
                boton.type = "button";
                boton.className = "btn btn-sm btn-outline-primary";
                boton.dataset.accion = "seleccionar";
                boton.dataset.id = asiento.ID;
                boton.textContent = tienePosicion ? "Mover" : "Ubicar";

                acciones.append(estado, boton);

                // Botón para liberar únicamente asientos ubicados
                if (tienePosicion) {
                    const btnLiberar = document.createElement("button");

                    btnLiberar.type = "button";
                    btnLiberar.className = "btn btn-sm btn-outline-danger";
                    btnLiberar.dataset.accion = "liberar";
                    btnLiberar.dataset.id = asiento.ID;
                    btnLiberar.textContent = "Liberar";

                    acciones.appendChild(btnLiberar);
                }

                item.append(informacion, acciones);
                listaAsientos.appendChild(item);
            });
        }

        async function liberarAsiento(id) {

            const asiento = asientosArea.find(
                a => Number(a.ID) === Number(id)
            );

            if (!asiento || !tienePos(asiento)) return;

            if (!(await confirmarAccion(`¿Liberar el asiento ${asiento.consecutivo}?`))) {
                return;
            }

            try {

                const respuesta = await fetch("../ajax/planos/guardar_coordenadas.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        coordenada_id: Number(asiento.ID),
                        pos_x: 0,
                        pos_y: 0
                    })
                });

                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.ok) {
                    throw new Error(
                        resultado.mensaje || "No se pudo liberar el asiento."
                    );
                }

                // Actualizar datos locales sin recargar
                asientosArea = asientosArea.map(a =>
                    Number(a.ID) === Number(id)
                        ? { ...a, pos_x: 0, pos_y: 0 }
                        : a
                );

                // Si era el asiento seleccionado, cancelar su edición
                if (
                    asientoSeleccionado &&
                    Number(asientoSeleccionado.ID) === Number(id)
                ) {
                    cancelarEdicionPosicion(true);
                }

                asientosDibujados = asientosArea.filter(tienePos);

                renderizarListaAsientos();
                redrawCanvas();

                estadoCeldas.textContent =
                    `Asiento ${asiento.consecutivo} liberado correctamente.`;

            } catch (error) {
                mostrarAlerta(error.message);
            }
        }

        // Selecciona un asiento para ubicarlo o moverlo.
        function seleccionarAsiento(id) {
            const asiento = asientosArea.find(a => Number(a.ID) === Number(id));
            if (!asiento) return;

            asientoSeleccionado = asiento;

            establecerHerramienta("mover");
            esperandoPosicion = true;
            posicionTemporal = null;
            ultimaCoordenada = null;

            textX.value = asiento.pos_x;
            textY.value = asiento.pos_y;

            actualizarPaneles();
            renderizarListaAsientos();
            panelDetalles.classList.add("mobile-active");

            canvas.style.cursor = "crosshair";
            redrawCanvas();
        }

        listaAsientos?.addEventListener("click", function (event) {

            const boton = event.target.closest("[data-accion]");
            if (!boton) return;

            const id = Number(boton.dataset.id);

            if (boton.dataset.accion === "seleccionar") {
                seleccionarAsiento(id);
                return;
            }

            if (boton.dataset.accion === "liberar") {
                liberarAsiento(id);
            }

        });

        // =========================================================
        // COLOR DEL ÁREA EXISTENTE
        // =========================================================
        colorArea.addEventListener("change", async () => {
            if (!selectArea.value) return;

            const fd = new FormData();
            fd.append("lugar_id", selectArea.value);
            fd.append("color", colorArea.value);

            try {
                const respuesta = await fetch("../ajax/planos/guardar_color_lugar.php", {
                    method: "POST",
                    body: fd
                });
                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.ok) {
                    throw new Error(resultado.mensaje || "No se pudo guardar el color.");
                }

                selectArea.options[selectArea.selectedIndex].dataset.color = colorArea.value;
                actualizarPaneles();
                redrawCanvas();
            } catch (error) {
                mostrarAlerta(error.message);
            }
        });

        // =========================================================
        // GUARDAR LAS CELDAS DE ÁREAS EXISTENTES
        // =========================================================
        btnGuardarCeldas.addEventListener("click", async () => {
            if (!planoId) {
                mostrarAlerta("No hay un plano activo.");
                return;
            }

            const celdasEnviar = Array.from(celdas, ([key, lugar_id]) => {
                const [celda_x, celda_y] = key.split(",").map(Number);
                return { lugar_id, celda_x, celda_y };
            });

            btnGuardarCeldas.disabled = true;
            estadoCeldas.textContent = "Guardando...";

            try {
                const respuesta = await fetch("../ajax/planos/guardar_celdas.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ plano_id: planoId, celdas: celdasEnviar })
                });
                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.ok) {
                    throw new Error(resultado.mensaje || "No se pudieron guardar las zonas.");
                }

                estadoCeldas.textContent = `${resultado.total} celdas guardadas`;

                mostrarRelleno = false;
                redrawCanvas();

                mostrarAlerta("¡Zona guardada correctamente! Ahora puedes seleccionar y ubicar los asientos.", "success");
            } catch (error) {
                estadoCeldas.textContent = "Error al guardar";
                mostrarAlerta(error.message);
            } finally {
                btnGuardarCeldas.disabled = false;
            }
        });

        // =========================================================
        // GUARDAR ÁREA NUEVA (datos + celdas + asientos automáticos)
        // =========================================================
        btnGuardarArea.addEventListener("click", async () => {
            const nombre = inputNombreNueva.value.trim();
            const prefijo = inputPrefijoNueva.value.trim().toUpperCase();
            const cupo = Number(inputCupoNueva.value);
            const color = inputColorNueva.value;

            if (!planoId) {
                mostrarAlerta("No hay un plano activo.");
                return;
            }
            if (!nombre || !prefijo) {
                mostrarAlerta("Escribe el nombre y el prefijo del área.");
                return;
            }
            if (!Number.isInteger(cupo) || cupo < 1) {
                mostrarAlerta("El cupo debe ser un número entero mayor que cero.");
                return;
            }
            if (celdasNuevas.size === 0) {
                mostrarAlerta("Primero dibuja el área en el plano.");
                return;
            }

            const celdasEnviar = Array.from(celdasNuevas).map(key => {
                const [x, y] = key.split(",").map(Number);
                return { celda_x: x, celda_y: y };
            });

            btnGuardarArea.disabled = true;
            btnGuardarArea.textContent = "Guardando...";

            try {
                const respuesta = await fetch("../ajax/areas/guardar_area.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        plano_id: planoId,
                        nombre,
                        prefijo,
                        cupo,
                        color,
                        celdas: celdasEnviar
                    })
                });
                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.ok) {
                    throw new Error(resultado.mensaje || "No se pudo guardar el área.");
                }

                // Recargamos para traer el área nueva y la dejamos seleccionada
                // para empezar a ubicar sus asientos de inmediato.
                sessionStorage.setItem("areaNueva", JSON.stringify({
                    id: resultado.lugar_id || null,
                    prefijo: prefijo,
                    asientos: resultado.total_asientos || cupo
                }));
                window.location.reload();
            } catch (error) {
                mostrarAlerta(error.message);
                btnGuardarArea.disabled = false;
                btnGuardarArea.textContent = "Guardar área";
            }
        });

        // =========================================================
        // DIBUJAR EL CANVAS
        // =========================================================
        function dibujarBordes(x, y, existe) {
            const px = x * gridSize;
            const py = y * gridSize;

            ctx.beginPath();
            if (!existe(x, y - 1)) {
                ctx.moveTo(px, py);
                ctx.lineTo(px + gridSize, py);
            }
            if (!existe(x + 1, y)) {
                ctx.moveTo(px + gridSize, py);
                ctx.lineTo(px + gridSize, py + gridSize);
            }
            if (!existe(x, y + 1)) {
                ctx.moveTo(px, py + gridSize);
                ctx.lineTo(px + gridSize, py + gridSize);
            }
            if (!existe(x - 1, y)) {
                ctx.moveTo(px, py);
                ctx.lineTo(px, py + gridSize);
            }
            ctx.stroke();
        }

        function redrawCanvas() {
            if (!canvas.width || !canvas.height) return;

            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.save();
            ctx.translate(panX, panY);
            ctx.scale(scale, scale);

            // Imagen de fondo.
            if (img.complete && img.naturalWidth) {
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            }

            // Colores de las áreas.
            const coloresLugar = {};
            Array.from(selectArea.options).forEach(option => {
                if (option.value) {
                    coloresLugar[option.value] = option.dataset.color || "#4F8FC0";
                }
            });

            // Relleno de áreas existentes (solo mientras se editan).
            if (mostrarRelleno) {
                celdas.forEach((lugarId, key) => {
                    const [cx, cy] = key.split(",").map(Number);
                    ctx.fillStyle = coloresLugar[lugarId] || "#4F8FC0";
                    ctx.globalAlpha = 0.38;
                    ctx.fillRect(cx * gridSize, cy * gridSize, gridSize, gridSize);
                });
            }

            // Contornos de áreas existentes (la seleccionada va más gruesa).
            ctx.globalAlpha = 1;
            celdas.forEach((lugarId, key) => {
                const [cx, cy] = key.split(",").map(Number);
                ctx.strokeStyle = coloresLugar[lugarId] || "#4F8FC0";
                ctx.lineWidth = (Number(lugarId) === Number(selectArea.value) ? 4 : 2) / scale;
                dibujarBordes(cx, cy, (nx, ny) => celdas.get(`${nx},${ny}`) === lugarId);
            });

            // Área nueva en dibujo: relleno + contorno.
            if (modoNuevaArea && celdasNuevas.size) {
                const colorNueva = inputColorNueva.value;

                ctx.fillStyle = colorNueva;
                ctx.globalAlpha = 0.38;
                celdasNuevas.forEach(key => {
                    const [cx, cy] = key.split(",").map(Number);
                    ctx.fillRect(cx * gridSize, cy * gridSize, gridSize, gridSize);
                });

                ctx.globalAlpha = 1;
                ctx.strokeStyle = colorNueva;
                ctx.lineWidth = 2 / scale;
                celdasNuevas.forEach(key => {
                    const [cx, cy] = key.split(",").map(Number);
                    dibujarBordes(cx, cy, (nx, ny) => celdasNuevas.has(`${nx},${ny}`));
                });
            }

            ctx.globalAlpha = 1;

            // Asientos con posición asignada.
            asientosDibujados.forEach(asiento => {
                const x = Number(asiento.pos_x);
                const y = Number(asiento.pos_y);
                if (x === 0 && y === 0) return;

                const seleccionado = asientoSeleccionado &&
                    Number(asientoSeleccionado.ID) === Number(asiento.ID);

                ctx.beginPath();
                ctx.arc(x, y, (seleccionado ? 12 : 9) / scale, 0, Math.PI * 2);
                ctx.fillStyle = seleccionado ? "#bbdefb" : "#ffffff";
                ctx.fill();
                ctx.strokeStyle = seleccionado ? "#e65100" : "#1565c0";
                ctx.lineWidth = 2 / scale;
                ctx.stroke();

                ctx.fillStyle = seleccionado ? "#e65100" : "#1565c0";
                ctx.font = `bold ${10 / scale}px Arial`;
                ctx.textAlign = "center";
                ctx.textBaseline = "middle";
                ctx.fillText(asiento.consecutivo, x, y);
            });

            // Vista previa de la nueva posición antes de guardar.
            if (posicionTemporal) {
                ctx.beginPath();
                ctx.arc(posicionTemporal.pos_x, posicionTemporal.pos_y, 12 / scale, 0, Math.PI * 2);
                ctx.fillStyle = "rgba(255, 152, 0, 0.25)";
                ctx.fill();
                ctx.strokeStyle = "#ef6c00";
                ctx.lineWidth = 2 / scale;
                ctx.stroke();
            }

            // Cuadrícula de referencia.
            ctx.strokeStyle = "rgba(60, 70, 85, 0.13)";
            ctx.lineWidth = 0.6 / scale;

            for (let x = 0; x <= canvas.width; x += gridSize) {
                ctx.beginPath();
                ctx.moveTo(x, 0);
                ctx.lineTo(x, canvas.height);
                ctx.stroke();
            }

            for (let y = 0; y <= canvas.height; y += gridSize) {
                ctx.beginPath();
                ctx.moveTo(0, y);
                ctx.lineTo(canvas.width, y);
                ctx.stroke();
            }

            // Celda seleccionada.
            if (ultimaCoordenada) {
                ctx.fillStyle = "rgba(25, 118, 210, 0.25)";
                ctx.fillRect(
                    ultimaCoordenada.x * gridSize,
                    ultimaCoordenada.y * gridSize,
                    gridSize,
                    gridSize
                );
            }

            ctx.restore();
            if (zoomLevelText) {
                zoomLevelText.textContent = Math.round(scale * 100) + "%";
            }
        }

        // =========================================================
        // CONVERTIR CLIC DEL MOUSE A COORDENADAS DEL PLANO
        // =========================================================
        function getCanvasCoordinates(event) {
            const rect = canvas.getBoundingClientRect();
            const clientX = event.clientX - rect.left;
            const clientY = event.clientY - rect.top;

            const hRatio = rect.width / canvas.width;
            const vRatio = rect.height / canvas.height;
            const renderRatio = Math.min(hRatio, vRatio);

            const renderW = canvas.width * renderRatio;
            const renderH = canvas.height * renderRatio;
            const offsetX = (rect.width - renderW) / 2;
            const offsetY = (rect.height - renderH) / 2;

            const canvasRealX = (clientX - offsetX) / renderRatio;
            const canvasRealY = (clientY - offsetY) / renderRatio;

            const imgX = (canvasRealX - panX) / scale;
            const imgY = (canvasRealY - panY) / scale;

            const x = Math.floor(imgX / gridSize);
            const y = Math.floor(imgY / gridSize);

            const wrapperRect = canvasWrapper.getBoundingClientRect();

            return {
                x,
                y,
                imgX,
                imgY,
                relativeX: event.clientX - wrapperRect.left,
                relativeY: event.clientY - wrapperRect.top
            };
        }

        // =========================================================
        // ZOOM CON RUEDA DEL MOUSE
        // =========================================================
        canvas.addEventListener("wheel", function (event) {
            event.preventDefault();

            const zoomIntensity = 1.1;
            const rect = canvas.getBoundingClientRect();
            const mouseX = event.clientX - rect.left;
            const mouseY = event.clientY - rect.top;

            const hRatio = rect.width / canvas.width;
            const vRatio = rect.height / canvas.height;
            const renderRatio = Math.min(hRatio, vRatio);
            const renderW = canvas.width * renderRatio;
            const renderH = canvas.height * renderRatio;
            const offsetX = (rect.width - renderW) / 2;
            const offsetY = (rect.height - renderH) / 2;

            const targetX = (mouseX - offsetX) / renderRatio;
            const targetY = (mouseY - offsetY) / renderRatio;

            const oldScale = scale;
            scale = event.deltaY < 0
                ? scale * zoomIntensity
                : scale / zoomIntensity;
            scale = Math.max(1, Math.min(scale, 5));

            panX = targetX - (targetX - panX) * (scale / oldScale);
            panY = targetY - (targetY - panY) * (scale / oldScale);

            if (scale === 1) {
                panX = 0;
                panY = 0;
            }

            redrawCanvas();
        }, { passive: false });

        btnZoomIn?.addEventListener("click", function () {
            scale = Math.min(scale * 1.25, 5);
            redrawCanvas();
        });

        btnZoomOut?.addEventListener("click", function () {
            scale = Math.max(scale / 1.25, 1);
            if (scale === 1) {
                panX = 0;
                panY = 0;
            }
            redrawCanvas();
        });

        btnZoomReset?.addEventListener("click", function () {
            scale = 1;
            panX = 0;
            panY = 0;
            redrawCanvas();
        });

        // =========================================================
        // PINTAR Y MOVER EL PLANO
        // =========================================================
        canvas.style.touchAction = "none";

        canvas.addEventListener("pointerdown", function (event) {
            if (event.button !== 0) return;

            if (herramienta === "pintar" || herramienta === "borrar") {
                event.preventDefault();
                canvas.setPointerCapture(event.pointerId);
                pintando = true;
                const coords = getCanvasCoordinates(event);
                pintarCelda(coords.x, coords.y);
                return;
            }

            // Mientras se ubica un asiento no se inicia el desplazamiento.
            if (esperandoPosicion) return;

            if (herramienta === "mover") {
                isDragging = true;
                hasMoved = false;
                startX = event.clientX;
                startY = event.clientY;
                canvas.style.cursor = "grabbing";
            }
        });

        canvas.addEventListener("pointermove", function (event) {
            const coords = getCanvasCoordinates(event);

            if (tooltip && tipX && tipY && !isDragging && !pintando) {
                tipX.textContent = Math.round(coords.imgX);
                tipY.textContent = Math.round(coords.imgY);
            }

            if (pintando) {
                event.preventDefault();
                pintarCelda(coords.x, coords.y);
                return;
            }

            if (isDragging) {
                const dx = event.clientX - startX;
                const dy = event.clientY - startY;

                if (Math.abs(dx) > 2 || Math.abs(dy) > 2) {
                    hasMoved = true;
                }

                panX += dx;
                panY += dy;
                startX = event.clientX;
                startY = event.clientY;

                redrawCanvas();
                tooltip?.classList.add("d-none");
            }
        });

        function finalizarInteraccion() {
            pintando = false;
            isDragging = false;
            canvas.style.cursor = esperandoPosicion
                ? "crosshair"
                : herramienta === "pintar" ? "crosshair"
                : herramienta === "borrar" ? "cell" : "grab";
        }

        canvas.addEventListener("pointerup", finalizarInteraccion);
        canvas.addEventListener("pointercancel", finalizarInteraccion);
        canvas.addEventListener("lostpointercapture", finalizarInteraccion);

        canvas.addEventListener("mouseleave", function () {
            tooltip?.classList.add("d-none");
        });

        // =========================================================
        // CLIC EN EL PLANO: SELECCIONAR ÁREA O ELEGIR POSICIÓN DEL ASIENTO
        // =========================================================
        canvas.addEventListener("click", function (event) {
            if (hasMoved) {
                hasMoved = false;
                return;
            }

            if (modoNuevaArea) return;

            // Clic en una zona pintada => seleccionar su área.
            if (herramienta === "mover" && !esperandoPosicion) {
                const c = getCanvasCoordinates(event);
                const lugarId = celdas.get(`${c.x},${c.y}`);
                if (lugarId) seleccionarArea(lugarId);
                return;
            }

            if (herramienta !== "mover" || !esperandoPosicion || !asientoSeleccionado) {
                return;
            }

            const coords = getCanvasCoordinates(event);

            if (
                coords.imgX < 0 || coords.imgX > canvas.width ||
                coords.imgY < 0 || coords.imgY > canvas.height
            ) {
                return;
            }

            const posX = Math.round(coords.imgX);
            const posY = Math.round(coords.imgY);

            if (!posicionDentroArea(posX, posY)) {
                mostrarAlerta("El asiento debe colocarse dentro de la superficie de su área.");
                return;
            }

            posicionTemporal = {
                pos_x: posX,
                pos_y: posY
            };

            textX.value = posicionTemporal.pos_x;
            textY.value = posicionTemporal.pos_y;

            ultimaCoordenada = { x: coords.x, y: coords.y };
            redrawCanvas();
        });

        // Si se modifica X/Y a mano, se toman como posición pendiente.
        function actualizarPosicionDesdeInputs() {
            if (!asientoSeleccionado) return;

            const posX = Number(textX.value);
            const posY = Number(textY.value);

            if (
                textX.value === "" || textY.value === "" ||
                !Number.isFinite(posX) || !Number.isFinite(posY) ||
                posX < 0 || posY < 0 ||
                posX > canvas.width || posY > canvas.height
            ) {
                posicionTemporal = null;
                return;
            }

            if (!posicionDentroArea(posX, posY)) {
                posicionTemporal = null;
                estadoCeldas.textContent =
                    "La posición debe estar dentro de la superficie del área.";
                redrawCanvas();
                return;
            }

            posicionTemporal = { pos_x: posX, pos_y: posY };
            ultimaCoordenada = {
                x: Math.floor(posX / gridSize),
                y: Math.floor(posY / gridSize)
            };
            redrawCanvas();
        }

        textX.addEventListener("input", actualizarPosicionDesdeInputs);
        textY.addEventListener("input", actualizarPosicionDesdeInputs);

        // =========================================================
        // GUARDAR POSICIÓN DEL ASIENTO (y pasar al siguiente pendiente)
        // =========================================================
        document.getElementById("btn-guardar-posicion").addEventListener("click", async function () {
            if (!asientoSeleccionado) {
                mostrarAlerta("Primero selecciona un asiento.");
                return;
            }

            const posX = Number(textX.value);
            const posY = Number(textY.value);

            if (!posicionDentroArea(posX, posY)) {
                mostrarAlerta("No puedes guardar el asiento fuera de la superficie de su área.");
                return;
            }

            if (
                textX.value === "" || textY.value === "" ||
                !Number.isFinite(posX) || !Number.isFinite(posY) ||
                posX < 0 || posY < 0 ||
                posX > canvas.width || posY > canvas.height
            ) {
                mostrarAlerta("Selecciona una posición válida en el plano.");
                return;
            }

            const btnGuardar = document.getElementById("btn-guardar-posicion");
            btnGuardar.disabled = true;

            try {
                const idGuardado = Number(asientoSeleccionado.ID);
                const consecutivoGuardado = asientoSeleccionado.consecutivo;

                const respuesta = await fetch("../ajax/planos/guardar_coordenadas.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        coordenada_id: idGuardado,
                        pos_x: posX,
                        pos_y: posY
                    })
                });
                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.ok) {
                    throw new Error(resultado.mensaje || "No se pudo guardar la posición.");
                }

                asientosArea = asientosArea.map(asiento =>
                    Number(asiento.ID) === idGuardado
                        ? { ...asiento, pos_x: posX, pos_y: posY }
                        : asiento
                );
                asientosDibujados = asientosArea.filter(tienePos);

                cancelarEdicionPosicion(true);
                renderizarListaAsientos();
                redrawCanvas();

                // Pasar automáticamente al siguiente asiento pendiente.
                const siguiente = asientosArea.find(a => !tienePos(a));
                if (siguiente) {
                    seleccionarAsiento(siguiente.ID);
                    estadoCeldas.textContent =
                        `Asiento ${consecutivoGuardado} guardado. Ahora ubica el asiento ${siguiente.consecutivo}.`;
                } else {
                    estadoCeldas.textContent = "¡Todos los asientos del área están ubicados!";
                }
            } catch (error) {
                mostrarAlerta(error.message);
            } finally {
                btnGuardar.disabled = false;
            }
        });

        // =========================================================
        // CANCELAR EDICIÓN
        // =========================================================
        function cancelarEdicionPosicion(ocultarPanel = true) {
            asientoSeleccionado = null;
            posicionTemporal = null;
            esperandoPosicion = false;
            ultimaCoordenada = null;

            if (ocultarPanel) {
                actualizarPaneles();
                if (!selectArea.value && !modoNuevaArea) {
                    panelDetalles.classList.remove("mobile-active");
                }
            }

            canvas.style.cursor = herramienta === "pintar"
                ? "crosshair"
                : herramienta === "borrar" ? "cell" : "grab";

            renderizarListaAsientos();
            redrawCanvas();
        }

        document.getElementById("btn-cancelar-posicion").addEventListener("click", function () {
            cancelarEdicionPosicion(true);
        });

        // =========================================================
        // CARGA INICIAL DE LA IMAGEN DEL PLANO
        // =========================================================
        img.onload = function () {
            canvas.width = img.naturalWidth || 1000;
            canvas.height = img.naturalHeight || 700;

            scale = 1;
            panX = 0;
            panY = 0;

            redrawCanvas();
            mensajePlano?.classList.add("d-none");
        };

        img.onerror = function () {
            console.error("No se pudo cargar el plano:", rutaPlano);
            mensajePlano?.classList.remove("d-none");
        };

        // Asignar la imagen DESPUÉS de registrar los eventos.
        if (rutaPlano) {
            img.src = rutaPlano + (rutaPlano.includes("?") ? "&" : "?") + "v=" + Date.now();
        }

        establecerHerramienta("mover");
        if (celdas.size) {
            estadoCeldas.textContent = `${celdas.size} celdas cargadas`;
        }

        // Si venimos de guardar un área nueva, la dejamos seleccionada
        // para empezar a ubicar sus asientos.
        try {
            const pendiente = JSON.parse(sessionStorage.getItem("areaNueva") || "null");
            if (pendiente) {
                sessionStorage.removeItem("areaNueva");

                const opcion = Array.from(selectArea.options).find(o =>
                    o.value && (
                        (pendiente.id && o.value === String(pendiente.id)) ||
                        (!pendiente.id && (o.dataset.prefijo || "").toUpperCase() === pendiente.prefijo)
                    )
                );

                if (opcion) {
                    selectArea.value = opcion.value;
                    if (opcion.dataset.color) colorArea.value = opcion.dataset.color;
                    estadoCeldas.textContent =
                        `Área creada con ${pendiente.asientos} asientos. Pulsa "Ubicar" para colocarlos en el plano.`;
                }
            }
        } catch (e) {
            console.error(e);
        }

        if (selectArea.value) {
            selectArea.dispatchEvent(new Event("change"));
        } else {
            renderizarListaAsientos();
        }

        actualizarPaneles();
    });
