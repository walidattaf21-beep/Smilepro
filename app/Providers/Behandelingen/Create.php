<?php

namespace App\Providers\Behandelingen;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;

class Create
{
    public function create(): View
    {
        // Haal de foutmeldingen uit de sessie op.
        $errors = session('errors', new ViewErrorBag());

        // Herstel de foutmeldingen indien nodig.
        if (!$errors->any() && session()->has('validatiefouten')) {

            $errors->put(
                'default',
                new MessageBag(
                    session('validatiefouten')
                )
            );
        }

        return view('behandelingen.create', [
            'errors' => $errors,
        ]);
    }
}