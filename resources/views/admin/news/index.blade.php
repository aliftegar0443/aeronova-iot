@extends('layouts.app')

@section('title', 'Kelola Berita & Event · AeroNova')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/quill@2/dist/quill.snow.css" rel="stylesheet">
    <style>
        .admin-page{display:grid;gap:22px}.admin-intro h1{margin:0;font-size:25px;letter-spacing:-.04em}.admin-intro p{margin:7px 0 0;color:#94a3b8;font-size:11px}
        .admin-panel{padding:22px;border:1px solid rgba(148,163,184,.13);border-radius:16px;background:rgba(17,24,39,.8)}.admin-panel h2{margin:0 0 17px;font-size:15px}
        .admin-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.admin-field{display:grid;gap:7px}.admin-field.full{grid-column:1/-1}.admin-field label{color:#b9c6d4;font-size:10px;font-weight:600}.admin-field input,.admin-field select{width:100%;padding:11px 12px;border:1px solid #29384b;border-radius:9px;outline:none;background:#0b1120;color:#f8fafc;font:inherit;font-size:11px}.admin-field input:focus,.admin-field select:focus{border-color:#2dd4bf}.field-error{color:#fda4af;font-size:10px}.admin-submit,.danger-button,.edit-button{display:inline-flex;min-height:36px;align-items:center;justify-content:center;padding:0 13px;border:0;border-radius:9px;background:#2dd4bf;color:#07141b;font:inherit;font-size:10px;font-weight:700;cursor:pointer;text-decoration:none}.admin-submit:disabled{opacity:.55;cursor:not-allowed}.danger-button{border:1px solid rgba(251,113,133,.25);background:rgba(251,113,133,.08);color:#fda4af}.edit-button{min-height:32px;border:1px solid rgba(45,212,191,.25);background:rgba(45,212,191,.08);color:#89eee1}.status-message{padding:12px 14px;border:1px solid rgba(52,211,153,.2);border-radius:10px;background:rgba(52,211,153,.07);color:#a7f3d0;font-size:11px}
        .admin-table-wrap{overflow:auto}.admin-table{width:100%;border-collapse:collapse;text-align:left}.admin-table th,.admin-table td{padding:12px;border-bottom:1px solid rgba(148,163,184,.1);font-size:10px;vertical-align:middle}.admin-table th{color:#8fa1b4;font-weight:600;white-space:nowrap}.admin-table td{color:#d8e2eb}.admin-preview{width:72px;height:48px;border-radius:7px;object-fit:cover;background:#142332}.image-preview{display:none;max-width:100%;max-height:220px;border:1px solid rgba(148,163,184,.16);border-radius:10px;object-fit:contain}.image-preview.is-visible{display:block}.hidden{display:none!important}.table-empty{padding:24px!important;color:#94a3b8!important;text-align:center}.admin-pager nav{margin-top:5px}.admin-actions{display:flex;align-items:center;gap:7px}.admin-actions form{margin:0}.current-image-note{color:#94a3b8;font-size:10px}
        #contentEditor{min-height:220px;border:1px solid #29384b;border-top:0;border-radius:0 0 9px 9px;background:#0f172a;color:#f8fafc;font-size:12px}.ql-toolbar.ql-snow{border:1px solid #29384b;border-radius:9px 9px 0 0;background:#1e293b}.ql-container.ql-snow{font-family:inherit}.ql-snow .ql-stroke{stroke:#cbd5e1}.ql-snow .ql-fill,.ql-snow .ql-stroke.ql-fill{fill:#cbd5e1}.ql-snow .ql-picker{color:#cbd5e1}.ql-snow .ql-picker-options{border-color:#334155!important;background:#1e293b!important}.ql-snow .ql-picker-item{color:#e2e8f0}.ql-snow .ql-picker-label:hover,.ql-snow .ql-picker-item:hover,.ql-snow button:hover .ql-stroke,.ql-snow button.ql-active .ql-stroke{color:#5eead4;stroke:#5eead4}.ql-snow button:hover .ql-fill,.ql-snow button.ql-active .ql-fill{fill:#5eead4}.ql-editor.ql-blank::before{color:#64748b;font-style:normal}.ql-editor blockquote{border-color:#2dd4bf}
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
            <h2>{{ $editingNewsEvent ? 'Edit berita atau event' : 'Publikasikan konten baru' }}</h2>
            <form id="newsForm" class="admin-form" method="POST" action="{{ $editingNewsEvent ? route('admin.news.update', $editingNewsEvent) : route('admin.news.store') }}" enctype="multipart/form-data">
                @csrf
                @if ($editingNewsEvent)
                    @method('PUT')
                @endif
                <div class="admin-field">
                    <label for="title">Judul</label>
                    <input id="title" name="title" type="text" value="{{ old('title', $editingNewsEvent?->title) }}" maxlength="255" required>
                    @error('title') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label for="category">Kategori</label>
                    <select id="category" name="category" required>
                        <option value="">Pilih kategori</option>
                        <option value="Berita" @selected(old('category', $editingNewsEvent?->category) === 'Berita')>Berita</option>
                        <option value="Event" @selected(old('category', $editingNewsEvent?->category) === 'Event')>Event</option>
                    </select>
                    @error('category') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label for="event_date">Tanggal Event (opsional)</label>
                    <input id="event_date" name="event_date" type="date" value="{{ old('event_date', $editingNewsEvent?->event_date?->format('Y-m-d')) }}">
                    @error('event_date') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label for="imageInput">Gambar Sampul (JPG, PNG, WEBP · Maks. 5 MB)</label>
                    <input id="imageInput" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    <input id="imageBase64" type="hidden" name="image_base64">
                    @if ($editingNewsEvent?->image_path)
                        <p class="current-image-note">Gambar saat ini dipertahankan jika Anda tidak memilih gambar baru.</p>
                        <img id="imagePreview" class="image-preview is-visible" src="{{ str_starts_with($editingNewsEvent->image_path, 'uploads/') ? asset($editingNewsEvent->image_path) : asset('storage/'.$editingNewsEvent->image_path) }}" alt="Gambar sampul saat ini">
                    @else
                        <img id="imagePreview" class="hidden image-preview" alt="Pratinjau gambar sampul">
                    @endif
                    @error('image_base64') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field full">
                    <label for="contentEditor">Isi Konten</label>
                    <div id="contentToolbar" aria-label="Pemformatan isi konten">
                        <select class="ql-header" aria-label="Heading">
                            <option value="1">H1</option>
                            <option value="2">H2</option>
                            <option value="3">H3</option>
                            <option selected>Normal</option>
                        </select>
                        <button class="ql-bold" type="button" aria-label="Bold"></button>
                        <button class="ql-italic" type="button" aria-label="Italic"></button>
                        <button class="ql-underline" type="button" aria-label="Underline"></button>
                        <button class="ql-strike" type="button" aria-label="Strike"></button>
                        <button class="ql-list" value="bullet" type="button" aria-label="Bullet list"></button>
                        <button class="ql-list" value="ordered" type="button" aria-label="Numbered list"></button>
                        <button class="ql-blockquote" type="button" aria-label="Blockquote"></button>
                        <select class="ql-align" aria-label="Text align">
                            <option selected></option>
                            <option value="center"></option>
                            <option value="right"></option>
                            <option value="justify"></option>
                        </select>
                        <button class="ql-link" type="button" aria-label="Insert link"></button>
                        <button class="ql-clean" type="button" aria-label="Clean formatting"></button>
                    </div>
                    <div id="contentEditor" data-initial-content="{{ $editorContent }}" aria-label="Isi berita atau event"></div>
                    <input id="content" type="hidden" name="content">
                    <p id="editorError" class="field-error" role="alert"></p>
                    @error('content') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field full">
                    <button class="admin-submit" type="submit">{{ $editingNewsEvent ? 'Simpan Perubahan' : 'Publikasikan' }}</button>
                    @if ($editingNewsEvent)
                        <a class="edit-button" href="{{ route('admin.news.index') }}">Batal</a>
                    @endif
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
                                <div class="admin-actions">
                                    <a class="edit-button" href="{{ route('admin.news.edit', $newsEvent) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.news.destroy', $newsEvent) }}" onsubmit="return confirm('Hapus konten ini beserta gambarnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="danger-button" type="submit">Hapus</button>
                                    </form>
                                </div>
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
    <script src="https://cdn.jsdelivr.net/npm/quill@2/dist/quill.js"></script>
    <script>
        (() => {
            const form = document.getElementById('newsForm');
            const editorElement = document.getElementById('contentEditor');
            const contentInput = document.getElementById('content');
            const editorError = document.getElementById('editorError');
            const submitButton = document.querySelector('.admin-submit');
            const imageInput = document.getElementById('imageInput');
            const imageBase64 = document.getElementById('imageBase64');
            const imagePreview = document.getElementById('imagePreview');

            if (!form || !editorElement || !contentInput || !editorError) {
                return;
            }

            if (typeof Quill === 'undefined') {
                editorError.textContent = 'Editor gagal dimuat. Muat ulang halaman atau periksa koneksi internet.';
                if (submitButton) {
                    submitButton.disabled = true;
                }

                return;
            }

            const quill = new Quill(editorElement, {
                theme: 'snow',
                modules: {
                    toolbar: '#contentToolbar',
                },
                placeholder: 'Tulis berita atau informasi event di sini...',
            });
            const initialContent = editorElement.dataset.initialContent || '';
            if (initialContent !== '') {
                quill.clipboard.dangerouslyPasteHTML(initialContent);
            }

            form.addEventListener('submit', (event) => {
                const plainText = quill.getText().replace(/\u00a0/g, ' ').trim();
                if (plainText === '') {
                    event.preventDefault();
                    editorError.textContent = 'Isi konten wajib diisi.';
                    quill.focus();

                    return;
                }

                editorError.textContent = '';
                contentInput.value = quill.root.innerHTML;
            });

            if (!imageInput || !imageBase64 || !imagePreview) {
                return;
            }

            const originalImageSource = imagePreview.getAttribute('src');
            const clearPreview = () => {
                imageBase64.value = '';
                if (originalImageSource) {
                    imagePreview.src = originalImageSource;
                    imagePreview.classList.remove('hidden');
                    imagePreview.classList.add('is-visible');

                    return;
                }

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
                    if (submitButton) submitButton.disabled = false;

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
                        if (submitButton) submitButton.disabled = false;

                        return;
                    }

                    imageBase64.value = reader.result;
                    imagePreview.src = reader.result;
                    imagePreview.classList.remove('hidden');
                    imagePreview.classList.add('is-visible');

                    if (submitButton) submitButton.disabled = false;
                };
                reader.onerror = () => {
                    clearPreview();
                    imageInput.value = '';
                    alert('Gambar gagal dibaca. Silakan pilih ulang file gambar.');
                    if (submitButton) submitButton.disabled = false;
                };
                reader.readAsDataURL(file);
            });
        })();
    </script>
@endpush
