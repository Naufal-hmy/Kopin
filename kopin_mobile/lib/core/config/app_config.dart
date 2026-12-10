import 'package:flutter/foundation.dart';

class AppConfig {
  AppConfig._();

  static const String _envBaseUrl = String.fromEnvironment('API_BASE_URL');

  /// Base URL API backend KOPIN.
  /// Otomatis memakai 127.0.0.1 di Web/Chrome dan 10.0.2.2 di Emulator Android,
  /// atau bisa di-override lewat --dart-define=API_BASE_URL=http://IP_LAN:8000/api/v1.
  static String get baseUrl {
    if (_envBaseUrl.isNotEmpty) return _envBaseUrl;
    return kIsWeb ? 'http://127.0.0.1:8000/api/v1' : 'http://10.0.2.2:8000/api/v1';
  }

  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 15);
  static const String tokenStorageKey = 'kopin_auth_token';
}
