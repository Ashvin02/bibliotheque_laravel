<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;

class Livre extends Model
{
    use HasFactory;

    protected $fillable = [
        'titre',
        'auteur',
        'disponible'
    ];

    public function emprunts()
    {
        return $this->hasMany(Emprunt::class);
    }

    public static function recherche(?string $q, string $dispo = 'tous'): Collection
{
    $query = static::query();

    $q = trim((string) $q);
    if ($q !== '') {
        $motif = '%' . mb_strtolower($q) . '%';
        $query->where(function ($sub) use ($motif) {
            $sub->whereRaw('LOWER(titre) LIKE ?', [$motif])
                ->orWhereRaw('LOWER(auteur) LIKE ?', [$motif]);
        });
    }

    if ($dispo === 'disponibles') {
        $query->where('disponible', true);
    } elseif ($dispo === 'empruntes') {
        $query->where('disponible', false);
    }
    // toute autre valeur = 'tous' : aucun filtre

    return $query->orderBy('titre')->get();
}
}