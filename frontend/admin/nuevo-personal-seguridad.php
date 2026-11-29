<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$error = null;
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    try {
        verify_csrf();
        AdminController::createSecurityUser($_POST);
        flash('success', 'Cuenta de personal de seguridad creada correctamente.');
        redirect_to('/frontend/admin/usuarios.php?' . http_build_query(['search' => strtolower($email)]));
    } catch (Throwable $exception) {
        http_response_code($exception instanceof ValidationException ? 422 : 500);
        $error = public_error_message($exception);
    }
} elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método no permitido.');
}

render_page_start('Nuevo personal de seguridad', 'usuarios');
?>
<div class="row"><div class="col-lg-8 col-xl-6">
<section class="panel-card" aria-labelledby="new-security-heading">
    <h2 class="h5" id="new-security-heading">Crear cuenta de personal de seguridad</h2>
    <p class="text-secondary">La cuenta tendrá acceso operativo a reservas, plazas, vehículos y monitoreo de cámaras, sin acceso financiero ni administrativo.</p>
    <?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
    <form method="post" class="vstack gap-3" data-prevent-double-submit>
        <?= csrf_field() ?>
        <div><label class="form-label" for="security-name">Nombre completo</label><input class="form-control" id="security-name" name="name" value="<?= h($name) ?>" maxlength="150" autocomplete="name" required></div>
        <div><label class="form-label" for="security-email">Correo electrónico</label><input class="form-control" id="security-email" type="email" name="email" value="<?= h($email) ?>" maxlength="150" autocomplete="email" required></div>
        <div><label class="form-label" for="security-password">Contraseña</label><div class="input-group"><input class="form-control" id="security-password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required><button class="btn btn-outline-secondary" type="button" data-toggle-password="#security-password" aria-label="Mostrar contraseña"><i class="bi bi-eye" aria-hidden="true"></i></button></div></div>
        <div><label class="form-label" for="security-confirmation">Confirmar contraseña</label><input class="form-control" id="security-confirmation" type="password" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required></div>
        <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Crear cuenta</button><a class="btn btn-outline-primary" href="<?= h(app_url('/frontend/admin/usuarios.php')) ?>">Cancelar</a></div>
    </form>
</section>
</div></div>
<?php render_page_end(); ?>
