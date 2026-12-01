# ADR 0002: Arsitektur Monolith Full-Stack dengan Laravel 13, Inertia v3, Wayfinder, React 19, dan Tailwind v4

- **Status:** Accepted
- **Date:** 2026-12-01

## Context
Aplikasi membutuhkan interaksi UI modern yang sangat dinamis (2D Shelf Heatmap dengan Bin Inspector Drawer, 50/50 Split-View OCR review, form multi-row dinamis dengan live price check) sekaligus tetap memanfaatkan produktivitas ekosistem Laravel (PHP 8.4) yang sudah dikuasai developer.

## Decision
Menggunakan **Laravel 13 (`^13.0`)** dengan **Official React Starter Kit** (`laravel/react-starter-kit`) yang memadukan **Inertia.js v3**, **Laravel Wayfinder**, **React 19 + TypeScript**, **Tailwind CSS v4**, dan **shadcn/ui**.

## Alternatives Considered
- **Laravel + Blade + Bootstrap (pendekatan 2023):** Cepat untuk CRUD sederhana, tetapi kaku dan membutuhkan banyak JavaScript manual untuk Split-View OCR dan interactive heatmap.
- **Laravel + Livewire 3 + Alpine.js:** Kurva belajar lebih landai bagi developer Blade, tetapi kurang kuat untuk kebutuhan showcase portofolio modern *React + TypeScript* dan interaksi client-heavy pada pratinjau dokumen OCR.
- **Terpisah Next.js + Laravel REST API:** Menambah kompleksitas duplikasi validasi, auth token/CORS, dan dua repo/deployment terpisah tanpa manfaat signifikan untuk skala proyek ini.

## Consequences
- **Positif:** Keamanan *type-safety* end-to-end antara Controller Laravel dan komponen React melalui Wayfinder; komponen UI kelas atas dari shadcn/ui; nilai jual portofolio jauh lebih tinggi.
- **Negatif:** Developer perlu beradaptasi dengan pola komponen React, props, dan state (`useState`, Inertia `useForm`) dibandingkan Blade.
