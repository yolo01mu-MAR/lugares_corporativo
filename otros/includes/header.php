
<?php

// ---------------------------------------------------------------
// DATOS DE SESIÓN Y PERMISOS
// ---------------------------------------------------------------

$usuarioSesion = obtenerUsuarioSesion();

if (!$usuarioSesion) {
    header('Location: ' . appUrl('login.php'));
    exit;
}

$paginaActual = basename($_SERVER['SCRIPT_NAME'] ?? '');

$es_admin = (int) $usuarioSesion['rol_id'] === 1;

$nombreUsuario = $usuarioSesion['nombre'];
$rolUsuario = $usuarioSesion['rol_nombre'];

// Iniciales del usuario.
$partesNombre = preg_split('/\s+/', trim($nombreUsuario));

$iniciales = '';

foreach (array_slice($partesNombre, 0, 2) as $parte) {
    $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1));
}

$menuGeneral = [
    ['inicio.php', 'mdi-calendar-check', 'Reservar asiento'],
    ['mis_reservas.php', 'mdi-bookmark-multiple-outline', 'Mis reservas'],
];

$menuAdmin = [
    ['admin_areas.php', 'mdi-map-marker-plus', 'Áreas y asientos'],
    ['edit_plano.php', 'mdi-floor-plan', 'Editor de zonas'],
];

function renderItemMenu(array $item, string $paginaActual): void
{
    [$archivo, $icono, $texto] = $item;

    $activo = $paginaActual === $archivo
        ? ' :active="true"'
        : '';

    echo '<v-list-item href="' . htmlspecialchars($archivo, ENT_QUOTES, 'UTF-8') . '"'
        . ' prepend-icon="' . htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') . '"'
        . ' title="' . htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') . '"'
        . ' rounded="lg" class="mb-1"' . $activo . '></v-list-item>' . "\n";
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserva de lugares</title>
    <!-- Vuetify 3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/vuetify@3.5.0/dist/vuetify.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.x/css/materialdesignicons.min.css" rel="stylesheet">
    <!-- Ruta de estilos personalizada -->
    <link rel="stylesheet" href="../libs/css/styles.css">
</head>

<body>
    <!-- Todo el contenido de Vue debe vivir dentro de #app -->
    <div id="app">
        <v-app id="inspire">

            <!-- Barra Superior (App Bar) Moderna -->
            <v-app-bar flat class="border-b px-6 bg-surface">
                <v-app-bar-nav-icon class="mr-2" @click="drawer = !drawer"></v-app-bar-nav-icon>

                <!-- Logo, Divisor vertical y Título ordenados -->
                <div class="d-flex align-center">
                    <img src="../../libs/images/logo.png" alt="Logo" style="height: 36px; width: auto; object-fit: contain;" class="mr-4">
                    
                    <!-- Línea divisoria vertical sutil -->
                    <v-divider vertical class="my-3 mr-4 border-opacity-25" style="height: 24px;"></v-divider>
                    
                    <!-- Título dinámico estilizado -->
                    <?php if (isset($page_title)) { echo $page_title; } ?>
                </div>

                <v-spacer></v-spacer>

                <!-- Menú Desplegable de Usuario Profesional -->
                <v-menu location="bottom end" transition="slide-y-transition" offset="10">
                    <template v-slot:activator="{ props }">
                        <v-btn
                            v-bind="props"
                            class="text-none px-2 rounded-pill user-menu-btn"
                            variant="text"
                            height="44">
                            <v-avatar size="36" class="mr-2 elevation-1 bg-primary-lighten-4 text-primary font-weight-bold">
                                <?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?>
                            </v-avatar>
                            <span class="font-weight-medium text-body-2 hidden-sm-and-down mr-1">
                                <?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <v-icon icon="mdi-chevron-down" size="small" class="text-medium-emphasis"></v-icon>
                        </v-btn>
                    </template>

                    <!-- Tarjeta Desplegable -->
                    <v-card width="240" class="rounded-lg elevation-4 mt-2">
                        <!-- Cabecera del Perfil dentro del menú -->
                        <div class="pa-3 bg-grey-lighten-4 border-b">
                            <p class="text-body-2 font-weight-bold text-truncate mb-0">
                                <?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <span class="text-caption text-primary">
                                <?= htmlspecialchars($rolUsuario, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <form action="<?= appUrl('logout.php') ?>" method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(generarTokenCSRF(), ENT_QUOTES, 'UTF-8') ?>"
                            >

                            <button
                                type="submit"
                                class="w-100 text-start border-0 bg-transparent"
                                style="cursor: pointer;"
                            >
                                <div class="d-flex align-center pa-3 text-error">
                                    <i class="mdi mdi-logout me-3"></i>
                                    <span>Cerrar sesión</span>
                                </div>
                            </button>

                        </form>
                    </v-card>
                </v-menu>
            </v-app-bar>

            <!-- Menú lateral -->
            <v-navigation-drawer v-model="drawer" width="260" class="border-e bg-surface">
                <v-list nav density="comfortable" color="primary" class="pa-3">

                    <v-list-subheader class="text-caption font-weight-bold">GENERAL</v-list-subheader>
                    <?php foreach ($menuGeneral as $item) renderItemMenu($item, $paginaActual); ?>

                    <?php if ($es_admin): ?>
                        <v-divider class="my-3"></v-divider>
                        <v-list-subheader class="text-caption font-weight-bold">ADMINISTRACIÓN</v-list-subheader>
                        <?php foreach ($menuAdmin as $item) renderItemMenu($item, $paginaActual); ?>
                    <?php endif; ?>

                </v-list>

                <template v-slot:append>
                    <form action="<?= appUrl('logout.php') ?>" method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(generarTokenCSRF(), ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <button
                            type="submit"
                            class="w-100 text-start border-0 bg-transparent"
                            style="cursor: pointer;"
                        >
                            <div class="d-flex align-center pa-3 text-error">
                                <i class="mdi mdi-logout me-3"></i>
                                <span>Cerrar sesión</span>
                            </div>
                        </button>

                    </form>
                </template>
            </v-navigation-drawer>

            <!-- Contenedor Principal donde se inyectará cada vista -->
            <v-main class="bg-grey-lighten-5">