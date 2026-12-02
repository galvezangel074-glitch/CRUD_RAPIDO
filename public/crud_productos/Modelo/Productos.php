<?php
require_once __DIR__ . '/conexion.php';

/**
 * Clase Producto: propiedades + métodos guardar(), editar(), buscar(), listar() y validar().
 */
class Producto
{
    public ?int $id = null;
    public string $codigo = '';
    public string $producto = '';
    public $precio = '';
    public $cantidad = '';

    /** Errores de validación: ['campo' => 'mensaje'] */
    public array $errores = [];

    private DB $db;

    public function __construct(array $datos = [])
    {
        $this->db = DB::getInstance();
        $this->id       = isset($datos['id']) && $datos['id'] !== '' ? (int) $datos['id'] : null;
        $this->codigo   = trim($datos['Codigo']   ?? '');
        $this->producto = trim($datos['Producto'] ?? '');
        $this->precio   = trim($datos['Precio']   ?? '');
        $this->cantidad = trim($datos['Cantidad'] ?? '');
    }

    /**
     * Valida los campos obligatorios.
     * Regla de negocio: al GUARDAR la cantidad mínima es 1; al MODIFICAR es 0 (producto agotado).
     */
    public function validar(string $accion): bool
    {
        $this->errores = [];

        if ($this->codigo === '') {
            $this->errores['Codigo'] = 'El código es obligatorio.';
        } elseif (mb_strlen($this->codigo) > 20) {
            $this->errores['Codigo'] = 'El código no puede superar 20 caracteres.';
        }

        if ($this->producto === '') {
            $this->errores['Producto'] = 'El nombre del producto es obligatorio.';
        } elseif (mb_strlen($this->producto) > 100) {
            $this->errores['Producto'] = 'El producto no puede superar 100 caracteres.';
        }

        if ($this->precio === '') {
            $this->errores['Precio'] = 'El precio es obligatorio.';
        } elseif (!is_numeric($this->precio) || $this->precio < 0 || $this->precio > 99999999.99) {
            $this->errores['Precio'] = 'El precio debe ser un número válido mayor o igual a 0.';
        }

        $min = ($accion === 'Guardar') ? 1 : 0;
        if ($this->cantidad === '') {
            $this->errores['Cantidad'] = 'La cantidad es obligatoria.';
        } elseif (filter_var($this->cantidad, FILTER_VALIDATE_INT) === false || (int) $this->cantidad < $min) {
            $this->errores['Cantidad'] = "La cantidad debe ser un entero mayor o igual a $min.";
        }

        if ($accion === 'Modificar' && $this->id === null) {
            $this->errores['id'] = 'No se indicó el producto a modificar.';
        }

        // Código único (excluye el propio registro al modificar)
        if (!isset($this->errores['Codigo'])) {
            $existe = $this->db->query(
                'SELECT id FROM productos WHERE codigo = :c AND id <> :id LIMIT 1',
                ['c' => $this->codigo, 'id' => $this->id ?? 0]
            );
            if ($existe) {
                $this->errores['Codigo'] = 'Ya existe un producto con ese código.';
            }
        }

        return empty($this->errores);
    }

    /** Inserta el producto. Retorna el id nuevo. */
    public function guardar(): int
    {
        return $this->db->insertSeguro('productos', $this->datos());
    }

    /** Actualiza el producto. */
    public function editar(): bool
    {
        $this->db->updateSeguro('productos', $this->datos(), ['id' => $this->id]);
        return true;
    }

    /** Busca por código o nombre (coincidencia parcial). Sin término devuelve todos. */
    public function buscar(string $termino = ''): array
    {
        if ($termino === '') {
            return $this->db->query('SELECT * FROM productos ORDER BY id DESC');
        }
        return $this->db->query(
            'SELECT * FROM productos WHERE codigo LIKE :t1 OR producto LIKE :t2 ORDER BY id DESC',
            ['t1' => '%' . $termino . '%', 't2' => '%' . $termino . '%']
        );
    }

    /** Obtiene un producto por id. */
    public function obtener(int $id): ?array
    {
        $r = $this->db->query('SELECT * FROM productos WHERE id = :id', ['id' => $id]);
        return $r[0] ?? null;
    }

    private function datos(): array
    {
        return [
            'codigo'   => $this->codigo,
            'producto' => $this->producto,
            'precio'   => (float) $this->precio,
            'cantidad' => (int) $this->cantidad,
        ];
    }
}
