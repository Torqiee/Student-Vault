# StudentVault — Product Requirements Document

**Version:** 1.0  
**Status:** In Development  
**Project Type:** Academic Web Application  
**Framework:** Laravel  
**Frontend:** Blade, Tailwind CSS, Alpine.js  
**Database:** MySQL  
**Authentication:** Laravel Breeze  

---

# 1. Product Overview

## 1.1 Product Name

**StudentVault**

## 1.2 Description

StudentVault adalah aplikasi penyimpanan pribadi berbasis web yang ditujukan untuk mahasiswa.

Aplikasi memungkinkan pengguna menyimpan dan mengelola:

- Catatan perkuliahan
- Tugas
- Dokumen akademik
- Dokumen pribadi
- Scan identitas
- File multimedia/video
- Informasi pribadi mahasiswa

StudentVault dirancang dengan prinsip **privacy by default**.

Data sensitif tidak disimpan dalam bentuk plaintext. Proses enkripsi dan dekripsi dilakukan secara otomatis oleh backend sehingga pengguna tidak perlu memahami atau memilih algoritma kriptografi.

StudentVault menggunakan tiga algoritma enkripsi sebagai bagian dari kebutuhan akademik:

- AES
- DES
- RC4

AES merupakan algoritma utama yang direkomendasikan untuk keamanan modern, sedangkan DES dan RC4 digunakan sebagai bagian dari implementasi dan evaluasi akademik.

---

# 2. Problem Statement

Mahasiswa menyimpan berbagai informasi penting dalam perangkat dan layanan cloud, seperti:

- Catatan kuliah
- Tugas
- Scan kartu identitas
- Dokumen akademik
- Dokumen administrasi
- Video
- Informasi pribadi

Sebagian data tersebut termasuk data pribadi atau sensitif dan membutuhkan perlindungan terhadap akses yang tidak sah.

StudentVault menyediakan tempat penyimpanan pribadi yang:

1. Membatasi akses berdasarkan akun pengguna.
2. Mengenkripsi data sebelum disimpan.
3. Mendekripsi data hanya ketika pengguna yang sah membutuhkannya.
4. Memastikan file hasil dekripsi tetap identik dengan file asli.
5. Mengorganisasi data berdasarkan kebutuhan mahasiswa.

---

# 3. Product Goals

StudentVault harus:

1. Menyediakan private workspace untuk setiap pengguna.
2. Melindungi data yang disimpan menggunakan enkripsi.
3. Memastikan pengguna hanya dapat mengakses datanya sendiri.
4. Mendukung catatan dan berbagai jenis file.
5. Mengorganisasi data berdasarkan mata kuliah atau folder.
6. Menyediakan pencarian data.
7. Memungkinkan pengguna menandai data penting.
8. Menyediakan mekanisme Trash dan Restore.
9. Menampilkan status integritas file.
10. Menyediakan dashboard yang memberikan ringkasan isi StudentVault.
11. Mengimplementasikan AES, DES, dan RC4.
12. Menyediakan evaluasi performa ketiga cipher pada tahap akhir pengembangan.
13. Memungkinkan kolaborasi terbatas melalui Shared Folder berbasis undangan.
14. Memungkinkan pengguna meminta akses ke data privat pengguna lain melalui persetujuan pemilik dan pengelolaan kunci yang aman.
15. Memungkinkan pemilik file PDF menandatangani dokumennya secara digital dan memverifikasi keaslian serta integritas tanda tangan tersebut.

---

# 4. Non-Goals

StudentVault bukan:

- Public file sharing service.
- Social media.
- Collaboration platform dengan akses publik atau kolaborasi di luar Shared Folder yang diundang.
- Public cloud storage.
- File encryption tool yang meminta pengguna memilih algoritma.
- Production password manager.

Pengguna tidak perlu mengetahui cipher yang digunakan untuk setiap operasi.

---

# 5. Target Users

Target utama adalah:

**Mahasiswa**

yang membutuhkan tempat pribadi untuk menyimpan dan mengorganisasi data akademik dan pribadi.

Contoh penggunaan:

> Seorang mahasiswa menyimpan catatan Machine Learning, tugas Information Security, scan kartu identitas, dokumen administrasi, dan video presentasi di StudentVault.

Semua data tersebut hanya dapat diakses oleh mahasiswa tersebut setelah login.

---

# 6. Core Design Principles

## 6.1 Privacy by Default

Semua data sensitif harus dilindungi sebelum disimpan.

## 6.2 User Isolation

Setiap resource harus mempunyai owner.

Contoh:

```text
User A
├── Notes A
├── Files A
└── Courses A

User B
├── Notes B
├── Files B
└── Courses B
```

User A tidak boleh mengakses resource milik User B, kecuali note atau file yang secara eksplisit dimasukkan ke Shared Folder dan User A telah menerima undangannya, atau data privat tertentu yang aksesnya diminta User A dan disetujui secara eksplisit oleh User B. Akses terbatas pada resource yang dibagikan atau disetujui; kepemilikan tetap pada pemilik asal.

