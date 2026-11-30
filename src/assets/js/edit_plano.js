document.addEventListener("DOMContentLoaded", function () {
    // Alertas centralizadas con SweetAlert2
    function mostrarAlerta(mensaje, icono = "info", titulo = "") {
        if (typeof Swal === "undefined") {
            console.error("SweetAlert2 no está cargado.", mensaje);
            return;
        }

        Swal.fire({
            icon: icono,
            title: titulo,
            text: mensaje,
            confirmButtonText: "Aceptar"
        });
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

    const btnZoomIn = document.getElementById("btn-zoom-in");
    const btnZoomOut = document.getElementById("btn-zoom-out");
    const btnZoomReset = document.getElementById("btn-zoom-reset");
    const zoomLevelText = document.getElementById("zoom-level");

    const img = new Image();
    const inputPlano = document.getElementById("input-plano");
    const btnSubirPlano = document.getElementById("btn-subir-plano");
    const mensajePlano = document.getElementById("mensaje-plano");

    const planoId = window.planoEditorConfig.planoId;
    const rutaPlano = window.planoEditorConfig.rutaPlano;

    const selectArea = document.getElementById("area-pintar");
    const colorArea = document.getElementById("color-area");
    const estadoCeldas = document.getElementById("estado-celdas");

    const gridSize = 10;
    let ultimaCoordenada = null;
    const celdas = new Map();
    const celdasIniciales = window.planoEditorConfig.celdasGuardadas;
    celdasIniciales.forEach(c => {
        celdas.set(`${c.celda_x},${c.celda_y}`, Number(c.lugar_id));
    });

    // El relleno solo se muestra mientras se está editando la zona.
    // Al guardar, queda visible únicamente el contorno.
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

    // Variables de zoom y desplazamiento.
    let scale = 1;
    let panX = 0;
    let panY = 0;
    let isDragging = false;
    let startX = 0;
    let startY = 0;
    let hasMoved = false;

    // =========================================================
    // CONTROL DE PANELES (lado izquierdo)
    // =========================================================
    function actualizarPaneles() {
        const hayArea = !!selectArea.value;

        defaultInfo.classList.toggle("d-none", hayArea || !!asientoSeleccionado);
        bloqueAsientos.classList.toggle("d-none", !hayArea);
        selectedInfo.classList.toggle("d-none", !asientoSeleccionado);

        if (hayArea) {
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
    // CARGA DE IMAGEN DEL PLANO
    // =========================================================
    if (rutaPlano) {
        img.src = rutaPlano + (rutaPlano.includes("?") ? "&" : "?") + "v=" + Date.now();
    }

    if (btnSubirPlano && inputPlano) {
        btnSubirPlano.addEventListener("click", () => inputPlano.click());

        inputPlano.addEventListener("change", async () => {
            const archivo = inputPlano.files[0];
            if (!archivo) return;

            if (!planoId) {
                mostrarAlerta("Primero registra un plano en la tabla planos.", "warning", "Plano no registrado");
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
                mostrarAlerta(error.message, "error", "Ocurrió un error");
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
        if (x < 0 || y < 0 || x * gridSize >= canvas.width || y * gridSize >= canvas.height) {
            return;
        }

        const key = `${x},${y}`;

        if (herramienta === "pintar" && selectArea.value) {
            celdas.set(key, Number(selectArea.value));
            mostrarRelleno = true;
        }

        if (herramienta === "borrar") {
            celdas.delete(key);
            mostrarRelleno = true;
        }

        redrawCanvas();
    }

    document.getElementById("btn-pintar")?.addEventListener("click", () => {
        if (!selectArea.value) {
            mostrarAlerta("Selecciona primero un área.", "warning", "Área requerida");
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
            asientosDibujados = asientosArea.filter(asiento =>
                Number(asiento.pos_x) !== 0 || Number(asiento.pos_y) !== 0
            );

            renderizarListaAsientos();
            redrawCanvas();
        } catch (error) {
            console.error(error);
            mostrarAlerta(error.message, "error", "Ocurrió un error");
        }
    }

    selectArea.addEventListener("change", async () => {
        const opt = selectArea.options[selectArea.selectedIndex];

        if (opt && opt.dataset.color) {
            colorArea.value = opt.dataset.color;
        }

        // Al cambiar de área cancelamos cualquier edición en curso.
        cancelarEdicionPosicion(false);
        actualizarPaneles();
        await cargarAsientosArea(selectArea.value);
    });

    // =========================================================
    // LISTA DE ASIENTOS Y SELECCIÓN
    // =========================================================
    function renderizarListaAsientos() {
        if (!listaAsientos) return;

        if (!selectArea.value) {
            listaAsientos.innerHTML = "";
            return;
        }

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
            const tienePosicion =
                Number(asiento.pos_x) !== 0 || Number(asiento.pos_y) !== 0;

            const item = document.createElement("div");
            item.className = "d-flex align-center justify-space-between border rounded pa-2";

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
            item.append(informacion, acciones);
            listaAsientos.appendChild(item);
        });
    }

    listaAsientos?.addEventListener("click", function (event) {
        const boton = event.target.closest('[data-accion="seleccionar"]');
        if (!boton) return;

        const id = Number(boton.dataset.id);
        asientoSeleccionado = asientosArea.find(asiento => Number(asiento.ID) === id);
        if (!asientoSeleccionado) return;

        establecerHerramienta("mover");
        esperandoPosicion = true;
        posicionTemporal = null;
        ultimaCoordenada = null;

        textX.value = asientoSeleccionado.pos_x;
        textY.value = asientoSeleccionado.pos_y;

        actualizarPaneles();
        panelDetalles.classList.add("mobile-active");

        canvas.style.cursor = "crosshair";
        redrawCanvas();
    });

    // =========================================================
    // COLOR DEL ÁREA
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
            mostrarAlerta(error.message, "error", "Ocurrió un error");
        }
    });

    // =========================================================
    // GUARDAR LAS CELDAS DEL PLANO
    // =========================================================
    document.getElementById("btn-guardar-celdas").addEventListener("click", async () => {
        if (!planoId) {
            mostrarAlerta("No hay un plano activo.", "warning", "Plano no disponible");
            return;
        }

        const celdasEnviar = Array.from(celdas, ([key, lugar_id]) => {
            const [celda_x, celda_y] = key.split(",").map(Number);
            return { lugar_id, celda_x, celda_y };
        });

        const btn = document.getElementById("btn-guardar-celdas");
        btn.disabled = true;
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

            // Una vez guardada la zona, ocultamos el relleno y dejamos el borde.
            mostrarRelleno = false;
            redrawCanvas();

            mostrarAlerta("Ahora puedes seleccionar y ubicar los asientos.", "success", "¡Zona guardada correctamente!");
        } catch (error) {
            estadoCeldas.textContent = "Error al guardar";
            mostrarAlerta(error.message, "error", "Ocurrió un error");
        } finally {
            btn.disabled = false;
        }
    });

    // =========================================================
    // DIBUJAR EL CANVAS
    // =========================================================
    function redrawCanvas() {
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

        // Mientras se edita, mostrar el relleno con el color seleccionado.
        // Después de guardar, mostrar solamente el contorno.
        if (mostrarRelleno) {
            celdas.forEach((lugarId, key) => {
                const [cx, cy] = key.split(",").map(Number);
                ctx.fillStyle = coloresLugar[lugarId] || "#4F8FC0";
                ctx.globalAlpha = 0.38;
                ctx.fillRect(cx * gridSize, cy * gridSize, gridSize, gridSize);
            });
        }

        // Contornos de las áreas (el área seleccionada se resalta con línea más gruesa).
        ctx.globalAlpha = 1;
        celdas.forEach((lugarId, key) => {
            const [cx, cy] = key.split(",").map(Number);
            ctx.strokeStyle = coloresLugar[lugarId] || "#4F8FC0";
            ctx.lineWidth = (Number(lugarId) === Number(selectArea.value) ? 4 : 2) / scale;

            const x = cx * gridSize;
            const y = cy * gridSize;
            const mismoLugar = (nx, ny) => celdas.get(`${nx},${ny}`) === lugarId;

            ctx.beginPath();
            if (!mismoLugar(cx, cy - 1)) {
                ctx.moveTo(x, y);
                ctx.lineTo(x + gridSize, y);
            }
            if (!mismoLugar(cx + 1, cy)) {
                ctx.moveTo(x + gridSize, y);
                ctx.lineTo(x + gridSize, y + gridSize);
            }
            if (!mismoLugar(cx, cy + 1)) {
                ctx.moveTo(x, y + gridSize);
                ctx.lineTo(x + gridSize, y + gridSize);
            }
            if (!mismoLugar(cx - 1, cy)) {
                ctx.moveTo(x, y);
                ctx.lineTo(x, y + gridSize);
            }
            ctx.stroke();
        });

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

    // Botones de zoom.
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

        // Cuando se está ubicando un asiento, no iniciar desplazamiento.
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

        // Clic en una zona pintada => seleccionar su área y mostrar sus asientos.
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

        posicionTemporal = {
            pos_x: Math.round(coords.imgX),
            pos_y: Math.round(coords.imgY)
        };

        textX.value = posicionTemporal.pos_x;
        textY.value = posicionTemporal.pos_y;

        ultimaCoordenada = { x: coords.x, y: coords.y };
        redrawCanvas();
    });

    // Si el usuario modifica manualmente X/Y, tomamos esos valores como posición pendiente.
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
    // GUARDAR POSICIÓN DEL ASIENTO
    // =========================================================
    document.getElementById("btn-guardar-posicion").addEventListener("click", async function () {
        if (!asientoSeleccionado) {
            mostrarAlerta("Primero selecciona un asiento.", "warning", "Asiento requerido");
            return;
        }

        const posX = Number(textX.value);
        const posY = Number(textY.value);

        if (
            textX.value === "" || textY.value === "" ||
            !Number.isFinite(posX) || !Number.isFinite(posY) ||
            posX < 0 || posY < 0 ||
            posX > canvas.width || posY > canvas.height
        ) {
            mostrarAlerta("Selecciona una posición válida en el plano.", "warning", "Posición no válida");
            return;
        }

        const btnGuardar = document.getElementById("btn-guardar-posicion");
        btnGuardar.disabled = true;

        try {
            const respuesta = await fetch("../ajax/planos/guardar_coordenadas.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    coordenada_id: asientoSeleccionado.ID,
                    pos_x: posX,
                    pos_y: posY
                })
            });
            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.ok) {
                throw new Error(resultado.mensaje || "No se pudo guardar la posición.");
            }

            asientosArea = asientosArea.map(asiento => {
                if (Number(asiento.ID) === Number(asientoSeleccionado.ID)) {
                    return { ...asiento, pos_x: posX, pos_y: posY };
                }
                return asiento;
            });

            asientosDibujados = asientosArea.filter(asiento =>
                Number(asiento.pos_x) !== 0 || Number(asiento.pos_y) !== 0
            );

            cancelarEdicionPosicion(true);
            renderizarListaAsientos();
            redrawCanvas();
            mostrarAlerta("La posición del asiento se actualizó correctamente.", "success", "¡Guardado correctamente!");
        } catch (error) {
            mostrarAlerta(error.message, "error", "Ocurrió un error");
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
            if (!selectArea.value) panelDetalles.classList.remove("mobile-active");
        }

        canvas.style.cursor = herramienta === "pintar"
            ? "crosshair"
            : herramienta === "borrar" ? "cell" : "grab";

        redrawCanvas();
    }

    document.getElementById("btn-cancelar-posicion").addEventListener("click", function () {
        cancelarEdicionPosicion(true);
    });

    // =========================================================
    // INICIALIZACIÓN
    // =========================================================
    img.onload = function () {
        canvas.width = img.naturalWidth || 1000;
        canvas.height = img.naturalHeight || 700;
        redrawCanvas();
        mensajePlano?.classList.add("d-none");
    };

    img.onerror = function () {
        mensajePlano?.classList.remove("d-none");
    };

    establecerHerramienta("mover");
    if (celdas.size) {
        estadoCeldas.textContent = `${celdas.size} celdas cargadas`;
    }

    // Si ya hay un área seleccionada al cargar la página, consultar sus asientos.
    if (selectArea.value) {
        cargarAsientosArea(selectArea.value);
    } else {
        renderizarListaAsientos();
    }
    actualizarPaneles();
});
