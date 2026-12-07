@props(['escape' => true, 'teleport' => true])
{{-- Full-size picture viewer for What's New. Needs `zoom` ({ src, alt } or null) in scope. --}}
@if($teleport)<template x-teleport="body">@endif
    <div x-show="zoom" x-cloak x-transition.opacity @if($escape) @keydown.escape.window="zoom = null" @endif
         class="fixed inset-0 z-[120] flex items-center justify-center bg-gray-900/80 p-4" role="dialog" aria-modal="true" aria-label="Picture" @click="zoom = null">
        <button type="button" class="absolute right-4 top-4 rounded-full bg-white/90 p-2 text-gray-700 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500" @click="zoom = null" aria-label="Close picture">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
        <img :src="zoom?.src" :alt="zoom?.alt" class="max-h-full max-w-full rounded-lg bg-white object-contain shadow-2xl" @click.stop>
    </div>
@if($teleport)</template>@endif
