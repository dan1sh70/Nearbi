import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../core/api_client.dart';
import '../providers/nearbi_providers.dart';

class CartOrdersScreen extends ConsumerStatefulWidget {
  const CartOrdersScreen({super.key});

  @override
  ConsumerState<CartOrdersScreen> createState() => _CartOrdersScreenState();
}

class _CartOrdersScreenState extends ConsumerState<CartOrdersScreen> {
  final _emailController = TextEditingController(text: 'customer@nearbi.com');
  final _passwordController = TextEditingController(text: 'Customer@1234');
  bool _loggedIn = false;
  bool _loading = true;
  List<dynamic> _cartItems = [];
  double _cartTotal = 0;
  List<dynamic> _orders = [];

  @override
  void initState() {
    super.initState();
    _checkAndLoad();
  }

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _checkAndLoad() async {
    final client = ref.read(apiClientProvider);
    final token = await client.getToken();
    if (token == null || token.isEmpty) {
      if (!mounted) return;
      setState(() {
        _loggedIn = false;
        _loading = false;
      });
      return;
    }
    await _loadData();
  }

  Future<void> _loadData() async {
    setState(() => _loading = true);
    try {
      final client = ref.read(apiClientProvider);
      final cartRes = await client.dio.get('/customer/cart');
      final orderRes = await client.dio.get('/customer/orders');
      if (!mounted) return;
      setState(() {
        _loggedIn = true;
        _cartItems = cartRes.data['items'] as List<dynamic>;
        _cartTotal = (cartRes.data['total_amount'] as num).toDouble();
        _orders = orderRes.data['data'] as List<dynamic>;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loggedIn = false;
        _loading = false;
      });
    }
  }

  Future<void> _login() async {
    try {
      final client = ref.read(apiClientProvider);
      final res = await client.dio.post('/auth/login', data: {
        'email': _emailController.text.trim(),
        'password': _passwordController.text,
      });
      await client.saveToken(res.data['token'] as String);
      await _loadData();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(ApiClient.extractErrorMessage(e))));
    }
  }

  Future<void> _placeOrder() async {
    try {
      final client = ref.read(apiClientProvider);
      await client.dio.post('/customer/orders', data: {'type': 'pickup', 'payment_method': 'cod'});
      await _loadData();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Order placed!')));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(ApiClient.extractErrorMessage(e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return Scaffold(appBar: AppBar(title: const Text('Cart & Orders')), body: const Center(child: CircularProgressIndicator()));
    }

    if (!_loggedIn) {
      return Scaffold(
        appBar: AppBar(title: const Text('Customer Sign In')),
        body: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              TextField(controller: _emailController, decoration: const InputDecoration(labelText: 'Email')),
              const SizedBox(height: 12),
              TextField(controller: _passwordController, obscureText: true, decoration: const InputDecoration(labelText: 'Password')),
              const SizedBox(height: 20),
              SizedBox(width: double.infinity, child: FilledButton(onPressed: _login, child: const Text('Sign In'))),
            ],
          ),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('Cart & Orders'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () async {
              await ref.read(apiClientProvider).clearToken();
              await _checkAndLoad();
            },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _loadData,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            const Text('Current Cart', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            if (_cartItems.isEmpty)
              const Text('Your cart is empty.')
            else ...[
              ..._cartItems.map((item) {
                final m = item as Map<String, dynamic>;
                final p = m['product'] as Map<String, dynamic>? ?? {};
                return ListTile(
                  title: Text('${p['name'] ?? 'Item'} x${m['quantity']}'),
                  trailing: Text('₹${m['line_total']}'),
                );
              }),
              const SizedBox(height: 8),
              FilledButton(
                onPressed: _placeOrder,
                child: Text('Place Pickup Order (₹$_cartTotal)'),
              ),
            ],
            const Divider(height: 32),
            const Text('Order History', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            ..._orders.map((o) {
              final m = o as Map<String, dynamic>;
              return ListTile(
                title: Text('#${m['order_number']} · ₹${m['total_amount']}'),
                subtitle: Text('Status: ${m['status']}'),
              );
            }),
          ],
        ),
      ),
    );
  }
}
