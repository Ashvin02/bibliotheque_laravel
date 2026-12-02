<?php

namespace Tests\Feature;

use App\Models\Livre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LivreTest extends TestCase
{
    use RefreshDatabase;

    private function creerCatalogue(): void
    {
        Livre::forceCreate(['titre' => 'Zadig',    'auteur' => 'Voltaire',   'disponible' => true]);
        Livre::forceCreate(['titre' => 'Candide',  'auteur' => 'Voltaire',   'disponible' => false]);
        Livre::forceCreate(['titre' => 'Germinal', 'auteur' => 'Émile Zola', 'disponible' => true]);
    }

    public function test_livres_page_loads()
    {
        $response = $this->get('/livres');

        $response->assertStatus(200);
    }

    // RG1 : partie du mot, sans tenir compte de la casse
    public function test_recherche_partielle_insensible_a_la_casse(): void
    {
        $this->creerCatalogue();

        $this->assertCount(2, Livre::recherche('VOLT'));
    }

    // RG1 : recherche aussi dans le titre
    public function test_recherche_dans_le_titre(): void
    {
        $this->creerCatalogue();

        $this->assertCount(1, Livre::recherche('germ'));
    }

    // RG1 : espaces ignorés, champ vide ou null = aucun filtre
    public function test_espaces_ignores_et_champ_vide_sans_filtre(): void
    {
        $this->creerCatalogue();

        $this->assertCount(1, Livre::recherche('  zadig  '));
        $this->assertCount(3, Livre::recherche(''));
        $this->assertCount(3, Livre::recherche('   '));
        $this->assertCount(3, Livre::recherche(null));
    }

    // RG2 : filtres de disponibilité
    public function test_filtre_disponibles_et_empruntes(): void
    {
        $this->creerCatalogue();

        $this->assertCount(2, Livre::recherche('', 'disponibles'));
        $this->assertCount(1, Livre::recherche('', 'empruntes'));
    }

    // RG2 : valeur inconnue = tous
    public function test_dispo_invalide_traite_comme_tous(): void
    {
        $this->creerCatalogue();

        $this->assertCount(3, Livre::recherche('', 'n_importe_quoi'));
    }

    // RG2 : les deux critères se combinent (piège du orWhere non groupé)
    public function test_criteres_combines(): void
    {
        $this->creerCatalogue();

        $resultat = Livre::recherche('voltaire', 'disponibles');

        $this->assertCount(1, $resultat);
        $this->assertEquals('Zadig', $resultat->first()->titre);
    }

    // RG3 : tri par titre croissant
    public function test_tri_par_titre_croissant(): void
    {
        $this->creerCatalogue();

        $this->assertEquals(
            ['Candide', 'Germinal', 'Zadig'],
            Livre::recherche('')->pluck('titre')->all()
        );
    }

    // RG3 : compteur affiché
    public function test_page_affiche_le_compteur(): void
    {
        $this->creerCatalogue();

        $this->get('/livres')
             ->assertOk()
             ->assertSee('3 livre(s) trouvé(s)');
    }

    // RG3 : message si aucun résultat
    public function test_page_affiche_message_si_aucun_resultat(): void
    {
        $this->creerCatalogue();

        $this->get('/livres?q=xxxxx')
             ->assertOk()
             ->assertSee('0 livre(s) trouvé(s)')
             ->assertSee('Aucun livre ne correspond à votre recherche.');
    }

    // RG4 : le formulaire conserve les valeurs, page publique
    public function test_formulaire_conserve_les_valeurs_saisies(): void
    {
        $this->creerCatalogue();

        $this->get('/livres?q=voltaire&dispo=empruntes')
             ->assertOk()
             ->assertSee('value="voltaire"', false)
             ->assertSee('1 livre(s) trouvé(s)');
    }
}