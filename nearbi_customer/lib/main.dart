import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'screens/cart_orders_screen.dart';
import 'screens/map_screen.dart';
import 'screens/search_screen.dart';

void main() {
  runApp(const ProviderScope(child: NearbiCustomerApp()));
}

class NearbiCustomerApp extends StatelessWidget {
  const NearbiCustomerApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Nearbi',
      theme: ThemeData(
        colorSchemeSeed: Colors.emerald,
        useMaterial3: true,
      ),
      home: const HomeShell(),
    );
  }
}

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  static const _screens = [
    SearchScreen(),
    MapScreen(),
    CartOrdersScreen(),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: _screens[_index],
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.search), label: 'Search'),
          NavigationDestination(icon: Icon(Icons.map), label: 'Map'),
          NavigationDestination(icon: Icon(Icons.shopping_bag), label: 'Orders'),
        ],
      ),
    );
  }
}
