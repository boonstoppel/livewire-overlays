function measureTextareaCaret(textarea, position) {
    const computed = window.getComputedStyle(textarea);
    const mirror = document.createElement('div');
    const copiedProps = [
        'boxSizing', 'width', 'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft',
        'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth',
        'fontFamily', 'fontSize', 'fontStyle', 'fontWeight', 'letterSpacing', 'lineHeight',
        'textTransform', 'wordSpacing', 'whiteSpace', 'wordWrap',
    ];

    mirror.style.position = 'absolute';
    mirror.style.visibility = 'hidden';
    mirror.style.top = '0';
    mirror.style.left = '-9999px';
    mirror.style.whiteSpace = 'pre-wrap';
    mirror.style.overflowWrap = 'break-word';

    for (const prop of copiedProps) {
        mirror.style[prop] = computed[prop];
    }

    mirror.textContent = textarea.value.slice(0, position);
    const marker = document.createElement('span');
    marker.textContent = textarea.value.slice(position) || '.';
    mirror.appendChild(marker);
    document.body.appendChild(mirror);

    const coords = {
        top: marker.offsetTop - textarea.scrollTop,
        left: marker.offsetLeft - textarea.scrollLeft,
        lineHeight: parseFloat(computed.lineHeight) || 20,
    };

    document.body.removeChild(mirror);

    return coords;
}

