import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../config/app_config.dart';
import 'api_exception.dart';

class DioClient {
  DioClient({
    FlutterSecureStorage? storage,
    this.onUnauthorized,
    Dio? dio,
  }) : _storage = storage ?? const FlutterSecureStorage() {
    _dio = dio ??
        Dio(
          BaseOptions(
            baseUrl: AppConfig.baseUrl,
            connectTimeout: AppConfig.connectTimeout,
            receiveTimeout: AppConfig.receiveTimeout,
            headers: const {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
          ),
        );

    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _storage.read(key: AppConfig.tokenStorageKey);
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
        onError: (error, handler) async {
          if (error.response?.statusCode == 401) {
            await _storage.delete(key: AppConfig.tokenStorageKey);
            onUnauthorized?.call();
          }
          handler.next(error);
        },
      ),
    );
  }

  final FlutterSecureStorage _storage;
  final VoidCallback? onUnauthorized;
  late final Dio _dio;

  Dio get dio => _dio;

  Future<void> saveToken(String token) async {
    await _storage.write(key: AppConfig.tokenStorageKey, value: token);
  }

  Future<String?> readToken() async {
    return _storage.read(key: AppConfig.tokenStorageKey);
  }

  Future<void> clearToken() async {
    await _storage.delete(key: AppConfig.tokenStorageKey);
  }

  /// Mengubah DioException menjadi ApiException dengan pesan Bahasa Indonesia.
  static ApiException mapError(Object error) {
    if (error is ApiException) return error;

    if (error is DioException) {
      final response = error.response;
      final statusCode = response?.statusCode;
      final data = response?.data;

      if (response == null) {
        if (error.type == DioExceptionType.connectionTimeout ||
            error.type == DioExceptionType.receiveTimeout ||
            error.type == DioExceptionType.sendTimeout) {
          return ApiException(
            message: 'Waktu koneksi ke server habis. Periksa jaringan Anda.',
          );
        }
        return ApiException(
          message: 'Tidak dapat terhubung ke server. Pastikan koneksi dan server aktif.',
        );
      }

      String message = 'Terjadi kesalahan pada server.';
      final Map<String, List<String>> fieldErrors = {};

      if (data is Map<String, dynamic>) {
        if (data['message'] is String && (data['message'] as String).isNotEmpty) {
          message = data['message'] as String;
        }
        final rawErrors = data['errors'];
        if (rawErrors is Map) {
          for (final entry in rawErrors.entries) {
            final key = entry.key.toString();
            final val = entry.value;
            if (val is List) {
              fieldErrors[key] = val.map((e) => e.toString()).toList();
            } else if (val != null) {
              fieldErrors[key] = [val.toString()];
            }
          }
        }
      }

      if (statusCode == 401 && message == 'Terjadi kesalahan pada server.') {
        message = 'Sesi Anda telah berakhir. Silakan login kembali.';
      } else if (statusCode == 422 && fieldErrors.isNotEmpty) {
        message = fieldErrors.values.first.first;
      }

      return ApiException(
        message: message,
        statusCode: statusCode,
        fieldErrors: fieldErrors,
      );
    }

    return ApiException(message: 'Terjadi kesalahan yang tidak diketahui.');
  }
}
