@props(['id', 'value' => ''])
{{-- فورم البحث (GET) — مشترك بين نافذة الهيدر وصفحة /search. بيشتغل من غير JS. --}}
<form action="{{ route('search') }}" method="GET" role="search" {{ $attributes }}>
    <label for="{{ $id }}" class="sr-only">{{ site('search_label') }}</label>
    <div class="flex items-center gap-2 rounded-2xl border-2 border-line bg-white p-1.5 transition-colors focus-within:border-brand">
        <input type="search" id="{{ $id }}" name="q" value="{{ $value }}" maxlength="100" required
               autocomplete="off" enterkeyhint="search" placeholder="{{ site('search_placeholder') }}…"
               class="search-input min-w-0 flex-1 bg-transparent px-3 py-2.5 text-base text-ink placeholder:text-muted">
        <button type="submit"
                class="shrink-0 rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white transition-colors hover:bg-brand-600">{{ site('search_label') }}</button>
    </div>
</form>
