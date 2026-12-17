<div class="news-grid">
    @forelse ($newsEvents as $newsEvent)
        <a class="news-card" href="{{ route('news.show', $newsEvent) }}">
            @if ($newsEvent->image_path)
                <img class="news-card-image" src="{{ str_starts_with($newsEvent->image_path, 'uploads/') ? asset($newsEvent->image_path) : asset('storage/'.$newsEvent->image_path) }}" alt="{{ $newsEvent->title }}">
            @else
                <div class="news-card-image news-card-placeholder" aria-hidden="true">
                    <x-aeronova-logo />
                </div>
            @endif
            <div class="news-card-body">
                <div class="news-card-meta">
                    <span class="news-badge">{{ $newsEvent->category }}</span>
                    <time datetime="{{ ($newsEvent->event_date ?? $newsEvent->created_at)->format('Y-m-d') }}">
                        {{ ($newsEvent->event_date ?? $newsEvent->created_at)->format('d M Y') }}
                    </time>
                </div>
                <h3>{{ $newsEvent->title }}</h3>
                <p>{{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags($newsEvent->content), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 130) }}</p>
                <span class="news-card-link">Baca selengkapnya <span aria-hidden="true">↗</span></span>
            </div>
        </a>
    @empty
        <p class="news-empty">Belum ada berita atau event yang dipublikasikan.</p>
    @endforelse
</div>
