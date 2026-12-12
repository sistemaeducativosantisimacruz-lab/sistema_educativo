<?php

namespace Tests\Unit;

use App\Database\PgBouncerPostgresConnection;
use Illuminate\Database\QueryException;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class PgBouncerPostgresConnectionTest extends TestCase
{
    private function makeConnection(bool $emulatesPrepares): PgBouncerPostgresConnection
    {
        $pdo = new class($emulatesPrepares) extends PDO {
            private bool $emulate;

            public function __construct(bool $emulate)
            {
                $this->emulate = $emulate;
            }

            public function getAttribute($attribute): mixed
            {
                if ($attribute === PDO::ATTR_EMULATE_PREPARES) {
                    return $this->emulate;
                }
                return null;
            }
        };

        return new PgBouncerPostgresConnection($pdo, 'postgres', '', [
            'driver' => 'pgsql',
            'options' => [PDO::ATTR_EMULATE_PREPARES => $emulatesPrepares],
        ]);
    }

    public function test_preserva_booleanos_solo_cuando_pdo_emula_prepares(): void
    {
        $connEmulated = $this->makeConnection(true);
        $prepared = $connEmulated->prepareBindings([true, false, 15, 'activo']);
        $this->assertSame(true, $prepared[0]);
        $this->assertSame(false, $prepared[1]);
        $this->assertSame(15, $prepared[2]);

        $connNative = $this->makeConnection(false);
        $preparedNative = $connNative->prepareBindings([true, false, 15]);
        $this->assertSame(1, $preparedNative[0]);
        $this->assertSame(0, $preparedNative[1]);
        $this->assertSame(15, $preparedNative[2]);
    }

    public function test_bind_values_respeta_boolean_nativo_y_smallint_en_pgbouncer(): void
    {
        $conn = $this->makeConnection(true);

        $captureStmt = function (): PDOStatement {
            return new class extends PDOStatement {
                public array $bound = [];

                public function bindValue($param, $value, $type = PDO::PARAM_STR): bool
                {
                    $this->bound[$param] = [$value, $type];
                    return true;
                }
            };
        };

        // Tabla con boolean nativo (directivos)
        $refProp = new \ReflectionProperty($conn, 'activeQuerySql');
        $refProp->setValue($conn, 'select * from "directivos" where "user_id" = ? and "activo" = ?');

        $stmtBool = $captureStmt();
        $conn->bindValues($stmtBool, [5, true]);
        $this->assertSame([5, PDO::PARAM_INT], $stmtBool->bound[1]);
        $this->assertSame(['true', PDO::PARAM_STR], $stmtBool->bound[2]);

        // Tabla con smallint heredado (anos_lectivos)
        $refProp->setValue($conn, 'select * from "anos_lectivos" where "activo" = ?');
        $stmtSmallint = $captureStmt();
        $conn->bindValues($stmtSmallint, [true]);
        $this->assertSame([1, PDO::PARAM_INT], $stmtSmallint->bound[1]);
    }

    public function test_detecta_errores_transitorios_de_pgbouncer_para_reconectar(): void
    {
        $conn = $this->makeConnection(false);
        $method = new ReflectionMethod($conn, 'causedByLostConnection');

        $errPrepared = new \Exception('SQLSTATE[26000]: Invalid sql statement name: 7 ERROR: prepared statement "pdo_stmt_00000001" does not exist');
        $errDuplicate = new \Exception('SQLSTATE[42P05]: Duplicate prepared statement: prepared statement "pdo_stmt_00000001" already exists');
        $errSyntax = new QueryException('pgsql', 'select 1', [], new \Exception('SQLSTATE[42601]: Syntax error'));

        $this->assertTrue($method->invoke($conn, $errPrepared));
        $this->assertTrue($method->invoke($conn, $errDuplicate));
        $this->assertFalse($method->invoke($conn, $errSyntax));
    }
}
