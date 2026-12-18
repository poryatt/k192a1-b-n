<script>
    window.progressBoard = function (index) {
        index = index || {};

        var normalize = function (value) {
            return String(value || '')
                .toLowerCase()
                .replace(/ي/g, 'ی')
                .replace(/ك/g, 'ک')
                .replace(/[\u200c\u200f\u200e]/g, ' ')
                .replace(/[–—]/g, '-')
                .replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
                .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); })
                .replace(/\s+/g, ' ')
                .trim();
        };

        var tasks = (index.tasks || []).map(function (task) {
            return Object.assign({}, task, { _n: normalize(task.text) });
        });
        var features = (index.features || []).map(function (feature) {
            return Object.assign({}, feature, { _n: normalize(feature.text) });
        });
        var counts = index.counts || { done: 0, active: 0, todo: 0, blocked: 0 };

        var taskMap = {};
        var phaseTasks = {};
        tasks.forEach(function (task) {
            taskMap[task.id] = task;
            (phaseTasks[task.phase] = phaseTasks[task.phase] || []).push(task.id);
        });

        var featureMap = {};
        features.forEach(function (feature) {
            featureMap[feature.id] = feature;
        });

        var reduceMotion = function () {
            return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        };

        var scrollSpyLocked = false;
        var scrollSpyTimer = null;
        var scrollSpyRelease = null;

        var unlockScrollSpy = function () {
            scrollSpyLocked = false;
            if (scrollSpyTimer) {
                window.clearTimeout(scrollSpyTimer);
                scrollSpyTimer = null;
            }
            if (scrollSpyRelease) {
                document.removeEventListener('scrollend', scrollSpyRelease);
                window.removeEventListener('wheel', scrollSpyRelease);
                window.removeEventListener('touchmove', scrollSpyRelease);
                scrollSpyRelease = null;
            }
        };

        var lockScrollSpy = function (duration) {
            unlockScrollSpy();
            scrollSpyLocked = true;
            scrollSpyRelease = function () {
                unlockScrollSpy();
            };
            document.addEventListener('scrollend', scrollSpyRelease);
            window.addEventListener('wheel', scrollSpyRelease, { passive: true });
            window.addEventListener('touchmove', scrollSpyRelease, { passive: true });
            scrollSpyTimer = window.setTimeout(scrollSpyRelease, duration);
        };

        return {
            query: '',
            filter: 'all',
            activeSection: 'phases',
            display: { done: 0, active: 0, todo: 0, blocked: 0 },

            init: function () {
                this.animateCounts();
                this.observeSections();
                if (window.location.hash) {
                    var target = document.querySelector(window.location.hash);
                    if (target && target.classList.contains('pp-section')) {
                        this.activeSection = target.getAttribute('data-section') || 'phases';
                    }
                }
                this.$watch('activeSection', () => {
                    this.$nextTick(() => this.moveSectionIndicator(true));
                });
                this.$nextTick(() => {
                    this.moveSectionIndicator(false);
                    var nav = this.$refs.sectionNav;
                    if ('ResizeObserver' in window && nav) {
                        var self = this;
                        nav._ppResizeObserver = new ResizeObserver(function () {
                            self.moveSectionIndicator(true);
                        });
                        nav._ppResizeObserver.observe(nav);
                    }
                });
            },

            moveSectionIndicator: function (animate) {
                var nav = this.$refs.sectionNav;
                var indicator = this.$refs.sectionIndicator;
                if (!nav || !indicator) return;
                var active = nav.querySelector('.pp-section-link.is-active');
                if (!active) {
                    indicator.classList.remove('is-ready');
                    return;
                }
                if (animate === false) indicator.classList.add('is-instant');
                indicator.style.transform = 'translate3d(' + active.offsetLeft + 'px,' + active.offsetTop + 'px,0)';
                indicator.style.width = active.offsetWidth + 'px';
                indicator.style.height = active.offsetHeight + 'px';
                indicator.classList.add('is-ready');
                if (animate === false) {
                    void indicator.offsetWidth;
                    indicator.classList.remove('is-instant');
                }
            },

            get normalizedQuery() {
                return normalize(this.query);
            },

            matches: function (item) {
                if (!item) return false;
                if (this.filter !== 'all' && item.group !== this.filter) return false;
                var q = this.normalizedQuery;
                if (!q) return true;
                return q.split(' ').every(function (token) {
                    return item._n.indexOf(token) !== -1;
                });
            },

            taskVisible: function (id) {
                return this.matches(taskMap[id]);
            },

            featureVisible: function (id) {
                return this.matches(featureMap[id]);
            },

            phaseVisible: function (phase) {
                if (this.filter === 'all' && !this.normalizedQuery) return true;
                var ids = phaseTasks[phase] || [];
                return ids.some(function (id) {
                    return this.matches(taskMap[id]);
                }, this);
            },

            visibleTaskCount: function () {
                return tasks.filter(function (task) {
                    return this.matches(task);
                }, this).length;
            },

            visibleFeatureCount: function () {
                return features.filter(function (feature) {
                    return this.matches(feature);
                }, this).length;
            },

            fa: function (value) {
                return String(value ?? 0).replace(/\d/g, function (d) {
                    return '۰۱۲۳۴۵۶۷۸۹'[Number(d)];
                });
            },

            setFilter: function (group) {
                this.filter = group;
                this.revealMatches();
            },

            clearFilters: function () {
                this.query = '';
                this.filter = 'all';
            },

            revealMatches: function () {
                var self = this;
                var filtering = self.normalizedQuery.length > 0 || self.filter !== 'all';

                document.querySelectorAll('details.pp-phase').forEach(function (node) {
                    var phase = node.getAttribute('data-phase-id');
                    if (filtering && phase && self.phaseVisible(phase)) node.open = true;
                });
                document.querySelectorAll('details.pp-task').forEach(function (node) {
                    var id = node.getAttribute('data-task-id');
                    if (filtering && id && self.taskVisible(id)) node.open = true;
                });
            },

            expandVisibleTasks: function () {
                var self = this;
                document.querySelectorAll('details.pp-task').forEach(function (node) {
                    var id = node.getAttribute('data-task-id');
                    if (id && self.taskVisible(id)) node.open = true;
                });
                document.querySelectorAll('details.pp-phase').forEach(function (node) {
                    var phase = node.getAttribute('data-phase-id');
                    if (phase && self.phaseVisible(phase)) node.open = true;
                });
            },

            collapseTasks: function () {
                document.querySelectorAll('details.pp-task').forEach(function (node) {
                    node.open = false;
                });
            },

            goTo: function (section, event) {
                if (event) event.preventDefault();
                var target = document.getElementById('pp-' + section);
                if (!target) return;
                var instant = reduceMotion();
                this.activeSection = section;
                lockScrollSpy(instant ? 150 : 1200);
                target.scrollIntoView({
                    behavior: instant ? 'auto' : 'smooth',
                    block: 'start',
                });
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', '#pp-' + section);
                }
                if (target.focus) {
                    target.focus({ preventScroll: true });
                }
            },

            animateCounts: function () {
                var self = this;
                if (reduceMotion()) {
                    this.display = Object.assign({}, counts);
                    return;
                }
                var start = null;
                var duration = 900;
                var step = function (now) {
                    if (start === null) start = now;
                    var progress = Math.min(1, (now - start) / duration);
                    var eased = 1 - Math.pow(1 - progress, 3);
                    self.display = {
                        done: Math.round(counts.done * eased),
                        active: Math.round(counts.active * eased),
                        todo: Math.round(counts.todo * eased),
                        blocked: Math.round(counts.blocked * eased),
                    };
                    if (progress < 1) window.requestAnimationFrame(step);
                };
                window.requestAnimationFrame(step);
            },

            observeSections: function () {
                if (!('IntersectionObserver' in window)) return;
                var self = this;
                var observer = new IntersectionObserver(function (entries) {
                    if (scrollSpyLocked) return;
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            self.activeSection = entry.target.getAttribute('data-section') || self.activeSection;
                        }
                    });
                }, { rootMargin: '-30% 0px -55% 0px', threshold: 0 });
                document.querySelectorAll('.pp-section[data-section]').forEach(function (section) {
                    observer.observe(section);
                });
            },
        };
    };
</script>
