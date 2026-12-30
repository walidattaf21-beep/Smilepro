<?php

namespace App\Providers\Behandelingen;

use App\Models\Behandeling;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class Catalogus
{
    public function index(): array
    {
        try {

            $catalogus = Behandeling::getCatalogus();

            return [
                'catalogus' => $catalogus,
                'catalogusMelding' => null,
            ];

        } catch (QueryException $exception) {

            Log::error('Behandelingencatalogus ophalen mislukt.');

            return [
                'catalogus' => [],
                'catalogusMelding' =>
                    'De beschikbare behandelingen kunnen momenteel niet worden geladen.',
            ];
        }
    }
}