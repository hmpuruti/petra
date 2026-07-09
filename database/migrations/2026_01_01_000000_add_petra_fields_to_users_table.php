<?php

use App\Enum\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            // Role is stored as an unsigned integer bitmask cast to App\Enum\Role.
            $table->unsignedInteger('role')->default(Role::DataEntryOfficer->value)->after('phone');
            $table->boolean('is_super_admin')->default(false)->after('role');
            // 1 = active, 0 = suspended (kept as a small int, no DB enum type).
            $table->unsignedTinyInteger('status')->default(1)->after('is_super_admin');
            $table->timestamp('last_login_at')->nullable()->after('status');

            $table->index('role');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role', 'is_super_admin', 'status', 'last_login_at']);
        });
    }
};
