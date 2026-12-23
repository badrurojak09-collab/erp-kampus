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

const siapkanTabelGulir = () => {
    const pembungkus = Array.from(document.querySelectorAll('.overflow-x-auto')).filter((elemen) =>
        elemen.querySelector(':scope > table'),
    );

    if (pembungkus.length === 0) {
        return;
    }

    const atur = () => {
        pembungkus.forEach((elemen) => {
            const bisaDigeser = elemen.scrollWidth > elemen.clientWidth + 1;
            const tetangga = elemen.previousElementSibling;
            const petunjuk = tetangga && tetangga.matches('.tabel-petunjuk') ? tetangga : null;
            if (petunjuk && !petunjuk.hasAttribute('data-petunjuk-tabel')) {
                petunjuk.setAttribute('data-petunjuk-tabel', '');
            }

            elemen.classList.toggle('tabel-bisa-digeser', bisaDigeser);

            if (bisaDigeser) {
                elemen.setAttribute('tabindex', '0');
                elemen.setAttribute('role', 'region');
                elemen.setAttribute('aria-label', 'Tabel dapat digeser ke samping');

                if (!petunjuk) {
                    const baru = document.createElement('p');
                    baru.className = 'tabel-petunjuk';
                    baru.setAttribute('data-petunjuk-tabel', '');
                    baru.textContent = 'Geser tabel ke samping untuk melihat kolom lainnya.';
                    elemen.insertAdjacentElement('beforebegin', baru);
                }
            } else {
                elemen.removeAttribute('tabindex');
                elemen.removeAttribute('role');
                elemen.removeAttribute('aria-label');

                if (petunjuk) {
                    petunjuk.remove();
                }
            }
        });
    };

    let bingkai = null;
    const jadwalkan = () => {
        if (bingkai !== null) {
            cancelAnimationFrame(bingkai);
        }
        bingkai = requestAnimationFrame(atur);
    };

    atur();
    window.addEventListener('resize', jadwalkan);
};

const siapkanLandingPublik = () => {
    const nav = document.querySelector('[data-compro-nav]');
 
    if (nav) {
        const aturScroll = () => {
            nav.classList.toggle('is-scrolled', window.scrollY > 18);
        };
 
        aturScroll();
        window.addEventListener('scroll', aturScroll, { passive: true });
    }
 
    const drawer = document.getElementById('compro-drawer');
    const backdrop = document.getElementById('compro-drawer-latar');
    const tombolDrawer = document.querySelectorAll('[data-compro-drawer-toggle]');
 
    if (drawer) {
        const lebarDesktop = () => window.matchMedia('(min-width: 1024px)').matches;
 
        const aturDrawer = (terbuka) => {
            drawer.classList.toggle('translate-x-full', !terbuka);
            drawer.classList.toggle('translate-x-0', terbuka);
            drawer.inert = !terbuka;
            drawer.setAttribute('aria-hidden', terbuka ? 'false' : 'true');
 
            if (backdrop) {
                backdrop.classList.toggle('hidden', !terbuka);
            }
 
            document.body.classList.toggle('overflow-hidden', terbuka && !lebarDesktop());
 
            tombolDrawer.forEach((el) => {
                el.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            });
        };
 
        tombolDrawer.forEach((el) => {
            el.addEventListener('click', () => {
                const terbuka = drawer.classList.contains('translate-x-full');
                aturDrawer(terbuka);
            });
        });
 
        document.querySelectorAll('[data-compro-drawer-close]').forEach((el) => {
            el.addEventListener('click', () => aturDrawer(false));
        });
 
        drawer.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => aturDrawer(false));
        });
 
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !drawer.classList.contains('translate-x-full')) {
                aturDrawer(false);
            }
        });
 
        window.addEventListener('resize', () => {
            if (lebarDesktop()) {
                aturDrawer(false);
            }
        });
 
        aturDrawer(false);
    }
 
    const tombolFilter = document.querySelectorAll('[data-prodi-filter]');
    const kartuProdi = document.querySelectorAll('[data-prodi-card]');
 
    if (tombolFilter.length > 0 && kartuProdi.length > 0) {
        tombolFilter.forEach((tombol) => {
            tombol.addEventListener('click', () => {
                const jenjang = tombol.getAttribute('data-prodi-filter') || 'semua';
 
                tombolFilter.forEach((btn) => {
                    const aktif = btn === tombol;
                    btn.classList.toggle('is-active', aktif);
                    btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                });
 
                kartuProdi.forEach((kartu) => {
                    const cocok = jenjang === 'semua' || kartu.getAttribute('data-jenjang') === jenjang;
                    kartu.classList.toggle('hidden', !cocok);
                });
            });
        });
    }
 
    const elemenReveal = document.querySelectorAll('.compro-reveal');
 
    if (elemenReveal.length > 0) {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            elemenReveal.forEach((el) => el.classList.add('is-visible'));
        } else {
            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                },
                { threshold: 0.12, rootMargin: '0px 0px -32px 0px' },
            );
 
            elemenReveal.forEach((el) => observer.observe(el));
        }
    }
};
 
const mulai = () => {
    siapkanGrupMenu();
    siapkanMenu();
    siapkanTabelGulir();
    siapkanLandingPublik();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mulai);
} else {
    mulai();
}
