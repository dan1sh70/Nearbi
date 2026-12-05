import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/api_client.dart';
import '../providers/nearbi_providers.dart';

class ShopDetailScreen extends ConsumerStatefulWidget {
  const ShopDetailScreen({super.key, required this.shopId});

  final int shopId;

  @override
  ConsumerState<ShopDetailScreen> createState() => _ShopDetailScreenState();
}

class _ShopDetailScreenState extends ConsumerState<ShopDetailScreen> {
  Map<String, dynamic>? _shop;
  List<dynamic> _listings = [];
  bool _loading = true;
  String? _error;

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
      final client = ref.read(apiClientProvider);
      final shopRes = await client.dio.get('/shops/${widget.shopId}');
      final listRes = await client.dio.get('/shops/${widget.shopId}/listings');
      if (!mounted) return;
      setState(() {
        _shop = shopRes.data['shop'] as Map<String, dynamic>;
        _listings = listRes.data['data'] as List<dynamic>;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = ApiClient.extractErrorMessage(e);
        _loading = false;
      });
    }
  }

  Future<void> _addToCart(int listingId) async {
    try {
      final client = ref.read(apiClientProvider);
      await client.dio.post('/customer/cart', data: {'shop_listing_id': listingId, 'quantity': 1});
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Added to cart')));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(ApiClient.extractErrorMessage(e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return Scaffold(appBar: AppBar(), body: const Center(child: CircularProgressIndicator()));
    }
    if (_error != null) {
      return Scaffold(appBar: AppBar(), body: Center(child: Text(_error!)));
    }

    final shop = _shop!;
    final canOrder = shop['supports_ordering'] as bool? ?? false;

    return Scaffold(
      appBar: AppBar(title: Text(shop['name'] as String)),
      body: Column(
        children: [
          ListTile(
            title: Text(shop['address'] as String? ?? ''),
            subtitle: Text('${shop['phone'] ?? ''} · ${(shop['is_open_now'] as bool? ?? false) ? 'Open now' : 'Closed'}'),
            trailing: IconButton(
              icon: const Icon(Icons.directions),
              onPressed: () async {
                final uri = Uri.parse(shop['directions_url'] as String);
                if (await canLaunchUrl(uri)) {
                  await launchUrl(uri, mode: LaunchMode.externalApplication);
                }
              },
            ),
          ),
          const Divider(),
          Expanded(
            child: ListView.builder(
              itemCount: _listings.length,
              itemBuilder: (_, i) {
                final item = _listings[i] as Map<String, dynamic>;
                final product = item['product'] as Map<String, dynamic>? ?? {};
                return ListTile(
                  title: Text('${product['name'] ?? 'Item'} ${product['unit'] ?? ''}'),
                  subtitle: Text('${item['stock_status']} · ₹${item['discounted_price']}'),
                  trailing: canOrder
                      ? FilledButton(
                          onPressed: () => _addToCart(item['id'] as int),
                          child: const Text('Add'),
                        )
                      : const Text('In-store'),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
