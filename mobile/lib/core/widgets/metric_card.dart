import 'package:material_ui/material_ui.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimensions.dart';
import '../theme/app_theme.dart';

class MetricCard extends StatelessWidget {
  final String title;
  final String value;
  final Color? valueColor;
  final String? subtitle;
  final IconData? trailingIcon;
  final bool isLarge;

  const MetricCard({
    super.key,
    required this.title,
    required this.value,
    this.valueColor,
    this.subtitle,
    this.trailingIcon,
    this.isLarge = false,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(AppSpacing.lg),
      decoration: BoxDecoration(
        color: AppColors.bgSurface,
        borderRadius: AppRadius.card,
        border: Border.all(color: AppColors.borderDefault),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(
                  title,
                  style: AppTextStyles.bodySmall,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              if (trailingIcon != null)
                Icon(trailingIcon, size: 18, color: AppColors.iconSecondary),
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          Text(
            value,
            style:
                (isLarge
                        ? AppTextStyles.displayBalance
                        : AppTextStyles.headingH2)
                    .copyWith(color: valueColor ?? AppColors.textPrimary),
          ),
          if (subtitle != null) ...[
            const SizedBox(height: AppSpacing.xs),
            Text(subtitle!, style: AppTextStyles.captionMedium),
          ],
        ],
      ),
    );
  }
}
