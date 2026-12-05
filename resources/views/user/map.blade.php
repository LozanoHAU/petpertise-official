@use('App\Support\Clinic')

<x-layouts.app title="View Map">

    <section class="relative overflow-hidden bg-brand-gradient text-white">
        <div class="paw-pattern absolute inset-0 text-white/[0.07]" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-6xl px-6 py-10 lg:py-12">
            <p class="text-xs font-bold uppercase tracking-wider">View Map</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight lg:text-4xl">Find {{ config('clinic.name') }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/90 lg:text-base">{{ config('clinic.address') }}</p>
        </div>
    </section>

    <section class="bg-brand-light/60">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[1.7fr_1fr] lg:gap-8 lg:py-12">
            <div class="bg-white p-2 shadow-lg lg:p-3">
                <iframe src="{{ Clinic::mapEmbedUrl() }}" title="Map showing {{ config('clinic.name') }}" class="block aspect-square w-full border-0 sm:aspect-[4/3] lg:h-full lg:min-h-[32rem] lg:aspect-auto" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </div>

            <aside class="space-y-5">
                <div class="rounded-md bg-white p-6 shadow-sm">
                    <p class="flex items-center gap-2.5 text-sm font-bold" aria-live="polite">
                        <span @class(['size-2.5 shrink-0 rounded-full', 'bg-emerald-500' => str_starts_with($todayLabel, 'Open'), 'bg-slate-400' => ! str_starts_with($todayLabel, 'Open')])></span>
                        {{ $todayLabel }}
                    </p>

                    <dl class="mt-5 space-y-4 text-sm">
                        <div>
                            <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Address</dt>
                            <dd class="mt-1 leading-relaxed">{{ config('clinic.address') }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Call</dt>
                            <dd class="mt-1"><a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold text-brand hover:underline">{{ config('clinic.phone') }}</a></dd>
                        </div>
                    </dl>

                    <div class="mt-6 space-y-3">
                        <a href="{{ Clinic::directionsUrl() }}" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 rounded-md bg-accent px-5 py-3 text-sm font-bold text-white hover:bg-accent-dark">
                            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.7 2.3a1 1 0 0 0-1.1-.2l-18 8a1 1 0 0 0 .1 1.9l7.4 2 2 7.4a1 1 0 0 0 1.9.1l8-18a1 1 0 0 0-.3-1.2Z"/></svg>
                            Get Directions
                        </a>
                        <a href="{{ Clinic::mapsUrl() }}" target="_blank" rel="noopener" class="flex items-center justify-center rounded-md border-2 border-brand px-5 py-2.5 text-sm font-bold text-brand hover:bg-brand-light">Open in Google Maps</a>
                    </div>
                </div>

                <div class="rounded-md bg-white p-6 shadow-sm">
                    <h2 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Clinic Hours</h2>
                    <table class="mt-3 w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($hours as $row)
                                <tr @class(['font-bold text-brand' => $row['today']])>
                                    <th scope="row" class="py-2 text-left font-[inherit]">{{ $row['day'] }}</th>
                                    <td class="py-2 text-right">{{ $row['label'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <a href="{{ route('services') }}" class="flex items-center justify-center rounded-md bg-brand px-5 py-3 text-sm font-bold text-white hover:bg-brand-dark">Book an Appointment</a>
            </aside>
        </div>
    </section>

</x-layouts.app>
