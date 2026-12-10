import '../../core/constants/app_enums.dart';
import 'anggota_model.dart';

class UserModel {
  const UserModel({
    required this.id,
    required this.nama,
    required this.email,
    required this.status,
    required this.role,
    this.noTelepon,
    this.anggota,
  });

  final int id;
  final String nama;
  final String email;
  final UserStatus status;
  final RoleName role;
  final String? noTelepon;
  final AnggotaModel? anggota;

  factory UserModel.fromJson(Map<String, dynamic> json) {
    final roleMap = json['role'] as Map<String, dynamic>?;
    final anggotaMap = json['anggota'] as Map<String, dynamic>?;

    return UserModel(
      id: (json['id'] as num).toInt(),
      nama: (json['nama'] as String?) ?? '',
      email: (json['email'] as String?) ?? '',
      status: UserStatus.fromString(json['status'] as String?),
      role: RoleName.fromString(roleMap?['nama'] as String?),
      noTelepon: json['no_telepon'] as String?,
      anggota: anggotaMap != null ? AnggotaModel.fromJson(anggotaMap) : null,
    );
  }
}
