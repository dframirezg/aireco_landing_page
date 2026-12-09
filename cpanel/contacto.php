<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, 'Método no permitido.');
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
    respond(413, 'La solicitud es demasiado grande.');
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) respond(400, 'Datos inválidos.');
if (!empty($data['website'])) respond(200, 'Solicitud recibida.');

$limits = ['name' => 120, 'company' => 120, 'email' => 254, 'phone' => 40, 'city' => 100, 'service' => 100, 'message' => 4000];
$fields = [];
foreach ($limits as $key => $limit) {
    $value = $data[$key] ?? '';
    if (!is_string($value) || strlen($value) > $limit * 4) respond(400, 'Revisa los datos ingresados.');
    $fields[$key] = trim($value);
    if ($key !== 'company' && $fields[$key] === '') respond(400, 'Completa todos los campos obligatorios.');
}
if (($data['consent'] ?? false) !== true || !filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $fields['email'])) {
    respond(400, 'Verifica el correo y la autorización de datos.');
}

$body = "Nueva solicitud desde la página de AIRECO\n\n";
foreach (['name' => 'Nombre', 'company' => 'Empresa', 'email' => 'Correo', 'phone' => 'Teléfono', 'city' => 'Ciudad', 'service' => 'Servicio', 'message' => 'Necesidad'] as $key => $label) {
    $body .= $label . ': ' . $fields[$key] . "\n";
}
$headers = "From: AIRECO Web <equiposyrepuestos@aireco-sas.com>\r\n" .
    'Reply-To: ' . $fields['email'] . "\r\n" .
    "Content-Type: text/plain; charset=UTF-8\r\n";
if (!mail('equiposyrepuestos@aireco-sas.com', 'Nueva solicitud desde la página web', $body, $headers)) {
    respond(503, 'No fue posible enviar la solicitud. Inténtalo de nuevo o contáctanos por WhatsApp.');
}
respond(200, 'Solicitud enviada.');
