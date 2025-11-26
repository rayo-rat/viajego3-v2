<?php
require_once __DIR__ . '/models/includes/config.php';

// Guardar un valor en la sesión
$_SESSION['prueba'] = $_SESSION['prueba'] ?? 0;
$_SESSION['prueba']++;

echo "<h2>SESSION HANDLER TEST</h2>";

echo "Valor actual de sesión: " . $_SESSION['prueba'] . "<br><br>";

echo "<a href='test_session.php'>Recargar</a>";
