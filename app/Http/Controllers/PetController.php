<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PetController extends Controller
{
    private const SIZES = ['Miniature', 'Small', 'Medium', 'Large', 'Giant'];

    /** My Pets: only the signed-in owner's pets. ?pet=ID picks which one is shown. */
    public function index(Request $request): View
    {
        $pets = $request->user()->pets()->orderBy('pet_name')->get();

        $selected = $pets->firstWhere('pet_id', (int) $request->query('pet')) ?? $pets->first();

        return view('user.my-pets', compact('pets', 'selected'));
    }

    public function create(): View
    {
        return view('user.pet-create', ['sizes' => self::SIZES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pet_name' => ['required', 'string', 'max:255'],
            'species' => ['required', Rule::in(['Dog', 'Cat', 'Other'])],
            'breed' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'size' => ['nullable', Rule::in(self::SIZES)],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['photo']);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('pet-photos', 'public');
        }

        // owner_id comes from the session, never from the form
        $pet = $request->user()->pets()->create($data);

        return redirect()->route('pets.index', ['pet' => $pet->pet_id]);
    }

    /** "+ Change photo": replace the photo of one of the signed-in owner's pets. */
    public function updatePhoto(Request $request, int $pet): RedirectResponse
    {
        // Scoped to the owner: someone else's pet id returns 404
        $pet = $request->user()->pets()->findOrFail($pet);

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($pet->photo_path) {
            Storage::disk('public')->delete($pet->photo_path);
        }

        $pet->update([
            'photo_path' => $request->file('photo')->store('pet-photos', 'public'),
        ]);

        return redirect()->route('pets.index', ['pet' => $pet->pet_id]);
    }
}
