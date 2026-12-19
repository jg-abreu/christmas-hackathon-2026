<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Plain SQL dump of the app's database, written with PHP alone.
 *
 * The shared hosting may not allow running mysqldump from PHP, and the
 * database is small, so the app writes the CREATE TABLE and INSERT
 * statements itself. The file is gzipped and the last KEEP files are kept.
 * Restore by importing it in phpMyAdmin, or with `gunzip -c file | mysql db`.
 */
final class DatabaseBackup
{
    public const KEEP = 7;

    private const CHUNK = 500;

    public function __construct(private readonly Connection $db, private readonly string $dir)
    {
    }

    /** Writes a new backup and deletes the oldest ones. Returns the new file's path. */
    public function run(): string
    {
        File::ensureDirectoryExists($this->dir, 0700);
        $path = $this->dir.'/backup-'.now()->format('Y-m-d-His').'.sql.gz';

        $gz = gzopen($path, 'wb9');
        if ($gz === false) {
            throw new RuntimeException("Can't write $path");
        }
        try {
            gzwrite($gz, "-- Auditoria Noturna backup, ".now()->toIso8601String()."\n");
            foreach ($this->sql() as $statement) {
                gzwrite($gz, $statement."\n");
            }
        } finally {
            gzclose($gz);
        }
        chmod($path, 0600);
        $this->prune();

        return $path;
    }

    /** @return \Generator<string> */
    public function sql(): \Generator
    {
        $mysql = $this->db->getDriverName() === 'mysql';
        if ($mysql) {
            yield 'SET FOREIGN_KEY_CHECKS=0;';
        }
        foreach ($this->tables() as $table) {
            $q = $this->db->getSchemaGrammar()->wrapTable($table);
            yield "DROP TABLE IF EXISTS $q;";
            yield $this->createStatement($table).';';
            foreach ($this->db->table($table)->orderByRaw('1')->lazy(self::CHUNK) as $row) {
                $row = (array) $row;
                $columns = implode(', ', array_map(fn ($c) => $this->db->getQueryGrammar()->wrap($c), array_keys($row)));
                $values = implode(', ', array_map(fn ($v) => $this->literal($v), array_values($row)));
                yield "INSERT INTO $q ($columns) VALUES ($values);";
            }
        }
        if ($mysql) {
            yield 'SET FOREIGN_KEY_CHECKS=1;';
        }
    }

    /** @return list<string> */
    private function tables(): array
    {
        return collect($this->db->getSchemaBuilder()->getTableListing(schemaQualified: false))
            ->reject(fn (string $t) => str_starts_with($t, 'sqlite_'))
            ->sort()->values()->all();
    }

    private function createStatement(string $table): string
    {
        $grammar = $this->db->getSchemaGrammar();

        return match ($this->db->getDriverName()) {
            // SHOW CREATE TABLE returns the columns "Table" and "Create Table".
            'mysql', 'mariadb' => array_values((array) $this->db->selectOne('SHOW CREATE TABLE '.$grammar->wrapTable($table)))[1],
            'sqlite' => $this->db->selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table])->sql,
            default => throw new RuntimeException('Backups support MySQL and SQLite only'),
        };
    }

    private function literal(mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            default => $this->db->getPdo()->quote((string) $value),
        };
    }

    private function prune(): void
    {
        collect(File::glob($this->dir.'/backup-*.sql.gz'))
            ->sort()->reverse()->slice(self::KEEP)
            ->each(fn (string $old) => File::delete($old));
    }
}
