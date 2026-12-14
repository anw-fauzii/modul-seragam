<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Menampilkan dashboard utama kepegawaian dengan ringkasan analitik real-time.
     */
    public function index(): Renderable
    {
        return view('home');
    }
}
