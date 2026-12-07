<?php

namespace App\Http\Controllers;

use App\Providers\OpenstaandeFacturen\Index;
use Illuminate\View\View;

class OpenstaandeFactuurController extends Controller
{
    public function index(): View
    {
        $index = new Index();

        return view('openstaande-facturen.index', $index->index());
    }
}
