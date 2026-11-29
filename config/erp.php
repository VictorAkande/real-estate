<?php

/*
|--------------------------------------------------------------------------
| Worlden Settlers ERP
|--------------------------------------------------------------------------
|
| Settings for the staff-facing ERP module served under /erp. It has its
| own staff accounts (erp_staff table) and its own "erp" auth guard, so it
| never shares logins with the public website's admin panel.
|
*/

return [

    'name' => env('ERP_NAME', 'Worlden Settlers ERP'),

    /*
    | Company details printed on receipts, letters and agreements.
    */
    'company' => [
        'name' => env('ERP_COMPANY_NAME', 'Worlden Settler Properties'),
        'address' => env('ERP_COMPANY_ADDRESS', ''),
        'phone' => env('ERP_COMPANY_PHONE', ''),
        'email' => env('ERP_COMPANY_EMAIL', ''),
        'signatory_name' => env('ERP_SIGNATORY_NAME', ''),
        'signatory_title' => env('ERP_SIGNATORY_TITLE', 'Managing Director'),
    ],

    /*
    | Prefixes for the numbers the system issues.
    */
    'numbering' => [
        'client' => 'WSP-CL-',
        'purchase' => 'WSP-SUB-',
        'receipt' => 'WSP-RCT-',
        'document' => 'WSP-DOC-',
    ],

    /*
    | Disk where bank tellers (proof of payment) are stored. "local" keeps
    | them private under storage/app/private and serves them only to
    | signed-in ERP staff.
    */
    'uploads_disk' => env('ERP_UPLOADS_DISK', 'local'),

    /*
    | The ten entry points. "md" is the superuser and can do everything.
    */
    'roles' => [
        'md' => 'Managing Director',
        'accountant' => 'Accountant',
        'hr' => 'Human Resources',
        'head_admin' => 'Head of Administration',
        'site_supervisor' => 'Site Supervisor',
        'manager' => 'Manager',
        'staff' => 'Staff',
        'attendance' => 'Attendance',
        'driver' => 'Company Driver',
        'secretary' => 'Secretary',
    ],

    /*
    | Which roles may use each feature. The MD is always allowed, so it is
    | not listed. Edit these lists to change who can do what.
    */
    'permissions' => [
        'staff.manage' => ['hr'],
        'broadcasts.send' => ['head_admin'],

        'estates.view' => ['head_admin', 'manager', 'secretary', 'accountant'],
        'estates.manage' => ['head_admin'],
        'plots.allocate' => ['head_admin', 'secretary'],

        'clients.view' => ['head_admin', 'manager', 'secretary', 'accountant'],
        'clients.manage' => ['head_admin', 'secretary'],

        'payments.view' => ['head_admin', 'manager', 'accountant'],
        'payments.record' => ['accountant'],

        'documents.manage' => ['head_admin', 'secretary'],

        'reports.defaulters' => ['head_admin', 'manager', 'secretary', 'accountant'],
        'reports.sales' => ['head_admin', 'manager'],
    ],

    /*
    | Features planned for the next phase, shown on the dashboards of roles
    | whose own tools are not built yet.
    */
    'coming_next' => [
        'hr' => ['Staff records', 'Attendance records', 'Staff reports and queries'],
        'site_supervisor' => ['Site stock: materials received, issued and in use'],
        'attendance' => ['Staff sign-in and sign-out'],
        'driver' => ['Driver records'],
        'staff' => ['Attendance sign-in', 'Weekly reports', 'Query responses'],
        'manager' => ['Staff weekly reports'],
    ],

];
