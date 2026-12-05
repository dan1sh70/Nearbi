import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'screens/bulk_upload_screen.dart';
import 'screens/listings_screen.dart';
import 'screens/my_shop_screen.dart';
import 'screens/orders_screen.dart';

void main() {
  runApp(const ProviderScope(child: NearbiShopkeeperApp()));
}

class NearbiShopkeeperApp extends StatelessWidget {
  const NearbiShopkeeperApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Nearbi Shopkeeper',
      theme: ThemeData(
        colorSchemeSeed: Colors.teal,
        useMaterial3: true,
      ),
      home: const ShopkeeperShell(),
    );
  }
}

class ShopkeeperShell extends StatefulWidget {
  const ShopkeeperShell({super.key});

  @override
  State<ShopkeeperShell> createState() => _ShopkeeperShellState();
}

class _ShopkeeperShellState extends State<ShopkeeperShell> {
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    final screens = [
      MyShopScreen(onAuthChanged: () => setState(() {})),
      const ListingsScreen(),
      const BulkUploadScreen(),
      const ShopkeeperOrdersScreen(),
    ];

    return Scaffold(
      body: screens[_index],
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.store), label: 'My Shop'),
          NavigationDestination(icon: Icon(Icons.inventory), label: 'Listings'),
          NavigationDestination(icon: Icon(Icons.qr_code_scanner), label: 'Upload'),
          NavigationDestination(icon: Icon(Icons.receipt_long), label: 'Orders'),
        ],
      ),
    );
  }
}
