document.addEventListener("DOMContentLoaded", function () {
    // Datos dinámicos enviados desde inicio.php
    const secciones = window.DATOS_PLANO || [];
    const asientos = {};
    secciones.forEach(area => {
        asientos[area.id] = area.asientos || [];
    });

    // Elementos
    const canvas = document.getElementById("plano-inicio-canvas");
    if (!canvas) {
        console.error("No se encontró el canvas del plano.");
        return;
    }
    const ctx = canvas.getContext("2d");

    const viewTitle = document.getElementById("view-title");
    const btnBack = document.getElementById("btn-back");
    const dividerBack = document.getElementById("divider-back");
    const defaultInfo = document.getElementById("default-info");
    const selectedInfo = document.getElementById("selected-info");
    const panelDetalles = document.getElementById("panel-detalles");
    const infoSala = document.getElementById("info-sala");
    const infoAsiento = document.getElementById("info-asiento");
    const btnConfirmar = document.getElementById("btn-confirmar");
    const modalConfirmacion = document.getElementById("modal-confirmacion");
    const btnCancelarModal = document.getElementById("btn-cancelar-modal");
    const btnAceptarReserva = document.getElementById("btn-aceptar-reserva");
    const modalSalaTxt = document.getElementById("modal-sala-txt");
    const modalAsientoTxt = document.getElementById("modal-asiento-txt");
    const inputFechaReserva = document.getElementById("fecha-reserva");

    // Configuración
    const gridSize = 10;
    const asientoWidth = 20;
    const asientoHeight = 20;

    let currentView = "general";
    let activeSection = null;
    let asientoSeleccionado = null;
    let scale = 1;
    let panX = 0;
    let panY = 0;
    let isDragging = false;
    let startX = 0;
    let startY = 0;
    let hasMoved = false;
    let animacionFrame = null;

    // Cargar imagen dinámica del plano
    const img = new Image();
    img.onload = function () {
        canvas.width = img.naturalWidth;
        canvas.height = img.naturalHeight;
        redrawCanvas();
    };
    img.onerror = function () {
        console.error("No se pudo cargar la imagen del plano:", img.src);
    };
    if (window.IMAGEN_PLANO) {
        img.src = window.IMAGEN_PLANO;
    } else {
        console.warn("El plano activo todavía no tiene una imagen.");
    }

    function drawRoundedRect(context, x, y, width, height, radius) {
        context.beginPath();
        if (typeof context.roundRect === "function") {
            context.roundRect(x, y, width, height, radius);
        } else {
            context.rect(x, y, width, height);
        }
        context.closePath();
    }

    // Dibujar plano general o asientos del área seleccionada
    function redrawCanvas() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        if (!img.complete || !img.naturalWidth) return;

        ctx.save();
        ctx.translate(panX, panY);
        ctx.scale(scale, scale);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        if (currentView === "general") {
            secciones.forEach(area => {
                if (!area.celdas || !area.celdas.length) return;

                const listaAsientos = asientos[area.id] || [];
                const disponibles = listaAsientos.filter(
                    a => a.estado === "libre"
                ).length;
                const color = area.color || "#4F8FC0";

                // Relleno de todas las celdas
                area.celdas.forEach(celda => {
                    ctx.fillStyle = color + "35";
                    ctx.fillRect(
                        celda.x * gridSize,
                        celda.y * gridSize,
                        gridSize,
                        gridSize
                    );
                });

                // Dibujar únicamente el perímetro exterior
                const celdasSet = new Set(
                    area.celdas.map(c => `${c.x},${c.y}`)
                );
                ctx.beginPath();
                ctx.strokeStyle = color;
                ctx.lineWidth = 2 / scale;

                area.celdas.forEach(celda => {
                    const x = celda.x * gridSize;
                    const y = celda.y * gridSize;

                    if (!celdasSet.has(`${celda.x},${celda.y - 1}`)) {
                        ctx.moveTo(x, y);
                        ctx.lineTo(x + gridSize, y);
                    }
                    if (!celdasSet.has(`${celda.x},${celda.y + 1}`)) {
                        ctx.moveTo(x, y + gridSize);
                        ctx.lineTo(x + gridSize, y + gridSize);
                    }
                    if (!celdasSet.has(`${celda.x - 1},${celda.y}`)) {
                        ctx.moveTo(x, y);
                        ctx.lineTo(x, y + gridSize);
                    }
                    if (!celdasSet.has(`${celda.x + 1},${celda.y}`)) {
                        ctx.moveTo(x + gridSize, y);
                        ctx.lineTo(x + gridSize, y + gridSize);
                    }
                });
                ctx.stroke();

                // Etiquetas
                const minX = Math.min(...area.celdas.map(c => c.x));
                const minY = Math.min(...area.celdas.map(c => c.y));
                const labelX = minX * gridSize + 5;
                const labelY = minY * gridSize + 20;

                ctx.fillStyle = color;
                ctx.textAlign = "left";
                ctx.textBaseline = "alphabetic";
                ctx.font = `bold ${Math.max(12, 16 / scale)}px Arial`;
                ctx.fillText(area.nombre, labelX, labelY);
                ctx.font = `bold ${Math.max(10, 12 / scale)}px Arial`;
                ctx.fillText(`${disponibles} disponibles`, labelX, labelY + 18);
            });
        } else if (currentView === "zoom" && activeSection) {
            const listaAsientos = asientos[activeSection.id] || [];

            listaAsientos.forEach(asiento => {
                // pos_x y pos_y son coordenadas directas sobre la imagen.
                // No se multiplican por gridSize.
                const x = Number(asiento.x);
                const y = Number(asiento.y);

                drawRoundedRect(ctx, x, y, asientoWidth, asientoHeight, 2);

                if (
                    asientoSeleccionado &&
                    Number(asientoSeleccionado.id) === Number(asiento.id)
                ) {
                    ctx.fillStyle = "#3b82f6";
                } else if (asiento.estado === "ocupado") {
                    ctx.fillStyle = "#ef4444";
                } else {
                    ctx.fillStyle = "#10b981";
                }

                ctx.fill();
                ctx.lineWidth = 1 / scale;
                ctx.strokeStyle = "#ffffff";
                ctx.stroke();

                ctx.fillStyle = "#102A43";
                ctx.font = `bold ${Math.max(7, 9 / scale)}px Arial`;
                ctx.textAlign = "center";
                ctx.textBaseline = "middle";
                ctx.fillText(
                    asiento.consecutivo,
                    x + asientoWidth / 2,
                    y + asientoHeight / 2
                );
            });
        }

        ctx.restore();
    }

    // Convertir clic del navegador a coordenadas reales de la imagen
    function getCanvasCoordinates(clientX, clientY) {
        const rect = canvas.getBoundingClientRect();
        const xPos = clientX - rect.left;
        const yPos = clientY - rect.top;

        const hRatio = rect.width / canvas.width;
        const vRatio = rect.height / canvas.height;
        const renderRatio = Math.min(hRatio, vRatio);

        const renderW = canvas.width * renderRatio;
        const renderH = canvas.height * renderRatio;
        const offsetX = (rect.width - renderW) / 2;
        const offsetY = (rect.height - renderH) / 2;

        const canvasRealX = (xPos - offsetX) / renderRatio;
        const canvasRealY = (yPos - offsetY) / renderRatio;
        const imgX = (canvasRealX - panX) / scale;
        const imgY = (canvasRealY - panY) / scale;

        return {
            x: Math.floor(imgX / gridSize),
            y: Math.floor(imgY / gridSize),
            imgX,
            imgY
        };
    }

    async function cargarDisponibilidad(area, fecha) {

        if (!area || !fecha) return false;

        try {

            const params = new URLSearchParams({
                lugar_id: area.id,
                fecha: fecha
            });

            const respuesta = await fetch(
                `${window.URL_OBTENER_DISPONIBILIDAD}?${params.toString()}`,
                {
                    method: "GET",
                    credentials: "same-origin"
                }
            );

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.success) {
                alert(resultado.message || "No se pudo consultar la disponibilidad.");
                return false;
            }

            // Reemplazar los asientos con los datos reales de la fecha
            asientos[area.id] = resultado.asientos;

            // Mantener la referencia actualizada
            if (activeSection && Number(activeSection.id) === Number(area.id)) {
                activeSection = area;
            }

            redrawCanvas();

            return true;

        } catch (error) {

            console.error("Error consultando disponibilidad:", error);
            alert("No fue posible consultar los asientos.");

            return false;
        }
    }

    // Animación de zoom y regreso
    function animarTransicion(targetScale, targetPanX, targetPanY) {
        if (animacionFrame) cancelAnimationFrame(animacionFrame);

        const startScale = scale;
        const startPanX = panX;
        const startPanY = panY;
        const duracion = 400;
        const inicio = performance.now();

        function paso(tiempoActual) {
            const progreso = Math.min((tiempoActual - inicio) / duracion, 1);
            const ease = 1 - Math.pow(1 - progreso, 2);

            scale = startScale + (targetScale - startScale) * ease;
            panX = startPanX + (targetPanX - startPanX) * ease;
            panY = startPanY + (targetPanY - startPanY) * ease;

            redrawCanvas();

            if (progreso < 1) {
                animacionFrame = requestAnimationFrame(paso);
            } else {
                animacionFrame = null;
            }
        }
        animacionFrame = requestAnimationFrame(paso);
    }

    // Abrir área y centrarla
    function abrirArea(area) {
        if (!area || !area.celdas || !area.celdas.length) return;

        currentView = "zoom";
        activeSection = area;

        const fechaActual = inputFechaReserva?.value;

        if (fechaActual) {
            cargarDisponibilidad(area, fechaActual);
        }

        asientoSeleccionado = null;

        if (viewTitle) {
            viewTitle.textContent = `Sala: ${area.nombre} - Seleccione un Asiento`;
        }
        if (btnBack) {
            btnBack.classList.remove("d-none");
            btnBack.style.display = "inline-flex";
        }
        if (dividerBack) {
            dividerBack.classList.remove("d-none");
            dividerBack.style.display = "block";
        }
        if (defaultInfo) defaultInfo.classList.remove("d-none");
        if (selectedInfo) selectedInfo.classList.add("d-none");
        if (panelDetalles) panelDetalles.classList.remove("mobile-active");

        const minX = Math.min(...area.celdas.map(c => c.x));
        const maxX = Math.max(...area.celdas.map(c => c.x));
        const minY = Math.min(...area.celdas.map(c => c.y));
        const maxY = Math.max(...area.celdas.map(c => c.y));

        const centerX = ((minX + maxX + 1) / 2) * gridSize;
        const centerY = ((minY + maxY + 1) / 2) * gridSize;
        const targetScale = 2.8;
        const targetPanX = canvas.width / 2 - centerX * targetScale;
        const targetPanY = canvas.height / 2 - centerY * targetScale;

        animarTransicion(targetScale, targetPanX, targetPanY);
    }

    // =============================================
    // CAMBIAR FECHA DE RESERVA
    // =============================================

    if (inputFechaReserva) {

        inputFechaReserva.addEventListener("change", function () {

            if (!activeSection) return;

            asientoSeleccionado = null;

            defaultInfo.classList.remove("d-none");
            selectedInfo.classList.add("d-none");
            panelDetalles.classList.remove("mobile-active");

            cargarDisponibilidad(activeSection, this.value);
        });
    }

    // Manejar clic sobre área o asiento
    function handleInteraction(clientX, clientY) {
        if (hasMoved) return;

        const coords = getCanvasCoordinates(clientX, clientY);

        if (currentView === "general") {
            const areaSeleccionada = secciones.find(area =>
                area.celdas &&
                area.celdas.some(celda =>
                    Number(celda.x) === coords.x &&
                    Number(celda.y) === coords.y
                )
            );

            if (areaSeleccionada) abrirArea(areaSeleccionada);
            return;
        }

        if (currentView === "zoom" && activeSection) {
            const listaAsientos = asientos[activeSection.id] || [];

            const clickedAsiento = listaAsientos.find(asiento => {
                const x = Number(asiento.x);
                const y = Number(asiento.y);

                return (
                    coords.imgX >= x &&
                    coords.imgX <= x + asientoWidth &&
                    coords.imgY >= y &&
                    coords.imgY <= y + asientoHeight
                );
            });

            if (!clickedAsiento || clickedAsiento.estado === "ocupado") return;

            if (
                asientoSeleccionado &&
                Number(asientoSeleccionado.id) === Number(clickedAsiento.id)
            ) {
                asientoSeleccionado = null;
                if (defaultInfo) defaultInfo.classList.remove("d-none");
                if (selectedInfo) selectedInfo.classList.add("d-none");
                if (panelDetalles) panelDetalles.classList.remove("mobile-active");
            } else {
                asientoSeleccionado = clickedAsiento;
                if (infoSala) infoSala.textContent = activeSection.nombre;
                if (infoAsiento) {
                    infoAsiento.textContent = `Asiento ${clickedAsiento.consecutivo}`;
                }
                if (defaultInfo) defaultInfo.classList.add("d-none");
                if (selectedInfo) selectedInfo.classList.remove("d-none");
                if (panelDetalles) panelDetalles.classList.add("mobile-active");
            }

            redrawCanvas();
        }
    }

    // Arrastrar con mouse
    canvas.style.cursor = "grab";

    canvas.addEventListener("mousedown", function (event) {
        if (event.button !== 0) return;

        isDragging = true;
        hasMoved = false;
        startX = event.clientX;
        startY = event.clientY;
        canvas.style.cursor = "grabbing";
    });

    canvas.addEventListener("mousemove", function (event) {
        if (!isDragging) return;

        const dx = event.clientX - startX;
        const dy = event.clientY - startY;

        if (Math.abs(dx) > 2 || Math.abs(dy) > 2) hasMoved = true;

        const rect = canvas.getBoundingClientRect();
        panX += dx * (canvas.width / rect.width);
        panY += dy * (canvas.height / rect.height);

        startX = event.clientX;
        startY = event.clientY;
        redrawCanvas();
    });

    window.addEventListener("mouseup", function () {
        if (!isDragging) return;
        isDragging = false;
        canvas.style.cursor = "grab";
    });

    // Arrastrar en pantallas táctiles
    canvas.addEventListener("touchstart", function (event) {
        if (event.touches.length !== 1) return;

        isDragging = true;
        hasMoved = false;
        startX = event.touches[0].clientX;
        startY = event.touches[0].clientY;
    }, { passive: true });

    canvas.addEventListener("touchmove", function (event) {
        if (!isDragging || event.touches.length !== 1) return;

        const touch = event.touches[0];
        const dx = touch.clientX - startX;
        const dy = touch.clientY - startY;

        if (Math.abs(dx) > 2 || Math.abs(dy) > 2) hasMoved = true;

        const rect = canvas.getBoundingClientRect();
        panX += dx * (canvas.width / rect.width);
        panY += dy * (canvas.height / rect.height);

        startX = touch.clientX;
        startY = touch.clientY;
        redrawCanvas();
    }, { passive: true });

    canvas.addEventListener("touchend", function () {
        isDragging = false;
    });

    // Clic sobre canvas
    canvas.addEventListener("click", function (event) {
        handleInteraction(event.clientX, event.clientY);
    });

    // Regresar al plano general
    if (btnBack) {
        btnBack.addEventListener("click", function () {
            currentView = "general";
            activeSection = null;
            asientoSeleccionado = null;

            if (viewTitle) {
                viewTitle.textContent = "Plano General - Seleccione una Sección";
            }

            btnBack.classList.add("d-none");
            btnBack.style.display = "none";

            if (dividerBack) {
                dividerBack.classList.add("d-none");
                dividerBack.style.display = "none";
            }

            if (defaultInfo) defaultInfo.classList.remove("d-none");
            if (selectedInfo) selectedInfo.classList.add("d-none");
            if (panelDetalles) panelDetalles.classList.remove("mobile-active");
            if (modalConfirmacion) modalConfirmacion.style.display = "none";

            animarTransicion(1, 0, 0);
        });
    }

    // Abrir modal de confirmación
    if (btnConfirmar) {
        btnConfirmar.addEventListener("click", function () {
            if (!asientoSeleccionado || !activeSection) return;

            if (modalSalaTxt) modalSalaTxt.textContent = activeSection.nombre;
            if (modalAsientoTxt) {
                modalAsientoTxt.textContent = asientoSeleccionado.consecutivo;
            }
            if (modalConfirmacion) modalConfirmacion.style.display = "flex";
        });
    }

    // Cancelar modal
    if (btnCancelarModal) {
        btnCancelarModal.addEventListener("click", function () {
            if (modalConfirmacion) modalConfirmacion.style.display = "none";
        });
    }

    // =============================================
    // GUARDAR RESERVA
    // =============================================

    if (btnAceptarReserva) {

        btnAceptarReserva.addEventListener("click", async function () {

            if (!asientoSeleccionado || !activeSection) {
                alert("Selecciona un asiento primero.");
                return;
            }

            const fecha = inputFechaReserva?.value;
            console.log("Fecha que se enviará:", fecha);

            if (!fecha) {
                alert("Selecciona una fecha para reservar.");
                return;
            }

            const datos = new FormData();

            datos.append("coordenada_id", asientoSeleccionado.id);
            datos.append("fecha", fecha);
            datos.append("csrf_token", window.TOKEN_CSRF);

            btnAceptarReserva.disabled = true;
            btnAceptarReserva.textContent = "Guardando...";

            try {

                const respuesta = await fetch(window.URL_GUARDAR_RESERVA, {
                    method: "POST",
                    body: datos,
                    credentials: "same-origin"
                });

                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.success) {
                    alert(resultado.message || "No se pudo realizar la reserva.");
                    return;
                }

                alert(resultado.message);

                // Cerrar modal
                if (modalConfirmacion) {
                    modalConfirmacion.style.display = "none";
                }

                // Limpiar selección
                asientoSeleccionado = null;

                if (defaultInfo) defaultInfo.classList.remove("d-none");
                if (selectedInfo) selectedInfo.classList.add("d-none");
                if (panelDetalles) panelDetalles.classList.remove("mobile-active");

                // Actualizar disponibilidad desde la base de datos
                await cargarDisponibilidad(activeSection, fecha);

            } catch (error) {

                console.error("Error al guardar reserva:", error);
                alert("Ocurrió un error de comunicación con el servidor.");

            } finally {

                btnAceptarReserva.disabled = false;
                btnAceptarReserva.textContent = "Confirmar reserva";
            }

        });
    }

});
