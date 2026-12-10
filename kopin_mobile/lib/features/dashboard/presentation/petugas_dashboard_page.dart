import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_colors.dart';
import '../../admin/presentation/admin_pages.dart';
import '../../auth/providers/auth_provider.dart';
import '../../profile/presentation/profile_page.dart';

class PetugasDashboardPage extends StatefulWidget {
  const PetugasDashboardPage({super.key});

  @override
  State<PetugasDashboardPage> createState() => _PetugasDashboardPageState();
}

class _PetugasDashboardPageState extends State<PetugasDashboardPage> {
  int _index = 0;

  static const _titles = [
    'Dashboard Petugas',
    'Simpan Pinjam',
    'Produk & Stok',
    'Penjualan',
    'Profil Petugas',
  ];

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;

    final pages = [
      ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: AppColors.primary,
              borderRadius: BorderRadius.circular(16),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Selamat Datang, ${user?.nama ?? 'Petugas'}',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Operator Layanan Simpan Pinjam & Toko Koperasi',
                  style: TextStyle(color: Colors.white70, fontSize: 12),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Card(
            child: ListTile(
              leading: const Icon(Icons.savings_outlined, color: AppColors.success),
              title: const Text('Verifikasi Simpanan & Pencairan Pinjaman'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => setState(() => _index = 1),
            ),
          ),
          Card(
            child: ListTile(
              leading: const Icon(Icons.inventory_2_outlined, color: AppColors.secondary),
              title: const Text('Kelola Produk & Mutasi Stok'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => setState(() => _index = 2),
            ),
          ),
          Card(
            child: ListTile(
              leading: const Icon(Icons.receipt_long_outlined, color: AppColors.warning),
              title: const Text('Verifikasi Pembayaran & Pesanan'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => setState(() => _index = 3),
            ),
          ),
        ],
      ),
      const SimpanPinjamOpsPage(isAdmin: false),
      const ProdukStokOpsPage(),
      const PenjualanOpsPage(),
      const ProfilePage(),
    ];

    return Scaffold(
      appBar: AppBar(title: Text(_titles[_index])),
      body: pages[_index],
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.dashboard_outlined), label: 'Dashboard'),
          NavigationDestination(icon: Icon(Icons.account_balance_outlined), label: 'Simpan Pinjam'),
          NavigationDestination(icon: Icon(Icons.inventory_2_outlined), label: 'Produk'),
          NavigationDestination(icon: Icon(Icons.receipt_long_outlined), label: 'Penjualan'),
          NavigationDestination(icon: Icon(Icons.person_outline), label: 'Profil'),
        ],
      ),
    );
  }
}
