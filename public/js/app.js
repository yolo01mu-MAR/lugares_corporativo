import { LUGARES, LUGARES_POR_ID, PLANO, ZONAS } from './lugares.js';

const SVG_NS = 'http://www.w3.org/2000/svg';
const MARGEN_LUGAR = 7;          // separación visual entre lugares contiguos (px del plano)
const ZOOM_MIN = 1;
const ZOOM_MAX = 4;
const REFRESCO_RESERVAS_MS = 20_000;
const REFRESCO_ESTADO_MS = 60_000;

const $ = (sel) => document.querySelector(sel);

const st = {
  servidor: null,          // respuesta de /api/estado
  desfaseReloj: 0,         // hora del servidor - hora del navegador
  fecha: null,             // fecha elegida (YYYY-MM-DD)
  reservas: new Map(),     // lugar -> { usuarioId, nombre }
  cargadas: false,
  seleccionado: null,
  abrirTarjeta: false,     // la tarjeta del lugar se abre solo cuando la persona toca un lugar
  zoom: 1,
  ocupado: false,
};

// ---------------------------------------------------------------------------
// Utilidades

function h(etiqueta, attrs = {}, ...hijos) {
  const el = document.createElement(etiqueta);
  for (const [k, v] of Object.entries(attrs)) {
    if (v === false || v == null) continue;
    if (k === 'class') el.className = v;
    else if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
    else el.setAttribute(k, v === true ? '' : v);
  }
  for (const hijo of hijos.flat()) {
    if (hijo == null || hijo === false) continue;
    el.append(hijo instanceof Node ? hijo : document.createTextNode(String(hijo)));
  }
  return el;
}

function s(etiqueta, attrs = {}) {
  const el = document.createElementNS(SVG_NS, etiqueta);
  for (const [k, v] of Object.entries(attrs)) el.setAttribute(k, v);
  return el;
}

async function api(ruta, { metodo = 'GET', cuerpo } = {}) {
  const resp = await fetch(ruta.replace(/^\//, ''), {
    method: metodo,
    credentials: 'same-origin',
    headers: { 'Accept': 'application/json', ...(cuerpo ? { 'Content-Type': 'application/json' } : {}) },
    cache: 'no-store',
    body: cuerpo ? JSON.stringify(cuerpo) : undefined,
  });
  let datos = null;
  try { datos = await resp.json(); } catch { /* sin cuerpo */ }
  if (!resp.ok) {
    const e = new Error(datos?.error || `Error ${resp.status}`);
    e.status = resp.status;
    e.codigo = datos?.codigo;
    throw e;
  }
  return datos;
}

const fmtDia = new Intl.DateTimeFormat('es-MX', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' });
const fmtDiaCorto = new Intl.DateTimeFormat('es-MX', { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });
const diaLargo = (f) => fmtDia.format(new Date(`${f}T12:00:00Z`));
const diaCorto = (f) => fmtDiaCorto.format(new Date(`${f}T12:00:00Z`)).replace(/\./g, '').replace(',', '');

function sumarDias(fecha, n) {
  const d = new Date(`${fecha}T00:00:00Z`);
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}

function relativo(fecha) {
  if (!st.servidor) return '';
  if (fecha === st.servidor.hoy) return 'Hoy';
  if (fecha === sumarDias(st.servidor.hoy, 1)) return 'Mañana';
  return '';
}

const horaLiberacion = () => `${st.servidor?.horaLiberacion ?? 12}:00`;
const ahoraServidor = () => Date.now() + st.desfaseReloj;

function faltante(iso) {
  const ms = Date.parse(iso) - ahoraServidor();
  if (ms <= 0) return 'ahora';
  const min = Math.ceil(ms / 60_000);
  const horas = Math.floor(min / 60);
  const resto = min % 60;
  if (horas === 0) return `en ${resto} min`;
  return resto ? `en ${horas} h ${resto} min` : `en ${horas} h`;
}

function iniciales(nombre) {
  return nombre.split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0].toUpperCase()).join('');
}

