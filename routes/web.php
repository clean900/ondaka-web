<?php

declare(strict_types=1);

use App\Domains\Assembleia\Http\Controllers\AssembleiaController;
use App\Domains\Assembleia\Http\Controllers\VotacaoController;
use App\Domains\Faq\Http\Controllers\FaqController;
use App\Domains\Condominio\Http\Controllers\CondominioController;
use App\Domains\Condominio\Http\Controllers\EdificioController;
use App\Domains\Condominio\Http\Controllers\FraccaoController;
use App\Domains\Condominio\Http\Controllers\TipoFraccaoController;
use App\Domains\Condomino\Http\Controllers\CondominoController;
use App\Domains\Condomino\Http\Controllers\ContratoOcupacaoController;
use App\Domains\Feature\Http\Controllers\AdminFeaturesController;
use App\Domains\Feature\Http\Controllers\FuncionalidadesController;
use App\Domains\Integracao\Sms\Http\Controllers\AdminSmsController;
use App\Domains\Integracao\Sms\Http\Controllers\SmsSenderAdminController;
use App\Domains\Payment\Http\Controllers\AdminOrdemController;
use App\Domains\Payment\Http\Controllers\FacturaController;
use App\Domains\Payment\Http\Controllers\OrdemController;
use App\Domains\Payment\Http\Controllers\PagamentoController;
use App\Domains\Subscription\Http\Controllers\AdminSubscricoesController;
use App\Domains\Subscription\Http\Controllers\SuperAdminSubscricaoConfigController;
use App\Domains\Subscription\Http\Controllers\SuperAdminFacturasPlataformaController;
use App\Domains\Subscription\Http\Controllers\SuperAdminDashboardController;
use App\Domains\Subscription\Http\Controllers\SuperAdminClientesController;
use App\Domains\Permissoes\Http\Controllers\SuperAdminPermissoesController;
use App\Domains\Bi\Http\Controllers\Web\BiDashboardController;
use App\Domains\Reserva\Http\Controllers\Web\ReservaController;
use App\Domains\Facturacao\Http\Controllers\Web\AcordosGestorController;
use App\Domains\Nps\Http\Controllers\Web\NpsGestoraController;
use App\Domains\Nps\Http\Controllers\Web\NpsConfiguracaoController;
use App\Domains\Nps\Http\Controllers\Web\SuperAdminNpsController;
use App\Domains\Marketplace\Http\Controllers\Web\SuperAdminMarketplaceController;
use App\Domains\Comunicados\Http\Controllers\SuperAdminComunicadosController;
use App\Domains\Subscription\Http\Controllers\SubscricaoController;
use App\Domains\Encomenda\Http\Controllers\EncomendaWebController;
use App\Domains\Visitor\Http\Controllers\Web\VisitantesWebController;
use App\Domains\Tickets\Http\Controllers\Web\TicketsWebController;
use App\Domains\Financas\Http\Controllers\ContaBancariaController;
use App\Domains\Financas\Http\Controllers\DespesaController;
use App\Http\Controllers\DocumentosController;
use App\Http\Controllers\Auth\DoisFactoresController;
use App\Http\Controllers\Web\PerfilController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Redirect raiz para login ou dashboard
Route::get('/', function () {
    // Utilizadores autenticados → dashboard
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    // Visitantes → landing page pública (Blade: o texto vem no HTML do servidor)
    return app()->call([app(\App\Http\Controllers\LandingController::class), 'index']);
})->middleware(\App\Http\Middleware\PaginaPublicaBlade::class)->name('landing');

Route::get('/catalogo', [\App\Http\Controllers\CatalogoController::class, 'index'])
    ->middleware(\App\Http\Middleware\PaginaPublicaBlade::class)
    ->name('catalogo');

// Loja pública de add-ons (data-driven da tabela features). A rota faltava →
// o link "Loja" no nav da landing dava 404.
Route::get('/loja', [\App\Http\Controllers\LojaController::class, 'index'])
    ->middleware(\App\Http\Middleware\PaginaPublicaBlade::class)
    ->name('loja');

// Páginas legais (HTML estático em public/)
Route::get('/privacidade', function () {
    return response()->file(public_path('privacidade.html'));
})->name('privacidade');

Route::get('/termos', function () {
    return response()->file(public_path('termos.html'));
})->name('termos');

Route::get('/apagar-conta', function () {
    return response()->file(public_path('apagar-conta.html'));
})->name('apagar-conta');

// Descarregar app — QR único no flyer aponta para /app; redireciona por plataforma
Route::get('/app', function (\Illuminate\Http\Request $request) {
    $ua = strtolower((string) $request->userAgent());
    $android = 'https://play.google.com/store/apps/details?id=ao.ondaka.ondaka_app';
    $ios = 'https://apps.apple.com/app/id6782891593';

    if (str_contains($ua, 'android')) {
        return redirect()->away($android);
    }
    if (str_contains($ua, 'iphone') || str_contains($ua, 'ipad') || str_contains($ua, 'ipod')) {
        return redirect()->away($ios);
    }

    return response()->file(public_path('app.html'));
})->name('app.download');

// Passe de visitante — PDF público (o qr_token é o segredo; o condómino partilha o link)
Route::get('/passe/{qrToken}/pdf', [\App\Domains\Visitor\Http\Controllers\Web\PassesController::class, 'pdfPublico'])
    ->name('passe.pdf');

// Servir ficheiros do disco public via /ficheiros/ (symlinks /storage/ bloqueados
// pelo LiteSpeed). Cobre logos de prestadores, anexos de avisos, fotos de pedidos,
// comprovativos, etc. O controller valida path traversal.
Route::get('/ficheiros/{path}', [\App\Http\Controllers\FicheirosController::class, 'show'])
    ->where('path', '.*')
    ->name('ficheiros.show');

// Regulamento do condomínio — página pública imprimível (aberta no mobile)
Route::get('/condominios/{condominio}/regulamento/ver', [\App\Domains\Condominio\Http\Controllers\RegulamentoController::class, 'ver'])
    ->name('condominios.regulamento.ver');

// Auto-registo público (wizard 3 passos)
Route::get('/registo', [\App\Http\Controllers\RegistoController::class, 'index'])->name('registo.index');
Route::post('/registo', [\App\Http\Controllers\RegistoController::class, 'store'])->name('registo.store');

// Programa de Afiliados — página pública + candidatura
Route::get('/afiliados', [\App\Domains\Afiliados\Http\Controllers\AfiliadoPublicoController::class, 'index'])->name('afiliados.index');
Route::post('/afiliados/candidatar', [\App\Domains\Afiliados\Http\Controllers\AfiliadoPublicoController::class, 'candidatar'])
    ->middleware('throttle:10,1')
    ->name('afiliados.candidatar');

// ===========================================================
// Autenticação
// ===========================================================
require __DIR__ . '/auth.php';

// ===========================================================
// 2FA SMS
// ===========================================================
// ===========================================================
// Convite Público (sem auth — destinatário ainda não tem conta)
// ===========================================================
Route::get('/convite/{token}', [\App\Domains\Utilizadores\Http\Controllers\Web\ConvitePublicoController::class, 'mostrar'])
    ->name('convite.mostrar');
Route::post('/convite/{token}', [\App\Domains\Utilizadores\Http\Controllers\Web\ConvitePublicoController::class, 'aceitar'])
    ->name('convite.aceitar');

Route::middleware('auth')->group(function () {
    // throttle: o /2fa/desafio envia SMS como efeito secundario de um GET e o
    // /2fa/reenviar envia sempre que e chamado. Sem tecto de pedidos, o travao
    // do SmsDoisFactoresService era o unico limite. As rotas de recuperacao de
    // password ja levavam throttle:6,1 / throttle:10,1 (routes/auth.php).
    Route::get('/2fa/desafio', [DoisFactoresController::class, 'desafio'])
        ->middleware('throttle:6,1')->name('2fa.desafio');
    Route::post('/2fa/verificar', [DoisFactoresController::class, 'verificar'])
        ->middleware('throttle:10,1')->name('2fa.verificar');
    Route::post('/2fa/reenviar', [DoisFactoresController::class, 'reenviar'])
        ->middleware('throttle:6,1')->name('2fa.reenviar');

    // Perfil do user logado (acessível mesmo antes de 2FA / com must_change_password)
    Route::get('/perfil', [PerfilController::class, 'index'])->name('perfil.index');
    Route::patch('/perfil', [PerfilController::class, 'updatePerfil'])->name('perfil.update');
    Route::patch('/perfil/password', [PerfilController::class, 'updatePassword'])->name('perfil.password.update');
});

