import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/search_models.dart';
import '../providers/nearbi_providers.dart';
import 'shop_detail_screen.dart';

class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key});

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  final _controller = TextEditingController();
  Timer? _debounce;
  List<String> _suggestions = [];

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    super.dispose();
  }

  void _onQueryChanged(String value) {
    _debounce?.cancel();
    if (value.trim().length < 2) {
      setState(() => _suggestions = []);
      return;
    }
    _debounce = Timer(const Duration(milliseconds: 250), () async {
      try {
        final client = ref.read(apiClientProvider);
        final res = await client.dio.get('/search/suggest', queryParameters: {'q': value.trim()});
        if (!mounted) return;
        setState(() {
          _suggestions = (res.data['data'] as List<dynamic>? ?? []).map((e) => e.toString()).toList();
        });
      } catch (_) {}
    });
  }

  void _submitSearch([String? override]) {
    final q = (override ?? _controller.text).trim();
    if (q.isEmpty) return;
    _controller.text = q;
    setState(() => _suggestions = []);
    ref.read(searchFilterProvider.notifier).update((s) => s.copyWith(query: q));
  }

  Future<void> _launchDirections(String url) async {
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    final filter = ref.watch(searchFilterProvider);
    final resultsAsync = ref.watch(searchResultsProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Nearbi Search')),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              children: [
                TextField(
                  controller: _controller,
                  onChanged: _onQueryChanged,
                  onSubmitted: (_) => _submitSearch(),
                  decoration: InputDecoration(
                    hintText: 'Search item (e.g. Amul butter, paracetamol)...',
                    prefixIcon: const Icon(Icons.search),
                    suffixIcon: IconButton(
                      icon: const Icon(Icons.arrow_forward),
                      onPressed: () => _submitSearch(),
                    ),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
                if (_suggestions.isNotEmpty)
                  Container(
                    margin: const EdgeInsets.only(top: 4),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      border: Border.all(color: Colors.grey.shade300),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: ListView.separated(
                      shrinkWrap: true,
                      itemCount: _suggestions.length,
                      separatorBuilder: (_, __) => const Divider(height: 1),
                      itemBuilder: (_, i) => ListTile(
                        dense: true,
                        title: Text(_suggestions[i]),
                        onTap: () => _submitSearch(_suggestions[i]),
                      ),
                    ),
                  ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    ChoiceChip(
                      label: const Text('Nearest'),
                      selected: filter.sort == 'distance',
                      onSelected: (_) => ref.read(searchFilterProvider.notifier).update((s) => s.copyWith(sort: 'distance')),
                    ),
                    const SizedBox(width: 8),
                    ChoiceChip(
                      label: const Text('Lowest Price'),
                      selected: filter.sort == 'price',
                      onSelected: (_) => ref.read(searchFilterProvider.notifier).update((s) => s.copyWith(sort: 'price')),
                    ),
                  ],
                ),
              ],
            ),
          ),
          Expanded(
            child: resultsAsync.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (err, _) => Center(child: Text('Error: $err')),
              data: (payload) {
                final items = payload['data'] as List<SearchResultItem>;
                final suggestions = payload['suggestions'] as Map<String, dynamic>?;

                if (filter.query.isEmpty) {
                  return const Center(child: Text('Type an item to find nearby shops & prices.'));
                }

                if (items.isEmpty) {
                  return Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(suggestions?['message']?.toString() ?? 'Nothing found nearby.', textAlign: TextAlign.center),
                        if (suggestions?['expanded_radius_km'] != null) ...[
                          const SizedBox(height: 12),
                          FilledButton(
                            onPressed: () {
                              final newR = (suggestions!['expanded_radius_km'] as num).toDouble();
                              ref.read(searchFilterProvider.notifier).update((s) => s.copyWith(radiusKm: newR));
                            },
                            child: Text('Expand radius to ${suggestions!['expanded_radius_km']} km'),
                          ),
                        ],
                      ],
                    ),
                  );
                }

                return ListView.builder(
                  itemCount: items.length,
                  itemBuilder: (_, index) {
                    final item = items[index];
                    return Card(
                      margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                      child: Padding(
                        padding: const EdgeInsets.all(12),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${item.product.name}${item.product.unit != null ? ' (${item.product.unit})' : ''}',
                              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                            ),
                            Text('${item.shopCount} shops · from ₹${item.minPrice} · ${item.nearestKm} km'),
                            const Divider(),
                            ...item.shops.map((shop) => ListTile(
                                  contentPadding: EdgeInsets.zero,
                                  title: Text(shop.name),
                                  subtitle: Text('${shop.address} · ${shop.distanceKm} km · ${shop.badges.join(", ")}'),
                                  trailing: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Text('₹${shop.discountedPrice}', style: const TextStyle(fontWeight: FontWeight.bold)),
                                      IconButton(
                                        icon: const Icon(Icons.directions),
                                        onPressed: () => _launchDirections(shop.directionsUrl),
                                      ),
                                    ],
                                  ),
                                  onTap: () => Navigator.of(context).push(
                                    MaterialPageRoute(builder: (_) => ShopDetailScreen(shopId: shop.shopId)),
                                  ),
                                )),
                          ],
                        ),
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