let temporizadorAviso;
function aviso(texto, tipo = '') {
  const el = $('#aviso');
  el.textContent = texto;
  el.className = `aviso ${tipo}`;
  el.hidden = false;
  clearTimeout(temporizadorAviso);
  temporizadorAviso = setTimeout(() => { el.hidden = true; }, 4500);
}

// ---------------------------------------------------------------------------
// Estado del servidor

async function cargarEstado() {
  const antes = Date.now();
  const datos = await api('/api/estado');
  const catalogo = await api('/api/lugares');
  const src = catalogo.version ? 'api/plano?v='+catalogo.version : 'img/plano.png';
  const cambiado = PLANO.src !== src || JSON.stringify(LUGARES) !== JSON.stringify(catalogo.items);
  PLANO.src = src;
  LUGARES.splice(0,LUGARES.length,...catalogo.items);
  LUGARES_POR_ID.clear();
  for(const l of LUGARES) { LUGARES_POR_ID.set(l.id,l); ZONAS[l.zona] ??= {nombre:`Zona ${l.zona}`,descripcion:`Zona ${l.zona}`}; }
  if(cambiado && elementosLugar.size) { st.seleccionado=null; construirPlano(); }
  st.desfaseReloj = Date.parse(datos.ahora) - (antes + Date.now()) / 2;
  st.servidor = datos;
  const abiertas = datos.fechas.map((f) => f.fecha);
  if (!abiertas.includes(st.fecha)) {
    st.fecha = abiertas[0] ?? null;
    st.reservas = new Map();
    st.cargadas = false;
    st.seleccionado = null;
  }
  return datos;
}

async function cargarReservas() {
  if (!st.fecha) return;
  const fecha = st.fecha;
  const datos = await api(`/api/reservas?fecha=${encodeURIComponent(fecha)}`);
  if (fecha !== st.fecha) return; // el usuario cambió de fecha mientras cargaba
  st.reservas = new Map(datos.reservas.map((r) => [r.lugar, r]));
  st.cargadas = true;
}

function miReserva(fecha = st.fecha) {
  return st.servidor?.misReservas.find((r) => r.fecha === fecha) ?? null;
}

function estadoLugar(id) {
  if (!st.cargadas) return 'cerrado';
  const r = st.reservas.get(id);
  if (!r) return LUGARES_POR_ID.get(id)?.estado === 'DISPONIBLE' ? 'libre' : 'mantenimiento';
  return r.usuarioId === st.servidor.usuario.id ? 'mio' : 'ocupado';
}

async function refrescar({ estado = true } = {}) {
  try {
    if (estado) await cargarEstado();
    if (!st.servidor?.usuario) return mostrarAcceso();
    await cargarReservas();
    pintarApp();
  } catch (e) {
    manejarError(e, { silencioso: true });
  }
}

function manejarError(e, { silencioso = false } = {}) {
  if (e.codigo === 'SIN_SESION') {
    st.servidor && (st.servidor.usuario = null);
    mostrarAcceso();
    aviso('Tu sesión expiró. Vuelve a iniciar sesión.', 'error');
    return;
  }
  if (silencioso && !e.codigo) return; // fallo de red momentáneo: se reintenta en el siguiente ciclo
  aviso(e.message || 'Algo salió mal. Intenta de nuevo.', 'error');
}

// ---------------------------------------------------------------------------
// Acceso

function reglasTexto() {
  const hl = horaLiberacion();
  const anticipada = st.servidor?.reservarMananaAntes ?? true;
  return [
    'Reservas para hoy o mañana: máximo +1 día de anticipación.',
    'Un lugar por persona por día. Puedes cambiarlo cuando quieras.',
    'Al reservar, el lugar se bloquea y nadie más puede elegirlo.',
    `Todas las reservas se liberan automáticamente a las ${hl} del día reservado.`,
    anticipada ? null : `La fecha de mañana se abre a las ${hl}.`,
  ].filter(Boolean);
}

function mostrarAcceso() {
  $('#cargando').hidden = true;
  $('#vista-app').hidden = true;
  $('#vista-acceso').hidden = false;
  detenerRefresco();
  $('#campo-codigo').hidden = false;
  $('#reglas-acceso').replaceChildren(...reglasTexto().map((t) => h('li', {}, t)));
}

