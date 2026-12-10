import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/data/kopin_repository.dart';
import '../../auth/providers/auth_provider.dart';
import '../../belanja/presentation/belanja_page.dart';
import '../../pinjaman/presentation/pinjaman_page.dart';
import '../../profile/presentation/profile_page.dart';
import '../../simpanan/presentation/simpanan_page.dart';

class AnggotaDashboardPage extends StatefulWidget {
  const AnggotaDashboardPage({super.key});

  @override
  State<AnggotaDashboardPage> createState() => _AnggotaDashboardPageState();
}

class _AnggotaDashboardPageState extends State<AnggotaDashboardPage> {
  int _index = 0;

  static const _titles = [
    'Beranda KOPIN',
    'Simpanan',
    'Pinjaman & Angsuran',
    'Belanja Koperasi',
    'Profil Saya',
  ];

  @override
  Widget build(BuildContext context) {
    final pages = [
      _BerandaAnggotaTab(onNavigate: (i) => setState(() => _index = i)),
      const SimpananPage(),
      const PinjamanPage(),
      const BelanjaPage(),
      const ProfilePage(),
    ];

    return Scaffold(
      appBar: AppBar(title: Text(_titles[_index])),
      body: pages[_index],
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.home_outlined), label: 'Beranda'),
          NavigationDestination(icon: Icon(Icons.savings_outlined), label: 'Simpanan'),
          NavigationDestination(icon: Icon(Icons.account_balance_wallet_outlined), label: 'Pinjaman'),
          NavigationDestination(icon: Icon(Icons.storefront_outlined), label: 'Belanja'),
          NavigationDestination(icon: Icon(Icons.person_outline), label: 'Profil'),
        ],
      ),
    );
  }
}

class _BerandaAnggotaTab extends StatefulWidget {
  const _BerandaAnggotaTab({required this.onNavigate});

  final ValueChanged<int> onNavigate;

  @override
  State<_BerandaAnggotaTab> createState() => _BerandaAnggotaTabState();
}

class _BerandaAnggotaTabState extends State<_BerandaAnggotaTab> {
  String _saldo = '0';

  @override
  void initState() {
    super.initState();
    _loadSaldo();
  }

  Future<void> _loadSaldo() async {
    try {
      final res = await context.read<KopinRepository>().getSavings();
      final meta = (res['meta'] as Map<String, dynamic>?) ?? {};
      final saldoMap = (meta['saldo'] as Map<String, dynamic>?) ?? {};
      if (!mounted) return;
      setState(() {
        _saldo = (saldoMap['total_saldo'] ?? '0').toString();
      });
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;

    return RefreshIndicator(
      onRefresh: _loadSaldo,
      child: ListView(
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
                  'Halo, ${user?.nama ?? 'Anggota'}',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                if (user?.anggota?.nomorAnggota != null)
                  Text(
                    'No. Anggota: ${user!.anggota!.nomorAnggota}',
                    style: const TextStyle(color: Colors.white70, fontSize: 12),
                  ),
                const SizedBox(height: 14),
                const Text(
                  'Total Saldo Simpanan',
                  style: TextStyle(color: Colors.white70, fontSize: 12),
                ),
                Text(
                  Formatters.rupiah(_saldo),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 26,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 18),
          const Text(
            'Layanan Koperasi',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 10),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            childAspectRatio: 1.45,
            children: [
              _QuickMenuCard(
                icon: Icons.savings_outlined,
                title: 'Simpanan',
                subtitle: 'Setor & cek saldo',
                color: AppColors.success,
                onTap: () => widget.onNavigate(1),
              ),
              _QuickMenuCard(
                icon: Icons.account_balance_wallet_outlined,
                title: 'Pinjaman',
                subtitle: 'Simulasi & angsuran',
                color: AppColors.secondary,
                onTap: () => widget.onNavigate(2),
              ),
              _QuickMenuCard(
                icon: Icons.storefront_outlined,
                title: 'Belanja',
                subtitle: 'Katalog & pesanan',
                color: AppColors.warning,
                onTap: () => widget.onNavigate(3),
              ),
              _QuickMenuCard(
                icon: Icons.person_outline,
                title: 'Profil',
                subtitle: 'Akun & notifikasi',
                color: AppColors.primary,
                onTap: () => widget.onNavigate(4),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _QuickMenuCard extends StatelessWidget {
  const _QuickMenuCard({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.color,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final Color color;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, color: color, size: 28),
              const SizedBox(height: 8),
              Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
              Text(
                subtitle,
                style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
