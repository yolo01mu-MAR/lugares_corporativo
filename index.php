<?php
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Lugares</title>

    <link rel="stylesheet" href="libs/css/styles.css">
    <style>

        .splash-container {
            position: fixed;
            inset: 0;
            background: linear-gradient(135deg, var(--principal), var(--secundario));
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.6s ease-in-out;
        }

        .splash-title {
            font-size: var(--text-titulos);
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            letter-spacing: 0.5px;
        }

        .splash-subtitle {
            font-size: var(--text-parrafos);
            color: var(--accent);
            margin-top: 0.5rem;
            opacity: 0.9;
        }

        .splash-icon {
            color: #ffffff;
            margin-bottom: 1.25rem;
            animation: pulse-logo 1.5s infinite ease-in-out;
        }

        @keyframes pulse-logo {

            0%,
            100% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(0.92);
                opacity: 0.75;
            }
        }
    </style>
</head>

<body>

    <div id="splash-screen" class="splash-container">
        <div style="text-align: center; padding: 0 1.5rem;">
            <svg class="splash-icon" width="68" height="68" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                <circle cx="12" cy="10" r="3"></circle>
            </svg>
            <h1 class="splash-title">Sistema de Lugares</h1>
            <p class="splash-subtitle">Cargando espacios corporativos...</p>
        </div>
    </div>

    <script>
        // Ocultar Splash Screen
        window.addEventListener('load', () => {
            setTimeout(() => {
                const splash = document.getElementById('splash-screen');
                if (splash) {
                    splash.style.opacity = '0';
                    setTimeout(() => {
                        window.location.href = 'login.php'; // Redirección 
                    }, 600); 
                }
            }, 1600);
        });
    </script>

</body>

</html>