function cambiarPestana(cual) {
  const login = cual === 'login';
  $('#tab-login').setAttribute('aria-selected', String(login));
  $('#tab-registro').setAttribute('aria-selected', String(!login));
  $('#form-login').hidden = !login;
  $('#form-registro').hidden = login;
  (login ? $('#form-login') : $('#form-registro')).querySelector('input').focus();
}

async function enviarAcceso(evento, ruta) {
  evento.preventDefault();
  const form = evento.currentTarget;
  const error = form.querySelector('.form-error');
  const boton = form.querySelector('button[type="submit"]');
  const datos = Object.fromEntries(new FormData(form));
  error.hidden = true;
  boton.disabled = true;
  try {
    await api(ruta, { metodo: 'POST', cuerpo: datos });
    form.reset();
    await cargarEstado();
    await mostrarApp();
  } catch (e) {
    error.textContent = e.message;
    error.hidden = false;
  } finally {
    boton.disabled = false;
  }
}

// ---------------------------------------------------------------------------
// Aplicación

let planoListo = false;

async function mostrarApp() {
  $('#cargando').hidden = true;
  $('#vista-acceso').hidden = true;
  $('#vista-app').hidden = false;
  const u = st.servidor.usuario;
  $('#nombre-usuario').textContent = u.nombre;
  $('#nav-admin').hidden = !u.esAdmin;
  $('#avatar').textContent = iniciales(u.nombre);
  $('#reglas-app').replaceChildren(...reglasTexto().map((t) => h('li', {}, t)));
  if (!planoListo) {
    construirPlano();
    planoListo = true;
  }
  ajustarZoom(zoomInicial(), false);
  await cargarReservas().catch((e) => manejarError(e));
  pintarApp();
  const mia = miReserva();
  if (mia) {
    seleccionar(mia.lugar, { abrir: false });
    centrarEn(mia.lugar);
  }
  iniciarRefresco();
}

function pintarApp() {
  pintarFechas();
  pintarMiLugar();
  pintarSeleccion();
  pintarLugares();
  pintarZonas();
}

function pintarFechas() {
  const { hoy, fechas } = st.servidor;
  const abiertas = new Map(fechas.map((f) => [f.fecha, f]));
  const candidatas = [hoy, sumarDias(hoy, 1)];
  $('#fechas').replaceChildren(
    ...candidatas.map((fecha) => {
      const abierta = abiertas.has(fecha);
      const mia = miReserva(fecha);
      let detalle;
      if (!abierta) detalle = fecha === hoy ? `Liberado a las ${horaLiberacion()}` : `Abre a las ${horaLiberacion()}`;
      else detalle = mia ? `Tu lugar: ${mia.lugar}` : 'Sin reservar';
      return h(
        'button',
        {
          type: 'button',
          class: 'fecha',
          role: 'radio',
          'aria-checked': String(fecha === st.fecha),
          disabled: !abierta,
          onclick: () => elegirFecha(fecha),
        },
        h('span', { class: 'fecha-rel' }, relativo(fecha)),
        h('span', { class: 'fecha-dia' }, diaCorto(fecha)),
        h('span', { class: 'fecha-estado' }, detalle),
      );
    }),
  );
  $('#nota-ventana').textContent = `Puedes reservar con máximo un día de anticipación. Las reservas se liberan a las ${horaLiberacion()}.`;
}

async function elegirFecha(fecha) {
  if (fecha === st.fecha) return;
  st.fecha = fecha;
  st.cargadas = false;
  st.seleccionado = null;
  st.abrirTarjeta = false;
  pintarApp();
  try {
    await cargarReservas();
  } catch (e) {
    manejarError(e);
  }
  const mia = miReserva();
  if (mia) {
    st.seleccionado = mia.lugar;
    st.abrirTarjeta = false;
  }
  pintarApp();
}

function datosFecha(fecha = st.fecha) {
  return st.servidor.fechas.find((f) => f.fecha === fecha);
}

