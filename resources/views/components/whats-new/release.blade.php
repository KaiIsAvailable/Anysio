@props(['release', 'isNew' => false])
{{-- One update card. The page around it provides `zoom` (the picture opened full size). --}}
@php($whatsNew = app(\App\Services\WhatsNewService::class))
<article {{ $attributes->merge(['class' => 'rounded-xl border border-gray-100 bg-white shadow-sm']) }} aria-labelledby="release-{{ $release->id }}">
    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 p-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-xs font-bold text-white">{{ $release->label() }}</span>
                @if($isNew)
                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">New for you</span>
                @endif
                @unless($release->isPublished())
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Draft preview</span>
                @endunless
            </div>
            <h2 id="release-{{ $release->id }}" class="mt-2 text-lg font-semibold text-gray-900">{{ $release->title }}</h2>
            @if($release->summary)
                <p class="mt-1 whitespace-pre-line text-sm text-gray-600">{{ $release->summary }}</p>
            @endif
        </div>
        <p class="shrink-0 text-sm text-gray-500">
            @if($release->published_at)
                <time datetime="{{ $release->published_at->toDateString() }}">{{ $release->published_at->format('d/m/Y') }}</time>
            @else
                Not published
            @endif
        </p>
    </header>

    <ul class="divide-y divide-gray-100">
        @forelse($release->changes as $change)
            <li class="p-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $change->type->badgeClass() }}">{{ $change->type->label() }}</span>
                    @if($change->area)
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ $change->area }}</span>
                    @endif
                </div>
                <h3 class="mt-2 text-base font-semibold text-gray-900">{{ $change->title }}</h3>
                @if($change->description)
                    <div class="handbook-prose mt-1 text-sm">{!! $whatsNew->renderDescription($change->description) !!}</div>
                @endif

                @if($change->hasPictures())
                    <div @class(['mt-4 grid gap-4', 'sm:grid-cols-2' => $change->before_image && $change->after_image])>
                        @foreach(\App\Models\ReleaseChange::SIDES as $side)
                            @if($change->imagePath($side))
                                @php($src = route('whats-new.image', [$change, $side]))
                                <figure>
                                    <figcaption @class([
                                        'mb-1.5 text-xs font-semibold uppercase tracking-wide',
                                        'text-gray-500' => $side === 'before',
                                        'text-indigo-700' => $side === 'after',
                                    ])>{{ $side === 'before' ? 'Before' : 'After' }}</figcaption>
                                    <button type="button" class="block w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                            @click="zoom = { src: @js($src), alt: @js(ucfirst($side).': '.$change->title) }"
                                            aria-label="Open the {{ $side }} picture full size">
                                        <img src="{{ $src }}" alt="{{ ucfirst($side) }}: {{ $change->title }}" loading="lazy" class="max-h-80 w-full object-contain">
                                    </button>
                                </figure>
                            @endif
                        @endforeach
                    </div>
                @endif
            </li>
        @empty
            <li class="p-5 text-sm text-gray-500">No changes listed yet.</li>
        @endforelse
    </ul>
</article>
