<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Backup do banco de dados gerado em PHP puro (sem mysqldump externo).
 * Produz um arquivo .sql com estrutura e dados de todas as tabelas.
 */
class BackupService
{
    public static function directory(): string
    {
        $dir = BASE_PATH . '/storage/backups';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Nao foi possivel criar a pasta de backups.');
        }
        return $dir;
    }

    public static function create(): array
    {
        $dir = self::directory();
        $filename = 'backup_' . date('Ymd_His') . '.sql';
        $fullPath = $dir . '/' . $filename;

        $pdo = Database::pdo();
        $tables = array_map(
            static fn ($row) => (string) array_values($row)[0],
            Database::fetchAll('SHOW TABLES')
        );

        $sql = "-- Backup do banco salon_erp\n";
        $sql .= '-- Gerado em ' . date('d/m/Y H:i:s') . "\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n";
        $sql .= "SET NAMES utf8mb4;\n\n";

        foreach ($tables as $table) {
            $create = Database::fetch('SHOW CREATE TABLE `' . $table . '`');
            $ddl = $create['Create Table'] ?? $create['Create View'] ?? '';
            if ($ddl === '') {
                continue;
            }
            $sql .= 'DROP TABLE IF EXISTS `' . $table . "`;\n" . $ddl . ";\n\n";

            $rows = Database::fetchAll('SELECT * FROM `' . $table . '`');
            if ($rows === []) {
                continue;
            }

            $columns = array_keys($rows[0]);
            $columnList = '`' . implode('`, `', $columns) . '`';
            $batch = [];
            foreach ($rows as $row) {
                $values = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } elseif (is_int($value) || is_float($value)) {
                        $values[] = (string) $value;
                    } else {
                        $values[] = $pdo->quote((string) $value);
                    }
                }
                $batch[] = '(' . implode(', ', $values) . ')';
                if (count($batch) >= 200) {
                    $sql .= 'INSERT INTO `' . $table . '` (' . $columnList . ") VALUES\n" . implode(",\n", $batch) . ";\n";
                    $batch = [];
                }
            }
            if ($batch !== []) {
                $sql .= 'INSERT INTO `' . $table . '` (' . $columnList . ") VALUES\n" . implode(",\n", $batch) . ";\n";
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        if (file_put_contents($fullPath, $sql) === false) {
            throw new \RuntimeException('Nao foi possivel gravar o arquivo de backup.');
        }

        return [
            'arquivo' => $filename,
            'tamanho' => filesize($fullPath) ?: 0,
            'tabelas' => count($tables),
        ];
    }

    public static function list(): array
    {
        $dir = self::directory();
        $files = glob($dir . '/backup_*.sql') ?: [];
        $result = [];
        foreach ($files as $file) {
            $result[] = [
                'arquivo' => basename($file),
                'tamanho' => filesize($file) ?: 0,
                'data' => date('Y-m-d H:i:s', filemtime($file) ?: time()),
            ];
        }
        usort($result, static fn ($a, $b) => strcmp($b['arquivo'], $a['arquivo']));
        return $result;
    }

    public static function path(string $file): ?string
    {
        $file = basename($file);
        if (!preg_match('/^backup_[0-9]{8}_[0-9]{6}\.sql$/', $file)) {
            return null;
        }
        $path = self::directory() . '/' . $file;
        return is_file($path) ? $path : null;
    }

    public static function delete(string $file): bool
    {
        $path = self::path($file);
        if ($path === null) {
            return false;
        }
        return @unlink($path);
    }
}
