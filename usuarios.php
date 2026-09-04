<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
include 'includes/header.php';

// Solo Super Admin puede acceder
restrictTo('super_admin');

$error = '';
$success = '';

// --- LÓGICA DE PROCESAMIENTO ---

// Procesar eliminación (POST + token CSRF — antes era un simple link GET, que cualquier
// página externa podía disparar sin que el admin hiciera nada más que cargarla).
if ($_SERVER['REQUEST_METHOD'] == 'POST' && ($_POST['action'] ?? '') === 'delete') {
    validarTokenCsrf();
    $id_eliminar = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

    if (!$id_eliminar) {
        $error = "ID de usuario inválido.";
    }
    elseif ($id_eliminar == $_SESSION['user_id']) {
        $error = "No puedes eliminarte a ti mismo.";
    }
    else {
        try {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->execute([$id_eliminar]);
            $success = "Usuario eliminado correctamente.";
        }
        catch (PDOException $e) {
            $error = "Error al eliminar el usuario.";
        }
    }
}

// Procesar formulario de creación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    validarTokenCsrf();
    $nombre = trim($_POST['nombre'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol = $_POST['rol'] ?? '';

    if (empty($nombre) || empty($usuario) || empty($password) || empty($rol)) {
        $error = "Todos los campos son obligatorios.";
    }
    else {
        try {
            $passHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, password, rol) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $usuario, $passHash, $rol]);
            $success = "Usuario '$usuario' creado correctamente.";
        }
        catch (PDOException $e) {
            $error = "El nombre de usuario ya existe o hubo un error en la base de datos.";
        }
    }
}

// Obtener lista de usuarios
$stmt = $pdo->query("SELECT * FROM usuarios ORDER BY nombre ASC");
$usuarios = $stmt->fetchAll();
?>

