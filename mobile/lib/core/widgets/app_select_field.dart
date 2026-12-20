import 'package:material_ui/material_ui.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimensions.dart';
import '../theme/app_theme.dart';

class AppSelectOption<T> {
  final T value;
  final String label;
  final IconData? icon;

  const AppSelectOption({required this.value, required this.label, this.icon});
}

class AppSelectField<T> extends StatefulWidget {
  final String? label;
  final String hintText;
  final String? helperText;
  final String? errorText;
  final T? value;
  final List<AppSelectOption<T>> items;
  final ValueChanged<T>? onChanged;
  final FormFieldValidator<T>? validator;
  final IconData? prefixIcon;
  final bool enabled;

  const AppSelectField({
    super.key,
    this.label,
    required this.hintText,
    required this.items,
    this.value,
    this.onChanged,
    this.validator,
    this.helperText,
    this.errorText,
    this.prefixIcon,
    this.enabled = true,
  });

  @override
  State<AppSelectField<T>> createState() => _AppSelectFieldState<T>();
}

class _AppSelectFieldState<T> extends State<AppSelectField<T>> {
  bool _isOpen = false;

  AppSelectOption<T>? _findSelectedOption(T? currentValue) {
    if (currentValue == null) return null;
    for (final option in widget.items) {
      if (option.value == currentValue) return option;
    }
    return null;
  }

  Future<void> _openMenu(
    BuildContext anchorContext,
    FormFieldState<T> fieldState,
    T? currentValue,
  ) async {
    if (!widget.enabled || widget.items.isEmpty) return;

    final RenderBox? button = anchorContext.findRenderObject() as RenderBox?;
    final RenderBox? overlay =
        Navigator.of(anchorContext).overlay?.context.findRenderObject()
            as RenderBox?;
    if (button == null || overlay == null) return;

    final double menuWidth = button.size.width;
    final Offset topLeft = button.localToGlobal(
      Offset(0, button.size.height + 6),
      ancestor: overlay,
    );
    final Offset bottomRight = button.localToGlobal(
      Offset(menuWidth, button.size.height + 6),
      ancestor: overlay,
    );
    final RelativeRect position = RelativeRect.fromRect(
      Rect.fromPoints(topLeft, bottomRight),
      Offset.zero & overlay.size,
    );

    setState(() => _isOpen = true);

    final AppSelectOption<T>? picked = await showMenu<AppSelectOption<T>>(
      context: anchorContext,
      position: position,
      constraints: BoxConstraints(minWidth: menuWidth, maxWidth: menuWidth),
      color: AppColors.bgSurface,
      surfaceTintColor: Colors.transparent,
      elevation: 4,
      shape: RoundedRectangleBorder(
        borderRadius: AppRadius.input,
        side: const BorderSide(color: AppColors.borderDefault),
      ),
      items: widget.items.map((option) {
        final bool isSelected = option.value == currentValue;
        return PopupMenuItem<AppSelectOption<T>>(
          value: option,
          height: 44,
          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
            decoration: BoxDecoration(
              color: isSelected
                  ? AppColors.actionSecondaryPressed
                  : Colors.transparent,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Row(
              children: [
                if (option.icon != null) ...[
                  Icon(
                    option.icon,
                    size: 18,
                    color: isSelected
                        ? AppColors.iconActive
                        : AppColors.iconSecondary,
                  ),
                  const SizedBox(width: AppSpacing.sm),
                ],
                Expanded(
                  child: Text(
                    option.label,
                    style: AppTextStyles.bodyRegular.copyWith(
                      color: isSelected
                          ? AppColors.actionPrimary
                          : AppColors.textPrimary,
                      fontWeight: isSelected
                          ? FontWeight.w600
                          : FontWeight.w400,
                    ),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                if (isSelected)
                  const Icon(
                    Icons.check_rounded,
                    size: 18,
                    color: AppColors.iconActive,
                  ),
              ],
            ),
          ),
        );
      }).toList(),
    );

    if (!mounted) return;
    setState(() => _isOpen = false);

    if (picked != null) {
      fieldState.didChange(picked.value);
      widget.onChanged?.call(picked.value);
    }
  }

  @override
  Widget build(BuildContext context) {
    return FormField<T>(
      initialValue: widget.value,
      validator: widget.validator,
      builder: (fieldState) {
        final T? currentValue = widget.value;
        final AppSelectOption<T>? selectedOption = _findSelectedOption(
          currentValue,
        );
        final String? effectiveError = widget.errorText ?? fieldState.errorText;
        final bool hasError = effectiveError != null;

        final Color borderColor = !widget.enabled
            ? AppColors.borderDefault
            : hasError
            ? AppColors.borderError
            : _isOpen
            ? AppColors.borderFocus
            : AppColors.borderDefault;

        final IconData? leadingIcon = selectedOption?.icon ?? widget.prefixIcon;

        return Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            if (widget.label != null) ...[
              Text(
                widget.label!,
                style: AppTextStyles.bodySmall.copyWith(
                  fontWeight: FontWeight.w500,
                  color: widget.enabled
                      ? AppColors.textPrimary
                      : AppColors.textDisable,
                ),
              ),
              const SizedBox(height: AppSpacing.sm),
            ],
            Builder(
              builder: (anchorContext) {
                return InkWell(
                  onTap: widget.enabled
                      ? () => _openMenu(anchorContext, fieldState, currentValue)
                      : null,
                  borderRadius: AppRadius.input,
                  child: Container(
                    constraints: const BoxConstraints(minHeight: 48),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 12,
                    ),
                    decoration: BoxDecoration(
                      color: widget.enabled
                          ? AppColors.bgSurface
                          : AppColors.actionSecondaryDisable,
                      borderRadius: AppRadius.input,
                      border: Border.all(
                        color: borderColor,
                        width: (_isOpen || hasError) ? 1.5 : 1,
                      ),
                    ),
                    child: Row(
                      children: [
                        if (leadingIcon != null) ...[
                          Icon(
                            leadingIcon,
                            size: 20,
                            color: !widget.enabled
                                ? AppColors.iconDisable
                                : hasError
                                ? AppColors.statusExpense
                                : AppColors.iconSecondary,
                          ),
                          const SizedBox(width: 12),
                        ],
                        Expanded(
                          child: Text(
                            selectedOption?.label ?? widget.hintText,
                            style: AppTextStyles.bodyRegular.copyWith(
                              color: !widget.enabled || selectedOption == null
                                  ? AppColors.textDisable
                                  : AppColors.textPrimary,
                            ),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        AnimatedRotation(
                          turns: _isOpen ? 0.5 : 0.0,
                          duration: const Duration(milliseconds: 160),
                          child: Icon(
                            Icons.keyboard_arrow_down_rounded,
                            size: 20,
                            color: widget.enabled
                                ? AppColors.iconSecondary
                                : AppColors.iconDisable,
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
            if (hasError) ...[
              const SizedBox(height: 6),
              Text(
                effectiveError,
                style: AppTextStyles.captionMedium.copyWith(
                  color: AppColors.textError,
                ),
              ),
            ] else if (widget.helperText != null) ...[
              const SizedBox(height: 6),
              Text(widget.helperText!, style: AppTextStyles.captionMedium),
            ],
          ],
        );
      },
    );
  }
}