function pintarMiLugar() {
  const tarjeta = $('#tarjeta-mi-lugar');
  const fecha = st.fecha;
  if (!fecha) {
    tarjeta.replaceChildren(h('p', { class: 'nota' }, 'No hay fechas abiertas para reservar en este momento.'));
    return;
  }
  const mia = miReserva(fecha);
  const rel = relativo(fecha).toLowerCase();
  const dia = `${rel ? `${rel}, ` : ''}${diaLargo(fecha)}`;
  const libera = datosFecha(fecha)?.seLibera;
  const otra = st.servidor.misReservas.find((r) => r.fecha !== fecha);

  const hijos = [h('h2', { class: 'tarjeta-titulo' }, 'Tu lugar')];
  if (mia) {
    const lugar = LUGARES_POR_ID.get(mia.lugar);
    hijos.push(
      h('div', { class: 'mi-lugar' },
        h('span', { class: 'chip-lugar' }, mia.lugar),
        h('div', { class: 'mi-lugar-texto' },
          h('strong', {}, `Reservado para ${dia}`),
          h('span', {}, ZONAS[lugar.zona].nombre),
        ),
      ),
      h('div', { class: 'acciones' },
        h('button', { type: 'button', class: 'btn btn-secundario', onclick: () => { seleccionar(mia.lugar, { abrir: false }); centrarEn(mia.lugar); } }, 'Ver en el plano'),
        h('button', { type: 'button', class: 'btn btn-peligro', disabled: st.ocupado, onclick: () => cancelar() }, 'Cancelar'),
      ),
    );
  } else {
    hijos.push(
      h('div', { class: 'mi-lugar' },
        h('span', { class: 'chip-lugar vacio', 'aria-hidden': 'true' }, '?'),
        h('div', { class: 'mi-lugar-texto' },
          h('strong', {}, `Sin lugar para ${dia}`),
          h('span', {}, 'Elige un lugar verde en el plano.'),
        ),
      ),
    );
  }
  if (libera) {
    hijos.push(
      h('p', { class: 'cuenta-regresiva', 'data-libera': libera },
        `Se libera ${diaCorto(fecha)} a las ${horaLiberacion()} (${faltante(libera)}).`),
    );
  }
  if (otra) {
    hijos.push(h('p', { class: 'nota' }, `También tienes ${otra.lugar} para ${relativo(otra.fecha).toLowerCase() || diaCorto(otra.fecha)}.`));
  }
  tarjeta.replaceChildren(...hijos);
}

function seleccionar(id, { abrir = true } = {}) {
  st.seleccionado = id;
  st.abrirTarjeta = Boolean(id) && abrir;
  pintarSeleccion();
  pintarLugares();
}

function pintarSeleccion() {
  const tarjeta = $('#tarjeta-seleccion');
  const id = st.seleccionado;
  if (!id || !st.cargadas || !st.abrirTarjeta) {
    tarjeta.hidden = true;
    return;
  }
  const lugar = LUGARES_POR_ID.get(id);
  const zona = ZONAS[lugar.zona];
  const estado = estadoLugar(id);
  const mia = miReserva();
  const reserva = st.reservas.get(id);
  const dia = diaCorto(st.fecha);

  const cerrar = h('button', { type: 'button', class: 'btn btn-fantasma', onclick: () => seleccionar(null) }, 'Cerrar');
  let chip;
  let titulo;
  let detalle;
  const acciones = [];

  if (estado === 'libre') {
    chip = h('span', { class: 'chip-lugar libre' }, id);
    titulo = 'Disponible';
    detalle = mia ? `Si te cambias, se liberará tu lugar ${mia.lugar}.` : `${zona.nombre} · ${dia}`;
    acciones.push(
      h('button', { type: 'button', class: 'btn btn-primario', disabled: st.ocupado, onclick: () => reservar(id) },
        mia ? `Cambiarme a ${id}` : `Reservar ${id}`),
    );
  } else if (estado === 'mantenimiento') {
    chip=h('span',{class:'chip-lugar'},id); titulo='No disponible'; detalle='Mantenimiento o revisión del plano';
  } else if (estado === 'mio') {
    chip = h('span', { class: 'chip-lugar' }, id);
    titulo = 'Es tu lugar';
    detalle = `${zona.nombre} · ${dia}`;
    acciones.push(h('button', { type: 'button', class: 'btn btn-peligro', disabled: st.ocupado, onclick: () => cancelar() }, 'Cancelar reserva'));
  } else {
    chip = h('span', { class: 'chip-lugar ocupado' }, id);
    titulo = `Ocupado por ${reserva?.nombre || 'otra persona'}`;
    detalle = `${zona.nombre} · ${dia}`;
    if (st.servidor.usuario.esAdmin) {
      acciones.push(h('button', { type: 'button', class: 'btn btn-peligro', disabled: st.ocupado, onclick: () => liberarAdmin(id) }, 'Liberar (admin)'));
    }
  }
  acciones.push(cerrar);

  tarjeta.replaceChildren(
    h('h2', { class: 'tarjeta-titulo' }, 'Lugar seleccionado'),
    h('div', { class: 'mi-lugar' }, chip, h('div', { class: 'mi-lugar-texto' }, h('strong', {}, titulo), h('span', {}, detalle))),
    h('div', { class: 'acciones' }, acciones),
  );
  tarjeta.hidden = false;
}

