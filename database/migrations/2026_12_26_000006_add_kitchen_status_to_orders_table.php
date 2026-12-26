<?php

use App\Enums\KitchenStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('kitchen_status')->default(KitchenStatus::Pending->value)->after('status')->index();
            $table->timestamp('kitchen_completed_at')->nullable()->after('kitchen_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['kitchen_status', 'kitchen_completed_at']);
        });
    }
};
