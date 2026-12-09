@props(['title' => 'Payment Receipt', 'imageAlt' => 'Payment Receipt Image', 'backLabel' => null, 'shakeOnBackdrop' => false])

@php
    // shakeOnBackdrop: clicking the empty space shakes the window; only X or Cancel closes it.
    $backdropClick = $shakeOnBackdrop ? 'shake = true; setTimeout(() => shake = false, 400)' : 'openReceipt = false';
@endphp

<template x-teleport="body">
    <div x-data="{ shake: false }" x-receipt-preview-history x-show="openReceipt" x-cloak role="dialog" aria-modal="true" aria-label="{{ $title }}" @unless($shakeOnBackdrop) @keydown.escape.window="openReceipt = false" @endunless class="fixed inset-0 z-[999] h-[100dvh] overflow-hidden">
        <x-ui.blur-overlay show="openReceipt" :onClose="$backdropClick" zIndex="z-[998]" />

        <div class="pointer-events-none relative z-[1000] flex h-full items-center justify-center p-2 sm:p-4">
            <div @click.stop x-show="openReceipt" :class="{ 'animate-shake': shake }" class="pointer-events-auto relative flex max-h-full min-h-0 w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl sm:rounded-[2rem]">
                
                <!-- Modal Header -->
                <div class="flex shrink-0 items-center justify-between gap-3 border-b p-4 sm:p-6">
                    <div class="min-w-0 break-words">
                        @if($backLabel)
                            <button type="button" @click="openReceipt = false" class="mb-2 flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500">
                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6" /></svg>
                                {{ $backLabel }}
                            </button>
                        @endif
                        <h3 class="text-xl font-bold text-slate-800">{{ $title }}</h3>
                        <p class="text-xs text-slate-500 mt-1"><span x-text="receiptUser"></span></p>
                    </div>
                    <button type="button" aria-label="Close preview" @click="openReceipt=false" class="shrink-0 rounded-full p-2 hover:bg-gray-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Existing image/PDF callers need no isVideo flag. Video callers set isVideo = true. -->
                <div tabindex="0" aria-label="Preview content" class="min-h-0 flex-1 overflow-auto overscroll-contain bg-slate-100 p-3 sm:p-5">
                    <template x-if="receiptImage">
                        <div class="flex w-full min-w-0 flex-col items-center">
                            
                            <!-- PDF Viewer -->
                            <template x-if="isPdf && !(typeof isVideo !== 'undefined' && isVideo)">
                                <div class="w-full flex flex-col items-center">
                                    <iframe :src="receiptImage" title="PDF preview" class="h-[65dvh] w-full rounded-xl border border-gray-200 bg-white shadow-lg" type="application/pdf"></iframe>
                                    <p class="text-xs text-gray-500 mt-2">
                                        Having trouble viewing? <a :href="receiptImage" target="_blank" rel="noopener" class="text-indigo-600 underline font-medium">Open in new tab</a>
                                    </p>
                                </div>
                            </template>

                            <template x-if="typeof isVideo !== 'undefined' && isVideo">
                                <video :src="receiptImage" controls playsinline preload="metadata" aria-label="Video preview"
                                    x-effect="if (!openReceipt) $el.pause()" class="max-h-[65dvh] w-full rounded-xl bg-black shadow-lg">
                                    Your browser cannot play this video. Use Open Full File below to view it.
                                </video>
                            </template>

                            <!-- Image Viewer -->
                            <template x-if="!isPdf && !(typeof isVideo !== 'undefined' && isVideo)">
                                <img :src="receiptImage" class="block h-auto max-w-full rounded-xl shadow-lg" alt="{{ $imageAlt }}">
                            </template>

                        </div>
                    </template>
                </div>

                <!-- Modal Footer -->
                <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t p-4 text-center sm:px-6 sm:py-5">
                    <p class="text-xs uppercase tracking-widest text-slate-500" x-text="receiptDate"></p>
                    <div class="flex items-center gap-3">
                        <a :href="receiptImage" target="_blank" rel="noopener" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                            Open Full File
                        </a>
                        @if($shakeOnBackdrop)
                            <x-form.secondary-button type="button" @click="openReceipt = false">Cancel</x-form.secondary-button>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>
</template>
