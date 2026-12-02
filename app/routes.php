<?php

/**
 * SIMRS Routing Definitions
 * Maps URL paths to ModuleControllers@method
 */

// Public Hospital Portal Routes (Accessible without login)
$router->get('/', 'PublicSite@index');
$router->get('/layanan', 'PublicSite@services');
$router->get('/jadwal-dokter', 'PublicSite@doctors');
$router->get('/daftar-online', 'PublicSite@booking');
$router->get('/cek-antrean', 'PublicSite@queueStatus');
$router->get('/privasi', 'PublicSite@privacy');
$router->get('/syarat', 'PublicSite@terms');

// Rate limit group for login/auth & public booking submit endpoints
$router->group(['middleware' => 'rateLimit'], function($router) {
    // Public Online Booking Submit
    $router->post('/daftar-online/submit', 'PublicSite@submitBooking');

    // Auth Guest Routes
    $router->get('/auth/login', 'Auth@login');
    $router->post('/auth/do-login', 'Auth@doLogin');
    $router->get('/auth/forgot-password', 'Auth@forgotPassword');
    $router->post('/auth/do-forgot-password', 'Auth@doForgotPassword');
    $router->get('/auth/reset-password', 'Auth@resetPassword');
    $router->post('/auth/do-reset-password', 'Auth@doResetPassword');
});

