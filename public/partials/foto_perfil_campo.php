<?php
/**
 * Bloque "Foto de perfil" para los modales de perfil.
 * Variable opcional: $fotoInicial (letra que se ve mientras no hay foto).
 * La logica vive en js/dachi-foto-perfil.js (cargado con FotoPerfilHelper::head()).
 */
$fotoInicial = strtoupper(mb_substr((string) ($fotoInicial ?? '?'), 0, 1)) ?: '?';
?>
<div class="dachi-foto-field" data-foto-field>
    <span aria-hidden="true" class="dachi-foto-preview" data-foto-preview><span class="dachi-foto-initial"><?= htmlspecialchars($fotoInicial, ENT_QUOTES, 'UTF-8') ?></span></span>
    <div class="dachi-foto-body">
        <p class="dachi-foto-title">Foto de perfil</p>
        <p class="dachi-foto-hint">JPG, PNG o WebP, hasta 2 MB.</p>
        <div class="dachi-foto-actions">
            <input accept="image/jpeg,image/png,image/webp" data-foto-input hidden type="file" />
            <button class="dachi-foto-btn" data-foto-elegir type="button"><span aria-hidden="true" class="material-symbols-outlined">photo_camera</span>Subir foto</button>
            <button class="dachi-foto-btn dachi-foto-btn--ghost" data-foto-quitar hidden type="button">Quitar</button>
        </div>
        <p class="dachi-foto-msg" data-foto-msg role="status"></p>
    </div>
</div>
