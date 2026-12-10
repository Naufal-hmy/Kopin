import 'dart:typed_data';

import 'package:dio/dio.dart';

import '../../core/network/dio_client.dart';

/// Repository terpusat untuk modul Simpanan, Pinjaman, Produk, Belanja, Notifikasi, dan Admin.
class KopinRepository {
  KopinRepository(this._client);

  final DioClient _client;

  Future<Map<String, dynamic>> _get(
    String path, {
    Map<String, dynamic>? query,
  }) async {
    try {
      final res = await _client.dio.get<Map<String, dynamic>>(
        path,
        queryParameters: query,
      );
      return res.data ?? {};
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<Map<String, dynamic>> _post(
    String path, {
    Map<String, dynamic>? data,
  }) async {
    try {
      final res = await _client.dio.post<Map<String, dynamic>>(
        path,
        data: data,
      );
      return res.data ?? {};
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<Map<String, dynamic>> _patch(
    String path, {
    Map<String, dynamic>? data,
  }) async {
    try {
      final res = await _client.dio.patch<Map<String, dynamic>>(
        path,
        data: data,
      );
      return res.data ?? {};
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<Map<String, dynamic>> _put(
    String path, {
    Map<String, dynamic>? data,
  }) async {
    try {
      final res = await _client.dio.put<Map<String, dynamic>>(
        path,
        data: data,
      );
      return res.data ?? {};
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<Map<String, dynamic>> _delete(String path) async {
    try {
      final res = await _client.dio.delete<Map<String, dynamic>>(path);
      return res.data ?? {};
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  // Simpanan
  Future<List<dynamic>> getSavingTypes() async {
    final res = await _get('/savings/types');
    return (res['data'] as List?) ?? [];
  }

  Future<Map<String, dynamic>> getSavings({String? status}) =>
      _get('/savings', query: {'status': ?status});

  Future<void> createSaving({
    required int jenisSimpananId,
    required double nominal,
    required String metodeBayar,
    String? periode,
    String? catatan,
  }) =>
      _post('/savings', data: {
        'jenis_simpanan_id': jenisSimpananId,
        'nominal': nominal,
        'metode_bayar': metodeBayar,
        if (periode != null && periode.isNotEmpty) 'periode': periode,
        if (catatan != null && catatan.isNotEmpty) 'catatan': catatan,
      });

  Future<void> verifySaving(int id, String status, {String? catatan}) =>
      _post('/savings/$id/verify', data: {
        'status': status,
        if (catatan != null && catatan.isNotEmpty) 'catatan': catatan,
      });

  // Pinjaman & Angsuran
  Future<Map<String, dynamic>> simulateLoan({
    required int nominalPokok,
    required int tenorBulan,
  }) async {
    final res = await _post('/loans/simulate', data: {
      'nominal_pokok': nominalPokok,
      'tenor_bulan': tenorBulan,
    });
    return (res['data'] as Map<String, dynamic>?) ?? {};
  }

  Future<List<dynamic>> getLoans({String? statusPengajuan}) async {
    final res = await _get(
      '/loans',
      query: {'status_pengajuan': ?statusPengajuan},
    );
    return (res['data'] as List?) ?? [];
  }

  Future<Map<String, dynamic>> getLoanDetail(int id) async {
    final res = await _get('/loans/$id');
    return (res['data'] as Map<String, dynamic>?) ?? {};
  }

  Future<void> submitLoan({
    required int nominalPokok,
    required int tenorBulan,
    required String tujuan,
  }) =>
      _post('/loans', data: {
        'nominal_pokok': nominalPokok,
        'tenor_bulan': tenorBulan,
        'tujuan': tujuan,
      });

  Future<void> decideLoan(int id, String statusPengajuan, {String? alasan}) =>
      _post('/admin/loans/$id/decision', data: {
        'status_pengajuan': statusPengajuan,
        if (alasan != null && alasan.isNotEmpty) 'alasan_keputusan': alasan,
      });

  Future<void> disburseLoan(int id) => _post('/admin/loans/$id/disburse');

  Future<List<dynamic>> getInstallments({String? status}) async {
    final res = await _get(
      '/installments',
      query: {'status': ?status},
    );
    return (res['data'] as List?) ?? [];
  }

  Future<void> payInstallment(int id, String nominal, String metode) =>
      _post('/installments/$id/payments', data: {
        'nominal': nominal,
        'metode': metode,
      });

  Future<void> verifyInstallmentPayment(int paymentId, String status) =>
      _post('/installment-payments/$paymentId/verify', data: {'status': status});

  // Produk & Stok
  Future<List<dynamic>> getCategories() async {
    final res = await _get('/categories');
    return (res['data'] as List?) ?? [];
  }

  Future<List<dynamic>> getProducts({String? query}) async {
    final res = await _get(
      '/products',
      query: {if (query != null && query.isNotEmpty) 'q': query},
    );
    return (res['data'] as List?) ?? [];
  }

  Future<void> createProduct(
    Map<String, dynamic> payload, {
    Uint8List? fotoBytes,
    String? fotoFilename,
  }) async {
    try {
      if (fotoBytes != null && fotoFilename != null) {
        final form = FormData.fromMap({
          ...payload,
          'foto': MultipartFile.fromBytes(fotoBytes, filename: fotoFilename),
        });
        await _client.dio.post<Map<String, dynamic>>('/admin/products', data: form);
      } else {
        await _post('/admin/products', data: payload);
      }
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<void> updateProduct(
    int id,
    Map<String, dynamic> payload, {
    Uint8List? fotoBytes,
    String? fotoFilename,
  }) async {
    try {
      if (fotoBytes != null && fotoFilename != null) {
        final form = FormData.fromMap({
          ...payload,
          '_method': 'PUT',
          'foto': MultipartFile.fromBytes(fotoBytes, filename: fotoFilename),
        });
        await _client.dio.post<Map<String, dynamic>>('/admin/products/$id', data: form);
      } else {
        await _put('/admin/products/$id', data: payload);
      }
    } catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<void> addStockMovement(
    int produkId, {
    required String jenisMutasi,
    required int jumlah,
    required String alasan,
  }) =>
      _post('/admin/products/$produkId/stock-movements', data: {
        'jenis_mutasi': jenisMutasi,
        'jumlah': jumlah,
        'alasan': alasan,
      });

  // Keranjang & Pesanan
  Future<Map<String, dynamic>> getCart() async {
    final res = await _get('/cart');
    return (res['data'] as Map<String, dynamic>?) ?? {};
  }

  Future<void> addToCart(int produkId, int jumlah) =>
      _post('/cart/items', data: {'produk_id': produkId, 'jumlah': jumlah});

  Future<void> removeCartItem(int itemId) => _delete('/cart/items/$itemId');

  Future<Map<String, dynamic>> checkout(String metodeBayar, {String? catatan}) async {
    final res = await _post('/checkout', data: {
      'metode_bayar': metodeBayar,
      if (catatan != null && catatan.isNotEmpty) 'catatan': catatan,
    });
    return (res['data'] as Map<String, dynamic>?) ?? {};
  }

  Future<List<dynamic>> getOrders() async {
    final res = await _get('/orders');
    return (res['data'] as List?) ?? [];
  }

  Future<void> payOrder(int orderId, String metode) =>
      _post('/orders/$orderId/payments', data: {'metode': metode});

  Future<void> verifyOrderPayment(int paymentId, String status) =>
      _post('/order-payments/$paymentId/verify', data: {'status': status});

  Future<void> updateOrderStatus(int orderId, String statusPesanan) =>
      _post('/orders/$orderId/status', data: {'status_pesanan': statusPesanan});

  // Profil, Notifikasi, Admin
  Future<void> updateProfile(Map<String, dynamic> payload) =>
      _put('/me', data: payload);

  Future<Map<String, dynamic>> getNotifications() => _get('/notifications');

  Future<void> markNotificationRead(int id) =>
      _patch('/notifications/$id/read');

  Future<List<dynamic>> getRegistrations({String? status}) async {
    final res = await _get(
      '/admin/registrations',
      query: {'status': ?status},
    );
    return (res['data'] as List?) ?? [];
  }

  Future<void> verifyRegistration(int id, String status, {String? alasan}) =>
      _patch('/admin/registrations/$id', data: {
        'status': status,
        if (alasan != null && alasan.isNotEmpty) 'alasan': alasan,
      });

  Future<Map<String, dynamic>> getSummary() async {
    final res = await _get('/admin/reports/summary');
    return (res['data'] as Map<String, dynamic>?) ?? {};
  }

  Future<List<dynamic>> getAuditLogs() async {
    final res = await _get('/admin/audit-logs');
    return (res['data'] as List?) ?? [];
  }
}
