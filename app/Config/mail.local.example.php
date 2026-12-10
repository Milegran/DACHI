<?php
// Copia este archivo como app/Config/mail.local.php y completa tus datos.
// mail.local.php NO se sube a git (contiene la contrasena).
//
// Gmail: activa la verificacion en 2 pasos y crea una "contrasena de aplicacion"
//        (https://myaccount.google.com/apppasswords). Usa esa clave de 16 letras, no tu contrasena normal.
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'secure' => 'tls',            // tls (587) | ssl (465) | none
    'user' => 'tu_correo@gmail.com',
    'pass' => 'xxxx xxxx xxxx xxxx',
    'from' => 'tu_correo@gmail.com',
    'from_name' => 'DACHI',
];
