<?php

namespace App\Http\Controllers;

use App\Providers\Behandelingen\Create;
use App\Providers\Behandelingen\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BehandelingController extends Controller
{
    public function create(): View
    {
        $create = new Create();

        return $create->create();
    }

    public function store(Request $request): RedirectResponse
    {
        $store = new Store();

        return $store->store($request);
    }
}