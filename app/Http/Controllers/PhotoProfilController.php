<?php

namespace App\Http\Controllers;

use App\Exceptions\RegleMetierException;
use App\Models\User;
use App\Services\Interfaces\IUtilisateurService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Photo de profil : chacun gère la sienne (tiroir « Mon profil ») ; tout utilisateur connecté
 * peut afficher celle des autres (avatars des listes et des fiches).
 */
class PhotoProfilController extends Controller
{
    /** Taille maximale acceptée, en kilo-octets (alignée sur upload_max_filesize). */
    private const TAILLE_MAX_KO = 2048;

    public function __construct(private IUtilisateurService $utilisateurs) {}

    public function changer(Request $request): RedirectResponse
    {
        $validation = Validator::make($request->all(), [
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::TAILLE_MAX_KO, 'dimensions:min_width=64,min_height=64'],
        ], [
            'photo.required' => 'Choisissez une photo.',
            'photo.uploaded' => 'La photo n\'a pas pu être envoyée : elle dépasse sans doute 2 Mo.',
            'photo.image' => 'Le fichier choisi n\'est pas une image.',
            'photo.mimes' => 'Formats acceptés : JPEG, PNG ou WebP.',
            'photo.max' => 'La photo ne doit pas dépasser 2 Mo.',
            'photo.dimensions' => 'La photo est trop petite (64 × 64 pixels au minimum).',
        ]);

        if ($validation->fails()) {
            return back()->with('warning', $validation->errors()->first('photo'));
        }

        try {
            $this->utilisateurs->changerPhoto($request->user(), $request->file('photo'));
        } catch (RegleMetierException $e) {
            return back()->with('warning', $e->getMessage());
        }

        return back()->with('success', 'Photo de profil mise à jour.');
    }

    public function retirer(Request $request): RedirectResponse
    {
        $this->utilisateurs->retirerPhoto($request->user());

        return back()->with('success', 'Photo de profil retirée.');
    }

    /** Sert la photo d'un utilisateur (disque privé), avec mise en cache par le navigateur. */
    public function afficher(User $utilisateur): Response
    {
        abort_if(blank($utilisateur->photo) || ! Storage::disk('local')->exists($utilisateur->photo), 404);

        return Storage::disk('local')->response($utilisateur->photo, null, [
            'Content-Type' => 'image/jpeg',
            // L'URL change à chaque nouvelle photo (paramètre v) : mise en cache longue possible.
            'Cache-Control' => 'private, max-age=2592000, immutable',
        ]);
    }
}
