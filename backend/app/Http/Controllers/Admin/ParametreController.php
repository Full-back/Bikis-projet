<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Parametre;
use Illuminate\Http\Request;

/** Paramètres généraux de la plateforme (autorisation "parametres") */
class ParametreController extends Controller
{
    /** GET /api/admin/parametres */
    public function index()
    {
        return response()->json(Parametre::liste());
    }

    /** PUT /api/admin/parametres  { delai_retrait_heures: 24, ... } (seules les clés connues sont acceptées) */
    public function update(Request $request)
    {
        $regles = collect(Parametre::DEFINITIONS)->mapWithKeys(fn ($def, $cle) => [$cle => 'sometimes|' . $def['regles']])->all();
        $data = $request->validate($regles);

        $avant = collect($data)->mapWithKeys(fn ($v, $cle) => [$cle => Parametre::get($cle)])->all();
        Parametre::enregistrer($data);

        $modifies = collect($data)->filter(fn ($v, $cle) => $avant[$cle] != Parametre::get($cle))->keys();
        if ($modifies->isNotEmpty()) {
            Activite::enregistrer('parametres.modifies', null,
                'Paramètres modifiés : ' . $modifies->map(fn ($c) => Parametre::DEFINITIONS[$c]['label'])->implode(', '),
                ['avant' => $avant, 'apres' => $data]);
        }

        return response()->json(Parametre::liste());
    }
}
