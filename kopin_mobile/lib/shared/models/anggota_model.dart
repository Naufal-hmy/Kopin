import '../../core/constants/app_enums.dart';

class AnggotaModel {
  const AnggotaModel({
    required this.id,
    required this.userId,
    required this.statusKeanggotaan,
    this.nomorAnggota,
    this.alamat,
    this.pekerjaan,
    this.tanggalGabung,
    this.alasanPenolakan,
  });

  final int id;
  final int userId;
  final MembershipStatus statusKeanggotaan;
  final String? nomorAnggota;
  final String? alamat;
  final String? pekerjaan;
  final String? tanggalGabung;
  final String? alasanPenolakan;

  factory AnggotaModel.fromJson(Map<String, dynamic> json) {
    return AnggotaModel(
      id: (json['id'] as num).toInt(),
      userId: (json['user_id'] as num).toInt(),
      statusKeanggotaan: MembershipStatus.fromString(
        json['status_keanggotaan'] as String?,
      ),
      nomorAnggota: json['nomor_anggota'] as String?,
      alamat: json['alamat'] as String?,
      pekerjaan: json['pekerjaan'] as String?,
      tanggalGabung: json['tanggal_gabung'] as String?,
      alasanPenolakan: json['alasan_penolakan'] as String?,
    );
  }
}