function pintarZonas() {
  const porZona = new Map(Object.keys(ZONAS).map((z) => [z, { total: 0, ocupados: 0, mio: 0 }]));
  for (const l of LUGARES) {
    const c = porZona.get(l.zona);
    c.total++;
    const e = estadoLugar(l.id);
    if (e === 'ocupado' || e === 'mantenimiento') c.ocupados++;
    if (e === 'mio') c.mio++;
  }
  $('#zonas').replaceChildren(
    ...[...porZona].map(([z, c]) => {
      const libres = c.total - c.ocupados - c.mio;
      const barra = h('span', { class: 'zona-barra', 'aria-hidden': 'true' });
      const ocup = h('span');
      ocup.style.width = `${(c.ocupados / c.total) * 100}%`;
      const mia = h('span', { class: 'mia' });
      mia.style.width = `${(c.mio / c.total) * 100}%`;
      barra.append(mia, ocup);
      return h('li', {},
        h('button', { type: 'button', class: 'zona', onclick: () => irAZona(z), title: ZONAS[z].descripcion },
          h('span', { class: 'zona-nombre' }, ZONAS[z].nombre),
          h('span', { class: 'zona-libres' }, st.cargadas ? `${libres} de ${c.total} libres` : `${c.total} lugares`),
          barra,
        ),
      );
    }),
  );

  const tot = { libre: 0, ocupado: 0, mio: 0 };
  for (const l of LUGARES) {
    const e = estadoLugar(l.id);
    if (e in tot) tot[e]++;
  }
  $('#leyenda').replaceChildren(
    h('li', {}, h('span', { class: 'muestra libre' }), 'Libres ', h('b', {}, st.cargadas ? tot.libre : '–')),
    h('li', {}, h('span', { class: 'muestra ocupado' }), 'Ocupados ', h('b', {}, st.cargadas ? tot.ocupado : '–')),
    h('li', {}, h('span', { class: 'muestra mio' }), 'Tu lugar'),
  );
}

// ---------------------------------------------------------------------------
// Acciones

async function conBloqueo(fn) {
  if (st.ocupado) return;
  st.ocupado = true;
  pintarSeleccion();
  pintarMiLugar();
  try {
    await fn();
  } catch (e) {
    manejarError(e);
  } finally {
    try {
      await cargarEstado();
      await cargarReservas();
    } catch (e) {
      manejarError(e, { silencioso: true });
    }
    st.ocupado = false;
    pintarApp();
  }
}

function reservar(id) {
  const fecha = st.fecha;
  return conBloqueo(async () => {
    const r = await api(`/api/reservas/${fecha}`, { metodo: 'PUT', cuerpo: { lugar: id } });
    st.seleccionado = r.lugar;
    st.abrirTarjeta = false;
    aviso(r.anterior
      ? `Listo: cambiaste de ${r.anterior} a ${r.lugar} para ${diaCorto(fecha)}.`
      : `Listo: ${r.lugar} es tuyo para ${diaCorto(fecha)}.`, 'ok');
  });
}

