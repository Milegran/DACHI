<?php
require_once __DIR__ . '/../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Política de privacidad</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Work+Sans:wght@400;500;600&display=swap"
        rel="stylesheet" />
    <link href="../css/dachi-auth.css" rel="stylesheet" />
</head>

<body class="auth-page">

    <section class="auth-panel auth-panel--full">
        <div class="auth-scrollable">
            <div class="auth-card auth-card--full">

                <div class="auth-heading">
                    <h1 class="font-headline-lg">Política de privacidad</h1>
                    <p class="font-body-md text-on-surface-variant">Última actualización: enero de 2026</p>
                </div>

                <div class="auth-legal-page">
                    <h2>1. Datos que recopilamos</h2>
                    <p>Recopilamos la información que nos proporcionas al registrarte: nombre, apellido, correo
                        electrónico, teléfono, rol, cédula (productores), datos del negocio, ubicación de producción y
                        despacho, y la información de tus productos. También recopilamos datos técnicos como la
                        dirección IP y el navegador con fines de seguridad y prevención de fraude.</p>

                    <h2>2. Uso de los datos</h2>
                    <p>Usamos tus datos para: crear y administrar tu cuenta, publicar y gestionar tus productos,
                        procesar pedidos y entregas, coordinar la logística, enviarte notificaciones sobre tus pedidos y
                        mejorar el servicio. Tu nombre y ubicación visibles se comparten con los repartidores para
                        coordinar las entregas.</p>

                    <h2>3. Geolocalización</h2>
                    <p>Si otorgas tu ubicación, la usamos para precisar el punto de producción y de despacho con el fin
                        de organizar rutas de entrega. Puedes omitir este dato; la dirección escrita es suficiente.</p>

                    <h2>4. Compartir información</h2>
                    <p>No vendemos tus datos personales. Compartimos información mínima con los repartidores para
                        concretar entregas y con proveedores de servicios técnicos que operan la plataforma bajo nuestras
                        instrucciones.</p>

                    <h2>5. Seguridad</h2>
                    <p>Protegemos tus datos con cifrado de contraseñas, tokens de sesión, protección contra accesos no
                        autorizados y mecanismos de verificación como CAPTCHA. Aun así, ningún sistema es infalible.</p>

                    <h2>6. Conservación</h2>
                    <p>Conservamos tus datos mientras tu cuenta esté activa. Puedes solicitar la eliminación de tu
                        cuenta y de tus datos personales contactando al soporte.</p>

                    <h2>7. Tus derechos</h2>
                    <p>Puedes acceder, corregir o eliminar tus datos personales. Para ejercer estos derechos,
                        contáctanos por los canales de soporte de DACHI.</p>

                    <h2>8. Menores de edad</h2>
                    <p>El servicio está dirigido a personas mayores de 18 años. No recopilamos intencionalmente datos de
                        menores.</p>

                    <h2>9. Cambios en esta política</h2>
                    <p>Publicaremos cualquier cambio en esta página. Los cambios serán efectivos al momento de su
                        publicación.</p>
                </div>

                <p class="auth-bottom-link font-body-md text-on-surface-variant"><a class="auth-link"
                        href="../registro.php">Volver al registro</a></p>
            </div>
        </div>
    </section>

</body>

</html>