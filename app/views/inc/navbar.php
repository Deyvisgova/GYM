<?php
// 1. Cargar el modelo de Configuración de forma segura
require_once __DIR__ . '/../../models/Configuracion.php';
if (file_exists(__DIR__ . '/../../lib/Auth.php')) require_once __DIR__ . '/../../lib/Auth.php';

// 2. Obtener los datos de la empresa
$config = Configuracion::getInfo();
$_rolActual = $_SESSION['user_rol'] ?? '';
$alertasVencimiento = [];
$cumpleaniosHoy = [];
if ($_rolActual === 'admin' || $_rolActual === 'recepcionista') {
    try {
        require_once __DIR__ . '/../../models/Socio.php';
        $socioAlertas = new Socio();
        $alertasVencimiento = $socioAlertas->obtenerVencimientosEntre(1, 5);
        $cumpleaniosHoy = $socioAlertas->obtenerCumpleaniosHoy();
    } catch (Throwable $exception) {
        $alertasVencimiento = [];
        $cumpleaniosHoy = [];
    }
}
$cantidadVencimientos = count($alertasVencimiento);
$cantidadCumpleanios = count($cumpleaniosHoy);
$cantidadAlertas = $cantidadVencimientos + $cantidadCumpleanios;
$cantidadAlertasInventario = 0;
if ($_rolActual === 'admin') {
    try {
        require_once __DIR__ . '/../../models/Producto.php';
        $resumenNavInventario = (new Producto())->resumenInteligente();
        $cantidadAlertasInventario = (int)$resumenNavInventario['stock_bajo'] + (int)$resumenNavInventario['por_vencer'] + (int)$resumenNavInventario['vencidos'];
    } catch (Throwable $exception) { $cantidadAlertasInventario = 0; }
}

// 3. Helper para clase activa
$current_uri = $_SERVER['REQUEST_URI'] ?? '';
$is_active = function($path) use ($current_uri) {
    // Check if the current URI starts with the path (e.g., /socios matches /socios/index and /socios/crear)
    if ($path === '/home/index') {
        return ($current_uri === '/' || strpos($current_uri, '/home') === 0) ? 'active' : '';
    }
    return strpos($current_uri, $path) === 0 ? 'active' : '';
};
?>

<script>
  if (!document.querySelector('meta[name="viewport"]')) {
    const viewportMeta = document.createElement('meta');
    viewportMeta.name = 'viewport';
    viewportMeta.content = 'width=device-width, initial-scale=1, viewport-fit=cover';
    document.head.appendChild(viewportMeta);
  }
</script>
<!-- Dependencia global: el sidebar y sus formularios usan Font Awesome. -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" referrerpolicy="no-referrer">
<link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
<style>
  /* Base wrapper logic for mobile sidebar - Theme styles are in gym-theme.css */
  #wrapper {
    width: 100%;
    min-height: 100vh;
    overflow-x: hidden;
  }
  #sidebar-wrapper {
    width: 260px;
    flex: 0 0 260px;
    transition: transform .25s ease-out;
  }
  #page-content-wrapper {
    width: auto;
    flex: 1 1 auto;
    min-width: 0;
    transition: all 0.2s ease-out;
  }
  .expiry-bell { position: relative; }
  .expiry-badge {
    position: absolute;
    top: -7px;
    right: -7px;
    min-width: 22px;
    height: 22px;
    padding: 0 5px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    background: #ef4444;
    color: #fff;
    border: 2px solid #fff;
    font-size: .7rem;
    font-weight: 800;
    line-height: 1;
  }
  .expiry-bell.has-alerts { animation: expiryPulse 2s infinite; }
  @keyframes expiryPulse {
    0%, 100% { box-shadow: 0 8px 18px rgba(190,24,93,.24); }
    50% { box-shadow: 0 0 0 7px rgba(236,72,153,.12), 0 8px 18px rgba(190,24,93,.3); }
  }
  .expiry-popover {
    margin: -8px 14px 16px;
    padding: 12px;
    border: 1px solid #fecdd3;
    border-radius: 14px;
    background: linear-gradient(145deg, #fff1f2, #fff);
    box-shadow: 0 12px 28px rgba(15,23,42,.10);
  }
  .expiry-person { padding: 8px 0; border-top: 1px solid #ffe4e6; }
  @media (max-width: 768px) {
    #sidebar-wrapper {
      margin-left: 0;
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
      z-index: 1050;
      width: min(86vw, 280px);
      height: 100vh;
      transform: translateX(-100%);
    }
    #wrapper.toggled #sidebar-wrapper {
      transform: translateX(0);
    }
    #page-content-wrapper {
      width: 100%;
      flex-basis: 100%;
    }
    #wrapper::after {
        content: '';
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1040;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity .2s ease, visibility .2s ease;
    }
    #wrapper.toggled::after {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }
  }
