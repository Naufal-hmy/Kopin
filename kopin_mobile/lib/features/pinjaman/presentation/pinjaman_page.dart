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

class PinjamanPage extends StatefulWidget {
  const PinjamanPage({super.key});

  @override
  State<PinjamanPage> createState() => _PinjamanPageState();
}

class _PinjamanPageState extends State<PinjamanPage> {
  bool _loading = true;
  String? _error;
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
      final loans = await context.read<KopinRepository>().getLoans();
      setState(() {
        _loans = loans;
        _loading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _showAjukanDialog() async {
    final pokokCtrl = TextEditingController(text: '1000000');
    final tujuanCtrl = TextEditingController();
    int tenor = 6;
    Map<String, dynamic>? simulasi;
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
          child: SingleChildScrollView(
            child: Form(
              key: formKey,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text(
                    'Simulasi & Pengajuan Pinjaman',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 6),
                  const Text(
                    'Bunga flat 1%/bulan • Tenor 3–12 bulan • Plafon Rp500.000–Rp10.000.000',
                    style: TextStyle(fontSize: 12, color: AppColors.textSecondary),
                  ),
                  const SizedBox(height: 14),
                  KopinTextField(
                    label: 'Nominal Pokok (Rp)',
                    controller: pokokCtrl,
                    keyboardType: TextInputType.number,
                    validator: (v) {
                      final n = int.tryParse(v ?? '');
                      if (n == null || n < 500000 || n > 10000000) {
                        return 'Plafon Rp500.000 sampai Rp10.000.000.';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<int>(
                    initialValue: tenor,
                    decoration: const InputDecoration(labelText: 'Tenor (Bulan)'),
                    items: List.generate(
                      10,
                      (i) => DropdownMenuItem(
                        value: i + 3,
                        child: Text('${i + 3} Bulan'),
                      ),
                    ),
                    onChanged: (v) {
                      if (v != null) setModalState(() => tenor = v);
                    },
                  ),
                  const SizedBox(height: 12),
                  KopinTextField(
                    label: 'Tujuan Pinjaman',
                    controller: tujuanCtrl,
                    hintText: 'Contoh: Modal usaha / Renovasi',
                    validator: (v) =>
                        (v == null || v.trim().isEmpty) ? 'Tujuan wajib diisi.' : null,
                  ),
                  const SizedBox(height: 12),
                  OutlinedButton(
                    onPressed: () async {
                      final p = int.tryParse(pokokCtrl.text);
                      if (p == null || p < 500000 || p > 10000000) return;
                      try {
                        final res = await context.read<KopinRepository>().simulateLoan(
                              nominalPokok: p,
                              tenorBulan: tenor,
                            );
                        setModalState(() => simulasi = res);
                      } catch (_) {}
                    },
                    child: const Text('Hitung Simulasi'),
                  ),
                  if (simulasi != null) ...[
                    const SizedBox(height: 10),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppColors.background,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Total Bunga: ${Formatters.rupiah(simulasi!['total_bunga'])}'),
                          Text(
                            'Total Kewajiban: ${Formatters.rupiah(simulasi!['total_kewajiban'])}',
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                          Text(
                            'Angsuran/Bulan: ${Formatters.rupiah(simulasi!['angsuran_per_bulan_estimasi'])}',
                          ),
                        ],
                      ),
                    ),
                  ],
                  const SizedBox(height: 16),
                  KopinButton(
                    label: 'Ajukan Pinjaman',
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
      ),
    );

    if (submitted != true || !mounted) return;

    final ok = await showKopinConfirmDialog(
      context,
      title: 'Konfirmasi Pengajuan',
      message:
          'Ajukan pinjaman ${Formatters.rupiah(pokokCtrl.text)} dengan tenor $tenor bulan?',
    );
    if (!ok || !mounted) return;

    try {
      await context.read<KopinRepository>().submitLoan(
            nominalPokok: int.parse(pokokCtrl.text),
            tenorBulan: tenor,
            tujuan: tujuanCtrl.text.trim(),
          );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pengajuan pinjaman berhasil dikirim.')),
      );
      _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _showLoanDetail(int loanId) async {
    try {
      final detail = await context.read<KopinRepository>().getLoanDetail(loanId);
      if (!mounted) return;
      final angsuranList = (detail['angsuran'] as List?) ?? [];

      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        builder: (ctx) => DraggableScrollableSheet(
          expand: false,
          initialChildSize: 0.7,
          builder: (ctx, scrollCtrl) => ListView(
            controller: scrollCtrl,
            padding: const EdgeInsets.all(20),
            children: [
              Text(
                detail['nomor_pinjaman'] as String,
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 6),
              Text('Pokok: ${Formatters.rupiah(detail['nominal_pokok'])}'),
              Text('Total Kewajiban: ${Formatters.rupiah(detail['total_kewajiban'])}'),
              Text('Tujuan: ${detail['tujuan']}'),
              const SizedBox(height: 16),
              const Text(
                'Jadwal Angsuran',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              if (angsuranList.isEmpty)
                const Text('Jadwal angsuran dibuat setelah pinjaman dicairkan petugas.')
              else
                ...angsuranList.map((a) {
                  final status = a['status'] as String;
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      title: Text('Angsuran ke-${a['angsuran_ke']}'),
                      subtitle: Text('Jatuh tempo: ${a['jatuh_tempo']}'),
                      trailing: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            Formatters.rupiah(a['total_tagihan']),
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                          const SizedBox(height: 4),
                          StatusChip(status: status),
                        ],
                      ),
                      onTap: status == 'PAID'
                          ? null
                          : () async {
                              Navigator.of(ctx).pop();
                              await _bayarAngsuran(a as Map<String, dynamic>);
                            },
                    ),
                  );
                }),
            ],
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _bayarAngsuran(Map<String, dynamic> angsuran) async {
    final sisa = angsuran['sisa_tagihan'] as String;
    final ok = await showKopinConfirmDialog(
      context,
      title: 'Bayar Angsuran ke-${angsuran['angsuran_ke']}',
      message:
          'Pembayaran dilakukan penuh sebesar ${Formatters.rupiah(sisa)} (Transfer). Lanjutkan?',
    );
    if (!ok || !mounted) return;

    try {
      await context
          .read<KopinRepository>()
          .payInstallment((angsuran['id'] as num).toInt(), sisa, 'TRANSFER');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pembayaran angsuran dicatat & menunggu verifikasi.')),
      );
      _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView(message: 'Memuat data pinjaman...');
    if (_error != null) return ErrorView(message: _error!, onRetry: _load);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          KopinButton(
            label: 'Simulasi & Ajukan Pinjaman',
            icon: Icons.calculate_outlined,
            onPressed: _showAjukanDialog,
          ),
          const SizedBox(height: 18),
          const Text(
            'Daftar Pinjaman Saya',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 10),
          if (_loans.isEmpty)
            const EmptyView(
              title: 'Belum ada pinjaman',
              subtitle: 'Gunakan tombol simulasi di atas untuk mengajukan pinjaman.',
            )
          else
            ..._loans.map((loan) {
              final statusPinjaman = loan['status_pinjaman'] as String?;
              return Card(
                margin: const EdgeInsets.only(bottom: 10),
                child: ListTile(
                  onTap: () => _showLoanDetail((loan['id'] as num).toInt()),
                  title: Text(
                    loan['nomor_pinjaman'] as String,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  subtitle: Text(
                    'Pokok: ${Formatters.rupiah(loan['nominal_pokok'])} • ${loan['tenor_bulan']} bln\n${loan['tujuan']}',
                  ),
                  isThreeLine: true,
                  trailing: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      StatusChip(status: statusPinjaman ?? (loan['status_pengajuan'] as String)),
                      const SizedBox(height: 4),
                      const Text(
                        'Lihat Jadwal',
                        style: TextStyle(fontSize: 11, color: AppColors.secondary),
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
