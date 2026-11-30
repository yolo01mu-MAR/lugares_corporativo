document.addEventListener('DOMContentLoaded', () => {
    const { createApp } = Vue;
    const { createVuetify } = Vuetify;

    const vuetify = createVuetify();

    // Puedes definir un objeto de configuración global o tus componentes aquí
    const app = createApp({
        data() {
            return {
                mensaje: "¡Bienvenido al Sistema de Salas de Juntas!"
            }
        }
    });

    app.use(vuetify).mount('#app');
});