function cancelar() {
  const fecha = st.fecha;
  return conBloqueo(async () => {
    const r = await api(`/api/reservas/${fecha}`, { metodo: 'DELETE' });
    aviso(`Liberaste ${r.lugar} para ${diaCorto(fecha)}.`);
    st.seleccionado = null;
  });
}

function liberarAdmin(id) {
  const fecha = st.fecha;
  if (!confirm(`¿Liberar ${id} para ${diaCorto(fecha)}? La persona perderá su reserva.`)) return;
  return conBloqueo(async () => {
    window.location.href='admin.html'; return;
    aviso(`${id} quedó libre.`);
  });
}

async function salir() {
  try { await api('/api/logout', { metodo: 'POST' }); } catch { /* da igual */ }
  st.servidor.usuario = null;
  st.seleccionado = null;
  mostrarAcceso();
}

// ---------------------------------------------------------------------------
// Plano (imagen del layout + capa SVG con los lugares)

const elementosLugar = new Map();
let navegacionPreparada=false;

function construirPlano() {
  const svg = $('#plano');
  svg.replaceChildren(); elementosLugar.clear();
  svg.setAttribute('viewBox', `0 0 ${PLANO.ancho} ${PLANO.alto}`);
  svg.append(s('image', { href: PLANO.src, x: 0, y: 0, width: PLANO.ancho, height: PLANO.alto }));
  for (const l of LUGARES) {
    const x = l.x + MARGEN_LUGAR;
    const y = l.y + MARGEN_LUGAR;
    const w = Math.max(1,l.w - MARGEN_LUGAR * 2);
    const alto = Math.max(1,l.h - MARGEN_LUGAR * 2);
    const g = s('g', { class: 'lugar cerrado', tabindex: '0', role: 'button', 'data-id': l.id });
    const titulo = s('title');
    g.append(
      titulo,
      s('rect', { class: 'anillo', x: x - 6, y: y - 6, width: w + 12, height: alto + 12, rx: 20 }),
      s('rect', { class: 'fondo', x, y, width: w, height: alto, rx: 14 }),
      s('rect', { class: 'pastilla', x: x + 8, y: y + 8, width: 92, height: 46, rx: 23 }),
    );
    const t = s('text', { class: 'etiqueta', x: x + 54, y: y + 32, 'text-anchor': 'middle' });
    t.textContent = l.id;
    g.append(t);
    g.addEventListener('click', () => {
      if (arrastre.movido) return;
      seleccionar(l.id);
    });
    g.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        seleccionar(l.id);
      }
    });
    svg.append(g);
    elementosLugar.set(l.id, { g, titulo });
  }
  if (!navegacionPreparada) { prepararNavegacion(); navegacionPreparada=true; }
}

const ETIQUETAS = { libre: 'libre', ocupado: 'ocupado', mio: 'tu lugar', cerrado: 'cargando', mantenimiento: 'mantenimiento o revisión' };

function pintarLugares() {
  for (const l of LUGARES) {
    const { g, titulo } = elementosLugar.get(l.id) ?? {};
    if (!g) continue;
    const estado = estadoLugar(l.id);
    const r = st.reservas.get(l.id);
    g.setAttribute('class', `lugar ${estado}${st.seleccionado === l.id ? ' seleccionado' : ''}`);
    const texto = estado === 'ocupado' ? `${l.id}: ocupado por ${r?.nombre ?? 'otra persona'}` : `${l.id}: ${ETIQUETAS[estado]}`;
    titulo.textContent = texto;
    g.setAttribute('aria-label', `${texto}, ${ZONAS[l.zona].nombre}`);
  }
}

// --- Zoom y desplazamiento ---------------------------------------------------

function escalaAjuste() {
  const cont = $('#plano-scroll');
  return Math.min(cont.clientWidth / PLANO.ancho, cont.clientHeight / PLANO.alto);
}

function zoomInicial() {
  // Que cada lugar mida al menos ~44 px en pantalla (tamaño cómodo para tocar).
  const deseada = 44 / 140;
  return Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, deseada / escalaAjuste()));
}

