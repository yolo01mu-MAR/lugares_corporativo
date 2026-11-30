<!-- ESTE ES UN EJEMPLO PARA ESTRUCTURAR UNA VISTA USANDO VUE Y VUETIFY -->
<?php
require_once __DIR__ . '/../../config/config.php';
$page_title = '<h1 class="text-h6 font-weight-medium text-grey-darken-3 mb-0"><v-icon icon="mdi-map-marker-radius" color="var(--principal)" size="20" class="mr-3"></v-icon> EJEMPLO DE VISTA </h1>';
include __DIR__ . '/../../includes/header.php';
?>

<!-- CONTENEDOR PRINCIPAL -->
<v-container fluid class="pa-4 desktop-container">
    <v-row class="h-100 position-relative">
    </v-row>
</v-container>

<?php include __DIR__ . '/../../includes/footer.php'; ?>