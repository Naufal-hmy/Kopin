import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/confirm_dialog.dart';
import '../../../core/widgets/empty_view.dart';
import '../../../core/widgets/error_view.dart';
import '../../../core/widgets/kopin_text_field.dart';
import '../../../core/widgets/loading_view.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../shared/data/kopin_repository.dart';

/// Halaman verifikasi pendaftaran anggota (khusus Admin).
class KeanggotaanAdminPage extends StatefulWidget {
  const KeanggotaanAdminPage({super.key});

  @override
  State<KeanggotaanAdminPage> createState() => _KeanggotaanAdminPageState();
}

class _KeanggotaanAdminPageState extends State<KeanggotaanAdminPage> {
  bool _loading = true;
  String? _error;
  List<dynamic> _items = [];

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
      final list = await context.read<KopinRepository>().getRegistrations();
      setState(() {
        _items = list;
        _loading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _decide(int id, String status) async {
    String? alasan;
    if (status == 'REJECTED') {
      final ctrl = TextEditingController();
      alasan = await showDialog<String>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Alasan Penolakan'),
          content: KopinTextField(label: 'Alasan', controller: ctrl),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () => Navigator.of(ctx).pop(ctrl.text.trim()),
              child: const Text('Tolak'),
            ),
          ],
        ),
      );
      if (alasan == null || alasan.isEmpty || !mounted) return;
    } else {
      final ok = await showKopinConfirmDialog(
        context,
        title: 'Setujui Pendaftaran',
        message: 'Setujui calon anggota ini dan terbitkan nomor anggota?',
      );
      if (!ok || !mounted) return;
    }

    try {
      await context.read<KopinRepository>().verifyRegistration(id, status, alasan: alasan);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Keputusan pendaftaran berhasil disimpan.')),
      );
      _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView(message: 'Memuat data keanggotaan...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);
    if (_items.isEmpty) return const EmptyView(title: 'Belum ada pendaftaran');

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _items.length,
        itemBuilder: (ctx, i) {
          final item = _items[i] as Map<String, dynamic>;
          final user = item['user'] as Map<String, dynamic>?;
          final status = item['status_keanggotaan'] as String;
          return Card(
            margin: const EdgeInsets.only(bottom: 10),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        user?['nama'] as String? ?? '-',
                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                      ),
                      StatusChip(status: status),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text('${user?['email'] ?? '-'} • ${item['nomor_anggota'] ?? 'Belum ada nomor'}'),
                  if (status == 'PENDING') ...[
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => _decide((item['id'] as num).toInt(), 'REJECTED'),
                            child: const Text('Tolak'),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: ElevatedButton(
                            onPressed: () => _decide((item['id'] as num).toInt(), 'ACTIVE'),
                            child: const Text('Setujui'),
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

/// Halaman operasional Simpan Pinjam untuk Admin/Petugas.
class SimpanPinjamOpsPage extends StatefulWidget {
  const SimpanPinjamOpsPage({super.key, required this.isAdmin});

  final bool isAdmin;

  @override
  State<SimpanPinjamOpsPage> createState() => _SimpanPinjamOpsPageState();
}

class _SimpanPinjamOpsPageState extends State<SimpanPinjamOpsPage> {
  bool _loading = true;
  String? _error;
  List<dynamic> _savings = [];
  List<dynamic> _loans = [];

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
      final repo = context.read<KopinRepository>();
      final results = await Future.wait([
        repo.getSavings(),
        repo.getLoans(),
      ]);
      setState(() {
        _savings = ((results[0] as Map<String, dynamic>)['data'] as List?) ?? [];
        _loans = results[1] as List<dynamic>;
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
    if (_loading) return const LoadingView(message: 'Memuat simpan pinjam...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          const Text(
            'Setoran Simpanan',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 8),
          if (_savings.isEmpty)
            const EmptyView(title: 'Belum ada transaksi simpanan')
          else
            ..._savings.map((s) {
              final status = s['status'] as String;
              final anggota = s['anggota'] as Map<String, dynamic>?;
              return Card(
                margin: const EdgeInsets.only(bottom: 10),
                child: ListTile(
                  title: Text('${anggota?['nama'] ?? '-'} • ${Formatters.rupiah(s['nominal'])}'),
                  subtitle: Text('${s['nomor_transaksi']} • ${s['metode_bayar']}'),
                  trailing: status == 'PENDING'
                      ? Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            IconButton(
                              icon: const Icon(Icons.close, color: AppColors.danger),
                              onPressed: () async {
                                await context.read<KopinRepository>().verifySaving(
                                      (s['id'] as num).toInt(),
                                      'REJECTED',
                                      catatan: 'Ditolak petugas',
                                    );
                                _load();
                              },
                            ),
                            IconButton(
                              icon: const Icon(Icons.check_circle, color: AppColors.success),
                              onPressed: () async {
                                await context.read<KopinRepository>().verifySaving(
                                      (s['id'] as num).toInt(),
                                      'POSTED',
                                    );
                                _load();
                              },
                            ),
                          ],
                        )
                      : StatusChip(status: status),
                ),
              );
            }),
          const SizedBox(height: 16),
          const Text(
            'Pengajuan & Pencairan Pinjaman',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 8),
          if (_loans.isEmpty)
            const EmptyView(title: 'Belum ada pengajuan pinjaman')
          else
            ..._loans.map((l) {
              final pengajuan = l['status_pengajuan'] as String;
              final statusPinjaman = l['status_pinjaman'] as String?;
              final anggota = l['anggota'] as Map<String, dynamic>?;
              final id = (l['id'] as num).toInt();

              return Card(
                margin: const EdgeInsets.only(bottom: 10),
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            '${l['nomor_pinjaman']} • ${anggota?['nama'] ?? '-'}',
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                          StatusChip(status: statusPinjaman ?? pengajuan),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'Pokok: ${Formatters.rupiah(l['nominal_pokok'])} (${l['tenor_bulan']} bln)',
                      ),
                      if (widget.isAdmin && pengajuan == 'SUBMITTED') ...[
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: () async {
                                  await context.read<KopinRepository>().decideLoan(
                                        id,
                                        'REJECTED',
                                        alasan: 'Tidak memenuhi syarat',
                                      );
                                  _load();
                                },
                                child: const Text('Tolak'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: ElevatedButton(
                                onPressed: () async {
                                  await context.read<KopinRepository>().decideLoan(id, 'APPROVED');
                                  _load();
                                },
                                child: const Text('Setujui'),
                              ),
                            ),
                          ],
                        ),
                      ],
                      if (pengajuan == 'APPROVED' && statusPinjaman == null) ...[
                        const SizedBox(height: 10),
                        ElevatedButton(
                          onPressed: () async {
                            await context.read<KopinRepository>().disburseLoan(id);
                            _load();
                          },
                          child: const Text('Catat Pencairan'),
                        ),
                      ],
                    ],
                  ),
                ),
              );
            }),
        ],
      ),
    );
  }
}

