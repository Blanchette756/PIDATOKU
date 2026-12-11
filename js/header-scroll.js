function inisialisasiHeaderScroll() {
    const header = document.querySelector('body > header');
    if (!header) return;

    const batasSelisih = 8;
    const zonaAtasKursor = 48;
    let posisiTerakhir = Math.max(window.scrollY, 0);
    let sedangDijadwalkan = false;
    let kursorDiAtas = false;

    function perbaruiHeader() {
        sedangDijadwalkan = false;
        const posisiSekarang = Math.max(window.scrollY, 0);
        const ambangHeader = header.offsetHeight + 24;

        if (posisiSekarang <= ambangHeader) {
            header.classList.remove('header-tersembunyi');
            posisiTerakhir = posisiSekarang;
            return;
        }

        const selisih = posisiSekarang - posisiTerakhir;
        if (Math.abs(selisih) < batasSelisih) return;

        if (selisih > 0 && !kursorDiAtas) {
            header.classList.add('header-tersembunyi');
        } else if (selisih < 0) {
            header.classList.remove('header-tersembunyi');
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
        kursorDiAtas = peristiwa.clientY <= tinggiAktif;
        if (kursorDiAtas) {
            header.classList.remove('header-tersembunyi');
        }
    }, { passive: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inisialisasiHeaderScroll);
} else {
    inisialisasiHeaderScroll();
}
