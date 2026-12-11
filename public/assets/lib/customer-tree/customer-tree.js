class MemberTree {
    constructor(wrapper) {
        this.$wrapper = $(wrapper);
        this.$root = this.$wrapper.find('.js-tree-root');
        this.$search = this.$wrapper.find('.js-tree-search');

        this.url = this.$root.data('url');
        this.editUrl = this.$root.data('edit-url') ?? '';
        this.rootParentId = this.$root.data('parent-id') ?? null;

        this.keyword = '';

        this.init();
    }

    init() {
        this.bindEvents();
        this.loadNodes(this.rootParentId, this.$root, true);
    }

    bindEvents() {
        // CLICK TOGGLE
        this.$wrapper.on('click', '.node-toggle', (e) => {
            e.stopPropagation();
            const $node = $(e.currentTarget).closest('.js-node');
            const id = $node.data('id');
            const $ul = $node.siblings('.js-children');

            if (!$ul.length) return;

            // load lazy
            if (!$ul.data('loaded')) {
                this.loadNodes(id, $ul, true);
                $ul.data('loaded', true);
            }

            // toggle
            const isOpen = $ul.is(':visible');
            $ul.toggle();
            $node.toggleClass('open', !isOpen);

            // icon
            const $icon = $node.find('.node-icon');
            if ($ul.length) {
                $icon.text(isOpen ? 'folder' : 'folder_open');
            }
        });

        // CLICK NODE (Selection)
        this.$wrapper.on('click', '.js-node', (e) => {
            const $node = $(e.currentTarget);
            this.$wrapper.find('.js-node.selected').removeClass('selected');
            $node.addClass('selected');
        });

        // SEARCH
        this.$search.on('input', this.debounce((e) => {
            this.keyword = $(e.target).val().trim();
            this.reload();
        }, 400));
    }

    reload() {
        this.$root.empty();
        this.loadNodes(this.rootParentId, this.$root, true);
    }

    loadNodes(parentId, $container, clear = false) {
        if (clear) {
            $container.empty();
        }

        // loading UI
        $container.append(`<li class="js-loading">${trans('Loading...')}</li>`);

        $.ajax({
            url: this.url,
            data: {
                parent_id: parentId,
                keyword: this.keyword
            },
            success: (res) => {
                $container.find('.js-loading').remove();

                if (!res.data.length) {
                    $container.append(`<li class="js-empty">${trans('No data')}</li>`);
                    return;
                }

                res.data.forEach(item => {
                    const hasChildren = item.has_children;

                    const toggleIcon = hasChildren
                        ? `<span class="material-icons-outlined node-toggle">chevron_right</span>`
                        : `<span style="width:16px;flex-shrink:0;display:inline-block"></span>`;

                    const nodeIcon = hasChildren
                        ? `<span class="material-icons-outlined node-icon folder">folder</span>`
                        : `<span class="material-icons-outlined node-icon leaf">description</span>`;

                    const editUrl = this.editUrl ? this.editUrl.replace('ID_PLACEHOLDER', item.id) : 'javascript:void(0)';

                    const html = `
                        <li class="js-item">
                            <div class="js-node" data-id="${item.id}">
                                ${toggleIcon}
                                <a href="${editUrl}" class="node-content">
                                    ${nodeIcon}
                                    <span class="node-label">${this.highlight(item.text)}</span>
                                </a>
                            </div>
                            ${hasChildren ? '<ul class="js-children" style="display:none"></ul>' : ''}
                        </li>
                    `;

                    $container.append(html);
                });
            }
        });
    }

    highlight(text) {
        if (!this.keyword) return text;

        const regex = new RegExp(`(${this.escapeRegex(this.keyword)})`, 'gi');
        return text.replace(regex, '<mark>$1</mark>');
    }

    escapeRegex(text) {
        return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    debounce(func, delay) {
        let timeout;
        return (...args) => {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), delay);
        };
    }
}


$(document).ready(function () {
    $('.customer-tree').each(function () {
        new MemberTree(this);
    });
});
