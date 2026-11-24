<?php
declare(strict_types=1);

final class KategoriPidato
{
    public const DAFTAR = ['Ekonomi', 'Infrastruktur', 'Hubungan Internasional', 'Pertahanan & Keamanan', 'Sosial', 'Kenegaraan'];
    public const BAWAAN = 'Kenegaraan';

    private const ATURAN = [
        ['Ekonomi', '/\b(ekonomi|economic|bisnis|business|investasi|investor|mou|ceo|kadin|hipmi|danantara|apbn|rapbn|nota keuangan|ppkf|ppn|pajak|dhe|keuangan|kerugian negara|koperasi|hilirisasi|ksti|pabrik|kek|biodiesel|plts|ketenagalistrikan|energi|motor listrik|pertamina|bank|panen|petani|nelayan|padi|menanam|pertanian|pangan|kpr|flpp)\b/iu'],
        ['Sosial', '/\b(bencana|karhutla|kebakaran|gempa|banjir|longsor|erupsi|pengungsi|pengungsian|posko|terdampak|gambut|relawan|santunan)\b/iu'],
        ['Hubungan Internasional', '/\b(ktt|asean|brics|g20|apec|d-8|pbb|puic|bilateral|duta besar|dubes|surat kepercayaan|negara sahabat|kunjungan kenegaraan|kunjungan resmi|upacara penyambutan|upacara kenegaraan|upacara resmi|penyambutan resmi|government house|tamu kehormatan|pm|perdana menteri|leaders.? retreat|wef|davos|eef|spief|world governments summit|board of peace|diplomasi|diplomacy|lawatan|luar negeri|tiba di tanah air|ketibaan|halim perdanakusuma|putin|macron|erdoğan|erdogan|xi jinping|boluarte|albanese|takaichi|modi|anwar|lawrence wong|carney|marape|winston peters|anutin|abdullah ii|komisi eropa|wang huning|japinda|rrt|rusia|prancis|jepang|korea|turkiye|türkiye|india|singapura|malaysia|brunei|australia|peru|brasil|brazil|mesir|kairo|washington|new york|tokyo|moscow|paris|beijing|new delhi|ottawa|rio de janeiro|abu dhabi|ankara|seoul|vladivostok|st\. petersburg|brussel|bastille|manila|cebu|kuala lumpur)\b/iu'],
        ['Pertahanan & Keamanan', '/\b(tni|polri|alutsista|rafale|a-400m|mrca|militer|pertahanan|perwira|praspa|sailing pass|parade senja|panglima|prajurit|narkoba)\b/iu'],
        ['Sosial', '/\b(sekolah|srma|pendidikan|guru|pembelajaran|rektor|universitas|kampus|mahasiswa|taruna|gizi|bergizi|mbg|ckg|nutrition|kesehatan|rumah sakit|rsud|nakes|filantropis|atlet|sea games|asian games|kontingen|ipsi|olahraga|natal|idulfitri|halal bihalal|halalbihalal|nuzulul|zakat|baznas|gontor|pondok|munajat|mui|muhammadiyah|nahdlatul|nu|pbnu|muslimat|ulama)\b/iu'],
        ['Infrastruktur', '/\b(infrastruktur|jembatan|underpass|flyover|jalan|tol|lrt|mrt|stasiun|bendungan|bandara|pelabuhan|tpst|irigasi)\b/iu'],
        ['Kenegaraan', '/\b(pelantikan|lantik|sumpah|sidang kabinet|sidang tahunan|taklimat|pancasila|kemerdekaan|pemerintahan|kepala daerah|dprd|dpr|mpr|wapres|keterangan pers)\b/iu']
    ];

    public static function tebak(string $judul, ?string $deskripsi = null): string
    {
        return self::cocokkan($judul) ?? self::cocokkan((string) $deskripsi) ?? self::BAWAAN;
    }

    private static function cocokkan(string $teks): ?string
    {
        if (trim($teks) === '') {
            return null;
        }

        foreach (self::ATURAN as [$kategori, $pola]) {
            if (preg_match($pola, $teks) === 1) {
                return $kategori;
            }
        }
        return null;
    }
}
