<?php

namespace App\Http\Controllers;

use App\Providers\Afspraken\Create;
use App\Providers\Afspraken\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AfspraakController extends Controller
{
    // create heeft wel een provider: het gekozen tijdslot moet eerst uit de database gehaald en gecontroleerd worden.
    public function create(int $tijdslot): View|RedirectResponse
    {
        $create = new Create();

        return $create->create($tijdslot);
    }

    public function store(Request $request): RedirectResponse
    {
        $store = new Store();

        return $store->store($request);
    }
}
