<?php

namespace App\Http\Controllers;

use App\Providers\Facturen\Create;
use App\Providers\Facturen\Index;
use App\Providers\Facturen\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FactuurController extends Controller
{
    public function index(Request $request): View
    {
        $index = new Index();

        return view('facturen.index', $index->index($request->user()));
    }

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
