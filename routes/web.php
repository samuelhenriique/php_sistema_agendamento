<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Site público
Route::get('/', HomeController::class)->name('home');
Route::get('/horarios', AvailabilityController::class)->middleware('throttle:60,1')->name('availability');
Route::post('/agendar', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
Route::get('/agendamento/{appointment}', [BookingController::class, 'show'])->name('booking.show');
Route::post('/agendamento/{appointment}/cancelar', [BookingController::class, 'cancel'])->name('booking.cancel');
Route::post('/agendamento/{appointment}/confirmar', [BookingController::class, 'confirm'])->middleware('throttle:10,1')->name('booking.confirm');

// Autenticação do painel
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [LoginController::class, 'create'])->name('login');
    Route::post('/admin/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/admin/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Painel administrativo
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/numeros', Admin\InsightsController::class)->name('insights');

    Route::get('/agendamentos', [Admin\AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/agendamentos/novo', [Admin\AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/agendamentos', [Admin\AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/horarios', [Admin\AppointmentController::class, 'slots'])->name('appointments.slots');
    Route::get('/agendamentos/{appointment}', [Admin\AppointmentController::class, 'show'])->name('appointments.show');
    Route::patch('/agendamentos/{appointment}/status', [Admin\AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::patch('/agendamentos/{appointment}/remarcar', [Admin\AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
    Route::post('/agendamentos/{appointment}/lembrete', [Admin\AppointmentController::class, 'remind'])->name('appointments.remind');
    Route::patch('/agendamentos/{appointment}/valor', [Admin\AppointmentController::class, 'updateTotal'])->name('appointments.total');

    Route::resource('servicos', Admin\ServiceController::class)
        ->except('show')
        ->parameters(['servicos' => 'service'])
        ->names('services');

    Route::get('/clientes', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/clientes/buscar', [Admin\CustomerController::class, 'lookup'])->name('customers.lookup');
    Route::get('/clientes/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
    Route::post('/clientes/{customer}/chamar', [Admin\CustomerController::class, 'winback'])->name('customers.winback');

    // Agenda: bloqueios, pausas e feriados
    Route::get('/bloqueios', [Admin\ScheduleBlockController::class, 'index'])->name('blocks.index');
    Route::post('/bloqueios', [Admin\ScheduleBlockController::class, 'store'])->name('blocks.store');
    Route::delete('/bloqueios/{block}', [Admin\ScheduleBlockController::class, 'destroy'])->name('blocks.destroy');
    Route::post('/bloqueios/feriado', [Admin\ScheduleBlockController::class, 'toggleHoliday'])->name('blocks.holiday');

    // Site: galeria, depoimentos e leva e traz
    Route::resource('galeria', Admin\GalleryController::class)
        ->except('show')->parameters(['galeria' => 'item'])->names('gallery');
    Route::resource('depoimentos', Admin\ReviewController::class)
        ->except('show')->parameters(['depoimentos' => 'review'])->names('reviews');
    Route::resource('leva-e-traz', Admin\DeliveryZoneController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['leva-e-traz' => 'zone'])->names('zones');
});
