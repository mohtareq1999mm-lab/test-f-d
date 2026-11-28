<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Admin can hand the free package to every registered user at once, and
     * can leave it on so every new registration gets it. A run is one
     * `package_grants` row: the users are granted in chunks, and the row says
     * how far the run got.
     */
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            // Only the free package uses it: while on, a new registration is
            // granted this package without the Admin pressing anything.
            $table->boolean('auto_grant')->default(false)->after('is_free');
        });

        Schema::create('package_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status');
            $table->unsignedInteger('total_users')->default(0);
            $table->unsignedInteger('granted_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['package_id', 'status']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('grant_id')->nullable()->after('granted_by')
                ->constrained('package_grants')->nullOnDelete();

            // A run reaches a user once, so a retried chunk cannot grant twice.
            $table->unique(['grant_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropUnique(['grant_id', 'user_id']);
            $table->dropConstrainedForeignId('grant_id');
        });

        Schema::dropIfExists('package_grants');

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('auto_grant');
        });
    }
};