window.createLivewireOverlayController = function ({
    channel,
    previews = {},
    defaultPreview = true,
    defaultSizeClass = '',
    initialSizes = {},
    sizeEndpoint = null,
}) {
    return {
        channel,
        previewConfig: previews,
        defaultPreview,
        defaultSizeClass,
        sizes: { ...initialSizes },
        sizeEndpoint,
        unsavedSizes: {},
        tabsByInstance: {},
        stack: [],
        open: false,
        activeId: null,
        visible: false,
        sizeClass: '',
        pending: null,
        activatedId: null,
        cancelled: false,
        resizeObserver: null,
        unsubscribers: [],

        init() {
            if (channel === 'modal' && typeof ResizeObserver !== 'undefined' && this.$refs.activePanel) {
                this.resizeObserver = new ResizeObserver(() => this.recordActiveSize());
                this.resizeObserver.observe(this.$refs.activePanel);
            }

            this.unsubscribers.push(
                Livewire.on(`${channel}.open`, (detail) => this.handleOpenIntent(detail)),
                Livewire.on(`${channel}.activated`, (detail) => {
                    const payload = Array.isArray(detail) ? detail[0] : detail;
                    const id = payload?.id;
                    if (!id) {
                        return;
                    }
                    this.activatedId = id;
                    if (this.cancelled) {
                        setTimeout(() => Livewire.dispatch(`${channel}.close`));
                        return;
                    }
                    this.activateInstance(id);
                }),
                Livewire.on(`${channel}.close`, (detail) => {
                    const options = Array.isArray(detail) ? detail[0] : detail;
                    this.handleClose(Boolean(options?.force));
                }),
            );

            if (channel === 'modal') {
                this.unsubscribers.push(
                    Livewire.on('modal-tab-changed', (detail) => {
                        const tab = (Array.isArray(detail) ? detail[0] : detail)?.tab;
                        if (tab && this.activeId) {
                            this.tabsByInstance[this.activeId] = tab;
                            this.$nextTick(() => this.recordActiveSize());
                        }
                    }),
                );
            }
        },

        destroy() {
            this.resizeObserver?.disconnect();
            this.unsubscribers.forEach((off) => off());
        },

        currentInstance() {
            const map = this.$wire.get('instances') || {};
            return this.activeId ? map[this.activeId] ?? null : null;
        },

        behavior(key) {
            return this.currentInstance()?.behavior?.[key];
        },

        attribute(key) {
            return this.currentInstance()?.attributes?.[key] ?? '';
        },

        closeOn(behaviorKey) {
            if (this.behavior(behaviorKey)) {
                Livewire.dispatch(`${this.channel}.close`);
            }
        },

        activeTabFor(id) {
            const wireId = this.$refs[id]?.querySelector('[wire\\:id]')?.getAttribute('wire:id');
            const liveTab = wireId ? window.Livewire?.find(wireId)?.get('tab') : null;
            return liveTab || this.tabsByInstance[id] || null;
        },

        /*
         * The preview settings for a component: its entry under `previews`, the generic skeleton when it has none
         * and default previews are on, or null when it opens without a preview (`false`).
         */
        previewFor(component) {
            const config = this.previewConfig[component];
            if (config === false || (!config && !this.defaultPreview)) {
                return null;
            }
            return config && typeof config === 'object' ? config : {};
        },

        sizeKey(component, args, tabOverride = null) {
            const config = this.previewFor(component);
            if (!config) {
                return null;
            }
            const tabs = Object.keys(config.tabs || {});
            const tab = tabs.length ? tabOverride || args?.tab || tabs[0] : 'default';
            return {
                key: `${component}:${tab}`,
                tab,
            };
        },

        handleOpenIntent(detail) {
            if (this.channel !== 'modal' || this.open) {
                return;
            }
            const payload = Array.isArray(detail) ? detail[0] : detail;
            const component = payload?.component;
            const args = payload?.arguments ?? {};
            this.cancelled = false;

            const target = component ? this.sizeKey(component, args) : null;
            if (!target) {
                return;
            }

            const config = this.previewFor(component);
            const tabbed = Object.keys(config.tabs || {}).length > 0;

            this.pending = {
                component,
                tabbed,
                tab: tabbed ? target.tab : null,
                sizeClass: config.sizeClass || (tabbed ? 'lo-size-3xl' : this.defaultSizeClass),
                size: this.sizes[target.key] ?? null,
            };
            this.activatedId = null;
            this.open = true;
        },

        cancelPending() {
            this.pending = null;
            this.cancelled = true;
            this.open = false;
        },

        activateInstance(id) {
            this.open = true;
            this.activeId = id;
            this.visible = true;
            this.sizeClass = this.attribute('sizeClass');

            if (this.stack[this.stack.length - 1] !== id) {
                this.stack.push(id);
            }

            this.focusPanel();
        },

        focusPanel() {
            this.$nextTick(() => {
                const panel = this.$refs.activePanel;
                if (panel && !panel.contains(document.activeElement)) {
                    panel.focus({ preventScroll: true });
                }
            });
        },

        swapInActivePanel() {
            const previewTop = this.$refs.pendingPreview?.getBoundingClientRect().top;
            const expectedSize = this.pending?.size ?? null;
            const initialTab = this.pending?.tab ?? null;
            this.pending = null;

            if (initialTab && this.activeId) {
                this.tabsByInstance[this.activeId] = initialTab;
            }

            this.focusPanel();

            this.$nextTick(() => {
                const panel = this.$refs.activePanel;
                const form = expectedSize ? this.$refs[this.activeId]?.querySelector('#modal') : null;

                if (form) {
                    form.style.height = `${expectedSize.height}px`;
                    setTimeout(() => {
                        form.style.removeProperty('height');
                        this.recordActiveSize();
                    }, 120);
                } else {
                    setTimeout(() => this.recordActiveSize(), 120);
                }

                if (panel && typeof previewTop === 'number') {
                    const shift = previewTop - panel.getBoundingClientRect().top;
                    if (Math.abs(shift) > 4 && typeof panel.animate === 'function') {
                        panel.animate(
                            [{ translate: `0 ${shift}px` }, { translate: '0 0' }],
                            { duration: 200, easing: 'ease-out' },
                        );
                    }
                }
            });
        },

        recordActiveSize() {
            if (this.channel !== 'modal' || !this.open || !this.visible || this.pending || !this.activeId) {
                return;
            }
            const instance = this.currentInstance();
            const target = instance ? this.sizeKey(instance.name, instance.arguments, this.activeTabFor(this.activeId)) : null;
            if (!target) {
                return;
            }
            const rect = this.$refs.activePanel?.getBoundingClientRect();
            if (!rect || rect.width < 200 || rect.height < 150) {
                return;
            }
            const size = { width: Math.round(rect.width), height: Math.round(rect.height) };
            this.sizes[target.key] = size;
            this.unsavedSizes[target.key] = size;
        },

        persistMeasuredSizes() {
            this.recordActiveSize();
            const payload = { ...this.unsavedSizes };
            this.unsavedSizes = {};

            if (!this.sizeEndpoint || Object.keys(payload).length === 0) {
                return;
            }

            const token = document.querySelector('meta[name=csrf-token]')?.content;

            fetch(this.sizeEndpoint, {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                body: JSON.stringify({ sizes: payload }),
            }).catch(() => {});
        },

        handleClose(force = false) {
            if (this.pending) {
                this.cancelPending();
                return;
            }

            if (!this.open && !this.activeId) {
                return;
            }

            this.persistMeasuredSizes();

            const closingId = this.activeId;
            const shouldDiscard = Boolean(this.behavior('remove-state-on-close'));

            if (force) {
                this.stack = [];
            } else {
                this.stack.pop();
            }

            const previousId = !force ? this.stack[this.stack.length - 1] : null;

            if (previousId && previousId !== closingId) {
                if (shouldDiscard && closingId) {
                    setTimeout(() => this.$wire.discardInstance(closingId), 250);
                }
                this.activeId = previousId;
                this.sizeClass = this.attribute('sizeClass');
                this.$refs.activePanel?.focus({ preventScroll: true });
                return;
            }

            this.open = false;
            this.cancelled = false;

            setTimeout(() => {
                if (this.open) {
                    return;
                }

                this.visible = false;
                this.activeId = null;
                this.sizeClass = '';
                this.$wire.clearAll();
            }, 250);

            Livewire.dispatch(`${this.channel}.closed`);
        },
    };
};

