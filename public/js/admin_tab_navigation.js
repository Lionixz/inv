
// this is the code for the admin tab navigation in the settings page. 
// It listens for clicks on the tabs and toggles the active state of the tabs and panels accordingly.
document.addEventListener('DOMContentLoaded', function () {

    const tabs = document.querySelectorAll('.settings-tab');
    const panels = document.querySelectorAll('.settings-panel');

    tabs.forEach(function (tab) {

        tab.addEventListener('click', function () {

            const target = this.dataset.target;

            // Remove active state from all tabs
            tabs.forEach(function (item) {
                item.classList.remove('active');
                item.setAttribute('aria-selected', 'false');
            });

            // Hide all settings panels
            panels.forEach(function (panel) {
                panel.classList.remove('active');
            });

            // Activate selected tab
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');

            // Show selected panel
            const selectedPanel = document.getElementById(target);

            if (selectedPanel) {
                selectedPanel.classList.add('active');
            }

        });

    });

});
