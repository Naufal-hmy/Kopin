import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/error_view.dart';
import '../../../core/widgets/loading_view.dart';
import '../../../shared/data/kopin_repository.dart';
import '../../admin/presentation/admin_pages.dart';
import '../../profile/presentation/profile_page.dart';

class AdminDashboardPage extends StatefulWidget {
  const AdminDashboardPage({super.key});

  @override
  State<AdminDashboardPage> createState() => _AdminDashboardPageState();
}

class _AdminDashboardPageState extends State<AdminDashboardPage> {
  int _index = 0;

  static const _titles = [
    'Dashboard Admin',
    'Keanggotaan',
    'Simpan Pinjam',
    'Produk & Penjualan',
    'Audit & Profil',
  ];

  @override
  Widget build(BuildContext context) {
    final pages = [
      const _AdminSummaryTab(),
      const KeanggotaanAdminPage(),
      const SimpanPinjamOpsPage(isAdmin: true),
      DefaultTabController(
        length: 2,
        child: Column(
          children: [
            Container(
              color: Colors.white,
              child: const TabBar(
                labelColor: AppColors.primary,
                indicatorColor: AppColors.primary,
                tabs: [
                  Tab(text: 'Produk & Stok'),
                  Tab(text: 'Penjualan'),
                ],
              ),
            ),
            const Expanded(
              child: TabBarView(
                children: [
                  ProdukStokOpsPage(),
                  PenjualanOpsPage(),
                ],
              ),
            ),
          ],
        ),
      ),
      DefaultTabController(
        length: 2,
        child: Column(
          children: [
            Container(
              color: Colors.white,
              child: const TabBar(
                labelColor: AppColors.primary,
                indicatorColor: AppColors.primary,
                tabs: [
                  Tab(text: 'Audit Log'),
                  Tab(text: 'Profil'),
                ],
              ),
            ),
            const Expanded(
              child: TabBarView(
                children: [
                  LaporanAuditAdminPage(),
                  ProfilePage(),
                ],
              ),
            ),
          ],
        ),
      ),
    ];

    return Scaffold(
      appBar: AppBar(title: Text(_titles[_index])),
      body: pages[_index],
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.dashboard_outlined), label: 'Dashboard'),
          NavigationDestination(icon: Icon(Icons.group_outlined), label: 'Anggota'),
          NavigationDestination(icon: Icon(Icons.account_balance_outlined), label: 'Simpan Pinjam'),
          NavigationDestination(icon: Icon(Icons.storefront_outlined), label: 'Toko'),
          NavigationDestination(icon: Icon(Icons.admin_panel_settings_outlined), label: 'Audit'),
        ],
      ),
    );
  }
}

class _AdminSummaryTab extends StatefulWidget {
  const _AdminSummaryTab();

  @override
  State<_AdminSummaryTab> createState() => _AdminSummaryTabState();
}

class _AdminSummaryTabState extends State<_AdminSummaryTab> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _summary = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await context.read<KopinRepository>().getSummary();
      setState(() {
        _summary = data;
        _loading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView(message: 'Memuat ringkasan koperasi...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            childAspectRatio: 1.5,
            children: [
              _StatCard(
                label: 'Anggota Aktif',
                value: '${_summary['anggota_aktif'] ?? 0}',
                color: AppColors.success,
              ),
              _StatCard(
                label: 'Pendaftaran Pending',
                value: '${_summary['pendaftaran_pending'] ?? 0}',
                color: AppColors.warning,
              ),
              _StatCard(
                label: 'Total Simpanan',
                value: Formatters.rupiah(_summary['total_simpanan'] ?? 0),
                color: AppColors.primary,
              ),
              _StatCard(
                label: 'Pinjaman Aktif',
                value: '${_summary['pinjaman_aktif'] ?? 0}',
                color: AppColors.secondary,
              ),
              _StatCard(
                label: 'Total Penjualan',
                value: Formatters.rupiah(_summary['total_penjualan'] ?? 0),
                color: AppColors.primary,
              ),
              _StatCard(
                label: 'Kas Bersih',
                value: Formatters.rupiah(_summary['kas_bersih'] ?? 0),
                color: AppColors.success,
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  const _StatCard({
    required this.label,
    required this.value,
    required this.color,
  });

  final String label;
  final String value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text(
              label,
              style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
            ),
            const SizedBox(height: 6),
            Text(
              value,
              style: TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w700,
                color: color,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
