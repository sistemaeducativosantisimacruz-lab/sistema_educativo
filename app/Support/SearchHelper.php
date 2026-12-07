<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class SearchHelper
{
    /**
     * Normaliza texto a minúsculas y sin tildes/diacríticos en vocales (conservando la ñ).
     */
    public static function normalizeText(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $lower = mb_strtolower(trim($value), 'UTF-8');

        return strtr($lower, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        ]);
    }

    /**
     * Divide la búsqueda en tokens normalizados (separados por espacios o comas).
     *
     * @return array<int, string>
     */
    public static function tokenize(string $search): array
    {
        $clean = str_replace(',', ' ', trim($search));
        if ($clean === '') {
            return [];
        }

        $parts = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];
        foreach ($parts as $part) {
            $norm = self::normalizeText($part);
            if ($norm !== '') {
                $tokens[] = $norm;
            }
        }

        return array_values(array_unique($tokens));
    }

    /**
     * Aplica filtro por palabras clave: cada palabra debe coincidir en el conjunto de columnas indicadas,
     * permitiendo buscar por "nombres apellidos", "apellidos nombres" o DNI, ignorando tildes y mayúsculas.
     *
     * @param  array<int, string>  $columns
     */
    public static function applyTokenSearch(Builder $query, string $search, array $columns): Builder
    {
        $tokens = self::tokenize($search);
        if (empty($tokens) || empty($columns)) {
            return $query;
        }

        $connection = $query->getConnection();
        $driver = $connection->getDriverName();

        $wrappedCols = array_map(function (string $col) use ($driver) {
            $parts = array_map(
                fn (string $p) => $driver === 'mysql' ? "`{$p}`" : "\"{$p}\"",
                explode('.', $col)
            );
            return 'COALESCE(' . implode('.', $parts) . ", '')";
        }, $columns);

        if ($driver === 'sqlite') {
            $pdo = $connection->getPdo();
            if (method_exists($pdo, 'sqliteCreateFunction')) {
                $pdo->sqliteCreateFunction('UNACCENT_LOWER', [self::class, 'normalizeText'], 1);
            }
            $concat = implode(" || ' ' || ", $wrappedCols);
            $normExpr = "UNACCENT_LOWER({$concat})";
        } elseif ($driver === 'pgsql') {
            $concat = implode(" || ' ' || ", $wrappedCols);
            $normExpr = "TRANSLATE(LOWER({$concat}), 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜàèìòùÀÈÌÒÙâêîôûÂÊÎÔÛÑ', 'aeiouaeiouaeiouaeiouaeiouaeiouaeiouaeiouñ')";
        } else {
            $concat = "CONCAT_WS(' ', " . implode(', ', $wrappedCols) . ')';
            $normExpr = "LOWER({$concat})";
        }

        foreach ($tokens as $token) {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $token);
            $likeValue = '%' . $escaped . '%';
            $query->whereRaw("{$normExpr} LIKE ? ESCAPE '!'", [$likeValue]);
        }

        return $query;
    }
}
