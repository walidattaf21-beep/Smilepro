<?php

namespace App\Http\Controllers;

use App\Providers\Agendas\Index;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgendaController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $index = new Index();

        return $index->index($request);
    }
}
