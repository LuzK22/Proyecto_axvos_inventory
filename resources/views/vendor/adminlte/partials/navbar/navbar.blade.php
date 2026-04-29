@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')

<nav class="main-header navbar
    {{ config('adminlte.classes_topnav_nav', 'navbar-expand') }}
    {{ config('adminlte.classes_topnav', 'navbar-white navbar-light') }}">

    {{-- Navbar left links --}}
    <ul class="navbar-nav">
        {{-- Left sidebar toggler link --}}
        @include('adminlte::partials.navbar.menu-item-left-sidebar-toggler')

        {{-- Configured left links --}}
        @each('adminlte::partials.navbar.menu-item', $adminlte->menu('navbar-left'), 'item')

        <li class="nav-item d-none d-md-flex align-items-center">
            <div class="axvos-global-search" data-global-search data-endpoint="{{ route('search.global') }}">
                <div class="axvos-global-search__box">
                    <i class="fas fa-search axvos-global-search__icon"></i>
                    <input
                        type="search"
                        class="form-control axvos-global-search__input"
                        placeholder="Buscar activos, usuarios, actas..."
                        autocomplete="off"
                        spellcheck="false"
                        aria-label="Búsqueda global">
                    <button type="button" class="axvos-global-search__clear" data-search-clear aria-label="Limpiar búsqueda">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="axvos-global-search__dropdown" data-search-dropdown hidden>
                    <div class="axvos-global-search__state" data-search-state>Escribe para buscar en todo el sistema.</div>
                    <div data-search-results></div>
                </div>
            </div>
        </li>

        {{-- Custom left links --}}
        @yield('content_top_nav_left')
    </ul>

    {{-- Navbar right links --}}
    <ul class="navbar-nav ml-auto">
        {{-- Custom right links --}}
        @yield('content_top_nav_right')

        {{-- Configured right links --}}
        @each('adminlte::partials.navbar.menu-item', $adminlte->menu('navbar-right'), 'item')

        {{-- Brand mark: [AX hex] AXVOS Inventory + 3×3 dots (decorative only) --}}
        <li class="nav-item d-none d-md-flex align-items-center pr-3" style="border-right:1px solid rgba(0,0,0,0.08);margin-right:4px;">
            <img src="{{ asset('img/axvos-hex.svg') }}" alt="AX" style="width:28px;height:28px;margin-right:6px;flex-shrink:0;">
            <span style="margin-right:7px;font-size:0.8rem;font-weight:700;letter-spacing:0.5px;color:#0d1b2a;opacity:0.7;white-space:nowrap;">
                <span style="color:#00b4d8;">AX</span>VOS
                <span style="font-weight:400;color:#00C6FF;opacity:1;">Inventory</span>
            </span>
            <svg width="14" height="14" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" style="display:block;flex-shrink:0;">
                <circle cx="2.5"  cy="2.5"  r="2"   fill="#0d1b2a" opacity="0.35"/>
                <circle cx="9"    cy="2.5"  r="2"   fill="#0d1b2a" opacity="0.35"/>
                <circle cx="15.5" cy="2.5"  r="2"   fill="#0d1b2a" opacity="0.35"/>
                <circle cx="2.5"  cy="9"    r="2"   fill="#0d1b2a" opacity="0.35"/>
                <circle cx="9"    cy="9"    r="2.5" fill="#00b4d8"/>
                <circle cx="15.5" cy="9"    r="2"   fill="#0d1b2a" opacity="0.35"/>
                <circle cx="2.5"  cy="15.5" r="2"   fill="#0d1b2a" opacity="0.35"/>
                <circle cx="9"    cy="15.5" r="2"   fill="#0d1b2a" opacity="0.35"/>
                <circle cx="15.5" cy="15.5" r="2"   fill="#0d1b2a" opacity="0.35"/>
            </svg>
        </li>

        @include('adminlte::partials.navbar.notifications')

        {{-- User menu link --}}
        @if(Auth::user())
            @if(config('adminlte.usermenu_enabled'))
                @include('adminlte::partials.navbar.menu-item-dropdown-user-menu')
            @else
                @include('adminlte::partials.navbar.menu-item-logout-link')
            @endif
        @endif

        {{-- Right sidebar toggler link --}}
        @if($layoutHelper->isRightSidebarEnabled())
            @include('adminlte::partials.navbar.menu-item-right-sidebar-toggler')
        @endif
    </ul>

</nav>