// ===========================================================
// Área autenticada base (sem subscrição activa exigida)
// Inclui: subscrição, admin, conta pessoal
// ===========================================================
Route::middleware(['auth', 'verified', '2fa'])->group(function () {
    // Página para roles mobile-only (condomino, guarda, prestador) — SEM middleware mobile.redirect
    Route::get('/mobile-redirect', [\App\Http\Controllers\MobileRedirectController::class, 'show'])
        ->name('mobile-redirect');


    // Subscrição (cliente) - SEMPRE acessível, mesmo se suspensa
    Route::prefix('subscricao')->name('subscricao.')->group(function () {
        Route::get('/', [SubscricaoController::class, 'index'])->name('index');
        Route::get('/expirada', [SubscricaoController::class, 'expirada'])->name('expirada');
        Route::post('/calcular', [SubscricaoController::class, 'calcular'])->name('calcular');
        Route::post('/activar', [SubscricaoController::class, 'activar'])->name('activar');
        Route::post('/pagar', [SubscricaoController::class, 'pagar'])->name('pagar');
        Route::post('/alterar-imoveis', [SubscricaoController::class, 'alterarImoveis'])->name('alterar-imoveis');
        Route::get('/facturas', [SubscricaoController::class, 'facturas'])->name('facturas');
        Route::get('/facturas/{id}', [SubscricaoController::class, 'facturaShow'])->name('facturas.show')->whereNumber('id');
        Route::post('/facturas/{id}/gerar-referencia', [SubscricaoController::class, 'gerarReferenciaPagamento'])->name('facturas.gerar-referencia')->whereNumber('id');
        Route::post('/cancelar', [SubscricaoController::class, 'cancelar'])->name('cancelar');
        Route::post('/reverter-cancelamento', [SubscricaoController::class, 'reverterCancelamento'])->name('reverter-cancelamento');
        Route::post('/mudar-plano/preview', [SubscricaoController::class, 'previewMudancaPlano'])->name('mudar-plano.preview');
        Route::post('/mudar-plano', [SubscricaoController::class, 'mudarPlano'])->name('mudar-plano');
        Route::post('/cancelar-downgrade', [SubscricaoController::class, 'cancelarDowngrade'])->name('cancelar-downgrade');
    });

    // Portal do afiliado — qualquer utilizador autenticado pode aderir; o portal exige ser afiliado
    Route::prefix('afiliado')->name('afiliado.')->group(function () {
        $ap = \App\Domains\Afiliados\Http\Controllers\AfiliadoPortalController::class;
        Route::get('/aderir', [$ap, 'aderir'])->name('aderir');
        Route::post('/aderir', [$ap, 'aderirStore'])->name('aderir.store');
        Route::get('/', [$ap, 'index'])->name('index');
        Route::get('/clientes', [$ap, 'clientes'])->name('clientes');
        Route::get('/comissoes', [$ap, 'comissoes'])->name('comissoes');
        Route::get('/pagamentos', [$ap, 'pagamentos'])->name('pagamentos');
        Route::get('/pagamentos/{pagamento}/comprovativo', [$ap, 'comprovativo'])->name('pagamentos.comprovativo')->whereNumber('pagamento');
        Route::get('/apresentacao', [$ap, 'apresentacao'])->name('apresentacao');
        Route::get('/dados', [$ap, 'dados'])->name('dados');
        Route::post('/dados', [$ap, 'dadosGuardar'])->name('dados.guardar');
    });

    // Super-admin: Programa de Afiliados
    Route::middleware('role:super-admin')->prefix('super-admin/afiliados')->name('super-admin.afiliados.')->group(function () {
        $sa = \App\Domains\Afiliados\Http\Controllers\SuperAdminAfiliadosController::class;
        Route::get('/', [$sa, 'index'])->name('index');
        Route::get('/comissoes', [$sa, 'comissoes'])->name('comissoes');
        Route::get('/comissoes/exportar', [$sa, 'exportarComissoes'])->name('comissoes.exportar');
        Route::post('/comissoes/{comissao}/anular', [$sa, 'anularComissao'])->name('comissoes.anular')->whereNumber('comissao');
        Route::post('/comissoes/{comissao}/aprovar', [$sa, 'aprovarComissao'])->name('comissoes.aprovar')->whereNumber('comissao');
        Route::get('/pagamentos', [$sa, 'pagamentos'])->name('pagamentos');
        Route::get('/pagamentos/{pagamento}/comprovativo', [$sa, 'comprovativo'])->name('pagamentos.comprovativo')->whereNumber('pagamento');
        Route::get('/config', [$sa, 'configForm'])->name('config');
        Route::post('/config', [$sa, 'guardarConfig'])->name('config.guardar');
        Route::get('/{afiliado}', [$sa, 'show'])->name('show')->whereNumber('afiliado');
        Route::post('/{afiliado}/aprovar', [$sa, 'aprovar'])->name('aprovar')->whereNumber('afiliado');
        Route::post('/{afiliado}/recusar', [$sa, 'recusar'])->name('recusar')->whereNumber('afiliado');
        Route::post('/{afiliado}/suspender', [$sa, 'suspender'])->name('suspender')->whereNumber('afiliado');
        Route::post('/{afiliado}/reactivar', [$sa, 'reactivar'])->name('reactivar')->whereNumber('afiliado');
        Route::patch('/{afiliado}/taxa', [$sa, 'taxa'])->name('taxa')->whereNumber('afiliado');
        Route::patch('/{afiliado}/notas', [$sa, 'notas'])->name('notas')->whereNumber('afiliado');
        Route::post('/{afiliado}/atribuir-cliente', [$sa, 'atribuirCliente'])->name('atribuir-cliente')->whereNumber('afiliado');
        Route::post('/{afiliado}/remover-cliente', [$sa, 'removerCliente'])->name('remover-cliente')->whereNumber('afiliado');
        Route::post('/{afiliado}/pagamentos', [$sa, 'registarPagamento'])->name('registar-pagamento')->whereNumber('afiliado');
    });

    // Admin subscrições (super-admin) - SEMPRE acessível
    Route::middleware('role:super-admin')->prefix('admin/subscricoes')->name('admin.subscricoes.')->group(function () {
        Route::get('/', [AdminSubscricoesController::class, 'index'])->name('index');
        Route::get('/{subscricao}', [AdminSubscricoesController::class, 'show'])->name('show');
        Route::post('/{subscricao}/estender-trial', [AdminSubscricoesController::class, 'estenderTrial'])->name('estender-trial');
        Route::post('/{subscricao}/reactivar', [AdminSubscricoesController::class, 'reactivar'])->name('reactivar');
        Route::patch('/{subscricao}/preco-customizado', [AdminSubscricoesController::class, 'definirPrecoCustomizado'])->name('preco-customizado');
    });

    // Super-admin: integração ERP Welwitschia (o ONDAKA empurra clientes/faturas)
    Route::middleware('role:super-admin')->group(function () {
        $wc = \App\Domains\Integracao\Welwitschia\Http\WelwitschiaController::class;
        Route::get('/admin/welwitschia', [$wc, 'index'])->name('admin.welwitschia');
        Route::post('/admin/welwitschia/chave', [$wc, 'guardarChave'])->name('admin.welwitschia.chave');
        Route::post('/admin/welwitschia/sincronizar', [$wc, 'sincronizar'])->name('admin.welwitschia.sincronizar');
    });

    // Super-admin: configuração GLOBAL de subscrições (preço base, escalões, descontos, trial, imposto)
    Route::middleware('role:super-admin')
        ->prefix('super-admin/subscricoes-config')
        ->name('super-admin.subscricoes-config.')
        ->group(function () {
            Route::get('/', [SuperAdminSubscricaoConfigController::class, 'index'])->name('index');
            Route::patch('/config/{chave}', [SuperAdminSubscricaoConfigController::class, 'actualizarConfig'])->name('actualizar-config');
            Route::post('/escaloes', [SuperAdminSubscricaoConfigController::class, 'guardarEscalao'])->name('guardar-escalao');
            Route::put('/escaloes/{id}', [SuperAdminSubscricaoConfigController::class, 'guardarEscalao'])->name('actualizar-escalao');
            Route::delete('/escaloes/{id}', [SuperAdminSubscricaoConfigController::class, 'eliminarEscalao'])->name('eliminar-escalao');
        });

    // Super-admin: facturas plataforma de TODAS as empresas
    // === Reservas de Areas Comuns ===
    Route::middleware(['role:super-admin|admin-empresa|gestor'])
        ->prefix('reservas')
        ->name('reservas.')
        ->group(function () {
            Route::get('/', [ReservaController::class, 'index'])->name('index');
            Route::get('/espacos/novo', [ReservaController::class, 'novoEspaco'])->name('espacos.novo');
            Route::get('/espacos/{espaco}/editar', [ReservaController::class, 'editarEspaco'])->name('espacos.editar')->whereNumber('espaco');
            Route::post('/espacos', [ReservaController::class, 'guardarEspaco'])->name('espacos.guardar');
            Route::delete('/espacos/{espaco}', [ReservaController::class, 'apagarEspaco'])->name('espacos.apagar')->whereNumber('espaco');
            Route::post('/{reserva}/aprovar', [ReservaController::class, 'aprovar'])->name('aprovar')->whereNumber('reserva');
            Route::post('/{reserva}/recusar', [ReservaController::class, 'recusar'])->name('recusar')->whereNumber('reserva');
            Route::post('/{reserva}/confirmar-caucao', [ReservaController::class, 'confirmarCaucao'])->name('confirmar-caucao')->whereNumber('reserva');
        });

    // === Acordos de Pagamento (gestor) ===
    Route::middleware(['role:super-admin|admin-empresa|gestor'])
        ->prefix('acordos')
        ->name('acordos.')
        ->group(function () {
            Route::get('/', [AcordosGestorController::class, 'index'])->name('index');
            Route::post('/{acordo}/aprovar', [AcordosGestorController::class, 'aprovar'])->name('aprovar')->whereNumber('acordo');
            Route::post('/{acordo}/recusar', [AcordosGestorController::class, 'recusar'])->name('recusar')->whereNumber('acordo');
            Route::post('/{acordo}/contrapropor', [AcordosGestorController::class, 'contrapropor'])->name('contrapropor')->whereNumber('acordo');
        });

    // === NPS (gestora) ===
    Route::middleware(['role:super-admin|admin-empresa|gestor'])
        ->prefix('nps')
        ->name('nps.')
        ->group(function () {
            Route::get('/dashboard', [NpsGestoraController::class, 'dashboard'])->name('dashboard');
            Route::get('/avaliar', [NpsGestoraController::class, 'estadoPlataforma'])->name('avaliar');
            Route::post('/avaliar', [NpsGestoraController::class, 'responderPlataforma'])->name('responder');
            Route::get('/configuracao', [NpsConfiguracaoController::class, 'condominio'])->name('configuracao');
            Route::post('/configuracao', [NpsConfiguracaoController::class, 'guardarCondominio'])->name('configuracao.guardar');
        });

    // === NPS (super-admin) ===
    Route::middleware(['role:super-admin'])
        ->prefix('admin/nps')
        ->name('admin.nps.')
        ->group(function () {
            Route::get('/', [SuperAdminNpsController::class, 'index'])->name('index');
            Route::get('/configuracao', [NpsConfiguracaoController::class, 'plataforma'])->name('configuracao');
            Route::post('/configuracao', [NpsConfiguracaoController::class, 'guardarPlataforma'])->name('configuracao.guardar');
        });

    // === Marketplace (super-admin) ===
    Route::middleware(['role:super-admin'])
        ->prefix('admin/marketplace')
        ->name('admin.marketplace.')
        ->group(function () {
            Route::get('/', [SuperAdminMarketplaceController::class, 'index'])->name('index');
            Route::get('/anuncios', [SuperAdminMarketplaceController::class, 'anuncios'])->name('anuncios');
            Route::post('/{anuncio}/remover', [SuperAdminMarketplaceController::class, 'remover'])->name('remover')->whereNumber('anuncio');
            Route::post('/{anuncio}/reactivar', [SuperAdminMarketplaceController::class, 'reactivar'])->name('reactivar')->whereNumber('anuncio');
            Route::post('/denuncia/{denuncia}/resolver', [SuperAdminMarketplaceController::class, 'resolverDenuncia'])->name('denuncia.resolver')->whereNumber('denuncia');
        });

    // === Comunicados (super-admin) ===
    Route::middleware(['role:super-admin'])
        ->prefix('admin/comunicados')
        ->name('admin.comunicados.')
        ->group(function () {
            Route::get('/', [SuperAdminComunicadosController::class, 'index'])->name('index');
            Route::post('/enviar', [SuperAdminComunicadosController::class, 'enviar'])->name('enviar');
        });

    // === Business Intelligence (BI) ===
    Route::middleware(['role:super-admin|admin-empresa|gestor'])
        ->prefix('bi')
        ->name('bi.')
        ->group(function () {
            Route::get('/', [BiDashboardController::class, 'index'])->name('index');
            // Endpoints de dados (JSON)
            Route::get('/dados/receitas', [BiDashboardController::class, 'dadosReceitas'])->name('dados.receitas');
            Route::get('/dados/cobranca', [BiDashboardController::class, 'dadosCobranca'])->name('dados.cobranca');
            Route::get('/dados/despesas', [BiDashboardController::class, 'dadosDespesas'])->name('dados.despesas');
            Route::get('/dados/saude', [BiDashboardController::class, 'dadosSaude'])->name('dados.saude');
            Route::get('/dados/preditivo', [BiDashboardController::class, 'dadosPreditivo'])->name('dados.preditivo');
            Route::get('/dados/multi', [BiDashboardController::class, 'dadosMulti'])->name('dados.multi');
            Route::get('/dados/operacional', [BiDashboardController::class, 'dadosOperacional'])->name('dados.operacional');
            Route::get('/dados/devedores', [BiDashboardController::class, 'dadosDevedores'])->name('dados.devedores');
            Route::get('/dados/alertas', [BiDashboardController::class, 'dadosAlertas'])->name('dados.alertas');
            Route::get('/dados/fraccao/{fraccao}/lancamentos', [BiDashboardController::class, 'dadosLancamentosFraccao'])->name('dados.fraccao.lancamentos')->whereNumber('fraccao');
            // Exports
            Route::get('/exportar/csv', [BiDashboardController::class, 'exportarCsv'])->name('exportar.csv');
            Route::get('/exportar/pdf', [BiDashboardController::class, 'exportarPdf'])->name('exportar.pdf');
            Route::get('/exportar/cobranca/csv', [BiDashboardController::class, 'exportarCobrancaCsv'])->name('exportar.cobranca.csv');
            Route::get('/exportar/despesas/csv', [BiDashboardController::class, 'exportarDespesasCsv'])->name('exportar.despesas.csv');
            // Config de alertas
            Route::get('/alertas/config', [BiDashboardController::class, 'configAlertas'])->name('alertas.config');
            Route::post('/alertas/config', [BiDashboardController::class, 'guardarConfigAlertas'])->name('alertas.config.guardar');
        });

    // === Integração Contabilidade (PHC/Primavera) — addon integracao_contabilidade ===
    Route::middleware(['role:super-admin|admin-empresa|gestor', 'feature:integracao_contabilidade'])
        ->prefix('contabilidade')
        ->name('contabilidade.')
        ->group(function () {
            $cc = \App\Domains\Contabilidade\Http\Controllers\Web\ContabilidadeController::class;
            Route::get('/', [$cc, 'index'])->name('index');
            Route::get('/exportar/{tipo}', [$cc, 'exportar'])->whereIn('tipo', ['pagamentos', 'lancamentos', 'despesas', 'saft'])->name('exportar');
        });

    // === Relatórios Personalizados — addon relatorios_personalizados ===
    Route::middleware(['role:super-admin|admin-empresa|gestor', 'feature:relatorios_personalizados'])
        ->prefix('relatorios')
        ->name('relatorios.')
        ->group(function () {
            $rc = \App\Domains\Bi\Http\Controllers\Web\RelatorioPersonalizadoController::class;
            Route::get('/', [$rc, 'index'])->name('index');
            Route::get('/gerar', [$rc, 'gerar'])->name('gerar');
            Route::post('/construtor', [$rc, 'gerarConstrutor'])->name('construtor');
            Route::post('/agendar', [$rc, 'agendar'])->name('agendar');
            Route::delete('/agendar/{id}', [$rc, 'removerAgendamento'])->whereNumber('id')->name('agendar.remover');
        });

    // === Super-admin: Permissoes ===
    Route::middleware('role:super-admin')
        ->prefix('super-admin/permissoes')
        ->name('super-admin.permissoes.')
        ->group(function () {
            Route::get('/', [SuperAdminPermissoesController::class, 'index'])->name('index');
            Route::post('/toggle', [SuperAdminPermissoesController::class, 'toggle'])->name('toggle');
            Route::post('/criar', [SuperAdminPermissoesController::class, 'criar'])->name('criar');
        });

    Route::middleware('role:super-admin')
        ->prefix('super-admin/facturas-plataforma')
        ->name('super-admin.facturas-plataforma.')
        ->group(function () {
            Route::get('/', [SuperAdminFacturasPlataformaController::class, 'index'])->name('index');
            Route::post('/{id}/anular', [SuperAdminFacturasPlataformaController::class, 'anular'])->name('anular')->whereNumber('id');
            Route::post('/{id}/marcar-paga', [SuperAdminFacturasPlataformaController::class, 'marcarPaga'])->name('marcar-paga')->whereNumber('id');
            Route::post('/{id}/enviar-welwitschia', [SuperAdminFacturasPlataformaController::class, 'enviarWelwitschia'])->name('enviar-welwitschia')->whereNumber('id');
        });

    // Super-admin: Dashboard com KPIs (MRR, ARR, churn, pipeline)
    Route::middleware('role:super-admin')
        ->prefix('super-admin')
        ->name('super-admin.')
        ->group(function () {
            Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

            // Clientes B2B
            Route::get('/clientes', [SuperAdminClientesController::class, 'index'])->name('clientes.index');
            Route::get('/clientes/{id}', [SuperAdminClientesController::class, 'show'])->name('clientes.show')->whereNumber('id');
            Route::post('/clientes/subscricao/{id}/extender-trial', [SuperAdminClientesController::class, 'extenderTrial'])->name('clientes.extender-trial')->whereNumber('id');
            Route::post('/clientes/subscricao/{id}/cancelar', [SuperAdminClientesController::class, 'cancelar'])->name('clientes.cancelar')->whereNumber('id');
            Route::post('/clientes/subscricao/{id}/mudar-plano', [SuperAdminClientesController::class, 'mudarPlano'])->name('clientes.mudar-plano')->whereNumber('id');
            Route::post('/clientes/{id}/login-as', [SuperAdminClientesController::class, 'loginAs'])->name('clientes.login-as')->whereNumber('id');
        });

    // Voltar ao super-admin (fora do middleware role:super-admin para permitir regresso)
    Route::middleware('auth')->post('/super-admin-voltar', [SuperAdminClientesController::class, 'voltarSuperAdmin'])->name('super-admin.voltar');

    // Admin features (super-admin)
    Route::middleware('role:super-admin')->prefix('admin/features')->name('admin.features.')->group(function () {
        Route::get('/', [AdminFeaturesController::class, 'index'])->name('index');
        Route::get('/nova', [AdminFeaturesController::class, 'create'])->name('create');
        Route::post('/', [AdminFeaturesController::class, 'store'])->name('store');
        Route::get('/{subscription}', [AdminFeaturesController::class, 'show'])->name('show');
        Route::post('/{subscription}/suspender', [AdminFeaturesController::class, 'suspender'])->name('suspender');
        Route::post('/{subscription}/reactivar', [AdminFeaturesController::class, 'reactivar'])->name('reactivar');
        Route::post('/{subscription}/cancelar', [AdminFeaturesController::class, 'cancelar'])->name('cancelar');
        Route::post('/{subscription}/adicionar-saldo', [AdminFeaturesController::class, 'adicionarSaldo'])->name('adicionar-saldo');
    });

    // Admin ordens (super-admin)
    Route::middleware('role:super-admin')->prefix('admin/ordens')->name('admin.ordens.')->group(function () {
        Route::get('/', [AdminOrdemController::class, 'index'])->name('index');
        Route::get('/{ordem}', [AdminOrdemController::class, 'show'])->name('show');
        Route::post('/{ordem}/pagamentos/{pagamento}/confirmar', [AdminOrdemController::class, 'confirmarPagamento'])->name('pagamentos.confirmar');
        Route::post('/{ordem}/pagamentos/{pagamento}/rejeitar', [AdminOrdemController::class, 'rejeitarPagamento'])->name('pagamentos.rejeitar');
        Route::post('/{ordem}/aprovar', [AdminOrdemController::class, 'aprovarDirecto'])->name('aprovar');
        Route::post('/{ordem}/rejeitar', [AdminOrdemController::class, 'rejeitarOrdem'])->name('rejeitar');
    });

    // Admin SMS (super-admin) - logs + reenvio
    Route::middleware('role:super-admin')->prefix('admin/sms')->name('admin.sms.')->group(function () {
        Route::get('/', [AdminSmsController::class, 'index'])->name('index');
        Route::get('/{smsLog}', [AdminSmsController::class, 'show'])->name('show');
        Route::post('/{smsLog}/reenviar', [AdminSmsController::class, 'reenviar'])->name('reenviar');
    });

    // === Sender ID SMS (super-admin) — configurar api_key e marcar configurado ===
    Route::middleware('role:super-admin')->prefix('admin/sms-sender')->name('admin.sms-sender.')->group(function () {
        Route::get('/', [SmsSenderAdminController::class, 'index'])->name('index');
        Route::post('/{config}/configurar', [SmsSenderAdminController::class, 'configurar'])->name('configurar')->whereNumber('config');
        Route::post('/{config}/reverter', [SmsSenderAdminController::class, 'reverter'])->name('reverter')->whereNumber('config');
    });

    // Funcionalidades (loja e minhas) - SEMPRE acessível, mesmo em grace
    Route::prefix('funcionalidades')->name('funcionalidades.')->group(function () {
        Route::get('/', [FuncionalidadesController::class, 'index'])->name('index');
        Route::get('/minhas', [FuncionalidadesController::class, 'minhas'])->name('minhas');
        Route::get('/{slug}', [FuncionalidadesController::class, 'show'])->name('show');
        Route::post('/{slug}/trial', [FuncionalidadesController::class, 'iniciarTrial'])->name('trial');
        Route::post('/{slug}/activar', [FuncionalidadesController::class, 'solicitarActivacao'])->name('activar');
    });

    // Documentos (sub-itens da nova seccao sidebar)
    Route::prefix('documentos')->name('documentos.')->group(function () {
        Route::get('/contratos', [DocumentosController::class, 'contratos'])->name('contratos');
        Route::get('/regulamentos', [DocumentosController::class, 'regulamentos'])->name('regulamentos');
        Route::get('/formulario-registo', [DocumentosController::class, 'formularioRegisto'])->name('formulario-registo');
        Route::get('/outros', [DocumentosController::class, 'outros'])->name('outros');
        Route::post('/modelos', [DocumentosController::class, 'guardarModelo'])->name('modelos.guardar');
        Route::delete('/modelos/{modelo}', [DocumentosController::class, 'apagarModelo'])->name('modelos.apagar');
        Route::patch('/modelos/{modelo}/visibilidade', [DocumentosController::class, 'toggleVisibilidade'])->name('modelos.visibilidade');
    });

    // Ordens de compra (cliente) - SEMPRE acessíveis, mesmo em grace
    Route::prefix('ordens')->name('ordens.')->group(function () {
        Route::get('/', [OrdemController::class, 'index'])->name('minhas');
        Route::get('/confirmar', [OrdemController::class, 'confirmar'])->name('confirmar');
        Route::post('/', [OrdemController::class, 'store'])->name('store');
        Route::get('/{ordem}', [OrdemController::class, 'show'])->name('show');
        Route::post('/{ordem}/cancelar', [OrdemController::class, 'cancelar'])->name('cancelar');
        Route::post('/{ordem}/gerar-referencia', [OrdemController::class, 'gerarReferenciaProxyPay'])->name('gerar-referencia');

        // Pagamentos
        Route::post('/{ordem}/pagamentos', [PagamentoController::class, 'submeter'])->name('pagamentos.submeter');
    });

    // Download de comprovativo (protegido)
    Route::get('/pagamentos/{pagamento}/comprovativo', [PagamentoController::class, 'comprovativo'])
        ->name('pagamentos.comprovativo');

    // Factura PDF (dono da ordem ou super-admin)
    Route::get('/facturas/{factura}', [FacturaController::class, 'download'])
        ->name('facturas.download');
    Route::get('/facturas/{factura}/download', [FacturaController::class, 'download'])
        ->defaults('modo', 'download')
        ->name('facturas.download-attachment');

    // =======================================================
    // Funcionalidades do produto - exigem subscrição activa
    // (leitura em grace, escrita bloqueada em grace)
    // =======================================================
    Route::middleware(['subscricao.activa', 'grace.bloquear', 'mobile.redirect'])->group(function () {

        // Dashboard com dados reais (Service + Controller)
        Route::get('/dashboard', [\App\Domains\Dashboard\Http\Controllers\Web\DashboardController::class, 'index'])->name('dashboard');

        // Condomínios
        Route::resource('condominios', CondominioController::class);

        // Edifícios (nested dentro de condomínio)
        Route::resource('condominios.edificios', EdificioController::class)
            ->shallow()
            ->except(['index']);

        // Fracções (nested dentro de edifício)
        Route::resource('edificios.fraccoes', FraccaoController::class)
            ->shallow()
            ->parameters(['fraccoes' => 'fraccao'])
            ->except(['index']);

        // Tipos de fracção (configuração da empresa)
        Route::resource('tipos-fraccao', TipoFraccaoController::class)
            ->except(['show', 'create', 'edit']);

        // Condóminos
        Route::resource('condominos', CondominoController::class);

        // Contratos de ocupação (nested dentro de condómino)
        Route::get('/condominos/{condomino}/contratos/create', [ContratoOcupacaoController::class, 'create'])
            ->name('condominos.contratos.create');
        Route::post('/condominos/{condomino}/contratos', [ContratoOcupacaoController::class, 'store'])
            ->name('condominos.contratos.store');
        Route::patch('/contratos/{contrato}/terminar', [ContratoOcupacaoController::class, 'terminar'])
            ->name('contratos.terminar');
        Route::delete('/contratos/{contrato}', [ContratoOcupacaoController::class, 'destroy'])
            ->name('contratos.destroy');

        // Assembleias (addon: assembleia_virtual — gate consistente com o mobile)
        Route::middleware('feature:assembleia_virtual')->prefix('assembleias')->name('assembleias.')->group(function () {
            Route::get('/', [AssembleiaController::class, 'index'])->name('index');
            Route::get('/nova', [AssembleiaController::class, 'create'])->name('create');
            Route::post('/', [AssembleiaController::class, 'store'])->name('store');
            Route::get('/{assembleia}', [AssembleiaController::class, 'show'])->name('show');
            Route::get('/{assembleia}/entrar', [AssembleiaController::class, 'entrar'])->name('entrar');
            Route::post('/{assembleia}/convocatorias', [AssembleiaController::class, 'enviarConvocatorias'])->name('convocatorias');
            Route::post('/{assembleia}/regenerar-participantes', [AssembleiaController::class, 'regenerarParticipantes'])->name('regenerar-participantes');
            Route::post('/{assembleia}/iniciar', [AssembleiaController::class, 'iniciar'])->name('iniciar');
            Route::post('/{assembleia}/terminar', [AssembleiaController::class, 'terminar'])->name('terminar');
            Route::post('/{assembleia}/cancelar', [AssembleiaController::class, 'cancelar'])->name('cancelar');

            // Acta PDF
            Route::get('/{assembleia}/acta', [AssembleiaController::class, 'downloadActa'])->name('acta.download');
            Route::post('/{assembleia}/acta/regenerar', [AssembleiaController::class, 'regenerarActa'])->name('acta.regenerar');

            // Votações dentro de assembleia
            Route::post('/{assembleia}/votacoes/detectar', [VotacaoController::class, 'detectar'])->name('votacoes.detectar');
            Route::post('/{assembleia}/votacoes/manual', [VotacaoController::class, 'criarManual'])->name('votacoes.criar');
            Route::post('/votacoes/{ponto}/abrir', [VotacaoController::class, 'abrir'])->name('votacoes.abrir');
            Route::post('/votacoes/{ponto}/votar', [VotacaoController::class, 'votar'])->name('votacoes.votar');
            Route::post('/votacoes/{ponto}/fechar', [VotacaoController::class, 'fechar'])->name('votacoes.fechar');
        });

        // FAQs
        Route::prefix('faqs')->name('faqs.')->group(function () {
            Route::get('/', [FaqController::class, 'index'])->name('index');
            Route::get('/nova', [FaqController::class, 'create'])->name('create');
            Route::post('/', [FaqController::class, 'store'])->name('store');
            Route::get('/{faq}/editar', [FaqController::class, 'edit'])->name('edit');
            Route::put('/{faq}', [FaqController::class, 'update'])->name('update');
            Route::delete('/{faq}', [FaqController::class, 'destroy'])->name('destroy');
        });

        // Chatbot endpoints
        Route::post('/chatbot/perguntar', [App\Domains\Chatbot\Http\Controllers\ChatbotController::class, 'perguntar'])->name('chatbot.perguntar');
        Route::post('/chatbot/faqs/{faq}/util', [FaqController::class, 'marcarUtil'])->name('chatbot.util');

        // Admin Chatbot FAQs Condomínio (CRUD)
        Route::middleware('role:super-admin|admin-empresa|gestor')
            ->prefix('admin/chatbot/faqs')
            ->name('admin.chatbot.faqs.')
            ->group(function () {
                Route::get('/', [App\Domains\Chatbot\Http\Controllers\AdminChatbotFaqController::class, 'index'])->name('index');
                Route::post('/', [App\Domains\Chatbot\Http\Controllers\AdminChatbotFaqController::class, 'store'])->name('store');
                Route::put('/{faq}', [App\Domains\Chatbot\Http\Controllers\AdminChatbotFaqController::class, 'update'])->name('update');
                Route::delete('/{faq}', [App\Domains\Chatbot\Http\Controllers\AdminChatbotFaqController::class, 'destroy'])->name('destroy');
                Route::post('/{faq}/toggle', [App\Domains\Chatbot\Http\Controllers\AdminChatbotFaqController::class, 'toggle'])->name('toggle');
                Route::post('/reorder', [App\Domains\Chatbot\Http\Controllers\AdminChatbotFaqController::class, 'reorder'])->name('reorder');
            });

    // === Visitantes ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('visitantes')
        ->name('visitantes.')
        ->group(function () {
            Route::get('/dentro-agora', [VisitantesWebController::class, 'dentroAgora'])->name('dentro-agora');
            Route::get('/historico', [VisitantesWebController::class, 'historico'])->name('historico');
            Route::get('/pre-aprovacoes', [VisitantesWebController::class, 'preAprovacoes'])->name('pre-aprovacoes');
            Route::post('/pre-aprovacoes', [VisitantesWebController::class, 'criarPreAprovacao'])->name('pre-aprovacoes.criar');
            // Lista Negra (addon: lista_negra_visitantes)
            Route::middleware('feature:lista_negra_visitantes')->group(function () {
                Route::get('/lista-negra', [\App\Domains\Visitor\Http\Controllers\Web\ListaNegraController::class, 'index'])->name('lista-negra');
                Route::post('/lista-negra', [\App\Domains\Visitor\Http\Controllers\Web\ListaNegraController::class, 'store'])->name('lista-negra.store');
                Route::delete('/lista-negra/{id}', [\App\Domains\Visitor\Http\Controllers\Web\ListaNegraController::class, 'destroy'])->whereNumber('id')->name('lista-negra.destroy');
            });
            // Dashboard de Portaria (addon: dashboard_portaria)
            Route::middleware('feature:dashboard_portaria')->group(function () {
                Route::get('/dashboard', [\App\Domains\Visitor\Http\Controllers\Web\PortariaDashboardController::class, 'index'])->name('dashboard');
            });

            // Livro de Ocorrências (addon: livro_ocorrencias)
            Route::middleware('feature:livro_ocorrencias')->group(function () {
                Route::get('/livro-ocorrencias', [VisitantesWebController::class, 'livroOcorrencias'])->name('livro-ocorrencias');
                Route::post('/ocorrencias/{id}/resolver', [VisitantesWebController::class, 'resolverOcorrencia'])->whereNumber('id')->name('ocorrencias.resolver');
            });

            // Controlo de Bens (addon: controlo_bens) — itens à entrada/saída
            Route::middleware('feature:controlo_bens')->group(function () {
                Route::post('/visitas/{visitaId}/itens', [VisitantesWebController::class, 'registarItem'])->whereNumber('visitaId')->name('itens.registar');
                Route::post('/visitas/{visitaId}/itens/nao-declarado', [VisitantesWebController::class, 'itemNaoDeclarado'])->whereNumber('visitaId')->name('itens.nao-declarado');
                Route::post('/visitas/{visitaId}/itens/{itemId}/resolver', [VisitantesWebController::class, 'resolverItem'])->whereNumber('visitaId')->whereNumber('itemId')->name('itens.resolver');
            });

            // Passes de Visitante (addon: passe_visitante_branding)
            $pc = \App\Domains\Visitor\Http\Controllers\Web\PassesController::class;
            Route::middleware('feature:passe_visitante_branding')->group(function () use ($pc) {
                Route::get('/passes', [$pc, 'index'])->name('passes');
                Route::post('/passes/{passe}/aprovar', [$pc, 'aprovar'])->whereNumber('passe')->name('passes.aprovar');
                Route::post('/passes/{passe}/recusar', [$pc, 'recusar'])->whereNumber('passe')->name('passes.recusar');
                Route::patch('/passes/modelo/{condominio}', [$pc, 'definirModelo'])->whereNumber('condominio')->name('passes.modelo');
            });
        });

    // === Encomendas ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('encomendas')
        ->name('encomendas.')
        ->group(function () {
            Route::get('/', [EncomendaWebController::class, 'index'])->name('index');
        });

    // === Manutenção Preventiva ===
    Route::middleware(['role:super-admin|admin-empresa|gestor|administrador-condominio', 'feature:manutencao_preventiva'])
        ->prefix('manutencao')
        ->name('manutencao.')
        ->group(function () {
            $c = \App\Domains\Manutencao\Http\Controllers\Web\ManutencaoController::class;
            Route::get('/', [$c, 'index'])->name('index');
            Route::post('/equipamentos', [$c, 'storeEquipamento'])->name('equipamentos.store');
            Route::post('/planos', [$c, 'storePlano'])->name('planos.store');
            Route::post('/planos/{plano}/intervencao', [$c, 'registarIntervencao'])->whereNumber('plano')->name('planos.intervencao');
        });

    // === Importação Massiva ===
    Route::middleware(['role:super-admin|admin-empresa|gestor', 'feature:importacao_massiva'])
        ->prefix('importacao')
        ->name('importacao.')
        ->group(function () {
            $ci = \App\Domains\Importacao\Http\Controllers\Web\ImportacaoController::class;
            Route::get('/', [$ci, 'index'])->name('index');
            Route::post('/condominos/analisar', [$ci, 'analisar'])->name('condominos.analisar');
            Route::post('/condominos/importar', [$ci, 'importar'])->name('condominos.importar');
        });


    // === Tickets ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('tickets')
        ->name('tickets.')
        ->group(function () {
            Route::get('/', [TicketsWebController::class, 'index'])->name('index');
            Route::get('/condominos', [TicketsWebController::class, 'pesquisarCondominos'])->name('condominos');
            Route::get('/atribuiveis', [TicketsWebController::class, 'atribuiveis'])->name('atribuiveis');
            Route::post('/{id}/comentarios', [TicketsWebController::class, 'comentar'])->name('comentar');
            Route::patch('/{id}/estado', [TicketsWebController::class, 'mudarEstado'])->name('mudar-estado');
            Route::patch('/{id}/atribuir', [TicketsWebController::class, 'atribuir'])->name('atribuir');
            Route::get('/{id}', [TicketsWebController::class, 'show'])->name('show');
        });

    // === Contas Bancárias ===
    Route::middleware('role:admin-empresa|gestor|administrador-condominio')
        ->prefix('financas/contas-bancarias')
        ->name('financas.contas-bancarias.')
        ->group(function () {
            Route::get('/', [ContaBancariaController::class, 'index'])->name('index');
            Route::post('/trocar-condominio', [ContaBancariaController::class, 'trocarCondominio'])->name('trocar-condominio');
            Route::post('/', [ContaBancariaController::class, 'store'])->name('store');
            Route::put('/{conta}', [ContaBancariaController::class, 'update'])->name('update');
            Route::patch('/{conta}/marcar-principal', [ContaBancariaController::class, 'marcarPrincipal'])->name('marcar-principal');
            Route::delete('/{conta}', [ContaBancariaController::class, 'destroy'])->name('destroy');
            Route::post('/{conta}/movimentos', [ContaBancariaController::class, 'adicionarMovimento'])->name('movimentos.adicionar');
            Route::delete('/movimentos/{movimento}', [ContaBancariaController::class, 'apagarMovimento'])->name('movimentos.apagar');
            Route::post('/transferir', [ContaBancariaController::class, 'transferir'])->name('transferir');
            Route::post('/reservar-fundo', [ContaBancariaController::class, 'reservarFundo'])->name('reservar-fundo');
        });

    // === Categorias de Despesas (gestão restrita) ===
    Route::middleware('role:gestor|admin-empresa')
        ->prefix('despesas/categorias')
        ->name('despesas.categorias.')
        ->group(function () {
            Route::get('/', [DespesaController::class, 'categorias'])->name('index');
            Route::post('/', [DespesaController::class, 'categoriaStore'])->name('store');
            Route::put('/{categoria}', [DespesaController::class, 'categoriaUpdate'])->name('update');
            Route::delete('/{categoria}', [DespesaController::class, 'categoriaDestroy'])->name('destroy');
        });

    // === Despesas ===
    Route::middleware('role:gestor|administrador-condominio|admin-empresa|funcionario')
        ->prefix('despesas')
        ->name('despesas.')
        ->group(function () {
            Route::get('/', [DespesaController::class, 'index'])->name('index');
            Route::post('/', [DespesaController::class, 'store'])->name('store');
            Route::put('/{despesa}', [DespesaController::class, 'update'])->name('update');
            Route::post('/{despesa}/aprovar', [DespesaController::class, 'aprovar'])->name('aprovar');
            Route::post('/{despesa}/pagar', [DespesaController::class, 'marcarPaga'])->name('pagar');
            Route::post('/{despesa}/cancelar', [DespesaController::class, 'cancelar'])->name('cancelar');
            Route::delete('/{despesa}', [DespesaController::class, 'destroy'])->name('destroy');
        });

    // === Quotas (Facturacao) ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('quotas')
        ->name('quotas.')
        ->group(function () {
            Route::get('/', [\App\Domains\Facturacao\Http\Controllers\Web\QuotasWebController::class, 'index'])->name('index');
            Route::post('/gerar', [\App\Domains\Facturacao\Http\Controllers\Web\QuotasWebController::class, 'gerar'])->name('gerar');
            Route::get('/{id}', [\App\Domains\Facturacao\Http\Controllers\Web\QuotasWebController::class, 'show'])->whereNumber('id')->name('show');
            Route::post('/{id}/cancelar', [\App\Domains\Facturacao\Http\Controllers\Web\QuotasWebController::class, 'cancelar'])->whereNumber('id')->name('cancelar');
        });

    // === Pagamentos B2C (Facturacao) ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('pagamentos')
        ->name('pagamentos.')
        ->group(function () {
            Route::get('/', [\App\Domains\Facturacao\Http\Controllers\Web\PagamentosWebController::class, 'index'])->name('index');
            Route::get('/{id}', [\App\Domains\Facturacao\Http\Controllers\Web\PagamentosWebController::class, 'show'])->whereNumber('id')->name('show');
            Route::get('/{id}/confirmacao-pdf', [\App\Domains\Facturacao\Http\Controllers\Web\PagamentosWebController::class, 'confirmacaoPdf'])->whereNumber('id')->name('confirmacao-pdf');
            Route::get('/{id}/ver-comprovativo', [\App\Domains\Facturacao\Http\Controllers\Web\PagamentosWebController::class, 'comprovativo'])->whereNumber('id')->name('ver-comprovativo');
            Route::post('/{id}/confirmar', [\App\Domains\Facturacao\Http\Controllers\Web\PagamentosWebController::class, 'confirmar'])->whereNumber('id')->name('confirmar');
            Route::post('/{id}/rejeitar', [\App\Domains\Facturacao\Http\Controllers\Web\PagamentosWebController::class, 'rejeitar'])->whereNumber('id')->name('rejeitar');
            Route::post('/{id}/devolver', [\App\Domains\Facturacao\Http\Controllers\Web\PagamentosWebController::class, 'devolver'])->whereNumber('id')->name('devolver');
            Route::post('/{id}/converter-credito', [\App\Domains\Facturacao\Http\Controllers\Web\PagamentosWebController::class, 'converterCredito'])->whereNumber('id')->name('converter-credito');
        });

    // === Creditos (Facturacao) ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('creditos')
        ->name('creditos.')
        ->group(function () {
            Route::get('/', [\App\Domains\Facturacao\Http\Controllers\Web\CreditosWebController::class, 'index'])->name('index');
            Route::post('/{id}/usar', [\App\Domains\Facturacao\Http\Controllers\Web\CreditosWebController::class, 'usar'])->whereNumber('id')->name('usar');
        });

    // === Lancamentos (Facturacao) ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('lancamentos')
        ->name('lancamentos.')
        ->group(function () {
            Route::get('/', [\App\Domains\Facturacao\Http\Controllers\Web\LancamentosWebController::class, 'index'])->name('index');
            Route::post('/', [\App\Domains\Facturacao\Http\Controllers\Web\LancamentosWebController::class, 'store'])->name('store');
            Route::post('/{id}/cancelar', [\App\Domains\Facturacao\Http\Controllers\Web\LancamentosWebController::class, 'cancelar'])->whereNumber('id')->name('cancelar');
        });

    // === Utilizadores (gestão) ===
    Route::middleware('role:super-admin|admin-empresa')
        ->prefix('utilizadores')
        ->name('utilizadores.')
        ->group(function () {
            Route::get('/', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'index'])->name('index');
            Route::post('/convidar', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'convidar'])->name('convidar');
            Route::post('/criar-directo', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'criarDirecto'])->name('criar-directo');
            Route::post('/{id}/reenviar-convite', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'reenviarConvite'])->whereNumber('id')->name('reenviar-convite');
            Route::post('/{id}/cancelar-convite', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'cancelarConvite'])->whereNumber('id')->name('cancelar-convite');
            Route::patch('/{id}/alterar-condominio', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'alterarCondominio'])->whereNumber('id')->name('alterar-condominio');
            Route::patch('/{id}/alterar-password', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'alterarPassword'])->whereNumber('id')->name('alterar-password');
            Route::patch('/{id}/editar', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'editar'])->whereNumber('id')->name('editar');
            Route::post('/{id}/suspender', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'suspender'])->whereNumber('id')->name('suspender');
            Route::post('/{id}/reactivar', [\App\Domains\Utilizadores\Http\Controllers\Web\UtilizadoresController::class, 'reactivar'])->whereNumber('id')->name('reactivar');
        });

    // === Equipa do Condomínio ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->get('/condominio/equipa', [\App\Domains\Tickets\Http\Controllers\Web\EquipaController::class, 'index'])
        ->name('condominio.equipa');

    // === Configurações: Categorias de Pedidos ===
    Route::middleware('role:super-admin|admin-empresa|gestor')
        ->prefix('configuracoes/categorias-pedidos')
        ->name('configuracoes.categorias-pedidos.')
        ->group(function () {
            Route::get('/', [\App\Domains\Tickets\Http\Controllers\Web\CategoriasPedidoController::class, 'index'])->name('index');
            Route::post('/', [\App\Domains\Tickets\Http\Controllers\Web\CategoriasPedidoController::class, 'criar'])->name('criar');
            Route::patch('/{id}', [\App\Domains\Tickets\Http\Controllers\Web\CategoriasPedidoController::class, 'actualizar'])->whereNumber('id')->name('actualizar');
            Route::delete('/{id}', [\App\Domains\Tickets\Http\Controllers\Web\CategoriasPedidoController::class, 'eliminar'])->whereNumber('id')->name('eliminar');
        });

    // === Configurações: SMS Sender ID personalizado ===
    Route::middleware('role:super-admin|admin-empresa|gestor')
        ->prefix('configuracoes/sms-sender')
        ->name('configuracoes.sms-sender.')
        ->group(function () {
            Route::get('/', [\App\Domains\Integracao\Sms\Http\Controllers\Web\SmsSenderConfigController::class, 'index'])->name('index');
            Route::post('/', [\App\Domains\Integracao\Sms\Http\Controllers\Web\SmsSenderConfigController::class, 'guardar'])->name('guardar');
        });

    // === Configurações: Empresas Prestadoras ===
    Route::middleware('role:super-admin|admin-empresa|gestor')
        ->prefix('configuracoes/empresas-prestadoras')
        ->name('configuracoes.empresas-prestadoras.')
        ->group(function () {
            Route::get('/', [\App\Domains\Tickets\Http\Controllers\Web\EmpresasPrestadorasController::class, 'index'])->name('index');
            Route::post('/', [\App\Domains\Tickets\Http\Controllers\Web\EmpresasPrestadorasController::class, 'criar'])->name('criar');
            Route::patch('/{id}', [\App\Domains\Tickets\Http\Controllers\Web\EmpresasPrestadorasController::class, 'actualizar'])->whereNumber('id')->name('actualizar');
            Route::delete('/{id}', [\App\Domains\Tickets\Http\Controllers\Web\EmpresasPrestadorasController::class, 'eliminar'])->whereNumber('id')->name('eliminar');
            // Certificação = camada premium (add-on fornecedores_certificados).
            Route::post('/{id}/certificar', [\App\Domains\Tickets\Http\Controllers\Web\EmpresasPrestadorasController::class, 'certificar'])
                ->middleware('feature:fornecedores_certificados')->whereNumber('id')->name('certificar');
        });

    // === SOS: Emergências (admin-empresa, gestor, admin-condominio) ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('sos')
        ->name('sos.')
        ->group(function () {
            Route::get('/alertas', [\App\Domains\Sos\Http\Controllers\Web\SosController::class, 'index'])->name('index');
            Route::get('/alertas/data', [\App\Domains\Sos\Http\Controllers\Web\SosController::class, 'data'])->name('data');
            Route::get('/alertas/{id}', [\App\Domains\Sos\Http\Controllers\Web\SosController::class, 'show'])->whereNumber('id')->name('show');
            Route::patch('/alertas/{id}/estado', [\App\Domains\Sos\Http\Controllers\Web\SosController::class, 'atualizarEstado'])->whereNumber('id')->name('estado');
        });

    // === Configurações: Contactos & Suporte (admin-empresa only) ===
    Route::middleware('role:super-admin|admin-empresa')
        ->prefix('configuracoes/contactos-suporte')
        ->name('configuracoes.contactos-suporte.')
        ->group(function () {
            Route::get('/', [\App\Domains\Empresa\Http\Controllers\Web\ContactosSuporteController::class, 'index'])->name('index');
            Route::patch('/', [\App\Domains\Empresa\Http\Controllers\Web\ContactosSuporteController::class, 'actualizar'])->name('actualizar');
        });

    // === Configurações: Turnos (Modelos) ===
    Route::middleware('role:super-admin|admin-empresa|gestor')
        ->prefix('configuracoes/turnos')
        ->name('configuracoes.turnos.')
        ->group(function () {
            Route::get('/', [\App\Domains\Turnos\Http\Controllers\Web\TurnosModeloController::class, 'index'])->name('index');
            Route::post('/', [\App\Domains\Turnos\Http\Controllers\Web\TurnosModeloController::class, 'criar'])->name('criar');
            Route::patch('/{id}', [\App\Domains\Turnos\Http\Controllers\Web\TurnosModeloController::class, 'actualizar'])->whereNumber('id')->name('actualizar');
            Route::delete('/{id}', [\App\Domains\Turnos\Http\Controllers\Web\TurnosModeloController::class, 'eliminar'])->whereNumber('id')->name('eliminar');
        });

    // === Turnos: Escala ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('turnos/escala')
        ->name('turnos.escala.')
        ->group(function () {
            Route::get('/', [\App\Domains\Turnos\Http\Controllers\Web\EscalaController::class, 'index'])->name('index');
            Route::post('/', [\App\Domains\Turnos\Http\Controllers\Web\EscalaController::class, 'criar'])->name('criar');
            Route::delete('/{id}', [\App\Domains\Turnos\Http\Controllers\Web\EscalaController::class, 'eliminar'])->whereNumber('id')->name('eliminar');
        });

    // === Turnos: Presença + Relatório ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio|guarda|funcionario')
        ->prefix('turnos/presenca')
        ->name('turnos.presenca.')
        ->group(function () {
            Route::get('/', [\App\Domains\Turnos\Http\Controllers\Web\PresencaController::class, 'index'])->name('index');
            Route::post('/checkin', [\App\Domains\Turnos\Http\Controllers\Web\PresencaController::class, 'checkin'])->name('checkin');
            Route::post('/checkout', [\App\Domains\Turnos\Http\Controllers\Web\PresencaController::class, 'checkout'])->name('checkout');
        });

    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->get('/turnos/relatorio', [\App\Domains\Turnos\Http\Controllers\Web\PresencaController::class, 'relatorio'])
        ->name('turnos.relatorio');

    // === Minhas Quotas (condómino) ===
    Route::get('/minhas-quotas', [\App\Domains\Facturacao\Http\Controllers\Web\MinhasQuotasController::class, 'index'])
        ->name('minhas-quotas');

    // === Facturação Config por Condomínio ===
    Route::middleware('role:super-admin|admin-empresa|gestor')
        ->group(function () {
            Route::get('condominios/{condominio}/facturacao', [\App\Domains\Facturacao\Http\Controllers\Web\FacturacaoConfigController::class, 'show'])->name('condominios.facturacao.show');
            Route::patch('condominios/{condominio}/facturacao/coordenadas-bancarias', [\App\Domains\Facturacao\Http\Controllers\Web\FacturacaoConfigController::class, 'actualizarCoordenadasBancarias'])->name('condominios.facturacao.coordenadas-bancarias');
            Route::patch('condominios/{condominio}/facturacao/proxypay', [\App\Domains\Facturacao\Http\Controllers\Web\FacturacaoConfigController::class, 'actualizarProxyPay'])->name('condominios.facturacao.proxypay');
            Route::patch('condominios/{condominio}/facturacao/quotas', [\App\Domains\Facturacao\Http\Controllers\Web\FacturacaoConfigController::class, 'actualizarQuotas'])->name('condominios.facturacao.quotas');
            Route::patch('condominios/{condominio}/facturacao/multas', [\App\Domains\Facturacao\Http\Controllers\Web\FacturacaoConfigController::class, 'actualizarMultas'])->name('condominios.facturacao.multas');

            // Regulamento do condomínio (F-01)
            Route::get('condominios/{condominio}/regulamento', [\App\Domains\Condominio\Http\Controllers\RegulamentoController::class, 'editar'])->name('condominios.regulamento.editar');
            Route::patch('condominios/{condominio}/regulamento', [\App\Domains\Condominio\Http\Controllers\RegulamentoController::class, 'guardar'])->name('condominios.regulamento.guardar');

            // Comissão de moradores (F-03)
            Route::get('condominios/{condominio}/comissao', [\App\Domains\Condominio\Http\Controllers\ComissaoController::class, 'show'])->name('condominios.comissao.show');
            Route::patch('condominios/{condominio}/comissao/regra', [\App\Domains\Condominio\Http\Controllers\ComissaoController::class, 'actualizarRegra'])->name('condominios.comissao.regra');
            Route::post('condominios/{condominio}/comissao/membros', [\App\Domains\Condominio\Http\Controllers\ComissaoController::class, 'adicionarMembro'])->name('condominios.comissao.membros.add');
            Route::delete('condominios/{condominio}/comissao/membros/{membro}', [\App\Domains\Condominio\Http\Controllers\ComissaoController::class, 'removerMembro'])->name('condominios.comissao.membros.remove');
        });

    // === Avisos ===
    Route::middleware('role:super-admin|admin-empresa|gestor|administrador-condominio')
        ->prefix('avisos')
        ->name('avisos.')
        ->group(function () {
            Route::get('/', [\App\Domains\Avisos\Http\Controllers\Web\AvisosWebController::class, 'index'])->name('index');
            Route::get('/criar', [\App\Domains\Avisos\Http\Controllers\Web\AvisosWebController::class, 'create'])->name('create');
            Route::post('/', [\App\Domains\Avisos\Http\Controllers\Web\AvisosWebController::class, 'store'])->name('store');
            Route::get('/{aviso}', [\App\Domains\Avisos\Http\Controllers\Web\AvisosWebController::class, 'show'])->name('show');
            Route::post('/{aviso}/publicar', [\App\Domains\Avisos\Http\Controllers\Web\AvisosWebController::class, 'publicar'])->name('publicar');
            Route::post('/{aviso}/arquivar', [\App\Domains\Avisos\Http\Controllers\Web\AvisosWebController::class, 'arquivar'])->name('arquivar');
            Route::post('/{aviso}/comentarios', [\App\Domains\Avisos\Http\Controllers\Web\AvisosWebController::class, 'comentar'])->name('comentar');
        });

    });
});
/*
|--------------------------------------------------------------------------
| Webhooks externos
|--------------------------------------------------------------------------
| Rotas públicas para receber callbacks de serviços externos (ProxyPay,
| etc). CSRF é excluído via bootstrap/app.php. Autenticação é feita
| via assinatura HMAC dentro do controller.
*/
Route::post('/webhooks/proxypay', \App\Http\Controllers\Webhooks\ProxyPayWebhookController::class)
    ->name('webhooks.proxypay');
