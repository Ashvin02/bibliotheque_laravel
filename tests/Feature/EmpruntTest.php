<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Livre;
use Illuminate\Foundation\Testing\RefreshDatabase;

class EmpruntTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_exists()
    {
        Livre::create([
            'titre' => 'Le Petit Prince',
            'auteur' => 'Antoine de Saint-Exupéry',
            'disponible' => true,
        ]);

        $livre = Livre::first();

        $this->assertNotNull($livre);
    }

     private function emprunter(User $u, Livre $l, ?string $retour = null): Emprunt
    {
        return Emprunt::create([
            'user_id' => $u->id, 'livre_id' => $l->id,
            'date_emprunt' => now()->toDateString(), 'date_retour' => $retour,
        ]);
    }

    public function test_nombre_en_cours_ignore_les_retournes(): void
    {
        $u = User::factory()->create();
        $this->emprunter($u, Livre::factory()->create());
        $this->emprunter($u, Livre::factory()->create(), '2026-01-01');
        $this->assertEquals(1, Emprunt::nombreEnCours($u->id));
    }

    public function test_quatrieme_emprunt_refuse(): void
    {
        $u = User::factory()->create();
        for ($i = 0; $i < 3; $i++) {
            $this->emprunter($u, Livre::factory()->create(['disponible' => false]));
        }
        $livre = Livre::factory()->create(['disponible' => true]);

        $this->actingAs($u)->post('/emprunts', ['livre_id' => $livre->id])
             ->assertRedirect('/emprunt')
             ->assertSessionHas('error',
                "Vous avez déjà 3 emprunts en cours : retournez un livre avant d'en emprunter un autre.");

        $this->assertEquals(3, Emprunt::count());
        $this->assertTrue((bool) $livre->fresh()->disponible);
    }

    public function test_troisieme_emprunt_accepte(): void
    {
        $u = User::factory()->create();
        for ($i = 0; $i < 2; $i++) {
            $this->emprunter($u, Livre::factory()->create(['disponible' => false]));
        }
        $livre = Livre::factory()->create(['disponible' => true]);

        $this->actingAs($u)->post('/emprunts', ['livre_id' => $livre->id]);
        $this->assertEquals(3, Emprunt::nombreEnCours($u->id));
    }

    public function test_rendre_un_livre_libere_une_place(): void
    {
        $u = User::factory()->create();
        for ($i = 0; $i < 2; $i++) {
            $this->emprunter($u, Livre::factory()->create(['disponible' => false]));
        }
        $this->emprunter($u, Livre::factory()->create(), '2026-01-01'); // retourné
        $this->assertEquals(2, Emprunt::nombreEnCours($u->id));
    }

    public function test_page_affiche_le_compteur(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/emprunt')
             ->assertSee('Vous avez 0 emprunt(s) en cours sur 3.');
    }

    // Helper pour créer un emprunt avec date d'emprunt et date de retour optionnelle
    private function emprunt(string $dateEmprunt, ?string $retour = null): Emprunt
    {
        return Emprunt::create([
            'user_id' => User::factory()->create()->id,
            'livre_id' => Livre::factory()->create()->id,
            'date_emprunt' => $dateEmprunt,
            'date_retour' => $retour,
        ]);
    }

    public function test_date_limite_est_emprunt_plus_21_jours(): void
    {
        $e = $this->emprunt('2026-06-10');
        $this->assertEquals('2026-07-01', $e->dateLimite()->toDateString());
    }

    public function test_limite_aujourdhui_n_est_pas_en_retard(): void
    {
        $this->emprunt('2026-06-10'); // limite 2026-07-01
        $this->assertCount(0, Emprunt::enRetard(Carbon::parse('2026-07-01 23:59:00')));
    }

    public function test_limite_hier_est_en_retard_de_1_jour(): void
    {
        $e = $this->emprunt('2026-06-10');
        $auj = Carbon::parse('2026-07-02 08:30:00'); // l'heure est ignorée
        $this->assertCount(1, Emprunt::enRetard($auj));
        $this->assertSame(1, $e->joursDeRetard($auj));
    }

    public function test_jours_de_retard_jamais_negatif(): void
    {
        $e = $this->emprunt('2026-06-10');
        $this->assertSame(0, $e->joursDeRetard(Carbon::parse('2026-06-15')));
    }

    public function test_emprunt_retourne_exclu(): void
    {
        $this->emprunt('2026-01-01', '2026-01-10');
        $this->assertCount(0, Emprunt::enRetard(Carbon::parse('2026-07-02')));
    }

    public function test_tri_plus_grand_retard_puis_id_et_relations_chargees(): void
    {
        $recent = $this->emprunt('2026-06-01');
        $ancien = $this->emprunt('2026-05-01');
        $ancien2 = $this->emprunt('2026-05-01'); // même retard, id plus grand

        $r = Emprunt::enRetard(Carbon::parse('2026-07-02'));

        $this->assertEquals([$ancien->id, $ancien2->id, $recent->id], $r->pluck('id')->all());
        $this->assertTrue($r->first()->relationLoaded('user'));
        $this->assertTrue($r->first()->relationLoaded('livre'));
    }

    public function test_page_reservee_aux_admins(): void
    {
        $this->get('/admin/retards')->assertRedirect(); // invité refusé
    }
}