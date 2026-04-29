@auth
<li class="nav-item dropdown" id="axvos-notifications" data-index-url="{{ route('notifications.index') }}" data-count-url="{{ route('notifications.unread-count') }}" data-mark-all-url="{{ route('notifications.mark-all-read') }}">
    <a class="nav-link position-relative" data-toggle="dropdown" href="#" aria-expanded="false">
        <i class="far fa-bell"></i>
        <span id="notification-badge" class="badge badge-danger navbar-badge d-none">0</span>
    </a>
    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
        <span class="dropdown-item dropdown-header">
            Notificaciones
            <button type="button" id="mark-all-notifications-read" class="btn btn-link btn-sm p-0 float-right">Marcar todas</button>
        </span>
        <div class="dropdown-divider"></div>
        <div id="notification-list">
            <span class="dropdown-item text-muted">Cargando...</span>
        </div>
        <div class="dropdown-divider"></div>
        <a href="#" class="dropdown-item dropdown-footer" id="notifications-refresh">Actualizar</a>
    </div>
</li>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('axvos-notifications');
    if (!root) return;

    const badge = document.getElementById('notification-badge');
    const list = document.getElementById('notification-list');
    const refreshButton = document.getElementById('notifications-refresh');
    const markAllButton = document.getElementById('mark-all-notifications-read');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    const renderBadge = (count) => {
        badge.textContent = count;
        badge.classList.toggle('d-none', !count);
    };

    const emptyState = () => {
        list.innerHTML = '<span class="dropdown-item text-muted">No hay notificaciones.</span>';
    };

    const renderNotifications = (items) => {
        if (!items.length) {
            emptyState();
            return;
        }

        list.innerHTML = items.map((item) => `
            <a href="${item.link || '#'}" class="dropdown-item notification-link ${item.is_read ? '' : 'font-weight-bold'}" data-id="${item.id}">
                <div class="d-flex align-items-start">
                    <div class="mr-2 mt-1"><i class="${item.icon} ${item.icon_color}"></i></div>
                    <div class="flex-grow-1 text-wrap" style="white-space:normal;">
                        <div>${item.message}</div>
                        <small class="text-muted">${item.created_at_human ?? ''}</small>
                    </div>
                </div>
            </a>
            <div class="dropdown-divider"></div>
        `).join('');

        list.querySelectorAll('.notification-link').forEach((link) => {
            link.addEventListener('click', async function () {
                const id = this.dataset.id;
                if (!id) return;

                try {
                    await fetch(`{{ url('/notifications') }}/${id}/read`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                } catch (error) {
                }
            });
        });
    };

    const loadNotifications = async () => {
        try {
            const response = await fetch(`${root.dataset.indexUrl}?per_page=6`, {
                headers: { 'Accept': 'application/json' },
            });
            const payload = await response.json();
            renderNotifications(payload.data || []);
            renderBadge(payload.meta?.unread_count || 0);
        } catch (error) {
            list.innerHTML = '<span class="dropdown-item text-danger">No se pudieron cargar las notificaciones.</span>';
        }
    };

    const loadCount = async () => {
        try {
            const response = await fetch(root.dataset.countUrl, {
                headers: { 'Accept': 'application/json' },
            });
            const payload = await response.json();
            renderBadge(payload.unread_count || 0);
        } catch (error) {
        }
    };

    markAllButton?.addEventListener('click', async function (event) {
        event.preventDefault();

        try {
            await fetch(root.dataset.markAllUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            await loadNotifications();
        } catch (error) {
        }
    });

    refreshButton?.addEventListener('click', function (event) {
        event.preventDefault();
        loadNotifications();
    });

    loadNotifications();
    loadCount();
    setInterval(loadCount, 30000);
    setInterval(loadNotifications, 30000);
});
</script>
@endauth