<?php
$currentPage = $_SERVER['PHP_SELF'];
$isListActive = (strpos($currentPage, '/users/list.php') !== false);
?>

<nav id="sidebar">
    <ul>
        <!-- Sidebar Header -->
        <li>
            <span class="logo">
                <?= htmlspecialchars($_SESSION['user_name'] ?? 'Good Luck') ?>
            </span>

            <button onclick="toggleSidebar()" id="toggle-btn" type="button">
                <svg xmlns="http://www.w3.org/2000/svg"
                    height="24px" viewBox="0 -960 960 960" width="24px"
                    fill="#e8eaed">
                    <path d="m313-480 155 156q11 11 11.5 27.5T468-268q-11 11-28 11t-28-11L228-452q-6-6-8.5-13t-2.5-15q0-8 2.5-15t8.5-13l184-184q11-11 27.5-11.5T468-692q11 11 11 28t-11 28L313-480Zm264 0 155 156q11 11 11.5 27.5T732-268q-11 11-28 11t-28-11L492-452q-6-6-8.5-13t-2.5-15q0-8 2.5-15t8.5-13l184-184q11-11 27.5-11.5T732-692q11 11 11 28t-11 28L577-480Z" />
                </svg>
            </button>
        </li>

        <!-- Dashboard -->
        <li class="<?= (strpos($currentPage, '/users/dashboard.php') !== false) ? 'active' : '' ?>">
            <a href="../users/dashboard.php">
                <svg xmlns="http://www.w3.org/2000/svg"
                    height="24px" viewBox="0 -960 960 960" width="24px"
                    fill="#e3e3e3">
                    <path d="M520-600v-240h320v240H520ZM120-440v-400h320v400H120Zm400 320v-400h320v400H520ZM120-120v-240h320v240H120Zm80-400h160v-240H20OTH520ZM12０-1２０v-２４０h３２０v２４０H1２０Zm８０-４００h１６０v-２４０H２００v２４０Zm４００ ４００h１６０v-２４０H６００v２４０Zm０-５６０h１６０v-８０H６００v８０ZM２００-２００h１６０v-８₀H２₀₀v８₀Zm₀-６４₀v２４₀-２４₀Zm４₀₀ ８₀v-８₀ ８₀ZM２₀₀-２８₀v８₀-８₀Zm４₀₀-４₀Z" />
                </svg>
                <span>Dashboard</span>
            </a>
        </li>

        <!-- List Dropdown -->
        <li>
            <button onclick="toggleSubMenu(this)"
                class="dropdown-btn <?= (strpos($currentPage, '/users/list.php') !== false) ? 'active' : '' ?>">

                <!-- List Icon -->
                <svg xmlns="http://www.w3.org/2000/svg"
                    height="24px" viewBox="0 -960 960 960" width="24px"
                    fill="#e3e3e3">
                    <path d="M320-240h480v-80H320v80Zm0-200h480v-80H320v80Zm0-200h480v-80H320v80ZM160-240q17 0 28.5-11.5T200-280q0-17-11.5-28.5T160-320q-17 0-28.5 11.5T120-280q0 17 11.5 28.5T160-240Zm0-200q17 0 28.5-11.5T200-480q0-17-11.5-28.5T160-520q-17 0-28.5 11.5T120-480q0 17 11.5 28.5T160-440Zm0-200q17 0 28.5-11.5T200-680q0-17-11.5-28.5T160-720q-17 0-28.5 11.5T120-680q0 17 11.5 28.5T160-640Z" />
                </svg>

                <span>List</span>

                <!-- Dropdown Arrow -->
                <svg xmlns="http://www.w3.org/2000/svg"
                    height="24px" viewBox="0 -960 960 960" width="24px"
                    fill="#e8eaed">
                    <path d="M480-361q-8 0-15-2.5t-13-8.5L268-556q-11-11-11-28t11-28q11-11 28-11t28 11l156 156 156-156q11-11 28-11t28 11q11 11 11 28t-11 28L508-372q-6 6-13 8.5t-15 2.5Z" />
                </svg>
            </button>

            <ul class="sub-menu">
                <div>
                    <li>
                        <a href="../users/list.php">View List</a>
                    </li>
                </div>
            </ul>
            <ul class="sub-menu">
                <div>
                    <li>
                        <a href="../users/edit.php">Edit List</a>
                    </li>
                </div>
            </ul>
            <ul class="sub-menu">
                <div>
                    <li>
                        <a href="../users/delete.php">Delete List</a>
                    </li>
                </div>
            </ul>
        </li>




        <!-- Account Dropdown -->
        <li>
            <button onclick="toggleSubMenu(this)"
                class="dropdown-btn <?= (strpos($currentPage, '/users/account.php') !== false) ? 'active' : '' ?>">

                <!-- Account Icon -->
                <svg xmlns="http://www.w3.org/2000/svg"
                    height="24px" viewBox="0 -960 960 960" width="24px"
                    fill="#e3e3e3">
                    <path d="M234-276q51-39 114-61.5T480-360q69 0 132 22.5T726-276q35-41 54.5-93T800-480q0-133-93.5-226.5T480-800q-133 0-226.5 93.5T160-480q0 59 19.5 111t54.5 93Zm246-164q-59 0-99.5-40.5T340-580q0-59 40.5-99.5T480-720q59 0 99.5 40.5T620-580q0 59-40.5 99.5T480-440Zm0 360q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q53 0 100-15.5t86-44.5q-39-29-86-44.5T480-280q-53 0-100 15.5T294-220q39 29 86 44.5T480-160Zm0-360q26 0 43-17t17-43q0-26-17-43t-43-17q-26 0-43 17t-17 43q0 26 17 43t43 17Zm0-60Zm0 360Z" />
                </svg>

                <span>Account</span>

                <!-- Dropdown Arrow -->
                <svg xmlns="http://www.w3.org/2000/svg"
                    height="24px" viewBox="0 -960 960 960" width="24px"
                    fill="#e8eaed">
                    <path d="M480-361q-8 0-15-2.5t-13-8.5L268-556q-11-11-11-28t11-28q11-11 28-11t28 11l156 156 156-156q11-11 28-11t28 11q11 11 11 28t-11 28L508-372q-6 6-13 8.5t-15 2.5Z" />
                </svg>
            </button>

            <!-- Account Submenu -->
            <ul class="sub-menu">
                <div>
                    <li>
                        <a href="../users/account.php">View Account</a>
                    </li>
                </div>
            </ul>
        </li>

        <!-- Settings -->
        <li class="<?= (strpos($currentPage, '/users/settings.php') !== false) ? 'active' : '' ?>">
            <a href="../users/settings.php">
                <svg xmlns="http://www.w3.org/2000/svg"
                    height="24px" viewBox="0 -960 960 960" width="24px"
                    fill="#e3e3e3">
                    <path d="m370-80-16-128q-13-5-24.5-12T307-235l-119 50L78-375l103-78q-1-7-1-13.5v-27q0-6.5 1-13.5L78-585l110-190 119 50q11-8 23-15t24-12l16-128h220l16 128q13 5 24.5 12t22.5 15l119-50 110 190-103 78q1 7 1 13.5v27q0 6.5-1 13.5l103 78-110 190-119-50q-11 8-23 15t-24 12L590-80H370Zm70-80h80l14-106q31-8 57.5-23.5T639-328l99 41 40-68-86-65q5-14 7-29t2-31q0-16-2-31t-7-29l86-65-40-68-99 41q-21-23-47.5-38.5T534-694l-14-106h-80l-14 106q-31 8-57.5 23.5T321-632l-99-41-40 68 86 65q-5 14-7 29t-2 31q0 16 2 31t7 29l-86 65 40 68 99-41q21 23 47.5 38.5T426-266l14 106Zm40-180q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35Zm0-120Z" />
                </svg>
                <span>Settings</span>
            </a>
        </li>

        <!-- Logout -->
        <li>
            <a href="../handlers/logout.php">
                <svg xmlns="http://www.w3.org/2000/svg"
                    height="24px" viewBox="0 -960 960 960" width="24px"
                    fill="#e3e3e3">
                    <path d="M200-120q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h280v80H200v560h280v80H200Zm440-160-55-58 102-102H360v-80h327L585-622l55-58 200 200-200 200Z" />
                </svg>
                <span>Log Out</span>
            </a>
        </li>
    </ul>
</nav>