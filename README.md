<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Alur Import Pegawai (2 Langkah)

Mulai versi ini, proses import pegawai dipisah menjadi dua langkah agar import massal lebih cepat dan aman dari timeout:

1. **Import / Sync Data Pegawai** (hanya data pegawai).
2. **Buat Akun User Pegawai** (opsional, dijalankan terpisah melalui queue).

Catatan:

- Queue worker harus aktif agar kedua proses berjalan lancar.
- Relasi akun login pegawai disimpan di kolom `employees.account_user_id`.

## Stabilitas Koneksi Mesin Absensi (ADMS)

Untuk mengurangi risiko deadlock saat trafik mesin tinggi, proses ADMS memakai retry singkat untuk query yang terkena deadlock (`1213` / `SQLSTATE 40001`) dan index komposit pada tabel `attendance_machine_commands`.

Optimasi lanjutan:

- Penandaan command timeout dipindahkan ke scheduler (`attendance:mark-command-timeouts`) agar endpoint heartbeat mesin lebih ringan.
- Pembuatan command otomatis (`DATA QUERY INFO`, `DATA QUERY ATTLOG`, `REBOOT`) sekarang mencegah duplikasi jika masih ada command berstatus `pending` atau `sent`.
- Untuk shared hosting, heartbeat mesin tidak lagi mengupdate status online pada setiap request (di-throttle), polling `DATA QUERY INFO` dikurangi menjadi 10 menit, dan logging komunikasi sukses disampling agar write DB tidak berlebihan.
- Ditambahkan cleanup terjadwal riwayat command lama: `attendance:cleanup-command-history`.
- Parsing ATTLOG dioptimalkan dengan pemrosesan per batch dan cache PIN pegawai per request untuk mengurangi query berulang ke tabel employee.
- Scheduler absensi sekarang memakai `withoutOverlapping()` dan tidak menjalankan task utama sebagai background process agar tidak memicu lonjakan NPROC saat koneksi ADMS/public IP bermasalah.
- `attendance:auto-sync` sekarang memiliki guard backlog (`--global-pending-limit`) dan jeda otomatis 15 menit saat semua mesin offline untuk mencegah proses menumpuk.
- `attendance:auto-process` sekarang dibatasi per batch (`--chunk`) dan kuota per run (`--max-records`) agar beban CPU/RAM lebih stabil.
- Profil scheduler default saat ini sudah dituning konservatif untuk shared hosting kecil (sekitar RAM 1GB / NPROC 30): sync per batch kecil, backlog limit rendah, dan proses log dibatasi per run.
- Cleanup log mesin dan log komunikasi dijalankan bertahap (batch delete), bukan delete massal sekali jalan.
- Interval polling iClock sekarang bisa diatur lewat konfigurasi `.env`:
  - `ADMS_DELAY` (default `5`)
  - `ADMS_TRANS_INTERVAL` (default `5`)
  - `ADMS_ERROR_DELAY` (default `60`)
  - `ADMS_TRANS_TIMES` (default `00:00;14:05`)

Rekomendasi cron di shared hosting (anti-overlap antar menit):

```bash
* * * * * flock -n /tmp/employeeapp-schedule.lock php /path-ke-project/artisan schedule:run >> /dev/null 2>&1
```

Setelah pull update:

1. Jalankan `php artisan migrate`.
2. Pantau log aplikasi untuk memastikan error deadlock menurun.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
