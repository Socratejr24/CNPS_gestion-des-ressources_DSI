<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use App\Services\Implementations\UtilisateurService;
use App\Services\Interfaces\IUtilisateurService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Photo de profil : import, recadrage, affichage, retrait.
 */
class PhotoProfilTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->agent = User::factory()->create(['service_id' => Service::factory()->create()->id, 'prenom' => 'Adou', 'nom' => 'Kouassi']);
    }

    public function test_import_recadre_et_reencode_la_photo(): void
    {
        $this->actingAs($this->agent)
            ->post('/profil/photo', ['photo' => UploadedFile::fake()->image('portrait.png', 800, 500)])
            ->assertRedirect()->assertSessionHas('success', 'Photo de profil mise à jour.');

        $chemin = $this->agent->refresh()->photo;
        $this->assertNotNull($chemin);
        $this->assertStringStartsWith('photos-profil/', $chemin);
        Storage::disk('local')->assertExists($chemin);

        // Carré de 320 px, en JPEG, quel que soit le format envoyé.
        [$largeur, $hauteur, $type] = getimagesizefromstring(Storage::disk('local')->get($chemin));
        $this->assertSame([320, 320, IMAGETYPE_JPEG], [$largeur, $hauteur, $type]);
    }

    public function test_la_photo_remplace_les_initiales(): void
    {
        $this->actingAs($this->agent)->get('/dashboard')->assertOk()->assertDontSee('avatar-photo', false);

        $this->actingAs($this->agent)->post('/profil/photo', ['photo' => UploadedFile::fake()->image('p.jpg', 300, 300)]);
        $url = $this->agent->refresh()->photoUrl();

        $this->actingAs($this->agent)->get('/dashboard')->assertOk()
            ->assertSee('class="avatar-photo"', false)
            ->assertSee(e($url), false);
    }

    public function test_photo_visible_par_les_utilisateurs_connectes_seulement(): void
    {
        $this->actingAs($this->agent)->post('/profil/photo', ['photo' => UploadedFile::fake()->image('p.jpg', 300, 300)]);
        $url = $this->agent->refresh()->photoUrl();

        $collegue = User::factory()->create(['service_id' => Service::factory()->create()->id]);
        $this->actingAs($collegue)->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        auth()->logout();
        $this->get($url)->assertRedirect('/login');

        // Sans photo : 404.
        $this->actingAs($collegue)->get("/utilisateurs/{$collegue->id}/photo")->assertNotFound();
    }

    public function test_fichiers_refuses(): void
    {
        $this->actingAs($this->agent)
            ->post('/profil/photo', ['photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
            ->assertSessionHas('warning', 'Le fichier choisi n\'est pas une image.');

        $this->actingAs($this->agent)
            ->post('/profil/photo', ['photo' => UploadedFile::fake()->image('enorme.jpg', 300, 300)->size(3000)])
            ->assertSessionHas('warning', 'La photo ne doit pas dépasser 2 Mo.');

        $this->actingAs($this->agent)
            ->post('/profil/photo', ['photo' => UploadedFile::fake()->image('minuscule.jpg', 20, 20)])
            ->assertSessionHas('warning', 'La photo est trop petite (64 × 64 pixels au minimum).');

        $this->assertNull($this->agent->refresh()->photo);
    }

    public function test_message_clair_si_l_extension_gd_manque(): void
    {
        // Serveur sans GD : pas d'erreur 500, un message compréhensible, rien n'est enregistré.
        $this->app->bind(IUtilisateurService::class, fn ($app) => new class extends UtilisateurService
        {
            protected function traitementImageDisponible(): bool
            {
                return false;
            }
        });

        $this->actingAs($this->agent)
            ->post('/profil/photo', ['photo' => UploadedFile::fake()->image('p.jpg', 300, 300)])
            ->assertRedirect()
            ->assertSessionHas('warning', 'La photo ne peut pas être traitée : le serveur n\'a pas l\'extension PHP « GD ». Prévenez l\'administrateur de l\'application.');

        $this->assertNull($this->agent->refresh()->photo);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_nouvelle_photo_et_retrait_suppriment_l_ancien_fichier(): void
    {
        $this->actingAs($this->agent)->post('/profil/photo', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);
        $premiere = $this->agent->refresh()->photo;

        $this->actingAs($this->agent)->post('/profil/photo', ['photo' => UploadedFile::fake()->image('b.jpg', 300, 300)]);
        $seconde = $this->agent->refresh()->photo;
        $this->assertNotSame($premiere, $seconde);
        Storage::disk('local')->assertMissing($premiere);

        $this->actingAs($this->agent)->delete('/profil/photo')->assertSessionHas('success', 'Photo de profil retirée.');
        $this->assertNull($this->agent->refresh()->photo);
        Storage::disk('local')->assertMissing($seconde);
    }
}
