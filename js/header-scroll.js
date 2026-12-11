function inisialisasiHeaderScroll() {
    const header = document.querySelector('body > header');
    if (!header) return;

    const batasSelisih = 8;
    const zonaAtasKursor = 48;
    const jedaSembunyi = 2000;
    let posisiTerakhir = Math.max(window.scrollY, 0);
    let sedangDijadwalkan = false;
    let kursorDiAtas = false;
    let pengaturWaktu = null;

    function diPuncakHalaman() {
        return Math.max(window.scrollY, 0) <= header.offsetHeight + 24;
    }

    function batalkanJadwalSembunyi() {
        if (pengaturWaktu !== null) {
            window.clearTimeout(pengaturWaktu);
            pengaturWaktu = null;
        }
    }

    function sembunyikanHeader() {
        batalkanJadwalSembunyi();
        if (diPuncakHalaman() || kursorDiAtas || header.matches(':focus-within')) return;
        header.classList.add('header-tersembunyi');
    }

    function jadwalkanSembunyi() {
        batalkanJadwalSembunyi();
        if (diPuncakHalaman() || kursorDiAtas || header.classList.contains('header-tersembunyi')) return;
        pengaturWaktu = window.setTimeout(sembunyikanHeader, jedaSembunyi);
    }

    function tampilkanHeader(otomatisSembunyi) {
        header.classList.remove('header-tersembunyi');
        if (otomatisSembunyi && !diPuncakHalaman() && !kursorDiAtas) {
            jadwalkanSembunyi();
        } else {
            batalkanJadwalSembunyi();
        }
    }

    function perbaruiHeader() {
        sedangDijadwalkan = false;
        const posisiSekarang = Math.max(window.scrollY, 0);

        if (diPuncakHalaman()) {
            tampilkanHeader(false);
            posisiTerakhir = posisiSekarang;
            return;
        }

        const selisih = posisiSekarang - posisiTerakhir;
        if (Math.abs(selisih) < batasSelisih) return;

        if (selisih > 0 && !kursorDiAtas) {
            sembunyikanHeader();
        } else if (selisih < 0) {
            tampilkanHeader(true);
        }

        posisiTerakhir = posisiSekarang;
    }

    window.addEventListener('scroll', () => {
        if (sedangDijadwalkan) return;
        sedangDijadwalkan = true;
        window.requestAnimationFrame(perbaruiHeader);
    }, { passive: true });

    document.addEventListener('mousemove', (peristiwa) => {
        const tinggiAktif = header.classList.contains('header-tersembunyi')
            ? zonaAtasKursor
            : header.offsetHeight;
        const diAtasSekarang = peristiwa.clientY <= tinggiAktif;

        if (diAtasSekarang) {
            kursorDiAtas = true;
            tampilkanHeader(false);
        } else if (kursorDiAtas) {
            kursorDiAtas = false;
            jadwalkanSembunyi();
        }
    }, { passive: true });

    document.addEventListener('mouseleave', () => {
        if (!kursorDiAtas) return;
        kursorDiAtas = false;
        jadwalkanSembunyi();
    });

    header.addEventListener('focusin', () => {
        tampilkanHeader(false);
    });

    header.addEventListener('focusout', () => {
        window.requestAnimationFrame(() => {
            if (!header.matches(':focus-within')) jadwalkanSembunyi();
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inisialisasiHeaderScroll);
} else {
    inisialisasiHeaderScroll();
}
