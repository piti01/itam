<?php

/*
|--------------------------------------------------------------------------
|  Virtual assets (software / cloud / other) and their templates
|--------------------------------------------------------------------------
*/

return [

    // List & header
    'index_title' => 'Virtual assets',
    'new' => 'Add virtual asset',
    'create' => 'Create',
    'edit' => 'Edit virtual asset',
    'details' => 'Details',
    'search_placeholder' => 'Search (name, number, publisher …)',
    'none_found' => 'No virtual assets found.',
    'back_to_list' => 'Back to the list',

    // Filters
    'all_types' => 'All types',
    'all_statuses' => 'All statuses',
    'support_expiring' => 'Expiring soon',

    // Types (keys from config/assetmanagement.php → virtual_asset_types)
    'type' => 'Type',
    'type_software' => 'Software',
    'type_cloud' => 'Cloud',
    'type_instance' => 'Cloud instance / VM',
    'type_virtual' => 'Virtual',

    // Fields
    'name_field' => 'Name',
    'name_placeholder' => 'e.g. Windows Server 2025 – DC01',
    'suggest_hint' => 'Type to get suggestions from your templates.',
    'publisher' => 'Publisher / vendor',
    'version' => 'Version',
    'product_key' => 'Product key',
    'license_type' => 'License type',
    'license_type_placeholder' => 'e.g. Volume, OEM, Subscription',
    'seats' => 'Seats',
    'seats_hint' => 'Number of seats/licenses. Limits how many devices can be linked.',
    'seats_exceeded' => 'Too many devices: this license has only :seats seats, but :count are selected. Please reduce the selection or increase the seat count.',
    'provider' => 'Cloud provider',
    'provider_placeholder' => 'e.g. Microsoft 365, AWS, Azure',
    'account_ref' => 'Subscription / account ID',
    'recurring_cost' => 'Recurring cost',
    'billing_cycle' => 'Billing',
    'host_ref' => 'Region / host',
    'host_ref_placeholder' => 'e.g. eu-central-1, ESXi cluster 01',
    'hostname' => 'Hostname / FQDN',
    'hostname_placeholder' => 'e.g. dc01.internal.example.com',
    'ip_address' => 'IP address',
    'ip_address_placeholder' => 'e.g. 10.0.4.12',
    'os' => 'Operating system',
    'os_placeholder' => 'e.g. Windows Server 2025, Ubuntu 24.04',
    'vcpu' => 'vCPUs',
    'ram_gb' => 'RAM (GB)',
    'disk_gb' => 'Storage (GB)',
    'assigned_to' => 'Assigned to',
    'price' => 'Purchase price',
    'purchase_date' => 'Purchase date',
    'expiry' => 'Expiry / EOL',
    'expiry_hint' => 'End-of-life (software) or contract/renewal end (cloud). Basis for the expiry overview.',

    // Billing cycles
    'cycle_monthly' => 'monthly',
    'cycle_yearly' => 'yearly',
    'cycle_once' => 'one-off',

    // Expiry state
    'active' => 'valid',
    'expiring_soon' => 'expiring soon',
    'expired' => 'expired',

    // Hardware links
    'linked_hardware' => 'Linked devices',
    'linked_hardware_hint' => 'Multi-select with Ctrl/Cmd. Only devices of the selected client.',
    'linked_hardware_none' => 'No devices linked.',
    'linked_from_hardware' => 'Software / virtual assets',
    'linked_from_hardware_none' => 'No virtual assets linked.',

    // Notes
    'notes_empty' => 'No notes.',

    // Status messages
    'created_named' => '“:name” has been created (:tag).',
    'saved' => 'Changes have been saved.',
    'deleted_named' => '“:name” has been deleted.',
    'delete_confirm' => 'Really delete “:name”?',

    // Templates
    'templates' => 'Templates (virtual)',
    'template_new' => 'New template',
    'template_edit' => 'Edit template',
    'template_create' => 'Create template',
    'template_search' => 'Search templates …',
    'template_name_placeholder' => 'e.g. Windows Server 2025',
    'template_none' => 'No templates yet. Add recurring software/services once – type, publisher and version are then filled in automatically.',
    'template_first' => 'Add first template',
    'template_delete' => 'Delete template',
    'template_delete_hint' => 'Existing assets stay unchanged – the template is only a fill-in helper.',
];
