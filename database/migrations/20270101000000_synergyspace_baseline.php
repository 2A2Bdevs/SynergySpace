<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use Phinx\Migration\IrreversibleMigrationException;

/**
 * Phase 1–6D baseline: create a fresh database OR adopt a verified existing one.
 * Never deletes, changes, or inserts application data when adopting.
 */
final class SynergyspaceBaseline extends AbstractMigration
{
    private const VERSION = 20270101000000;
    private const TRACKING = 'phinxlog';

    public function up(): void
    {
        $base=dirname(__DIR__).'/baselines/';
        $raw=file_get_contents($base.'phase6d_schema.sql');
        $manifest=file_get_contents($base.'phase6d_tables.json');
        if($raw===false || $manifest===false) throw new RuntimeException('Baseline files missing.');
        $expected=json_decode($manifest,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($expected)||count($expected)!==31||count(array_unique($expected))!==31) throw new RuntimeException('Invalid table manifest.');
        foreach($expected as $table)$this->identifier($table);
        sort($expected,SORT_STRING);

        $db=$this->fetchRow('SELECT DATABASE() AS current_db');
        $target=$db['current_db']??'';
        $this->identifier($target);
        $actual=$this->applicationTables($target);

                if ($actual === []) {

            $sql = str_replace("\r\n", "\n", $raw);

            $statements = array_values(array_filter(
                array_map(
                    'trim',
                    preg_split('/;[ \t]*(?:\n|$)/', trim($sql))
                ),
                static fn($s) => $s !== ''
            ));

            if (count($statements) !== 111) {
                throw new RuntimeException(
                    'Expected 111 SQL statements, found '
                    . count($statements)
                );
            }

            foreach ($statements as $statement) {

                if (
                    !preg_match(
                        '/^(CREATE TABLE|ALTER TABLE) `([a-z_]+)`/i',
                        $statement,
                        $m
                    )
                    || !in_array($m[2], $expected, true)
                ) {
                    throw new RuntimeException(
                        'Unexpected baseline DDL.'
                    );
                }

                if (str_contains(rtrim($statement, ';'), ';')) {
                    throw new RuntimeException(
                        'Unexpected SQL delimiter.'
                    );
                }
            }

            foreach ($statements as $statement) {
                $this->execute($statement);
            }

            if ($this->applicationTables($target) !== $expected) {
                throw new RuntimeException(
                    'Created table set does not match baseline.'
                );
            }

            echo "Created 31 baseline tables in a previously empty database. No user data imported.\n";

            return;
        }

        // Existing database is never altered by this migration. Fail closed unless
        // a separately migrated reference on the same server is explicitly named.
        if($actual!==$expected){
            throw new RuntimeException('Existing database table set differs from baseline. Missing: '.implode(', ',array_diff($expected,$actual)).'; extra: '.implode(', ',array_diff($actual,$expected)).'. No application DDL run.');
        }
        $reference=getenv('SYNERGYSPACE_BASELINE_REFERENCE');
        if($reference===false||$reference==='') throw new RuntimeException('Existing schema detected. First migrate a separate empty baseline_test database, then set SYNERGYSPACE_BASELINE_REFERENCE. No application DDL run.');
        $this->identifier($reference);
        if(strcasecmp($reference,$target)===0) throw new RuntimeException('Reference must be a different database.');
        if($this->applicationTables($reference)!==$expected) throw new RuntimeException('Reference schema is incomplete or contains extra tables.');
        $versions=$this->fetchAll('SELECT version FROM '.$this->identifier($reference).'.'.self::TRACKING.' ORDER BY version');
        if(count($versions)!==1||(string)($versions[0]['version']??'')!==(string)self::VERSION) throw new RuntimeException('Reference must contain exactly the applied baseline migration, without later migrations.');

        $different=[];
        foreach($expected as $table){
            if($this->definition($target,$table)!==$this->definition($reference,$table))$different[]=$table;
        }
        if($different!==[]) throw new RuntimeException('Schema differs from clean reference: '.implode(', ',$different).'. No application DDL run. Do not force or fake the baseline.');
        echo "Verified all 31 existing table definitions against the clean reference. No application data changed; Phinx will record the baseline.\n";
    }

    public function down(): void
    {
        throw new IrreversibleMigrationException('Baseline rollback is prohibited to protect existing SynergySpace data. Restore a verified backup if necessary.');
    }

    private function identifier(string $name): string
    {
        if(!preg_match('/\A[A-Za-z0-9_]+\z/',$name))throw new RuntimeException('Unsafe database/table identifier.');
        return '`'.$name.'`';
    }

    /** Includes views as unexpected objects; only the tracking table is excluded. */
    private function applicationTables(string $database): array
    {
        $this->identifier($database);
        $rows=$this->fetchAll("SELECT TABLE_NAME AS table_name FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='".$database."' ORDER BY TABLE_NAME");
        $tables=[];
        foreach($rows as $row){
            $name=(string)$row['table_name'];
            if($name!==self::TRACKING)$tables[]=$name;
        }
        sort($tables,SORT_STRING);
        return $tables;
    }

    private function definition(string $database,string $table): string
    {
        $row=$this->fetchRow('SHOW CREATE TABLE '.$this->identifier($database).'.'.$this->identifier($table));
        if(!isset($row['Create Table']))throw new RuntimeException('Expected a base table: '.$table);
        // Row counts, timestamps and data are not compared. The next auto-increment
        // counter is a property of existing data and is deliberately ignored.
        $ddl=preg_replace('/\s+AUTO_INCREMENT=\d+\b/i','',(string)$row['Create Table']);
        if(!is_string($ddl))throw new RuntimeException('Could not normalize table definition.');
        return trim(str_replace("\r\n","\n",$ddl));
    }
}
