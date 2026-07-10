document.addEventListener('DOMContentLoaded', () => {
    // 1. Create a beautiful premium loading bar at the top of the page
    let progressBar = document.getElementById('spa-loading-bar');
    if (!progressBar) {
        progressBar = document.createElement('div');
        progressBar.id = 'spa-loading-bar';
        progressBar.style.position = 'fixed';
        progressBar.style.top = '0';
        progressBar.style.left = '0';
        progressBar.style.width = '0%';
        progressBar.style.height = '3px';
        progressBar.style.background = 'linear-gradient(90deg, #818cf8 0%, #c084fc 50%, #f472b6 100%)';
        progressBar.style.zIndex = '99999';
        progressBar.style.transition = 'width 0.4s ease, opacity 0.4s ease';
        progressBar.style.opacity = '0';
        document.body.appendChild(progressBar);
    }

    function showLoading() {
        progressBar.style.opacity = '1';
        progressBar.style.width = '10%';
        setTimeout(() => {
            if (progressBar.style.opacity === '1') {
                progressBar.style.width = '70%';
            }
        }, 80);
    }

    function finishLoading() {
        progressBar.style.width = '100%';
        setTimeout(() => {
            progressBar.style.opacity = '0';
            setTimeout(() => {
                progressBar.style.width = '0%';
            }, 400);
        }, 200);
    }

    // 2. Load page function
    function loadPage(url, pushState = true) {
        showLoading();
        
        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                // Update page title
                if (doc.title) {
                    document.title = doc.title;
                }

                // Swap main content
                const currentMain = document.querySelector('main');
                const newMain = doc.querySelector('main');
                if (currentMain && newMain) {
                    currentMain.innerHTML = newMain.innerHTML;
                    currentMain.className = newMain.className;
                } else if (newMain) {
                    const container = document.querySelector('body > div') || document.body;
                    container.appendChild(newMain);
                }

                // Swap header user stats dynamically if present
                const currentHeaderStats = document.querySelector('header .text-center');
                const newHeaderStats = doc.querySelector('header .text-center');
                if (currentHeaderStats && newHeaderStats) {
                    currentHeaderStats.innerHTML = newHeaderStats.innerHTML;
                }

                // Update active navigation state in bottom navbar & sidebar
                updateNavigationStates(url);

                // Run scripts in the fetched page
                const scripts = doc.querySelectorAll('script');
                scripts.forEach(oldScript => {
                    if (oldScript.src && oldScript.src.includes('spa-navigation')) return;
                    
                    const newScript = document.createElement('script');
                    Array.from(oldScript.attributes).forEach(attr => {
                        newScript.setAttribute(attr.name, attr.value);
                    });
                    newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                    document.body.appendChild(newScript);
                    newScript.remove();
                });

                // Scroll to top
                window.scrollTo({ top: 0, behavior: 'smooth' });

                // Push history state if requested
                if (pushState) {
                    history.pushState({ url }, '', url);
                }

                // Close drawers if open
                const sidebar = document.getElementById('sidebar-drawer');
                if (sidebar) sidebar.classList.add('hidden');
                const notifDrawer = document.getElementById('notif-drawer');
                if (notifDrawer) notifDrawer.classList.add('hidden');

                finishLoading();

                // Re-bind listeners for newly loaded elements
                bindLinkListeners();
            })
            .catch(error => {
                console.error('SPA load page error:', error);
                window.location.href = url;
            });
    }

    // Function to update active link styling dynamically
    function updateNavigationStates(url) {
        const path = new URL(url, window.location.origin).pathname;
        
        const navLinks = document.querySelectorAll('nav a, aside a');
        navLinks.forEach(link => {
            if (!link.href) return;
            const linkPath = new URL(link.href).pathname;
            
            if (path === linkPath || (path === '/' && linkPath === '/dashboard') || (path === '/index.php' && linkPath === '/dashboard')) {
                link.classList.add('text-primary', 'scale-110', 'active');
                link.classList.remove('text-muted-foreground');
            } else {
                link.classList.remove('text-primary', 'scale-110', 'active');
                link.classList.add('text-muted-foreground');
            }
        });
    }

    // 3. Hijack click events
    function bindLinkListeners() {
        document.querySelectorAll('a').forEach(link => {
            const href = link.getAttribute('href');
            if (!href) return;
            
            if (href.startsWith('http') && !href.startsWith(window.location.origin)) return;
            if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
            if (link.getAttribute('target') === '_blank') return;
            if (link.getAttribute('download') !== null) return;
            
            if (link.dataset.spaBound) return;
            link.dataset.spaBound = 'true';

            link.addEventListener('click', event => {
                event.preventDefault();
                const targetUrl = link.href;
                loadPage(targetUrl);
            });
        });
    }

    // 4. Handle popstate (Back/Forward browser buttons)
    window.addEventListener('popstate', event => {
        const url = event.state && event.state.url ? event.state.url : window.location.href;
        loadPage(url, false);
    });

    // 5. Initial binding
    bindLinkListeners();
    history.replaceState({ url: window.location.href }, '', window.location.href);
});
