import 'package:material_ui/material_ui.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimensions.dart';
import '../theme/app_theme.dart';

class BudgetProgressBar extends StatelessWidget {
  final String label;
  final double spent;
  final double limit;
  final String? subtitle;

  const BudgetProgressBar({
    super.key,
    required this.label,
    required this.spent,
    required this.limit,
    this.subtitle,
  });

  @override
  Widget build(BuildContext context) {
    final double ratio = limit > 0 ? (spent / limit) : 0.0;
    final double clampedProgress = ratio.clamp(0.0, 1.0);
    final String percentText = '${(ratio * 100).toStringAsFixed(1)}%';

    final Color statusColor = ratio >= 1.0
        ? AppColors.statusExpense
        : ratio >= 0.75
        ? AppColors.statusWarning
        : AppColors.actionPrimary;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Expanded(
              child: Text(
                label,
                style: AppTextStyles.bodySmall.copyWith(
                  fontWeight: FontWeight.w600,
                  color: AppColors.textPrimary,
                ),
                overflow: TextOverflow.ellipsis,
              ),
            ),
            const SizedBox(width: AppSpacing.sm),
            Text(
              percentText,
              style: AppTextStyles.bodySmall.copyWith(
                fontWeight: FontWeight.w600,
                color: statusColor,
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        ClipRRect(
          borderRadius: AppRadius.pill,
          child: LinearProgressIndicator(
            value: clampedProgress,
            minHeight: 8,
            backgroundColor: AppColors.borderDefault,
            valueColor: AlwaysStoppedAnimation<Color>(statusColor),
          ),
        ),
        if (subtitle != null) ...[
          const SizedBox(height: AppSpacing.sm),
          Text(subtitle!, style: AppTextStyles.captionMedium),
        ],
      ],
    );
  }
}
