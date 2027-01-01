# Rancangan data PetMart

## Arsitektur saat ini

Untuk pemasangan lokal, `index.php` menangani routing halaman dan aksi form. `config.php` menyediakan PDO MySQL, `schema.sql` membuat relasi, dan `seed_demo.php` mengisi data uji secara idempoten dengan opt-in `--local`. Semua akses petshop/pelanggan di dashboard dibatasi lewat query yang memeriksa pemilik atau relasi transaksi.

## ERD

```mermaid
erDiagram
  ROLES ||--o{ USERS : grants
  USERS ||--o| CUSTOMERS : profile
  USERS ||--o| PETSHOPS : owns
  USERS ||--o{ ADDRESSES : saves
  PETSHOPS ||--o{ PETSHOP_OPERATING_HOURS : opens
  PETSHOPS ||--o{ PRODUCTS : lists
  CATEGORIES ||--o{ PRODUCTS : classifies
  PRODUCTS ||--o{ PRODUCT_IMAGES : has
  USERS ||--o| CARTS : owns
  PETSHOPS ||--o{ CARTS : scoped_to
  CARTS ||--o{ CART_ITEMS : contains
  PRODUCTS ||--o{ CART_ITEMS : selected
  USERS ||--o{ ORDERS : places
  PETSHOPS ||--o{ ORDERS : receives
  ORDERS ||--|{ ORDER_ITEMS : contains
  PRODUCTS ||--o{ ORDER_ITEMS : snapshots
  ORDERS ||--o| PAYMENTS : paid_by
  ORDERS ||--o| COMMISSIONS : charges
  ORDERS ||--o| REVIEWS : reviewed
  USERS ||--o{ REVIEWS : writes
  PETSHOPS ||--o{ REVIEWS : receives
  USERS ||--o{ NOTIFICATIONS : receives
  USERS ||--o{ COMPLAINTS : reports
  ORDERS ||--o{ COMPLAINTS : concerns
  ORDERS ||--o{ TRANSACTION_HISTORIES : records
  USERS ||--o{ TRANSACTION_HISTORIES : acts
  ORDERS ||--o{ PRESCRIPTIONS : requires
  PRODUCTS ||--o{ PRESCRIPTIONS : prescribed
```

## Batasan relasi penting

- Satu baris `orders` menyimpan tepat satu `petshop_id`. Checkout aplikasi menolak keranjang campuran.
- `order_items.product_name` dan `unit_price` menyimpan snapshot item pada saat pemesanan.
- Keranjang aktif diindeks unik per pelanggan dan setiap produk divalidasi agar berasal dari `carts.petshop_id`.
- Pelanggan mitra didapat dari `orders` non-batal, selalu difilter dengan `petshop_id` milik akun mitra.
- `payments` menyimpan status proses gateway secara terpisah dari status pemenuhan `orders`.
- `prescriptions.private_path` harus menunjuk ke lokasi penyimpanan privat; jangan sajikan file resep melalui URL publik.
- `banners` dan `settings` menyimpan konfigurasi platform; keduanya tidak memiliki FK ke transaksi.
