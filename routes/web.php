<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\InsuranceController;
use App\Http\Controllers\Admin\PrescriptionController;
use App\Http\Controllers\Public\AppointmentTrackingController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\SuperAdmin\GalleryItemController;
use App\Http\Controllers\SuperAdmin\ProductController as SuperAdminProductController;
use App\Http\Controllers\SuperAdmin\CategoryController as SuperAdminCategoryController;
use App\Http\Controllers\Public\AppointmentController as PublicAppointmentController;
use App\Http\Controllers\Admin\AppointmentController as AdminAppointmentController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboard;

// Pages publiques
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/montures', [ProductController::class, 'index'])->name('products.index');
Route::get('/montures/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/a-propos', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::view('/mentions-legales', 'public.legal.mentions')->name('legal');
Route::view('/confidentialite', 'public.legal.confidentialite')->name('privacy');
Route::get('/comprendre-la-vision',[\App\Http\Controllers\Public\PageController::class, 'vision'])->name('vision');
Route::post('/contact', [PageController::class, 'contactStore'])->name('contact.store')->middleware('throttle:6,1');

Route::get('/rendez-vous', [PublicAppointmentController::class, 'create'])->name('appointment.create');
Route::post('/rendez-vous', [PublicAppointmentController::class, 'store'])->name('appointment.store')->middleware('throttle:6,1');
Route::get('/suivi-rendez-vous', [\App\Http\Controllers\Public\AppointmentTrackingController::class, 'show'])->name('appointment.track');
Route::post('/suivi-rendez-vous', [\App\Http\Controllers\Public\AppointmentTrackingController::class, 'track'])->name('appointment.track.search')->middleware('throttle:10,1');

// ---------- ESPACE SUPER-ADMIN ----------
Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', [SuperAdminDashboard::class, 'index'])->name('dashboard');
    Route::patch('gallery/{galleryItem}/visibility', [GalleryItemController::class, 'toggleVisibility'])->name('gallery.toggle-visibility');
    Route::resource('gallery', GalleryItemController::class)
        ->parameters(['gallery' => 'galleryItem'])
        ->except(['show']);
    Route::resource('categories', SuperAdminCategoryController::class)->except(['show']);
    Route::patch('users/{user}/active', [SuperAdminUserController::class, 'toggleActive'])->name('users.toggle-active');
    Route::resource('users', SuperAdminUserController::class)->except(['show']);
});

