import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../core/api_client.dart';

class ListingsScreen extends ConsumerStatefulWidget {
  const ListingsScreen({super.key});

  @override
  ConsumerState<ListingsScreen> createState() => _ListingsScreenState();
}

class _ListingsScreenState extends ConsumerState<ListingsScreen> {
  bool _loading = true;
  String? _error;
  List<dynamic> _listings = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ref.read(shopkeeperApiProvider).dio.get('/shopkeeper/listings');
      if (!mounted) return;
      setState(() {
        _listings = res.data['data'] as List<dynamic>;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = ShopkeeperApiClient.extractError(e);
        _loading = false;
      });
    }
  }

  Future<void> _confirmStock(int id) async {
    try {
      await ref.read(shopkeeperApiProvider).dio.patch('/shopkeeper/listings/$id/confirm-stock');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Stock freshness confirmed')));
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(ShopkeeperApiClient.extractError(e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('My Listings')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Padding(padding: const EdgeInsets.all(16), child: Text(_error!)))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.builder(
                    itemCount: _listings.length,
                    itemBuilder: (_, i) {
                      final item = _listings[i] as Map<String, dynamic>;
                      final product = item['product'] as Map<String, dynamic>? ?? {};
                      return ListTile(
                        title: Text('${product['name'] ?? 'Product'} ${product['unit'] ?? ''}'),
                        subtitle: Text('₹${item['discounted_price']} · Qty: ${item['stock_quantity']} (${item['stock_status']})'),
                        trailing: OutlinedButton(
                          onPressed: () => _confirmStock(item['id'] as int),
                          child: const Text('Still in Stock ✓'),
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}
