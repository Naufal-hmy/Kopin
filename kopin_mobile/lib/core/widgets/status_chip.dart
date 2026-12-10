import 'package:flutter/material.dart';

import '../theme/app_colors.dart';

class StatusChip extends StatelessWidget {
  const StatusChip({super.key, required this.status});

  final String status;

  @override
  Widget build(BuildContext context) {
    final (label, color) = _mapStatus(status.toUpperCase());

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withValues(alpha: 0.4)),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: 11,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }

  (String, Color) _mapStatus(String raw) {
    return switch (raw) {
      'ACTIVE' || 'POSTED' || 'APPROVED' || 'VERIFIED' || 'PAID' || 'PAID_OFF' || 'COMPLETED' => (
          raw,
          AppColors.success,
        ),
      'PENDING' || 'SUBMITTED' || 'PENDING_PAYMENT' || 'PENDING_VERIFICATION' || 'PROCESSING' => (
          raw,
          AppColors.warning,
        ),
      'REJECTED' || 'CANCELLED' || 'OVERDUE' || 'BLOCKED' => (
          raw,
          AppColors.danger,
        ),
      _ => (raw, AppColors.secondary),
    };
  }
}
