<?php

namespace App\Http\Controllers;

use App\Providers\Sessies\Destroy;
use App\Providers\Sessies\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Inloggen = een sessie aanmaken (store), uitloggen = de sessie verwijderen (destroy).
class SessieController extends Controller
{
    public function create(): View
    {
        return view('auth.inloggen');
    }

    public function store(Request $request): RedirectResponse
    {
        $store = new Store();

        return $store->store($request);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $destroy = new Destroy();

        return $destroy->destroy($request);
    }
}