@once
    <style>
        .axvos-global-search {
            position: relative;
            width: min(420px, 42vw);
            margin-left: 1rem;
        }

        .axvos-global-search__box {
            position: relative;
        }

        .axvos-global-search__icon {
            position: absolute;
            top: 50%;
            left: 14px;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: .85rem;
            pointer-events: none;
        }

        .axvos-global-search__input {
            height: 38px;
            border-radius: 999px;
            padding-left: 2.2rem;
            padding-right: 2.2rem;
            border: 1px solid rgba(13, 27, 42, 0.12);
            box-shadow: none;
            font-size: .92rem;
        }

        .axvos-global-search__input:focus {
            border-color: #00b4d8;
            box-shadow: 0 0 0 .2rem rgba(0, 180, 216, 0.12);
        }

        .axvos-global-search__clear {
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #6c757d;
            padding: 0;
            width: 24px;
            height: 24px;
            display: none;
        }

        .axvos-global-search.has-value .axvos-global-search__clear {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .axvos-global-search__dropdown {
            position: absolute;
            top: calc(100% + 10px);
            left: 0;
            width: 100%;
            max-height: 70vh;
            overflow-y: auto;
            background: #fff;
            border: 1px solid rgba(13, 27, 42, 0.08);
            border-radius: 16px;
            box-shadow: 0 18px 48px rgba(15, 23, 42, 0.18);
            z-index: 1060;
            padding: .5rem 0;
        }

        .axvos-global-search__state {
            padding: .8rem 1rem;
            color: #6c757d;
            font-size: .88rem;
        }

        .axvos-global-search__group + .axvos-global-search__group {
            border-top: 1px solid rgba(13, 27, 42, 0.06);
            margin-top: .35rem;
            padding-top: .35rem;
        }

        .axvos-global-search__group-title {
            padding: .45rem 1rem;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #6c757d;
        }

        .axvos-global-search__item {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            padding: .7rem 1rem;
            color: #1f2937;
            text-decoration: none;
        }

        .axvos-global-search__item:hover {
            background: rgba(0, 180, 216, 0.08);
            color: #0d1b2a;
            text-decoration: none;
        }

        .axvos-global-search__item-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 180, 216, 0.12);
            color: #0096c7;
            flex-shrink: 0;
        }

        .axvos-global-search__item-title {
            font-size: .9rem;
            font-weight: 600;
            line-height: 1.2;
        }

        .axvos-global-search__item-subtitle {
            font-size: .8rem;
            color: #6c757d;
            line-height: 1.35;
            margin-top: .15rem;
            word-break: break-word;
        }

        @media (max-width: 991.98px) {
            .axvos-global-search {
                display: none;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const root = document.querySelector('[data-global-search]');

            if (!root) {
                return;
            }

            const endpoint = root.dataset.endpoint;
            const input = root.querySelector('.axvos-global-search__input');
            const dropdown = root.querySelector('[data-search-dropdown]');
            const resultsContainer = root.querySelector('[data-search-results]');
            const state = root.querySelector('[data-search-state]');
            const clearButton = root.querySelector('[data-search-clear]');
            let debounceTimer = null;
            let abortController = null;

            const groupLabels = {
                assets: 'Activos',
                collaborators: 'Colaboradores',
                loans: 'Préstamos',
                assignments: 'Asignaciones',
                actas: 'Actas',
                users: 'Usuarios',
                areas: 'Áreas',
                providers: 'Proveedores',
                branches: 'Sucursales',
                statuses: 'Estados',
                asset_types: 'Tipos de activo',
            };

            const escapeHtml = (value) => {
                const div = document.createElement('div');
                div.textContent = value ?? '';
                return div.innerHTML;
            };

            const openDropdown = () => {
                dropdown.hidden = false;
            };

            const closeDropdown = () => {
                dropdown.hidden = true;
            };

            const setState = (message, showResults = false) => {
                state.textContent = message;
                state.hidden = showResults;

                if (!showResults) {
                    resultsContainer.innerHTML = '';
                }
            };

            const renderResults = (groups) => {
                const entries = Object.entries(groups).filter(([, items]) => Array.isArray(items) && items.length);

                if (!entries.length) {
                    setState('Sin resultados para esta búsqueda.');
                    openDropdown();
                    return;
                }

                state.hidden = true;
                resultsContainer.innerHTML = entries.map(([group, items]) => `
                    <div class="axvos-global-search__group">
                        <div class="axvos-global-search__group-title">${escapeHtml(groupLabels[group] || group)}</div>
                        ${items.map((item) => `
                            <a href="${escapeHtml(item.url)}" class="axvos-global-search__item">
                                <span class="axvos-global-search__item-icon"><i class="${escapeHtml(item.icon)}"></i></span>
                                <span class="axvos-global-search__item-content">
                                    <span class="axvos-global-search__item-title d-block">${escapeHtml(item.title)}</span>
                                    <span class="axvos-global-search__item-subtitle d-block">${escapeHtml(item.subtitle || '')}</span>
                                </span>
                            </a>
                        `).join('')}
                    </div>
                `).join('');
                openDropdown();
            };

            const performSearch = async (query) => {
                if (abortController) {
                    abortController.abort();
                }

                abortController = new AbortController();
                setState('Buscando...');
                openDropdown();

                try {
                    const response = await fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        signal: abortController.signal,
                    });

                    if (!response.ok) {
                        throw new Error('Search failed');
                    }

                    const data = await response.json();
                    renderResults(data.results || {});
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }

                    setState('No se pudo completar la búsqueda.');
                    openDropdown();
                }
            };

            input.addEventListener('input', (event) => {
                const query = event.target.value.trim();
                root.classList.toggle('has-value', query.length > 0);

                clearTimeout(debounceTimer);

                if (!query) {
                    if (abortController) {
                        abortController.abort();
                    }
                    setState('Escribe para buscar en todo el sistema.');
                    closeDropdown();
                    return;
                }

                debounceTimer = setTimeout(() => performSearch(query), 300);
            });

            input.addEventListener('focus', () => {
                if (input.value.trim()) {
                    openDropdown();
                }
            });

            clearButton.addEventListener('click', () => {
                input.value = '';
                root.classList.remove('has-value');
                setState('Escribe para buscar en todo el sistema.');
                closeDropdown();
                input.focus();
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeDropdown();
                }
            });

            document.addEventListener('click', (event) => {
                if (!root.contains(event.target)) {
                    closeDropdown();
                }
            });
        });
    </script>
@endonce
