<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** سجل العملاء: زيارات بيسجّلها «مسجّل العملاء» من لوحة /staff (والأدمن بيشوفها من /admin). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_records', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('area')->nullable();
            $table->text('address');
            $table->string('service')->nullable();
            $table->date('visit_date');
            $table->unsignedSmallInteger('devices_count')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('phone');
            $table->index('visit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_records');
    }
};
