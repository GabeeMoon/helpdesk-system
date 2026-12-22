import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        url: String,
        interval: { type: Number, default: 20000 },
    };
    static targets = ['badge', 'list'];

    connect() {
        this.refresh();
        this.timer = setInterval(() => this.refresh(), this.intervalValue);
    }

    disconnect() {
        if (this.timer) {
            clearInterval(this.timer);
        }
    }

    async refresh() {
        if (!this.urlValue) return;
        try {
            const response = await fetch(this.urlValue, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) return;
            const data = await response.json();
            this.render(data);
        } catch (e) {
            // silent retry on next interval
        }
    }

    render(data) {
        if (this.hasBadgeTarget) {
            const count = Number(data.unreadCount || 0);
            this.badgeTarget.textContent = count > 99 ? '99+' : String(count);
            this.badgeTarget.classList.toggle('d-none', count === 0);
        }

        if (!this.hasListTarget) return;
        this.listTarget.replaceChildren();

        const items = Array.isArray(data.items) ? data.items : [];
        if (items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'text-center text-muted small py-3 px-3';
            empty.textContent = 'Nenhuma notificação por enquanto.';
            this.listTarget.appendChild(empty);
            return;
        }

        for (const item of items) {
            const link = document.createElement('a');
            link.href = item.link && String(item.link).startsWith('/') ? item.link : '/notifications';
            link.className = `dropdown-item py-2 px-3 border-bottom text-wrap ${item.isRead ? '' : 'hd-notif-unread'}`;

            const msg = document.createElement('div');
            msg.className = 'small fw-medium';
            msg.textContent = item.message || '';

            const time = document.createElement('div');
            time.className = 'text-muted';
            time.style.fontSize = '0.72rem';
            time.textContent = item.createdAt || '';

            link.appendChild(msg);
            link.appendChild(time);
            this.listTarget.appendChild(link);
        }
    }
}
