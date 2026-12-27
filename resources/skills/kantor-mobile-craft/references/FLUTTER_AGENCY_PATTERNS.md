# Flutter & Mobile Agency Patterns (`Lantai 1`)

Panduan wajib bagi **Winda** (`uiux`), **Iwar** (`mobile`), dan **Adi** (`qa`) untuk menghasilkan aplikasi Mobile (`Flutter` & `Expo`) sekelas produk flagship (`Gojek`, `Grab`, `Airbnb`, `Wise`) — **bebas teks terpotong, bebas peta kotak palsu, dan instan saat Live Preview tanpa rebuild berulang**.

---

## 1. Pembaca URL API Dinamis (`kantor-config.json`) — Tanpa Rebuild Flutter Web!

Agar Live Preview dan perpindahan port server lokal berjalan instan (`< 5ms`) tanpa harus menjalankan ulang `flutter build web`, `AppConfig` **WAJIB** memuat URL API dengan urutan prioritas berikut:
1. Query parameter browser `Uri.base.queryParameters['api_base_url']` (saat `kIsWeb`)
2. File runtime `./kantor-config.json` di folder `build/web/` (saat `kIsWeb`)
3. `--dart-define=API_BASE_URL=...`
4. Fallback host lokal sesuai platform (`10.0.2.2` di Android emulator, `127.0.0.1` di desktop/iOS)

```dart
import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

class AppConfig {
  static String _apiBaseUrl = const String.fromEnvironment('API_BASE_URL', defaultValue: '');

  static String get apiBaseUrl => _apiBaseUrl;

  static Future<void> initialize() async {
    if (kIsWeb) {
      final qp = Uri.base.queryParameters['api_base_url']?.trim() ?? '';
      if (qp.isNotEmpty) {
        _apiBaseUrl = qp.replaceAll(RegExp(r'/+$'), '');
        return;
      }
      try {
        final cfgUri = Uri.base.resolve('kantor-config.json?t=${DateTime.now().millisecondsSinceEpoch}');
        final resp = await http.get(cfgUri).timeout(const Duration(seconds: 2));
        if (resp.statusCode == 200) {
          final decoded = jsonDecode(resp.body);
          final fromJson = (decoded is Map ? decoded['api_base_url'] : null)?.toString().trim() ?? '';
          if (fromJson.isNotEmpty) {
            _apiBaseUrl = fromJson.replaceAll(RegExp(r'/+$'), '');
            return;
          }
        }
      } catch (_) {
        // Lanjut ke fallback dart-define
      }
    }
    if (_apiBaseUrl.isEmpty) {
      _apiBaseUrl = 'http://127.0.0.1:8000';
    }
  }
}
```
> **PENTING:** Panggil `await AppConfig.initialize()` dengan `timeout` singkat (`<= 2 detik`) agar startup tidak pernah menggantung!

---

## 2. Rail Chip & Kartu Horizontal Anti-Terpotong (`Zero Clipped Text & Zero RenderFlex Overflow`)

Kesalahan klasik yang wajib dihindari:
- Membungkus `ListView(scrollDirection: Axis.horizontal)` dengan `SizedBox(height: 30)` yang terlalu pendek sehingga huruf bawah (`g`, `p`, `y`) atau border chip terpotong!
- Menaruh dua tombol aksi di dalam `Row` dengan `Expanded(flex: 1)` sempit sehingga label tombol pendek patah menjadi 2 baris!

**Pola Aman Wajib:**
```dart
// 1) Horizontal Filter Chip Rail — tinggi >= 44dp, padding kiri-kanan lega
SizedBox(
  height: 46,
  child: ListView.separated(
    scrollDirection: Axis.horizontal,
    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 2),
    itemCount: categories.length,
    separatorBuilder: (_, __) => const SizedBox(width: 8),
    itemBuilder: (context, index) {
      final item = categories[index];
      return ChoiceChip(
        label: Text(item.label, maxLines: 1, softWrap: false),
        selected: selectedIndex == index,
        onSelected: (_) => onSelect(index),
      );
    },
  ),
)

// 2) Dual Action Footer Bar — proporsi 2:3 + FittedBox agar label tombol TIDAK PERNAH patah baris
SafeArea(
  top: false,
  child: Padding(
    padding: const EdgeInsets.fromLTRB(16, 10, 16, 16),
    child: Row(
      children: [
        Expanded(
          flex: 2,
          child: OutlinedButton(
            style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(50)),
            onPressed: onBack,
            child: const FittedBox(
              fit: BoxFit.scaleDown,
              child: Text('Kembali', maxLines: 1, softWrap: false),
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          flex: 3,
          child: FilledButton(
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(50)),
            onPressed: isSubmitting ? null : onNext,
            child: const FittedBox(
              fit: BoxFit.scaleDown,
              child: Text('Lanjutkan', maxLines: 1, softWrap: false),
            ),
          ),
        ),
      ],
    ),
  ),
)
```

---

## 3. Peta Jalan Asli dengan `flutter_map` (DILARANG Kotak Abu-Abu `CustomPainter`!)

Setiap kali aplikasi menampilkan lokasi, cabang, rute pengantaran, atau pemilihan titik jemput, gunakan `flutter_map` + `latlong2` dengan tile jalan asli Carto Voyager / OpenStreetMap:

```dart
FlutterMap(
  options: MapOptions(
    initialCenter: const LatLng(-6.200000, 106.816666),
    initialZoom: 14.0,
  ),
  children: [
    TileLayer(
      urlTemplate: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
      subdomains: const ['a', 'b', 'c', 'd'],
      userAgentPackageName: 'id.kantorku.app',
    ),
    PolylineLayer(
      polylines: [
        Polyline(points: routePoints, strokeWidth: 4.5, color: Theme.of(context).colorScheme.primary),
      ],
    ),
    MarkerLayer(markers: mapMarkers),
  ],
)
```
Padukan peta dengan **floating curved bottom card** (`Container` ber-`borderRadius: BorderRadius.vertical(top: Radius.circular(24))` + `BoxShadow` halus) agar tampak setara aplikasi transportasi/on-demand papan atas.

---

## 4. Skeleton Loading, Illustrated Empty States & SQLite Android Safety

1. **4 UI States Lengkap di Semua Layar:**
   - **Loading:** Tampilkan kerangka kartu *shimmer/skeleton* sesuai bentuk konten (bukan layar putih dengan spinner kecil sendirian).
   - **Empty State:** Ilustrasi bersih (`assets/images/...` berlatar transparan) + judul jelas + deskripsi singkat + tombol aksi utama (`FilledButton`).
   - **Error State:** Kartu peringatan ramah pengguna + pesan error nyata (tangkap `on ApiException` DAN `catch (e)` umum!) + tombol `Coba Lagi`.
   - **Success / Loaded:** `RefreshIndicator` + `ListView` dengan `padding: EdgeInsets.only(bottom: 32)` agar item terbawah tidak tertutup `BottomNavigationBar`.
2. **Keamanan Boot Android & `sqflite`:**
   - **DILARANG** memanggil `db.execute('PRAGMA journal_mode = WAL')` atau `db.execute('PRAGMA busy_timeout = ...')` pada `sqflite` Android karena menyebabkan crash `SQLiteException` di perangkat fisik — wajib gunakan `await db.rawQuery('PRAGMA ...')` di dalam `try / catch`!
   - Bungkus seluruh inisialisasi awal sebelum `runApp(...)` dengan `try / catch` + `.timeout(...)` agar aplikasi tidak pernah membeku di splash screen.
