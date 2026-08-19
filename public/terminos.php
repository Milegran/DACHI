<?php
require_once __DIR__ . '/../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Términos de uso</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Work+Sans:wght@400;500;600&display=swap"
        rel="stylesheet" />
    <link href="../css/dachi-auth.css" rel="stylesheet" />
</head>

<body class="auth-page">

    <section class="auth-panel auth-panel--full">
        <div class="auth-scrollable">
            <div class="auth-card auth-card--full">

                <div class="auth-heading">
                    <h1 class="font-headline-lg">Términos de uso</h1>
                    <p class="font-body-md text-on-surface-variant">Última actualización: enero de 2026</p>
                </div>

                <div class="auth-legal-page">
                    <h2>1. Aceptación de los términos</h2>
                    <p>Al crear una cuenta en DACHI aceptas estos Términos de uso. Si no estás de acuerdo, por favor no
                        utilices el servicio.</p>

                    <h2>2. El servicio</h2>
                    <p>DACHI conecta a productores locales de Panamá con consumidores. Facilitamos la publicación de
                        productos, la creación de pedidos, el pago contra entrega o por transferencia y la coordinación
                        de la logística de entrega.</p>

                    <h2>3. Cuentas de usuario</h2>
                    <p>Eres responsable de mantener la confidencialidad de tu contraseña y de toda actividad que ocurra
                        bajo tu cuenta. Debes proporcionar información veraz al registrarte. Podemos suspender cuentas
                        que violen estos términos.</p>

                    <h2>4. Productores</h2>
                    <p>Al publicar productos declaras que son de tu propia producción, que cumples con las normas
                        sanitarias aplicables y que la información (precios, cantidades, descripciones e imágenes) es
                        precisa. Los productos estarán sujetos a aprobación antes de aparecer en el catálogo.</p>

                    <h2>5. Compras y pagos</h2>
                    <p>Para confirmar un pedido debes registrar tu dirección de entrega. Los pagos se realizan contra
                        entrega o por transferencia según el método elegido. Los precios se expresan en balboas (B/.).</p>

                    <h2>6. Entregas</h2>
                    <p>DACHI coordina la entrega de los pedidos a la dirección registrada. Los tiempos de entrega son
                        estimados y pueden variar por condiciones logísticas.</p>

                    <h2>7. Limitación de responsabilidad</h2>
                    <p>DACHI actúa como intermediario y no se hace responsable por la calidad de los productos, que es
                        responsabilidad del productor, ni por daños indirectos derivados del uso de la plataforma.</p>

                    <h2>8. Privacidad</h2>
                    <p>El tratamiento de tus datos personales se describe en la <a class="auth-link"
                            href="privacidad.php">Política de privacidad</a>.</p>

                    <h2>9. Cambios en los términos</h2>
                    <p>Podemos modificar estos términos en cualquier momento. Los cambios se publicarán en esta página
                        y serán efectivos al momento de su publicación.</p>

                    <h2>10. Contacto</h2>
                    <p>Para consultas sobre estos términos, contáctanos a través de los canales de soporte de DACHI.</p>
                </div>

                <p class="auth-bottom-link font-body-md text-on-surface-variant"><a class="auth-link"
                        href="../registro.php">Volver al registro</a></p>
            </div>
        </div>
    </section>

</body>

</html>