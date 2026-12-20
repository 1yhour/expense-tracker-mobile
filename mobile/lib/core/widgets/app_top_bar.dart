import 'package:material_ui/material_ui.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimensions.dart';
import '../theme/app_theme.dart';

class AppTopBar extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final bool showBackButton;
  final VoidCallback? onBackPressed;
  final IconData? trailingIcon;
  final VoidCallback? onTrailingPressed;
  final String? trailingTooltip;
  final List<Widget>? actions;
  final bool centerTitle;
  final bool showBottomBorder;
  final Color? backgroundColor;

  const AppTopBar({
    super.key,
    required this.title,
    this.showBackButton = false,
    this.onBackPressed,
    this.trailingIcon,
    this.onTrailingPressed,
    this.trailingTooltip,
    this.actions,
    this.centerTitle = false,
    this.showBottomBorder = false,
    this.backgroundColor,
  });

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight);

  @override
  Widget build(BuildContext context) {
    final List<Widget> resolvedActions = [
      ...?actions,
      if (trailingIcon != null)
        Padding(
          padding: const EdgeInsets.only(right: AppSpacing.xs),
          child: IconButton(
            onPressed: onTrailingPressed,
            tooltip: trailingTooltip,
            icon: Icon(trailingIcon, size: 22, color: AppColors.iconDefault),
          ),
        ),
    ];

    return AppBar(
      backgroundColor: backgroundColor ?? AppColors.bgBase,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      scrolledUnderElevation: 0,
      automaticallyImplyLeading: false,
      centerTitle: centerTitle,
      titleSpacing: showBackButton ? 0 : AppSpacing.lg,
      shape: showBottomBorder
          ? const Border(bottom: BorderSide(color: AppColors.borderDefault))
          : null,
      leading: showBackButton
          ? IconButton(
              onPressed:
                  onBackPressed ?? () => Navigator.of(context).maybePop(),
              tooltip: 'Back',
              icon: const Icon(
                Icons.arrow_back_rounded,
                size: 22,
                color: AppColors.iconDefault,
              ),
            )
          : null,
      title: Text(
        title,
        style: AppTextStyles.headingH3.copyWith(color: AppColors.textPrimary),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
      ),
      actions: resolvedActions.isEmpty ? null : resolvedActions,
    );
  }
}
