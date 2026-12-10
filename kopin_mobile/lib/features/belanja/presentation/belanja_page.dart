import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/confirm_dialog.dart';
import '../../../core/widgets/empty_view.dart';
import '../../../core/widgets/error_view.dart';
import '../../../core/widgets/kopin_button.dart';
import '../../../core/widgets/loading_view.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../shared/data/kopin_repository.dart';

class BelanjaPage extends StatefulWidget {
  const BelanjaPage({super.key});

  @override
  State<BelanjaPage> createState() => _BelanjaPageState();
}

class _BelanjaPageState extends State<BelanjaPage> {
  bool _loading = true;
  String? _error;
  List<dynamic> _products = [];
  List<dynamic> _orders = [];
  Map<String, dynamic> _cart = {};
  final _searchCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final repo = context.read<KopinRepository>();
      final results = await Future.wait([
        repo.getProducts(query: _searchCtrl.text),
        repo.getCart(),
        repo.getOrders(),
      ]);
      setState(() {
        _products = results[0] as List<dynamic>;
        _cart = results[1] as Map<String, dynamic>;
        _orders = results[2] as List<dynamic>;
        _loading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _addToCart(int produkId, String nama, {int jumlah = 1}) async {
    try {
      await context.read<KopinRepository>().addToCart(produkId, jumlah);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('$nama ($jumlah) ditambahkan ke keranjang.')),
      );
      _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _showProductDetail(Map<String, dynamic> p) async {
    final stok = (p['stok_saat_ini'] as num).toInt();
    final kategori = p['kategori'] as Map<String, dynamic>?;
    final fotoUrl = p['foto_url'] as String?;
    int qty = 1;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: fotoUrl != null
                    ? Image.network(
                        fotoUrl,
                        height: 160,
                        fit: BoxFit.cover,
                        errorBuilder: (_, _, _) => Container(
                          height: 140,
                          color: AppColors.background,
                          child: const Icon(Icons.inventory_2_outlined, size: 48, color: AppColors.textSecondary),
                        ),
                      )
                    : Container(
                        height: 140,
                        color: AppColors.background,
                        child: const Icon(Icons.inventory_2_outlined, size: 48, color: AppColors.textSecondary),
                      ),
              ),
              const SizedBox(height: 14),
              Text(
                p['nama'] as String,
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 4),
              Text(
                'SKU: ${p['sku']} • ${kategori?['nama'] ?? 'Umum'}',
                style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
              ),
              const SizedBox(height: 8),
              Text(
                '${Formatters.rupiah(p['harga_jual'])} / ${p['satuan']}',
                style: const TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w700,
                  color: AppColors.primary,
                ),
              ),
              const SizedBox(height: 6),
              Text('Stok tersedia: $stok ${p['satuan']}'),
              if (p['deskripsi'] != null && (p['deskripsi'] as String).isNotEmpty) ...[
                const SizedBox(height: 8),
                Text(
                  p['deskripsi'] as String,
                  style: const TextStyle(color: AppColors.textSecondary),
                ),
              ],
              const SizedBox(height: 14),
              if (stok > 0) ...[
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Jumlah Beli', style: TextStyle(fontWeight: FontWeight.w600)),
                    Row(
                      children: [
                        IconButton(
                          onPressed: qty > 1 ? () => setModalState(() => qty--) : null,
                          icon: const Icon(Icons.remove_circle_outline),
                        ),
                        Text('$qty', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                        IconButton(
                          onPressed: qty < stok ? () => setModalState(() => qty++) : null,
                          icon: const Icon(Icons.add_circle_outline),
                        ),
                      ],
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                KopinButton(
                  label: 'Tambah ke Keranjang',
                  icon: Icons.add_shopping_cart,
                  onPressed: () {
                    Navigator.of(ctx).pop();
                    _addToCart((p['id'] as num).toInt(), p['nama'] as String, jumlah: qty);
                  },
                ),
              ] else
                const KopinButton(label: 'Stok Habis', onPressed: null),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _showCartSheet() async {
    final items = (_cart['items'] as List?) ?? [];
    String metode = 'TRANSFER';

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Keranjang Belanja',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 12),
              if (items.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 20),
                  child: Text('Keranjang masih kosong.', textAlign: TextAlign.center),
                )
              else ...[
                ...items.map((item) {
                  final produk = item['produk'] as Map<String, dynamic>?;
                  return ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(produk?['nama'] as String? ?? 'Produk'),
                    subtitle: Text('${item['jumlah']} x ${Formatters.rupiah(produk?['harga_jual'] ?? 0)}'),
                    trailing: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          Formatters.rupiah(item['subtotal']),
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                        IconButton(
                          icon: const Icon(Icons.delete_outline, color: AppColors.danger),
                          onPressed: () async {
                            await context
                                .read<KopinRepository>()
                                .removeCartItem((item['id'] as num).toInt());
                            if (ctx.mounted) Navigator.of(ctx).pop();
                            _load();
                          },
                        ),
                      ],
                    ),
                  );
                }),
                const Divider(),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Total Estimasi', style: TextStyle(fontWeight: FontWeight.w700)),
                    Text(
                      Formatters.rupiah(_cart['total_estimasi'] ?? 0),
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: AppColors.primary,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: metode,
                  decoration: const InputDecoration(labelText: 'Metode Pembayaran'),
                  items: const [
                    DropdownMenuItem(value: 'TRANSFER', child: Text('Transfer')),
                    DropdownMenuItem(value: 'CASH', child: Text('Tunai')),
                  ],
                  onChanged: (v) {
                    if (v != null) setModalState(() => metode = v);
                  },
                ),
                const SizedBox(height: 16),
                KopinButton(
                  label: 'Checkout Sekarang',
                  onPressed: () async {
                    final ok = await showKopinConfirmDialog(
                      ctx,
                      title: 'Konfirmasi Checkout',
                      message:
                          'Buat pesanan sebesar ${Formatters.rupiah(_cart['total_estimasi'] ?? 0)}?',
                    );
                    if (!ok || !ctx.mounted) return;
                    Navigator.of(ctx).pop();
                    await _checkout(metode);
                  },
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _checkout(String metode) async {
    try {
      await context.read<KopinRepository>().checkout(metode);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Checkout berhasil dibuat!')),
      );
      _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _bayarPesanan(int orderId, String nomor) async {
    final ok = await showKopinConfirmDialog(
      context,
      title: 'Bayar Pesanan',
      message: 'Kirim konfirmasi pembayaran untuk pesanan $nomor?',
    );
    if (!ok || !mounted) return;
    try {
      await context.read<KopinRepository>().payOrder(orderId, 'TRANSFER');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pembayaran pesanan menunggu verifikasi petugas.')),
      );
      _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView(message: 'Memuat katalog belanja...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);

    final cartItems = (_cart['items'] as List?) ?? [];

    return DefaultTabController(
      length: 2,
      child: Column(
        children: [
          Container(
            color: Colors.white,
            child: const TabBar(
              labelColor: AppColors.primary,
              indicatorColor: AppColors.primary,
              tabs: [
                Tab(text: 'Katalog Produk'),
                Tab(text: 'Pesanan Saya'),
              ],
            ),
          ),
          Expanded(
            child: TabBarView(
              children: [
                RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: TextField(
                              controller: _searchCtrl,
                              decoration: const InputDecoration(
                                hintText: 'Cari produk atau SKU...',
                                prefixIcon: Icon(Icons.search),
                              ),
                              onSubmitted: (_) => _load(),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Badge(
                            label: Text('${cartItems.length}'),
                            child: IconButton.filled(
                              onPressed: _showCartSheet,
                              icon: const Icon(Icons.shopping_cart_outlined),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      if (_products.isEmpty)
                        const EmptyView(title: 'Produk tidak ditemukan')
                      else
                        ..._products.map((raw) {
                          final p = raw as Map<String, dynamic>;
                          final stok = (p['stok_saat_ini'] as num).toInt();
                          final fotoUrl = p['foto_url'] as String?;
                          return Card(
                            margin: const EdgeInsets.only(bottom: 10),
                            child: ListTile(
                              onTap: () => _showProductDetail(p),
                              leading: ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: fotoUrl != null
                                    ? Image.network(
                                        fotoUrl,
                                        width: 46,
                                        height: 46,
                                        fit: BoxFit.cover,
                                        errorBuilder: (_, _, _) => const Icon(Icons.inventory_2_outlined),
                                      )
                                    : const Icon(Icons.inventory_2_outlined, size: 32, color: AppColors.textSecondary),
                              ),
                              title: Text(
                                p['nama'] as String,
                                style: const TextStyle(fontWeight: FontWeight.w600),
                              ),
                              subtitle: Text(
                                '${Formatters.rupiah(p['harga_jual'])} / ${p['satuan']} • Stok: $stok',
                              ),
                              trailing: ElevatedButton(
                                onPressed: stok > 0
                                    ? () => _addToCart((p['id'] as num).toInt(), p['nama'] as String)
                                    : null,
                                style: ElevatedButton.styleFrom(
                                  minimumSize: const Size(84, 36),
                                  padding: const EdgeInsets.symmetric(horizontal: 12),
                                ),
                                child: const Text('Tambah'),
                              ),
                            ),
                          );
                        }),
                    ],
                  ),
                ),
                RefreshIndicator(
                  onRefresh: _load,
                  child: _orders.isEmpty
                      ? ListView(
                          children: const [
                            EmptyView(title: 'Belum ada pesanan'),
                          ],
                        )
                      : ListView.builder(
                          padding: const EdgeInsets.all(16),
                          itemCount: _orders.length,
                          itemBuilder: (ctx, i) {
                            final o = _orders[i] as Map<String, dynamic>;
                            final canPay = o['status_pembayaran'] == 'UNPAID' &&
                                o['status_pesanan'] != 'CANCELLED';
                            return Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                title: Text(
                                  o['nomor_transaksi'] as String,
                                  style: const TextStyle(fontWeight: FontWeight.w700),
                                ),
                                subtitle: Text(
                                  'Total: ${Formatters.rupiah(o['total'])}\nBayar: ${o['status_pembayaran']}',
                                ),
                                isThreeLine: true,
                                trailing: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    StatusChip(status: o['status_pesanan'] as String),
                                    if (canPay) ...[
                                      const SizedBox(height: 4),
                                      InkWell(
                                        onTap: () => _bayarPesanan(
                                          (o['id'] as num).toInt(),
                                          o['nomor_transaksi'] as String,
                                        ),
                                        child: const Text(
                                          'Bayar Sekarang',
                                          style: TextStyle(
                                            fontSize: 12,
                                            color: AppColors.secondary,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            );
                          },
                        ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
