<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('name', 160);
            $table->string('email', 200)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 20)->default('customer')->index();

            // Feingranulare Rechte je Benutzer (bewusst einzelne Boolean-Spalten,
            // in der DB auswertbar; für Admins/Mandanten-Admins wirkungslos).
            $table->boolean('may_print_labels')->default(false);
            $table->boolean('may_manage_assets')->default(false);
            $table->boolean('may_manage_support')->default(false);

            // Persönliche Etiketten-Vorgaben (NULL = Systemstandard aus config).
            $table->unsignedSmallInteger('label_dpi')->nullable();     // 203/300 dpi
            $table->string('label_format', 32)->nullable();            // Schlüssel aus label_formats

            // Persönlicher Standard-Status neuer Geräte (NULL = Systemstandard aus config).
            $table->string('default_asset_status', 32)->nullable();

            // Persönliche Anzeigesprache (NULL = automatisch, siehe SetLocale).
            $table->string('locale', 5)->nullable();

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
