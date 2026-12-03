@php
    $activeYear = $activeYear ?? app(\App\Services\ActiveYear::class)->current();
    $startYear = (int) config('app.start_year', 2025);
    $currentYear = \Carbon\Carbon::now()->year;
    $years = array_reverse(range($startYear, $currentYear));
    $redirectTo = request()->getPathInfo();

    if ($queryString = request()->getQueryString()) {
        $redirectTo .= '?'.$queryString;
    }
@endphp

<div class="modal fade" id="yearSwitchModal" tabindex="-1" role="dialog"
    aria-labelledby="yearSwitchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered year-switch-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="pr-4">
                    <h4 class="modal-title" id="yearSwitchModalLabel">
                        <i class="fa fa-calendar mr-2"></i>Pindah Tahun
                    </h4>
                    <p class="text-muted mb-0 small">
                        Tahun aktif saat ini: <strong>{{ $activeYear }}</strong>. Klik tahun tujuan untuk berpindah.
                    </p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="year-switch-grid">
                    @foreach ($years as $year)
                        <form action="{{ route('pindah-tahun', $year) }}" method="POST" class="year-switch-form">
                            @csrf
                            <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
                            <button type="submit"
                                class="btn btn-block {{ (int) $year === (int) $activeYear ? 'btn-primary' : 'btn-outline-primary' }}"
                                @if ((int) $year === (int) $activeYear) aria-current="true" @endif>
                                <span class="d-block font-weight-bold">{{ $year }}</span>
                                <span class="d-block small">
                                    {{ (int) $year === (int) $activeYear ? 'Sedang aktif' : 'Pilih tahun' }}
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .year-switch-dialog {
        max-width: 480px;
    }

    .year-switch-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: .5rem;
    }

    .year-switch-form {
        margin: 0;
    }

    .year-switch-grid .btn {
        width: 100%;
        padding: .65rem .5rem;
        line-height: 1.2;
    }

    .year-switch-grid .font-weight-bold {
        font-size: 1.05rem;
    }

    .year-switch-grid .btn .small {
        font-size: .72rem;
        opacity: .85;
    }

    @media (min-width: 576px) {
        .year-switch-dialog {
            max-width: 560px;
        }
    }

    @media (max-width: 359.98px) {
        .year-switch-grid {
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        }
    }
</style>
