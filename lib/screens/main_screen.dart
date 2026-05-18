import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:badges/badges.dart' as badges;
import '../config/theme.dart';
import '../providers/cart_provider.dart';
import '../providers/auth_provider.dart';
import 'home_screen.dart';
import 'product_list_screen.dart';
import 'cart_screen.dart';
import 'profile_screen.dart';
import 'login_screen.dart';

class MainScreen extends StatefulWidget {
  final int initialIndex;
  const MainScreen({super.key, this.initialIndex = 0});

  @override
  State<MainScreen> createState() => _MainScreenState();
}

class _MainScreenState extends State<MainScreen> {
  late int _current;

  @override
  void initState() {
    super.initState();
    _current = widget.initialIndex;
  }

  static const _screens = [
    HomeScreen(),
    ProductListScreen(),
    CartScreen(),
  ];

  void _onTap(int index) {
    if (index == 3) {
      // Account — push separately (needs auth check)
      final auth = context.read<AuthProvider>();
      Navigator.push(
        context,
        MaterialPageRoute(
          builder: (_) =>
              auth.isLoggedIn ? const ProfileScreen() : const LoginScreen(),
        ),
      );
      return;
    }
    setState(() => _current = index);
  }

  @override
  Widget build(BuildContext context) {
    final cart    = context.watch<CartProvider>();
    final bottomPad = MediaQuery.of(context).padding.bottom;

    return Scaffold(
      backgroundColor: AppTheme.bgGrey,
      body: IndexedStack(index: _current, children: _screens),
      extendBody: true,
      bottomNavigationBar: Padding(
        padding: EdgeInsets.fromLTRB(24, 0, 24, bottomPad + 16),
        child: _FloatingNav(
          current: _current,
          cartCount: cart.itemCount,
          onTap: _onTap,
        ),
      ),
    );
  }
}

class _FloatingNav extends StatelessWidget {
  final int current;
  final int cartCount;
  final ValueChanged<int> onTap;

  const _FloatingNav({
    required this.current,
    required this.cartCount,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final items = [
      _NavItem(icon: Icons.home_rounded,         label: 'Home'),
      _NavItem(icon: Icons.storefront_rounded,    label: 'Shop'),
      _NavItem(icon: Icons.shopping_cart_rounded, label: 'Cart'),
      _NavItem(icon: Icons.person_rounded,        label: 'Account'),
    ];

    return Container(
      height: 64,
      decoration: BoxDecoration(
        color: const Color(0xFF2C2C2C),
        borderRadius: BorderRadius.circular(32),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.25),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceAround,
        children: List.generate(items.length, (i) {
          final active  = i == current;
          final item    = items[i];
          final isCart  = i == 2;

          return Expanded(
            child: GestureDetector(
              onTap: () => onTap(i),
              behavior: HitTestBehavior.opaque,
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 250),
                curve: Curves.easeInOut,
                height: 48,
                decoration: BoxDecoration(
                  color: active ? AppTheme.primaryRed : Colors.transparent,
                  borderRadius: BorderRadius.circular(24),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    isCart && cartCount > 0
                        ? badges.Badge(
                            badgeContent: Text(
                              '$cartCount',
                              style: TextStyle(
                                color: active ? AppTheme.primaryRed : Colors.white,
                                fontSize: 9,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            badgeStyle: badges.BadgeStyle(
                              badgeColor: active ? Colors.white : AppTheme.primaryRed,
                              padding: const EdgeInsets.all(4),
                            ),
                            child: Icon(
                              item.icon,
                              color: active ? Colors.white : const Color(0xFF8A8A8A),
                              size: 22,
                            ),
                          )
                        : Icon(
                            item.icon,
                            color: active ? Colors.white : const Color(0xFF8A8A8A),
                            size: 22,
                          ),
                    if (active) ...[
                      const SizedBox(width: 6),
                      Text(
                        item.label,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          );
        }),
      ),
    );
  }
}

class _NavItem {
  final IconData icon;
  final String label;
  const _NavItem({required this.icon, required this.label});
}
