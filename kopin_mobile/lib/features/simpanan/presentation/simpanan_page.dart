import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/confirm_dialog.dart';
import '../../../core/widgets/empty_view.dart';
import '../../../core/widgets/error_view.dart';
import '../../../core/widgets/kopin_button.dart';
import '../../../core/widgets/kopin_text_field.dart';
import '../../../core/widgets/loading_view.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../shared/data/kopin_repository.dart';

class SimpananPage extends StatefulWidget {
  const SimpananPage({super.key});

  @override
  State<SimpananPage> createState() => _SimpananPageState();
}

class _SimpananPageState extends State<SimpananPage> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _saldo = {};
  List<dynamic> _items = [];
  List<dynamic> _types = [];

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
        repo.getSavingTypes(),
      ]);
      final res = results[0] as Map<String, dynamic>;
      final meta = (res['meta'] as Map<String, dynamic>?) ?? {};
      setState(() {
        _items = (res['data'] as List?) ?? [];
        _saldo = (meta['saldo'] as Map<String, dynamic>?) ?? {};
        _types = results[1] as List<dynamic>;
        _loading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _showSetorDialog() async {
    if (_types.isEmpty) return;
    int selectedTypeId = (_types.first['id'] as num).toInt();
    String metode = 'TRANSFER';
    final nominalCtrl = TextEditingController();
    final catatanCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();

    final submitted = await showModalBottomSheet<bool>(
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
          child: Form(
            key: formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Ajukan Setoran Simpanan',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<int>(
                  initialValue: selectedTypeId,
                  decoration: const InputDecoration(labelText: 'Jenis Simpanan'),
                  items: _types
                      .map((t) => DropdownMenuItem<int>(
                            value: (t['id'] as num).toInt(),
                            child: Text('${t['nama']} (${t['kode']})'),
                          ))
                      .toList(),
                  onChanged: (v) {
                    if (v != null) setModalState(() => selectedTypeId = v);
                  },
                ),
                const SizedBox(height: 12),
                KopinTextField(
                  label: 'Nominal (Rp)',
                  controller: nominalCtrl,
                  keyboardType: TextInputType.number,
                  hintText: 'Contoh: 100000',
                  validator: (v) {
                    final n = double.tryParse(v ?? '');
                    if (n == null || n <= 0) return 'Nominal harus lebih dari 0.';
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: metode,
                  decoration: const InputDecoration(labelText: 'Metode Bayar'),
                  items: const [
                    DropdownMenuItem(value: 'TRANSFER', child: Text('Transfer Bank')),
                    DropdownMenuItem(value: 'CASH', child: Text('Tunai (Cash)')),
                  ],
                  onChanged: (v) {
                    if (v != null) setModalState(() => metode = v);
                  },
                ),
                const SizedBox(height: 12),
                KopinTextField(
                  label: 'Catatan (Opsional)',
                  controller: catatanCtrl,
                  hintText: 'Keterangan setoran',
                ),
                const SizedBox(height: 16),
                KopinButton(
                  label: 'Kirim Setoran',
                  onPressed: () {
                    if (formKey.currentState?.validate() ?? false) {
                      Navigator.of(ctx).pop(true);
                    }
                  },
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (submitted != true || !mounted) return;

    final confirm = await showKopinConfirmDialog(
      context,
      title: 'Konfirmasi Setoran',
      message:
          'Ajukan setoran sebesar ${Formatters.rupiah(nominalCtrl.text)} ($metode)?',
    );
    if (!confirm || !mounted) return;

    try {
      await context.read<KopinRepository>().createSaving(
            jenisSimpananId: selectedTypeId,
            nominal: double.parse(nominalCtrl.text),
            metodeBayar: metode,
            catatan: catatanCtrl.text,
          );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Permintaan setoran berhasil dikirim.')),
      );
      _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView(message: 'Memuat data simpanan...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);

    return RefreshIndicator(
      onRefresh: _load,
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
                const Text(
                  'Total Saldo Simpanan',
                  style: TextStyle(color: Colors.white70, fontSize: 13),
                ),
                const SizedBox(height: 4),
                Text(
                  Formatters.rupiah(_saldo['total_saldo'] ?? 0),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 26,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    _SaldoMini(label: 'Pokok', value: _saldo['pokok'] ?? 0),
                    _SaldoMini(label: 'Wajib', value: _saldo['wajib'] ?? 0),
                    _SaldoMini(label: 'Sukarela', value: _saldo['sukarela'] ?? 0),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          KopinButton(
            label: 'Ajukan Setoran Simpanan',
            icon: Icons.add_card,
            onPressed: _showSetorDialog,
          ),
          const SizedBox(height: 18),
          const Text(
            'Riwayat Transaksi Simpanan',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 10),
          if (_items.isEmpty)
            const EmptyView(
              title: 'Belum ada transaksi simpanan',
              subtitle: 'Tekan tombol di atas untuk mengajukan setoran pertama.',
            )
          else
            ..._items.map((item) {
              final jenis = item['jenis_simpanan'] as Map<String, dynamic>?;
              return Card(
                margin: const EdgeInsets.only(bottom: 10),
                child: ListTile(
                  title: Text(
                    '${jenis?['nama'] ?? 'Simpanan'} (${item['tipe_transaksi']})',
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    '${item['nomor_transaksi']} • ${item['metode_bayar']}',
                  ),
                  trailing: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text(
                        Formatters.rupiah(item['nominal']),
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          color: AppColors.primary,
                        ),
                      ),
                      const SizedBox(height: 4),
                      StatusChip(status: item['status'] as String),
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

class _SaldoMini extends StatelessWidget {
  const _SaldoMini({required this.label, required this.value});

  final String label;
  final dynamic value;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(color: Colors.white60, fontSize: 11)),
          Text(
            Formatters.rupiah(value),
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w600,
              fontSize: 13,
            ),
          ),
        ],
      ),
    );
  }
}
