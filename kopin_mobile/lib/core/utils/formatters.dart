import 'package:intl/intl.dart';

class Formatters {
  Formatters._();

  static final NumberFormat _rupiahFormat = NumberFormat.currency(
    locale: 'id_ID',
    symbol: 'Rp',
    decimalDigits: 0,
  );

  /// Memformat angka/nominal string menjadi Rupiah (contoh: Rp1.000.000).
  static String rupiah(dynamic value) {
    final num amount;
    if (value is num) {
      amount = value;
    } else if (value is String) {
      amount = double.tryParse(value) ?? 0;
    } else {
      amount = 0;
    }
    return _rupiahFormat.format(amount.round());
  }

  /// Mengonversi waktu ke zona Asia/Jakarta (UTC+7) dan memformat tanggal + jam.
  static String tanggalWaktuWib(DateTime dateTime) {
    final wib = dateTime.toUtc().add(const Duration(hours: 7));
    return '${DateFormat('dd MMM yyyy, HH:mm', 'id_ID').format(wib)} WIB';
  }

  /// Memformat tanggal singkat dalam zona Asia/Jakarta (UTC+7).
  static String tanggalWib(DateTime dateTime) {
    final wib = dateTime.toUtc().add(const Duration(hours: 7));
    return DateFormat('dd MMM yyyy', 'id_ID').format(wib);
  }
}
