<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Livre;

class LivreController extends Controller
{
    private const DISPO_VALIDES = ['tous', 'disponibles', 'empruntes'];

    public function index(Request $request)
    {
        $q = $request->query('q');
        $q = is_string($q) ? $q : '';

        $dispo = $request->query('dispo', 'tous');
        if (!is_string($dispo) || !in_array($dispo, self::DISPO_VALIDES, true)) {
            $dispo = 'tous';
        }

        $livres = Livre::recherche($q, $dispo);

        return view('livres', compact('livres', 'q', 'dispo'));
    }
}