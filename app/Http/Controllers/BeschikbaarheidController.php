<?php

namespace App\Http\Controllers;

use App\Providers\Beschikbaarheden\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BeschikbaarheidController extends Controller
{
    // Alleen een formulier tonen; de keuzelijst met tijden komt uit config/praktijk.php.
    public function create(): View
    {
        return view('beschikbaarheid.create', ['tijden' => config('praktijk.tijden')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $store = new Store();

        return $store->store($request);
    }
}
