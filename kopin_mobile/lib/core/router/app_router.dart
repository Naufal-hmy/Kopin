import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../features/auth/presentation/login_page.dart';
import '../../features/auth/presentation/pending_verification_page.dart';
import '../../features/auth/presentation/register_page.dart';
import '../../features/auth/providers/auth_provider.dart';
import '../../features/dashboard/presentation/admin_dashboard_page.dart';
import '../../features/dashboard/presentation/anggota_dashboard_page.dart';
import '../../features/dashboard/presentation/petugas_dashboard_page.dart';
import '../constants/app_enums.dart';
import '../widgets/loading_view.dart';

class AppRouter {
  static GoRouter create(AuthProvider authProvider) {
    return GoRouter(
      initialLocation: '/splash',
      refreshListenable: authProvider,
      redirect: (context, state) {
        final loc = state.matchedLocation;
        final status = authProvider.status;

        if (status == AuthStateStatus.initial || status == AuthStateStatus.loading) {
          return loc == '/splash' ? null : '/splash';
        }

        if (status == AuthStateStatus.pendingVerification) {
          return loc == '/pending-verification' ? null : '/pending-verification';
        }

        if (status == AuthStateStatus.unauthenticated) {
          if (loc == '/login' || loc == '/register') return null;
          return '/login';
        }

        // Terautentikasi: arahkan ke dashboard sesuai role.
        final homePath = _homePathForRole(authProvider.user?.role);
        final isAuthRoute =
            loc == '/splash' || loc == '/login' || loc == '/register' || loc == '/pending-verification';

        if (isAuthRoute) {
          return homePath;
        }

        // Cegah lintas role mengakses dashboard role lain.
        if ((loc.startsWith('/admin') && authProvider.user?.role != RoleName.admin) ||
            (loc.startsWith('/petugas') && authProvider.user?.role != RoleName.petugas) ||
            (loc.startsWith('/anggota') && authProvider.user?.role != RoleName.anggota)) {
          return homePath;
        }

        return null;
      },
      routes: [
        GoRoute(
          path: '/splash',
          builder: (context, state) => const Scaffold(
            body: LoadingView(message: 'Memeriksa sesi...'),
          ),
        ),
        GoRoute(
          path: '/login',
          builder: (context, state) => const LoginPage(),
        ),
        GoRoute(
          path: '/register',
          builder: (context, state) => const RegisterPage(),
        ),
        GoRoute(
          path: '/pending-verification',
          builder: (context, state) => const PendingVerificationPage(),
        ),
        GoRoute(
          path: '/admin/dashboard',
          builder: (context, state) => const AdminDashboardPage(),
        ),
        GoRoute(
          path: '/petugas/dashboard',
          builder: (context, state) => const PetugasDashboardPage(),
        ),
        GoRoute(
          path: '/anggota/dashboard',
          builder: (context, state) => const AnggotaDashboardPage(),
        ),
      ],
    );
  }

  static String _homePathForRole(RoleName? role) {
    return switch (role) {
      RoleName.admin => '/admin/dashboard',
      RoleName.petugas => '/petugas/dashboard',
      RoleName.anggota || null => '/anggota/dashboard',
    };
  }
}
