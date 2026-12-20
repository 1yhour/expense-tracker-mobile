import 'package:material_ui/material_ui.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimensions.dart';
import '../theme/app_theme.dart';

class FilterChipPill extends StatelessWidget {
  final String label;
  final bool isSelected;
  final VoidCallback? onTap;
  final IconData? icon;

  const FilterChipPill({
    super.key,
    required this.label,
    this.isSelected = false,
    this.onTap,
    this.icon,
  });

  @override
  Widget build(BuildContext context) {
    final bool isDisabled = onTap == null;

    final Color backgroundColor = isDisabled
        ? AppColors.actionSecondaryDisable
        : isSelected
        ? AppColors.actionPrimary
        : AppColors.bgSurface;

    final Color borderColor = isDisabled
        ? AppColors.borderDefault
        : isSelected
        ? AppColors.actionPrimary
        : AppColors.borderDefault;

    final Color foregroundColor = isDisabled
        ? AppColors.textDisable
        : isSelected
        ? AppColors.actionOnPrimary
        : AppColors.textPrimary;

    final Color iconColor = isDisabled
        ? AppColors.iconDisable
        : isSelected
        ? AppColors.iconOnPrimary
        : AppColors.iconSecondary;

    return Material(
      color: backgroundColor,
      shape: RoundedRectangleBorder(
        borderRadius: AppRadius.pill,
        side: BorderSide(color: borderColor),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        customBorder: RoundedRectangleBorder(borderRadius: AppRadius.pill),
        child: Padding(
          padding: const EdgeInsets.symmetric(
            horizontal: AppSpacing.md,
            vertical: AppSpacing.sm,
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (icon != null) ...[
                Icon(icon, size: 16, color: iconColor),
                const SizedBox(width: 6),
              ],
              Text(
                label,
                style: AppTextStyles.bodySmall.copyWith(
                  fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
                  color: foregroundColor,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
