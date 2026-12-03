@php
    $isApi = request()->routeIs('docs.api');
    $markdownRoute = $isApi ? 'docs.api.markdown' : 'docs.mcp.markdown';
@endphp

<style>
    .docs-tabs .nav-link {
        color: var(--apsm-muted, #6b7b8a);
        font-weight: 600;
        border-radius: .5rem;
        padding: .5rem 1rem;
    }

    .docs-tabs .nav-link:hover {
        background-color: #eef6fc;
        color: var(--apsm-primary-dark, #104f82);
    }

    .docs-tabs .nav-link.active,
    .docs-tabs .nav-link.active:hover {
        background-color: var(--apsm-primary, #1769aa);
        color: #fff;
    }

    .docs-hero {
        background: linear-gradient(135deg, var(--apsm-primary-dark, #104f82) 0%, var(--apsm-primary, #1769aa) 100%);
        color: #fff;
        border-radius: .75rem;
    }

    .docs-hero--mcp {
        background: linear-gradient(135deg, var(--apsm-info, #187b8f) 0%, var(--apsm-success, #21865b) 100%);
    }

    .docs-hero-sub {
        color: rgba(255, 255, 255, .82);
        font-size: .95rem;
    }

    /* concept.css memaksa heading jadi gelap; paksa putih di atas hero */
    .docs-hero h1,
    .docs-hero h2,
    .docs-hero h3,
    .docs-hero h4,
    .docs-hero .h4 {
        color: #fff !important;
    }

    .docs-hero .badge-light {
        background-color: #fff;
        color: var(--apsm-primary-dark, #104f82) !important;
        font-weight: 600;
    }

    .docs-hero-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        min-width: 48px;
        border-radius: .6rem;
        background-color: rgba(255, 255, 255, .18);
        font-size: 1.25rem;
    }

    .docs-step {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        margin-right: .5rem;
        border-radius: 50%;
        background-color: var(--apsm-primary, #1769aa);
        color: #fff;
        font-size: .8rem;
    }

    .docs-content {
        font-size: .95rem;
    }

    .docs-content .card-header h2 {
        display: flex;
        align-items: center;
    }

    /* Samakan palet badge dengan warna tema agar tidak bertabrakan */
    .docs-content .badge-primary {
        background-color: var(--apsm-primary, #1769aa);
    }

    .docs-content .badge-info {
        background-color: var(--apsm-info, #187b8f);
    }

    .docs-content .badge-success {
        background-color: var(--apsm-success, #21865b);
    }

    .docs-content .badge-warning {
        background-color: var(--apsm-warning, #b7791f);
        color: #fff;
    }

    .docs-content .badge-danger {
        background-color: var(--apsm-danger, #c2413b);
    }

    .docs-content .alert-info {
        background-color: #eef6fc;
        border-color: #cfe4f3;
        color: var(--apsm-primary-dark, #104f82);
    }

    .docs-content .alert-secondary {
        background-color: #f1f5f9;
        border-color: var(--apsm-border, #e5edf4);
        color: var(--apsm-text, #22313f);
    }

    .docs-content table {
        font-size: .9rem;
    }

    .docs-content table thead th {
        font-weight: 600;
        white-space: nowrap;
    }

    .docs-content table td code {
        white-space: nowrap;
    }

    .docs-content pre {
        position: relative;
        background-color: #0f172a !important;
        color: #e2e8f0 !important;
        border: 0 !important;
        border-radius: .5rem;
        padding: 1.1rem 1rem;
        font-size: .85rem;
        line-height: 1.5;
    }

    .docs-content pre code {
        color: inherit !important;
    }

    .docs-code-wrap {
        position: relative;
    }

    .docs-copy {
        position: absolute;
        top: .5rem;
        right: .5rem;
        opacity: .85;
    }

    .docs-meta {
        display: flex;
        flex-direction: column;
        padding: .75rem 1rem;
        border: 1px solid var(--apsm-border, #e5edf4);
        border-radius: .5rem;
        background-color: #f8fafc;
    }

    .docs-meta-label {
        text-transform: uppercase;
        letter-spacing: .5px;
        font-size: .72rem;
        font-weight: 700;
        color: var(--apsm-muted, #6b7b8a);
        margin-bottom: .25rem;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom">
    <ul class="nav docs-tabs mb-2 mb-sm-0">
        <li class="nav-item">
            <a class="nav-link {{ $isApi ? 'active' : '' }}"
                href="{{ route('docs.api') }}">
                <i class="fa fa-book mr-1"></i>Dokumentasi API
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ ! $isApi ? 'active' : '' }}"
                href="{{ route('docs.mcp') }}">
                <i class="fa fa-plug mr-1"></i>Dokumentasi MCP
            </a>
        </li>
    </ul>
    <a href="{{ route($markdownRoute) }}" target="_blank" rel="noopener"
        class="btn btn-sm btn-outline-secondary" title="Buka versi Markdown untuk AI">
        <i class="fa fa-file-code mr-1"></i>Markdown untuk AI
    </a>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.docs-content pre').forEach(function (pre) {
            var wrapper = document.createElement('div');
            wrapper.className = 'docs-code-wrap';
            pre.parentNode.insertBefore(wrapper, pre);
            wrapper.appendChild(pre);

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-light border docs-copy';
            button.innerHTML = '<i class="fa fa-copy mr-1"></i>Salin';
            wrapper.appendChild(button);

            button.addEventListener('click', function () {
                var text = pre.innerText;
                var done = function () {
                    button.innerHTML = '<i class="fa fa-check mr-1"></i>Tersalin';
                    setTimeout(function () {
                        button.innerHTML = '<i class="fa fa-copy mr-1"></i>Salin';
                    }, 1500);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done);
                } else {
                    var textarea = document.createElement('textarea');
                    textarea.value = text;
                    document.body.appendChild(textarea);
                    textarea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textarea);
                    done();
                }
            });
        });
    });
</script>