/// Halaman kelola Produk & Mutasi Stok untuk Admin/Petugas.
class ProdukStokOpsPage extends StatefulWidget {
  const ProdukStokOpsPage({super.key});

  @override
  State<ProdukStokOpsPage> createState() => _ProdukStokOpsPageState();
}

class _ProdukStokOpsPageState extends State<ProdukStokOpsPage> {
  bool _loading = true;
  String? _error;
  List<dynamic> _products = [];
  List<dynamic> _categories = [];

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
      final repo = context.read<KopinRepository>();
      final results = await Future.wait([
        repo.getProducts(),
        repo.getCategories(),
      ]);
      setState(() {
        _products = results[0];
        _categories = results[1];
        _loading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _showProductForm({Map<String, dynamic>? existing}) async {
    if (_categories.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Kategori produk belum tersedia.')),
      );
      return;
    }

    final isEdit = existing != null;
    int selectedKategoriId = isEdit
        ? (existing['kategori_produk_id'] as num).toInt()
        : (_categories.first['id'] as num).toInt();
    String selectedStatus =
        isEdit ? (existing['status'] as String? ?? 'ACTIVE') : 'ACTIVE';

    final skuCtrl = TextEditingController(text: existing?['sku'] as String? ?? '');
    final namaCtrl = TextEditingController(text: existing?['nama'] as String? ?? '');
    final deskripsiCtrl = TextEditingController(text: existing?['deskripsi'] as String? ?? '');
    final hargaCtrl = TextEditingController(
      text: isEdit ? '${double.tryParse('${existing['harga_jual']}')?.round() ?? 0}' : '',
    );
    final stokAwalCtrl = TextEditingController(text: '0');
    final stokMinCtrl = TextEditingController(
      text: isEdit ? '${existing['stok_minimum'] ?? 5}' : '5',
    );
    final satuanCtrl = TextEditingController(text: existing?['satuan'] as String? ?? 'pcs');
    final formKey = GlobalKey<FormState>();

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.fromLTRB(
            20,
            20,
            20,
            MediaQuery.of(ctx).viewInsets.bottom + 20,
          ),
          child: SingleChildScrollView(
            child: Form(
              key: formKey,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    isEdit ? 'Ubah Produk' : 'Tambah Produk Baru',
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 14),
                  DropdownButtonFormField<int>(
                    initialValue: selectedKategoriId,
                    decoration: const InputDecoration(labelText: 'Kategori Produk'),
                    items: _categories
                        .map((c) => DropdownMenuItem<int>(
                              value: (c['id'] as num).toInt(),
                              child: Text(c['nama'] as String),
                            ))
                        .toList(),
                    onChanged: (v) {
                      if (v != null) setModalState(() => selectedKategoriId = v);
                    },
                  ),
                  const SizedBox(height: 12),
                  if (!isEdit) ...[
                    KopinTextField(
                      label: 'SKU',
                      controller: skuCtrl,
                      hintText: 'Contoh: SBK-004',
                      validator: (v) =>
                          (v == null || v.trim().isEmpty) ? 'SKU wajib diisi.' : null,
                    ),
                    const SizedBox(height: 12),
                  ],
                  KopinTextField(
                    label: 'Nama Produk',
                    controller: namaCtrl,
                    hintText: 'Contoh: Teh Celup 25 Kantong',
                    validator: (v) =>
                        (v == null || v.trim().isEmpty) ? 'Nama produk wajib diisi.' : null,
                  ),
                  const SizedBox(height: 12),
                  KopinTextField(
                    label: 'Deskripsi (Opsional)',
                    controller: deskripsiCtrl,
                    maxLines: 2,
                    hintText: 'Keterangan singkat produk',
                  ),
                  const SizedBox(height: 12),
                  KopinTextField(
                    label: 'Harga Jual (Rp)',
                    controller: hargaCtrl,
                    keyboardType: TextInputType.number,
                    validator: (v) {
                      final n = double.tryParse(v ?? '');
                      if (n == null || n < 0) return 'Harga jual tidak valid.';
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      if (!isEdit) ...[
                        Expanded(
                          child: KopinTextField(
                            label: 'Stok Awal',
                            controller: stokAwalCtrl,
                            keyboardType: TextInputType.number,
                            validator: (v) {
                              final n = int.tryParse(v ?? '');
                              if (n == null || n < 0) return 'Minimal 0.';
                              return null;
                            },
                          ),
                        ),
                        const SizedBox(width: 10),
                      ],
                      Expanded(
                        child: KopinTextField(
                          label: 'Stok Minimum',
                          controller: stokMinCtrl,
                          keyboardType: TextInputType.number,
                          validator: (v) {
                            final n = int.tryParse(v ?? '');
                            if (n == null || n < 0) return 'Minimal 0.';
                            return null;
                          },
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: KopinTextField(
                          label: 'Satuan',
                          controller: satuanCtrl,
                          hintText: 'pcs / kg',
                          validator: (v) =>
                              (v == null || v.trim().isEmpty) ? 'Wajib diisi.' : null,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: selectedStatus,
                    decoration: const InputDecoration(labelText: 'Status Produk'),
                    items: const [
                      DropdownMenuItem(value: 'ACTIVE', child: Text('ACTIVE')),
                      DropdownMenuItem(value: 'INACTIVE', child: Text('INACTIVE')),
                    ],
                    onChanged: (v) {
                      if (v != null) setModalState(() => selectedStatus = v);
                    },
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: () {
                      if (formKey.currentState?.validate() ?? false) {
                        Navigator.of(ctx).pop(true);
                      }
                    },
                    child: Text(isEdit ? 'Simpan Perubahan' : 'Simpan Produk'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );

    if (saved != true || !mounted) return;

    final repo = context.read<KopinRepository>();
    final messenger = ScaffoldMessenger.of(context);
    try {
      final payload = <String, dynamic>{
        'kategori_produk_id': selectedKategoriId,
        'nama': namaCtrl.text.trim(),
        'deskripsi': deskripsiCtrl.text.trim(),
        'harga_jual': double.parse(hargaCtrl.text),
        'stok_minimum': int.parse(stokMinCtrl.text),
        'satuan': satuanCtrl.text.trim(),
        'status': selectedStatus,
      };
      if (isEdit) {
        await repo.updateProduct((existing['id'] as num).toInt(), payload);
        messenger.showSnackBar(const SnackBar(content: Text('Produk berhasil diperbarui.')));
      } else {
        payload['sku'] = skuCtrl.text.trim().toUpperCase();
        payload['stok_awal'] = int.parse(stokAwalCtrl.text);
        await repo.createProduct(payload);
        messenger.showSnackBar(const SnackBar(content: Text('Produk baru berhasil ditambahkan.')));
      }
      _load();
    } catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _mutasiStok(Map<String, dynamic> produk) async {
    final produkId = (produk['id'] as num).toInt();
    final nama = produk['nama'] as String;
    final stokSaatIni = (produk['stok_saat_ini'] as num).toInt();
    String jenis = 'MASUK';
    final jmlCtrl = TextEditingController(text: '10');
    final alasanCtrl = TextEditingController(text: 'Restok gudang');
    final formKey = GlobalKey<FormState>();

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => AlertDialog(
          title: Text('Mutasi Stok: $nama'),
          content: Form(
            key: formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text('Stok saat ini: $stokSaatIni ${produk['satuan']}'),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: jenis,
                  decoration: const InputDecoration(labelText: 'Jenis Mutasi'),
                  items: const [
                    DropdownMenuItem(value: 'MASUK', child: Text('MASUK (+ Stok)')),
                    DropdownMenuItem(value: 'KELUAR', child: Text('KELUAR (- Stok)')),
                    DropdownMenuItem(value: 'PENYESUAIAN', child: Text('PENYESUAIAN (Set Stok)')),
                    DropdownMenuItem(value: 'RETUR', child: Text('RETUR (+ Stok)')),
                  ],
                  onChanged: (v) {
                    if (v != null) setModalState(() => jenis = v);
                  },
                ),
                const SizedBox(height: 10),
                KopinTextField(
                  label: jenis == 'PENYESUAIAN' ? 'Stok Akhir Baru' : 'Jumlah',
                  controller: jmlCtrl,
                  keyboardType: TextInputType.number,
                  validator: (v) {
                    final n = int.tryParse(v ?? '');
                    if (n == null || n < 0) return 'Angka tidak valid.';
                    if (jenis != 'PENYESUAIAN' && n <= 0) return 'Jumlah harus > 0.';
                    if (jenis == 'KELUAR' && n > stokSaatIni) {
                      return 'Melebihi stok saat ini ($stokSaatIni).';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 10),
                KopinTextField(
                  label: 'Alasan',
                  controller: alasanCtrl,
                  validator: (v) =>
                      (v == null || v.trim().isEmpty) ? 'Alasan wajib diisi.' : null,
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () {
                if (formKey.currentState?.validate() ?? false) {
                  Navigator.of(ctx).pop(true);
                }
              },
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
    if (ok != true || !mounted) return;

    final repo = context.read<KopinRepository>();
    final messenger = ScaffoldMessenger.of(context);
    try {
      await repo.addStockMovement(
        produkId,
        jenisMutasi: jenis,
        jumlah: int.parse(jmlCtrl.text),
        alasan: alasanCtrl.text.trim(),
      );
      messenger.showSnackBar(const SnackBar(content: Text('Mutasi stok berhasil dicatat.')));
      _load();
    } catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView(message: 'Memuat data produk...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          ElevatedButton.icon(
            onPressed: () => _showProductForm(),
            icon: const Icon(Icons.add_box_outlined),
            label: const Text('Tambah Produk Baru'),
          ),
          const SizedBox(height: 14),
          if (_products.isEmpty)
            const EmptyView(title: 'Belum ada produk')
          else
            ..._products.map((raw) {
              final p = raw as Map<String, dynamic>;
              final fotoUrl = p['foto_url'] as String?;
              return Card(
                margin: const EdgeInsets.only(bottom: 10),
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          ClipRRect(
                            borderRadius: BorderRadius.circular(8),
                            child: fotoUrl != null
                                ? Image.network(
                                    fotoUrl,
                                    width: 52,
                                    height: 52,
                                    fit: BoxFit.cover,
                                    errorBuilder: (_, _, _) => const _ProductPlaceholder(size: 52),
                                  )
                                : const _ProductPlaceholder(size: 52),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  '${p['nama']} (${p['sku']})',
                                  style: const TextStyle(fontWeight: FontWeight.w700),
                                ),
                                Text(
                                  '${Formatters.rupiah(p['harga_jual'])} • Stok: ${p['stok_saat_ini']} ${p['satuan']}',
                                  style: const TextStyle(fontSize: 13),
                                ),
                              ],
                            ),
                          ),
                          StatusChip(status: p['status'] as String? ?? 'ACTIVE'),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          TextButton.icon(
                            onPressed: () => _showProductForm(existing: p),
                            icon: const Icon(Icons.edit_outlined, size: 18),
                            label: const Text('Edit'),
                          ),
                          const SizedBox(width: 8),
                          TextButton.icon(
                            onPressed: () => _mutasiStok(p),
                            icon: const Icon(Icons.swap_vert, size: 18),
                            label: const Text('Mutasi Stok'),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              );
            }),
        ],
      ),
    );
  }
}

class _ProductPlaceholder extends StatelessWidget {
  const _ProductPlaceholder({required this.size});

  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      color: AppColors.background,
      child: const Icon(Icons.inventory_2_outlined, color: AppColors.textSecondary),
    );
  }
}

/// Halaman kelola Penjualan/Pesanan untuk Admin/Petugas.
class PenjualanOpsPage extends StatefulWidget {
  const PenjualanOpsPage({super.key});

  @override
  State<PenjualanOpsPage> createState() => _PenjualanOpsPageState();
}

class _PenjualanOpsPageState extends State<PenjualanOpsPage> {
  bool _loading = true;
  String? _error;
  List<dynamic> _orders = [];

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
      final list = await context.read<KopinRepository>().getOrders();
      setState(() {
        _orders = list;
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
    if (_loading) return const LoadingView(message: 'Memuat data pesanan...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);
    if (_orders.isEmpty) return const EmptyView(title: 'Belum ada pesanan masuk');

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _orders.length,
        itemBuilder: (ctx, i) {
          final o = _orders[i] as Map<String, dynamic>;
          final anggota = o['anggota'] as Map<String, dynamic>?;
          final pembayaran = (o['pembayaran'] as List?) ?? [];
          final pendingPay = pembayaran.cast<Map<String, dynamic>>().where((p) => p['status'] == 'PENDING').toList();

          return Card(
            margin: const EdgeInsets.only(bottom: 10),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        '${o['nomor_transaksi']} • ${anggota?['nama'] ?? '-'}',
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      StatusChip(status: o['status_pesanan'] as String),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text('Total: ${Formatters.rupiah(o['total'])} • Bayar: ${o['status_pembayaran']}'),
                  if (pendingPay.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    ElevatedButton(
                      onPressed: () async {
                        await context.read<KopinRepository>().verifyOrderPayment(
                              (pendingPay.first['id'] as num).toInt(),
                              'VERIFIED',
                            );
                        _load();
                      },
                      child: const Text('Verifikasi Pembayaran'),
                    ),
                  ] else if (o['status_pesanan'] == 'PAID') ...[
                    const SizedBox(height: 8),
                    ElevatedButton(
                      onPressed: () async {
                        await context.read<KopinRepository>().updateOrderStatus(
                              (o['id'] as num).toInt(),
                              'COMPLETED',
                            );
                        _load();
                      },
                      child: const Text('Tandai Selesai'),
                    ),
                  ],
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

/// Halaman Laporan & Audit Log (khusus Admin).
class LaporanAuditAdminPage extends StatefulWidget {
  const LaporanAuditAdminPage({super.key});

  @override
  State<LaporanAuditAdminPage> createState() => _LaporanAuditAdminPageState();
}

class _LaporanAuditAdminPageState extends State<LaporanAuditAdminPage> {
  bool _loading = true;
  String? _error;
  List<dynamic> _logs = [];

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
      final logs = await context.read<KopinRepository>().getAuditLogs();
      setState(() {
        _logs = logs;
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
    if (_loading) return const LoadingView(message: 'Memuat audit log...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);
    if (_logs.isEmpty) return const EmptyView(title: 'Belum ada aktivitas tercatat');

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _logs.length,
        itemBuilder: (ctx, i) {
          final log = _logs[i] as Map<String, dynamic>;
          final user = log['user'] as Map<String, dynamic>?;
          return Card(
            margin: const EdgeInsets.only(bottom: 8),
            child: ListTile(
              title: Text(
                '${log['aksi']} (${log['entitas']})',
                style: const TextStyle(fontWeight: FontWeight.w600),
              ),
              subtitle: Text('Aktor: ${user?['nama'] ?? 'Sistem'}'),
            ),
          );
        },
      ),
    );
  }
}