function ajustarZoom(zoom, conservarCentro = true, foco) {
  const cont = $('#plano-scroll');
  const lienzo = $('#plano-lienzo');
  const anterior = { w: lienzo.offsetWidth || 1, h: lienzo.offsetHeight || 1 };
  const fx = foco?.x ?? cont.clientWidth / 2;
  const fy = foco?.y ?? cont.clientHeight / 2;
  const px = (cont.scrollLeft + fx - lienzo.offsetLeft) / anterior.w;
  const py = (cont.scrollTop + fy - lienzo.offsetTop) / anterior.h;

  st.zoom = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, zoom));
  const escala = escalaAjuste() * st.zoom;
  lienzo.style.width = `${Math.round(PLANO.ancho * escala)}px`;
  lienzo.style.height = `${Math.round(PLANO.alto * escala)}px`;
  if (conservarCentro) {
    cont.scrollLeft = px * lienzo.offsetWidth + lienzo.offsetLeft - fx;
    cont.scrollTop = py * lienzo.offsetHeight + lienzo.offsetTop - fy;
  }
  $('#zoom-menos').disabled = st.zoom <= ZOOM_MIN;
  $('#zoom-mas').disabled = st.zoom >= ZOOM_MAX;
}

/** Centra el área (en px del plano) dentro de la vista, acercando si hace falta. */
function enfocarArea(x, y, w, alto, zoomMinimo = 1) {
  const cont = $('#plano-scroll');
  const lienzo = $('#plano-lienzo');
  const ajuste = escalaAjuste();
  const zoomQueCabe = Math.min(cont.clientWidth / (w * ajuste), cont.clientHeight / (alto * ajuste)) * 0.85;
  ajustarZoom(Math.max(zoomMinimo, Math.min(zoomQueCabe, 2.5)), false);
  const escala = ajuste * st.zoom;
  cont.scrollTo({
    left: (x + w / 2) * escala + lienzo.offsetLeft - cont.clientWidth / 2,
    top: (y + alto / 2) * escala + lienzo.offsetTop - cont.clientHeight / 2,
    behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
  });
}

function centrarEn(id) {
  const l = LUGARES_POR_ID.get(id);
  if (!l) return;
  enfocarArea(l.x - 300, l.y - 300, l.w + 600, l.h + 600, Math.max(st.zoom, zoomInicial()));
  if (matchMedia('(max-width: 860px)').matches) {
    $('#plano-scroll').scrollIntoView({ block: 'center', behavior: 'smooth' });
  }
}

function irAZona(z) {
  const lugares = LUGARES.filter((l) => l.zona === z);
  const x0 = Math.min(...lugares.map((l) => l.x));
  const y0 = Math.min(...lugares.map((l) => l.y));
  const x1 = Math.max(...lugares.map((l) => l.x + l.w));
  const y1 = Math.max(...lugares.map((l) => l.y + l.h));
  enfocarArea(x0 - 60, y0 - 60, x1 - x0 + 120, y1 - y0 + 120);
  if (matchMedia('(max-width: 860px)').matches) {
    $('#plano-scroll').scrollIntoView({ block: 'center', behavior: 'smooth' });
  }
}

const arrastre = { activo: false, movido: false, x: 0, y: 0, sl: 0, st: 0 };

