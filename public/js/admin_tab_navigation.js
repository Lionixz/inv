
document.addEventListener('DOMContentLoaded', function () {

    const tabs = document.querySelectorAll('.settings-tab');
    const panels = document.querySelectorAll('.settings-panel');

    // Activate selected tab
    function activateTab(target, updateURL = true) {

        const selectedPanel = document.getElementById(target);
        const selectedTab = document.querySelector(
            `.settings-tab[data-target="${target}"]`
        );

        if (!selectedPanel || !selectedTab) {
            return;
        }

        // Remove active state from all tabs
        tabs.forEach(function (tab) {
            tab.classList.remove('active');
            tab.setAttribute('aria-selected', 'false');
        });

        // Hide all panels
        panels.forEach(function (panel) {
            panel.classList.remove('active');
        });

        // Activate selected tab and panel
        selectedTab.classList.add('active');
        selectedTab.setAttribute('aria-selected', 'true');
        selectedPanel.classList.add('active');

        // Remember active tab in URL
        if (updateURL) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', target);

            window.history.replaceState({}, '', url);
        }
    }

    // Get previously selected tab from URL
    const urlParams = new URLSearchParams(window.location.search);
    const savedTab = urlParams.get('tab');

    // Default tab
    const defaultTab = 'project';

    // Restore previously selected tab
    activateTab(savedTab || defaultTab, false);

    // Listen for tab clicks
    tabs.forEach(function (tab) {

        tab.addEventListener('click', function () {

            const target = this.dataset.target;

            activateTab(target);

        });

    });

});
