# DataLens — Sistem Informasi Manajemen, Analisis, dan Visualisasi Dataset

**DataLens** adalah aplikasi web *full-stack* berbasis Laravel dan MySQL yang menyatukan seluruh alur kerja *Exploratory Data Analysis* (EDA) ringan dalam satu ekosistem terintegrasi: unggah dataset CSV, audit kualitas data otomatis, pembersihan data (*data cleaning*), analisis statistik interaktif, hingga ekspor laporan PDF siap cetak.

## Fitur Utama

* **Automated Data Profiling & Quality Scoring**
  Mendeteksi tipe variabel (*Numeric* vs *Categorical*) secara otomatis saat CSV diunggah dan menilai kelayakan dataset menggunakan formula terukur:
  $$\text{Score} = (0.4 \times \text{Completeness}) + (0.3 \times \text{Uniqueness}) + (0.3 \times \text{Validity})$$
* **Non-Destructive Data Cleaning**
  Menghapus baris kosong total, membuang baris duplikat identik, serta mengisi *missing values* menggunakan **Median** (variabel numerik) dan **Modus** (variabel kategorikal) dengan menghasilkan file CSV bersih baru tanpa merusak file asli.
* **Statistical Analysis & Interactive Visualization (Chart.js)**
  * **Descriptive Analysis:** Ringkasan lima serangkai (Min, Q1, Median, Q3, Max), Mean, Standar Deviasi, serta deteksi nilai ekstrem (*outlier*) otomatis menggunakan metode **IQR**.
  * **Bivariate & Correlation Analysis:** Regresi linear sederhana ($R^2$), korelasi Pearson ($r$) & Spearman ($\rho$), serta *Correlation Matrix Heatmap*.
  * **Side-by-Side Comparison:** Membandingkan metrik statistik dan visualisasi antar-eksperimen analisis secara berdampingan.
* **One-Click PDF Reporting (DomPDF)**
  Mengonversi grafik Chart.js sisi klien menjadi gambar *base64 PNG* sehingga dapat dicetak ke dalam dokumen laporan PDF A4 beserta tabel metrik dan catatan interpretasi analis.
* **Role-Based Access Control (RBAC) & Audit Trail**
  Menjamin isolasi dataset antar-pengguna reguler (`user`) serta menyediakan modul *System Activity Logs* (`activity_logs`) bagi `admin` untuk memantau seluruh aktivitas sistem.

## Arsitektur Database

Sistem dirancang menggunakan 9 tabel inti relasional di MySQL (`users`, `datasets`, `dataset_columns`, `cleaning_reports`, `analyses`, `analysis_metrics`, `visualizations`, `reports`, dan `activity_logs`) dengan relasi *One-to-Many* ($1:N$) serta penghapusan berantai (*cascade delete*) untuk menjaga integritas data.

## Tech Stack

* **Backend:** PHP 8.x, Laravel 13
* **Database:** MySQL
* **Frontend:** Blade Templating, Bootstrap 5, Chart.js
* **PDF Generator:** `barryvdh/laravel-dompdf`

## Cara Instalasi Lokal

1. Clone repositori ini:
   ```bash
   git clone [https://github.com/ardithopradana-commits/datalens.git](https://github.com/ardithopradana-commits/datalens.git)
   cd datalens