// ---------- ESPACE ADMIN / ÉQUIPE ----------
Route::middleware(['auth', 'role:opticien,admin,superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Commandes
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
    Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

    // Clients
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/export', [CustomerController::class, 'export'])->name('customers.export');
    Route::post('/customers/import', [CustomerController::class, 'import'])->name('customers.import');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::post('/customers/{customer}/access', \App\Http\Controllers\Admin\CustomerAccessController::class)->name('customers.access');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

    // Rendez-vous
    Route::get('/appointments', [AdminAppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/{appointment}', [AdminAppointmentController::class, 'show'])->name('appointments.show');
    Route::patch('/appointments/{appointment}/status', [AdminAppointmentController::class, 'updateStatus'])->name('appointments.update-status');

    // Produits
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/products/search-api', [AdminProductController::class, 'searchApi'])->name('products.search-api');
    Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
    Route::patch('/products/{product}/toggle-visibility', [AdminProductController::class, 'toggleVisibility'])->name('products.toggle-visibility');
    Route::patch('/products/{product}/toggle-availability', [AdminProductController::class, 'toggleAvailability'])->name('products.toggle-availability');

    // Achats / Stock
    Route::get('/purchases', [\App\Http\Controllers\Admin\PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [\App\Http\Controllers\Admin\PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [\App\Http\Controllers\Admin\PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{purchase}', [\App\Http\Controllers\Admin\PurchaseController::class, 'show'])->name('purchases.show');
    Route::get('/purchases/{purchase}/edit', [\App\Http\Controllers\Admin\PurchaseController::class, 'edit'])->name('purchases.edit');
    Route::put('/purchases/{purchase}', [\App\Http\Controllers\Admin\PurchaseController::class, 'update'])->name('purchases.update');
    Route::delete('/purchases/{purchase}', [\App\Http\Controllers\Admin\PurchaseController::class, 'destroy'])->name('purchases.destroy');

    // Comptabilité
    Route::get('/accounting', [\App\Http\Controllers\Admin\AccountingController::class, 'index'])->name('accounting.index');

    // Assurances
    Route::get('/insurances', [\App\Http\Controllers\Admin\InsuranceController::class, 'index'])->name('insurances.index');
    Route::get('/insurances/{insurance}/orders', [\App\Http\Controllers\Admin\InsuranceController::class, 'orders'])->name('insurances.orders');

    // Demandes de contact
    Route::get('/contact-requests', [\App\Http\Controllers\Admin\ContactRequestController::class, 'index'])->name('contact-requests.index');
    Route::patch('/contact-requests/{contactRequest}/processed', [\App\Http\Controllers\Admin\ContactRequestController::class, 'toggleProcessed'])->name('contact-requests.toggle-processed');
    Route::delete('/contact-requests/{contactRequest}', [\App\Http\Controllers\Admin\ContactRequestController::class, 'destroy'])->name('contact-requests.destroy');

    // Ordonnances
    Route::get('/prescriptions', [\App\Http\Controllers\Admin\PrescriptionController::class, 'index'])->name('prescriptions.index');
    Route::get('/prescriptions/{prescription}', [\App\Http\Controllers\Admin\PrescriptionController::class, 'show'])->name('prescriptions.show');
    Route::get('/prescriptions/{prescription}/file', [\App\Http\Controllers\Admin\PrescriptionController::class, 'file'])->name('prescriptions.file');
    Route::patch('/prescriptions/{prescription}/validate', [\App\Http\Controllers\Admin\PrescriptionController::class, 'validatePrescription'])->name('prescriptions.validate');
    Route::patch('/prescriptions/{prescription}/refuse', [\App\Http\Controllers\Admin\PrescriptionController::class, 'refuse'])->name('prescriptions.refuse');

    // Messagerie (ADMIN)
    Route::get('/messages', [\App\Http\Controllers\Admin\ConversationController::class, 'index'])->name('messages.index');
    Route::get('/messages/start', [\App\Http\Controllers\Admin\ConversationController::class, 'start'])->name('messages.start'); // ← ICI
    Route::get('/messages/{conversation}', [\App\Http\Controllers\Admin\ConversationController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}/reply', [\App\Http\Controllers\Admin\ConversationController::class, 'reply'])->name('messages.reply');

    // API Clients (Searchlist)
    Route::get('/api/customers', [\App\Http\Controllers\Admin\OrderController::class, 'apiCustomers'])->name('api.customers');
});

// ---------- ESPACE CLIENT ----------
Route::middleware([
    'auth',
    'role:client',
    \App\Http\Middleware\EnsureCustomerProfile::class,
    \App\Http\Middleware\EnsurePasswordChanged::class, // mot de passe provisoire → changement obligatoire d'abord
])->prefix('mon-espace')->name('client.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Client\DashboardController::class, 'index'])->name('dashboard');

    // Mot de passe (seules pages accessibles tant que le mot de passe provisoire n'est pas changé)
    Route::get('/mot-de-passe', [\App\Http\Controllers\Client\PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/mot-de-passe', [\App\Http\Controllers\Client\PasswordController::class, 'update'])->name('password.update')->middleware('throttle:6,1');

    // Commandes
    Route::get('/commandes', [\App\Http\Controllers\Client\OrderController::class, 'index'])->name('orders.index');
    Route::get('/commandes/{order}', [\App\Http\Controllers\Client\OrderController::class, 'show'])->name('orders.show');

    // Rendez-vous
    Route::get('/rendez-vous', [\App\Http\Controllers\Client\AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('/rendez-vous', [\App\Http\Controllers\Client\AppointmentController::class, 'store'])->name('appointments.store');

    // Messagerie (CLIENT) — messages/start RETIRÉE ici
    Route::get('/messages', [\App\Http\Controllers\Client\MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages', [\App\Http\Controllers\Client\MessageController::class, 'store'])->name('messages.store');
    Route::get('/messages/{conversation}', [\App\Http\Controllers\Client\MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}/reply', [\App\Http\Controllers\Client\MessageController::class, 'reply'])->name('messages.reply');
});

Route::middleware(['auth'])->get('/api/unread-count', function () {
    $user = Auth::user();

    if ($user->role === 'client' && $user->customer) {
        $messagesCount = \App\Models\Message::where('sender_role', 'staff')
            ->whereHas('conversation', fn($q) => $q->where('customer_id', $user->customer->id))
            ->whereDoesntHave('reads', fn($q) => $q->where('user_id', $user->id))->count();

        $appointmentsCount = \App\Models\Appointment::where('customer_id', $user->customer->id)
            ->whereIn('status', ['confirme', 'deplace', 'annule'])
            ->whereNull('client_notified_at')
            ->count();
    } else {
        $messagesCount = \App\Models\Message::where('sender_role', 'client')
            ->whereDoesntHave('reads', fn($q) => $q->where('user_id', $user->id))->count();
        $appointmentsCount = 0;
    }

    return response()->json([
        'messages' => $messagesCount,
        'appointments' => $appointmentsCount,
        'count' => $messagesCount,
    ]);
})->name('api.unread');

require __DIR__.'/auth.php';
