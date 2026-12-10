import '../../../core/network/dio_client.dart';
import '../../../shared/models/user_model.dart';

class LoginResult {
  const LoginResult({
    required this.token,
    required this.user,
  });

  final String token;
  final UserModel user;
}

class AuthRepository {
  AuthRepository(this._client);

  final DioClient _client;

  Future<LoginResult> login({
    required String email,
    required String password,
    String deviceName = 'android-mobile',
  }) async {
    try {
      final response = await _client.dio.post<Map<String, dynamic>>(
        '/auth/login',
        data: {
          'email': email.trim().toLowerCase(),
          'password': password,
          'device_name': deviceName,
        },
      );

      final data = response.data?['data'] as Map<String, dynamic>;
      final token = data['token'] as String;
      final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);

      return LoginResult(token: token, user: user);
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<UserModel> register({
    required String nama,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? noTelepon,
    String? alamat,
    String? pekerjaan,
  }) async {
    try {
      final response = await _client.dio.post<Map<String, dynamic>>(
        '/auth/register',
        data: {
          'nama': nama.trim(),
          'email': email.trim().toLowerCase(),
          'password': password,
          'password_confirmation': passwordConfirmation,
          if (noTelepon != null && noTelepon.trim().isNotEmpty)
            'no_telepon': noTelepon.trim(),
          if (alamat != null && alamat.trim().isNotEmpty)
            'alamat': alamat.trim(),
          if (pekerjaan != null && pekerjaan.trim().isNotEmpty)
            'pekerjaan': pekerjaan.trim(),
        },
      );

      final data = response.data?['data'] as Map<String, dynamic>;
      return UserModel.fromJson(data['user'] as Map<String, dynamic>);
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<UserModel> fetchMe() async {
    try {
      final response = await _client.dio.get<Map<String, dynamic>>('/me');
      final data = response.data?['data'] as Map<String, dynamic>;
      return UserModel.fromJson(data);
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<void> logout() async {
    try {
      await _client.dio.post('/auth/logout');
    } catch (_) {
      // Token lokal tetap dihapus meski server gagal dijangkau.
    }
  }
}
