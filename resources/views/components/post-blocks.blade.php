@props(['blocks' => []])

{{--
    Renders a post's content blocks (1, 2 or 3 sections side by side; each section is text or one picture).
    Used by the owner post page AND the staff preview, so the two always look the same.
    Anything written between the tags is shown when the post has no blocks.
--}}
@php
    // Column classes written out in full so Tailwind can see them.
    $cols = [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3'];
@endphp

<div {{ $attributes->merge(['class' => 'space-y-8']) }}>
    @forelse ($blocks ?? [] as $block)
        <div class="grid gap-6 {{ $cols[$block['layout'] ?? 1] ?? $cols[1] }}">
            @foreach ($block['sections'] ?? [] as $section)
                <div class="min-w-0 space-y-4">
                    @if (($section['type'] ?? '') === 'text')
                        @foreach (preg_split('/\n\s*\n/', (string) ($section['text'] ?? '')) as $paragraph)
                            @if (trim($paragraph) !== '')
                                <p class="leading-relaxed text-slate-700">{!! nl2br(e(trim($paragraph))) !!}</p>
                            @endif
                        @endforeach
                    @elseif (($section['type'] ?? '') === 'image' && ! empty($section['path']))
                        <img src="{{ \App\Models\Post::imageUrl($section['path']) }}" alt="" loading="lazy"
                            class="w-full rounded-md border border-slate-200 object-cover">
                    @endif
                </div>
            @endforeach
        </div>
    @empty
        {{ $slot }}
    @endforelse
</div>
