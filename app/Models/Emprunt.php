<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class Emprunt extends Model
{
    protected $fillable = [
        'user_id',
        'livre_id',
        'date_emprunt',
        'date_retour',
    ];

    protected $casts = [
        'date_emprunt' => 'date',
        'date_retour'  => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function livre()
    {
        return $this->belongsTo(Livre::class);
    }

    public const MAX_EN_COURS = 3;

public static function nombreEnCours(int $userId): int
{
    return static::where('user_id', $userId)
                 ->whereNull('date_retour')
                 ->count();
}

public const DELAI_JOURS = 21;

public function dateLimite(): Carbon
{
    return $this->date_emprunt->copy()->startOfDay()->addDays(self::DELAI_JOURS);
}

public function joursDeRetard(Carbon $aujourdhui): int
{
    $jour = $aujourdhui->copy()->startOfDay();
    return (int) max(0, $this->dateLimite()->diffInDays($jour));
}

public static function enRetard(Carbon $aujourdhui): Collection
{
    $seuil = $aujourdhui->copy()->startOfDay()->subDays(self::DELAI_JOURS)->toDateString();

    return static::with(['user', 'livre'])
        ->whereNull('date_retour')
        ->whereDate('date_emprunt', '<', $seuil)
        ->orderByRaw('DATE(date_emprunt) ASC')
        ->orderBy('id')
        ->get();
}
}