function prepararNavegacion() {
  const cont = $('#plano-scroll');
  $('#zoom-mas').addEventListener('click', () => ajustarZoom(st.zoom * 1.4));
  $('#zoom-menos').addEventListener('click', () => ajustarZoom(st.zoom / 1.4));
  $('#zoom-ajustar').addEventListener('click', () => ajustarZoom(1, false));

  // Ctrl/⌘ + rueda (o gesto de pellizco en trackpad) = zoom hacia el cursor.
  cont.addEventListener('wheel', (e) => {
    if (!e.ctrlKey && !e.metaKey) return;
    e.preventDefault();
    const r = cont.getBoundingClientRect();
    ajustarZoom(st.zoom * Math.exp(-e.deltaY * 0.0025), true, { x: e.clientX - r.left, y: e.clientY - r.top });
  }, { passive: false });

  // Arrastrar con el mouse para moverse (en pantallas táctiles se usa el scroll nativo).
  cont.addEventListener('pointerdown', (e) => {
    if (e.pointerType !== 'mouse' || e.button !== 0) return;
    Object.assign(arrastre, { activo: true, movido: false, x: e.clientX, y: e.clientY, sl: cont.scrollLeft, st: cont.scrollTop });
  });
  window.addEventListener('pointermove', (e) => {
    if (!arrastre.activo) return;
    const dx = e.clientX - arrastre.x;
    const dy = e.clientY - arrastre.y;
    if (!arrastre.movido && Math.hypot(dx, dy) > 5) {
      arrastre.movido = true;
      cont.classList.add('arrastrando');
    }
    if (arrastre.movido) {
      cont.scrollLeft = arrastre.sl - dx;
      cont.scrollTop = arrastre.st - dy;
    }
  });
  window.addEventListener('pointerup', () => {
    if (!arrastre.activo) return;
    arrastre.activo = false;
    cont.classList.remove('arrastrando');
    // el click que sigue a un arrastre no debe seleccionar un lugar
    setTimeout(() => { arrastre.movido = false; }, 0);
  });

  let ultimoAncho = cont.clientWidth;
  new ResizeObserver(() => {
    if (Math.abs(cont.clientWidth - ultimoAncho) < 2) return;
    ultimoAncho = cont.clientWidth;
    ajustarZoom(st.zoom);
  }).observe(cont);
}

// ---------------------------------------------------------------------------
// Refresco periódico (otras personas reservan al mismo tiempo)

let intervalos = [];

function iniciarRefresco() {
  detenerRefresco();
  intervalos.push(setInterval(() => document.visibilityState === 'visible' && refrescar({ estado: false }), REFRESCO_RESERVAS_MS));
  intervalos.push(setInterval(() => document.visibilityState === 'visible' && refrescar(), REFRESCO_ESTADO_MS));
  intervalos.push(setInterval(() => {
    for (const p of document.querySelectorAll('.cuenta-regresiva[data-libera]')) {
      if (Date.parse(p.dataset.libera) <= ahoraServidor()) return refrescar();
    }
    if (st.servidor?.usuario) pintarMiLugar();
  }, 30_000));
}

function detenerRefresco() {
  intervalos.forEach(clearInterval);
  intervalos = [];
}

document.addEventListener('visibilitychange', () => {
  if (document.visibilityState === 'visible' && st.servidor?.usuario) refrescar();
});

// ---------------------------------------------------------------------------
// Arranque

$('#tab-login').addEventListener('click', () => cambiarPestana('login'));
$('#tab-registro').addEventListener('click', () => cambiarPestana('registro'));
$('#form-login').addEventListener('submit', (e) => enviarAcceso(e, '/api/login'));
$('#enviar-codigo').addEventListener('click', async () => {
  const form = $('#form-registro');
  const boton = $('#enviar-codigo');
  const estado = $('#estado-codigo');
  const email = form.elements.email.value.trim();
  boton.disabled = true;
  try {
    await api('/api/registro/codigo', {metodo:'POST', cuerpo:{email}});
    estado.textContent = 'Si el correo puede registrarse, recibirás un código. Revisa tu bandeja.';
    form.elements.codigo.focus();
    setTimeout(() => {boton.disabled = false; boton.textContent = 'Reenviar código';}, 60000);
  } catch(e) { estado.textContent = e.message; boton.disabled = false; }
});
$('#form-registro').addEventListener('submit', (e) => enviarAcceso(e, '/api/registro'));
$('#btn-salir').addEventListener('click', salir);
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && st.seleccionado) seleccionar(null);
});

(async function iniciar() {
  try {
    await cargarEstado();
  } catch {
    $('#cargando').replaceChildren(h('span', {}, 'No se pudo conectar con el servidor. Recarga la página.'));
    return;
  }
  if (st.servidor.usuario) await mostrarApp();
  else mostrarAcceso();
})();
