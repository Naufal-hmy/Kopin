import 'package:flutter/foundation.dart';

import '../../../core/constants/app_enums.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/network/dio_client.dart';
import '../../../shared/models/user_model.dart';
import '../data/auth_repository.dart';

enum AuthStateStatus {
  initial,
  loading,
  authenticated,
  pendingVerification,
  unauthenticated,
}

class AuthProvider extends ChangeNotifier {
  AuthProvider({
    required DioClient client,
    AuthRepository? repository,
  })  : _client = client,
        _repository = repository ?? AuthRepository(client);

  final DioClient _client;
  final AuthRepository _repository;

  AuthStateStatus _status = AuthStateStatus.initial;
  UserModel? _user;
  String? _errorMessage;
  Map<String, List<String>> _fieldErrors = {};
  bool _isSubmitting = false;

  AuthStateStatus get status => _status;
  UserModel? get user => _user;
  String? get errorMessage => _errorMessage;
  Map<String, List<String>> get fieldErrors => _fieldErrors;
  bool get isSubmitting => _isSubmitting;
  bool get isAuthenticated => _status == AuthStateStatus.authenticated;

  Future<void> initialize() async {
    _status = AuthStateStatus.loading;
    notifyListeners();

    final token = await _client.readToken();
    if (token == null || token.isEmpty) {
      _status = AuthStateStatus.unauthenticated;
      notifyListeners();
      return;
    }

    try {
      final user = await _repository.fetchMe();
      _user = user;
      _status = user.status == UserStatus.pending
          ? AuthStateStatus.pendingVerification
          : AuthStateStatus.authenticated;
    } catch (_) {
      await _client.clearToken();
      _user = null;
      _status = AuthStateStatus.unauthenticated;
    }
    notifyListeners();
  }

  Future<bool> login({
    required String email,
    required String password,
  }) async {
    _isSubmitting = true;
    _errorMessage = null;
    _fieldErrors = {};
    notifyListeners();

    try {
      final result = await _repository.login(email: email, password: password);
      await _client.saveToken(result.token);
      _user = result.user;
      _status = result.user.status == UserStatus.pending
          ? AuthStateStatus.pendingVerification
          : AuthStateStatus.authenticated;
      _isSubmitting = false;
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      _isSubmitting = false;
      // Jika backend menolak akun PENDING (HTTP 403), arahkan ke halaman menunggu verifikasi.
      if (e.statusCode == 403 &&
          e.message.toLowerCase().contains('verifikasi')) {
        _errorMessage = e.message;
        _status = AuthStateStatus.pendingVerification;
        notifyListeners();
        return false;
      }
      _errorMessage = e.message;
      _fieldErrors = e.fieldErrors;
      notifyListeners();
      return false;
    }
  }

  Future<bool> register({
    required String nama,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? noTelepon,
    String? alamat,
    String? pekerjaan,
  }) async {
    _isSubmitting = true;
    _errorMessage = null;
    _fieldErrors = {};
    notifyListeners();

    try {
      final user = await _repository.register(
        nama: nama,
        email: email,
        password: password,
        passwordConfirmation: passwordConfirmation,
        noTelepon: noTelepon,
        alamat: alamat,
        pekerjaan: pekerjaan,
      );
      _user = user;
      _status = AuthStateStatus.pendingVerification;
      _isSubmitting = false;
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      _isSubmitting = false;
      _errorMessage = e.message;
      _fieldErrors = e.fieldErrors;
      notifyListeners();
      return false;
    }
  }

  Future<void> logout() async {
    await _repository.logout();
    await _client.clearToken();
    _user = null;
    _errorMessage = null;
    _fieldErrors = {};
    _status = AuthStateStatus.unauthenticated;
    notifyListeners();
  }

  void handleUnauthorized() {
    _user = null;
    _status = AuthStateStatus.unauthenticated;
    notifyListeners();
  }

  void backToLogin() {
    _errorMessage = null;
    _fieldErrors = {};
    _user = null;
    _status = AuthStateStatus.unauthenticated;
    notifyListeners();
  }

  void clearErrors() {
    if (_errorMessage != null || _fieldErrors.isNotEmpty) {
      _errorMessage = null;
      _fieldErrors = {};
      notifyListeners();
    }
  }
}
