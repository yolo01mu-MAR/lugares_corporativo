
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar Sesión - Sistema de Lugares</title>

    <link
        href="https://cdn.jsdelivr.net/npm/@mdi/font@7.x/css/materialdesignicons.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/vuetify@3.5.0/dist/vuetify.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= appUrl('libs/css/styles.css') ?>"
    >

    <style>

        .login-card {
            background-color: var(--fondo-tarjeta) !important;
            border-radius: 1rem !important;
            border: 1px solid var(--border-color);
        }

        .btn-ingresar {
            background: linear-gradient(
                135deg,
                var(--principal),
                var(--secundario)
            ) !important;

            color: #ffffff !important;
            font-size: var(--text-boton) !important;
            font-weight: 600;
            text-transform: none;
            letter-spacing: normal;
        }

        .form-label-custom {
            display: block;
            font-size: var(--text-notas);
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.35rem;
        }

    </style>

</head>

<body>

    <div id="app">

        <v-app style="background-color: var(--fondo-principal);">

            <v-main class="d-flex align-center justify-center pa-4">

                <v-container style="max-width: 420px;">

                    <v-card class="elevation-4 pa-6 login-card">

                        <div class="text-center mb-6">

                            <v-icon
                                icon="mdi-office-building-marker"
                                size="48"
                                style="color: var(--principal);"
                                class="mb-2"
                            ></v-icon>

                            <h2 style="
                                font-size: var(--text-titulos);
                                color: var(--text-main);
                                font-weight: 700;
                                margin: 0;
                            ">
                                Sistema de Lugares
                            </h2>

                            <p style="
                                font-size: var(--text-parrafos);
                                color: var(--text-muted);
                                margin-top: 0.25rem;
                            ">
                                Inicia sesión para apartar tu espacio
                            </p>

                        </div>

                        <?php if (!empty($error)): ?>

                            <v-alert
                                type="error"
                                variant="tonal"
                                density="compact"
                                class="mb-4"
                            >
                                <?= htmlspecialchars(
                                    $error,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </v-alert>

                        <?php endif; ?>

                        <form
                            action="<?= appUrl('login.php') ?>"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(
                                    $csrfToken,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >

                            <div class="mb-4">

                                <label
                                    for="correo"
                                    class="form-label-custom"
                                >
                                    Correo Electrónico
                                </label>

                                <v-text-field
                                    id="correo"
                                    name="correo"
                                    v-model="correo"
                                    type="email"
                                    placeholder="ejemplo@leroy.com.mx"
                                    prepend-inner-icon="mdi-email-outline"
                                    variant="outlined"
                                    density="comfortable"
                                    hide-details
                                    autocomplete="username"
                                    required
                                ></v-text-field>

                            </div>

                            <div class="mb-6">

                                <label
                                    for="password"
                                    class="form-label-custom"
                                >
                                    Contraseña
                                </label>

                                <v-text-field
                                    id="password"
                                    name="password"
                                    v-model="password"
                                    type="password"
                                    placeholder="••••••••"
                                    prepend-inner-icon="mdi-lock-outline"
                                    variant="outlined"
                                    density="comfortable"
                                    hide-details
                                    autocomplete="current-password"
                                    required
                                ></v-text-field>

                            </div>

                            <v-btn
                                type="submit"
                                block
                                size="large"
                                class="btn-ingresar py-3 rounded-lg elevation-2"
                            >
                                Entrar al Sistema
                            </v-btn>

                        </form>

                    </v-card>

                </v-container>

            </v-main>

        </v-app>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/vue@3/dist/vue.global.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/vuetify@3.5.0/dist/vuetify.min.js"></script>

    <script>
        const { createApp } = Vue;
        const { createVuetify } = Vuetify;

        const vuetify = createVuetify();

        const app = createApp({
            data() {
                return {
                    correo: <?= json_encode($correo ?? '') ?>,
                    password: ''
                };
            }
        });

        app.use(vuetify);
        app.mount('#app');
    </script>

</body>
</html>
