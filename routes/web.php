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
Route::get('/agendamento/{appointment}', [BookingController::class, 'show'])->middleware('throttle:60,1')->name('booking.show');
Route::post('/agendamento/{appointment}/cancelar', [BookingController::class, 'cancel'])->middleware('throttle:10,1')->name('booking.cancel');
Route::post('/agendamento/{appointment}/confirmar', [BookingController::class, 'confirm'])->middleware('throttle:10,1')->name('booking.confirm');

// Autenticação do painel
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [LoginController::class, 'create'])->name('login');
    Route::post('/admin/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/admin/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Painel administrativo (dono e funcionários)
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/agenda', Admin\AgendaController::class)->name('agenda');
    Route::get('/pulso', Admin\PulseController::class)->middleware('throttle:30,1')->name('pulse');

    // Minha conta: nome, e-mail e senha
    Route::get('/conta', [Admin\AccountController::class, 'edit'])->name('account.edit');
    Route::put('/conta', [Admin\AccountController::class, 'update'])->name('account.update');

    // Avisos no celular (painel instalado como app)
    Route::post('/notificacoes/assinar', [Admin\PushController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/notificacoes/cancelar', [Admin\PushController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/notificacoes/teste', [Admin\PushController::class, 'test'])->middleware('throttle:6,1')->name('push.test');

    Route::get('/agendamentos', [Admin\AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/agendamentos/novo', [Admin\AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/agendamentos', [Admin\AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/horarios', [Admin\AppointmentController::class, 'slots'])->name('appointments.slots');
    Route::get('/agendamentos/{appointment}', [Admin\AppointmentController::class, 'show'])->name('appointments.show');
    Route::patch('/agendamentos/{appointment}/status', [Admin\AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::patch('/agendamentos/{appointment}/remarcar', [Admin\AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
    Route::post('/agendamentos/{appointment}/lembrete', [Admin\AppointmentController::class, 'remind'])->name('appointments.remind');
    Route::post('/agendamentos/{appointment}/pronto', [Admin\AppointmentController::class, 'ready'])->name('appointments.ready');
    Route::post('/agendamentos/{appointment}/fotos', [Admin\AppointmentPhotoController::class, 'store'])->name('appointments.photos.store');
    Route::delete('/agendamentos/{appointment}/fotos/{photo}', [Admin\AppointmentPhotoController::class, 'destroy'])->name('appointments.photos.destroy');

    Route::get('/clientes', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/clientes/buscar', [Admin\CustomerController::class, 'lookup'])->name('customers.lookup');
    Route::get('/clientes/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
    Route::post('/clientes/{customer}/chamar', [Admin\CustomerController::class, 'winback'])->name('customers.winback');
    Route::patch('/clientes/{customer}/anotacoes', [Admin\CustomerController::class, 'notes'])->name('customers.notes');

    // Agenda: bloqueios, pausas e feriados
    Route::get('/bloqueios', [Admin\ScheduleBlockController::class, 'index'])->name('blocks.index');
    Route::post('/bloqueios', [Admin\ScheduleBlockController::class, 'store'])->name('blocks.store');
    Route::delete('/bloqueios/{block}', [Admin\ScheduleBlockController::class, 'destroy'])->name('blocks.destroy');
    Route::post('/bloqueios/feriado', [Admin\ScheduleBlockController::class, 'toggleHoliday'])->name('blocks.holiday');

    // Só o dono: dinheiro, preços, site e configurações
    Route::middleware('owner')->group(function () {
        Route::get('/numeros', Admin\InsightsController::class)->name('insights');
        Route::get('/despesas', [Admin\ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/despesas', [Admin\ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/despesas/{expense}', [Admin\ExpenseController::class, 'destroy'])->name('expenses.destroy');

        // Planilhas (CSV para Excel / Google Planilhas)
        Route::get('/exportar/agendamentos', [Admin\ExportController::class, 'appointments'])->name('export.appointments');
        Route::get('/exportar/clientes', [Admin\ExportController::class, 'customers'])->name('export.customers');
        Route::get('/exportar/despesas', [Admin\ExportController::class, 'expenses'])->name('export.expenses');
        Route::patch('/agendamentos/{appointment}/valor', [Admin\AppointmentController::class, 'updateTotal'])->name('appointments.total');
        Route::post('/agendamentos/{appointment}/fotos/galeria', [Admin\AppointmentPhotoController::class, 'publish'])->name('appointments.photos.publish');

        Route::get('/configuracoes', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/configuracoes', [Admin\SettingsController::class, 'update'])->name('settings.update');

        Route::get('/usuarios', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [Admin\UserController::class, 'store'])->name('users.store');
        Route::patch('/usuarios/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::delete('/usuarios/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

        Route::resource('servicos', Admin\ServiceController::class)
            ->except('show')
            ->parameters(['servicos' => 'service'])
            ->names('services');

        // Site: galeria, depoimentos e leva e traz
        Route::resource('galeria', Admin\GalleryController::class)
            ->except('show')->parameters(['galeria' => 'item'])->names('gallery');
        Route::resource('depoimentos', Admin\ReviewController::class)
            ->except('show')->parameters(['depoimentos' => 'review'])->names('reviews');
        Route::resource('leva-e-traz', Admin\DeliveryZoneController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['leva-e-traz' => 'zone'])->names('zones');
    });
});
