<h1>Emprunts en retard</h1>

@if($emprunts->isEmpty())
    <p>Aucun emprunt en retard.</p>
@else
    <p>{{ $emprunts->count() }} emprunt(s) en retard</p>
    <table class="table">
        <thead>
            <tr><th>Lecteur</th><th>Livre</th><th>Emprunté le</th><th>Date limite</th><th>Jours de retard</th></tr>
        </thead>
        <tbody>
        @foreach($emprunts as $e)
            <tr>
                <td>{{ $e->user->name }}</td>
                <td>{{ $e->livre->titre }}</td>
                <td>{{ $e->date_emprunt->format('d/m/Y') }}</td>
                <td>{{ $e->dateLimite()->format('d/m/Y') }}</td>
                <td>{{ $e->joursDeRetard($aujourdhui) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif