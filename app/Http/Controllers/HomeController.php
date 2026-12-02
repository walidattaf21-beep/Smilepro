<?php

namespace App\Http\Controllers;

use App\Providers\Home\Index;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $index = new Index();

        return view('home.index', $index->index());
    }
}