---

## 6.3 Transparent Encryption

Pengguna tidak memilih:

```text
AES
DES
RC4
```

Encryption policy ditentukan oleh backend.

Contoh:

```text
User
 ↓
Upload Assignment
 ↓
StudentVault
 ↓
Encryption Policy
 ↓
Cipher
 ↓
Encrypted Storage
```

---

## 6.4 No Plaintext Storage

Data yang dikategorikan sensitif tidak boleh disimpan secara permanen sebagai plaintext.

Untuk file:

```text
Original File
     ↓
Encryption
     ↓
Encrypted .vault
     ↓
Private Storage
```

File asli tidak disimpan secara permanen.

---

# 7. Technology Stack

## Backend

- Laravel
- PHP 8.1+
- Laravel Breeze

## Frontend

- Blade
- Tailwind CSS
- Alpine.js

## Database

- MySQL

## Cryptography

- PHP OpenSSL
- phpseclib 4

## Storage

Laravel private/local storage.

Encrypted files disimpan di:

```text
storage/app/private/vault/
```

---

# 8. Application Architecture

High-level architecture:

```text
Browser
   │
   ▼
Laravel Routes
   │
   ▼
Authentication Middleware
   │
   ▼
Controllers
   │
   ├───────────────┐
   ▼               ▼
Models          Services
                   │
            ┌──────┴───────┐
            ▼              ▼
      FileVaultService  EncryptionManager
                              │
                    ┌─────────┼─────────┐
                    ▼         ▼         ▼
                   AES       DES       RC4
                    │         │         │
                    └─────────┼─────────┘
                              ▼
                       Private Storage
```

---

# 9. Existing Features

Fitur berikut sudah menjadi bagian dari fondasi StudentVault.

## 9.1 Authentication

User dapat:

- Register
- Login
- Logout
- Mengelola profile melalui fitur Laravel yang tersedia

Protected routes menggunakan:

```text
auth middleware
```

---

## 9.2 Notes

User dapat:

- Membuat note
- Membaca note
- Mengedit note
- Menghapus note

Note memiliki:

```text
title
content
user_id
timestamps
```

Title dan content disimpan dalam bentuk terenkripsi.

Cipher utama:

```text
AES-256-GCM
```

---

## 9.3 File Vault

User dapat:

- Upload file
- Melihat daftar file
- Download file
- Menghapus file

Metadata file meliputi:

```text
user_id
original_name
stored_name
category
cipher
mime_type
original_size
original_hash
timestamps
```

File ciphertext disimpan sebagai:

```text
UUID.vault
```

---

# 10. Encryption Architecture

StudentVault menggunakan abstraction layer:

```text
CipherInterface
      │
      ├── AesCipher
      ├── DesCipher
      └── Rc4Cipher
```

Cipher diakses melalui:

```text
EncryptionManager
```

Encrypted payload harus menyimpan metadata cipher.

Conceptual format:

```json
{
    "version": 1,
    "cipher": "aes",
    "data": {}
}
```

EncryptionManager harus dapat membaca cipher dari payload ketika melakukan dekripsi.

---

# 11. Encryption Algorithms

## 11.1 AES

Implementation:

```text
AES-256-GCM
```

Karakteristik:

- Modern
- Authenticated encryption
- Random IV
- Authentication tag
- Cipher utama StudentVault

Digunakan untuk data yang membutuhkan perlindungan kuat.

---

## 11.2 DES

Implementation:

```text
DES-CBC
```

Menggunakan:

- Random IV
- CBC mode

ECB tidak boleh digunakan.

DES dianggap obsolete dan digunakan untuk kebutuhan akademik dan perbandingan.

---

## 11.3 RC4

Implementation:

```text
RC4 Stream Cipher
```

RC4 tidak menggunakan block mode.

RC4 merupakan algoritma legacy dan digunakan untuk kebutuhan akademik.

---

# 12. Encryption Policy

Pengguna tidak memilih cipher.

Backend menggunakan `EncryptionPolicy`.

Current policy:

| Category | Cipher |
|---|---|
| Notes | AES |
| Documents | AES |
| Identity | AES |
| Assignments | DES |
| Videos | RC4 |

Policy dapat berubah tanpa mengubah UI.

DES dan RC4 tidak boleh dipresentasikan sebagai algoritma yang direkomendasikan untuk sistem produksi.

---

# 13. Dashboard

## 13.1 Objective

Dashboard menjadi halaman utama setelah user login.

Dashboard harus memberikan gambaran cepat mengenai isi StudentVault.

---

## 13.2 Dashboard Statistics

Dashboard menampilkan minimal:

### Total Notes

```text
12 Notes
```

### Total Files

```text
8 Files
```

### Storage Usage

Contoh:

```text
34.2 MB
```

Storage dihitung berdasarkan file milik user.

### Courses

Setelah fitur Courses tersedia:

```text
4 Courses
```

---

## 13.3 Recent Notes

