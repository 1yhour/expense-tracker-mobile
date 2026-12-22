import 'package:material_ui/material_ui.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimensions.dart';
import '../theme/app_theme.dart';

class HeroContent extends StatelessWidget {
  final Widget? illustration;
  final IconData? icon;
  final String title;
  final String description;
  final Color? iconColor;
  final Color? iconBackgroundColor;
  final Color? titleColor;
  final Color? descriptionColor;
  final TextAlign textAlign;
  final EdgeInsetsGeometry padding;

  const HeroContent({
    super.key,
    this.illustration,
    this.icon,
    required this.title,
    required this.description,
    this.iconColor,
    this.iconBackgroundColor,
    this.titleColor,
    this.descriptionColor,
    this.textAlign = TextAlign.center,
    this.padding = const EdgeInsets.symmetric(
      horizontal: AppSpacing.xxl,
      vertical: AppSpacing.xl,
    ),
  });

  CrossAxisAlignment get _alignment => switch (textAlign) {
    TextAlign.left || TextAlign.start => CrossAxisAlignment.start,
    TextAlign.right || TextAlign.end => CrossAxisAlignment.end,
    _ => CrossAxisAlignment.center,
  };

  @override
  Widget build(BuildContext context) {
    final bool hasVisual = illustration != null || icon != null;

    return Padding(
      padding: padding,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: _alignment,
        children: [
          if (illustration != null)
            illustration!
          else if (icon != null)
            Container(
              width: 96,
              height: 96,
              decoration: BoxDecoration(
                color:
                    iconBackgroundColor ??
                    AppColors.actionPrimary.withValues(alpha: 0.1),
                shape: BoxShape.circle,
                border: Border.all(
                  color: (iconColor ?? AppColors.actionPrimary).withValues(
                    alpha: 0.15,
                  ),
                ),
              ),
              child: Icon(
                icon,
                size: 44,
                color: iconColor ?? AppColors.iconActive,
              ),
            ),
          if (hasVisual) const SizedBox(height: AppSpacing.xxl),
          Text(
            title,
            style: AppTextStyles.headingH2.copyWith(
              color: titleColor ?? AppColors.textPrimary,
            ),
            textAlign: textAlign,
          ),
          const SizedBox(height: AppSpacing.sm),
          Text(
            description,
            style: AppTextStyles.bodyRegular.copyWith(
              color: descriptionColor ?? AppColors.textSecondary,
            ),
            textAlign: textAlign,
          ),
        ],
      ),
    );
  }
}
