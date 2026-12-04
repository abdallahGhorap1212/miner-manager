<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Refuse UPDATE and DELETE in the database itself. The model guard does
     * not run for a query that skips Eloquent.
     */
    public function up(): void
    {
        match (Schema::getConnection()->getDriverName()) {
            'sqlite' => $this->sqlite(),
            'mysql', 'mariadb' => $this->mysql(),
            'pgsql' => $this->pgsql(),
            default => null,
        };
    }

    public function down(): void
    {
        match (Schema::getConnection()->getDriverName()) {
            'sqlite' => $this->dropSqlite(),
            'mysql', 'mariadb' => $this->dropMysql(),
            'pgsql' => $this->dropPgsql(),
            default => null,
        };
    }

    private function sqlite(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER pool_changes_no_update
            BEFORE UPDATE ON pool_changes
            BEGIN
                SELECT RAISE(ABORT, 'Audit log entries are immutable.');
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER pool_changes_no_delete
            BEFORE DELETE ON pool_changes
            BEGIN
                SELECT RAISE(ABORT, 'Audit log entries are immutable.');
            END
        SQL);
    }

    private function mysql(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER pool_changes_no_update
            BEFORE UPDATE ON pool_changes
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log entries are immutable.'
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER pool_changes_no_delete
            BEFORE DELETE ON pool_changes
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log entries are immutable.'
        SQL);
    }

    private function pgsql(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION pool_changes_immutable()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                RAISE EXCEPTION 'Audit log entries are immutable.';
            END;
            $$
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER pool_changes_no_update
            BEFORE UPDATE ON pool_changes
            FOR EACH ROW EXECUTE PROCEDURE pool_changes_immutable()
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER pool_changes_no_delete
            BEFORE DELETE ON pool_changes
            FOR EACH ROW EXECUTE PROCEDURE pool_changes_immutable()
        SQL);
    }

    private function dropSqlite(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS pool_changes_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS pool_changes_no_delete');
    }

    private function dropMysql(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS pool_changes_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS pool_changes_no_delete');
    }

    private function dropPgsql(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS pool_changes_no_update ON pool_changes');
        DB::unprepared('DROP TRIGGER IF EXISTS pool_changes_no_delete ON pool_changes');
        DB::unprepared('DROP FUNCTION IF EXISTS pool_changes_immutable()');
    }
};
