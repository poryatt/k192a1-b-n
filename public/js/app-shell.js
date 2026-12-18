window.inlineEditor = function (add, edit) {
    return {
        add: add,
        edit: edit,
        focusFirst: function (panel) {
            if (!panel) return;
            var tries = 0;
            var attempt = function () {
                var field = panel.querySelector('input:not([type=hidden]), select, textarea');
                if (field) {
                    field.focus();
                    if (document.activeElement === field) return;
                }
                if (tries++ < 6) requestAnimationFrame(attempt);
            };
            requestAnimationFrame(attempt);
        },
        openAdd: function () {
            this.add = true;
            this.$nextTick(() => this.focusFirst(this.$refs.addPanel));
        },
        closeAdd: function () {
            this.add = false;
            this.$nextTick(() => {
                if (this.$refs.addTrigger) this.$refs.addTrigger.focus();
            });
        },
        toggleEdit: function (id) {
            this.edit = this.edit === id ? null : id;
            if (this.edit === id) {
                this.$nextTick(() => this.focusFirst(this.$refs['editor-' + id]));
            }
        },
        closeEdit: function (id) {
            this.edit = null;
            this.$nextTick(() => {
                var trigger = this.$refs['trigger-' + id];
                if (trigger) trigger.focus();
            });
        }
    };
};

document.addEventListener('DOMContentLoaded', function () {
    var sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) {
        var syncSidebarToggle = function () {
            var collapsed = document.documentElement.classList.contains('sidebar-collapsed');
            sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            var label = collapsed ? 'گسترش نوار کناری' : 'جمع‌کردن نوار کناری';
            sidebarToggle.setAttribute('aria-label', label);
            sidebarToggle.title = label;
            var text = sidebarToggle.querySelector('.sidebar-toggle__label');
            if (text) text.textContent = collapsed ? 'گسترش' : 'جمع‌کردن';
        };
        syncSidebarToggle();
        sidebarToggle.addEventListener('click', function () {
            var collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem('kabin-sidebar-collapsed', collapsed ? '1' : '0');
            } catch (e) {}
            syncSidebarToggle();
        });
    }

    var clockEl = document.querySelector('[data-clock]');
    if (clockEl) {
        var tickClock = function () {
            clockEl.textContent = new Date().toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
        };
        tickClock();
        window.setInterval(tickClock, 30000);
    }
});
