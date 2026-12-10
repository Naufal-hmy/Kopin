import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:provider/provider.dart';

import 'core/network/dio_client.dart';
import 'core/router/app_router.dart';
import 'core/theme/app_theme.dart';
import 'features/auth/providers/auth_provider.dart';
import 'shared/data/kopin_repository.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('id_ID', null);

  late final AuthProvider authProvider;
  final dioClient = DioClient(
    onUnauthorized: () => authProvider.handleUnauthorized(),
  );
  authProvider = AuthProvider(client: dioClient);
  authProvider.initialize();

  runApp(
    KopinApp(
      authProvider: authProvider,
      repository: KopinRepository(dioClient),
    ),
  );
}

class KopinApp extends StatefulWidget {
  const KopinApp({
    super.key,
    required this.authProvider,
    this.repository,
  });

  final AuthProvider authProvider;
  final KopinRepository? repository;

  @override
  State<KopinApp> createState() => _KopinAppState();
}

class _KopinAppState extends State<KopinApp> {
  late final GoRouter _router = AppRouter.create(widget.authProvider);
  late final KopinRepository _repository =
      widget.repository ?? KopinRepository(DioClient());

  @override
  void dispose() {
    _router.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider<AuthProvider>.value(value: widget.authProvider),
        Provider<KopinRepository>.value(value: _repository),
      ],
      child: MaterialApp.router(
        title: 'KOPIN',
        debugShowCheckedModeBanner: false,
        theme: AppTheme.lightTheme,
        routerConfig: _router,
      ),
    );
  }
}
