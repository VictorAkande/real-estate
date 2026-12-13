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
        'staff' => 'WSP-ST-',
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

        // Human resources
        'hr.view' => ['hr', 'head_admin'],
        'attendance.view' => ['hr', 'head_admin', 'manager'],
        'attendance.kiosk' => ['attendance'],
        'staff_reports.review' => ['hr', 'head_admin', 'manager'],
        'queries.issue' => ['hr', 'head_admin'],

        // Site stock inventory. "stock.record" holders only see sites they supervise.
        'stock.manage' => ['head_admin'],
        'stock.record' => ['site_supervisor'],
    ],

    /*
    | Roles that clock in/out and submit weekly reports. The Attendance role is a
    | shared front-desk kiosk account, so it does neither itself.
    */
    'attendance_roles' => ['accountant', 'hr', 'head_admin', 'site_supervisor', 'manager', 'staff', 'driver', 'secretary'],

    /*
    | Time zone for attendance dates and times. Times are stored in UTC.
    */
    'timezone' => env('ERP_TIMEZONE', 'Africa/Lagos'),

    /*
    | Staff who clock in after this time (24h, in the time zone above) are marked late.
    */
    'late_after' => env('ERP_LATE_AFTER', '09:00'),

    /*
    | Real sign-in emails for roles that have one. erp:testers (run on every
    | deploy) gives these roles this email instead of tester.<role>@worlden.test,
    | renaming the old tester account if it exists so its data is kept.
    */
    'role_emails' => [
        'md' => 'wsdirector01@gmail.com',
        'secretary' => 'secretarydepartment01@gmail.com',
        'head_admin' => 'worldensettlerhq@gmail.com',
        'hr' => 'worldensettlerservices@gmail.com',
        'accountant' => 'worldensettlerproperties@gmail.com',
    ],

    /*
    | Starting password for the role accounts above and the tester accounts.
    | Every deploy creates missing accounts with it, and resets it only on
    | accounts whose owner has not yet chosen their own password (they must on
    | first login). Set ERP_TESTER_PASSWORD= (empty) to stop deploys doing this.
    */
    'tester_password' => env('ERP_TESTER_PASSWORD', '12345678'),

];
