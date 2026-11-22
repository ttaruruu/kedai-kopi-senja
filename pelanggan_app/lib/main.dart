
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

// Alamat API lokal. Ganti IP ini kalau alamat laptop berubah.
const String alamatApi =
    'http://192.168.1.5/kedai-kopi-senja/api/pelanggan';

// Warna aplikasi mengikuti tampilan website Kedai Kopi Senja.
const warnaCokelat = Color(0xFF3B2117);
const warnaOranye = Color(0xFFF47B2B);
const warnaKrem = Color(0xFFF5EAD9);
const warnaTeks = Color(0xFF3B2117);
const warnaAbu = Color(0xFF82756C);

void main() {
  // Ini bagian pertama yang dijalankan saat aplikasi dibuka.
  runApp(const KedaiKopiApp());
}

class KedaiKopiApp extends StatelessWidget {
  const KedaiKopiApp({super.key});

  @override
  Widget build(BuildContext context) {
    // Mengatur tema supaya warna semua halaman konsisten.
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      title: 'Kedai Kopi Senja',
      theme: ThemeData(
        useMaterial3: true,
        scaffoldBackgroundColor: warnaKrem,
        colorScheme: ColorScheme.fromSeed(
          seedColor: warnaCokelat,
          primary: warnaCokelat,
          secondary: warnaOranye,
        ),
      ),
      home: const LoginPage(),
    );
  }
}

