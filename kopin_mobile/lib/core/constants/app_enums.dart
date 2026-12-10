enum UserStatus {
  pending('PENDING'),
  active('ACTIVE'),
  inactive('INACTIVE'),
  blocked('BLOCKED');

  const UserStatus(this.value);
  final String value;

  static UserStatus fromString(String? raw) {
    return UserStatus.values.firstWhere(
      (e) => e.value == raw?.toUpperCase(),
      orElse: () => UserStatus.pending,
    );
  }
}

enum MembershipStatus {
  pending('PENDING'),
  active('ACTIVE'),
  rejected('REJECTED'),
  inactive('INACTIVE');

  const MembershipStatus(this.value);
  final String value;

  static MembershipStatus fromString(String? raw) {
    return MembershipStatus.values.firstWhere(
      (e) => e.value == raw?.toUpperCase(),
      orElse: () => MembershipStatus.pending,
    );
  }
}

enum RoleName {
  admin('admin'),
  petugas('petugas'),
  anggota('anggota');

  const RoleName(this.value);
  final String value;

  static RoleName fromString(String? raw) {
    return RoleName.values.firstWhere(
      (e) => e.value == raw?.toLowerCase(),
      orElse: () => RoleName.anggota,
    );
  }
}
