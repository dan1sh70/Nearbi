import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../core/api_client.dart';

class MyShopScreen extends ConsumerStatefulWidget {
  const MyShopScreen({super.key, required this.onAuthChanged});

  final VoidCallback onAuthChanged;

  @override
  ConsumerState<MyShopScreen> createState() => _MyShopScreenState();
}

class _MyShopScreenState extends ConsumerState<MyShopScreen> {
  final _emailCtrl = TextEditingController(text: 'sharma.store@nearbi.com');
  final _passCtrl = TextEditingController(text: 'Shop@1234');
  bool _loggedIn = false;
  bool _loading = true;
  Map<String, dynamic>? _shop;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    _passCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final api = ref.read(shopkeeperApiProvider);
    final token = await api.getToken();
    if (token == null || token.isEmpty) {
      if (!mounted) return;
      setState(() {
        _loggedIn = false;
        _loading = false;
      });
      return;
    }

    try {
      final res = await api.dio.get('/shopkeeper/shop');
      if (!mounted) return;
      setState(() {
        _loggedIn = true;
        _shop = res.data['shop'] as Map<String, dynamic>;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loggedIn = true;
        _shop = null;
        _loading = false;
      });
    }
  }

  Future<void> _login() async {
    try {
      final api = ref.read(shopkeeperApiProvider);
      final res = await api.dio.post('/auth/login', data: {
        'email': _emailCtrl.text.trim(),
        'password': _passCtrl.text,
      });
      await api.saveToken(res.data['token'] as String);
      widget.onAuthChanged();
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(ShopkeeperApiClient.extractError(e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return Scaffold(appBar: AppBar(title: const Text('My Shop')), body: const Center(child: CircularProgressIndicator()));
    }

    if (!_loggedIn) {
      return Scaffold(
        appBar: AppBar(title: const Text('Shopkeeper Sign In')),
        body: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              TextField(controller: _emailCtrl, decoration: const InputDecoration(labelText: 'Email')),
              const SizedBox(height: 12),
              TextField(controller: _passCtrl, obscureText: true, decoration: const InputDecoration(labelText: 'Password')),
              const SizedBox(height: 20),
              SizedBox(width: double.infinity, child: FilledButton(onPressed: _login, child: const Text('Sign In'))),
            ],
          ),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('My Shop'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () async {
              await ref.read(shopkeeperApiProvider).clearToken();
              widget.onAuthChanged();
              await _load();
            },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (_shop == null)
              const Card(
                child: Padding(
                  padding: EdgeInsets.all(16),
                  child: Text('No shop registered yet. Use POST /api/shopkeeper/shop or the web portal to register your store.'),
                ),
              )
            else
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(_shop!['name'] as String, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
                      const SizedBox(height: 6),
                      Text('${_shop!['address'] ?? ''}, ${_shop!['city'] ?? ''}'),
                      const SizedBox(height: 6),
                      Text('Phone: ${_shop!['phone'] ?? '—'}'),
                      const SizedBox(height: 10),
                      Wrap(
                        spacing: 8,
                        children: [
                          Chip(label: Text('Status: ${_shop!['verification_status']}')),
                          Chip(label: Text((_shop!['is_open_now'] as bool? ?? false) ? 'Open Now' : 'Closed')),
                          Chip(label: Text((_shop!['supports_ordering'] as bool? ?? false) ? 'Orders On' : 'Browse Only')),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
