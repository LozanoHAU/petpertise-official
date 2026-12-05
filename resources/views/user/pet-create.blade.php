@php
    $inputClass = 'mt-1.5 w-full rounded-md border border-slate-300 bg-white px-3.5 py-3 text-sm placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500';
    $error = fn (string $f) => $errors->has($f) ? '<p class="mt-1.5 text-xs font-medium text-red-600">' . e($errors->first($f)) . '</p>' : '';
@endphp

<x-layouts.app title="Add a Pet">
    <section class="border-b border-slate-300 bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto max-w-2xl px-6 py-16">
            <a href="{{ route('pets.index') }}" class="text-xs font-semibold text-slate-500 hover:text-brand">&larr; Back to My Pets</a>

            <div class="mt-4 border border-slate-300 bg-white p-8 sm:p-10">
                <p class="{{ $labelClass }}">Pet registration</p>
                <h1 class="text-brand-dark mt-2 text-3xl font-extrabold tracking-tight">Add a pet</h1>

                <form method="POST" action="{{ route('pets.store') }}" enctype="multipart/form-data" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="pet_name" class="{{ $labelClass }}">Pet Name</label>
                        <input id="pet_name" type="text" name="pet_name" value="{{ old('pet_name') }}" placeholder="Mochi" class="{{ $inputClass }}">
                        {!! $error('pet_name') !!}
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="species" class="{{ $labelClass }}">Species</label>
                            <select id="species" name="species" class="{{ $inputClass }}">
                                <option value="">Select species</option>
                                @foreach (['Dog', 'Cat', 'Other'] as $s)
                                    <option value="{{ $s }}" @selected(old('species') === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                            {!! $error('species') !!}
                        </div>
                        <div>
                            <label for="breed" class="{{ $labelClass }}">Breed <span class="font-normal normal-case">(optional)</span></label>
                            <input id="breed" type="text" name="breed" value="{{ old('breed') }}" placeholder="Shih Tzu" class="{{ $inputClass }}">
                            {!! $error('breed') !!}
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-3">
                        <div>
                            <label for="date_of_birth" class="{{ $labelClass }}">Date of Birth</label>
                            <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ now()->toDateString() }}" class="{{ $inputClass }}">
                            {!! $error('date_of_birth') !!}
                        </div>
                        <div>
                            <label for="gender" class="{{ $labelClass }}">Gender</label>
                            <select id="gender" name="gender" class="{{ $inputClass }}">
                                <option value="">Select</option>
                                @foreach (['Male', 'Female'] as $g)
                                    <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $g }}</option>
                                @endforeach
                            </select>
                            {!! $error('gender') !!}
                        </div>
                        <div>
                            <label for="weight" class="{{ $labelClass }}">Weight (kg)</label>
                            <input id="weight" type="number" step="0.1" min="0" name="weight" value="{{ old('weight') }}" placeholder="6.8" class="{{ $inputClass }}">
                            {!! $error('weight') !!}
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="size" class="{{ $labelClass }}">Size <span class="font-normal normal-case">(optional)</span></label>
                            <select id="size" name="size" class="{{ $inputClass }}">
                                <option value="">Select size</option>
                                @foreach ($sizes as $s)
                                    <option value="{{ $s }}" @selected(old('size') === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                            {!! $error('size') !!}
                        </div>
                        <div>
                            <label for="photo" class="{{ $labelClass }}">Photo <span class="font-normal normal-case">(optional)</span></label>
                            <input id="photo" type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="{{ $inputClass }} file:mr-3 file:border-0 file:bg-brand-light/70 file:px-3 file:py-1 file:text-xs file:font-semibold">
                            {!! $error('photo') !!}
                        </div>
                    </div>

                    <button type="submit" class="w-full rounded-md bg-brand px-6 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark">
                        Save Pet
                    </button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.app>
