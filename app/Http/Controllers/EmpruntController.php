<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Livre;
use App\Models\Emprunt;

class EmpruntController extends Controller
{
    public function index()
    {
        $livres = Livre::where('disponible', true)->get();
        $nombreEnCours = Emprunt::nombreEnCours(auth()->id());

        return view('emprunt', compact('livres', 'nombreEnCours'));
    }

    public function store(Request $request)
    {
        // Contrôle du plafond AVANT toute écriture (RG5, RG6)
        if (Emprunt::nombreEnCours(auth()->id()) >= Emprunt::MAX_EN_COURS) {
            return redirect('/emprunt')->with('error', sprintf(
                "Vous avez déjà %d emprunts en cours : retournez un livre avant d'en emprunter un autre.",
                Emprunt::MAX_EN_COURS
            ));
        }

        $livre = Livre::where('id', $request->livre_id)
            ->where('disponible', true)
            ->firstOrFail();

        Emprunt::create([
            'user_id'      => auth()->id(),
            'livre_id'     => $livre->id,
            'date_emprunt' => now(),
        ]);

        $livre->update(['disponible' => false]);

        return redirect('/livres')->with('success', 'Livre emprunté avec succès.');
    }

    public function retour()
    {
        $idsEmpruntes = Emprunt::where('user_id', auth()->id())
            ->whereNull('date_retour')
            ->pluck('livre_id');

        $livres = Livre::whereIn('id', $idsEmpruntes)->get();

        return view('retour', compact('livres'));
    }

    public function storeRetour(Request $request)
    {
        $emprunt = Emprunt::where('user_id', auth()->id())
            ->where('livre_id', $request->livre_id)
            ->whereNull('date_retour')
            ->firstOrFail();

        $emprunt->update(['date_retour' => now()]);
        Livre::where('id', $request->livre_id)->update(['disponible' => true]);

        return redirect('/livres')->with('success', 'Livre retourné avec succès.');
    }
}