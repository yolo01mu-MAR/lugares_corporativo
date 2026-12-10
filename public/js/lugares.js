// Catálogo de lugares de trabajo sobre el plano (generado a partir del PDF del layout).
// Coordenadas en píxeles de /img/plano.png. Lo usa el navegador para dibujar y el servidor para validar.
export const PLANO = { src: 'img/plano.png', ancho: 2360, alto: 2910 };

export const ZONAS = {
  "T": {
    "nombre": "Tesorería",
    "descripcion": "Área cerrada · 4 lugares"
  },
  "K": {
    "nombre": "Contabilidad",
    "descripcion": "Área cerrada · 2 lugares"
  },
  "A": {
    "nombre": "Zona A · Poniente",
    "descripcion": "4 islas de 4 lugares junto a la ventana"
  },
  "B": {
    "nombre": "Zona B · Central",
    "descripcion": "Banca compartida frente a oficinas"
  },
  "C": {
    "nombre": "Zona C · Oriente",
    "descripcion": "3 islas de 4 lugares junto al show room"
  },
  "D": {
    "nombre": "Zona D · Sur",
    "descripcion": "Bancas y barra junto a la ventana sur"
  }
};

export const LUGARES = [];
export const LUGARES_POR_ID = new Map();
