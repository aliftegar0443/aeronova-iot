@extends('layouts.app')

@section('title', 'Kelola Berita & Event · AeroNova')

@push('styles')
    <style>
        .admin-page{display:grid;gap:22px}.admin-intro h1{margin:0;font-size:25px;letter-spacing:-.04em}.admin-intro p{margin:7px 0 0;color:#94a3b8;font-size:11px}
        .admin-panel{padding:22px;border:1px solid rgba(148,163,184,.13);border-radius:16px;background:rgba(17,24,39,.8)}.admin-panel h2{margin:0 0 17px;font-size:15px}
        .admin-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.admin-field{display:grid;gap:7px}.admin-field.full{grid-column:1/-1}.admin-field label{color:#b9c6d4;font-size:10px;font-weight:600}.admin-field input,.admin-field select,.admin-field textarea{width:100%;padding:11px 12px;border:1px solid #29384b;border-radius:9px;outline:none;background:#0b1120;color:#f8fafc;font:inherit;font-size:11px}.admin-field textarea{min-height:145px;resize:vertical}.admin-field input:focus,.admin-field select:focus,.admin-field textarea:focus{border-color:#2dd4bf}.field-error{color:#fda4af;font-size:10px}.admin-submit,.danger-button{min-height:36px;padding:0 13px;border:0;border-radius:9px;background:#2dd4bf;color:#07141b;font:inherit;font-size:10px;font-weight:700;cursor:pointer}.danger-button{border:1px solid rgba(251,113,133,.25);background:rgba(251,113,133,.08);color:#fda4af}.status-message{padding:12px 14px;border:1px solid rgba(52,211,153,.2);border-radius:10px;background:rgba(52,211,153,.07);color:#a7f3d0;font-size:11px}
        .admin-table-wrap{overflow:auto}.admin-table{width:100%;border-collapse:collapse;text-align:left}.admin-table th,.admin-table td{padding:12px;border-bottom:1px solid rgba(148,163,184,.1);font-size:10px;vertical-align:middle}.admin-table th{color:#8fa1b4;font-weight:600;white-space:nowrap}.admin-table td{color:#d8e2eb}.admin-preview{width:72px;height:48px;border-radius:7px;object-fit:cover;background:#142332}.image-preview{display:none;max-width:100%;max-height:220px;border:1px solid rgba(148,163,184,.16);border-radius:10px;object-fit:contain}.image-preview.is-visible{display:block}.hidden{display:none!important}.table-empty{padding:24px!important;color:#94a3b8!important;text-align:center}.admin-pager nav{margin-top:5px}
        @media(max-width:650px){.admin-form{grid-template-columns:1fr}.admin-field.full{grid-column:auto}.admin-panel{padding:16px}}
    </style>
@endpush

@section('content')
    <div class="admin-page">
        <header class="admin-intro">
            <h1>Kelola Berita &amp; Event</h1>
            <p>Publikasikan informasi terbaru untuk pengunjung dan pengguna AeroNova.</p>
        </header>

        @if (session('status'))
            <p class="status-message" role="status">{{ session('status') }}</p>
        @endif

        <section class="admin-panel">
            <h2>Publikasikan konten baru</h2>
            <form class="admin-form" method="POST" action="{{ route('admin.news.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="admin-field">
                    <label for="title">Judul</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" maxlength="255" required>
                    @error('title') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label for="category">Kategori</label>
                    <select id="category" name="category" required>
                        <option value="">Pilih kategori</option>
                        <option value="Berita" @selected(old('category') === 'Berita')>Berita</option>
                        <option value="Event" @selected(old('category') === 'Event')>Event</option>
                    </select>
                    @error('category') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label for="event_date">Tanggal Event (opsional)</label>
                    <input id="event_date" name="event_date" type="date" value="{{ old('event_date') }}">
                    @error('event_date') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label for="imageInput">Gambar Sampul (JPG, PNG, WEBP · Maks. 5 MB)</label>
                    <input id="imageInput" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    <input id="imageBase64" type="hidden" name="image_base64">
                    <img id="imagePreview" class="hidden image-preview" alt="Pratinjau gambar sampul">
                    @error('image_base64') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field full">
                    <label for="content">Isi Konten</label>
                    <textarea id="content" name="content" required>{{ old('content') }}</textarea>
                    @error('content') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field full">
                    <button class="admin-submit" type="submit">Publikasikan</button>
                </div>
            </form>
        </section>

        <section class="admin-panel">
            <h2>Konten yang dipublikasikan</h2>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Gambar</th><th>Judul</th><th>Kategori</th><th>Penulis</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($newsEvents as $newsEvent)
                        <tr>
                            <td>
                                @if ($newsEvent->image_path)
                                    <img class="admin-preview" src="{{ str_starts_with($newsEvent->image_path, 'uploads/') ? asset($newsEvent->image_path) : asset('storage/'.$newsEvent->image_path) }}" alt="{{ $newsEvent->title }}">
                                @else
                                    <span>—</span>
                                @endif
                            </td>
                            <td><a href="{{ route('news.show', $newsEvent) }}">{{ $newsEvent->title }}</a></td>
                            <td>{{ $newsEvent->category }}</td>
                            <td>{{ $newsEvent->author->name }}</td>
                            <td>{{ ($newsEvent->event_date ?? $newsEvent->created_at)->format('d M Y') }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.news.destroy', $newsEvent) }}" onsubmit="return confirm('Hapus konten ini beserta gambarnya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="danger-button" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="6">Belum ada konten berita atau event.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="admin-pager">{{ $newsEvents->links() }}</div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const imageInput = document.getElementById('imageInput');
            const imageBase64 = document.getElementById('imageBase64');
            const imagePreview = document.getElementById('imagePreview');
            const submitButton = document.querySelector('.admin-submit');

            if (!imageInput || !imageBase64 || !imagePreview) {
                return;
            }

            const clearPreview = () => {
                imageBase64.value = '';
                imagePreview.removeAttribute('src');
                imagePreview.classList.add('hidden');
                imagePreview.classList.remove('is-visible');
            };

            imageInput.addEventListener('change', () => {
                clearPreview();

                const file = imageInput.files?.[0];
                if (!file) {
                    if (submitButton) {
                        submitButton.disabled = false;
                    }

                    return;
                }

                if (file.size > 5 * 1024 * 1024) {
                    alert('Ukuran gambar maksimal 5 MB');
                    imageInput.value = '';

                    if (submitButton) {
                        submitButton.disabled = false;
                    }

                    return;
                }

                if (submitButton) {
                    submitButton.disabled = true;
                }

                const reader = new FileReader();
                reader.onload = () => {
                    if (typeof reader.result !== 'string') {
                        clearPreview();
                        imageInput.value = '';
                        alert('Gambar gagal dibaca. Silakan pilih ulang file gambar.');

                        if (submitButton) {
                            submitButton.disabled = false;
                        }

                        return;
                    }

                    imageBase64.value = reader.result;
                    imagePreview.src = reader.result;
                    imagePreview.classList.remove('hidden');
                    imagePreview.classList.add('is-visible');

                    if (submitButton) {
                        submitButton.disabled = false;
                    }
                };
                reader.onerror = () => {
                    clearPreview();
                    imageInput.value = '';
                    alert('Gambar gagal dibaca. Silakan pilih ulang file gambar.');

                    if (submitButton) {
                        submitButton.disabled = false;
                    }
                };
                reader.readAsDataURL(file);
            });
        })();
    </script>
@endpush
