<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nachzügler-Migration: gleicht bestehende `virtual_assets`-Tabellen an den
 * aktuellen Stand der Create-Migration an.
 *
 * Grund: Auf früher installierten Servern wurde die Tabelle angelegt, BEVOR der
 * Block „Cloud-Instanz / VM" (host_ref … disk_gb) und die clientseitig
 * verschlüsselten Produkt-Key-Spalten (product_key_cipher, product_key_owner_id)
 * zur Create-Migration hinzugekommen sind. Da diese als bereits ausgeführt
 * vermerkt ist, legt `migrate` die fehlenden Spalten nicht mehr an — daher
 * SQLSTATE[42S22] „Unknown column 'host_ref'" beim Anlegen.
 *
 * Bewusst idempotent (Schema::hasColumn): läuft gefahrlos auf Servern, die die
 * Spalten schon haben (frische Installationen) wie auf solchen, denen sie fehlen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('virtual_assets', function (Blueprint $table) {
            // Produkt-Key (nur clientseitig verschlüsselt, siehe crypto.js)
            if (! Schema::hasColumn('virtual_assets', 'product_key_cipher')) {
                $table->text('product_key_cipher')->nullable()->after('assigned_to');
            }
            if (! Schema::hasColumn('virtual_assets', 'product_key_owner_id')) {
                $table->foreignId('product_key_owner_id')->nullable()->after('product_key_cipher')
                    ->constrained('users')->nullOnDelete();
            }

            // Cloud-Instanz / VM
            if (! Schema::hasColumn('virtual_assets', 'host_ref')) {
                $table->string('host_ref', 255)->nullable()->after('billing_cycle');
            }
            if (! Schema::hasColumn('virtual_assets', 'hostname')) {
                $table->string('hostname', 255)->nullable()->after('host_ref');
            }
            if (! Schema::hasColumn('virtual_assets', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('hostname');
            }
            if (! Schema::hasColumn('virtual_assets', 'os')) {
                $table->string('os', 255)->nullable()->after('ip_address');
            }
            if (! Schema::hasColumn('virtual_assets', 'vcpu')) {
                $table->unsignedSmallInteger('vcpu')->nullable()->after('os');
            }
            if (! Schema::hasColumn('virtual_assets', 'ram_gb')) {
                $table->unsignedInteger('ram_gb')->nullable()->after('vcpu');
            }
            if (! Schema::hasColumn('virtual_assets', 'disk_gb')) {
                $table->unsignedInteger('disk_gb')->nullable()->after('ram_gb');
            }
        });
    }

    public function down(): void
    {
        Schema::table('virtual_assets', function (Blueprint $table) {
            foreach ([
                'product_key_owner_id',
                'product_key_cipher',
                'disk_gb',
                'ram_gb',
                'vcpu',
                'os',
                'ip_address',
                'hostname',
                'host_ref',
            ] as $column) {
                if (Schema::hasColumn('virtual_assets', $column)) {
                    // Foreign-Key vor dem Spalten-Drop lösen (nur diese eine Spalte hat einen).
                    if ($column === 'product_key_owner_id') {
                        $table->dropConstrainedForeignId('product_key_owner_id');

                        continue;
                    }
                    $table->dropColumn($column);
                }
            }
        });
    }
};