Tampilkan beberapa note terakhir.

Contoh:

```text
Recent Notes

Machine Learning
Information Security
Database Systems
```

Klik note membuka detail note.

---

## 13.4 Recent Files

Tampilkan beberapa file terakhir.

Contoh:

```text
Recent Files

assignment-1.pdf
lecture-notes.docx
presentation.mp4
```

---

## 13.5 Quick Actions

Dashboard menyediakan:

```text
+ New Note

↑ Upload File
```

Setelah Course tersedia:

```text
+ New Course
```

---

# 14. Main Navigation

Desktop menggunakan sidebar.

Target navigation:

```text
STUDENTVAULT

Dashboard

MY SPACE
├── Notes
├── Files
├── Courses
├── Shared Folders
└── Starred

PERSONAL
├── Personal Vault
└── Trash

ACCOUNT
└── Profile
```

Active page harus terlihat jelas.

---

# 15. Courses / Folders

## 15.1 Objective

Mahasiswa dapat mengorganisasi Notes dan Files berdasarkan mata kuliah atau project.

Contoh:

```text
Machine Learning
├── Notes
└── Files

Information Security
├── Notes
└── Files

Database Systems
├── Notes
└── Files
```

---

## 15.2 Course Data

Course minimal mempunyai:

```text
id
user_id
name
description
timestamps
```

Optional future fields:

```text
code
semester
lecturer
```

---

## 15.3 Course Operations

User dapat:

- Create course
- View course
- Edit course
- Delete course

User hanya dapat melihat course miliknya.

---

## 15.4 Notes Integration

Note dapat mempunyai:

```text
course_id
```

Course bersifat optional.

Artinya note dapat berada:

```text
General Notes
```

atau:

```text
Machine Learning
```

---

## 15.5 File Integration

VaultFile dapat mempunyai:

```text
course_id
```

Optional.

Contoh:

```text
Machine Learning

Notes
├── KNN
└── Decision Tree

Files
├── Assignment.pdf
└── Dataset.csv
```

---

## 15.6 Shared Folders

Shared Folder adalah ruang bersama privat untuk Notes dan Files milik beberapa pengguna. Setiap folder memiliki satu owner. Folder tidak mempunyai tautan publik dan hanya dapat dibuka owner atau anggota yang sudah menerima undangan.

Alur utama:

1. User membuat Shared Folder dengan nama dan deskripsi opsional.
2. Owner mengundang pengguna lain menggunakan alamat email akun StudentVault yang terdaftar.
3. Penerima melihat undangan di aplikasi dan menerima email berisi tautan menuju halaman undangan. Tautan email tidak memberikan akses tanpa login ke akun dengan alamat email yang diundang.
4. Penerima dapat **Accept** atau **Decline**. Hanya undangan yang diterima menghasilkan keanggotaan aktif.
5. Owner dan anggota aktif dapat memasukkan Notes atau Files milik mereka sendiri ke folder yang sama.
6. Anggota aktif dapat membaca note dan mengunduh file yang ada di folder, termasuk kontribusi pengguna lain.

Folder menampilkan nama, owner, daftar anggota, undangan yang masih pending (untuk owner), serta daftar Notes dan Files beserta kontributornya.

## 15.7 Invitations and Membership

- Satu undangan ditujukan pada satu alamat email akun terdaftar. Pengguna tidak dapat mengundang dirinya sendiri atau membuat undangan aktif yang duplikat.
- Undangan memiliki status `pending`, `accepted`, `declined`, atau `revoked`, waktu pembuatan, dan waktu respons.
- Hanya akun dengan email yang diundang dapat menerima atau menolak undangan. Undangan `declined` atau `revoked` tidak dapat dipakai kembali; owner dapat mengirim undangan baru.
- Owner dapat membatalkan undangan pending dan menghapus anggota. Anggota dapat keluar dari folder. Perubahan keanggotaan langsung menghentikan akses ke isi folder.
- Saat anggota keluar atau dihapus, semua item yang ia kontribusikan dilepas dari folder tanpa menghapus resource aslinya.
- Hanya owner dapat mengubah nama/deskripsi folder, mengelola undangan dan anggota, atau menghapus folder. Anggota tidak dapat mengundang pengguna lain.

## 15.8 Content and Ownership

- Item folder berupa referensi ke Note atau VaultFile yang sudah ada, bukan salinan plaintext atau ciphertext baru. Satu item dapat berada di lebih dari satu Shared Folder jika pemiliknya memilih demikian.
- Hanya pemilik Note atau VaultFile yang dapat menambahkannya ke folder dan mengubah atau menghapus resource aslinya. Anggota lain mendapat akses baca/download melalui folder, tanpa hak mengedit atau menghapus resource tersebut.
- Owner dapat mengeluarkan item siapa pun dari folder tanpa menghapus resource aslinya. Kontributor dapat mengeluarkan item miliknya sendiri.
- Jika Note atau VaultFile dipindahkan ke Trash atau dihapus permanen, relasinya dengan Shared Folder dilepas. Restore tidak otomatis membagikan kembali item tersebut.
- Menghapus Shared Folder hanya menghapus folder, undangan, keanggotaan, dan relasi item; Notes dan Files asli tetap dimiliki serta disimpan oleh masing-masing pengguna.
- Personal Vault tidak dapat dimasukkan ke Shared Folder.

