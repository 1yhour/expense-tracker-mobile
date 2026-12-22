import 'package:material_ui/material_ui.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimensions.dart';
import '../theme/app_theme.dart';

enum AppButtonVariant { primary, secondary, destructive }

class AppButton extends StatelessWidget {
  final String label;
  final VoidCallback? onPressed;
  final AppButtonVariant variant;
  final bool isFullWidth;
  final bool isLoading;
  final IconData? icon;

  const AppButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.variant = AppButtonVariant.primary,
    this.isFullWidth = true,
    this.isLoading = false,
    this.icon,
  });

  @override
  Widget build(BuildContext context) {
    final baseTextStyle = TextStyle(
      fontFamily: AppTextStyles.buttonLabel.fontFamily,
      fontSize: AppTextStyles.buttonLabel.fontSize,
      fontWeight: AppTextStyles.buttonLabel.fontWeight,
      height: AppTextStyles.buttonLabel.height,
    );

    Color bgColor(Set<WidgetState> states) {
      final isDisabled = states.contains(WidgetState.disabled) && !isLoading;
      final isPressed = states.contains(WidgetState.pressed);

      switch (variant) {
        case AppButtonVariant.primary:
          if (isDisabled) return AppColors.actionDisable;
          return isPressed ? AppColors.actionPressed : AppColors.actionPrimary;
        case AppButtonVariant.secondary:
          if (isDisabled) return AppColors.actionSecondaryDisable;
          return isPressed
              ? AppColors.actionSecondaryPressed
              : AppColors.actionSecondary;
        case AppButtonVariant.destructive:
          if (isDisabled) return AppColors.actionDisable;
          return isPressed
              ? AppColors.actionDestructivePressed
              : AppColors.actionDestructive;
      }
    }

    Color fgColor(Set<WidgetState> states) {
      final isDisabled = states.contains(WidgetState.disabled) && !isLoading;
      if (variant == AppButtonVariant.secondary) {
        return isDisabled ? AppColors.textDisable : AppColors.textPrimary;
      }
      if (isDisabled) return AppColors.textSecondary;
      return variant == AppButtonVariant.destructive
          ? AppColors.actionOnDestructive
          : AppColors.actionOnPrimary;
    }

    BorderSide borderSide(Set<WidgetState> states) {
      if (variant == AppButtonVariant.secondary) {
        return const BorderSide(color: AppColors.borderDefault);
      }
      return BorderSide.none;
    }

    return ElevatedButton(
      onPressed: isLoading ? null : onPressed,
      style: ButtonStyle(
        elevation: const WidgetStatePropertyAll(0),
        overlayColor: const WidgetStatePropertyAll(Colors.transparent),
        backgroundColor: WidgetStateProperty.resolveWith(bgColor),
        foregroundColor: WidgetStateProperty.resolveWith(fgColor),
        side: WidgetStateProperty.resolveWith(borderSide),
        minimumSize: WidgetStatePropertyAll(
          Size(isFullWidth ? double.infinity : 0, 48),
        ),
        padding: const WidgetStatePropertyAll(
          EdgeInsets.symmetric(horizontal: AppSpacing.lg),
        ),
        shape: WidgetStatePropertyAll(
          RoundedRectangleBorder(borderRadius: AppRadius.button),
        ),
        textStyle: WidgetStatePropertyAll(baseTextStyle),
      ),
      child: isLoading
          ? SizedBox(
              width: 20,
              height: 20,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                color: variant == AppButtonVariant.secondary
                    ? AppColors.textPrimary
                    : AppColors.actionOnPrimary,
              ),
            )
          : Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (icon != null) ...[
                  Icon(icon, size: 18),
                  const SizedBox(width: AppSpacing.sm),
                ],
                Text(label),
              ],
            ),
    );
  }
}
