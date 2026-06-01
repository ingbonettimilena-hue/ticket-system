<?php
/**
 * Script para forzar limpieza de caché y redirección
 */

// Deshabilitar caché completamente
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Limpiando Caché...</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .container {
            text-align: center;
            background: rgba(255,255,255,0.1);
            padding: 3rem;
            border-radius: 20px;
            backdrop-filter: blur(10px);
        }
        .spinner {
            border: 4px solid rgba(255,255,255,0.3);
            border-top: 4px solid white;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 2rem auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .btn {
            display: inline-block;
            margin-top: 2rem;
            padding: 1rem 2rem;
            background: white;
            color: #667eea;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔄 Limpiando Caché del Sistema</h1>
        <div class="spinner"></div>
        <p>Espera un momento mientras actualizamos el sistema...</p>
        <p style="font-size: 0.9rem; opacity: 0.8;">Esto solo toma unos segundos</p>
        
        <div id="instructions" style="display: none; margin-top: 2rem;">
            <h2>✅ ¡Listo!</h2>
            <p>El sistema ha sido actualizado.</p>
            <p><strong>Importante:</strong> Presiona <code>Ctrl + F5</code> para recargar completamente.</p>
            <a href="dashboard.php?v=<?php echo time(); ?>" class="btn">Ir al Dashboard</a>
        </div>
    </div>

    <script>
        // Limpiar localStorage y sessionStorage
        localStorage.clear();
        sessionStorage.clear();
        
        // Mostrar instrucciones después de 2 segundos
        setTimeout(function() {
            document.querySelector('.spinner').style.display = 'none';
            document.getElementById('instructions').style.display = 'block';
        }, 2000);
        
        // Redirigir automáticamente después de 5 segundos
        setTimeout(function() {
            window.location.href = 'dashboard.php?v=' + Date.now();
        }, 5000);
    </script>
</body>
</html>

// Made with Bob