<style>
    .admin-container {
        padding: 0;
        background: transparent;
    }
    .header-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2.5rem;
        flex-wrap: wrap;
        gap: 20px;
    }
    .page-title {
        border-left: 5px solid var(--azul-diversidad);
        padding-left: 20px;
    }
    .page-title h2 {
        margin: 0;
        font-size: 1.8rem;
        color: var(--ucc-dark);
        font-weight: 800;
    }
    .page-title p {
        margin: 5px 0 0;
        color: var(--gris-institucional);
        font-size: 0.9rem;
    }
    .main-grid {
        display: grid;
        grid-template-columns: 360px 1fr;
        gap: 40px;
        align-items: start;
    }
    .sidebar-form {
        padding: 35px;
        border-top: 4px solid var(--azul-diversidad);
        position: sticky;
        top: 100px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        background: #fff;
        border-radius: 12px;
    }
    .sidebar-form h3 {
        margin-top: 0;
        color: var(--azul-diversidad);
        font-size: 1.1rem;
        margin-bottom: 30px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: var(--azul-fundadores);
        font-weight: 700;
        font-size: 0.9rem;
        letter-spacing: 0.3px;
    }
    .form-control {
        width: 100%;
        padding: 12px 16px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 0.95rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        background-color: #ffffff !important;
        color: var(--ucc-dark);
        box-sizing: border-box;
    }
    .form-control::placeholder {
        color: #a0aec0;
    }
    .form-control:focus {
        outline: none;
        border-color: var(--azul-diversidad);
        box-shadow: 0 0 0 4px rgba(0, 172, 201, 0.15);
        background-color: #fff !important;
    }
    /* Fix para el fondo azul de autocompletado en Chrome */
    .form-control:-webkit-autofill,
    .form-control:-webkit-autofill:hover, 
    .form-control:-webkit-autofill:focus {
        -webkit-box-shadow: 0 0 0px 1000px white inset !important;
        -webkit-text-fill-color: var(--ucc-dark) !important;
        transition: background-color 5000s ease-in-out 0s;
    }
    .table-container {
        padding: 0;
        overflow: hidden;
        border-top: 4px solid var(--verde-solidario);
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .table-header {
        padding: 25px 30px;
        background: #fafafa;
        border-bottom: 1px solid #eee;
    }
    .table-header h3 {
        margin: 0;
        color: var(--ucc-dark);
        font-size: 1.1rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .badge {
        font-size: 10px;
        font-weight: 800;
        padding: 6px 14px;
        border-radius: 20px;
        color: white !important;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        white-space: nowrap;
        display: inline-block;
        letter-spacing: 0.5px;
    }
    .btn-delete {
        color: #e53e3e;
        text-decoration: none;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 8px 16px;
        border: 1.5px solid #fed7d7;
        border-radius: 8px;
        background: #fff5f5;
        transition: all 0.2s;
    }
    .btn-delete:hover {
        background: #e53e3e;
        color: white;
        border-color: #e53e3e;
    }
    .status-active {
        font-size: 0.8rem;
        color: #cbd5e0;
        font-style: italic;
        font-weight: 600;
    }
    @media (max-width: 992px) {
        .main-grid {
            grid-template-columns: 1fr;
        }
        .sidebar-form {
            position: static;
        }
    }
</style>

<div class="admin-container">
    <div class="header-actions">
        <div class="page-title">
            <h2>Gestión de Usuarios</h2>
            <p>Administra los accesos y roles del personal en el sistema.</p>
        </div>
        <a href="img/manual_imagen_corporativa_ucc(LIGHT)(EDITABLE)_v8.pdf" target="_blank" class="btn btn-secondary" style="font-size: 0.8rem; background: var(--white); color: var(--azul-fundadores); border: 1px solid #ddd; padding: 10px 20px; box-shadow: var(--shadow-sm); border-radius: 8px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 10px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
            Manual de Imagen Corporativa
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php
endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    <?php
endif; ?>

    <div class="main-grid">
        <!-- Formulario Nuevo Usuario -->
        <div class="card sidebar-form">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--azul-diversidad);"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><line x1="19" y1="8" x2="19" y2="14"></line><line x1="22" y1="11" x2="16" y2="11"></line></svg>
                Nuevo Registro
            </h3>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generarTokenCsrf()); ?>">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label>Nombre Completo</label>
                    <input type="text" name="nombre" class="form-control" placeholder="Ej. Carlos Mario Restrepo" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Usuario (Sin @dominio)</label>
                    <input type="text" name="usuario" class="form-control" placeholder="carlos.restrepo" required autocomplete="current-user">
                    <small style="color: #94a3b8; font-size: 0.75rem; margin-top: 8px; display: block; font-style: italic;">
                        Prefijo del correo institucional.
                    </small>
                </div>
                <div class="form-group">
                    <label>Contraseña Provisional</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label>Rol Asignado</label>
                    <select name="rol" class="form-control" required style="cursor: pointer;">
                        <option value="rrhh">Gestión Humana</option>
                        <option value="admin">Jefe de Gestión Tecnologica</option>
                        <option value="operativo">Operativo (Solo reportes)</option>
                        <option value="super_admin">Super Administrador</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; height: 52px; font-weight: 800; letter-spacing: 0.5px; border-radius: 10px; margin-top: 10px; box-shadow: 0 4px 12px rgba(0, 172, 201, 0.2);">
                    Registrar Usuario
                </button>
            </form>
        </div>

        <!-- Listado -->
        <div class="card table-container">
            <div class="table-header">
                <h3>Directorio de Accesos</h3>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th style="padding-left: 30px;">PERSONAL</th>
                            <th>IDENTIFICADOR</th>
                            <th>PERMISOS</th>
                            <th style="text-align: center; padding-right: 30px;">GESTIÓN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td style="padding-left: 30px; padding-top: 20px; padding-bottom: 20px;">
                                    <div style="font-weight: 700; color: var(--ucc-dark); font-size: 1rem;"><?php echo htmlspecialchars($u['nombre']); ?></div>
                                    <div style="font-size: 0.75rem; color: #94a3b8;">Usuario Sistema</div>
                                </td>
                                <td><code style="background: #f1f5f9; color: var(--azul-diversidad); padding: 6px 12px; border-radius: 6px; font-weight: 700; font-size: 0.9rem;"><?php echo htmlspecialchars($u['usuario']); ?></code></td>
                                <td>
                                    <?php
    $label = ($u['rol'] === 'super_admin') ? 'SUPER ADMIN' : (($u['rol'] === 'admin') ? 'JEFE TECNOLOGÍA' : (($u['rol'] === 'operativo') ? 'OPERATIVO' : 'GESTIÓN HUMANA'));
    $bgColor = ($u['rol'] === 'super_admin') ? '#ef4444' : (($u['rol'] === 'admin') ? 'var(--azul-diversidad)' : (($u['rol'] === 'operativo') ? '#64748b' : 'var(--verde-solidario)'));
?>
                                    <span class="badge" style="background: <?php echo $bgColor; ?>;">
                                        <?php echo $label; ?>
                                    </span>
                                </td>
                                <td style="text-align: center; padding-right: 30px;">
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" action="usuarios.php" style="display:inline;" onsubmit="return confirmarEliminarUsuario(event, this)">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generarTokenCsrf()); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                                            <button type="submit" class="btn-delete">Eliminar</button>
                                        </form>
                                    <?php
    else: ?>
                                        <span class="status-active">Sesión Activa</span>
                                    <?php
    endif; ?>
                                </td>
                            </tr>
                        <?php
endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
async function confirmarEliminarUsuario(event, form) {
    event.preventDefault();
    const confirmed = await SicaModal.confirm(
        "Confirmar Eliminación",
        "¿Está seguro de revocar el acceso a este usuario? Esta acción no se puede deshacer.",
        true
    );
    if (confirmed) {
        form.submit();
    }
    return false;
}
</script>
