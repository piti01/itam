<?php

/*
|--------------------------------------------------------------------------
|  Virtuelle Assets (Software / Cloud / sonstige) und deren Vorlagen
|--------------------------------------------------------------------------
*/

return [

    // Liste & Kopf
    'index_title' => 'Virtuelle Assets',
    'new' => 'Virtuelles Asset anlegen',
    'create' => 'Anlegen',
    'edit' => 'Virtuelles Asset bearbeiten',
    'details' => 'Details',
    'search_placeholder' => 'Suchen (Name, Nummer, Hersteller …)',
    'none_found' => 'Keine virtuellen Assets gefunden.',
    'back_to_list' => 'Zurück zur Übersicht',

    // Filter
    'all_types' => 'Alle Typen',
    'all_statuses' => 'Alle Status',
    'support_expiring' => 'Läuft bald aus',

    // Typen (Schlüssel aus config/assetmanagement.php → virtual_asset_types)
    'type' => 'Typ',
    'type_software' => 'Software',
    'type_cloud' => 'Cloud',
    'type_instance' => 'Cloud-Instanz / VM',
    'type_virtual' => 'Virtuell',

    // Felder
    'name_field' => 'Bezeichnung',
    'name_placeholder' => 'z. B. Windows Server 2025 – DC01',
    'suggest_hint' => 'Tippen für Vorschläge aus den Vorlagen.',
    'publisher' => 'Hersteller / Anbieter',
    'version' => 'Version',
    'product_key' => 'Produkt-Key',
    'license_type' => 'Lizenzart',
    'license_type_placeholder' => 'z. B. Volumen, OEM, Abonnement',
    'seats' => 'Lizenzanzahl',
    'seats_hint' => 'Anzahl der Plätze/Lizenzen. Begrenzt, wie viele Geräte verknüpft werden dürfen.',
    'seats_exceeded' => 'Zu viele Geräte: Diese Lizenz hat nur :seats Plätze, ausgewählt sind :count. Bitte Auswahl reduzieren oder Lizenzanzahl erhöhen.',
    'provider' => 'Cloud-Anbieter',
    'provider_placeholder' => 'z. B. Microsoft 365, AWS, Azure',
    'account_ref' => 'Abo-/Konto-ID',
    'recurring_cost' => 'Laufende Kosten',
    'billing_cycle' => 'Abrechnung',
    'host_ref' => 'Region / Host',
    'host_ref_placeholder' => 'z. B. eu-central-1, ESXi-Cluster 01',
    'hostname' => 'Hostname / FQDN',
    'hostname_placeholder' => 'z. B. dc01.intern.example.com',
    'ip_address' => 'IP-Adresse',
    'ip_address_placeholder' => 'z. B. 10.0.4.12',
    'os' => 'Betriebssystem',
    'os_placeholder' => 'z. B. Windows Server 2025, Ubuntu 24.04',
    'vcpu' => 'vCPUs',
    'ram_gb' => 'RAM (GB)',
    'disk_gb' => 'Speicher (GB)',
    'assigned_to' => 'Zugewiesen an',
    'price' => 'Kaufpreis',
    'purchase_date' => 'Kaufdatum',
    'expiry' => 'Ablauf / EOL',
    'expiry_hint' => 'End-of-Life (Software) bzw. Vertrags-/Verlängerungsende (Cloud). Grundlage der Auslauf-Übersicht.',

    // Abrechnungszyklen
    'cycle_monthly' => 'monatlich',
    'cycle_yearly' => 'jährlich',
    'cycle_once' => 'einmalig',

    // Ablaufzustand
    'active' => 'gültig',
    'expiring_soon' => 'läuft bald aus',
    'expired' => 'abgelaufen',

    // Verknüpfung zu Hardware
    'linked_hardware' => 'Verknüpfte Geräte',
    'linked_hardware_hint' => 'Mehrfachauswahl mit Strg/Cmd. Nur Geräte des gewählten Mandanten.',
    'linked_hardware_none' => 'Keine Geräte verknüpft.',
    'linked_from_hardware' => 'Software / virtuelle Assets',
    'linked_from_hardware_none' => 'Keine virtuellen Assets verknüpft.',

    // Notizen
    'notes_empty' => 'Keine Notizen hinterlegt.',

    // Statusmeldungen
    'created_named' => '„:name" wurde angelegt (:tag).',
    'saved' => 'Änderungen wurden gespeichert.',
    'deleted_named' => '„:name" wurde gelöscht.',
    'delete_confirm' => '„:name" wirklich löschen?',

    // Vorlagen
    'templates' => 'Vorlagen (virtuell)',
    'template_new' => 'Neue Vorlage',
    'template_edit' => 'Vorlage bearbeiten',
    'template_create' => 'Vorlage anlegen',
    'template_search' => 'Vorlagen suchen …',
    'template_name_placeholder' => 'z. B. Windows Server 2025',
    'template_none' => 'Noch keine Vorlagen. Lege häufig wiederkehrende Software/Dienste einmal an – beim Erfassen werden Typ, Hersteller und Version dann automatisch ausgefüllt.',
    'template_first' => 'Erste Vorlage anlegen',
    'template_delete' => 'Vorlage löschen',
    'template_delete_hint' => 'Bereits erfasste Assets bleiben unverändert – die Vorlage dient nur als Ausfüllhilfe.',
];
