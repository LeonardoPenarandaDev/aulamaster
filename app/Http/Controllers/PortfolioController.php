<?php

namespace App\Http\Controllers;

use App\Actions\Payments\GetPortfolioSummary;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard de Cartera (parte 18.3 del plan de mejoras).
 */
class PortfolioController extends Controller
{
    public function index(GetPortfolioSummary $getSummary): Response
    {
        return Inertia::render('Portfolio/Index', [
            'summary' => $getSummary->handle(),
        ]);
    }
}
