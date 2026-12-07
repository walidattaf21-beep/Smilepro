<?php

namespace App\Http\Controllers;

use App\Providers\Dashboards\Index;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $index = new Index();

        return view('dashboard.index', $index->index($request->user()));
    }
}
