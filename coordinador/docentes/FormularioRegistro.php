<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: FormularioRegistro.php
 * Responsabilidad: Vista del formulario de alta individual de docentes con clases ad-*.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/FuncionesDocentes.php';

// Fallbacks de variables cuando la vista es inspeccionada de forma aislada
$tabActivo = $tabActivo ?? 'directorio';
$altaExitosa = $altaExitosa ?? null;
$rolDisponible = $rolDisponible ?? true;
$errores = $errores ?? [];
$valores = $valores ?? [
    'numero_docente'   => '',
    'nombre'           => '',
    'apellido_paterno' => '',
    'apellido_materno' => '',
    'correo'           => '',
    'telefono'         => '',
];
$csrfToken = $csrfToken ?? '';
?>

<!-- ==============================================================
     OPCIÓN 2: SUBIR DOCENTE MANUALMENTE (REGISTRO INDIVIDUAL)
     ============================================================== -->
<div id="panelIndividual" role="tabpanel" aria-labelledby="navTabIndividual"
    style="<?= (($tabActivo ?? 'directorio') === 'individual') ? '' : 'display: none;' ?>">

    <?php if ($altaExitosa !== null): ?>
        <section class="ad-alert ad-alert-success" id="alertaAltaExitosaDocente" role="status" aria-live="polite">
            <div class="ad-alert-head">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <h2>Docente registrado correctamente</h2>
                <button type="button" class="ad-alert-close-btn" data-dismiss-alert aria-label="Cerrar mensaje" title="Cerrar mensaje">&times;</button>
            </div>

            <dl class="ad-credentials">
                <div class="ad-credential-row">
                    <dt>Número de docente</dt>
                    <dd><?= e($altaExitosa['numero_docente']) ?></dd>
                </div>
                <div class="ad-credential-row">
                    <dt>Nombre</dt>
                    <dd><?= e($altaExitosa['nombre_completo']) ?></dd>
                </div>
                <div class="ad-credential-row">
                    <dt>Correo (usuario de acceso)</dt>
                    <dd><?= e($altaExitosa['correo']) ?></dd>
                </div>
                <div class="ad-credential-row">
                    <dt>Contraseña asignada</dt>
                    <dd class="ad-password-cell">
                        <code id="contrasenaProvisional"><?= e($altaExitosa['contrasena']) ?></code>
                        <button type="button" class="ad-btn ad-btn-copy" id="btnCopiarContrasena"
                            data-target="contrasenaProvisional">Copiar</button>
                    </dd>
                </div>
            </dl>

            <p class="ad-alert-note">
                <strong>Importante:</strong> la contraseña ingresada ha sido cifrada y almacenada correctamente. Cópiela o compártala con el docente para que pueda iniciar sesión.
            </p>
        </section>
        <?php unset($altaExitosa['contrasena']); ?>
    <?php endif; ?>

    <?php if (!$rolDisponible): ?>
        <div class="ad-alert ad-alert-error" role="alert">
            El rol <strong>Docente</strong> no está disponible en la tabla de roles. El registro de docentes
            está deshabilitado hasta que se corrija la configuración.
        </div>
    <?php endif; ?>

    <?php if (isset($errores['general'])): ?>
        <div class="ad-alert ad-alert-error ad-alert-transient" role="alert">
            <button type="button" class="ad-alert-close-btn" data-dismiss-alert aria-label="Cerrar mensaje">&times;</button>
            <?= e($errores['general']) ?>
        </div>
    <?php elseif (!empty($errores)): ?>
        <div class="ad-alert ad-alert-error ad-alert-transient" role="alert">
            <button type="button" class="ad-alert-close-btn" data-dismiss-alert aria-label="Cerrar mensaje">&times;</button>
            Revise los campos marcados para continuar.
        </div>
    <?php endif; ?>

    <section class="ad-form-card" aria-labelledby="tituloFormulario">
        <header class="ad-form-header">
            <span class="ad-form-header-badge">Modalidad Manual</span>
            <h2 id="tituloFormulario">Datos del docente</h2>
            <p>Los campos marcados con <span class="ad-req" aria-hidden="true">*</span> son obligatorios. Ingrese los datos de acceso y la contraseña correspondiente.</p>
        </header>

        <form method="post" action="AltaDocentes.php" id="formAltaDocente" class="form-validable" data-validar-form autocomplete="off" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <fieldset class="ad-fieldset" <?= $rolDisponible ? '' : 'disabled' ?>>
                <legend class="ad-sr-only">Datos del docente</legend>

                <div class="ad-form-grid">
                    <div class="ad-field">
                        <label for="numero_docente">Número de docente <span class="ad-req"
                                aria-hidden="true">*</span></label>
                        <input type="text" id="numero_docente" name="numero_docente" class="ad-input"
                            value="<?= e($valores['numero_docente']) ?>" required minlength="3"
                            maxlength="30" pattern="[A-Za-z0-9_\-]{3,30}" autocapitalize="characters"
                            spellcheck="false" data-validar="numero_docente"
                            aria-describedby="hint-numero_docente error-numero_docente"
                            <?= estadoCampo($errores, 'numero_docente') ?>>
                        <p class="ad-hint" id="hint-numero_docente">Se guardará en mayúsculas. No podrá
                            modificarse después del alta.</p>
                        <p class="ad-error" id="error-numero_docente">
                            <?= e($errores['numero_docente'] ?? '') ?>
                        </p>
                    </div>

                    <div class="ad-field">
                        <label for="rol_usuario">Rol del usuario</label>
                        <div class="ad-locked">
                            <input type="text" id="rol_usuario" class="ad-input"
                                value="<?= e($rolDocenteNombre ?? NOMBRE_ROL_DOCENTE) ?>"
                                disabled aria-describedby="hint-rol">
                            <span class="ad-lock-icon" aria-hidden="true" title="Asignado por el sistema">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                        </div>
                        <p class="ad-hint" id="hint-rol">Asignado automáticamente por el sistema.</p>
                    </div>

                    <div class="ad-field">
                        <label for="nombre">Nombre(s) <span class="ad-req" aria-hidden="true">*</span></label>
                        <input type="text" id="nombre" name="nombre" class="ad-input"
                            value="<?= e($valores['nombre']) ?>" required minlength="2" maxlength="80"
                            data-validar="nombre" aria-describedby="error-nombre" <?= estadoCampo($errores, 'nombre') ?>>
                        <p class="ad-error" id="error-nombre"><?= e($errores['nombre'] ?? '') ?></p>
                    </div>

                    <div class="ad-field">
                        <label for="apellido_paterno">Apellido paterno <span class="ad-req"
                                aria-hidden="true">*</span></label>
                        <input type="text" id="apellido_paterno" name="apellido_paterno" class="ad-input"
                            value="<?= e($valores['apellido_paterno']) ?>" required minlength="2"
                            maxlength="60" data-validar="apellido_paterno" aria-describedby="error-apellido_paterno"
                            <?= estadoCampo($errores, 'apellido_paterno') ?>>
                        <p class="ad-error" id="error-apellido_paterno">
                            <?= e($errores['apellido_paterno'] ?? '') ?>
                        </p>
                    </div>

                    <div class="ad-field">
                        <label for="apellido_materno">Apellido materno <span class="ad-req"
                                aria-hidden="true">*</span></label>
                        <input type="text" id="apellido_materno" name="apellido_materno" class="ad-input"
                            value="<?= e($valores['apellido_materno']) ?>" required minlength="2"
                            maxlength="60" data-validar="apellido_materno" aria-describedby="error-apellido_materno"
                            <?= estadoCampo($errores, 'apellido_materno') ?>>
                        <p class="ad-error" id="error-apellido_materno">
                            <?= e($errores['apellido_materno'] ?? '') ?>
                        </p>
                    </div>

                    <div class="ad-field">
                        <label for="telefono">Número celular <span class="ad-req" aria-hidden="true">*</span></label>
                        <input type="tel" id="telefono" name="telefono" class="ad-input"
                            value="<?= e($valores['telefono']) ?>" required maxlength="15"
                            inputmode="tel" placeholder="972 109 2922" data-validar="telefono"
                            aria-describedby="error-telefono"
                            <?= estadoCampo($errores, 'telefono') ?>>
                        <p class="ad-error" id="error-telefono"><?= e($errores['telefono'] ?? '') ?></p>
                    </div>

                    <div class="ad-field">
                        <label for="correo_institucional">Correo institucional <span class="ad-req"
                                aria-hidden="true">*</span></label>
                        <input type="email" id="correo_institucional" name="correo_institucional"
                            class="ad-input" value="<?= e($valores['correo_institucional']) ?>" required
                            maxlength="120" spellcheck="false" placeholder="nombre.apellido@itsjc.edu.mx"
                            data-validar="correo_institucional"
                            aria-describedby="hint-correo_institucional error-correo_institucional"
                            <?= estadoCampo($errores, 'correo_institucional') ?>>
                        <p class="ad-hint" id="hint-correo_institucional">Será el usuario de acceso (@itsjc.edu.mx).</p>
                        <p class="ad-error" id="error-correo_institucional">
                            <?= e($errores['correo_institucional'] ?? '') ?>
                        </p>
                    </div>

                    <div class="ad-field">
                        <label for="contrasena">Contraseña de acceso <span class="ad-req" aria-hidden="true">*</span></label>
                        <div class="ad-password-wrapper">
                            <input type="password" id="contrasena" name="contrasena" class="ad-input"
                                value="<?= e($valores['contrasena'] ?? '') ?>" required minlength="6" maxlength="72"
                                placeholder="Mínimo 6 caracteres" data-validar="contrasena"
                                aria-describedby="hint-contrasena error-contrasena"
                                <?= estadoCampo($errores, 'contrasena') ?>>
                            <button type="button" class="ad-toggle-password-btn" id="btnTogglePasswordDocente"
                                aria-label="Mostrar u ocultar contraseña" title="Mostrar contraseña">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <p class="ad-hint" id="hint-contrasena">Contraseña con la que el docente iniciará sesión.</p>
                        <p class="ad-error" id="error-contrasena">
                            <?= e($errores['contrasena'] ?? '') ?>
                        </p>
                    </div>
                </div>

                <div class="ad-form-actions">
                    <a href="../PanelCoordinador.php" class="ad-btn ad-btn-secondary">Cancelar</a>
                    <button type="submit" class="ad-btn ad-btn-primary" id="btnRegistrarDocente">Registrar
                        docente</button>
                </div>
            </fieldset>
        </form>
    </section>
</div>
