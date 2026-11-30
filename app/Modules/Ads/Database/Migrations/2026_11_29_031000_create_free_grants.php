<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Free places are given, not assumed: a user has them once the Admin's
     * activate switch hands them out at registration, or once a renew run
     * resets them for everybody. A run is one `free_grants` row.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('free_granted_at')->nullable()->after('terms_accepted_at');
            $table->date('free_cycle_started_on')->nullable()->after('free_granted_at');
        });

        // Everyone who already had the allowance keeps it, counted from the day
        // their account was created, exactly as it worked before.
        DB::table('users')->whereNull('free_granted_at')->update([
            'free_granted_at' => DB::raw('created_at'),
            'free_cycle_started_on' => DB::raw('date(created_at)'),
        ]);

        Schema::create('free_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status');
            $table->unsignedInteger('total_users')->default(0);
            $table->unsignedInteger('granted_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('free_grants');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['free_granted_at', 'free_cycle_started_on']);
        });
    }
};
