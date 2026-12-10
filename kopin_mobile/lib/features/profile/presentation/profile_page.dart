import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/confirm_dialog.dart';
import '../../../core/widgets/empty_view.dart';
import '../../../core/widgets/kopin_button.dart';
import '../../../core/widgets/kopin_text_field.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../shared/data/kopin_repository.dart';
import '../../auth/providers/auth_provider.dart';

class ProfilePage extends StatefulWidget {
  const ProfilePage({super.key});

  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  List<dynamic> _notifications = [];
  int _unread = 0;

  @override
  void initState() {
    super.initState();
    _loadNotifications();
  }

  Future<void> _loadNotifications() async {
    try {
      final res = await context.read<KopinRepository>().getNotifications();
      final meta = (res['meta'] as Map<String, dynamic>?) ?? {};
      if (!mounted) return;
      setState(() {
        _notifications = (res['data'] as List?) ?? [];
        _unread = (meta['unread_count'] as num?)?.toInt() ?? 0;
      });
    } catch (_) {}
  }

  Future<void> _editProfile() async {
    final user = context.read<AuthProvider>().user;
    if (user == null) return;
    final namaCtrl = TextEditingController(text: user.nama);
    final telpCtrl = TextEditingController(text: user.noTelepon ?? '');
    final alamatCtrl = TextEditingController(text: user.anggota?.alamat ?? '');

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => Padding(
        padding: EdgeInsets.fromLTRB(
          20,
          20,
          20,
          MediaQuery.of(ctx).viewInsets.bottom + 20,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text('Ubah Profil', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
            const SizedBox(height: 12),
            KopinTextField(label: 'Nama Lengkap', controller: namaCtrl),
            const SizedBox(height: 10),
            KopinTextField(label: 'No. Telepon', controller: telpCtrl),
            const SizedBox(height: 10),
            KopinTextField(label: 'Alamat', controller: alamatCtrl, maxLines: 2),
            const SizedBox(height: 16),
            KopinButton(
              label: 'Simpan Perubahan',
              onPressed: () => Navigator.of(ctx).pop(true),
            ),
          ],
        ),
      ),
    );

    if (saved != true || !mounted) return;

    final repo = context.read<KopinRepository>();
    final auth = context.read<AuthProvider>();
    final messenger = ScaffoldMessenger.of(context);

    try {
      await repo.updateProfile({
        'nama': namaCtrl.text.trim(),
        'no_telepon': telpCtrl.text.trim(),
        'alamat': alamatCtrl.text.trim(),
      });
      await auth.initialize();
      if (!mounted) return;
      messenger.showSnackBar(
        const SnackBar(content: Text('Profil berhasil diperbarui.')),
      );
    } catch (e) {
      if (!mounted) return;
      messenger.showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final user = auth.user;

    return RefreshIndicator(
      onRefresh: _loadNotifications,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        user?.nama ?? '-',
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                      ),
                      StatusChip(status: user?.status.value ?? 'ACTIVE'),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(user?.email ?? '-'),
                  if (user?.anggota?.nomorAnggota != null)
                    Text('Nomor Anggota: ${user!.anggota!.nomorAnggota}'),
                  Text('Role: ${user?.role.value.toUpperCase() ?? '-'}'),
                  const SizedBox(height: 12),
                  KopinButton(
                    label: 'Ubah Profil',
                    isSecondary: true,
                    icon: Icons.edit_outlined,
                    onPressed: _editProfile,
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Notifikasi',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
              ),
              if (_unread > 0)
                Chip(
                  label: Text('$_unread belum dibaca'),
                  backgroundColor: AppColors.warning.withValues(alpha: 0.2),
                ),
            ],
          ),
          const SizedBox(height: 8),
          if (_notifications.isEmpty)
            const EmptyView(title: 'Belum ada notifikasi')
          else
            ..._notifications.take(10).map((n) {
              final isRead = n['dibaca_pada'] != null;
              return Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  leading: Icon(
                    isRead ? Icons.notifications_none : Icons.notifications_active,
                    color: isRead ? AppColors.textSecondary : AppColors.secondary,
                  ),
                  title: Text(
                    n['judul'] as String,
                    style: TextStyle(
                      fontWeight: isRead ? FontWeight.normal : FontWeight.w700,
                    ),
                  ),
                  subtitle: Text(n['pesan'] as String),
                  onTap: isRead
                      ? null
                      : () async {
                          await context
                              .read<KopinRepository>()
                              .markNotificationRead((n['id'] as num).toInt());
                          _loadNotifications();
                        },
                ),
              );
            }),
          const SizedBox(height: 16),
          const Card(
            child: ListTile(
              leading: Icon(Icons.info_outline, color: AppColors.primary),
              title: Text('Tentang KOPIN'),
              subtitle: Text('Koperasi Digital Simpan Pinjam & Konsumen (Simulasi Fiktif)'),
            ),
          ),
          const SizedBox(height: 16),
          KopinButton(
            label: 'Keluar dari Akun',
            isSecondary: true,
            icon: Icons.logout,
            onPressed: () async {
              final ok = await showKopinConfirmDialog(
                context,
                title: 'Konfirmasi Keluar',
                message: 'Yakin ingin keluar dari sesi KOPIN?',
              );
              if (ok && context.mounted) {
                auth.logout();
              }
            },
          ),
        ],
      ),
    );
  }
}
