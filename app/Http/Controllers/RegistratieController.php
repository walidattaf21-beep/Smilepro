<?php

namespace App\Http\Controllers;

use App\Providers\Registraties\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistratieController extends Controller
{
    public function create(): View
    {
        return view('auth.registreren');
    }

    public function store(Request $request): RedirectResponse
    {
        $store = new Store();

        return $store->store($request);
    }
}
