<footer class="border-t border-slate-300 bg-white">
    <div class="mx-auto max-w-6xl px-6 pt-12 pb-8">
        <div class="grid gap-10 md:grid-cols-2">
            <div>
                <p class="text-lg font-bold tracking-wide">VETS IN PRACTICE</p>
                <p class="mt-3 max-w-sm text-sm leading-relaxed text-slate-500">
                    Pioneering veterinary medicine and compassionate care. Established in the Philippines to elevate companion animal diagnostics.
                </p>
            </div>

            <div class="space-y-6">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider">Quick Links</p>
                    <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-500">
                        <li><a href="{{ url('/') }}" class="hover:text-slate-900">Home</a></li>
                        <li><a href="{{ url('/about') }}" class="hover:text-slate-900">About Us</a></li>
                        <li><a href="{{ url('/services') }}" class="hover:text-slate-900">Services</a></li>
                        <li><a href="{{ url('/posts') }}" class="hover:text-slate-900">Posts</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider">Social Connections</p>
                    <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-500">
                        <li><a href="#" class="hover:text-slate-900">Facebook</a></li>
                        <li><a href="#" class="hover:text-slate-900">Instagram</a></li>
                        <li><a href="#" class="hover:text-slate-900">LinkedIn</a></li>
                        <li><a href="#" class="hover:text-slate-900">Viber Updates</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-12 border-t border-slate-300 pt-6 text-xs text-slate-500">
            &copy; {{ date('Y') }} Petpertise in Practice Animal Hospital. All rights reserved.
        </div>
    </div>
</footer>