## 15.9 Shared Folder Security

- Setiap akses folder, daftar item, detail note, dan download file harus memeriksa authentication serta status keanggotaan aktif. Owner selalu memiliki akses ke folder miliknya.
- Pemeriksaan item harus memastikan item tersebut masih terhubung ke folder dan pemilik item masih merupakan anggota aktif atau owner. Menebak ID folder/item tidak boleh membuka data.
- Route Notes dan Files pribadi tetap owner-only. Akses anggota terhadap kontribusi pengguna lain menggunakan route Shared Folder yang memverifikasi folder, keanggotaan, dan relasi item pada setiap request.
- Enkripsi yang sudah ada tetap berlaku. Backend hanya mendekripsi setelah authorization lolos; plaintext tidak disimpan permanen dan file tetap berada di private storage.
- Email undangan hanya berisi informasi undangan dan tautan login/halaman undangan, bukan isi note, file, atau kunci enkripsi.

---

# 16. Search

## 16.1 Objective

User dapat menemukan data dengan cepat.

Global search dapat mencari:

- Notes
- Files
- Courses

---

## 16.2 Search Security Constraint

Encrypted content tidak boleh dibuat plaintext hanya demi mempermudah database search.

Pada implementasi awal, search dapat difokuskan pada metadata yang aman dan relevan.

Search tidak boleh menghasilkan resource milik user lain.

---

# 17. Starred / Favorites

User dapat menandai resource penting.

Supported resources:

- Notes
- Files

Contoh:

```text
★ Machine Learning Cheat Sheet
★ ETS Material.pdf
```

Starred page menampilkan semua resource penting milik user.

---

# 18. Personal Information Vault

## 18.1 Objective

Menyimpan informasi pribadi mahasiswa yang membutuhkan perlindungan lebih tinggi.

Contoh data:

- Student ID
- University information
- Emergency information
- Personal documents
- Identity scans

Data sensitif menggunakan AES.

---

## 18.2 Security

Personal Vault harus:

- Membutuhkan authentication.
- Secara default hanya dapat diakses owner; pengecualian hanya berlaku untuk data tertentu yang aksesnya disetujui owner melalui mekanisme permintaan akses.
- Menyimpan field sensitif dalam ciphertext.
- Tidak mengekspos plaintext di database.

---

## 18.3 Private Data Access Requests — Target Assignment 2

Sebagai lanjutan tugas sebelumnya, pengguna dapat meminta izin untuk melihat data privat milik pengguna lain, termasuk gambar dan dokumen. Mekanisme ini terpisah dari keanggotaan Shared Folder: permintaan akses tidak otomatis membuka seluruh Personal Vault atau resource lain milik pemilik data.

Alur target:

1. Peminta yang sudah login mengirim permintaan kepada pemilik data untuk resource privat tertentu.
2. Pemilik dapat menyetujui atau menolak permintaan. Sebelum disetujui, peminta tidak dapat melihat data, gambar, dokumen, atau kunci terkait.
3. Saat menyetujui, pemilik menghasilkan kunci simetris untuk membagikan data yang disetujui kepada peminta. Data yang dibagikan harus tetap terenkripsi saat disimpan dan hanya dapat dibuka oleh penerima yang berwenang.
4. Kunci simetris didistribusikan kepada peminta melalui sarana lain, misalnya email atau WhatsApp. Sebelum dikirim, kunci tersebut harus dienkripsi menggunakan kriptografi asimetris untuk peminta; kunci simetris mentah tidak boleh dikirim sebagai plaintext melalui saluran tersebut.
5. Kunci simetris yang disimpan di sistem harus dilindungi saat tersimpan. Materi kunci dan private key tidak boleh muncul di log, URL, atau respons yang dapat diakses pengguna lain.
6. Peminta hanya dapat melihat data yang disetujui setelah autentikasi, verifikasi izin akses, dan proses dekripsi yang sah. Pemilik dapat mencabut akses; permintaan yang ditolak atau dicabut tidak lagi memberikan akses.

Implementasi nantinya harus menetapkan cara pengelolaan pasangan kunci asimetris dan penyimpanan kunci terenkripsi tanpa mengubah prinsip privacy by default atau menyimpan data asli sebagai plaintext permanen.

---

# 19. Trash & Restore

Notes dan files tidak langsung dihapus secara permanen dari UI.

Gunakan soft delete.

Flow:

```text
Delete
  ↓
Trash
  ↓
┌────────────┐
│            │
Restore   Delete Forever
```

---

## 19.1 Trash Page

Trash menampilkan:

- Deleted Notes
- Deleted Files

User dapat:

```text
Restore
Delete Permanently
```

---