</style>

<div class="d-flex" id="wrapper">
    <!-- Sidebar -->
    <div class="bg-white shadow-sm" id="sidebar-wrapper">
        <!-- Sidebar Brand / Logo -->
        <div class="sidebar-heading p-4 d-flex align-items-center justify-content-center">
            <?php if(!empty($config['logo'])): ?>
                <img src="/img/<?= $config['logo'] ?>?v=<?= time() ?>" 
                     alt="Logo" width="30" height="30" 
                     class="d-inline-block align-text-top rounded-circle me-2">
            <?php endif; ?>
            <span class="fs-5 fw-bold text-dark tracking-wider"><?= $config['nombre_sistema'] ?></span>
            <button type="button" class="btn btn-sm text-dark ms-auto d-md-none" id="close-menu-btn" aria-label="Cerrar menú"><i class="fas fa-times fs-4"></i></button>
        </div>

        <!-- User Profile Area -->
        <div class="text-center mt-3 mb-4 px-4">
            <div class="position-relative d-inline-block mb-3">
                <div class="bg-light rounded-circle shadow-sm d-flex align-items-center justify-content-center mx-auto" style="width: 80px; height: 80px; border: 3px solid #E0E7FF;">
                    <i class="fas fa-user text-muted" style="font-size: 2.5rem;"></i>
                </div>
                <!-- Online status dot -->
                <span class="position-absolute bottom-0 end-0 p-2 bg-success border border-light rounded-circle" style="transform: translate(-10px, -5px);"></span>
            </div>
            <h6 class="fw-bold text-dark mb-1"><?= $_SESSION['user_name'] ?? 'Usuario' ?></h6>
            <p class="text-muted small mb-0"><?= ucfirst($_SESSION['user_rol'] ?? 'Invitado') ?></p>
        </div>

        <!-- Action Bubbles -->
        <div class="d-flex justify-content-center gap-3 mb-4 px-3">
            <a href="/notificaciones/index" class="btn btn-primary rounded-circle shadow p-0 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background: linear-gradient(135deg, #8B5CF6, #6D28D9); border:none;">
                <i class="fas fa-envelope text-white"></i>
            </a>
            <button type="button" id="expiryBell" aria-label="<?= $cantidadAlertas ?> alertas: cumpleaños y vencimientos" aria-expanded="false" class="btn rounded-circle shadow p-0 d-flex align-items-center justify-content-center expiry-bell <?= $cantidadAlertas > 0 ? 'has-alerts' : '' ?>" style="width: 45px; height: 45px; background: linear-gradient(135deg, #EC4899, #BE185D); border:none;">
                <i class="fas fa-bell text-white"></i>
                <?php if ($cantidadAlertas > 0): ?><span class="expiry-badge"><?= $cantidadAlertas > 99 ? '99+' : $cantidadAlertas ?></span><?php endif; ?>
            </button>
            <a href="/configuracion/index" class="btn rounded-circle shadow p-0 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background: linear-gradient(135deg, #F97316, #D97706); border:none;">
                <i class="fas fa-cog text-white"></i>
            </a>
        </div>
        <div id="expiryPopover" class="expiry-popover d-none" aria-live="polite">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="fw-bold text-dark small"><i class="fas fa-bell text-danger me-1"></i>Alertas de hoy</div>
                <span class="badge bg-danger rounded-pill"><?= $cantidadAlertas ?></span>
            </div>
            <?php if ($cantidadAlertas === 0): ?>
                <div class="text-success small mt-2"><i class="fas fa-check-circle me-1"></i>Sin cumpleaños ni vencimientos pendientes.</div>
            <?php else: ?>
                <?php foreach ($cumpleaniosHoy as $cumple): ?>
                    <div class="expiry-person">
                        <div class="fw-semibold text-dark small text-truncate"><i class="fas fa-cake-candles text-warning me-1"></i><?= htmlspecialchars($cumple['nombre']) ?></div>
                        <div class="text-muted" style="font-size:.72rem">Cumple <?= (int) $cumple['edad'] ?> años hoy 🎉</div>
                    </div>
                <?php endforeach; ?>
                <?php foreach (array_slice($alertasVencimiento, 0, 4) as $alerta): ?>
                    <div class="expiry-person">
                        <div class="fw-semibold text-dark small text-truncate"><?= htmlspecialchars($alerta['nombre']) ?></div>
                        <div class="d-flex justify-content-between gap-2 text-muted" style="font-size:.72rem">
                            <span class="text-truncate"><?= htmlspecialchars($alerta['nombre_plan']) ?></span>
                            <strong class="text-danger text-nowrap"><?= (int) $alerta['dias_restantes'] ?> día<?= (int) $alerta['dias_restantes'] === 1 ? '' : 's' ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if ($cantidadVencimientos > 4): ?><div class="small text-muted mt-1">Y <?= $cantidadVencimientos - 4 ?> vencimientos más...</div><?php endif; ?>
                <a href="/notificaciones/index?dias=5" class="btn btn-sm btn-outline-danger rounded-pill fw-bold w-100 mt-2">Ver alertas</a>
            <?php endif; ?>
        </div>
        
        <div id="sidebar-nav-scroll">
            <div class="list-group list-group-flush mt-2 px-2">
                
                <p class="text-dark fw-bold ms-3 mt-2 mb-2 fs-6">Inicio</p>
                <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/home') ?>" href="/home/index">
                    <i class="fas fa-home w-20px text-center"></i> Dashboard
                </a>
                <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/asistencia') ?>" href="/asistencia/index">
                    <i class="fas fa-clock w-20px text-center"></i> Asistencia
                </a>
                
                <p class="text-dark fw-bold ms-3 mt-4 mb-2 fs-6">Gestión</p>
                <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/socios') ?>" href="/socios/index">
                    <i class="fas fa-users w-20px text-center"></i> Socios
                </a>

                <?php if($_rolActual === 'admin' || $_rolActual === 'recepcionista'): ?>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/clientes') ?>" href="/clientes/index">
                        <i class="fas fa-address-book w-20px text-center"></i> Clientes
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/caja') ?>" href="/caja/index">
                        <i class="fas fa-cash-register w-20px text-center"></i> Caja
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/suscripciones') ?>" href="/suscripciones/index">
                        <i class="fas fa-file-invoice-dollar w-20px text-center"></i> Suscripciones
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/promociones') ?>" href="/promociones/index">
                        <i class="fas fa-gift w-20px text-center"></i> Promociones
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/pos') ?>" href="/pos/index">
                        <i class="fas fa-shopping-cart w-20px text-center"></i> Punto de Venta
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/notificaciones') ?>" href="/notificaciones/index">
                        <i class="fab fa-whatsapp w-20px text-center"></i> Notificaciones
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/avisosAudio') ?>" href="/avisosAudio/index">
                        <i class="fas fa-volume-high w-20px text-center"></i> Avisos por Parlantes
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/pos/historial') ?>" href="/pos/historial">
                        <i class="fas fa-history w-20px text-center"></i> Historial de Ventas
                    </a>
                <?php endif; ?>

                <?php if($_rolActual === 'admin'): ?>
                    <p class="text-dark fw-bold ms-3 mt-4 mb-2 fs-6">Administración</p>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/planes') ?>" href="/planes/index">
                        <i class="fas fa-tags w-20px text-center"></i> Planes
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/disciplinas') ?>" href="/disciplinas/index">
                        <i class="fas fa-dumbbell w-20px text-center"></i> Disciplinas
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/gastos') ?>" href="/gastos/index">
                        <i class="fas fa-money-bill-wave w-20px text-center"></i> Gastos
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/inventario/productos') ?>" href="/inventario/productos">
                        <i class="fas fa-boxes w-20px text-center"></i> Inventario
                        <?php if($cantidadAlertasInventario>0): ?><span class="badge bg-danger rounded-pill ms-auto"><?= $cantidadAlertasInventario ?></span><?php endif; ?>
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/inventario/categorias') ?>" href="/inventario/categorias">
                        <i class="fas fa-layer-group w-20px text-center"></i> Categorías
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/reportes') ?>" href="/reportes/index">
                        <i class="fas fa-chart-line w-20px text-center"></i> Reportes
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/asistencia/reporte') ?>" href="/asistencia/reporte">
                        <i class="fas fa-clipboard-list w-20px text-center"></i> Rep. Asistencias
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/usuarios') ?>" href="/usuarios/index">
                        <i class="fas fa-user-shield w-20px text-center"></i> Usuarios
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/mantenimiento') ?>" href="/mantenimiento/index">
                        <i class="fas fa-tools w-20px text-center"></i> Mantenimiento
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/auditoria') ?>" href="/auditoria/index">
                        <i class="fas fa-clipboard-check w-20px text-center"></i> Auditoría
                    </a>

                    <p class="text-dark fw-bold ms-3 mt-4 mb-2 fs-6">Gesti&oacute;n tributaria</p>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/facturacion') ?>" href="/facturacion/index">
                        <i class="fas fa-file-invoice-dollar w-20px text-center"></i> Comprobantes electrónicos
                    </a>
                    <a class="list-group-item list-group-item-action rounded mb-1 <?= $is_active('/sire') ?>" href="/sire/index">
                        <i class="fas fa-book-open w-20px text-center"></i> Libros electrónicos (SIRE)
                    </a>
                <?php endif; ?>
                <p class="text-dark fw-bold ms-3 mt-4 mb-2 fs-6">Sistema</p>
                <form method="POST" action="/auth/logout" class="m-0">
                    <button type="submit" class="list-group-item list-group-item-action rounded mb-1 text-danger border-0 bg-transparent text-start w-100">
                        <i class="fas fa-sign-out-alt w-20px text-center"></i> Cerrar Sesión
                    </button>
                </form>
            </div>
        </div>
    </div>
    <!-- /#sidebar-wrapper -->

    <!-- Keep the navigation at the exact position selected by the user. -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var navScroll = document.getElementById('sidebar-nav-scroll');
            var storageKey = 'gymSidebarScrollPos';
            var expiryBell = document.getElementById('expiryBell');
            var expiryPopover = document.getElementById('expiryPopover');

            if (expiryBell && expiryPopover) {
                expiryBell.addEventListener('click', function() {
                    var isOpening = expiryPopover.classList.contains('d-none');
                    expiryPopover.classList.toggle('d-none', !isOpening);
                    expiryBell.setAttribute('aria-expanded', isOpening ? 'true' : 'false');
                    expiryBell.classList.remove('has-alerts');
                });
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        expiryPopover.classList.add('d-none');
                        expiryBell.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            if (!navScroll) return;

            var savedScroll = Number(localStorage.getItem(storageKey));
            if (Number.isFinite(savedScroll) && savedScroll >= 0) {
                navScroll.scrollTop = savedScroll;
            }

            var saveScrollPosition = function() {
                localStorage.setItem(storageKey, String(navScroll.scrollTop));
            };

            navScroll.addEventListener('scroll', saveScrollPosition, { passive: true });
            navScroll.addEventListener('click', function(event) {
                if (event.target.closest('a[href]')) saveScrollPosition();
            });
            window.addEventListener('pagehide', saveScrollPosition);
        });
    </script>

    <!-- Page Content -->
    <div id="page-content-wrapper" class="d-flex flex-column" style="min-height: 100vh; background-color: var(--gym-bg-light);">
        
        <!-- Mobile Navbar (Only visible on small screens) -->
        <nav class="navbar navbar-light bg-white border-bottom px-3 py-2 d-md-none shadow-sm">
            <button type="button" class="btn btn-light shadow-sm text-dark rounded-3" id="menu-toggle" aria-label="Abrir menú" aria-controls="sidebar-wrapper" aria-expanded="false">
                <i class="fas fa-bars"></i>
            </button>
            <span class="fw-bold text-dark"><?= $config['nombre_sistema'] ?></span>
            <div style="width:30px;"></div>
        </nav>

        <?php if (!empty($_SESSION['acceso_denegado'])): ?>
        <div class="alert alert-warning alert-dismissible border-0 m-3 shadow-sm" role="alert">
            <i class="fas fa-shield-alt me-2"></i>
            <?= htmlspecialchars($_SESSION['acceso_denegado']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['acceso_denegado']); endif; ?>

        <!-- Main content container -->
        <div class="container-fluid p-4 flex-grow-1">
