# ADR 0003: Strategi Autentikasi Fortify, RBAC 2-Peran, dan Environment-Gated Demo Switcher

- **Status:** Accepted
- **Date:** 2026-12-01

## Context
PharmaWatch harus memiliki kontrol akses yang nyata antara Apoteker (Admin) dan Staf Gudang (TTK), namun di sisi lain sebagai proyek portofolio *flagship*, pengunjung/recruiter harus bisa langsung mencoba kedua peran tersebut tanpa hambatan registrasi atau lupa password.

## Decision
1. Menggunakan **Laravel Fortify** berbasis sesi web untuk autentikasi (dengan registrasi publik & 2FA dinonaktifkan untuk fokus operasional internal).
2. Menerapkan **RBAC 2-peran** (`pharmacist` dan `warehouse_staff`) melalui PHP Enum `UserRole` dan **Laravel Policies** pada seluruh endpoint sensitif.
3. Menyediakan **1-Click Demo Role Switcher** yang hanya aktif apabila `PHARMAWATCH_DEMO_MODE=true` di `.env` (dijaga middleware `EnsureDemoModeEnabled`).

## Alternatives Considered
- **Login manual saja dengan kredensial tertulis di README:** Menambah friksi bagi recruiter sehingga sering kali hanya mengetes 1 role.
- **Demo switcher aktif permanen tanpa env flag:** Berisiko fatal jika aplikasi suatu saat dipakai di lingkungan apotek nyata.

## Consequences
- **Positif:** Pengalaman *Zero-Friction Demo* saat portofolio dipamerkan, namun tetap aman di produksi nyata cukup dengan mengubah `PHARMAWATCH_DEMO_MODE=false`.
- **Negatif:** Middleware dan Policy wajib diuji secara eksplisit dengan Pest v5 agar tidak ada celah akses dari `warehouse_staff`.
