<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AcessoController;
use App\Http\Controllers\DisponibilidadeController;
use App\Http\Controllers\AgendarController;
use App\Http\Controllers\InicioController;
use Illuminate\Support\Facades\Route;

// Site público
Route::get('/', InicioController::class)->name('home');
Route::view('/privacidade', 'privacidade')->name('privacy');

// Mapa do site para o Google
Route::get('/sitemap.xml', fn () => response()->view('sitemap', [], 200, ['Content-Type' => 'application/xml; charset=UTF-8']))->name('sitemap');
Route::get('/horarios', DisponibilidadeController::class)->middleware('throttle:60,1')->name('availability');
Route::post('/agendar', [AgendarController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
Route::get('/agendamento/{appointment}', [AgendarController::class, 'show'])->middleware('throttle:60,1')->name('booking.show');
Route::post('/agendamento/{appointment}/cancelar', [AgendarController::class, 'cancel'])->middleware('throttle:10,1')->name('booking.cancel');
Route::post('/agendamento/{appointment}/confirmar', [AgendarController::class, 'confirm'])->middleware('throttle:10,1')->name('booking.confirm');

// Autenticação do painel
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AcessoController::class, 'create'])->name('login');
    Route::post('/admin/login', [AcessoController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/admin/logout', [AcessoController::class, 'destroy'])->middleware('auth')->name('logout');

// Painel administrativo (dono e funcionários)
// PDF do orçamento pelo link do WhatsApp (assinado: só abre com a assinatura certa)
Route::get('/orcamento/{quote}.pdf', App\Http\Controllers\OrcamentoPublicoController::class)
    ->middleware(['signed', 'throttle:30,1'])->name('quotes.pdf');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\VisaoGeralController::class)->name('dashboard');
    Route::get('/agenda', Admin\AgendaController::class)->name('agenda');
    Route::get('/pulso', Admin\PulsoController::class)->middleware('throttle:30,1')->name('pulse');

    // Minha conta: nome, e-mail e senha
    Route::get('/conta', [Admin\ContaController::class, 'edit'])->name('account.edit');
    Route::put('/conta', [Admin\ContaController::class, 'update'])->name('account.update');

    // Avisos no celular (painel instalado como app)
    Route::post('/notificacoes/assinar', [Admin\NotificacaoController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/notificacoes/cancelar', [Admin\NotificacaoController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/notificacoes/teste', [Admin\NotificacaoController::class, 'test'])->middleware('throttle:6,1')->name('push.test');

    Route::get('/agendamentos', [Admin\AgendamentoController::class, 'index'])->name('appointments.index');
    Route::get('/agendamentos/novo', [Admin\AgendamentoController::class, 'create'])->name('appointments.create');
    Route::post('/agendamentos', [Admin\AgendamentoController::class, 'store'])->name('appointments.store');
    Route::get('/horarios', [Admin\AgendamentoController::class, 'slots'])->name('appointments.slots');
    Route::get('/agendamentos/{appointment}', [Admin\AgendamentoController::class, 'show'])->name('appointments.show');
    Route::patch('/agendamentos/{appointment}/status', [Admin\AgendamentoController::class, 'updateStatus'])->name('appointments.status');
    Route::patch('/agendamentos/{appointment}/remarcar', [Admin\AgendamentoController::class, 'reschedule'])->name('appointments.reschedule');
    Route::post('/agendamentos/{appointment}/lembrete', [Admin\AgendamentoController::class, 'remind'])->name('appointments.remind');
    Route::post('/agendamentos/{appointment}/pronto', [Admin\AgendamentoController::class, 'ready'])->name('appointments.ready');
    Route::post('/agendamentos/{appointment}/fotos', [Admin\FotoAgendamentoController::class, 'store'])->name('appointments.photos.store');
    Route::delete('/agendamentos/{appointment}/fotos/{photo}', [Admin\FotoAgendamentoController::class, 'destroy'])->name('appointments.photos.destroy');

    Route::get('/clientes', [Admin\ClienteController::class, 'index'])->name('customers.index');
    Route::get('/clientes/buscar', [Admin\ClienteController::class, 'lookup'])->name('customers.lookup');
    Route::get('/clientes/{customer}', [Admin\ClienteController::class, 'show'])->name('customers.show');
    Route::post('/clientes/{customer}/chamar', [Admin\ClienteController::class, 'winback'])->name('customers.winback');
    Route::patch('/clientes/{customer}/anotacoes', [Admin\ClienteController::class, 'notes'])->name('customers.notes');

    // Agenda: bloqueios, pausas e feriados
    Route::get('/bloqueios', [Admin\BloqueioController::class, 'index'])->name('blocks.index');
    Route::post('/bloqueios', [Admin\BloqueioController::class, 'store'])->name('blocks.store');
    Route::delete('/bloqueios/{block}', [Admin\BloqueioController::class, 'destroy'])->name('blocks.destroy');
    Route::post('/bloqueios/feriado', [Admin\BloqueioController::class, 'toggleHoliday'])->name('blocks.holiday');

    // Só o dono: dinheiro, preços, site e configurações
    Route::middleware('owner')->group(function () {
        Route::get('/numeros', Admin\NumerosController::class)->name('insights');
        Route::get('/despesas', [Admin\DespesaController::class, 'index'])->name('expenses.index');
        Route::post('/despesas', [Admin\DespesaController::class, 'store'])->name('expenses.store');
        Route::delete('/despesas/{expense}', [Admin\DespesaController::class, 'destroy'])->name('expenses.destroy');
        Route::delete('/clientes/{customer}', [Admin\ClienteController::class, 'destroy'])->name('customers.destroy');

        // Planilhas (CSV para Excel / Google Planilhas)
        Route::get('/exportar/agendamentos', [Admin\ExportacaoController::class, 'appointments'])->name('export.appointments');
        Route::get('/exportar/clientes', [Admin\ExportacaoController::class, 'customers'])->name('export.customers');
        Route::get('/exportar/despesas', [Admin\ExportacaoController::class, 'expenses'])->name('export.expenses');
        Route::patch('/agendamentos/{appointment}/valor', [Admin\AgendamentoController::class, 'updateTotal'])->name('appointments.total');
        Route::post('/agendamentos/{appointment}/fotos/galeria', [Admin\FotoAgendamentoController::class, 'publish'])->name('appointments.photos.publish');

        // Orçamentos em PDF para o cliente
        Route::get('/orcamentos', [Admin\OrcamentoController::class, 'index'])->name('quotes.index');
        Route::get('/orcamentos/novo', [Admin\OrcamentoController::class, 'create'])->name('quotes.create');
        Route::post('/orcamentos', [Admin\OrcamentoController::class, 'store'])->name('quotes.store');
        Route::get('/orcamentos/{quote}', [Admin\OrcamentoController::class, 'show'])->name('quotes.show');
        Route::get('/orcamentos/{quote}/pdf', [Admin\OrcamentoController::class, 'pdf'])->name('quotes.pdf');
        Route::delete('/orcamentos/{quote}', [Admin\OrcamentoController::class, 'destroy'])->name('quotes.destroy');

        Route::get('/configuracoes', [Admin\ConfiguracaoController::class, 'edit'])->name('settings.edit');
        Route::put('/configuracoes', [Admin\ConfiguracaoController::class, 'update'])->name('settings.update');
        Route::post('/backup', [Admin\CopiaSegurancaController::class, 'store'])->middleware('throttle:6,1')->name('backup.store');
        Route::get('/backup/{arquivo}', [Admin\CopiaSegurancaController::class, 'show'])->where('arquivo', '[A-Za-z0-9._-]+')->name('backup.show');

        Route::get('/usuarios', [Admin\UsuarioController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [Admin\UsuarioController::class, 'store'])->name('users.store');
        Route::patch('/usuarios/{user}', [Admin\UsuarioController::class, 'update'])->name('users.update');
        Route::delete('/usuarios/{user}', [Admin\UsuarioController::class, 'destroy'])->name('users.destroy');

        Route::resource('servicos', Admin\ServicoController::class)
            ->except('show')
            ->parameters(['servicos' => 'service'])
            ->names('services');

        // Site: galeria, depoimentos e leva e traz
        Route::resource('galeria', Admin\GaleriaController::class)
            ->except('show')->parameters(['galeria' => 'item'])->names('gallery');
        Route::resource('depoimentos', Admin\AvaliacaoController::class)
            ->except('show')->parameters(['depoimentos' => 'review'])->names('reviews');
        Route::resource('leva-e-traz', Admin\ZonaEntregaController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['leva-e-traz' => 'zone'])->names('zones');
    });
});
