<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BancaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeiraController;
use App\Http\Controllers\PlacesController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\VendaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rotas públicas
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Rotas protegidas por token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);

    // Resumo/dashboard (agrega por banca ou todas)
    Route::get('/resumo', [DashboardController::class, 'resumo']);
    Route::get('/relatorio', [DashboardController::class, 'relatorio']);

    // Cliente (comprador): leitura de feiras/bancas/produtos de todos
    Route::get('/cliente/buscar', [ClienteController::class, 'buscar']);
    Route::get('/cliente/feiras', [ClienteController::class, 'feiras']);
    Route::get('/cliente/feiras/{feira}', [ClienteController::class, 'feira']);
    Route::post('/cliente/bancas/{banca}/pedidos', [ClienteController::class, 'criarPedido']);
    Route::get('/cliente/pedidos', [ClienteController::class, 'meusPedidos']);

    // Busca de lugares (Google Places via proxy)
    Route::get('/lugares/buscar', [PlacesController::class, 'buscar']);
    Route::get('/lugares/detalhes', [PlacesController::class, 'detalhes']);

    // Feiras (lista compartilhada)
    Route::get('/feiras', [FeiraController::class, 'index']);
    Route::post('/feiras', [FeiraController::class, 'store']);

    // Bancas do feirante
    Route::get('/bancas', [BancaController::class, 'index']);
    Route::post('/bancas', [BancaController::class, 'store']);
    Route::put('/bancas/{banca}', [BancaController::class, 'update']);
    Route::delete('/bancas/{banca}', [BancaController::class, 'destroy']);

    // Produtos de uma banca
    Route::get('/bancas/{banca}/produtos', [ProdutoController::class, 'index']);
    Route::post('/bancas/{banca}/produtos', [ProdutoController::class, 'store']);
    Route::put('/produtos/{produto}', [ProdutoController::class, 'update']);
    Route::patch('/produtos/{produto}/quantidade', [ProdutoController::class, 'ajustarQuantidade']);
    Route::delete('/produtos/{produto}', [ProdutoController::class, 'destroy']);

    // Vendas
    Route::post('/bancas/{banca}/vendas', [VendaController::class, 'store']);

    // Pedidos (feirante)
    Route::get('/pedidos', [PedidoController::class, 'index']);
    Route::post('/pedidos/{pedido}/avancar', [PedidoController::class, 'avancar']);
});
