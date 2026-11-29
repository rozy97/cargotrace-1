# Panduan Code Ownership Interview — CargoTrace

Dokumen ini merangkum poin-poin teknis utama untuk menjawab pertanyaan dosen saat *Code Ownership Interview* & *Live Demo*.

---

## 1. Mengapa Relasi `Shipment` ke `TrackingEvent` Menggunakan `hasMany` (Append-Only)?
- **Alasan Desain**: Riwayat perjalanan kargo bersifat historis (*audit trail*). Jika kita hanya menyimpan `current_status` atau menimpa baris lama, kita kehilangan jejak lokasi sebelumnya, waktu kejadian, serta koordinat untuk menggambar garis rute (`L.polyline`) di peta Leaflet.js.
- **Lokasi Kode**: `app/Models/Shipment.php` (`trackingEvents()`) dan `app/Services/TrackingService.php` (`addEvent()`).

---

## 2. Bagaimana Sistem Mencegah Status Invalid (State Machine)?
- **Alasan Desain**: Status shipment tidak boleh melompat (misal `CREATED` langsung ke `IN_TRANSIT`) atau mundur (`IN_TRANSIT` ke `BOOKED`) agar integritas operasional terjaga.
- **Implementasi**:
  - `Shipment::ALLOWED_TRANSITIONS` mendefinisikan transisi berurutan yang sah: `CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`.
  - `ShipmentService::transitionStatus()` memeriksa `$shipment->canTransitionTo($targetStatus)`. Jika tidak valid atau sudah `DELIVERED`, backend melempar `ValidationException` (HTTP `422`).
  - Pengecualian hanya melalui `ShipmentService::adminOverrideStatus()` yang dilindungi middleware `role:admin`, `ShipmentPolicy::overrideStatus()`, alasan wajib, dan pencatatan ke `audit_logs`.

---

## 3. Apa Akibatnya Jika Validasi & Policy Dihapus?
1. **Tanpa `ShipmentPolicy` & `role` middleware**: Customer A bisa mengakses `/shipments/{id}` atau `/api/shipments/{id}` milik Customer B (kebocoran data / IDOR), serta bisa membuat atau menghapus shipment.
2. **Tanpa validasi kronologis `occurred_at` di `TrackingService`**: Event dengan timestamp mundur akan merusak urutan timeline dan polyline peta.
3. **Tanpa `FormRequest` validation**: Input tidak valid (berat negatif, lokasi asal = tujuan, enum status palsu) bisa masuk ke database dan memicu error SQL.

---

## 4. Bagaimana Cara Mengubah Delay Threshold Secara Live?
- **Dari UI**: Login sebagai Admin (`admin@cargotrace.test`), buka menu **Delay & KPI Settings** (`/admin/settings`), ubah `delay_threshold_hours` (misal dari `12` menjadi `18` jam) atau batas `LOW`/`MEDIUM`, lalu klik **Save & Recalculate Active Shipments**.
- **Proses di Backend (`SettingController::update`)**: Menyimpan nilai baru ke tabel `system_settings`, memanggil `EtaService::recalculateAndSave()` untuk seluruh shipment aktif, dan mencatat aksi `CONFIG_UPDATED` ke tabel `audit_logs`.

---

## 5. Bagaimana Penanganan Kegagalan External API (Open-Meteo & Nominatim)?
- Semua HTTP call di `app/Services/ExternalApiService.php` menggunakan `Http::timeout(5)` yang dibungkus blok `try-catch`.
- Jika Open-Meteo timeout atau mengembalikan status error (misal `503`), aplikasi **tidak crash (`500`)**, melainkan mengembalikan `['available' => false, 'message' => 'Weather data temporarily unavailable']` yang ditampilkan sebagai fallback badge di UI.
- Data cuaca diberi catatan eksplisit sebagai *Live Operational Weather Context*, bukan klaim prediksi keterlambatan.
