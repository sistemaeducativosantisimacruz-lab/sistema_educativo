<?php

namespace App\Database;

use Closure;
use DateTimeInterface;
use Illuminate\Database\PostgresConnection;
use Illuminate\Database\QueryException;
use PDO;
use Throwable;

class PgBouncerPostgresConnection extends PostgresConnection
{
    /**
     * SQL de la consulta en ejecución para resolver tipos bool/smallint bajo emulación PDO.
     */
    protected ?string $activeQuerySql = null;

    /**
     * Permite invertir la estrategia de enlace booleano en un reintento ante discrepancia de tipo.
     */
    protected bool $invertBooleanBinding = false;

    /**
     * Indica si PDO tiene habilitado ATTR_EMULATE_PREPARES para esta conexión.
     */
    public function emulatesPrepares(): bool
    {
        $configured = $this->getConfig('options')[PDO::ATTR_EMULATE_PREPARES] ?? null;
        if ($configured !== null) {
            return (bool) $configured;
        }

        try {
            if ($this->pdo) {
                return (bool) $this->pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES);
            }
        } catch (Throwable) {
            // Ignorar si el driver no expone el atributo aún
        }

        return false;
    }

    /**
     * Prepara los bindings manteniendo los booleanos intactos cuando PDO emula prepares,
     * evitando que directivos/docentes/personal_apoyo fallen con "boolean = integer".
     */
    public function prepareBindings(array $bindings)
    {
        $grammar = $this->getQueryGrammar();
        $preserveBool = $this->emulatesPrepares();

        foreach ($bindings as $key => $value) {
            if ($value instanceof DateTimeInterface) {
                $bindings[$key] = $value->format($grammar->getDateFormat());
            } elseif (is_bool($value) && !$preserveBool) {
                $bindings[$key] = (int) $value;
            }
        }

        return $bindings;
    }

    /**
     * Enlaza valores respetando columnas boolean nativas vs smallint heredadas cuando emula prepares.
     */
    public function bindValues($statement, $bindings)
    {
        $emulates = $this->emulatesPrepares();
        $useNativePgBoolean = $this->queryUsesNativePgBoolean($this->activeQuerySql);
        if ($this->invertBooleanBinding) {
            $useNativePgBoolean = !$useNativePgBoolean;
        }

        foreach ($bindings as $key => $value) {
            $param = is_string($key) ? $key : $key + 1;

            if (is_bool($value)) {
                if ($useNativePgBoolean) {
                    $statement->bindValue($param, $value ? 'true' : 'false', PDO::PARAM_STR);
                } else {
                    $statement->bindValue($param, $value ? 1 : 0, PDO::PARAM_INT);
                }
                continue;
            }

            $statement->bindValue(
                $param,
                $value,
                match (true) {
                    is_int($value) => PDO::PARAM_INT,
                    is_resource($value) => PDO::PARAM_LOB,
                    default => PDO::PARAM_STR,
                }
            );
        }
    }

    /**
     * Ejecuta la consulta registrando el SQL activo y reintentando ante errores transitorios de PgBouncer.
     */
    protected function run($query, $bindings, Closure $callback)
    {
        $previousSql = $this->activeQuerySql;
        $previousInvert = $this->invertBooleanBinding;
        $this->activeQuerySql = $query;
        $this->invertBooleanBinding = false;

        try {
            return parent::run($query, $bindings, $callback);
        } catch (QueryException $e) {
            if ($this->emulatesPrepares() && $this->transactions === 0 && $this->isBooleanTypeMismatchException($e)) {
                $this->invertBooleanBinding = true;
                return parent::run($query, $bindings, $callback);
            }
            throw $e;
        } finally {
            $this->activeQuerySql = $previousSql;
            $this->invertBooleanBinding = $previousInvert;
        }
    }

    /**
     * Detecta también errores propios de PgBouncer / pooler para reconectar y reintentar automáticamente.
     */
    protected function causedByLostConnection(Throwable $e)
    {
        if (parent::causedByLostConnection($e)) {
            return true;
        }

        $message = strtolower($e->getMessage());
        $pgBouncerFragments = [
            'prepared statement',
            '26000',
            '42p05',
            '08p01',
            '08006',
            '57p01',
            'server closed the connection unexpectedly',
            'ssl syscall error',
            'terminating connection',
            'connection reset by peer',
            'no connection to the server',
        ];

        foreach ($pgBouncerFragments as $fragment) {
            if (str_contains($message, $fragment)) {
                return true;
            }
        }

        return false;
    }

    protected function queryUsesNativePgBoolean(?string $sql): bool
    {
        if (!$sql) {
            return false;
        }

        return (bool) preg_match('/\b(directivos|docentes|personal_apoyo)\b/i', $sql);
    }

    protected function isBooleanTypeMismatchException(QueryException $e): bool
    {
        $msg = strtolower($e->getMessage());
        return str_contains($msg, 'operator does not exist: boolean = integer')
            || str_contains($msg, 'operator does not exist: integer = boolean')
            || str_contains($msg, 'invalid input syntax for type smallint')
            || str_contains($msg, 'invalid input syntax for type boolean');
    }
}
