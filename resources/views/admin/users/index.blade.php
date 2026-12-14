@extends('layouts.app')

@section('title', 'Pantau Pengguna · AeroNova')

@push('styles')
    <style>
        .admin-page{display:grid;gap:22px}.admin-intro h1{margin:0;font-size:25px;letter-spacing:-.04em}.admin-intro p{margin:7px 0 0;color:#94a3b8;font-size:11px}
        .stat-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}.stat-card{padding:18px;border:1px solid rgba(148,163,184,.13);border-radius:14px;background:rgba(17,24,39,.8)}.stat-card span{color:#94a3b8;font-size:10px}.stat-card strong{display:block;margin-top:8px;font-size:25px;letter-spacing:-.04em}
        .admin-panel{padding:20px;border:1px solid rgba(148,163,184,.13);border-radius:16px;background:rgba(17,24,39,.8)}.admin-table-wrap{overflow:auto}.admin-table{width:100%;border-collapse:collapse;text-align:left}.admin-table th,.admin-table td{padding:13px 11px;border-bottom:1px solid rgba(148,163,184,.1);font-size:10px;vertical-align:middle}.admin-table th{color:#8fa1b4;font-weight:600;white-space:nowrap}.admin-table td{color:#d8e2eb}.role-badge{display:inline-flex;padding:5px 8px;border:1px solid rgba(45,212,191,.22);border-radius:99px;background:rgba(45,212,191,.08);color:#89eee1;font-size:9px;font-weight:700}.role-badge.user{border-color:rgba(148,163,184,.18);background:rgba(148,163,184,.06);color:#bac6d3}.row-actions{display:flex;flex-wrap:wrap;gap:7px}.action-button{min-height:31px;padding:0 9px;border:1px solid rgba(45,212,191,.22);border-radius:8px;background:rgba(45,212,191,.08);color:#9af0e4;font:inherit;font-size:9px;font-weight:600;cursor:pointer}.action-button.danger{border-color:rgba(251,113,133,.25);background:rgba(251,113,133,.08);color:#fda4af}.status-message{padding:12px 14px;border:1px solid rgba(52,211,153,.2);border-radius:10px;background:rgba(52,211,153,.07);color:#a7f3d0;font-size:11px}.admin-pager nav{margin-top:5px}
        @media(max-width:700px){.stat-grid{grid-template-columns:1fr}.admin-panel{padding:13px}}
    </style>
@endpush

@section('content')
    <div class="admin-page">
        <header class="admin-intro">
            <h1>Pantau Pengguna</h1>
            <p>Statistik, aktivitas login terakhir, dan pengelolaan akses akun.</p>
        </header>

        @if (session('status'))
            <p class="status-message" role="status">{{ session('status') }}</p>
        @endif

        <section class="stat-grid" aria-label="Ringkasan pengguna">
            <article class="stat-card"><span>Total Pengguna Terdaftar</span><strong>{{ $totalUsers }}</strong></article>
            <article class="stat-card"><span>Jumlah Admin</span><strong>{{ $totalAdmins }}</strong></article>
            <article class="stat-card"><span>Pengguna Reguler</span><strong>{{ $totalRegularUsers }}</strong></article>
        </section>

        <section class="admin-panel">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Tanggal Bergabung</th><th>Terakhir Login</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td><span class="role-badge {{ $user->role === 'user' ? 'user' : '' }}">{{ strtoupper($user->role) }}</span></td>
                            <td>{{ $user->created_at?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $user->last_login_at?->format('d M Y, H:i') ?? 'Belum pernah login' }}</td>
                            <td>
                                @if (auth()->id() !== $user->id)
                                    <div class="row-actions">
                                        <form method="POST" action="{{ route('admin.users.role.update', $user) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="role" value="{{ $user->role === 'admin' ? 'user' : 'admin' }}">
                                            <button class="action-button" type="submit">Jadikan {{ $user->role === 'admin' ? 'User' : 'Admin' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus akun {{ $user->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="action-button danger" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                @else
                                    <span>Admin aktif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Belum ada pengguna terdaftar.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="admin-pager">{{ $users->links() }}</div>
        </section>
    </div>
@endsection
