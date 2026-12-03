@php
    $statusStyles = [
        'aktif' => ['badge' => 'badge-success', 'label' => 'Aktif', 'icon' => 'fa-check-circle'],
        'kedaluwarsa' => ['badge' => 'badge-danger', 'label' => 'Kedaluwarsa', 'icon' => 'fa-exclamation-circle'],
        'dicabut' => ['badge' => 'badge-secondary', 'label' => 'Dicabut', 'icon' => 'fa-ban'],
    ];
    $style = $statusStyles[$token['status']] ?? $statusStyles['dicabut'];
@endphp

<tr>
    <td class="py-3 px-4 align-middle">
        <div class="d-flex align-items-center">
            <div class="mr-2 text-muted">
                <i class="fa fa-shield-alt text-primary"></i>
            </div>
            <div>
                <strong class="text-dark d-block" style="font-size: 0.95rem;">{{ $token['name'] }}</strong>
                @if ($token['id'] !== null)
                    <small class="text-muted text-monospace">ID: #{{ $token['id'] }}</small>
                @endif
            </div>
        </div>
    </td>
    <td class="py-3 px-3 align-middle">
        @forelse ($token['abilities'] as $ability)
            <span class="badge badge-info px-2 py-1">
                {{ $ability }}
            </span>
        @empty
            <span class="text-muted small">-</span>
        @endforelse
    </td>
    <td class="py-3 px-3 align-middle text-secondary small">
        <i class="fa fa-calendar-alt text-muted mr-1"></i>
        {{ $token['created_at']?->translatedFormat('d M Y H:i') ?? '-' }}
    </td>
    <td class="py-3 px-3 align-middle small">
        @if ($token['last_used_at'])
            <span class="text-dark">
                <i class="fa fa-clock text-info mr-1"></i>
                {{ $token['last_used_at']->translatedFormat('d M Y H:i') }}
            </span>
        @else
            <span class="badge badge-light text-muted border px-2 py-1">Belum pernah</span>
        @endif
    </td>
    <td class="py-3 px-3 align-middle small">
        <span class="badge {{ $style['badge'] }} px-2 py-1">
            <i class="fa {{ $style['icon'] }} mr-1"></i>{{ $style['label'] }}
        </span>
        @if ($token['status'] === 'aktif' && $token['expires_at'])
            <span class="d-block text-muted small mt-1">
                <i class="fa fa-hourglass-half text-warning mr-1"></i>
                {{ $token['expires_at']->translatedFormat('d M Y H:i') }}
            </span>
        @elseif ($token['status'] === 'aktif')
            <span class="d-block text-muted small mt-1">Tidak dibatasi</span>
        @elseif ($token['status'] === 'kedaluwarsa' && $token['expires_at'])
            <span class="d-block text-muted small mt-1">
                {{ $token['expires_at']->translatedFormat('d M Y H:i') }}
            </span>
        @elseif ($token['status'] === 'dicabut' && $token['revoked_at'])
            <span class="d-block text-muted small mt-1">
                {{ $token['revoked_at']->translatedFormat('d M Y H:i') }}
            </span>
        @endif
    </td>
    <td class="py-3 px-4 align-middle text-right">
        @if ($token['id'] !== null)
            <form action="{{ route('api-tokens.destroy', $token['id']) }}"
                method="POST" class="d-inline revoke-api-token-form"
                data-token-name="{{ $token['name'] }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger shadow-none"
                    title="Cabut token ini">
                    <i class="fa fa-trash-alt mr-1"></i> Cabut
                </button>
            </form>
        @else
            <span class="text-muted small">—</span>
        @endif
    </td>
</tr>
