@php
    $editing = $chapter->exists;
    $oldSections = old('sections', collect($chapter->sections ?? [])->map(fn ($s) => ['heading' => $s['heading'], 'routes' => implode(', ', $s['routes'] ?? [])])->all());
    $sectionErrors = collect($errors->getMessages())->filter(fn ($m, $key) => str_starts_with($key, 'sections_clean') || str_starts_with($key, 'sections.'));
    $selectClass = 'h-[38px] w-full rounded-md border-gray-300 px-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp
<x-app-layout>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="mx-auto max-w-page px-4 sm:px-6 lg:px-8"
             x-data="handbookEditor({
                body: @js(old('body', $chapter->body ?? '')),
                headings: @js($headings),
                sections: @js(array_values($oldSections)),
                images: @js($images),
                chapterId: @js($chapter->id),
                previewUrl: @js(route('admin.handbook-chapters.preview')),
                uploadUrl: @js($editing ? route('admin.handbook-chapters.images.store', $chapter) : null),
                csrf: @js(csrf_token()),
             })">

            <x-form.form method="{{ $editing ? 'PUT' : 'POST' }}"
                         action="{{ $editing ? route('admin.handbook-chapters.update', $chapter) : route('admin.handbook-chapters.store') }}"
                         :preserveTextareaEnter="true" :autofocus="false" class="space-y-5">

                <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                    <div class="min-w-0">
                        <nav class="text-sm text-gray-500" aria-label="Breadcrumb">
                            <a href="{{ route('admin.handbook-chapters.index') }}" class="text-indigo-600 hover:text-indigo-800">Handbook Chapters</a>
                            <span aria-hidden="true">/</span> {{ $editing ? 'Edit' : 'New' }}
                        </nav>
                        <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $editing ? 'Edit chapter: '.$chapter->title : 'New chapter' }}</h1>
                        <p class="mt-1 text-sm text-gray-500">
                            @if($editing)
                                {{ $chapter->isPublished() ? 'Published — readers can see this chapter.' : 'Draft — readers cannot see this chapter yet.' }}
                            @else
                                Save it as a draft first; you can upload pictures after the first save.
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        @if($editing)
                            <a href="{{ route('admin.handbook-chapters.history', $chapter) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">History</a>
                            <a href="{{ route('admin.handbook-chapters.show', $chapter) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Preview</a>
                        @endif
                        <a href="{{ route('admin.handbook-chapters.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">Cancel</a>
                        {{-- The submit buttons disable themselves while saving, so the chosen action travels in a hidden field. --}}
                        <input type="hidden" name="action" :value="saveAction">
                        <button type="submit" @click="saveAction = 'draft'; $el.form.elements.action.value = 'draft'" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                @if($editing && $chapter->isPublished()) title="Saving as a draft hides this chapter from readers." @endif>
                            {{ $editing && $chapter->isPublished() ? 'Unpublish & Save Draft' : 'Save Draft' }}
                        </button>
                        <x-form.primary-button @click="saveAction = 'publish'; $el.form.elements.action.value = 'publish'" loading="loading">{{ $editing && $chapter->isPublished() ? 'Save & Publish' : 'Publish' }}</x-form.primary-button>
                    </div>
                </div>

                @if($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        <p class="font-semibold">Not saved — fix these first:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                            @foreach($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 rounded-xl border border-gray-100 bg-white p-5 shadow-sm md:grid-cols-4"
                     x-data="{ title: @js(old('title', $chapter->title)), slug: @js(old('slug', $chapter->slug)), slugTouched: @js($editing || old('slug') !== null) }">
                    <div class="md:col-span-2">
                        <x-form.input-label for="title" value="Title" :required="true" />
                        <x-form.text-input id="title" name="title" x-model="title" maxlength="150" required class="mt-1"
                            @input="if (!slugTouched) slug = title.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120)" />
                        <x-form.input-error :messages="$errors->get('title')" class="mt-1" />
                    </div>
                    <div>
                        <x-form.input-label for="book" value="Book" :required="true" />
                        <select id="book" name="book" class="{{ $selectClass }} mt-1" required>
                            @foreach($books as $value => $label)
                                <option value="{{ $value }}" @selected(old('book', $chapter->book?->value) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-form.input-error :messages="$errors->get('book')" class="mt-1" />
                    </div>
                    <div>
                        <x-form.input-label for="slug" value="Slug (web address)" :required="true" info="Lower-case words joined by hyphens, e.g. record-a-payment. Links to this chapter use it." :floatingInfo="true" />
                        <x-form.text-input id="slug" name="slug" x-model="slug" @input="slugTouched = true" maxlength="120" required class="mt-1" />
                        <x-form.input-error :messages="$errors->get('slug')" class="mt-1" />
                    </div>
                    <div>
                        <x-form.input-label for="area" value="Area" :required="true" info="Group name in the chapter list, e.g. Billing. Spell it the same way in every chapter." :floatingInfo="true" />
                        <x-form.text-input id="area" name="area" :value="old('area', $chapter->area)" maxlength="80" required class="mt-1" />
                        <x-form.input-error :messages="$errors->get('area')" class="mt-1" />
                    </div>
                    <div>
                        <x-form.input-label for="sort_order" value="Order" :required="true" info="Lower numbers come first. Use hundreds per area (100, 200…) so chapters can be slotted in." :floatingInfo="true" />
                        <x-form.text-input id="sort_order" name="sort_order" type="number" min="0" max="99999" :value="old('sort_order', $chapter->sort_order)" required class="mt-1" />
                        <x-form.input-error :messages="$errors->get('sort_order')" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <x-form.input-label for="summary" value="Summary" />
                        <x-form.text-input id="summary" name="summary" :value="old('summary', $chapter->summary)" maxlength="255" class="mt-1" placeholder="One sentence shown under the title" />
                        <x-form.input-error :messages="$errors->get('summary')" class="mt-1" />
                    </div>
                </div>

                <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">Help for pages</h2>
                    <p class="mt-0.5 text-sm text-gray-500">Which pages open this chapter from the book icon. Pick a section (a ## or ### heading in the content) and the pages it explains.</p>

                    <datalist id="handbook-pages">
                        @foreach($pages as $page)
                            <option value="{{ $page }}"></option>
                        @endforeach
                    </datalist>

                    <div class="mt-4 space-y-3">
                        <template x-for="(section, index) in sections" :key="index">
                            <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto]">
                                <div>
                                    <label class="block text-sm font-medium uppercase text-gray-700" :for="'section-heading-' + index">Section</label>
                                    <select :id="'section-heading-' + index" :name="'sections[' + index + '][heading]'" x-model="section.heading" class="{{ $selectClass }} mt-1">
                                        <option value="">Choose a heading…</option>
                                        <template x-for="heading in headings" :key="heading.id">
                                            <option :value="heading.id" :selected="heading.id === section.heading" x-text="(heading.level === 3 ? '— ' : '') + heading.text"></option>
                                        </template>
                                        <template x-if="section.heading && !headings.some(h => h.id === section.heading)">
                                            <option :value="section.heading" selected x-text="section.heading + ' (heading not found)'"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium uppercase text-gray-700" :for="'section-routes-' + index">Pages (comma-separated)</label>
                                    <input type="text" :id="'section-routes-' + index" :name="'sections[' + index + '][routes]'" x-model="section.routes" list="handbook-pages" autocomplete="off"
                                           placeholder="e.g. admin.invoices.index" class="mt-1 h-[38px] w-full rounded-md border-gray-300 px-3 font-mono text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                                <button type="button" @click="removeSection(index)" class="h-[38px] rounded-md px-3 text-sm font-medium text-red-600 hover:bg-red-50" :aria-label="'Remove mapping ' + (index + 1)">Remove</button>
                            </div>
                        </template>
                        <button type="button" @click="addSection()" class="rounded-md border border-dashed border-indigo-300 px-3 py-2 text-sm font-medium text-indigo-600 hover:bg-indigo-50">+ Map a section to a page</button>
                        @foreach($sectionErrors->flatten() as $message)
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @endforeach
                    </div>

                    <div class="mt-5 border-t border-gray-100 pt-4">
                        <x-form.input-label for="routes" value="Pages this chapter explains as a whole" info="Optional. Used for module overviews: the panel opens at the top of the chapter. A name ending in .* covers a whole module, e.g. admin.utilities.*" :floatingInfo="true" />
                        <x-form.text-input id="routes" name="routes" list="handbook-pages" autocomplete="off" class="mt-1 font-mono"
                            :value="old('routes', implode(', ', $chapter->routes ?? []))" placeholder="e.g. admin.utilities.*" />
                        <x-form.input-error :messages="$errors->get('routes')" class="mt-1" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <div class="flex min-w-0 flex-col rounded-xl border border-gray-100 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 px-4 py-2.5">
                            <label for="body" class="flex-1 text-sm font-semibold text-gray-700">Content (Markdown) <span class="text-red-500">*</span></label>
                            @if($editing)
                                <label class="inline-flex cursor-pointer items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 focus-within:ring-2 focus-within:ring-indigo-500"
                                       :class="uploading && 'pointer-events-none opacity-60'">
                                    <span x-text="uploading ? 'Uploading…' : 'Upload picture'"></span>
                                    <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="upload($event)" :disabled="uploading" data-photo-compression="false">
                                </label>
                            @else
                                <span class="text-xs text-gray-500">Pictures can be uploaded after the first save.</span>
                            @endif
                        </div>
                        <p x-show="uploadError" x-text="uploadError" class="px-4 pt-2 text-sm text-red-600" x-cloak></p>
                        <div x-show="images.length" x-cloak class="flex flex-wrap gap-1.5 px-4 pt-2.5">
                            <span class="text-xs text-gray-500">Insert:</span>
                            <template x-for="image in images" :key="image">
                                <button type="button" @click="insertImage(image)" class="rounded bg-gray-100 px-2 py-0.5 font-mono text-xs text-gray-700 hover:bg-indigo-50" x-text="image"></button>
                            </template>
                        </div>
                        <textarea id="body" name="body" x-ref="markdown" x-model="body" required maxlength="200000" spellcheck="true"
                                  class="min-h-[440px] flex-1 resize-y border-0 px-4 py-3 font-mono text-[13px] leading-relaxed text-gray-800 focus:ring-0"
                                  placeholder="## First step&#10;&#10;1. In the top menu, open **Billing → Invoices**."></textarea>
                        <div class="border-t border-gray-100 px-4 py-2 text-xs text-gray-500">
                            ## and ### make sections · **bold** for button names · ![text](picture.png) · [text](handbook:staff/record-a-payment)
                        </div>
                        <x-form.input-error :messages="$errors->get('body')" class="px-4 pb-3" />
                    </div>

                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white shadow-sm">
                        <div class="flex items-center border-b border-gray-100 px-4 py-2.5">
                            <p class="flex-1 text-sm font-semibold text-gray-700">Preview</p>
                            <span x-show="previewing" class="text-xs text-gray-500">Updating…</span>
                            <span x-show="previewFailed" x-cloak class="text-xs text-red-600">Preview did not update</span>
                        </div>
                        <div class="handbook-prose max-h-[620px] overflow-y-auto px-5 py-4" x-html="previewHtml"></div>
                    </div>
                </div>
            </x-form.form>
        </div>
    </div>
</x-app-layout>
