<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Virtuelle Assets (Software, Cloud-Abos, Cloud-Instanzen/VMs, sonstige) –
 * bewusst eigene Tabelle, damit die geräte-spezifische assets-Tabelle
 * unangetastet bleibt. Die Typen teilen sich diese Tabelle über die Spalte
 * `type`; nur die jeweils relevanten Zusatzfelder werden befüllt (siehe config
 * virtual_asset_types).
 *
 * Produkt-Keys liegen ausschließlich clientseitig verschlüsselt vor
 * (`product_key_cipher`, entschlüsselbar nur vom Erfasser `product_key_owner_id`);
 * es gibt bewusst keine Klartext-Spalte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('virtual_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();

            $table->string('type', 20)->default('software')->index();  // software | cloud | instance | virtual

            $table->string('asset_tag', 64)->nullable()->unique();     // z. B. MUS-000042 (Mandanten-Präfix)
            $table->uuid('public_id')->unique();                       // nicht erratbare Detail-URL

            $table->string('name', 255);                               // z. B. „Windows Server 2025 – DC01"
            $table->string('publisher', 255)->nullable();              // Hersteller/Anbieter
            $table->string('version', 100)->nullable();

            $table->string('status', 20)->default('active')->index();
            $table->string('assigned_to', 255)->nullable();

            // Produkt-Key: nur clientseitig verschlüsselt (Envelope, siehe crypto.js).
            $table->text('product_key_cipher')->nullable();            // Base64: version|iv|ciphertext+tag
            $table->foreignId('product_key_owner_id')->nullable()      // wessen Master Key ihn verschlüsselt hat
                ->constrained('users')->nullOnDelete();

            // Lizenz-/Softwarefelder
            $table->string('license_type', 100)->nullable();           // OEM, Volumen, Abo, dauerhaft …
            $table->unsignedInteger('seats')->nullable();              // Anzahl Lizenzen/Plätze

            // Cloud-Felder (Abo & Instanz)
            $table->string('provider', 255)->nullable();               // AWS, Azure, Microsoft 365 …
            $table->string('account_ref', 255)->nullable();            // Abo-/Subscription-/Konto-ID
            $table->decimal('recurring_cost', 10, 2)->nullable();      // laufende Kosten je Zyklus
            $table->string('billing_cycle', 20)->nullable();           // monthly | yearly | once

            // Cloud-Instanz / VM
            $table->string('host_ref', 255)->nullable();               // Region (Cloud) bzw. Host/Cluster (VM)
            $table->string('hostname', 255)->nullable();               // Hostname / FQDN
            $table->string('ip_address', 45)->nullable();              // IPv4/IPv6
            $table->string('os', 255)->nullable();                     // Betriebssystem
            $table->unsignedSmallInteger('vcpu')->nullable();          // virtuelle CPUs
            $table->unsignedInteger('ram_gb')->nullable();             // Arbeitsspeicher (GB)
            $table->unsignedInteger('disk_gb')->nullable();            // Speicher (GB)

            // Für alle Typen
            $table->date('purchase_date')->nullable();
            $table->date('expires_on')->nullable();                    // EOL (Software) bzw. Vertrags-/Verlängerungsende (Cloud)
            $table->decimal('purchase_price', 10, 2)->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'type']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'name']);
            $table->index('expires_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('virtual_assets');
    }
};
