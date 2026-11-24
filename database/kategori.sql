USE pidatoku;

ALTER TABLE pidato
    MODIFY kategori ENUM('Ekonomi','Geopolitik','Kenegaraan','Pendidikan','Infrastruktur','Hubungan Internasional','Pertahanan & Keamanan','Sosial') NULL;

UPDATE pidato SET kategori = 'Hubungan Internasional' WHERE kategori = 'Geopolitik';
UPDATE pidato SET kategori = 'Sosial' WHERE kategori = 'Pendidikan';

ALTER TABLE pidato
    MODIFY kategori ENUM('Ekonomi','Infrastruktur','Hubungan Internasional','Pertahanan & Keamanan','Sosial','Kenegaraan') NULL;
