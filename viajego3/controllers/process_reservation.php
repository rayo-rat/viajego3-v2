<?php
// controllers/process_reservation.php
require_once __DIR__ . '/../models/includes/config.php';
require_once __DIR__ . '/../models/includes/auth.php';
// AÑADIDO: Nuevo Módulo de Lógica
require_once __DIR__ . '/../models/includes/reservation_logic.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/index.php');
}

if (!isLoggedIn()) {
    $_SESSION['reservation_error'] = "Debes iniciar sesión para reservar.";
    redirect('views/index.php#reservation');
}

// Recoger y validar campos
$package_id = intval($_POST['package'] ?? 0);
$hotel_id = intval($_POST['hotel'] ?? 0);
$start_date = $_POST['start_date'] ?? '';
$end_date = $_POST['end_date'] ?? '';
$adults = max(1, intval($_POST['adults'] ?? 1));
$children = max(0, intval($_POST['children'] ?? 0));

if (!$package_id || !$hotel_id || !$start_date || !$end_date) {
    $_SESSION['reservation_error'] = "Faltan campos requeridos.";
    redirect('views/index.php#reservation');
}

// Obtener precios
try {
    $stmt = $pdo->prepare("SELECT base_price FROM packages WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $package_id]);
    $package = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT price_per_night FROM hotels WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $hotel_id]);
    $hotel = $stmt->fetch();

    if (!$package || !$hotel) {
        $_SESSION['reservation_error'] = "Paquete o hotel seleccionado no válido.";
        redirect('views/index.php#reservation');
    }

    $package_price = floatval($package['base_price']);
    $hotel_price = floatval($hotel['price_per_night']);
    
    // USO DEL CÁLCULO CENTRALIZADO
    $result = calculateReservationTotal(
        $package_price, 
        $hotel_price, 
        $start_date, 
        $end_date, 
        $adults, 
        $children
    );

    if (isset($result['error'])) {
        // Capturamos cualquier error de validación de fechas o límites desde la función central
        $_SESSION['reservation_error'] = $result['error'];
        redirect('views/index.php#reservation');
    }

    // Se obtiene el precio total ya calculado por la función central
    $total_price = $result['total']; 

    // Insertar reserva
    $stmt = $pdo->prepare("
        INSERT INTO reservations 
        (user_id, package_id, hotel_id, start_date, end_date, adults, children, total_price, status, created_at) 
        VALUES 
        (:uid, :pid, :hid, :start, :end, :adults, :children, :total, 'pending', NOW())
    ");

    $stmt->execute([
        'uid' => $_SESSION['user_id'],
        'pid' => $package_id,
        'hid' => $hotel_id,
        'start' => $start_date,
        'end' => $end_date,
        'adults' => $adults,
        'children' => $children,
        'total' => $total_price
    ]);

    $_SESSION['reservation_success'] = "✅ Peticion realizada correctamente. Espera la aprobacion del admin en (Buzon) ---- Total: $" . number_format($total_price, 2) . " MXN";
    redirect('views/index.php#reservation');

} catch (PDOException $e) {
    error_log("Error en process_reservation: " . $e->getMessage());
    $_SESSION['reservation_error'] = "Error interno al procesar la reserva: " . $e->getMessage();
    redirect('views/index.php#reservation');
}