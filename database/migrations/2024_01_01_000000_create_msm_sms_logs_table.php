<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('msm_sms_logs', function (Blueprint $table) {
            $table->id();

            // Alıcı
            $table->string('recipient');              // Telefon nömrəsi

            // Göndərici
            $table->string('sender_name')->nullable(); // Göndərən adı

            // Mesaj
            $table->text('message');                   // SMS mətni
            $table->enum('driver', ['http', 'xml'])->default('http');

            // API cavabı
            $table->string('message_id')->nullable();  // MSM message_id / task_id
            $table->integer('charge')->nullable();     // Silinən kredit
            $table->decimal('balance', 10, 2)->nullable(); // Qalan balans

            // Status
            $table->tinyInteger('status')->default(0);
            // 0=Pending, 1=Enroute, 2=Delivered, 3=Expired,
            // 5=Undeliverable, 8=Rejected, 9=ExpiredLocal

            // Xəta (göndərilmə zamanı)
            $table->integer('error_code')->nullable();
            $table->string('error_text')->nullable();

            // Metadata
            $table->string('model_type')->nullable();  // Polimorfik əlaqə üçün
            $table->unsignedBigInteger('model_id')->nullable();
            $table->index(['model_type', 'model_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('msm_sms_logs');
    }
};
