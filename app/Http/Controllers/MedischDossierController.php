<?php

namespace App\Http\Controllers;

use App\Providers\MedischeDossiers\Show;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MedischDossierController extends Controller
{
    public function show(int $patient): View|RedirectResponse
    {
        $show = new Show();

        return $show->show($patient);
    }
}