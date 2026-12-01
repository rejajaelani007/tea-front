<?php

$apiOrigin = env('TEA_API_ORIGIN');

return [
    'api' => $apiOrigin ? rtrim($apiOrigin, '/').'/api/v1' : env('HRIS_API_URL','http://127.0.0.1:8000/api/v1'),
    // Seconds to wait for the API; the hosted database adds ~0.1 s per query, so keep headroom over the slowest page.
    'timeout' => (int) env('HRIS_API_TIMEOUT', 25),
    'modules' => [
        'employees' => ['Karyawan','Profil, jabatan, departemen dan masa kontrak.',
            ['code'=>'Nomor karyawan','name'=>'Nama','department'=>'Departemen','position'=>'Jabatan','office_name'=>'Kantor','contract_type'=>'Kontrak','contract_start'=>'Mulai','contract_end'=>'Berakhir']],
        'attendance' => ['Presensi','Bukti kehadiran yang dikirim dari aplikasi karyawan.',
            ['employee_name'=>'Karyawan','kind'=>'Presensi','effective_at'=>'Waktu presensi','office_name'=>'Kantor','source'=>'Sumber','captured_at'=>'Waktu foto','latitude'=>'Latitude','longitude'=>'Longitude','late_minutes'=>'Terlambat (menit)','overtime_minutes'=>'Lembur (menit)']],
        'leave' => ['Cuti & izin','Ajukan cuti atau izin pribadi, dan tinjau permohonan karyawan yang berada di bawah supervisi Anda.',
            ['employee_name'=>'Karyawan','type'=>'Jenis','category'=>'Kategori','start_date'=>'Mulai','end_date'=>'Selesai','days'=>'Hari','reason'=>'Alasan','status'=>'Status']],
        'shifts' => ['Jadwal shift','Pilih master shift untuk pengecualian per tanggal. Jadwal rutin berasal dari master yang dipilih pada karyawan.',
            ['work_date'=>'Tanggal kerja','employee_name'=>'Karyawan','label'=>'Shift','start_time'=>'Mulai','end_time'=>'Selesai']],
        'payroll' => ['Penggajian','Terbitkan slip gaji per karyawan dan periode.',
            ['period'=>'Periode','employee_name'=>'Karyawan','base_pay'=>'Gaji pokok','allowance'=>'Tunjangan','deduction'=>'Potongan','net_pay'=>'Gaji bersih']],
        'recruitment' => ['Rekrutmen','Pantau perjalanan kandidat dari lamaran hingga penerimaan.',
            ['name'=>'Kandidat','position'=>'Posisi','stage'=>'Tahap']],
        'performance' => ['Kinerja','Catat indikator, target, realisasi, dan evaluasi per periode.',
            ['period'=>'Periode','employee_name'=>'Karyawan','indicator'=>'KPI','target'=>'Target','actual'=>'Realisasi','unit'=>'Satuan','feedback'=>'Evaluasi']],
    ],
];
