// Command Palette logic for KeySprint
(function() {
    const themes = [
        {
            id: 'forest-terminal',
            name: 'forest terminal',
            colors: ['#1B2A22', '#24372C', '#74C69D', '#F4D35E'],
            css: {
                '--bg-color': '#1B2A22',
                '--card-bg': '#24372C',
                '--text-color': '#E6F2E8',
                '--sub-color': '#9CB8A5',
                '--accent-color': '#74C69D',
                '--secondary-accent': '#F4D35E',
                '--border-color': '#355142',
                '--success-color': '#74C69D',
                '--warning-color': '#F4D35E',
                '--error-color': '#E76F51'
            }
        },
        {
            id: 'moss-cream',
            name: 'moss & cream',
            colors: ['#F4F1E8', '#E8E3D8', '#6A8D73', '#D7B26D'],
            css: {
                '--bg-color': '#F4F1E8',
                '--card-bg': '#E8E3D8',
                '--text-color': '#2F3E34',
                '--sub-color': '#6F786F',
                '--accent-color': '#6A8D73',
                '--secondary-accent': '#D7B26D',
                '--border-color': '#D2CCC0',
                '--success-color': '#6A8D73',
                '--warning-color': '#D7B26D',
                '--error-color': '#B65A5A'
            }
        },
        {
            id: 'midnight-indigo',
            name: 'midnight indigo',
            colors: ['#1A1D29', '#252A3A', '#8B5CF6', '#3DD9B4'],
            css: {
                '--bg-color': '#1A1D29',
                '--card-bg': '#252A3A',
                '--text-color': '#E5E7EB',
                '--sub-color': '#9CA3AF',
                '--accent-color': '#8B5CF6',
                '--secondary-accent': '#3DD9B4',
                '--border-color': '#343A4E',
                '--success-color': '#3DD9B4',
                '--warning-color': '#FACC15',
                '--error-color': '#F87171'
            }
        },
        {
            id: 'coffee-house',
            name: 'coffee house',
            colors: ['#F2ECE4', '#E4D8C8', '#A97155', '#E5B769'],
            css: {
                '--bg-color': '#F2ECE4',
                '--card-bg': '#E4D8C8',
                '--text-color': '#4A3626',
                '--sub-color': '#8C7460',
                '--accent-color': '#A97155',
                '--secondary-accent': '#E5B769',
                '--border-color': '#D8C7B5',
                '--success-color': '#7D9D6C',
                '--warning-color': '#E5B769',
                '--error-color': '#C15C5C'
            }
        },
        {
            id: 'arctic-mist',
            name: 'arctic mist',
            colors: ['#F5F7FA', '#FFFFFF', '#4F8EF7', '#6DD3CE'],
            css: {
                '--bg-color': '#F5F7FA',
                '--card-bg': '#FFFFFF',
                '--text-color': '#1F2937',
                '--sub-color': '#6B7280',
                '--accent-color': '#4F8EF7',
                '--secondary-accent': '#6DD3CE',
                '--border-color': '#D9E2EC',
                '--success-color': '#6DD3CE',
                '--warning-color': '#F4B942',
                '--error-color': '#E0565B'
            }
        },
        {
            id: 'sakura',
            name: 'sakura',
            colors: ['#FAF7F6', '#F1ECEB', '#E58DA7', '#B784F7'],
            css: {
                '--bg-color': '#FAF7F6',
                '--card-bg': '#F1ECEB',
                '--text-color': '#4B4453',
                '--sub-color': '#8A7D8D',
                '--accent-color': '#E58DA7',
                '--secondary-accent': '#B784F7',
                '--border-color': '#DDD4D4',
                '--success-color': '#8BC34A',
                '--warning-color': '#FBC02D',
                '--error-color': '#D65A73'
            }
        },
        {
            id: 'sunset-clay',
            name: 'sunset clay',
            colors: ['#F6EFE7', '#E8D9C8', '#D97757', '#F0B45D'],
            css: {
                '--bg-color': '#F6EFE7',
                '--card-bg': '#E8D9C8',
                '--text-color': '#47352D',
                '--sub-color': '#8C7566',
                '--accent-color': '#D97757',
                '--secondary-accent': '#F0B45D',
                '--border-color': '#DCC8B5',
                '--success-color': '#6A994E',
                '--warning-color': '#F0B45D',
                '--error-color': '#C85555'
            }
        },
        {
            id: 'cosmic-lavender',
            name: 'cosmic lavender',
            colors: ['#17151F', '#22202C', '#B388FF', '#7EE8C7'],
            css: {
                '--bg-color': '#17151F',
                '--card-bg': '#22202C',
                '--text-color': '#F3F4F6',
                '--sub-color': '#A5A3B8',
                '--accent-color': '#B388FF',
                '--secondary-accent': '#7EE8C7',
                '--border-color': '#343047',
                '--success-color': '#7EE8C7',
                '--warning-color': '#FFD166',
                '--error-color': '#FF7B7B'
            }
        }
    ];

    let isOpen = false;
    let activeIndex = 0;
    let filteredThemes = [];

    // DOM Elements
    let backdrop, container, searchInput, listContainer;

    document.addEventListener('DOMContentLoaded', () => {
        backdrop = document.getElementById('palette-backdrop');
        container = document.getElementById('palette-container');
        searchInput = document.getElementById('palette-search');
        listContainer = document.getElementById('palette-list');

        // Always check if there's a theme selection grid to populate
        initThemeGrid();

        if (!backdrop || !searchInput || !listContainer) return;

        // Search Input Listeners
        searchInput.addEventListener('input', handleSearch);
        searchInput.addEventListener('keydown', handleKeyNavigation);

        // Click outside to close
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) closePalette();
        });
    });

    // Global Key Listener
    window.addEventListener('keydown', (e) => {
        const isTestActive = (typeof testActive !== 'undefined') && testActive;
        const key = e.key;

        // Open palette with Ctrl+Shift+P
        if ((e.ctrlKey || e.metaKey) && e.shiftKey && key.toLowerCase() === 'p') {
            e.preventDefault();
            togglePalette();
            return;
        }

        // Open/Close/Restart with Escape
        if (key === 'Escape') {
            if (isOpen) {
                closePalette();
                e.preventDefault();
            } else if (!isTestActive) {
                // If test is not active, Esc opens command palette
                openPalette();
                e.preventDefault();
            }
            // If test is active, Esc will be captured by typing.js to restart test.
        }
    });

    function togglePalette() {
        if (isOpen) closePalette();
        else openPalette();
    }

    function openPalette() {
        if (!backdrop) return;
        isOpen = true;
        backdrop.classList.add('show');
        searchInput.value = '';
        activeIndex = 0;
        
        // Filter and Render
        filterThemes();
        
        // Focus input
        setTimeout(() => {
            searchInput.focus();
        }, 50);
    }

    function closePalette() {
        if (!backdrop) return;
        isOpen = false;
        backdrop.classList.remove('show');
        searchInput.blur();

        // Restore focus to typing page input if present
        if (typeof focusInput === 'function') {
            focusInput();
        }
    }

    function filterThemes() {
        const filter = searchInput.value.toLowerCase().trim();
        filteredThemes = themes.filter(t => t.name.toLowerCase().includes(filter));
        
        // Find current theme index to make it active initially
        const currentThemeId = localStorage.getItem('keysprint-theme') || 'forest-terminal';
        const foundIndex = filteredThemes.findIndex(t => t.id === currentThemeId);
        if (foundIndex !== -1 && filter === '') {
            activeIndex = foundIndex;
        } else {
            activeIndex = 0;
        }

        renderThemes();
    }

    function renderThemes() {
        listContainer.innerHTML = '';
        const currentThemeId = localStorage.getItem('keysprint-theme') || 'forest-terminal';

        if (filteredThemes.length === 0) {
            listContainer.innerHTML = '<div class="text-center text-sub py-3">No themes match your search</div>';
            return;
        }

        filteredThemes.forEach((theme, index) => {
            const item = document.createElement('div');
            item.className = 'palette-item';
            if (index === activeIndex) item.classList.add('active-item');
            if (theme.id === currentThemeId) item.classList.add('selected-item');

            item.innerHTML = `
                <div class="palette-item-left">
                    <i class="bi bi-check-lg palette-check-icon"></i>
                    <span>${theme.name}</span>
                </div>
                <div class="palette-color-preview">
                    <span class="color-dot" style="background-color: ${theme.colors[0]}"></span>
                    <span class="color-dot" style="background-color: ${theme.colors[1]}"></span>
                    <span class="color-dot" style="background-color: ${theme.colors[2]}"></span>
                </div>
            `;

            // Click listener
            item.addEventListener('click', () => {
                selectTheme(theme.id);
            });

            listContainer.appendChild(item);
        });

        // Scroll active item into view
        const activeEl = listContainer.children[activeIndex];
        if (activeEl) {
            activeEl.scrollIntoView({ block: 'nearest' });
        }
    }

    function handleSearch() {
        filterThemes();
    }

    function handleKeyNavigation(e) {
        if (filteredThemes.length === 0) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = (activeIndex + 1) % filteredThemes.length;
            renderThemes();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = (activeIndex - 1 + filteredThemes.length) % filteredThemes.length;
            renderThemes();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const selectedTheme = filteredThemes[activeIndex];
            if (selectedTheme) {
                selectTheme(selectedTheme.id);
            }
        }
    }

    function selectTheme(themeId) {
        const theme = themes.find(t => t.id === themeId);
        if (!theme) return;

        localStorage.setItem('keysprint-theme', themeId);

        // Apply styles to document element
        for (const [key, val] of Object.entries(theme.css)) {
            document.documentElement.style.setProperty(key, val);
        }

        // Save theme in DB if user is logged in
        fetch('save_theme.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ theme: themeId })
        }).catch(err => console.error("Error saving theme to DB:", err));

        // Re-render to update selected indicators
        renderThemes();
        initThemeGrid();

        // Broadcast event
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: theme }));

        // Close palette
        setTimeout(closePalette, 100);
    }

    function initThemeGrid() {
        const grid = document.getElementById('theme-selection-grid');
        if (!grid) return;

        grid.innerHTML = '';
        const currentThemeId = localStorage.getItem('keysprint-theme') || 'forest-terminal';

        themes.forEach(theme => {
            const btn = document.createElement('div');
            btn.className = 'theme-btn';
            if (theme.id === currentThemeId) {
                btn.classList.add('active-theme');
            }
            btn.setAttribute('data-theme-id', theme.id);

            btn.innerHTML = `
                <div class="theme-btn-meta">
                    <span class="theme-btn-name">${theme.name}</span>
                    <i class="bi bi-circle-fill selected-dot ${theme.id === currentThemeId ? '' : 'd-none'}"></i>
                </div>
                <div class="theme-btn-colors">
                    <span class="color-dot" style="background-color: ${theme.colors[0]}" title="Background"></span>
                    <span class="color-dot" style="background-color: ${theme.colors[1]}" title="Surface"></span>
                    <span class="color-dot" style="background-color: ${theme.colors[2]}" title="Primary Accent"></span>
                    <span class="color-dot" style="background-color: ${theme.colors[3] || theme.colors[2]}" title="Secondary Accent"></span>
                </div>
            `;

            btn.addEventListener('click', () => {
                selectTheme(theme.id);
            });

            grid.appendChild(btn);
        });
    }

    // Expose functions globally for click triggers
    window.openPalette = openPalette;
    window.closePalette = closePalette;
    window.initThemeGrid = initThemeGrid;
})();
