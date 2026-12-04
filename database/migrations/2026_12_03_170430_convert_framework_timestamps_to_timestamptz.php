<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Converts the moments in the framework tables from `timestamp` to
 * `timestamptz`. The stored values are Moscow wall-clock time: the
 * application writes them in APP_TIMEZONE (Europe/Moscow) without an offset,
 * as the production data shows (personal_access_tokens.last_used_at matches
 * the creation time of the link made in the same request). The zone is named
 * here rather than read from the config: it is a fact about the stored data.
 *
 * The tables are tiny, so the ALTERs rewrite them within the lock budget;
 * lock_timeout makes a busy table fail the migration instead of queueing
 * writers behind it.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private const COLUMNS = [
        'users' => ['email_verified_at', 'created_at', 'updated_at'],
        'password_reset_tokens' => ['created_at'],
        'personal_access_tokens' => ['last_used_at', 'expires_at', 'created_at', 'updated_at'],
        'failed_jobs' => ['failed_at'],
    ];

    private const WRITE_ZONE = 'Europe/Moscow';

    public function down(): void
    {
        $this->convert('timestamp(0) without time zone');
    }

    public function up(): void
    {
        $this->convert('timestamp(0) with time zone');
    }

    /**
     * One ALTER per table, all inside the migration's transaction. Either
     * direction reads and writes the values as Moscow wall-clock time.
     */
    private function convert(string $type): void
    {
        DB::statement("SET LOCAL lock_timeout = '5s'");
        DB::statement("SET LOCAL statement_timeout = '5s'");

        foreach (self::COLUMNS as $table => $columns) {
            $changes = array_map(
                fn (string $column): string => sprintf(
                    '%1$s TYPE %2$s USING %1$s AT TIME ZONE \'%3$s\'',
                    $column,
                    $type,
                    self::WRITE_ZONE,
                ),
                $columns,
            );

            DB::statement(sprintf('ALTER TABLE %s ALTER COLUMN %s', $table, implode(', ALTER COLUMN ', $changes)));
        }
    }
};
