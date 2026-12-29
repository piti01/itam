<?php

return [

    // Filter names for screen readers
    'age' => 'Age',
    'support' => 'Support',

    // Form sections
    'section_product' => 'Manufacturer and serial number',
    'section_purchase' => 'Purchase and warranty',
    'index_title' => 'Devices',
    'new' => 'New device',
    'edit' => 'Edit device',
    'create' => 'Create device',
    'details' => 'Device details',
    'search_placeholder' => 'Search by name, number, serial number, person …',
    'all_statuses' => 'All statuses',
    'all_categories' => 'All categories',
    'any_age' => 'Any age',
    'older_than' => 'older than :years years',
    'support_all' => 'Support: all',
    'support_expiring' => 'Support expiring',
    'none_found' => 'No devices found.',

    'tag' => 'Inventory no.',
    'tag_auto_hint' => 'leave empty = automatic (e.g. :example)',
    'label' => 'Name',
    'serial' => 'Serial number',
    'serial_multi_hint' => 'Separate multiple serial numbers with a comma or semicolon – one device is created per number (the inventory no. is then assigned automatically).',
    'serial_too_long' => 'A single serial number may not exceed 255 characters.',
    'assigned_to' => 'Assigned to',
    'purchase_date' => 'Purchase date',
    'warranty_until' => 'Support / warranty end',
    'warranty_end' => 'Warranty end',
    'age_years' => ':years yrs',
    'suggest_hint' => 'Existing devices are suggested – selecting one fills in category, manufacturer and model automatically.',
    'select_device' => 'Please select at least one device.',

    'support_expired' => 'expired',
    'support_soon' => 'expiring',
    'support_active' => 'active',

    // Warranty badge on the device details (more explicit than the short form above)
    'warranty_valid' => 'Warranty valid',
    'warranty_expired' => 'Warranty expired',
    'warranty_soon' => 'Warranty expiring soon',

    'notes_empty' => 'No notes recorded.',
    'notes_placeholder' => 'Notes on this device …',
    'notes_save' => 'Save notes',
    'notes_saved' => 'Notes have been saved.',

    'delete_confirm' => 'Really delete device “:name”?',
    'created' => 'Device has been created.',
    'deleted' => 'Device has been deleted.',
    'tenant_field' => 'Client / customer',
    'tenant_locked' => 'The client cannot be changed after creation.',
    'name_field' => 'Item description / name',
    'name_placeholder' => 'e.g. Notebook Lenovo ThinkPad T14',
    'tag_hint' => 'Appears as the number on the label.',
    'assigned_placeholder' => 'Person or department',
    'price' => 'Purchase price (€)',
    'created_named' => 'Device “:name” has been created (no. :tag).',
    'created_bulk' => ':count devices have been created.',
    'create_and_another' => 'Create & add another',
    'duplicate' => 'Duplicate',
    'saved' => 'Changes have been saved.',
    'deleted_named' => 'Device “:name” has been deleted.',
    'warranty_type' => 'Warranty type',
    'warranty_type_none' => '— none —',
    'warranty_type_hint' => 'Templates are maintained under Inventory → Warranty types.',
];
