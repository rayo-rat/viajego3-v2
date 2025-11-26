<?php
// views/index.php
// CORRECCIÓN DE RUTA: Ajustamos la ruta para que busque los archivos
require_once __DIR__ . '/../models/includes/config.php';
require_once __DIR__ . '/../models/includes/auth.php';
require_once __DIR__ . '/../models/includes/reservation_logic.php'; // Incluido correctamente

// ------------------------------------------------------
//  MINI API INTERNA PARA CALCULAR PRECIOS EN TIEMPO REAL
// ------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'calc') {
    header("Content-Type: application/json");
    
    // ... (Lógica de API que usa calculateReservationTotal) ...

    $package_price = floatval($_POST['package_price'] ?? 0);
    $hotel_price   = floatval($_POST['hotel_price'] ?? 0);
    $adults        = intval($_POST['adults'] ?? 1);
    $children      = intval($_POST['children'] ?? 0);
    $start_date    = $_POST['start_date'] ?? "";
    $end_date      = $_POST['end_date'] ?? "";

    // USAR LA LÓGICA CENTRALIZADA
    $result = calculateReservationTotal(
        $package_price, 
        $hotel_price, 
        $start_date, 
        $end_date, 
        $adults, 
        $children
    );

    if (isset($result['error'])) {
        echo json_encode(["error" => $result['error']]);
        exit;
    }

    // Adaptar la salida para el JS existente en index.php
    echo json_encode([
        "days" => $result['days'],
        "total" => $result['total'],
        "package" => $result['package'],
        "hotel" => $result['hotel_price'], // Precio por noche
        "adults_fee" => $result['adults_fee'],
        "children_fee" => $result['children_fee']
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>ViajeGO - Agencia de Viajes Premium</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= time() ?>">
</head>

<body>
<header>
    <nav class="navbar">
        <div class="container">
            <h1 class="logo">Viaje<span>GO <span class="server-tag">Servidor 3</span></span></h1>
            <ul class="nav-links">
                <li><a href="<?= BASE_URL ?>views/index.php#home">Inicio</a></li>
                <li><a href="<?= BASE_URL ?>views/index.php#packages">Paquetes</a></li>
                <li><a href="<?= BASE_URL ?>views/index.php#reservation">Reservar</a></li>

                <?php if (isLoggedIn()): ?>

                    <?php if (isAdmin()): ?>
                        <li><a href="<?= BASE_URL ?>controllers/admin.php"><i class="fas fa-cog"></i> Panel Admin</a></li>
                        <li><a href="<?= BASE_URL ?>views/admin_crud.php"><i class="fas fa-list-alt"></i> CRUD Servicios</a></li>
                        <li><a href="<?= BASE_URL ?>views/buzon.php"><i class="fas fa-inbox"></i> Buzón</a></li>
                    <?php else: ?>
                        <li><a href="<?= BASE_URL ?>views/buzon.php"><i class="fas fa-inbox"></i> Mi Buzón</a></li>
                    <?php endif; ?>

                    <li><a href="<?= BASE_URL ?>controllers/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión (<?= e($_SESSION['username']) ?>)</a></li>

                <?php else: ?>
                    <li><a href="<?= BASE_URL ?>controllers/login.php"><i class="fas fa-sign-in-alt"></i> Iniciar Sesión</a></li>
                    <li><a href="<?= BASE_URL ?>controllers/register.php"><i class="fas fa-user-plus"></i> Registrarse</a></li>
                <?php endif; ?>

            </ul>
        </div>
    </nav>
</header>

<main>

<section id="home" class="hero">
    <div class="container">
        <h1>Descubre el Mundo con ViajeGO</h1>
        <h2>Experiencias únicas que transforman tu manera de viajar</h2>
        <div class="hero-buttons">
            <a href="#reservation" class="btn-primary">
                <i class="fas fa-calendar-check"></i> Reservar Ahora
            </a>
            <a href="#packages" class="btn-secondary">Explorar Paquetes</a>
        </div>
    </div>
</section>

<section id="packages" class="packages">
    <div class="container">
        <h2>Paquetes Exclusivos</h2>
        <p style="text-align: center; color: var(--gray); margin-bottom: 3rem;">Descubre nuestras experiencias cuidadosamente seleccionadas</p>
        <div class="package-grid">
            <?php
            try {
                $stmt = $pdo->query("SELECT * FROM packages");
                while ($p = $stmt->fetch()) {
                    $img = e($p['image_url']);
                    echo "
                    <div class='package-card'>
                        <div class='package-image'>
                            <img src='" . BASE_URL . "assets/images/{$img}' alt='" . e($p['name']) . "'>
                        </div>
                        <h3>" . e($p['name']) . "</h3>
                        <p>" . e($p['description']) . "</p>
                        <div class='price'>$" . number_format($p['base_price'], 2) . " MXN</div>
                    </div>";
                }
            } catch (PDOException $e) {
                echo "<div class='alert error'>Error al cargar paquetes.</div>";
            }
            ?>
        </div>
    </div>
</section>

<section id="reservation" class="reservation">
    <div class="container">
        <h2>Reserva Tu Experiencia</h2>
        <p style="text-align: center; color: var(--gray); margin-bottom: 3rem;">Completa el formulario para planificar tu viaje perfecto</p>

        <?php if (isset($_SESSION['reservation_success'])): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i> <?= e($_SESSION['reservation_success']) ?>
                <?php unset($_SESSION['reservation_success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['reservation_error'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i> <?= e($_SESSION['reservation_error']) ?>
                <?php unset($_SESSION['reservation_error']); ?>
            </div>
        <?php endif; ?>

        <?php if (!isLoggedIn()): ?>
            <div class="alert warning">
                <i class="fas fa-info-circle"></i> 
                Debes <a href="<?= BASE_URL ?>controllers/login.php">iniciar sesión</a> para realizar una reserva.
            </div>
        <?php else: ?>

            <div class="form-container">
                <form method="POST" action="<?= BASE_URL ?>controllers/process_reservation.php" id="reservation-form">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="package"><i class="fas fa-suitcase"></i> Paquete:</label>
                            <select id="package" name="package" required>
                                <option value="">Selecciona un paquete</option>
                                <?php
                                $stmt = $pdo->query("SELECT * FROM packages");
                                while ($pkg = $stmt->fetch()) {
                                    echo "<option value='" . e($pkg['id']) . "' data-price='" . e($pkg['base_price']) . "'>
                                        " . e($pkg['name']) . " - $" . number_format($pkg['base_price'], 2) . "
                                    </option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="hotel"><i class="fas fa-hotel"></i> Hotel:</label>
                            <select id="hotel" name="hotel" required>
                                <option value="">Selecciona un hotel</option>
                                <?php
                                $stmt = $pdo->query("SELECT * FROM hotels");
                                while ($hotel = $stmt->fetch()) {
                                    echo "<option value='" . e($hotel['id']) . "' data-price='" . e($hotel['price_per_night']) . "'>
                                        " . e($hotel['name']) . " - $" . number_format($hotel['price_per_night'], 2) . " / noche
                                    </option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="start_date"><i class="fas fa-calendar-alt"></i> Fecha de inicio:</label>
                            <input type="date" id="start_date" name="start_date" required 
                                   min="<?= date('Y-m-d') ?>">
                            <div class="date-note">No puedes seleccionar fechas anteriores al día actual</div>
                        </div>

                        <div class="form-group">
                            <label for="end_date"><i class="fas fa-calendar-check"></i> Fecha de fin:</label>
                            <input type="date" id="end_date" name="end_date" required 
                                   min="<?= date('Y-m-d') ?>">
                            <div class="date-note">Máximo 25 días de estancia permitidos</div>
                        </div>

                        <div class="form-group">
                            <label for="adults"><i class="fas fa-user"></i> Adultos:</label>
                            <input type="number" id="adults" name="adults" min="1" value="1" required>
                            <div class="date-note">$<?= ADULT_FEE ?> MXN por persona</div>
                        </div>

                        <div class="form-group">
                            <label for="children"><i class="fas fa-child"></i> Niños:</label>
                            <input type="number" id="children" name="children" min="0" value="0" required>
                            <div class="date-note">$<?= CHILD_FEE ?> MXN por persona</div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="width: 100%; justify-content: center;">
                        <i class="fas fa-paper-plane"></i> Confirmar Reserva
                    </button>

                </form>
            </div>

        <?php endif; ?>
    </div>
</section>

</main>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> ViajeGO. Todos los derechos reservados.</p>
    </div>
</footer>

<script>
    // ESTA VARIABLE ES CRUCIAL PARA QUE EL JS EN EL ARCHIVO EXTERNO ENCUENTRE LA API
    const BASE_URL_JS = '<?= BASE_URL ?>';
</script>

<script src="<?= BASE_URL ?>assets/js/script.js?v=<?= time() ?>"></script>

</body>
</html>