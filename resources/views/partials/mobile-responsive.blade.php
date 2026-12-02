<style>
    /* Global responsive table wrapper */
    .sipandu-table-scroll {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        display: block;
    }

    @media (max-width: 1024px) {
        html, body {
            max-width: 100vw !important;
            overflow-x: hidden !important;
        }

        body {
            display: block !important;
        }

        body.sipandu-drawer-open {
            overflow: hidden !important;
        }

        .main, body .main, main.main, .sipandu-main {
            margin-left: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            padding-top: 58px !important;
            box-sizing: border-box !important;
        }

        .main > .topbar, .topbar {
            position: static !important;
            top: auto !important;
            height: auto !important;
            min-height: 52px;
            padding: 12px 16px !important;
            flex-wrap: wrap !important;
            gap: 10px !important;
            z-index: auto !important;
        }

        .topbar-left, .topbar-right {
            flex-wrap: wrap !important;
            gap: 8px !important;
            max-width: 100%;
            min-width: 0;
        }

        .content {
            padding: 16px !important;
            max-width: 100% !important;
            min-width: 0 !important;
            box-sizing: border-box !important;
        }

        .content-grid {
            grid-template-columns: 1fr !important;
            gap: 16px !important;
        }

        .charts-grid {
            grid-template-columns: 1fr !important;
        }
    }

    @media (max-width: 768px) {
        .page-top,
        .page-header,
        .table-header,
        .card-header,
        .section-header,
        .table-toolbar,
        .filter-bar,
        .filter-row,
        .filter-form,
        .toolbar {
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 10px !important;
        }

        .header-actions,
        .action-bar,
        .btn-group {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 8px !important;
            width: 100%;
        }

        .search-wrap,
        .search-box,
        .filter-select,
        .filter-input,
        .filter-group,
        .table-toolbar input,
        .table-toolbar select,
        .filter-bar input,
        .filter-bar select,
        .select2-container {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }

        .form-row,
        .form-grid,
        .form-grid-2,
        .form-grid-3,
        .grid-2,
        .grid-3,
        .grid-4,
        .two-col,
        .stats-grid-3 {
            grid-template-columns: 1fr !important;
        }

        .stats-grid,
        .stats-grid-4,
        .stats-row {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 10px !important;
        }

        .stat-card {
            min-width: 0 !important;
        }

        .stat-value,
        .stat-num {
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .tabs-nav,
        .tab-bar,
        .filter-tabs {
            display: flex !important;
            flex-wrap: nowrap !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch;
            gap: 6px !important;
            padding-bottom: 4px;
            max-width: 100%;
        }

        .tabs-nav > *,
        .tab-bar > *,
        .filter-tabs > * {
            flex-shrink: 0 !important;
            white-space: nowrap !important;
        }

        .modal-overlay,
        .modal-backdrop {
            padding: 12px !important;
            align-items: flex-start !important;
            overflow-y: auto !important;
        }

        .modal-box,
        .modal-content,
        .modal-card,
        .modal-dialog,
        .modal-picker,
        .modal-lg,
        .modal-wide,
        .modal-overlay > .modal,
        .modal-backdrop > .modal {
            width: 100% !important;
            max-width: calc(100vw - 24px) !important;
            max-height: calc(100dvh - 24px) !important;
            margin: auto !important;
            overflow-y: auto !important;
            box-sizing: border-box !important;
        }

        .modal-footer,
        .modal-actions {
            flex-wrap: wrap !important;
            gap: 8px !important;
        }

        [style*="min-width: 340px"],
        [style*="min-width:340px"],
        [style*="min-width: 300px"],
        [style*="min-width:300px"] {
            left: 12px !important;
            right: 12px !important;
            min-width: 0 !important;
            max-width: calc(100vw - 24px) !important;
        }

        .table-footer {
            flex-direction: column !important;
            align-items: center !important;
            gap: 10px !important;
            text-align: center;
        }

        .main img,
        .main canvas,
        .sipandu-main img,
        .sipandu-main canvas {
            max-width: 100%;
        }
    }

    @media (max-width: 640px) {
        .main [style*="grid-template-columns: 1fr 1fr"],
        .main [style*="grid-template-columns:1fr 1fr"],
        .main [style*="grid-template-columns: 1fr 1.2fr"],
        .main [style*="grid-template-columns:1fr 1.2fr"],
        .main [style*="grid-template-columns: 1fr 1fr 1fr"],
        .main [style*="grid-template-columns:1fr 1fr 1fr"],
        .main [style*="grid-template-columns: repeat(4"],
        .main [style*="grid-template-columns:repeat(4"],
        .main [style*="grid-template-columns: 115px"],
        .modal-overlay [style*="grid-template-columns: 1fr 1fr"],
        .modal-overlay [style*="grid-template-columns:1fr 1fr"],
        .modal-overlay [style*="grid-template-columns: 1fr 1.2fr"],
        .modal-overlay [style*="grid-template-columns:1fr 1.2fr"],
        .modal-overlay [style*="grid-template-columns: 1fr 1fr 1fr"],
        .modal-overlay [style*="grid-template-columns:1fr 1fr 1fr"],
        .modal-overlay [style*="grid-template-columns: repeat(4"],
        .modal-overlay [style*="grid-template-columns:repeat(4"],
        .modal-overlay [style*="grid-template-columns: 115px"],
        .modal-backdrop [style*="grid-template-columns: 1fr 1fr"],
        .modal-backdrop [style*="grid-template-columns:1fr 1fr"],
        .modal-backdrop [style*="grid-template-columns: 1fr 1.2fr"],
        .modal-backdrop [style*="grid-template-columns:1fr 1.2fr"],
        .modal-backdrop [style*="grid-template-columns: 1fr 1fr 1fr"],
        .modal-backdrop [style*="grid-template-columns:1fr 1fr 1fr"],
        .modal-backdrop [style*="grid-template-columns: repeat(4"],
        .modal-backdrop [style*="grid-template-columns:repeat(4"],
        .modal-backdrop [style*="grid-template-columns: 115px"],
        .modal-box [style*="grid-template-columns: 1fr 1fr"],
        .modal-box [style*="grid-template-columns:1fr 1fr"],
        .modal-box [style*="grid-template-columns: 1fr 1.2fr"],
        .modal-box [style*="grid-template-columns:1fr 1.2fr"],
        .modal-box [style*="grid-template-columns: 1fr 1fr 1fr"],
        .modal-box [style*="grid-template-columns:1fr 1fr 1fr"],
        .modal-box [style*="grid-template-columns: repeat(4"],
        .modal-box [style*="grid-template-columns:repeat(4"],
        .modal-box [style*="grid-template-columns: 115px"],
        .modal [style*="grid-template-columns: 1fr 1fr"],
        .modal [style*="grid-template-columns:1fr 1fr"],
        .modal [style*="grid-template-columns: 1fr 1.2fr"],
        .modal [style*="grid-template-columns:1fr 1.2fr"],
        .modal [style*="grid-template-columns: 1fr 1fr 1fr"],
        .modal [style*="grid-template-columns:1fr 1fr 1fr"],
        .modal [style*="grid-template-columns: repeat(4"],
        .modal [style*="grid-template-columns:repeat(4"],
        .modal [style*="grid-template-columns: 115px"] {
            grid-template-columns: 1fr !important;
        }
    }

    @media (max-width: 480px) {
        .content {
            padding: 12px !important;
        }

        .page-top h1,
        .page-header h1 {
            font-size: 20px !important;
            line-height: 1.25 !important;
        }

        .stat-card {
            padding: 12px !important;
        }

        .stat-value,
        .stat-num {
            font-size: 18px !important;
        }

        .sipandu-table-scroll table th,
        .sipandu-table-scroll table td,
        .table-card th,
        .table-card td {
            padding: 10px 10px !important;
            font-size: 12.5px !important;
        }

        .modal-header,
        .modal-body,
        .modal-footer {
            padding-left: 14px !important;
            padding-right: 14px !important;
        }
    }
</style>

<script>
    (function () {
        if (window.__SIPANDU_MOBILE_UX_INIT__) return;
        window.__SIPANDU_MOBILE_UX_INIT__ = true;

        function hasScrollableParent(el) {
            const parent = el.parentElement;
            if (!parent) return false;
            if (parent.classList.contains('sipandu-table-scroll')
                || parent.classList.contains('table-responsive')
                || parent.classList.contains('table-wrap')
                || parent.classList.contains('overflow-x-auto')) {
                return true;
            }
            const overflowX = window.getComputedStyle ? window.getComputedStyle(parent).overflowX : '';
            return overflowX === 'auto' || overflowX === 'scroll';
        }

        function wrapTables(root) {
            const scope = root && root.querySelectorAll ? root : document;
            const tables = scope.tagName === 'TABLE' ? [scope] : scope.querySelectorAll('table');
            tables.forEach(function (table) {
                if (table.classList.contains('no-mobile-scroll')) return;
                if (!table.parentElement || hasScrollableParent(table)) return;

                const wrapper = document.createElement('div');
                wrapper.className = 'sipandu-table-scroll';
                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
            });
        }

        function init() {
            wrapTables(document);

            if (typeof MutationObserver !== 'undefined' && document.body) {
                const observer = new MutationObserver(function (mutations) {
                    mutations.forEach(function (mutation) {
                        mutation.addedNodes.forEach(function (node) {
                            if (node.nodeType === 1) {
                                wrapTables(node);
                            }
                        });
                    });
                });
                observer.observe(document.body, { childList: true, subtree: true });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
</script>
