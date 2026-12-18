<?php
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\CarController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\OfficeController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SiteController;
use App\Models\Employee;
use Illuminate\Support\Facades\Route;

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/cars', 'cars')->name('cars');
    Route::get('/cars/{car}', 'car')->name('cars.show');
});
Route::view('/contact', 'pages.contact')->name('contact');
Route::get('/about', fn () => view('pages.info', ['title'=>'About VEYGO', 'items'=>['Who we are'=>'A car rental service with several offices.','Our promise'=>'Well kept cars and clear daily prices.']]))->name('about');
Route::get('/services', fn () => view('pages.info', ['title'=>'Services', 'items'=>['Online reservation'=>'Book from anywhere.','Pick-up and return'=>'Choose your office.','Payments'=>'Pay and keep a record.']]))->name('services');

Route::controller(AuthController::class)->group(function () {
    Route::middleware('guest:web,staff')->group(function () {
        Route::get('/login', 'showLogin')->name('login');
        Route::post('/login', 'login')->middleware('throttle:6,1')->name('login.store');
        Route::get('/staff/login', 'showStaffLogin')->name('staff.login');
        Route::post('/staff/login', 'staffLogin')->middleware('throttle:6,1')->name('staff.login.store');
        Route::view('/register', 'auth.register')->name('register');
        Route::post('/register', 'register')->name('register.store');
    });
    Route::post('/logout', 'logout')->name('logout');
});

Route::middleware('role:customer')->controller(CustomerController::class)->group(function () {
    Route::get('/my-reservations', 'reservations')->name('reservations');
    Route::get('/profile', 'profile')->name('profile');
});

Route::prefix('admin')->name('admin.')->group(function () {
    foreach (Employee::ACCESS as $section => $roles) {
        if (in_array($section, ['cars','offices','customers','employees','payments'])) continue; // registered below
        $route = match ($section) {
            'dashboard' => Route::get('/', [AdminController::class, 'dashboard']),
            'reports' => Route::get('/reports', [ReportController::class, 'index']),
            'handover' => Route::get('/handover', [HandoverController::class, 'index']),
            default => Route::get("/$section", [AdminController::class, $section]),
        };
        $route->middleware('role:'.implode(',', $roles))->name($section);
    }
});

Route::middleware('role:customer')->controller(ReservationController::class)->group(function () {
    Route::post('/cars/{car}/book', 'store')->middleware('throttle:10,1')->name('cars.book');
    Route::get('/my-reservations/{reservation}', 'show')->name('reservations.show');
    Route::post('/my-reservations/{reservation}/cancel', 'cancel')->name('reservations.cancel');
});

Route::prefix('admin')->name('admin.')->controller(ReservationController::class)->group(function () {
    Route::get('/reservations/{reservation}', 'staffShow')->middleware('role:'.implode(',', Employee::ACCESS['reservations']))->name('reservations.show');
    Route::middleware('role:'.implode(',', Employee::MANAGE))->group(function () {
        Route::post('/reservations/{reservation}/payments', 'pay')->name('reservations.pay');
        Route::post('/reservations/{reservation}/{action}', 'staffAction')->whereIn('action', ['approve','reject','cancel'])->name('reservations.action');
        Route::post('/payments/{payment}/paid', 'markPaid')->name('payments.paid');
    });
});

Route::prefix('admin/reservations/{reservation}')->name('admin.')->middleware('role:'.implode(',', Employee::ACCESS['handover']))->controller(HandoverController::class)->group(function () {
    Route::get('/pickup', 'pickupForm')->name('pickup.form');
    Route::post('/pickup', 'pickup')->name('pickup');
    Route::get('/return', 'returnForm')->name('return.form');
    Route::post('/return', 'return')->name('return');
});

// Account management: each user edits only their own record.
Route::middleware('role:customer')->controller(ProfileController::class)->group(function () {
    Route::get('/profile/edit', 'edit')->name('profile.edit');
    Route::put('/profile', 'update')->name('profile.update');
    Route::put('/profile/password', 'password')->middleware('throttle:6,1')->name('password.update');
});
Route::middleware('role:'.implode(',', Employee::ACCESS['dashboard']))->prefix('admin')->name('admin.')->controller(ProfileController::class)->group(function () {
    Route::get('/profile', 'edit')->name('profile');
    Route::put('/profile', 'update')->name('profile.update');
    Route::put('/password', 'password')->middleware('throttle:6,1')->name('password.update');
});

// Management sections: read access from Employee::ACCESS, write access from each controller.
$sections = ['cars'=>[CarController::class, ['create','store','edit','update','destroy']], 'offices'=>[OfficeController::class, ['create','store','edit','update','destroy']],
    'customers'=>[AdminCustomerController::class, ['edit','update','destroy']], 'employees'=>[EmployeeController::class, ['create','store','edit','update','destroy']], 'payments'=>[PaymentController::class, ['edit','update','destroy']]];
Route::prefix('admin')->name('admin.')->group(function () use ($sections) {
    foreach ($sections as $key => [$controller, $writes]) {
        $read = 'role:'.implode(',', Employee::ACCESS[$key]);
        $write = 'role:'.implode(',', $key === 'offices' || $key === 'employees' ? ['admin'] : Employee::MANAGE);
        Route::middleware($write)->group(function () use ($key, $controller, $writes) {
            if (in_array('create', $writes)) { Route::get("/$key/create", [$controller, 'create'])->name("$key.create"); Route::post("/$key", [$controller, 'store'])->name("$key.store"); }
            Route::get("/$key/{id}/edit", [$controller, 'edit'])->name("$key.edit");
            Route::put("/$key/{id}", [$controller, 'update'])->name("$key.update");
            Route::delete("/$key/{id}", [$controller, 'destroy'])->name("$key.destroy");
        });
        Route::middleware($read)->group(function () use ($key, $controller) {
            Route::get("/$key", [$controller, 'index'])->name($key);
            Route::get("/$key/{id}", [$controller, 'show'])->whereNumber('id')->name("$key.show");
        });
    }
});

Route::get('/admin/reports/export', [ReportController::class, 'export'])->middleware('role:'.implode(',', Employee::ACCESS['reports']))->name('admin.reports.export');
