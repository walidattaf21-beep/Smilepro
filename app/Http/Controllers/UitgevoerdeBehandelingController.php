<?php

namespace App\Http\Controllers;

use App\Providers\UitgevoerdeBehandelingen\Create;
use App\Providers\UitgevoerdeBehandelingen\Index;
use App\Providers\UitgevoerdeBehandelingen\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UitgevoerdeBehandelingController extends Controller
{
    public function index(): View
    {
        $index = new Index();

        return view('uitgevoerde-behandelingen.index', $index->index());
    }

    public function create(Request $request, int $afspraak): View|RedirectResponse
    {
        $create = new Create();

        return $create->create($afspraak, $request->user()->id);
    }

    public function store(Request $request): RedirectResponse
    {
        $store = new Store();

        return $store->store($request);
    }
}
