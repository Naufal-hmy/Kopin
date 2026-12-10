import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:kopin_mobile/core/constants/app_enums.dart';
import 'package:kopin_mobile/core/network/dio_client.dart';
import 'package:kopin_mobile/core/utils/formatters.dart';
import 'package:kopin_mobile/core/widgets/empty_view.dart';
import 'package:kopin_mobile/core/widgets/error_view.dart';
import 'package:kopin_mobile/core/widgets/loading_view.dart';
import 'package:kopin_mobile/core/widgets/status_chip.dart';
import 'package:kopin_mobile/features/auth/providers/auth_provider.dart';
import 'package:kopin_mobile/main.dart';
import 'package:kopin_mobile/shared/data/kopin_repository.dart';
import 'package:kopin_mobile/shared/models/user_model.dart';

class _FakeAuthProvider extends AuthProvider {
  _FakeAuthProvider({
    AuthStateStatus initialStatus = AuthStateStatus.unauthenticated,
    UserModel? initialUser,
  })  : _mockStatus = initialStatus,
        _mockUser = initialUser,
        super(client: DioClient());

  AuthStateStatus _mockStatus;
  UserModel? _mockUser;

  @override
  AuthStateStatus get status => _mockStatus;

  @override
  UserModel? get user => _mockUser;

  void setAuthState(AuthStateStatus newStatus, [UserModel? newUser]) {
    _mockStatus = newStatus;
    _mockUser = newUser;
    notifyListeners();
  }
}

class _FakeKopinRepository extends KopinRepository {
  _FakeKopinRepository() : super(DioClient());

  @override
  Future<Map<String, dynamic>> getSummary() async => {
        'anggota_aktif': 7,
        'pendaftaran_pending': 2,
        'total_simpanan': '500000.00',
        'pinjaman_aktif': 1,
        'total_penjualan': '150000.00',
        'kas_bersih': '650000.00',
      };

  @override
  Future<Map<String, dynamic>> getSavings({String? status}) async => {
        'data': [],
        'meta': {
          'saldo': {'total_saldo': '250000.00'},
        },
      };
}

void main() {
  setUpAll(() async {
    await initializeDateFormatting('id_ID', null);
  });

  test('Formatters memformat Rupiah dan tanggal Asia/Jakarta dengan benar', () {
    expect(Formatters.rupiah(1000000), 'Rp1.000.000');
    expect(Formatters.rupiah('250000.00'), 'Rp250.000');

    final utcDate = DateTime.utc(2026, 1, 15, 3, 30);
    expect(Formatters.tanggalWaktuWib(utcDate), '15 Jan 2026, 10:30 WIB');
  });

  testWidgets('Widget reusable LoadingView, EmptyView, ErrorView, StatusChip berfungsi', (
    tester,
  ) async {
    var retried = false;

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Column(
            children: [
              const LoadingView(message: 'Memuat tes...'),
              const EmptyView(title: 'Data kosong'),
              ErrorView(
                message: 'Gagal memuat',
                onRetry: () => retried = true,
              ),
              const StatusChip(status: 'ACTIVE'),
            ],
          ),
        ),
      ),
    );

    expect(find.text('Memuat tes...'), findsOneWidget);
    expect(find.text('Data kosong'), findsOneWidget);
    expect(find.text('Gagal memuat'), findsOneWidget);
    expect(find.text('ACTIVE'), findsOneWidget);

    await tester.tap(find.text('Coba Lagi'));
    expect(retried, isTrue);
  });

  testWidgets('LoginPage memvalidasi input kosong dalam Bahasa Indonesia', (
    tester,
  ) async {
    final auth = _FakeAuthProvider(initialStatus: AuthStateStatus.unauthenticated);
    await tester.pumpWidget(
      KopinApp(authProvider: auth, repository: _FakeKopinRepository()),
    );
    await tester.pumpAndSettle();

    expect(find.text('Masuk Akun'), findsOneWidget);

    await tester.tap(find.text('Masuk'));
    await tester.pump();

    expect(find.text('Email wajib diisi.'), findsOneWidget);
    expect(find.text('Kata sandi wajib diisi.'), findsOneWidget);
  });

  testWidgets('GoRouter mengarahkan akun PENDING dan tiap role ke halaman tepat', (
    tester,
  ) async {
    final auth = _FakeAuthProvider(
      initialStatus: AuthStateStatus.pendingVerification,
      initialUser: const UserModel(
        id: 8,
        nama: 'Maya Anggraini',
        email: 'anggota8@kopin.test',
        status: UserStatus.pending,
        role: RoleName.anggota,
      ),
    );

    await tester.pumpWidget(
      KopinApp(authProvider: auth, repository: _FakeKopinRepository()),
    );
    await tester.pumpAndSettle();
    expect(find.text('Menunggu Verifikasi Admin'), findsOneWidget);

    auth.setAuthState(
      AuthStateStatus.authenticated,
      const UserModel(
        id: 1,
        nama: 'Admin KOPIN',
        email: 'admin@kopin.test',
        status: UserStatus.active,
        role: RoleName.admin,
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Dashboard Admin'), findsOneWidget);
    expect(find.text('Anggota Aktif'), findsOneWidget);

    auth.setAuthState(
      AuthStateStatus.authenticated,
      const UserModel(
        id: 2,
        nama: 'Petugas KOPIN',
        email: 'petugas@kopin.test',
        status: UserStatus.active,
        role: RoleName.petugas,
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Dashboard Petugas'), findsOneWidget);

    auth.setAuthState(
      AuthStateStatus.authenticated,
      const UserModel(
        id: 3,
        nama: 'Budi Santoso',
        email: 'anggota@kopin.test',
        status: UserStatus.active,
        role: RoleName.anggota,
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Beranda KOPIN'), findsOneWidget);
  });
}
