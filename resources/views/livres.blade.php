@extends('template')

@section('content')

<h2>Liste des livres</h2>

<form method="GET" action="{{ url('/livres') }}" style="margin-bottom: 1rem;">
    <input type="text" name="q" value="{{ $q }}" placeholder="Titre ou auteur">

    <select name="dispo">
        <option value="tous"        @selected($dispo === 'tous')>Tous</option>
        <option value="disponibles" @selected($dispo === 'disponibles')>Disponibles</option>
        <option value="empruntes"   @selected($dispo === 'empruntes')>Empruntés</option>
    </select>

    <button type="submit">Rechercher</button>
</form>

<p>{{ $livres->count() }} livre(s) trouvé(s)</p>

@if($livres->isEmpty())
    <p>Aucun livre ne correspond à votre recherche.</p>
@else
<div class="grid">

@foreach($livres as $livre)

<div class="card">

<h3>{{ $livre->titre }}</h3>

<p>Auteur : {{ $livre->auteur }}</p>

@if($livre->disponible)
<span class="dispo">Disponible</span>
@else
<span class="indispo">Indisponible</span>
@endif

</div>

@endforeach

</div>
@endif

@endsection