## 19.2 File Deletion

Ketika file masuk Trash:

```text
.vault file
```

tidak langsung dihapus dari storage.

Ketika:

```text
Delete Permanently
```

baru:

1. Ciphertext dihapus dari storage.
2. Database record dihapus permanen.

---

# 20. File Detail

Setiap file memiliki halaman detail.

Contoh:

```text
assignment.pdf

Category
Assignment

Type
application/pdf

Size
2.4 MB

Uploaded
25 October 2026

Integrity
✓ Verified

Actions

Download
Delete
```

Cipher tidak perlu ditampilkan pada interface user utama.

---

# 21. Integrity Verification

Setiap file mempunyai SHA-256 hash dari file asli.

Saat file didekripsi:

```text
Encrypted File
      ↓
Decrypt
      ↓
Plaintext
      ↓
SHA-256
      ↓
Compare
      ↓
Original Hash
```

Jika sama:

```text
Integrity Verified
```

Jika berbeda:

```text
Integrity Verification Failed
```

File yang gagal integrity verification tidak boleh dianggap valid.

---

# 22. Authorization Requirements

Setiap protected resource harus mempunyai ownership validation. Shared Folder menambah pengecualian berbasis keanggotaan aktif untuk akses baca/download pada item yang sengaja dibagikan. Persetujuan permintaan akses data privat menambah pengecualian terbatas pada resource dan peminta yang disetujui pemilik.

Contoh:

```text
vault_file.user_id === authenticated_user.id
```

Jika tidak:

```text
HTTP 403 Forbidden
```

Berlaku untuk:

- Notes
- Files
- Courses
- Starred resources
- Personal Vault
- Trash
- Shared Folders, invitations, memberships, dan item yang dibagikan
- Permintaan akses data privat, persetujuan, dan kunci terkait

Tidak boleh hanya mengandalkan resource ID di URL.

---

# 23. File Upload Requirements

Supported use cases minimal:

- PDF
- Office documents
- Images / identity scans
- Video

Kategori:

```text
documents
identity
assignments
videos
```

Initial maximum file size:

```text
50 MB
```

Validation MIME/type dapat diperketat berdasarkan kategori.

---

## 23.1 PDF Digital Signature

Pemilik file PDF dapat menandatangani dokumennya dan memverifikasi tanda tangan tersebut di StudentVault.

Alur:

```text
Generate key pair (jika belum ada)
  ↓
Hash PDF dengan SHA-256
  ↓
Sign hash dengan private key pemilik
  ↓
Simpan hash, signature, dan public key di metadata PDF
  ↓
Verifikasi dengan menghitung hash ulang dan memakai public key
```

Keputusan sederhana:

- Gunakan RSA + SHA-256 karena tersedia di OpenSSL PHP dan cukup untuk demonstrasi tanda tangan digital.
- Private key disimpan terenkripsi di database dan tidak ditampilkan ke pengguna lain.
- Signature disisipkan pada metadata PDF agar tetap berada di dalam file PDF.
- Jika isi PDF berubah, hash berbeda dan hasil verifikasi harus **invalid**.
- Verifikasi oleh StudentVault adalah target wajib. Dukungan pembaca PDF pihak ketiga hanya bonus bila waktu memungkinkan.

---

# 24. Storage Requirements

Encrypted files disimpan di private storage.

Tidak boleh disimpan pada:

```text
public/
```

dan tidak boleh dapat diakses langsung menggunakan public URL.

Correct flow:

```text
GET /vault/{file}/download
        ↓
Authentication
        ↓
Authorization
        ↓
Read ciphertext
        ↓
Decrypt
        ↓
Integrity check
        ↓
HTTP download
```

---

# 25. Database Overview

Target entities:

```text
users
 │
 ├── notes
 │
 ├── vault_files
 │
 ├── courses
 │
 ├── personal_data
 └── shared_folders

shared_folder_invitations
shared_folder_memberships
shared_folder_notes
shared_folder_files
user_signing_keys
pdf_signatures
```

Relationships:

```text
User
├── hasMany Notes
├── hasMany VaultFiles
├── hasMany Courses
├── hasMany PersonalVaultEntries
├── hasMany SharedFolders (sebagai owner)
└── belongsToMany SharedFolders (sebagai anggota)

Course
├── belongsTo User
├── hasMany Notes
└── hasMany VaultFiles

Note
├── belongsTo User
└── belongsTo Course (optional)

VaultFile
├── belongsTo User
└── belongsTo Course (optional)

SharedFolder
├── belongsTo User (owner)
├── hasMany Invitations
├── belongsToMany Users (anggota aktif)
├── belongsToMany Notes (item bersama)
└── belongsToMany VaultFiles (item bersama)
```

Shared Folder memerlukan tabel untuk folder, undangan, keanggotaan, relasi note, dan relasi file. Relasi item harus unik per folder/resource dan dihapus saat resource masuk Trash atau keanggotaan kontributor berakhir.

