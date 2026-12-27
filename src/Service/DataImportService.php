<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use PDO;
use RuntimeException;

/**
 * Service d'importation de donnees vers le modele SNVLT.
 *
 * Il accepte deux sources : un fichier CSV ou une base PostgreSQL existante.
 * Seules les colonnes presentes a la fois dans la source et dans la table cible
 * sont importees ; les colonnes cibles absentes restent a leur valeur par defaut.
 */
class DataImportService
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * Liste les tables du modele cible (base courante).
     *
     * @return array<int, string> Noms qualifies schema.table
     */
    public function getTargetTables(): array
    {
        return $this->connection->fetchFirstColumn(
            "SELECT table_schema || '.' || table_name FROM information_schema.tables
             WHERE table_type = 'BASE TABLE'
               AND table_schema NOT IN ('pg_catalog', 'information_schema')
             ORDER BY table_schema, table_name"
        );
    }

    /**
     * Description des colonnes d'une table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function describeTargetTable(string $qualifiedTable): array
    {
        [$schema, $table] = $this->splitQualifiedName($qualifiedTable);

        return $this->connection->fetchAllAssociative(
            "SELECT column_name, data_type, udt_name, is_nullable, column_default, is_identity, is_generated,
                    character_maximum_length, ordinal_position
             FROM information_schema.columns
             WHERE table_schema = ? AND table_name = ?
             ORDER BY ordinal_position",
            [$schema, $table]
        );
    }

    /**
     * Analyse un fichier CSV et retourne un apercu du mappage vers la table cible.
     *
     * @return array<string, mixed>
     */
    public function previewCsv(string $csvPath, string $targetTable): array
    {
        $targetColumns = $this->describeTargetTable($targetTable);
        if (!$targetColumns) {
            throw new RuntimeException('La table cible est introuvable.');
        }

        $csv = $this->readCsv($csvPath);
        $mapping = $this->buildColumnMapping($csv['headers'], $targetColumns);
        $missing = $this->findMissingRequiredColumns($targetColumns, $mapping['mapping']);

        return [
            'headers' => $csv['headers'],
            'mapping' => $mapping['mapping'],
            'unmapped_headers' => $mapping['unmapped_headers'],
            'unmapped_targets' => $mapping['unmapped_targets'],
            'missing_required' => $missing,
            'rows' => array_slice($csv['rows'], 0, 10),
            'delimiter' => $csv['delimiter'],
        ];
    }

    /**
     * Importe un fichier CSV vers une table cible.
     *
     * @return array<string, int>
     */
    public function importCsv(string $csvPath, string $targetTable, string $mode = 'skip'): array
    {
        $targetColumns = $this->describeTargetTable($targetTable);
        if (!$targetColumns) {
            throw new RuntimeException('La table cible est introuvable.');
        }

        $csv = $this->readCsv($csvPath);
        $mapping = $this->buildColumnMapping($csv['headers'], $targetColumns);
        $missing = $this->findMissingRequiredColumns($targetColumns, $mapping['mapping']);
        if ($missing) {
            throw new RuntimeException('Colonnes obligatoires absentes du fichier : ' . implode(', ', $missing));
        }

        $targetCols = [];
        $indexes = [];
        foreach ($mapping['mapping'] as $csvHeader => $targetName) {
            $targetCols[] = $targetName;
            $indexes[] = array_search($csvHeader, $csv['headers'], true);
        }

        return $this->insertRows($targetTable, $targetCols, $csv['rows'], $indexes, $targetColumns, $mode);
    }

    /**
     * Liste les tables d'une base PostgreSQL distante.
     *
     * @return array<int, string>
     */
    public function listLegacyTables(PDO $pdo): array
    {
        $stmt = $pdo->query(
            "SELECT table_schema || '.' || table_name AS name
             FROM information_schema.tables
             WHERE table_type = 'BASE TABLE'
               AND table_schema NOT IN ('pg_catalog', 'information_schema')
             ORDER BY table_schema, table_name"
        );

        return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    }

    /**
     * Copie une table de la base existante vers une table du modele SNVLT.
     *
     * @return array<string, int>
     */
    public function importLegacyTable(PDO $pdo, string $sourceTable, string $targetTable, string $mode = 'skip'): array
    {
        $legacyTables = $this->listLegacyTables($pdo);
        if (!in_array($sourceTable, $legacyTables, true)) {
            throw new RuntimeException('La table source n\'existe pas dans la base existante.');
        }

        $targetColumns = $this->describeTargetTable($targetTable);
        if (!$targetColumns) {
            throw new RuntimeException('La table cible est introuvable.');
        }

        [$sourceSchema, $sourceName] = $this->splitQualifiedName($sourceTable);
        $stmt = $pdo->prepare(
            "SELECT column_name FROM information_schema.columns
             WHERE table_schema = :schema AND table_name = :table ORDER BY ordinal_position"
        );
        $stmt->execute(['schema' => $sourceSchema, 'table' => $sourceName]);
        $sourceColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!$sourceColumns) {
            throw new RuntimeException('Aucune colonne trouvee dans la table source.');
        }

        $mapping = $this->buildColumnMapping($sourceColumns, $targetColumns);
        $missing = $this->findMissingRequiredColumns($targetColumns, $mapping['mapping']);
        if ($missing) {
            throw new RuntimeException('Colonnes obligatoires absentes de la table source : ' . implode(', ', $missing));
        }

        $selectCols = [];
        $targetCols = [];
        $usedSourceCols = [];
        foreach ($mapping['mapping'] as $sourceCol => $targetCol) {
            $selectCols[] = $this->quoteIdentifier($sourceCol);
            $targetCols[] = $targetCol;
            $usedSourceCols[] = $sourceCol;
        }

        $sql = 'SELECT ' . implode(', ', $selectCols) . ' FROM ' . $this->quoteQualified($sourceTable);
        $legacyRows = $pdo->query($sql);
        if (!$legacyRows) {
            throw new RuntimeException('Lecture de la table source impossible.');
        }

        $rows = function () use ($legacyRows, $usedSourceCols) {
            while (($row = $legacyRows->fetch(PDO::FETCH_ASSOC)) !== false) {
                $values = [];
                foreach ($usedSourceCols as $sourceCol) {
                    $values[] = $row[$sourceCol] ?? null;
                }
                yield $values;
            }
        };

        return $this->insertRows($targetTable, $targetCols, $rows(), array_keys($targetCols), $targetColumns, $mode);
    }

    /**
     * Importe des lignes (tableaux indexes ou associatifs).
     *
     * @param iterable<int, array<int, mixed>> $rows
     * @param array<int, int|string> $indexes
     * @param array<int, array<string, mixed>> $targetColumns
     * @return array<string, int>
     */
    private function insertRows(
        string $targetTable,
        array $targetCols,
        iterable $rows,
        array $indexes,
        array $targetColumns,
        string $mode
    ): array {
        if (!$targetCols) {
            throw new RuntimeException('Aucune colonne commune trouvee entre la source et la table cible.');
        }

        $colMeta = [];
        foreach ($targetColumns as $meta) {
            $colMeta[$meta['column_name']] = $meta;
        }

        $quotedCols = array_map([$this, 'quoteIdentifier'], $targetCols);
        $placeholders = implode(', ', array_fill(0, count($targetCols), '?'));
        $sql = 'INSERT INTO ' . $this->quoteQualified($targetTable) . ' (' . implode(', ', $quotedCols) . ')'
            . ' VALUES (' . $placeholders . ')';

        $idColumn = null;
        foreach ($targetCols as $col) {
            if (strtolower($col) === 'id') {
                $idColumn = $col;
                break;
            }
        }

        if ($mode === 'update' && $idColumn !== null) {
            $updates = [];
            foreach ($targetCols as $col) {
                if (strtolower($col) !== 'id') {
                    $updates[] = $this->quoteIdentifier($col) . ' = EXCLUDED.' . $this->quoteIdentifier($col);
                }
            }
            $sql .= ' ON CONFLICT (' . $this->quoteIdentifier($idColumn) . ') DO UPDATE SET '
                . ($updates ? implode(', ', $updates) : $this->quoteIdentifier($idColumn) . ' = EXCLUDED.' . $this->quoteIdentifier($idColumn));
        } else {
            $sql .= ' ON CONFLICT DO NOTHING';
        }

        $inserted = 0;
        $skipped = 0;
        $rowNumber = 0;

        $this->connection->beginTransaction();
        try {
            foreach ($rows as $row) {
                $rowNumber++;
                $values = [];
                foreach ($targetCols as $i => $col) {
                    $raw = $row[$indexes[$i]] ?? null;
                    $values[] = $this->normalizeValue($raw, $colMeta[$col] ?? []);
                }

                try {
                    $affected = $this->connection->executeStatement($sql, $values);
                    $inserted += (int) $affected;
                    if ((int) $affected === 0) {
                        $skipped++;
                    }
                } catch (\Throwable $e) {
                    throw new RuntimeException(
                        'Erreur a la ligne ' . $rowNumber . ' : ' . $e->getMessage(),
                        0,
                        $e
                    );
                }

                if ($rowNumber % 500 === 0) {
                    $this->connection->commit();
                    $this->connection->beginTransaction();
                }
            }
            $this->connection->commit();
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            throw $e;
        }

        $this->resetSequences($targetTable, $targetColumns);

        return ['inserted' => $inserted, 'skipped' => $skipped, 'rows' => $rowNumber];
    }

    /**
     * Remet les sequences PostgreSQL au niveau des identifiants importes.
     */
    private function resetSequences(string $qualifiedTable, array $targetColumns): void
    {
        [$schema, $table] = $this->splitQualifiedName($qualifiedTable);
        foreach ($targetColumns as $meta) {
            $default = strtolower((string) ($meta['column_default'] ?? ''));
            $isIdentity = strtoupper((string) ($meta['is_identity'] ?? 'NO')) === 'YES';
            if (!$isIdentity && !str_contains($default, 'nextval(')) {
                continue;
            }
            $col = $meta['column_name'];
            $sql = 'SELECT setval(pg_get_serial_sequence(CAST(? AS text), CAST(? AS text)), m, true) FROM ('
                . 'SELECT MAX(' . $this->quoteIdentifier($col) . ') AS m FROM ' . $this->quoteQualified($qualifiedTable)
                . ') AS sub WHERE m IS NOT NULL';
            try {
                $this->connection->fetchOne($sql, [$schema . '.' . $table, $col]);
            } catch (\Throwable) {
                // La remise a niveau de sequence ne doit pas annuler un import reussi.
            }
        }
    }

    /**
     * @return array{headers: array<int, string>, rows: array<int, array<int, mixed>>, delimiter: string}
     */
    private function readCsv(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Fichier CSV introuvable.');
        }

        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = (string) mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $normalizedPath = $path . '.utf8.csv';
        file_put_contents($normalizedPath, $raw);

        $firstLine = strtok($raw, "\n") ?: '';
        $delimiter = ',';
        $best = 0;
        foreach ([',', ';', "\t"] as $candidate) {
            $count = substr_count($firstLine, $candidate);
            if ($count > $best) {
                $best = $count;
                $delimiter = $candidate;
            }
        }

        $handle = fopen($normalizedPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Lecture du fichier CSV impossible.');
        }

        $headers = [];
        $rows = [];
        $line = 0;
        while (($data = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            if ($line === 0) {
                $headers = array_map(function ($h) {
                    return trim((string) $h);
                }, $data);
                $line++;
                continue;
            }
            if (count($data) === 1 && ($data[0] === null || trim((string) $data[0]) === '')) {
                continue;
            }
            $rows[] = $data;
            $line++;
        }
        fclose($handle);
        @unlink($normalizedPath);

        if (!$headers) {
            throw new RuntimeException('Le fichier CSV ne contient pas de ligne d\'en-tete.');
        }

        return ['headers' => array_values($headers), 'rows' => $rows, 'delimiter' => $delimiter];
    }

    /**
     * @param array<int, string> $sourceColumns
     * @param array<int, array<string, mixed>> $targetColumns
     * @return array{mapping: array<string, string>, unmapped_headers: array<int, string>, unmapped_targets: array<int, string>}
     */
    private function buildColumnMapping(array $sourceColumns, array $targetColumns): array
    {
        $targetByNormalized = [];
        foreach ($targetColumns as $meta) {
            $targetByNormalized[$this->normalizeName($meta['column_name'])] = $meta['column_name'];
        }

        $mapping = [];
        $unmappedHeaders = [];
        $usedTargets = [];
        foreach ($sourceColumns as $sourceColumn) {
            $key = $this->normalizeName($sourceColumn);
            if (isset($targetByNormalized[$key]) && !isset($mapping[$sourceColumn])) {
                $mapping[$sourceColumn] = $targetByNormalized[$key];
                $usedTargets[$targetByNormalized[$key]] = true;
                continue;
            }
            $unmappedHeaders[] = $sourceColumn;
        }

        $unmappedTargets = [];
        foreach ($targetColumns as $meta) {
            if (!isset($usedTargets[$meta['column_name']])) {
                $unmappedTargets[] = $meta['column_name'];
            }
        }

        return [
            'mapping' => $mapping,
            'unmapped_headers' => $unmappedHeaders,
            'unmapped_targets' => $unmappedTargets,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $targetColumns
     * @param array<string, string> $mapping
     * @return array<int, string>
     */
    private function findMissingRequiredColumns(array $targetColumns, array $mapping): array
    {
        $mapped = array_flip(array_values($mapping));
        $missing = [];
        foreach ($targetColumns as $meta) {
            $name = $meta['column_name'];
            $notNull = strtoupper((string) ($meta['is_nullable'] ?? 'YES')) === 'NO';
            $hasDefault = ($meta['column_default'] ?? null) !== null;
            $isIdentity = strtoupper((string) ($meta['is_identity'] ?? 'NO')) === 'YES';
            $isGenerated = strtoupper((string) ($meta['is_generated'] ?? 'NEVER')) !== 'NEVER';
            if ($notNull && !$hasDefault && !$isIdentity && !$isGenerated && !isset($mapped[$name])) {
                $missing[] = $name;
            }
        }

        return $missing;
    }

    /**
     * @param array<string, mixed> $meta
     */
    private function normalizeValue(mixed $value, array $meta): mixed
    {
        if ($value === null) {
            return null;
        }
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || strtoupper($value) === 'NULL') {
                return null;
            }
        }

        $type = strtolower((string) ($meta['data_type'] ?? ''));
        $udt = strtolower((string) ($meta['udt_name'] ?? ''));
        if ($type === 'boolean' || $udt === 'bool') {
            if (is_bool($value)) {
                return $value;
            }
            return in_array(strtolower((string) $value), ['t', 'true', '1', 'oui', 'yes', 'y'], true);
        }

        return $value;
    }

    private function normalizeName(string $name): string
    {
        $name = trim($name, " \t\n\r\0\x0B\"'");
        $name = strtolower($name);
        return preg_replace('/[^a-z0-9_]+/', '_', $name) ?? $name;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitQualifiedName(string $qualified): array
    {
        $parts = explode('.', str_replace('"', '', trim($qualified)));
        if (count($parts) === 1) {
            return ['public', $parts[0]];
        }
        return [$parts[0], $parts[1]];
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    private function quoteQualified(string $qualified): string
    {
        [$schema, $table] = $this->splitQualifiedName($qualified);
        return $this->quoteIdentifier($schema) . '.' . $this->quoteIdentifier($table);
    }
}
