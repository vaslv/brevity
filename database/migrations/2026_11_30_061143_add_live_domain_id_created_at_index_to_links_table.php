<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Postgres refuses CREATE INDEX CONCURRENTLY inside a transaction block.
     */
    public $withinTransaction = false;

    public function down(): void
    {
        DB::statement('drop index concurrently if exists links_live_domain_id_created_at_index');
    }

    /**
     * Both domain-selection strategies aggregate each pool domain's live links
     * by creation time: round-robin takes max(created_at), coldest counts links
     * created within the rolling window. The partial index answers both with
     * an index range scan instead of reading every link of the domain, and skips
     * soft-deleted links the SoftDeletes scope filters out anyway.
     *
     * Built concurrently so link creation is not blocked on a large table. A
     * failed concurrent build leaves an invalid index behind, which is dropped
     * first so a retried migration rebuilds it.
     */
    public function up(): void
    {
        DB::statement('drop index concurrently if exists links_live_domain_id_created_at_index');

        DB::statement(<<<'SQL'
            create index concurrently links_live_domain_id_created_at_index
                on links (domain_id, created_at)
                where deleted_at is null
            SQL);
    }
};