`user_signing_keys` menyimpan public key dan private key terenkripsi milik user. `pdf_signatures` menyimpan file PDF, hash, signature, dan waktu tanda tangan. Private key tidak disimpan di PDF atau ditampilkan ke user lain.

---

# 26. Security Requirements

StudentVault harus mengikuti aturan berikut.

### SR-01 Authentication

Protected data hanya dapat diakses authenticated user.

### SR-02 Authorization

User hanya dapat mengakses resource miliknya, kecuali akses baca/download yang diberikan secara eksplisit melalui keanggotaan aktif pada Shared Folder atau persetujuan pemilik atas permintaan data privat tertentu. Hak edit/hapus resource asli tetap pada pemilik resource.

### SR-03 Encryption at Rest

Sensitive content harus disimpan terenkripsi.

### SR-04 Private File Storage

File ciphertext tidak boleh public.

### SR-05 No ECB

ECB tidak boleh digunakan untuk block cipher.

### SR-06 Random IV

Cipher yang membutuhkan IV harus menggunakan cryptographically secure random IV.

### SR-07 Key Separation

AES, DES, dan RC4 menggunakan key berbeda.

### SR-08 Environment Keys

Encryption key tidak boleh hardcoded di source code.

Keys disimpan melalui environment configuration.

### SR-09 Integrity Verification

File yang telah didekripsi diverifikasi menggunakan SHA-256.

AES-GCM juga menggunakan authentication tag untuk autentikasi ciphertext AES.

### SR-10 Secure Failure

Jika decryption atau integrity verification gagal, aplikasi tidak boleh mengembalikan file seolah-olah valid.

### SR-11 Shared Key Protection

Kunci simetris untuk akses data privat harus dilindungi saat disimpan dan dienkripsi secara asimetris sebelum didistribusikan kepada peminta melalui saluran lain. Kunci mentah tidak boleh dikirim sebagai plaintext atau diekspos kepada pihak yang tidak berwenang.

### SR-12 PDF Signing Key Protection

Private key hanya boleh dipakai oleh pemilik file setelah login. Private key disimpan terenkripsi dan tidak boleh ditampilkan kepada pengguna lain.

### SR-13 PDF Signature Verification

Verifikasi menghitung ulang hash PDF dan memeriksa signature dengan public key. PDF yang berubah setelah ditandatangani harus dilaporkan tidak valid.

---

# 27. UI/UX Requirements

StudentVault harus mempunyai tampilan sederhana dan modern.

Design direction:

- Minimal
- Clean
- Student-oriented
- Responsive
- Dashboard-centric
- Consistent spacing
- Clear typography

Gunakan Tailwind CSS.

---

## 27.1 Desktop

Gunakan sidebar.

```text
┌──────────────┬─────────────────────────────┐
│ StudentVault │ Page Header                 │
│              ├─────────────────────────────┤
│ Dashboard    │                             │
│ Notes        │          Content            │
│ Files        │                             │
│ Courses      │                             │
│ Starred      │                             │
│ Trash        │                             │
│ Profile      │                             │
└──────────────┴─────────────────────────────┘
```

---

## 27.2 Mobile

Sidebar berubah menjadi collapsible navigation.

---

# 28. Empty States

Setiap fitur harus mempunyai empty state.

Contoh Notes:

```text
No notes yet.

Create your first note to start documenting
your studies.

[Create Note]
```

Files:

```text
Your vault is empty.

Securely store your first document.

[Upload File]
```

Courses:

```text
No courses yet.

Create a course to organize your notes
and files.

[Create Course]
```

---

# 29. Error Handling

User harus mendapatkan pesan yang jelas ketika:

- Upload gagal
- File terlalu besar
- File tidak ditemukan
- Decryption gagal
- Integrity verification gagal
- Resource tidak authorized
- Category tidak valid

Internal cryptographic detail tidak perlu ditampilkan kepada user.

Contoh:

```text
Unable to open this file securely.
```

lebih baik daripada mengekspos stack trace atau key-related error.

---

# 30. Benchmark Module — Deferred

Benchmark bukan prioritas implementasi saat ini.

Fitur ini dikerjakan setelah core StudentVault selesai.

Benchmark akan membandingkan:

```text
AES
DES
RC4
```

menggunakan input yang sama.

Metrics minimal:

- Encryption time
- Decryption time
- Throughput
- Ciphertext size
- Storage overhead
- Integrity verification

Benchmark harus melakukan beberapa kali percobaan agar pengukuran lebih reliable.

---

# 31. Benchmark Integrity

Untuk setiap cipher:

```text
Original
   ↓
SHA-256 A

Original
   ↓
Encrypt
   ↓
Decrypt
   ↓
SHA-256 B
```

Requirement:

```text
SHA-256 A === SHA-256 B
```

---

# 32. Benchmark Security Interpretation

Hasil benchmark tidak boleh dinilai berdasarkan speed saja.

Final analysis harus mempertimbangkan:

```text
Performance
+
Security
+
Storage overhead
+
Suitability
```

