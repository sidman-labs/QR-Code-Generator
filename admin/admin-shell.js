(function () {
    document.body.classList.add('admin-shell-active');
    var pageName = document.title.replace(/\s-\s.*$/, '').trim() || 'Admin';
    var current = location.pathname.split('/').pop() || 'index.php';
    var navItems = [
        ['index.php','fa-house','Dashboard'],
        ['settings.php','fa-gear','Settings'],
        ['seo.php','fa-magnifying-glass','SEO'],
        ['analytics.php','fa-chart-column','Analytics'],
        ['file-manager.php','fa-folder-open','Files'],
        ['popup-settings.php','fa-window-restore','Popups'],
        ['ad-settings.php','fa-bullhorn','Ads'],
        ['../setup_admin.php','fa-user-shield','Admins']
    ];
    var sidebar = document.createElement('aside');
    sidebar.className = 'admin-shell-sidebar';
    sidebar.id = 'adminShellSidebar';
    sidebar.innerHTML =
        '<div class="admin-shell-brand"><span class="admin-shell-brand-icon"><i class="fas fa-qrcode"></i></span><div><strong>QR Code Generator</strong><small>Admin Panel</small></div></div>' +
        '<nav class="admin-shell-nav" aria-label="Admin navigation"><div class="admin-shell-label">Menu</div>' +
        navItems.map(function (item) {
            var active = item[0] === current ? ' active' : '';
            return '<a class="admin-shell-link' + active + '" href="' + item[0] + '"><i class="fas ' + item[1] + '"></i><span>' + item[2] + '</span></a>';
        }).join('') +
        '<a class="admin-shell-link" href="../index.php" target="_blank" rel="noopener"><i class="fas fa-globe"></i><span>View Site</span></a></nav>' +
        '<div class="admin-shell-user">Logged in as<strong id="adminShellUsername">Administrator</strong><a href="logout.php"><i class="fas fa-right-from-bracket"></i> Logout</a></div>';
    var topbar = document.createElement('header');
    topbar.className = 'admin-shell-topbar';
    topbar.innerHTML = '<button type="button" class="admin-shell-menu-button" id="adminShellMenu" aria-label="Open menu"><i class="fas fa-bars"></i></button><div class="admin-shell-topbar-title">' + pageName + '</div><div class="admin-shell-topbar-actions"><a class="admin-shell-view-site" href="../index.php" target="_blank" rel="noopener"><i class="fas fa-globe"></i> View Site</a></div>';
    var overlay = document.createElement('div');
    overlay.className = 'admin-shell-overlay';
    overlay.id = 'adminShellOverlay';
    document.body.insertBefore(sidebar, document.body.firstChild);
    document.body.insertBefore(topbar, document.body.firstChild);
    document.body.insertBefore(overlay, document.body.firstChild);

    var existingHeader = document.querySelector('.admin-header');
    if (existingHeader) existingHeader.style.display = 'none';
    var existingUser = document.querySelector('.admin-user span');
    if (existingUser) {
        var usernameNode = document.getElementById('adminShellUsername');
        if (usernameNode) usernameNode.textContent = existingUser.textContent.replace(/^Welcome,\s*/i, '');
    }

    var content = document.createElement('div');
    content.className = 'admin-shell-content';
    var footer = document.createElement('footer');
    footer.className = 'admin-shell-footer';
    footer.innerHTML = '<strong>QR Code Generator</strong> &copy; ' + new Date().getFullYear() + ' SidMan Solution';
    var existingMain = document.querySelector('.container') || document.querySelector('.shell') || document.querySelector('main');
    if (existingMain) {
        existingMain.parentNode.insertBefore(content, existingMain);
        content.appendChild(existingMain);
        content.appendChild(footer);
    } else {
        document.body.appendChild(content);
        content.appendChild(footer);
    }

    var menu = document.getElementById('adminShellMenu');
    var sidebarNode = sidebar;
    var overlayNode = overlay;
    function openMenu() { sidebarNode.classList.add('open'); overlayNode.classList.add('open'); }
    function closeMenu() { sidebarNode.classList.remove('open'); overlayNode.classList.remove('open'); }
    if (menu) menu.addEventListener('click', openMenu);
    overlayNode.addEventListener('click', closeMenu);
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') closeMenu(); });
})();
