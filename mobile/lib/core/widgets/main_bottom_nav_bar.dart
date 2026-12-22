import 'dart:ui';
import 'package:material_ui/material_ui.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimensions.dart';
import '../theme/app_theme.dart';

class MainBottomNavBar extends StatelessWidget {
  final int currentIndex;
  final ValueChanged<int> onTabSelected;
  final VoidCallback? onAddPressed;
  final bool showAddButton;
  final bool usePillIndicator;
  final String addTooltip;

  const MainBottomNavBar({
    super.key,
    required this.currentIndex,
    required this.onTabSelected,
    this.onAddPressed,
    this.showAddButton = true,
    this.usePillIndicator = true,
    this.addTooltip = 'Add Transaction',
  });

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(
          AppSpacing.lg,
          0,
          AppSpacing.lg,
          AppSpacing.md,
        ),
        child: Container(
          decoration: BoxDecoration(
            borderRadius: AppRadius.pill,
            boxShadow: [
              BoxShadow(
                color: AppColors.textPrimary.withValues(alpha: 0.08),
                blurRadius: 16,
                offset: const Offset(0, 6),
              ),
            ],
          ),
          child: ClipRRect(
            borderRadius: AppRadius.pill,
            child: BackdropFilter(
              filter: ImageFilter.blur(sigmaX: 16, sigmaY: 16),
              child: Stack(
                children: [
                  // Frosted translucent surface + outer rim highlight
                  Positioned.fill(
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.78),
                        borderRadius: AppRadius.pill,
                        border: Border.all(
                          color: Colors.white.withValues(alpha: 0.92),
                          width: 1,
                        ),
                      ),
                    ),
                  ),
                  // Tighter inner-edge shadow matching Figma's subtle bevel rim
                  const Positioned.fill(
                    child: IgnorePointer(
                      child: CustomPaint(painter: _InnerShadowPainter()),
                    ),
                  ),
                  // Tabs + center action button
                  Padding(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 6,
                      vertical: 5,
                    ),
                    child: Row(
                      children: [
                        _NavTabItem(
                          label: 'Home',
                          icon: Icons.home_outlined,
                          isSelected: currentIndex == 0,
                          usePillIndicator: usePillIndicator,
                          onTap: () => onTabSelected(0),
                        ),
                        _NavTabItem(
                          label: 'Transaction',
                          icon: Icons.swap_horiz_rounded,
                          isSelected: currentIndex == 1,
                          usePillIndicator: usePillIndicator,
                          onTap: () => onTabSelected(1),
                        ),
                        if (showAddButton) ...[
                          const SizedBox(width: AppSpacing.xs),
                          Tooltip(
                            message: addTooltip,
                            child: Material(
                              color: AppColors.actionPrimary,
                              shape: const CircleBorder(),
                              clipBehavior: Clip.antiAlias,
                              child: InkWell(
                                onTap: onAddPressed,
                                child: const SizedBox(
                                  width: 52,
                                  height: 52,
                                  child: Icon(
                                    Icons.add_rounded,
                                    size: 28,
                                    // Matches dark '+' in Figma; change to AppColors.iconOnPrimary for white
                                    color: AppColors.iconDefault,
                                  ),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: AppSpacing.xs),
                        ],
                        _NavTabItem(
                          label: 'Budget',
                          icon: Icons.pie_chart_outline_rounded,
                          isSelected: currentIndex == 2,
                          usePillIndicator: usePillIndicator,
                          onTap: () => onTabSelected(2),
                        ),
                        _NavTabItem(
                          label: 'Reports',
                          customIconBuilder: (color) =>
                              _ReportsTrendIcon(color: color, size: 22),
                          isSelected: currentIndex == 3,
                          usePillIndicator: usePillIndicator,
                          onTap: () => onTabSelected(3),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _NavTabItem extends StatelessWidget {
  final String label;
  final IconData? icon;
  final Widget Function(Color color)? customIconBuilder;
  final bool isSelected;
  final bool usePillIndicator;
  final VoidCallback onTap;

  const _NavTabItem({
    required this.label,
    this.icon,
    this.customIconBuilder,
    required this.isSelected,
    required this.usePillIndicator,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final Color activeColor = isSelected
        ? AppColors.actionPrimary
        : AppColors.textPrimary;
    final BorderRadius pillRadius = BorderRadius.circular(AppRadius.xl);

    return Expanded(
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        curve: Curves.easeOut,
        decoration: BoxDecoration(
          color: isSelected && usePillIndicator
              ? AppColors.actionPrimary.withValues(alpha: 0.28)
              : Colors.transparent,
          borderRadius: pillRadius,
        ),
        child: Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: onTap,
            borderRadius: pillRadius,
            child: Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.xs,
                vertical: AppSpacing.sm,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (customIconBuilder != null)
                    customIconBuilder!(activeColor)
                  else
                    Icon(icon, size: 22, color: activeColor),
                  const SizedBox(height: 2),
                  FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Text(
                      label,
                      maxLines: 1,
                      style: AppTextStyles.captionMedium.copyWith(
                        fontSize: 11,
                        color: activeColor,
                        fontWeight: isSelected
                            ? FontWeight.w600
                            : FontWeight.w500,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Custom 4-bar + rising trend line icon matching Figma's Reports icon.
class _ReportsTrendIcon extends StatelessWidget {
  final Color color;
  final double size;

  const _ReportsTrendIcon({required this.color, this.size = 22});

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size,
      height: size,
      child: CustomPaint(painter: _ReportsTrendPainter(color: color)),
    );
  }
}

class _ReportsTrendPainter extends CustomPainter {
  final Color color;

  const _ReportsTrendPainter({required this.color});

  @override
  void paint(Canvas canvas, Size size) {
    final double w = size.width;
    final double h = size.height;

    final paint = Paint()
      ..color = color
      ..strokeWidth = w * 0.085
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round
      ..style = PaintingStyle.stroke;

    // 4 vertical bars along bottom
    canvas.drawLine(
      Offset(w * 0.20, h * 0.86),
      Offset(w * 0.20, h * 0.68),
      paint,
    );
    canvas.drawLine(
      Offset(w * 0.40, h * 0.86),
      Offset(w * 0.40, h * 0.56),
      paint,
    );
    canvas.drawLine(
      Offset(w * 0.60, h * 0.86),
      Offset(w * 0.60, h * 0.62),
      paint,
    );
    canvas.drawLine(
      Offset(w * 0.80, h * 0.86),
      Offset(w * 0.80, h * 0.45),
      paint,
    );

    // Rising zigzag trend line above bars
    final trend = Path()
      ..moveTo(w * 0.16, h * 0.48)
      ..lineTo(w * 0.39, h * 0.27)
      ..lineTo(w * 0.58, h * 0.40)
      ..lineTo(w * 0.84, h * 0.16);
    canvas.drawPath(trend, paint);
  }

  @override
  bool shouldRepaint(covariant _ReportsTrendPainter oldDelegate) =>
      oldDelegate.color != color;
}

class _InnerShadowPainter extends CustomPainter {
  const _InnerShadowPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Offset.zero & size;
    final rrect = RRect.fromRectAndRadius(
      rect,
      Radius.circular(size.height / 2),
    );

    canvas.save();
    canvas.clipRRect(rrect);

    final shadowPath = Path()
      ..fillType = PathFillType.evenOdd
      ..addRect(rect.inflate(16))
      ..addRRect(rrect);

    final paint = Paint()
      ..color = Colors.black.withValues(alpha: 0.11)
      ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 4.5);

    canvas.drawPath(shadowPath, paint);
    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
