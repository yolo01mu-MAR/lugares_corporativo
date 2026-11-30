
<?php

require_once __DIR__ . '/../../config/bootstrap.php';

requerirLogin();

$usuario = obtenerUsuarioSesion();
$usuarioId = (int) $usuario['ID'];

$reservas = obtenerReservasUsuario($db, $usuarioId);

$totalReservas = count($reservas);

$reservasActivas = count(array_filter(
    $reservas,
    fn($r) => $r['estado'] === 'APARTADO'
));

$reservasCanceladas = count(array_filter(
    $reservas,
    fn($r) => $r['estado'] === 'CANCELADO'
));

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="pa-4 pa-md-6">

    <!-- Encabezado -->
    <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">

        <div>
            <div class="text-h5 font-weight-bold">
                Mis reservas
            </div>

            <div class="text-body-2 text-medium-emphasis">
                Consulta y administra tus lugares reservados.
            </div>
        </div>

        <v-btn
            color="primary"
            variant="outlined"
            prepend-icon="mdi-arrow-left"
            href="<?= appUrl('src/views/inicio.php') ?>">
            Volver al plano
        </v-btn>

    </div>

    <!-- Indicadores -->
    <v-row class="mb-4">

        <v-col cols="12" sm="6" md="4">
            <v-card class="resumen-card" rounded="lg" elevation="1">
                <v-card-text class="pa-5">
                    <div class="d-flex align-center justify-space-between">

                        <div>
                            <div class="text-body-2 text-medium-emphasis">
                                Total de reservas
                            </div>

                            <div class="text-h4 font-weight-bold mt-2">
                                <?= $totalReservas ?>
                            </div>
                        </div>

                        <v-avatar color="blue-lighten-5" size="52">
                            <v-icon color="primary" size="27">
                                mdi-calendar-multiple
                            </v-icon>
                        </v-avatar>

                    </div>
                </v-card-text>
            </v-card>
        </v-col>

        <v-col cols="12" sm="6" md="4">
            <v-card class="resumen-card" rounded="lg" elevation="1">
                <v-card-text class="pa-5">
                    <div class="d-flex align-center justify-space-between">

                        <div>
                            <div class="text-body-2 text-medium-emphasis">
                                Reservas activas
                            </div>

                            <div class="text-h4 font-weight-bold text-success mt-2">
                                <?= $reservasActivas ?>
                            </div>
                        </div>

                        <v-avatar color="green-lighten-5" size="52">
                            <v-icon color="success" size="27">
                                mdi-calendar-check
                            </v-icon>
                        </v-avatar>

                    </div>
                </v-card-text>
            </v-card>
        </v-col>

        <v-col cols="12" sm="6" md="4">
            <v-card class="resumen-card" rounded="lg" elevation="1">
                <v-card-text class="pa-5">
                    <div class="d-flex align-center justify-space-between">

                        <div>
                            <div class="text-body-2 text-medium-emphasis">
                                Reservas canceladas
                            </div>

                            <div class="text-h4 font-weight-bold text-medium-emphasis mt-2">
                                <?= $reservasCanceladas ?>
                            </div>
                        </div>

                        <v-avatar color="grey-lighten-3" size="52">
                            <v-icon color="grey-darken-1" size="27">
                                mdi-calendar-remove
                            </v-icon>
                        </v-avatar>

                    </div>
                </v-card-text>
            </v-card>
        </v-col>

    </v-row>

    <!-- Historial -->
    <v-card rounded="lg" elevation="1">

        <div class="d-flex align-center justify-space-between flex-wrap ga-2 pa-4">

            <div>
                <div class="text-h6 font-weight-medium">
                    Historial de reservas
                </div>

                <div class="text-body-2 text-medium-emphasis">
                    Consulta el detalle de tus apartados.
                </div>
            </div>

            <v-chip color="primary" variant="tonal">
                <?= $totalReservas ?> registros
            </v-chip>

        </div>

        <v-divider></v-divider>

        <?php if (empty($reservas)): ?>

            <div class="text-center pa-10">

                <v-avatar color="grey-lighten-4" size="76">
                    <v-icon size="40" color="grey">
                        mdi-calendar-blank-outline
                    </v-icon>
                </v-avatar>

                <div class="text-h6 mt-4">
                    Aún no tienes reservas
                </div>

                <div class="text-body-2 text-medium-emphasis mt-2">
                    Cuando apartes un lugar, aparecerá aquí.
                </div>

                <v-btn
                    class="mt-5"
                    color="primary"
                    prepend-icon="mdi-map-marker"
                    href="<?= appUrl('src/views/inicio.php') ?>">
                    Ver lugares disponibles
                </v-btn>

            </div>

        <?php else: ?>

            <v-table class="tabla-reservas" hover density="comfortable">

                <thead>
                    <tr>
                        <th>Fecha reservada</th>
                        <th>Sala</th>
                        <th>Asiento</th>
                        <th>Estado</th>
                        <th>Fecha de registro</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($reservas as $reserva): ?>

                        <?php
                        $esActiva = $reserva['estado'] === 'APARTADO';
                        ?>

                        <tr>

                            <td class="font-weight-medium">
                                <?= date(
                                    'd/m/Y',
                                    strtotime($reserva['fecha'])
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $reserva['sala'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <v-chip
                                    color="blue-grey"
                                    variant="tonal"
                                    size="small">
                                    <?= htmlspecialchars(
                                        $reserva['asiento'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </v-chip>
                            </td>

                            <td>
                                <v-chip
                                    color="<?= $esActiva ? 'success' : 'grey' ?>"
                                    variant="tonal"
                                    size="small"
                                    prepend-icon="<?= $esActiva ? 'mdi-check-circle' : 'mdi-close-circle' ?>">
                                    <?= $esActiva ? 'Activa' : 'Cancelada' ?>
                                </v-chip>
                            </td>

                            <td class="text-medium-emphasis">
                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime($reserva['fecha_registro'])
                                ) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </v-table>

        <?php endif; ?>

    </v-card>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
