<?php

namespace App\Http\Controllers;

use App\Providers\Patienten\Edit;
use App\Providers\Patienten\Index;
use App\Providers\Patienten\Show;
use App\Providers\Patienten\Update;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    // Patiëntenoverzicht bekijken.
    public function index(Request $request): View
    {
        $index = new Index();

        return view(
            'patienten.index',
            $index->index($request)
        );
    }

    // Patiëntgegevens bekijken.
    public function show(int $patient): View|RedirectResponse
    {
        $show = new Show();

        return $show->show($patient);
    }

    // Wijzigingsformulier openen.
    public function edit(int $patient): View|RedirectResponse
    {
        $edit = new Edit();

        return $edit->edit($patient);
    }

    // Gewijzigde patiëntgegevens opslaan.
    public function update(
        Request $request,
        int $patient
    ): RedirectResponse {

        $update = new Update();

        return $update->update(
            $request,
            $patient
        );
    }
}