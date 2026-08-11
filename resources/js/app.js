

import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.data('tagSelector', (initialTags = [], all = []) => ({
        all: all || [],
        tags: Array.isArray(initialTags) ? initialTags : [],
        input: '',
        suggestions: [],
        suggest() {
            const q = this.input.toLowerCase();
            this.suggestions = this.all
                .filter((t) => t.toLowerCase().includes(q) && !this.tags.includes(t))
                .slice(0, 8);
        },
        add() {
            const t = this.input.trim();
            if (t && !this.tags.includes(t)) {
                this.tags.push(t);
            }
            this.input = '';
            this.suggestions = [];
        },
    }));
});

Alpine.start();
