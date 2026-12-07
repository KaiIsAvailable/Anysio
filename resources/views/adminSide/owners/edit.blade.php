<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="mb-6">
                <a href="{{ route('admin.owners.index') }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium flex items-center transition-colors">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    Back to List
                </a>
                <h1 class="text-2xl font-bold text-slate-900 mt-2">Edit Owner</h1>
            </div>

            <x-form.form method="POST" action="{{ route('admin.owners.update', $owner->id) }}" enctype="multipart/form-data" loading="loading">
                <div class="rounded-t-xl border border-b-0 border-gray-100 bg-white p-8 shadow-sm">
                    @method('PUT')
                    @csrf

                    <div class="space-y-6">
                        
                        {{-- Owner Name (Editable) --}}
                        <div>
                            <x-form.input-label value="Owner Name" class="mb-1" />
                            <x-form.text-input 
                                type="text" 
                                name="name" 
                                id="name"
                                value="{{ old('name', $owner->user->name) }}" 
                                class="w-full" 
                                required
                            />
                            <x-form.input-error :messages="$errors->get('name')" class="mt-1" />
                        </div>

                        {{-- Email (Editable) --}}
                        <div>
                            <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                                <x-form.input-label for="email" value="Email Address" required />
                                @if($owner->user->email_verified_at)
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">Verified ({{ $owner->user->email_verified_at->format('d/m/Y H:i') }})</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Unverified</span>
                                @endif
                            </div>
                            <x-form.text-input 
                                type="email" 
                                name="email" 
                                id="email"
                                value="{{ old('email', $owner->user->email) }}" 
                                class="w-full" 
                                required
                            />
                            <x-form.input-error :messages="$errors->get('email')" class="mt-1" />

                            {{-- Lets the owner sign in when the verification email never arrived. --}}
                            <label for="is_email_verified" class="mt-3 flex items-center gap-2 text-sm font-medium text-gray-700">
                                <input type="hidden" name="is_email_verified" value="0">
                                <x-form.checkbox name="is_email_verified" id="is_email_verified" value="1"
                                    :checked="(bool) old('is_email_verified', $owner->user->email_verified_at !== null)" />
                                Mark email address as verified
                            </label>
                            <x-form.input-error :messages="$errors->get('is_email_verified')" class="mt-1" />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                            <div class="min-w-0">
                                <x-form.input-label for="ic_number" value="IC Number" class="mb-1" />
                                <x-form.text-input
                                    name="ic_number"
                                    id="ic_number"
                                    :value="old('ic_number', $owner->ic_number)"
                                    class="w-full"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    maxlength="12"
                                    inputmode="numeric"
                                    aria-describedby="ic_number_help"
                                />
                                <p id="ic_number_help" class="mt-2 text-xs text-gray-500">12 digits without spaces or dashes.</p>
                                <x-form.input-error :messages="$errors->get('ic_number')" class="mt-1" />
                            </div>

                            <div class="min-w-0">
                                <x-form.input-label for="phone" value="Primary Phone Number" class="mb-1" />
                                <x-form.text-input
                                    type="tel"
                                    name="phone"
                                    id="phone"
                                    :value="old('phone', $owner->phone)"
                                    class="w-full"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    maxlength="12"
                                    inputmode="numeric"
                                    autocomplete="tel"
                                    aria-describedby="phone_help"
                                />
                                <p id="phone_help" class="mt-2 text-xs text-gray-500">Example: 0123456789</p>
                                <x-form.input-error :messages="$errors->get('phone')" class="mt-1" />
                            </div>

                            <div class="min-w-0">
                                <x-form.input-label for="gender" value="Gender" class="mb-1" />
                                <x-form.input-select
                                    name="gender"
                                    id="gender"
                                    :value="old('gender', $owner->gender)"
                                    :options="['' => 'Not provided', 'Male' => 'Male', 'Female' => 'Female']"
                                    placeholder="Not provided"
                                    class="w-full"
                                />
                                <x-form.input-error :messages="$errors->get('gender')" class="mt-1" />
                            </div>
                        </div>

                        @include('adminSide.owners.partials.additional-phones')

                        {{-- Address Information Section --}}
                        <div class="pt-4 border-t border-gray-100">
                            <div class="space-y-4">
                                {{-- Street Address (1 Full Row) --}}
                                <div>
                                    <x-form.input-label for="owner_address" value="Owner Address" class="mb-1" />
                                    <textarea name="address" id="owner_address" rows="3"
                                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">{{ old('address', $owner->address) }}</textarea>
                                    @error('address') <div class="text-red-500 text-xs mt-1">{{ $message }}</div> @enderror
                                </div>

                                {{-- Postcode, City & State (1 Row with 3 Columns) --}}
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    {{-- Postcode --}}
                                    <div>
                                        <x-form.input-label value="Postcode" class="mb-1" />
                                        <x-form.text-input 
                                            type="text" 
                                            name="postcode" 
                                            id="postcode" 
                                            value="{{ old('postcode', $owner->postcode) }}" 
                                            class="w-full"
                                            pattern="\d{5}" 
                                            maxlength="5" 
                                            inputmode="numeric"
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                        />
                                        <x-form.input-error :messages="$errors->get('postcode')" class="mt-1" />
                                    </div>

                                    {{-- City --}}
                                    <div>
                                        <x-form.input-label value="City" class="mb-1" />
                                        <x-form.text-input 
                                            name="city" 
                                            id="city" 
                                            value="{{ old('city', $owner->city) }}" 
                                            class="w-full" 
                                        />
                                        <x-form.input-error :messages="$errors->get('city')" class="mt-1" />
                                    </div>

                                    {{-- State --}}
                                    <div>
                                        <x-form.input-label value="State" class="mb-1" />
                                        <x-form.input-select 
                                            name="state" 
                                            id="state"
                                            :options="$worldCountries"
                                            :value="old('state', $owner->state)"
                                            class="w-full"
                                        />
                                        <x-form.input-error :messages="$errors->get('state')" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        @include('adminSide.owners.partials.company-bank-fields')

                    </div>
                </div>
                <x-form.record-actions :cancel-url="route('admin.owners.index')" save-label="Save Owner" />
            </x-form.form>
        </div>
    </div>
</x-app-layout>
