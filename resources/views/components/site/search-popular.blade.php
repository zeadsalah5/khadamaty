@props(['items' => []])
{{-- كلمات بحث مقترحة من الإعدادات. --}}
<p class="mb-2.5 text-sm font-semibold text-muted">{{ site('search_popular_title') }}</p>
<ul class="flex flex-wrap gap-2">
    @foreach ($items as $term)
        <li><a href="{{ route('search', ['q' => $term]) }}" rel="nofollow"
               class="inline-block rounded-full border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors hover:border-brand hover:text-brand">{{ $term }}</a></li>
    @endforeach
</ul>