// Authenticated Routes (Requires active session)
$router->group(['middleware' => 'auth'], function($router) {
    // Dashboard Routes
    $router->get('/dashboard', 'Dashboard@index');
    $router->get('/dashboard/recent-activities', 'Dashboard@recentActivities');
    $router->get('/profile', 'Dashboard@profile');
    $router->post('/profile/update', 'Dashboard@updateProfile');

    // Integrasi SATUSEHAT & BPJS
    $router->get('/integrasi', 'Integration@index');
    $router->post('/integrasi/test', 'Integration@testConnection');

    // Auth Actions (Logged In)
    $router->get('/auth/logout', 'Auth@logout');
    $router->post('/auth/logout', 'Auth@logout');
    $router->get('/auth/change-password', 'Auth@changePassword');
    $router->post('/auth/do-change-password', 'Auth@doChangePassword');

    // Patient CRUD Routes
    $router->get('/patient', 'Patient@index');
    $router->get('/patient/create', 'Patient@create');
    $router->post('/patient/store', 'Patient@store');
    $router->get('/patient/detail/{id}', 'Patient@detail');
    $router->get('/patient/edit/{id}', 'Patient@edit');
    $router->post('/patient/update/{id}', 'Patient@update');
    $router->post('/patient/delete/{id}', 'Patient@delete');
    $router->get('/patient/search', 'Patient@search');
    $router->post('/patient/allergy/store/{id}', 'Patient@storeAllergy');
    $router->post('/patient/allergy/deactivate/{id}', 'Patient@deactivateAllergy');

    // Emergency (IGD) Routes
    $router->get('/emergency', 'Emergency@index');
    $router->get('/emergency/triage', 'Emergency@triage');
    $router->post('/emergency/triage/store', 'Emergency@storeTriage');
    $router->post('/emergency/disposition/{id}', 'Emergency@updateDisposition');

    // Consent Routes
    $router->get('/consent', 'Consent@index');
    $router->post('/consent/store', 'Consent@store');

    // Inpatient (Rawat Inap) Routes
    $router->get('/inpatient', 'Inpatient@index');
    $router->get('/inpatient/create', 'Inpatient@create');
    $router->post('/inpatient/store', 'Inpatient@store');
    $router->get('/inpatient/detail/{id}', 'Inpatient@detail');
    $router->get('/inpatient/beds', 'Inpatient@beds');
    $router->post('/inpatient/nursing-note/store', 'Inpatient@storeNursingNote');
    $router->post('/inpatient/transfer/{id}', 'Inpatient@transferBed');
    $router->post('/inpatient/discharge-summary/{id}', 'Inpatient@storeDischargeSummary');
    $router->post('/inpatient/discharge/{id}', 'Inpatient@discharge');

    // Master Data Routes
    $router->get('/master/hospital', 'Master@hospital');
    $router->post('/master/hospital/update', 'Master@updateHospital');
    $router->get('/master/department', 'Master@department');
    $router->post('/master/department/store', 'Master@storeDepartment');
    $router->post('/master/department/update/{id}', 'Master@updateDepartment');
    $router->post('/master/department/delete/{id}', 'Master@deleteDepartment');
    $router->get('/master/doctor', 'Master@doctor');
    $router->post('/master/doctor/store', 'Master@storeDoctor');
    $router->post('/master/doctor/update/{id}', 'Master@updateDoctor');
    $router->post('/master/doctor/delete/{id}', 'Master@deleteDoctor');
    $router->get('/master/polyclinic', 'Master@polyclinic');
    $router->post('/master/polyclinic/store', 'Master@storePolyclinic');
    $router->post('/master/polyclinic/update/{id}', 'Master@updatePolyclinic');
    $router->post('/master/polyclinic/delete/{id}', 'Master@deletePolyclinic');

    // Appointment & Queue Routes
    $router->get('/appointment', 'Appointment@index');
    $router->get('/appointment/create', 'Appointment@create');
    $router->post('/appointment/store', 'Appointment@store');
    $router->post('/appointment/update-status/{id}', 'Appointment@updateStatus');
    $router->get('/queue', 'Appointment@queue');
    $router->post('/queue/call/{id}', 'Appointment@callQueue');
    $router->get('/queue/display', 'Appointment@display');
    $router->get('/queue/active-calls', 'Appointment@activeCalls');
    $router->get('/schedule', 'Appointment@schedule');
    $router->post('/schedule/store', 'Appointment@storeSchedule');

    // Medical Records Routes
    $router->get('/medical-record', 'MedicalRecord@index');
    $router->get('/medical-record/icd10-autocomplete', 'MedicalRecord@icd10Autocomplete');
    $router->get('/medical-record/detail/{id}', 'MedicalRecord@detail');
    $router->get('/medical-record/create', 'MedicalRecord@create');
    $router->post('/medical-record/store', 'MedicalRecord@store');
    $router->post('/medical-record/verify/{id}', 'MedicalRecord@verify');
    $router->post('/medical-record/prescription/store/{id}', 'MedicalRecord@storePrescription');
    $router->post('/medical-record/lab-order/store/{id}', 'MedicalRecord@storeLabOrder');

    // Laboratory Routes
    $router->get('/laboratory/orders', 'Laboratory@orders');
    $router->get('/laboratory/results', 'Laboratory@results');
    $router->post('/laboratory/results/input/{id}', 'Laboratory@inputResults');
    $router->get('/laboratory/templates', 'Laboratory@templates');

    // Pharmacy Routes
    $router->get('/pharmacy/prescriptions', 'Pharmacy@prescriptions');
    $router->post('/pharmacy/prescriptions/dispense/{id}', 'Pharmacy@dispense');
    $router->get('/pharmacy/medicines', 'Pharmacy@medicines');
    $router->get('/pharmacy/stock', 'Pharmacy@stock');

    // Billing Routes
    $router->get('/billing/invoices', 'Billing@invoices');
    $router->get('/billing/invoices/pdf/{id}', 'Billing@invoicePdf');
    $router->post('/billing/invoices/add-item/{id}', 'Billing@addInvoiceItem');
    $router->post('/billing/invoices/split/{id}', 'Billing@updateSplitBilling');
    $router->get('/billing/payments', 'Billing@payments');
    $router->get('/billing/payments/receipt-pdf/{id}', 'Billing@receiptPdf');
    $router->post('/billing/payments/store', 'Billing@storePayment');
    $router->post('/billing/payments/refund/{id}', 'Billing@refundPayment');
    $router->get('/billing/outstanding', 'Billing@outstanding');
    $router->get('/billing/tariffs', 'Billing@tariffs');
    $router->post('/billing/tariffs/store', 'Billing@storeTariff');

    // Inventory Routes
    $router->get('/inventory/items', 'Inventory@items');
    $router->post('/inventory/items/store', 'Inventory@storeItem');
    $router->post('/inventory/items/update/{id}', 'Inventory@updateItem');
    $router->post('/inventory/items/delete/{id}', 'Inventory@deleteItem');
    $router->get('/inventory/purchase-orders', 'Inventory@purchaseOrders');
    $router->post('/inventory/purchase-orders/store', 'Inventory@storePurchaseOrder');
    $router->post('/inventory/purchase-orders/add-item/{id}', 'Inventory@addPurchaseOrderItem');
    $router->post('/inventory/purchase-orders/receive/{id}', 'Inventory@receivePurchaseOrder');
    $router->post('/inventory/purchase-orders/delete/{id}', 'Inventory@deletePurchaseOrder');
    $router->get('/inventory/suppliers', 'Inventory@suppliers');
    $router->post('/inventory/suppliers', 'Inventory@suppliers');
    $router->post('/inventory/suppliers/store', 'Inventory@storeSupplier');
    $router->post('/inventory/suppliers/update/{id}', 'Inventory@updateSupplier');
    $router->post('/inventory/suppliers/delete/{id}', 'Inventory@deleteSupplier');
    $router->get('/inventory/stock-opname', 'Inventory@stockOpname');
    $router->post('/inventory/stock-opname/store', 'Inventory@storeStockOpname');

    // HR Routes
    $router->get('/hr/employees', 'Hr@employees');
    $router->post('/hr/employees/store', 'Hr@storeEmployee');
    $router->post('/hr/employees/update/{id}', 'Hr@updateEmployee');
    $router->post('/hr/employees/delete/{id}', 'Hr@deleteEmployee');
    $router->get('/hr/attendance', 'Hr@attendance');
    $router->post('/hr/attendance', 'Hr@attendance');
    $router->get('/hr/shifts', 'Hr@shifts');
    $router->post('/hr/shifts/store', 'Hr@storeShift');
    $router->post('/hr/shifts/delete/{id}', 'Hr@deleteShift');
    $router->get('/hr/leaves', 'Hr@leaves');
    $router->post('/hr/leaves', 'Hr@leaves');
    $router->post('/hr/leaves/store', 'Hr@storeLeave');

    // Report Routes
    $router->get('/report/daily', 'Report@daily');
    $router->get('/report/monthly', 'Report@monthly');
    $router->get('/report/financial', 'Report@financial');
    $router->get('/report/custom', 'Report@custom');

    // Settings Routes
    $router->get('/settings/general', 'Settings@general');
    $router->post('/settings/general/update', 'Settings@updateGeneral');
    $router->get('/settings/users', 'Settings@users');
    $router->post('/settings/users/store', 'Settings@storeUser');
    $router->post('/settings/users/update/{id}', 'Settings@updateUser');
    $router->post('/settings/users/toggle-active/{id}', 'Settings@toggleActive');
    $router->post('/settings/users/delete/{id}', 'Settings@deleteUser');
    $router->get('/settings/roles', 'Settings@roles');
    $router->post('/settings/roles/toggle-permission', 'Settings@togglePermission');
    $router->get('/settings/backup', 'Settings@backup');
    $router->post('/settings/backup/run', 'Settings@runBackup');
    $router->post('/settings/backup/delete', 'Settings@deleteBackup');
    $router->get('/settings/backup/verify-download', 'Settings@verifyBackupDownload');
    $router->post('/settings/backup/download', 'Settings@downloadBackup');
    $router->get('/settings/audit', 'Settings@audit');
});
