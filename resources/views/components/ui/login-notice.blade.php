@props(['title', 'storageKey' => null, 'floating' => false, 'dismissible' => true, 'stateExpr' => null])
@php
    if ($dismissible && $stateExpr === null) {
        if (!session()->has('subscription_notice_login')) {
            session()->put('subscription_notice_login', (string) \Illuminate\Support\Str::uuid());
        }
        $noticeOptions = ['storageKey' => $storageKey, 'loginKey' => session('subscription_notice_login')];
    }
    $detailsId = 'notice-details-'.\Illuminate\Support\Str::uuid();
@endphp
<aside
    @if($stateExpr !== null)
        x-data="{{ $stateExpr }}" @pageshow.window="init()"
    @elseif($dismissible)
        x-data="advancePaymentNotice(@js($noticeOptions))" @pageshow.window="init()"
    @else
        x-data="{ visible: true, expanded: true }"
    @endif
    x-show="visible" x-cloak aria-label="{{ $title }}"
    {{ $attributes->class(['fixed bottom-4 left-4 right-4 z-[60] sm:left-auto sm:w-[26rem]' => $floating]) }}>
    <div @class([
        'overflow-hidden rounded-xl border border-indigo-100 bg-white shadow-xl' => $dismissible,
        'rounded-lg border border-gray-200 bg-white p-4' => !$dismissible,
    ])>
        <div x-show="expanded" id="{{ $detailsId }}" class="max-h-[calc(100dvh-2rem)] overflow-y-auto">
            <div @class(['flex items-center justify-between gap-2 border-b border-gray-100 px-4 py-3' => $dismissible])>
                <div class="flex items-center gap-2 text-indigo-600">
                    @if($dismissible && isset($icon)){{ $icon }}@endif
                    <h2 @class(['font-semibold text-gray-900', 'text-sm' => $dismissible, 'text-base' => !$dismissible])>{{ $title }}</h2>
                </div>
                @if($dismissible)
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" @click="collapse()" aria-label="{{ __('Minimize reminder for this login') }}" aria-controls="{{ $detailsId }}" :aria-expanded="expanded"
                            class="rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                        </button>
                        <button type="button" @click="close()" aria-label="{{ __('Close reminder') }}"
                            class="rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M6 18 18 6" /></svg>
                        </button>
                    </div>
                @endif
            </div>
            <div @class(['space-y-4 p-4' => $dismissible, 'mt-1' => !$dismissible])>
                {{ $slot }}
                @if($dismissible)
                    <label class="flex cursor-pointer items-start gap-2 text-xs leading-5 text-gray-500">
                        <x-form.checkbox class="mt-0.5 shrink-0" x-bind:checked="remember" @change="savePreference($event.target.checked)" />
                        <span>{{ __('Do not show again during this login') }}</span>
                    </label>
                @endif
            </div>
        </div>
        @if($dismissible)
            <button type="button" x-show="!expanded" @click="expand()" :aria-expanded="expanded" aria-controls="{{ $detailsId }}"
                class="flex w-full items-center justify-between gap-3 rounded-xl px-4 py-3 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500 hover:bg-indigo-50">
                <span class="text-xs text-gray-500">{{ $summary ?? $title }}</span>
                <svg class="h-4 w-4 shrink-0 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 15 6-6 6 6" /></svg>
            </button>
        @endif
    </div>
</aside>