// ==========================================
// HALAMAN LOGIN
// ==========================================

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  // Controller untuk mengambil isi kolom login.
  final nomorController = TextEditingController();
  final passwordController = TextEditingController();

  bool sembunyikanPassword = true;
  bool sedangLogin = false;

  @override
  void dispose() {
    // Controller dilepas saat halaman sudah tidak digunakan.
    nomorController.dispose();
    passwordController.dispose();
    super.dispose();
  }

  // Mengirim data login ke API PHP.
  Future<void> loginPelanggan() async {
    if (nomorController.text.trim().isEmpty ||
        passwordController.text.isEmpty) {
      tampilkanPesan(context, 'Nomor HP dan password wajib diisi.');
      return;
    }

    setState(() {
      sedangLogin = true;
    });

    try {
      final response = await http
          .post(
            Uri.parse('$alamatApi/login.php'),
            headers: {
              'Content-Type': 'application/json',
            },
            body: jsonEncode({
              'nomor_hp': nomorController.text.trim(),
              'password': passwordController.text,
            }),
          )
          .timeout(const Duration(seconds: 20));

      // Membaca jawaban JSON dari API.
      final hasil = jsonDecode(response.body);

      if (!mounted) return;

      if (response.statusCode == 200 &&
          hasil is Map &&
          hasil['success'] == true) {
        final token = hasil['token'];

        if (token == null || token.toString().isEmpty) {
          tampilkanPesan(context, 'Token login tidak ditemukan.');
          return;
        }

        // Login berhasil, lanjut ke halaman menu.
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (_) => HomePage(token: token.toString()),
          ),
        );
      } else {
        tampilkanPesan(
          context,
          hasil is Map
              ? hasil['message']?.toString() ?? 'Login gagal.'
              : 'Login gagal.',
        );
      }
    } catch (e) {
      if (!mounted) return;

      tampilkanPesan(
        context,
        'Tidak dapat terhubung ke server.',
      );
    } finally {
      if (mounted) {
        setState(() {
          sedangLogin = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 430),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Nama kedai dibuat sederhana seperti identitas website.
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: warnaCokelat,
                      borderRadius: BorderRadius.circular(5),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'KEDAI KOPI\nSENJA',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 27,
                            fontWeight: FontWeight.bold,
                            height: 1.1,
                          ),
                        ),
                        const SizedBox(height: 20),
                        Container(
                          width: 48,
                          height: 4,
                          color: warnaOranye,
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Temani harimu dengan secangkir kopi.',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 13,
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 24),

                  // Form login diletakkan dalam satu kartu putih.
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(22),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(5),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Masuk',
                          style: TextStyle(
                            color: warnaTeks,
                            fontSize: 23,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 22),

                        const Text('Nomor HP'),
                        const SizedBox(height: 8),

                        TextField(
                          controller: nomorController,
                          keyboardType: TextInputType.phone,
                          decoration: dekorasiInput(
                            'Masukkan nomor HP',
                          ),
                        ),

                        const SizedBox(height: 18),

                        const Text('Password'),
                        const SizedBox(height: 8),

                        TextField(
                          controller: passwordController,
                          obscureText: sembunyikanPassword,
                          decoration: dekorasiInput(
                            'Masukkan password',
                          ).copyWith(
                            // Tombol mata untuk mengatur tampilan password.
                            suffixIcon: IconButton(
                              onPressed: () {
                                setState(() {
                                  sembunyikanPassword =
                                      !sembunyikanPassword;
                                });
                              },
                              icon: Icon(
                                sembunyikanPassword
                                    ? Icons.visibility_off_outlined
                                    : Icons.visibility_outlined,
                                color: warnaAbu,
                              ),
                            ),
                          ),
                        ),

                        const SizedBox(height: 24),

                        SizedBox(
                          width: double.infinity,
                          height: 48,
                          child: ElevatedButton(
                            // Tombol dinonaktifkan saat login sedang diproses.
                            onPressed:
                                sedangLogin ? null : loginPelanggan,
                            style: gayaTombol(),
                            child: sedangLogin
                                ? const SizedBox(
                                    width: 20,
                                    height: 20,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: Colors.white,
                                    ),
                                  )
                                : const Text(
                                    'MASUK',
                                    style: TextStyle(
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                          ),
                        ),

                        const SizedBox(height: 14),

                        // Tombol ini membuka halaman pendaftaran.
                        Center(
                          child: TextButton(
                            onPressed: () {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (_) => const RegisterPage(),
                                ),
                              );
                            },
                            child: const Text(
                              'Belum punya akun? Daftar',
                              style: TextStyle(
                                color: warnaOranye,
                                fontSize: 13,
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 22),

                  const Center(
                    child: Text(
                      'KEDAI KOPI SENJA',
                      style: TextStyle(
                        color: warnaCokelat,
                        fontSize: 11,
                        letterSpacing: 2,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

// ==========================================
// HALAMAN DAFTAR
// ==========================================

class RegisterPage extends StatefulWidget {
  const RegisterPage({super.key});

  @override
  State<RegisterPage> createState() => _RegisterPageState();
}

class _RegisterPageState extends State<RegisterPage> {
  // Controller untuk data yang diisi pelanggan.
  final namaController = TextEditingController();
  final nomorController = TextEditingController();
  final passwordController = TextEditingController();
  final konfirmasiController = TextEditingController();

  bool sembunyikanPassword = true;
  bool sedangDaftar = false;

  @override
  void dispose() {
    // Lepaskan semua controller setelah halaman ditutup.
    namaController.dispose();
    nomorController.dispose();
    passwordController.dispose();
    konfirmasiController.dispose();
    super.dispose();
  }

  // Mengirim data pendaftaran ke API register.php.
  Future<void> daftarPelanggan() async {
    final nama = namaController.text.trim();
    final nomor = nomorController.text.trim();
    final password = passwordController.text;
    final konfirmasi = konfirmasiController.text;

    if (nama.isEmpty || nomor.isEmpty ||
        password.isEmpty || konfirmasi.isEmpty) {
      tampilkanPesan(context, 'Semua kolom wajib diisi.');
      return;
    }

    // Nomor HP harus berisi angka dan minimal 10 digit.
    if (!RegExp(r'^\d{10,20}$').hasMatch(nomor)) {
      tampilkanPesan(context, 'Nomor HP harus 10 sampai 20 digit.');
      return;
    }

    if (password.length < 8) {
      tampilkanPesan(context, 'Password minimal 8 karakter.');
      return;
    }

    if (password != konfirmasi) {
      tampilkanPesan(context, 'Konfirmasi password tidak sama.');
      return;
    }

    setState(() {
      sedangDaftar = true;
    });

    try {
      final response = await http
          .post(
            Uri.parse('$alamatApi/register.php'),
            headers: {
              'Content-Type': 'application/json',
            },
            body: jsonEncode({
              'nama': nama,
              'nomor_hp': nomor,
              'password': password,
            }),
          )
          .timeout(const Duration(seconds: 20));

      final hasil = jsonDecode(response.body);

      if (!mounted) return;

      if (response.statusCode == 200 &&
          hasil is Map &&
          hasil['success'] == true) {
        tampilkanPesan(
          context,
          hasil['message']?.toString() ?? 'Pendaftaran berhasil.',
        );

        // Kembali ke login setelah akun berhasil dibuat.
        Navigator.pop(context);
      } else {
        tampilkanPesan(
          context,
          hasil is Map
              ? hasil['message']?.toString() ?? 'Pendaftaran gagal.'
              : 'Pendaftaran gagal.',
        );
      }
    } catch (e) {
      if (!mounted) return;

      tampilkanPesan(
        context,
        'Tidak dapat terhubung ke server.',
      );
    } finally {
      if (mounted) {
        setState(() {
          sedangDaftar = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: warnaKrem,
        foregroundColor: warnaCokelat,
        title: const Text(
          'Daftar Akun',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 430),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(22),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(5),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Buat akun',
                      style: TextStyle(
                        color: warnaTeks,
                        fontSize: 23,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 22),

                    const Text('Nama Lengkap'),
                    const SizedBox(height: 8),
                    TextField(
                      controller: namaController,
                      textCapitalization: TextCapitalization.words,
                      decoration: dekorasiInput('Masukkan nama'),
                    ),

                    const SizedBox(height: 18),

                    const Text('Nomor HP'),
                    const SizedBox(height: 8),
                    TextField(
                      controller: nomorController,
                      keyboardType: TextInputType.phone,
                      decoration: dekorasiInput('Masukkan nomor HP'),
                    ),

                    const SizedBox(height: 18),

                    const Text('Password'),
                    const SizedBox(height: 8),
                    TextField(
                      controller: passwordController,
                      obscureText: sembunyikanPassword,
                      decoration: dekorasiInput('Minimal 8 karakter'),
                    ),

                    const SizedBox(height: 18),

                    const Text('Konfirmasi Password'),
                    const SizedBox(height: 8),
                    TextField(
                      controller: konfirmasiController,
                      obscureText: sembunyikanPassword,
                      decoration: dekorasiInput(
                        'Ulangi password',
                      ).copyWith(
                        suffixIcon: IconButton(
                          onPressed: () {
                            setState(() {
                              sembunyikanPassword =
                                  !sembunyikanPassword;
                            });
                          },
                          icon: Icon(
                            sembunyikanPassword
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                            color: warnaAbu,
                          ),
                        ),
                      ),
                    ),

                    const SizedBox(height: 24),

                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: ElevatedButton(
                        // Kirim data hanya saat tombol ditekan.
                        onPressed:
                            sedangDaftar ? null : daftarPelanggan,
                        style: gayaTombol(),
                        child: sedangDaftar
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : const Text(
                                'DAFTAR',
                                style: TextStyle(
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

// ==========================================
// HALAMAN MENU PELANGGAN
// ==========================================

class HomePage extends StatefulWidget {
  final String token;

  const HomePage({
    super.key,
    required this.token,
  });

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  List<dynamic> daftarMenu = [];
  bool sedangMemuat = true;
  String kategoriAktif = 'Semua';

  // Data menu dan jumlahnya disimpan berdasarkan ID menu.
  final Map<int, dynamic> dataKeranjang = {};
  final Map<int, int> jumlahKeranjang = {};

  int get totalItemKeranjang =>
      jumlahKeranjang.values.fold(0, (total, jumlah) => total + jumlah);

  int get subtotalKeranjang {
    int subtotal = 0;

    jumlahKeranjang.forEach((id, jumlah) {
      final menu = dataKeranjang[id];
      final harga = int.tryParse(menu['harga'].toString()) ?? 0;
      subtotal += harga * jumlah;
    });

    return subtotal;
  }

  @override
  void initState() {
    super.initState();
    ambilMenu();
  }

  // Mengambil menu aktif dari server.
  Future<void> ambilMenu() async {
    setState(() => sedangMemuat = true);

    try {
      final response = await http
          .get(Uri.parse('$alamatApi/menu.php'))
          .timeout(const Duration(seconds: 20));
      final hasil = jsonDecode(response.body);

      if (!mounted) return;

      if (response.statusCode == 200 &&
          hasil is Map &&
          hasil['success'] == true) {
        setState(() {
          daftarMenu = hasil['data'] is List ? hasil['data'] : [];
          sedangMemuat = false;
        });
      } else {
        setState(() => sedangMemuat = false);
        tampilkanPesan(
          context,
          hasil is Map
              ? hasil['message']?.toString() ?? 'Gagal mengambil menu.'
              : 'Gagal mengambil menu.',
        );
      }
    } catch (_) {
      if (!mounted) return;
      setState(() => sedangMemuat = false);
      tampilkanPesan(context, 'Tidak dapat terhubung ke server.');
    }
  }

  // Menambahkan satu porsi menu ke keranjang.
  void tambahKeKeranjang(dynamic menu) {
    final id = int.tryParse(menu['id'].toString());

    if (id == null) {
      tampilkanPesan(context, 'ID menu tidak valid.');
      return;
    }

    setState(() {
      dataKeranjang[id] = menu;
      jumlahKeranjang[id] = (jumlahKeranjang[id] ?? 0) + 1;
    });

    tampilkanPesan(
      context,
      '${menu['nama_menu']} ditambahkan ke keranjang.',
    );
  }

  // Mengurangi jumlah; kalau tinggal satu, item dihapus dari keranjang.
  void kurangiKeranjang(int id) {
    setState(() {
      final jumlah = jumlahKeranjang[id] ?? 0;

      if (jumlah <= 1) {
        jumlahKeranjang.remove(id);
        dataKeranjang.remove(id);
      } else {
        jumlahKeranjang[id] = jumlah - 1;
      }
    });
  }

  List<dynamic> get menuDitampilkan {
    if (kategoriAktif == 'Semua') return daftarMenu;

    return daftarMenu.where((menu) {
      return menu['kategori'] == kategoriAktif;
    }).toList();
  }

  // Mengubah angka harga menjadi format Rupiah.
  String formatRupiah(dynamic harga) {
    final angka = int.tryParse(harga.toString()) ?? 0;
    final teks = angka.toString();
    final hasil = StringBuffer();

    for (int i = 0; i < teks.length; i++) {
      hasil.write(teks[i]);
      final sisa = teks.length - i - 1;
      if (sisa > 0 && sisa % 3 == 0) hasil.write('.');
    }

    return 'Rp$hasil';
  }

  // Keranjang hanya untuk memeriksa pesanan sebelum masuk checkout.
  void bukaKeranjang() {
    if (jumlahKeranjang.isEmpty) {
      tampilkanPesan(context, 'Keranjang masih kosong.');
      return;
    }

    showModalBottomSheet(
      context: context,
      backgroundColor: warnaKrem,
      isScrollControlled: true,
      builder: (modalContext) {
        return StatefulBuilder(
          builder: (modalContext, setModalState) {
            return SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Keranjang',
                      style: TextStyle(
                        fontSize: 21,
                        fontWeight: FontWeight.bold,
                        color: warnaCokelat,
                      ),
                    ),
                    const SizedBox(height: 16),
                    ConstrainedBox(
                      constraints: const BoxConstraints(maxHeight: 330),
                      child: ListView(
                        shrinkWrap: true,
                        children: jumlahKeranjang.keys.toList().map((id) {
                          final menu = dataKeranjang[id];
                          final jumlah = jumlahKeranjang[id] ?? 0;
                          final harga =
                              int.tryParse(menu['harga'].toString()) ?? 0;

                          return Container(
                            margin: const EdgeInsets.only(bottom: 10),
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(5),
                            ),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        menu['nama_menu']?.toString() ?? '-',
                                        style: const TextStyle(
                                          fontWeight: FontWeight.bold,
                                          color: warnaCokelat,
                                        ),
                                      ),
                                      const SizedBox(height: 5),
                                      Text(
                                        formatRupiah(harga * jumlah),
                                        style: const TextStyle(
                                          color: warnaOranye,
                                          fontWeight: FontWeight.bold,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                IconButton(
                                  onPressed: () {
                                    setModalState(() => kurangiKeranjang(id));
                                  },
                                  icon: const Icon(
                                    Icons.remove_circle_outline,
                                    color: warnaCokelat,
                                  ),
                                ),
                                Text(
                                  '$jumlah',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                IconButton(
                                  onPressed: () {
                                    setModalState(
                                      () => tambahKeKeranjang(menu),
                                    );
                                  },
                                  icon: const Icon(
                                    Icons.add_circle_outline,
                                    color: warnaOranye,
                                  ),
                                ),
                              ],
                            ),
                          );
                        }).toList(),
                      ),
                    ),
                    const Divider(),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text(
                          'Subtotal',
                          style: TextStyle(fontWeight: FontWeight.bold),
                        ),
                        Text(
                          formatRupiah(subtotalKeranjang),
                          style: const TextStyle(
                            color: warnaOranye,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => Navigator.pop(modalContext),
                            child: const Text('TUTUP'),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: ElevatedButton(
                            style: gayaTombol(),
                            onPressed: jumlahKeranjang.isEmpty
                                ? null
                                : () async {
                                    Navigator.pop(modalContext);

                                    final hasil = await Navigator.push<bool>(
                                      context,
                                      MaterialPageRoute(
                                        builder: (_) => CheckoutPage(
                                          token: widget.token,
                                          keranjang: Map<int, dynamic>.from(
                                            dataKeranjang,
                                          ),
                                          jumlah: Map<int, int>.from(
                                            jumlahKeranjang,
                                          ),
                                        ),
                                      ),
                                    );

                                    // Keranjang dikosongkan hanya jika pesanan berhasil.
                                    if (hasil == true && mounted) {
                                      setState(() {
                                        dataKeranjang.clear();
                                        jumlahKeranjang.clear();
                                      });
                                      tampilkanPesan(
                                        context,
                                        'Pesanan berhasil dikirim ke kasir.',
                                      );
                                    }
                                  },
                            child: const Text('CHECKOUT'),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: warnaKrem,
        foregroundColor: warnaCokelat,
        title: const Text(
          'KEDAI KOPI SENJA',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        actions: [
          IconButton(
            onPressed: bukaKeranjang,
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.shopping_bag_outlined),
                if (totalItemKeranjang > 0)
                  Positioned(
                    right: -8,
                    top: -6,
                    child: Container(
                      padding: const EdgeInsets.all(4),
                      decoration: const BoxDecoration(
                        color: warnaOranye,
                        shape: BoxShape.circle,
                      ),
                      child: Text(
                        '$totalItemKeranjang',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: ambilMenu,
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            const Text(
              'Menu',
              style: TextStyle(
                color: warnaTeks,
                fontSize: 23,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 16),
            Wrap(
              spacing: 8,
              children: ['Semua', 'Minuman', 'Makanan'].map((kategori) {
                final aktif = kategoriAktif == kategori;

                return ChoiceChip(
                  label: Text(kategori),
                  selected: aktif,
                  selectedColor: warnaCokelat,
                  backgroundColor: Colors.white,
                  labelStyle: TextStyle(
                    color: aktif ? Colors.white : warnaTeks,
                    fontSize: 13,
                  ),
                  onSelected: (_) {
                    setState(() => kategoriAktif = kategori);
                  },
                );
              }).toList(),
            ),
            const SizedBox(height: 18),
            if (sedangMemuat)
              const Padding(
                padding: EdgeInsets.all(35),
                child: Center(
                  child: CircularProgressIndicator(color: warnaOranye),
                ),
              )
            else if (menuDitampilkan.isEmpty)
              const Padding(
                padding: EdgeInsets.all(30),
                child: Center(child: Text('Menu belum tersedia.')),
              )
            else
              ...menuDitampilkan.map((menu) {
                return Container(
                  margin: const EdgeInsets.only(bottom: 12),
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(5),
                  ),
                  child: Row(
                    children: [
                      Container(
                        width: 52,
                        height: 52,
                        decoration: BoxDecoration(
                          color: warnaKrem,
                          borderRadius: BorderRadius.circular(5),
                        ),
                        child: Icon(
                          menu['kategori'] == 'Makanan'
                              ? Icons.restaurant_outlined
                              : Icons.coffee_outlined,
                          color: warnaCokelat,
                          size: 27,
                        ),
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              menu['nama_menu']?.toString() ?? '-',
                              style: const TextStyle(
                                color: warnaTeks,
                                fontWeight: FontWeight.bold,
                                fontSize: 15,
                              ),
                            ),
                            const SizedBox(height: 5),
                            Text(
                              menu['kategori']?.toString() ?? '-',
                              style: const TextStyle(
                                color: warnaAbu,
                                fontSize: 12,
                              ),
                            ),
                            const SizedBox(height: 5),
                            Text(
                              formatRupiah(menu['harga']),
                              style: const TextStyle(
                                color: warnaOranye,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        onPressed: () => tambahKeKeranjang(menu),
                        icon: const Icon(
                          Icons.add_circle,
                          color: warnaOranye,
                          size: 28,
                        ),
                      ),
                    ],
                  ),
                );
              }),
          ],
        ),
      ),
    );
  }
}

// ==========================================
// HALAMAN CHECKOUT
// ==========================================

class CheckoutPage extends StatefulWidget {
  final String token;
  final Map<int, dynamic> keranjang;
  final Map<int, int> jumlah;

  const CheckoutPage({
    super.key,
    required this.token,
    required this.keranjang,
    required this.jumlah,
  });

  @override
  State<CheckoutPage> createState() => _CheckoutPageState();
}

class _CheckoutPageState extends State<CheckoutPage> {
  int? nomorMeja;
  String metodePembayaran = 'Tunai';
  bool sedangMemesan = false;

  int get subtotal {
    int hasil = 0;
    widget.jumlah.forEach((id, jumlah) {
      final menu = widget.keranjang[id];
      final harga = int.tryParse(menu['harga'].toString()) ?? 0;
      hasil += harga * jumlah;
    });
    return hasil;
  }

  int get biayaLayanan => (subtotal * 0.05).round();
  int get pajak => ((subtotal + biayaLayanan) * 0.10).round();
  int get total => subtotal + biayaLayanan + pajak;

  String formatRupiah(int angka) {
    final teks = angka.toString();
    final hasil = StringBuffer();

    for (int i = 0; i < teks.length; i++) {
      hasil.write(teks[i]);
      final sisa = teks.length - i - 1;
      if (sisa > 0 && sisa % 3 == 0) hasil.write('.');
    }

    return 'Rp$hasil';
  }

  // Mengirim pesanan dan detail item ke endpoint pesan.php.
  Future<void> kirimPesanan() async {
    if (nomorMeja == null) {
      tampilkanPesan(context, 'Pilih nomor meja terlebih dahulu.');
      return;
    }

    if (widget.jumlah.isEmpty) {
      tampilkanPesan(context, 'Keranjang masih kosong.');
      return;
    }

    setState(() => sedangMemesan = true);

    try {
      final items = widget.jumlah.entries.map((entry) {
        return {
          'menu_id': entry.key,
          'jumlah': entry.value,
        };
      }).toList();

      final response = await http
          .post(
            Uri.parse('$alamatApi/pesan.php'),
            headers: {
              'Content-Type': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
            body: jsonEncode({
              'nomor_meja': nomorMeja,
              'metode_pembayaran': metodePembayaran,
              'items': items,
            }),
          )
          .timeout(const Duration(seconds: 30));

      final hasil = jsonDecode(response.body);

      if (!mounted) return;

      if (response.statusCode >= 200 &&
          response.statusCode < 300 &&
          hasil is Map &&
          hasil['success'] == true) {
        // Kembali ke halaman menu dengan tanda bahwa pesanan berhasil.
        Navigator.pop(context, true);
      } else {
        tampilkanPesan(
          context,
          hasil is Map
              ? hasil['message']?.toString() ?? 'Pesanan gagal dibuat.'
              : 'Pesanan gagal dibuat.',
        );
      }
    } catch (_) {
      if (!mounted) return;
      tampilkanPesan(
        context,
        'Tidak dapat mengirim pesanan. Periksa koneksi ke server.',
      );
    } finally {
      if (mounted) setState(() => sedangMemesan = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: warnaKrem,
        foregroundColor: warnaCokelat,
        title: const Text(
          'Checkout',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            const Text(
              'Detail Pesanan',
              style: TextStyle(
                color: warnaCokelat,
                fontSize: 21,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 12),
            ...widget.jumlah.entries.map((entry) {
              final menu = widget.keranjang[entry.key];
              final harga = int.tryParse(menu['harga'].toString()) ?? 0;

              return Container(
                margin: const EdgeInsets.only(bottom: 9),
                padding: const EdgeInsets.all(13),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(5),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        menu['nama_menu']?.toString() ?? '-',
                        style: const TextStyle(fontWeight: FontWeight.w600),
                      ),
                    ),
                    Text('${entry.value} x ${formatRupiah(harga)}'),
                  ],
                ),
              );
            }),
            const SizedBox(height: 18),
            const Text(
              'Nomor Meja',
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            DropdownButtonFormField<int>(
              value: nomorMeja,
              decoration: dekorasiInput('Pilih nomor meja'),
              items: List.generate(10, (index) => index + 1)
                  .map(
                    (nomor) => DropdownMenuItem(
                      value: nomor,
                      child: Text('Meja $nomor'),
                    ),
                  )
                  .toList(),
              onChanged: sedangMemesan
                  ? null
                  : (nilai) => setState(() => nomorMeja = nilai),
            ),
            const SizedBox(height: 18),
            const Text(
              'Metode Pembayaran',
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border.all(color: const Color(0xFFE8D5C4)),
                borderRadius: BorderRadius.circular(5),
              ),
              child: DropdownButtonHideUnderline(
                child: DropdownButton<String>(
                  value: metodePembayaran,
                  isExpanded: true,
                  items: const [
                    DropdownMenuItem(value: 'Tunai', child: Text('Tunai')),
                    DropdownMenuItem(value: 'QRIS', child: Text('QRIS')),
                  ],
                  onChanged: sedangMemesan
                      ? null
                      : (nilai) {
                          if (nilai != null) {
                            setState(() => metodePembayaran = nilai);
                          }
                        },
                ),
              ),
            ),
            const SizedBox(height: 22),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(5),
              ),
              child: Column(
                children: [
                  _barisTotal('Subtotal', formatRupiah(subtotal)),
                  const SizedBox(height: 10),
                  _barisTotal('Biaya layanan (5%)', formatRupiah(biayaLayanan)),
                  const SizedBox(height: 10),
                  _barisTotal('Pajak (10%)', formatRupiah(pajak)),
                  const Divider(height: 24),
                  _barisTotal(
                    'Total perkiraan',
                    formatRupiah(total),
                    tebal: true,
                  ),
                  const SizedBox(height: 8),
                  const Text(
                    'Total akhir mengikuti perhitungan dari server.',
                    style: TextStyle(color: warnaAbu, fontSize: 11),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            SizedBox(
              height: 48,
              child: ElevatedButton(
                style: gayaTombol(),
                onPressed: sedangMemesan ? null : kirimPesanan,
                child: sedangMemesan
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Text(
                        'BUAT PESANAN',
                        style: TextStyle(fontWeight: FontWeight.bold),
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // Satu baris ringkasan harga supaya tampilannya tetap rapi.
  Widget _barisTotal(String judul, String nilai, {bool tebal = false}) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          judul,
          style: TextStyle(
            fontWeight: tebal ? FontWeight.bold : FontWeight.normal,
          ),
        ),
        Text(
          nilai,
          style: TextStyle(
            color: tebal ? warnaOranye : warnaTeks,
            fontWeight: tebal ? FontWeight.bold : FontWeight.normal,
          ),
        ),
      ],
    );
  }
}

// ==========================================
// KOMPONEN BANTUAN
// ==========================================

// Satu dekorasi input dipakai berulang agar bentuk kolom seragam.
InputDecoration dekorasiInput(String petunjuk) {
  return InputDecoration(
    hintText: petunjuk,
    hintStyle: const TextStyle(
      color: Color(0xFFAA9C91),
      fontSize: 13,
    ),
    filled: true,
    fillColor: Colors.white,
    contentPadding: const EdgeInsets.symmetric(
      horizontal: 15,
      vertical: 15,
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(5),
      borderSide: const BorderSide(
        color: Color(0xFFE8D5C4),
      ),
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(5),
      borderSide: const BorderSide(
        color: warnaOranye,
        width: 1.5,
      ),
    ),
  );
}

// Gaya tombol utama supaya tombol login dan daftar seragam.
ButtonStyle gayaTombol() {
  return ElevatedButton.styleFrom(
    backgroundColor: warnaOranye,
    foregroundColor: Colors.white,
    disabledBackgroundColor: warnaOranye.withOpacity(0.6),
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(5),
    ),
    elevation: 0,
  );
}

// Pesan singkat untuk memberi tahu hasil proses ke pelanggan.
void tampilkanPesan(BuildContext context, String pesan) {
  ScaffoldMessenger.of(context).showSnackBar(
    SnackBar(content: Text(pesan)),
  );
}