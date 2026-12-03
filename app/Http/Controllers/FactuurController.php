<?php

namespace App\Http\Controllers;

use App\Providers\Facturen\Create;
use App\Providers\Facturen\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FactuurController extends Controller
{
    public function create(): View
    {
        $create = new Create();

        return view('facturen.create', $create->create());
    }

    public function store(Request $request): RedirectResponse
    {
        $store = new Store();

        return $store->store($request);
    }
}