document.addEventListener('alpine:init', () => {
    Alpine.data('overlayMention', (config = {}) => ({
        items: config.items || [],
        matches: [],
        open: false,
        selectedIndex: 0,
        tokenStart: 0,
        tokenLength: 0,
        menuTop: 0,
        menuLeft: 0,

        mentionInput: {
            'x-ref': 'mentionTextarea',
            '@input'(event) {
                this.updateQuery(event.target);
            },
            '@click'(event) {
                this.updateQuery(event.target);
            },
            '@keydown.arrow-down'(event) {
                if (!this.open) return;
                event.preventDefault();
                event.stopPropagation();
                this.selectedIndex = (this.selectedIndex + 1) % this.matches.length;
            },
            '@keydown.arrow-up'(event) {
                if (!this.open) return;
                event.preventDefault();
                event.stopPropagation();
                this.selectedIndex = (this.selectedIndex - 1 + this.matches.length) % this.matches.length;
            },
            '@keydown.enter'(event) {
                if (!this.open) return;
                event.preventDefault();
                event.stopPropagation();
                this.choose(this.matches[this.selectedIndex]);
            },
            '@keydown.escape'(event) {
                if (!this.open) return;
                event.preventDefault();
                event.stopPropagation();
                this.closeMenu();
            },
        },

        updateQuery(textarea) {
            const caret = textarea.selectionEnd ?? 0;
            const before = textarea.value.slice(0, caret);
            const match = before.match(/(?:^|\s)@([^\s@]{0,40})$/);

            if (!match) {
                this.closeMenu();
                return;
            }

            const query = match[1].toLowerCase();
            const tokenWithAt = `@${match[1]}`;
            this.tokenStart = caret - tokenWithAt.length;
            this.tokenLength = tokenWithAt.length;

            this.matches = this.items.filter((item) => {
                const name = (item.name || '').toLowerCase();
                const firstName = (item.firstName || '').toLowerCase();
                return query === '' || name.includes(query) || firstName.includes(query);
            }).slice(0, 8);

            if (this.matches.length === 0) {
                this.closeMenu();
                return;
            }

            this.selectedIndex = Math.min(this.selectedIndex, this.matches.length - 1);
            const coords = measureTextareaCaret(textarea, this.tokenStart);
            this.menuTop = coords.top + coords.lineHeight + 4;
            this.menuLeft = Math.max(0, Math.min(coords.left, textarea.clientWidth - 220));
            this.open = true;
        },

        choose(item) {
            const textarea = this.$refs.mentionTextarea;
            if (!item || !textarea) {
                return;
            }

            const inserted = `${item.name} `;
            const before = textarea.value.slice(0, this.tokenStart);
            const after = textarea.value.slice(this.tokenStart + this.tokenLength);
            const nextCaret = before.length + inserted.length;

            textarea.value = before + inserted + after;
            this.closeMenu();

            this.$nextTick(() => {
                textarea.focus();
                textarea.setSelectionRange(nextCaret, nextCaret);
                textarea.dispatchEvent(new Event('input', { bubbles: true }));
            });
        },

        closeMenu() {
            this.open = false;
            this.matches = [];
            this.selectedIndex = 0;
        },
    }));
});
