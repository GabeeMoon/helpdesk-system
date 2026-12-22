import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['icon'];

    connect() {
        this.updateIcon();
    }

    toggle() {
        const current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        try {
            localStorage.setItem('hd-theme', next);
        } catch (e) {
            // ignore storage errors
        }
        this.updateIcon();
        window.dispatchEvent(new CustomEvent('hd:theme-changed', { detail: { theme: next } }));
    }

    updateIcon() {
        if (!this.hasIconTarget) return;
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        this.iconTarget.className = isDark ? 'bi bi-sun' : 'bi bi-moon-stars';
    }
}
