</v-main>
</v-app>
</div>

<!-- Vue 3 -->
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>

<!-- Vuetify -->
<script src="https://cdn.jsdelivr.net/npm/vuetify@3.5.0/dist/vuetify.js"></script>

<script>
    const { createApp, ref } = Vue;
    const { createVuetify } = Vuetify;

    const vuetify = createVuetify();

    const app = createApp({

        data() {
            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);

            const manana = new Date(hoy);
            manana.setDate(manana.getDate() + 1);

            return {
                drawer: null,
                fechaReserva: hoy,
                fechaHoy: hoy,
                fechaManana: manana
            };
        },

        computed: {
            fechaReservaISO() {
                const fecha = this.fechaReserva;

                if (!(fecha instanceof Date) || isNaN(fecha)) {
                    return "";
                }

                const anio = fecha.getFullYear();
                const mes = String(fecha.getMonth() + 1).padStart(2, "0");
                const dia = String(fecha.getDate()).padStart(2, "0");

                return `${anio}-${mes}-${dia}`;
            }
        },

        methods: {
            actualizarFechaReserva(fecha) {
                this.fechaReserva = fecha;

                this.$nextTick(() => {
                    const input = document.getElementById("fecha-reserva");

                    if (input) {
                        input.dispatchEvent(new Event("change", {
                            bubbles: true
                        }));
                    }
                });
            }
        }

    });

    app.use(vuetify).mount('#app');
</script>

</body>
</html>