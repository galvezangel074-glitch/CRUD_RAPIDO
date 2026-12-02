<?php
/**
 * Clase DB (Singleton) - Conexión segura a MySQL usando PDO.
 * Expone: insertSeguro(), updateSeguro() y query().
 * Todas las consultas usan sentencias preparadas (evita inyección SQL).
 */
class DB
{
    private static ?DB $instancia = null;
    private PDO $pdo;

    // Parámetros de conexión (WampServer por defecto)
    private const HOST = '127.0.0.1';
    private const BD   = 'productosdb';
    private const USER = 'root';
    private const PASS = '';

    private function __construct()
    {
        $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::BD . ';charset=utf8mb4';
        $this->pdo = new PDO($dsn, self::USER, self::PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    /** Devuelve la única instancia de la conexión. */
    public static function getInstance(): DB
    {
        if (self::$instancia === null) {
            self::$instancia = new DB();
        }
        return self::$instancia;
    }

    /**
     * INSERT seguro. $datos = ['columna' => valor, ...]
     * Retorna el id insertado.
     */
    public function insertSeguro(string $tabla, array $datos): int
    {
        $columnas = array_keys($datos);
        $marcas   = array_map(fn($c) => ':' . $c, $columnas);
        $sql = "INSERT INTO `$tabla` (`" . implode('`,`', $columnas) . "`) VALUES (" . implode(',', $marcas) . ")";
        $this->pdo->prepare($sql)->execute($datos);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * UPDATE seguro. $datos = columnas a cambiar, $where = condición (ej. ['id' => 5]).
     * Retorna filas afectadas.
     */
    public function updateSeguro(string $tabla, array $datos, array $where): int
    {
        $set = [];
        $params = [];
        foreach ($datos as $col => $val) {
            $set[] = "`$col` = :set_$col";
            $params["set_$col"] = $val;
        }
        $cond = [];
        foreach ($where as $col => $val) {
            $cond[] = "`$col` = :w_$col";
            $params["w_$col"] = $val;
        }
        $sql = "UPDATE `$tabla` SET " . implode(', ', $set) . " WHERE " . implode(' AND ', $cond);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /** SELECT genérico con parámetros preparados. Retorna arreglo de filas. */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