Kesimpulan harus menjelaskan bahwa algoritma tercepat belum tentu merupakan algoritma yang paling aman.

DES dan RC4 harus diidentifikasi sebagai algoritma legacy/obsolete.

---

# 33. Development Roadmap

## Phase 1 — Foundation

Status: **Completed**

- [x] Laravel project
- [x] Laravel Breeze
- [x] Authentication
- [x] Database
- [x] User model

---

## Phase 2 — Notes

Status: **Completed**

- [x] Notes CRUD
- [x] Ownership
- [x] AES encryption
- [x] Automatic decryption

---

## Phase 3 — Encryption Layer

Status: **Completed**

- [x] CipherInterface
- [x] EncryptionManager
- [x] AES-256-GCM
- [x] DES-CBC
- [x] RC4
- [x] EncryptionPolicy
- [x] Cipher metadata envelope

---

## Phase 4 — File Vault

Status: **Completed**

- [x] VaultFile model
- [x] Upload
- [x] Encryption
- [x] Private storage
- [x] Download
- [x] Decryption
- [x] SHA-256 verification
- [x] Delete
- [x] MIME/category validation improvements
- [x] Large-file handling improvements

---

## Phase 5 — Application UI

Status: **Completed**

- [x] StudentVault application layout
- [x] Sidebar
- [x] Dashboard
- [x] Statistics cards
- [x] Recent notes
- [x] Recent files
- [x] Quick actions
- [x] Responsive navigation

---

## Phase 6 — Organization

Status: **Completed**

- [x] Course model
- [x] Course CRUD
- [x] Assign Notes to Course
- [x] Assign Files to Course
- [x] Course detail page
- [x] General/unassigned resources

---

## Phase 7 — Productivity

Status: **Completed**

- [x] Search
- [x] Starred Notes
- [x] Starred Files
- [x] Filter files by category
- [x] Sort resources

---

## Phase 8 — Personal Vault

Status: **Completed**

- [x] Personal information model
- [x] Encrypted personal fields
- [x] Identity document integration
- [x] Personal Vault UI

---

## Phase 9 — Trash

Status: **Completed**

- [x] Soft delete Notes
- [x] Soft delete Files
- [x] Trash page
- [x] Restore
- [x] Permanent deletion
- [x] Delete ciphertext after permanent deletion

---

## Phase 10 — Shared Folders

Status: **Completed**

- [x] Shared Folder model, relasi item, dan CRUD owner
- [x] Undangan berdasarkan email akun terdaftar dan notifikasi email/in-app
- [x] Accept/Decline invitation dan pengelolaan anggota
- [x] Kontribusi Notes/Files dari owner dan anggota aktif
- [x] Akses baca/download bersama dengan authorization dan dekripsi aman
- [x] Pencabutan akses serta penghapusan relasi saat keluar, Trash, atau hapus folder
- [x] Shared Folders UI dan navigasi
- [x] Pengujian alur undangan, kepemilikan, dan akses lintas pengguna

---

## Phase 10A — Private Data Access and Key Management

Status: **Completed — Assignment 2 (1.1–1.3 completed)**

<!-- 1.1 -->
- [x] Permintaan akses ke data privat pengguna lain, termasuk gambar dan dokumen
- [x] Persetujuan, penolakan, dan pencabutan akses oleh pemilik data
- [x] Pembuatan kunci simetris untuk data yang disetujui

<!-- 1.2 -->
- [x] Distribusi kunci melalui saluran lain dengan perlindungan enkripsi asimetris
- [x] Penyimpanan kunci simetris secara aman di sistem

<!-- 1.3 -->
- [x] Verifikasi autentikasi, izin per resource, dan akses hanya untuk peminta yang disetujui
- [x] Pengujian akses sebelum persetujuan, setelah penolakan/pencabutan, dan lintas pengguna

---

## Phase 11 — PDF Digital Signatures (Assignment 3)

Status: **Completed — Assignment 3 (Bagian 1–3)**

### Bagian 1 — Key dan Database

- [x] Buat tabel key user dan data signature PDF
- [x] Generate pasangan RSA key jika user belum punya
- [x] Simpan private key terenkripsi; simpan public key untuk verifikasi

### Bagian 2 — Sign PDF

- [x] Hanya pemilik file PDF yang dapat menandatangani
- [x] Hash PDF dengan SHA-256, lalu sign memakai private key
- [x] Sisipkan hash, signature, dan public key ke metadata PDF
- [x] Tampilkan tombol Sign pada detail file PDF

### Bagian 3 — Verifikasi dan Laporan

- [x] Ambil metadata signature dari PDF dan verifikasi memakai public key
- [x] Tampilkan status: valid, invalid, atau belum ditandatangani
- [x] Test PDF asli valid, PDF yang diubah invalid, dan user lain ditolak
- [x] Tulis laporan 2 halaman: kebutuhan, desain singkat, dan risiko perubahan PDF atau kebocoran private key


# 34. Definition of Done
      
StudentVault dianggap selesai ketika:

### Authentication

