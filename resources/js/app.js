const siapkanGrupMenu = () => {
    document.querySelectorAll('[data-menu-group-toggle]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const panel = document.getElementById(tombol.getAttribute('aria-controls'));

            if (!panel) {
                return;
            }

            const terbuka = tombol.getAttribute('aria-expanded') === 'true';

            tombol.setAttribute('aria-expanded', terbuka ? 'false' : 'true');
            panel.classList.toggle('hidden', terbuka);
        });
    });
};

const siapkanMenu = () => {
    const sidebar = document.getElementById('menu-samping');
    const latar = document.getElementById('menu-latar');
    const tombol = document.querySelectorAll('[data-menu-toggle]');

    if (!sidebar) {
        return;
    }

    const lebarDesktop = () => window.matchMedia('(min-width: 1024px)').matches;

    const aturMenu = (terbuka) => {
        const desktop = lebarDesktop();

        sidebar.classList.toggle('-translate-x-full', !terbuka);
        sidebar.classList.toggle('translate-x-0', terbuka);
        sidebar.inert = !desktop && !terbuka;
        sidebar.setAttribute('aria-hidden', !desktop && !terbuka ? 'true' : 'false');

        if (latar) {
            latar.classList.toggle('hidden', !terbuka);
        }

        document.body.classList.toggle('overflow-hidden', terbuka && !desktop);

        tombol.forEach((elemen) => {
            elemen.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        });
    };

    tombol.forEach((elemen) => {
        elemen.addEventListener('click', () => {
            const terbuka = sidebar.classList.contains('-translate-x-full');
            aturMenu(terbuka);
        });
    });

    document.querySelectorAll('[data-menu-close]').forEach((elemen) => {
        elemen.addEventListener('click', () => aturMenu(false));
    });

    sidebar.querySelectorAll('a').forEach((tautan) => {
        tautan.addEventListener('click', () => {
            if (!lebarDesktop()) {
                aturMenu(false);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !sidebar.classList.contains('-translate-x-full')) {
            aturMenu(false);
        }
    });

    window.addEventListener('resize', () => {
        if (lebarDesktop()) {
            aturMenu(false);
        }
    });

    aturMenu(false);
};

const mulai = () => {
    siapkanGrupMenu();
    siapkanMenu();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mulai);
} else {
    mulai();
}
