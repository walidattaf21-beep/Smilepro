<?php

namespace App\Http\Controllers;

use App\Providers\VrijeTijden\Index;
use Illuminate\View\View;

class VrijeTijdController extends Controller
{
    public function index(): View
    {
        $index = new Index();

        return view('vrije-tijden.index', $index->index());
    }
}
