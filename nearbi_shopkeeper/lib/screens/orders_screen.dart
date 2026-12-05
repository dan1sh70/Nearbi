import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../core/api_client.dart';

class ShopkeeperOrdersScreen extends ConsumerStatefulWidget {
  const ShopkeeperOrdersScreen({super.key});

  @override
  ConsumerState<ShopkeeperOrdersScreen> createState() => _ShopkeeperOrdersScreenState();
}

class _ShopkeeperOrdersScreenState extends ConsumerState<ShopkeeperOrdersScreen> {
  bool _loading = true;
  String? _error;
  List<dynamic> _orders = [];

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
      final res = await ref.read(shopkeeperApiProvider).dio.get('/shopkeeper/orders');
      if (!mounted) return;
      setState(() {
        _orders = res.data['data'] as List<dynamic>;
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

  Future<void> _advanceStatus(int orderId, String nextStatus) async {
    try {
      await ref.read(shopkeeperApiProvider).dio.patch('/shopkeeper/orders/$orderId/status', data: {'status': nextStatus});
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(ShopkeeperApiClient.extractError(e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Shop Orders')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.builder(
                    itemCount: _orders.length,
                    itemBuilder: (_, i) {
                      final o = _orders[i] as Map<String, dynamic>;
                      final status = o['status'] as String;
                      final next = switch (status) {
                        'pending' => 'confirmed',
                        'confirmed' => 'preparing',
                        'preparing' => 'ready',
                        'ready' => 'delivered',
                        _ => null,
                      };
                      return ListTile(
                        title: Text('#${o['order_number']} · ₹${o['total_amount']}'),
                        subtitle: Text('Status: $status'),
                        trailing: next != null
                            ? FilledButton(
                                onPressed: () => _advanceStatus(o['id'] as int, next),
                                child: Text('Mark $next'),
                              )
                            : null,
                      );
                    },
                  ),
                ),
    );
  }
}
