<?php
// Solo debe salir JSON: sin echo/print/espacios extra fuera de json_encode.
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

require_once __DIR__ . '/Modelo/Productos.php';

$accion = $_POST['Accion'] ?? '';
$response = ['success' => false, 'message' => 'Acción no válida.', 'accion' => $accion, 'errors' => []];

try {
    $p = new Producto($_POST);

    // Lógica centralizada: una sola entrada, el switch decide la operación.
    switch ($accion) {

        case 'Guardar':
            if (!$p->validar('Guardar')) {
                $response = ['success' => false, 'message' => 'Revise los campos del formulario.',
                             'accion' => 'Guardar', 'errors' => $p->errores];
                break;
            }
            $id = $p->guardar();
            $response = ['success' => true, 'message' => 'Producto creado correctamente.',
                         'accion' => 'Guardar', 'errors' => [], 'id' => $id];
            break;

        case 'Modificar':
            if (!$p->validar('Modificar')) {
                $response = ['success' => false, 'message' => 'Revise los campos del formulario.',
                             'accion' => 'Modificar', 'errors' => $p->errores];
                break;
            }
            $p->editar();
            $response = ['success' => true, 'message' => 'Producto actualizado correctamente.',
                         'accion' => 'Modificar', 'errors' => []];
            break;

        case 'Buscar':
            $datos = $p->buscar(trim($_POST['Termino'] ?? ''));
            $response = ['success' => true,
                         'message' => count($datos) . ' producto(s) encontrado(s).',
                         'accion' => 'Buscar', 'errors' => [], 'data' => $datos];
            break;

        default:
            $response['errors'] = ['Accion' => 'La acción enviada no es reconocida.'];
            break;
    }
} catch (PDOException $e) {
    // No se expone el detalle técnico al cliente.
    error_log($e->getMessage());
    $response = ['success' => false, 'message' => 'Error de base de datos. Verifique que exista productosdb.',
                 'accion' => $accion, 'errors' => ['db' => 'Error de conexión o consulta.']];
} catch (Throwable $e) {
    error_log($e->getMessage());
    $response = ['success' => false, 'message' => 'Error inesperado en el servidor.',
                 'accion' => $accion, 'errors' => ['server' => 'Error interno.']];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
