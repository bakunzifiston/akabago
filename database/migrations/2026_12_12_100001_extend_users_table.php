<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Never expose the auto-increment id in URLs or APIs (child-safety: no enumeration).
            $table->char('public_id', 26)->nullable()->unique()->after('id');
            // INTERFACE language preference only. Not content, instruction or audio language.
            $table->string('locale', 10)->nullable()->after('password');
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->string('status', 20)->default('active')->index()->after('locale');
            $table->string('pin_hash')->nullable()->after('status');
            $table->timestamp('last_login_at')->nullable()->after('pin_hash');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn(['public_id', 'locale', 'phone', 'status', 'pin_hash', 'last_login_at']);
        });
    }
};