- [ ] User dapat register/login/logout.
- [ ] Protected page tidak dapat diakses guest.

### Notes

- [ ] User dapat CRUD Notes.
- [ ] Note disimpan encrypted.
- [ ] User lain tidak dapat mengakses note.

### File Vault

- [ ] User dapat upload file.
- [ ] File disimpan sebagai ciphertext.
- [ ] Plaintext tidak disimpan permanen.
- [ ] File dapat didekripsi dan didownload.
- [ ] Downloaded file identik dengan original.
- [ ] Integrity diverifikasi.
- [ ] User lain tidak dapat mengakses file.

### Organization

- [x] User dapat membuat Course.
- [x] Notes dapat diorganisasi berdasarkan Course.
- [x] Files dapat diorganisasi berdasarkan Course.

### Shared Folders

- [x] Owner dapat membuat folder dan mengundang akun lain melalui email.
- [x] Penerima dapat menerima atau menolak undangan; undangan pending tidak memberi akses.
- [x] Anggota aktif dapat menambahkan Notes/Files miliknya dan membaca/mengunduh kontribusi anggota lain.
- [x] Anggota tidak dapat mengedit atau menghapus resource asli milik pengguna lain.
- [x] Owner dapat mencabut akses dan anggota dapat keluar; akses langsung berhenti dan kontribusinya dilepas dari folder.
- [x] Menghapus folder tidak menghapus Notes/Files asli.
- [x] Guest, nonanggota, dan pengguna yang menebak ID tidak dapat mengakses isi folder.

### Private Data Access and Key Management

- [x] Pengguna dapat meminta akses ke data privat tertentu milik pengguna lain, termasuk gambar dan dokumen.
- [x] Pemilik dapat menyetujui, menolak, atau mencabut akses tanpa membuka seluruh data privatnya.
- [x] Data yang disetujui dibagikan menggunakan kunci simetris yang dibuat pemilik.
- [x] Kunci simetris yang didistribusikan melalui saluran lain telah dienkripsi secara asimetris dan disimpan secara aman di sistem.
- [x] Hanya peminta yang disetujui dapat membuka resource terkait; penolakan atau pencabutan menghentikan akses.

### PDF Digital Signatures

- [x] Pemilik PDF dapat membangkitkan pasangan key bila belum memilikinya.
- [x] Pemilik dapat menandatangani PDF dengan private key miliknya.
- [x] Hash, signature, dan public key tersimpan di dalam PDF tanpa menyimpan private key di PDF.
- [x] Aplikasi memverifikasi signature PDF asli sebagai valid dan melaporkan PDF yang dimodifikasi sebagai invalid.
- [x] Guest dan pengguna selain pemilik tidak dapat memakai private key atau menandatangani file milik pengguna lain.
- [x] Private key tersimpan terenkripsi dan tidak ditampilkan kepada pengguna lain.
- [ ] (Opsional) Verifikasi oleh pembaca PDF pihak ketiga.

### Productivity

- [x] Search bekerja.
- [x] Starred bekerja.
- [x] Trash dan Restore bekerja.

### Security

- [ ] AES tersedia.
- [ ] DES tersedia.
- [ ] RC4 tersedia.
- [ ] ECB tidak digunakan.
- [ ] Encryption keys tidak hardcoded.
- [ ] Private files tidak memiliki public URL.
- [ ] Authorization diterapkan pada seluruh resource.

### Benchmark

- [ ] Input yang sama diuji menggunakan AES, DES, dan RC4.
- [ ] Encryption/decryption time tercatat.
- [ ] Throughput dihitung.
- [ ] Integrity diverifikasi.
- [ ] Hasil divisualisasikan.
- [ ] Hasil diinterpretasikan berdasarkan performa dan keamanan.

---

# 35. Final Product Vision

Final StudentVault:

```text
                         STUDENTVAULT
                              │
             ┌────────────────┼─────────────────┐
             │                │                 │
         Dashboard          Courses         Personal
             │                │               Vault
      ┌──────┴──────┐    ┌────┴────┐           │
      │             │    │         │           │
    Notes          Files Notes    Files     Sensitive
      │             │    │         │          Data
      └──────┬──────┘    └────┬────┘           │
             │                │                 │
             └────────────────┼─────────────────┘
                              │
                    Encryption Services
                              │
                 ┌────────────┼────────────┐
                 │            │            │
                 ▼            ▼            ▼
                AES          DES          RC4
                 │            │            │
                 └────────────┼────────────┘
                              │
                       Private Storage
```

StudentVault harus terasa sebagai **private academic workspace untuk mahasiswa**, bukan sekadar demonstrasi algoritma enkripsi.

Kriptografi bekerja di belakang aplikasi, sedangkan pengguna berinteraksi dengan fitur yang familiar seperti Notes, Courses, Files, Shared Folders, Search, Starred, dan Trash.

Benchmark AES/DES/RC4 menjadi bagian evaluasi teknis di tahap akhir, bukan fokus utama pengalaman pengguna.
