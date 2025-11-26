<?php
require_once __DIR__ . '/../models/includes/config.php';
require_once __DIR__ . '/../models/includes/auth.php';

// Si no está logueado → redirigir
if (!isLoggedIn()) {
    header("Location: " . BASE_URL . "controllers/login.php");
    exit();
}

// ID del usuario logueado
$userId = $_SESSION['user_id'];

// OBTENER LAS RESERVAS DEL USUARIO
$stmt = $pdo->prepare("
    SELECT r.*, p.name AS package_name, h.name AS hotel_name
    FROM reservations r
    INNER JOIN packages p ON p.id = r.package_id
    INNER JOIN hotels h ON h.id = r.hotel_id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$userId]);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Buzón - ViajeGO</title>
    
    <!-- BASE_URL aplicado correctamente -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background-color: #f9f9f9;
        }
        .card h3 {
            color: #007bff;
            margin-top: 0;
        }
        .reservation-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 15px 0;
        }
        .detail-item {
            margin-bottom: 8px;
        }
        .detail-label {
            font-weight: bold;
            color: #555;
        }
        .total-price {
            font-size: 1.2em;
            font-weight: bold;
            color: #28a745;
            text-align: center;
            padding: 10px;
            background-color: #e8f5e8;
            border-radius: 5px;
            margin: 15px 0;
        }
        .status-pending {
            color: #ffc107;
            font-weight: bold;
        }
        .status-approved {
            color: #28a745;
            font-weight: bold;
        }
        .status-rejected {
            color: #dc3545;
            font-weight: bold;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .back-link:hover {
            background-color: #0056b3;
        }
        .separator {
            border-top: 2px dashed #ccc;
            margin: 20px 0;
        }
    </style>
</head>
<body>
<a href="<?= BASE_URL ?>views/index.php" class="back-link">← Volver al inicio</a>
<div class="container">
    <h2>Mi Buzón</h2>

    <h3>Estado de mis Reservaciones</h3>

    <?php if (empty($reservations)): ?>
        <div class="card">
            <p>No tienes reservaciones aún.</p>
        </div>
    <?php else: ?>
        <?php foreach ($reservations as $res): ?>
            <div class="card">
                <h3><?= e($res['package_name']) ?></h3>
                
                <div class="reservation-details">
                    <div class="detail-item">
                        <span class="detail-label">Hotel:</span>
                        <?= e($res['hotel_name']) ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Fecha de inicio:</span>
                        <?= e($res['start_date']) ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Fecha de fin:</span>
                        <?= e($res['end_date']) ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Adultos:</span>
                        <?= e($res['adults']) ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Niños:</span>
                        <?= e($res['children']) ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Estatus:</span>
                        <span class="status-<?= e($res['status']) ?>">
                            <?= e(ucfirst($res['status'])) ?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Fecha de reserva:</span>
                        <?= e($res['created_at']) ?>
                    </div>
                </div>

                <div class="total-price">
                    💰 Total de la reserva: $<?= number_format($res['total_price'], 2) ?> MXN
                </div>

                <div class="detail-item">
                    <span class="detail-label">Comentario del administrador:</span><br>
                    <?php if (isset($res['admin_note']) && $res['admin_note'] !== ''): ?>
                        <div style="background-color: #fff3cd; padding: 10px; border-radius: 5px; margin-top: 5px;">
                            <?= e($res['admin_note']) ?>
                        </div>
                    <?php else: ?>
                        <div style="color: #6c757d; font-style: italic;">
                            Sin comentarios del administrador
                        </div>
                    <?php endif; ?>
                </div>

                <div class="separator"></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    
</div>

</body>
</html>