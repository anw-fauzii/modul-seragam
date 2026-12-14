<?php

namespace App\Http\Controllers;

use App\Models\Admin\Seragam\Pesanan;
use App\Services\Admin\Seragam\SeragamStatistikService;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(
        protected SeragamStatistikService $statistikService
    ) {
        $this->middleware('auth');
    }

    /**
     * Menampilkan dashboard utama Manajemen Seragam.
     */
    public function index(Request $request): Renderable
    {
        $canViewSeragam = (bool) $request->user()?->can('viewAny', Pesanan::class);

        return view('home', [
            'canViewSeragam' => $canViewSeragam,
            'dashboard' => $canViewSeragam ? $this->statistikService->dashboardSummary() : null,
        ]);
    }
}
