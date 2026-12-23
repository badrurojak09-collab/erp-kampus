<?php

namespace App\Http\Controllers;

use App\Services\LandingPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(LandingPageService $landingPageService): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('beranda', array_merge($landingPageService->dataBeranda(), [
            'modePratinjau' => false,
        ]));
    }

    /**
     * Pratinjau halaman depan khusus Super Admin tanpa perlu logout.
     */
    public function pratinjau(LandingPageService $landingPageService): View
    {
        return view('beranda', array_merge($landingPageService->dataBeranda(), [
            'modePratinjau' => true,
        ]));
    }
}
