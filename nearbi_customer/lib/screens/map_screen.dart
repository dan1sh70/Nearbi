import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/search_models.dart';
import '../providers/nearbi_providers.dart';
import 'shop_detail_screen.dart';

class MapScreen extends ConsumerWidget {
  const MapScreen({super.key});

  void _showMarkerSheet(BuildContext context, MapMarkerItem m) {
    showModalBottomSheet(
      context: context,
      builder: (_) => Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(m.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 4),
            Text('${m.distanceKm} km · ₹${m.discountedPrice} · ${m.isOpenNow ? "Open now" : "Closed"}'),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    icon: const Icon(Icons.directions),
                    label: const Text('Directions'),
                    onPressed: () async {
                      final uri = Uri.parse('https://www.google.com/maps/dir/?api=1&destination=${m.lat},${m.lng}');
                      if (await canLaunchUrl(uri)) {
                        await launchUrl(uri, mode: LaunchMode.externalApplication);
                      }
                    },
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: FilledButton(
                    onPressed: () {
                      Navigator.pop(context);
                      Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => ShopDetailScreen(shopId: m.shopId)),
                      );
                    },
                    child: const Text('View Shop'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locAsync = ref.watch(locationProvider);
    final markersAsync = ref.watch(mapMarkersProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Nearby Map')),
      body: locAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Location error: $e')),
        data: (loc) {
          final markers = markersAsync.valueOrNull ?? [];
          final gMarkers = markers
              .map(
                (m) => Marker(
                  markerId: MarkerId('shop_${m.shopId}'),
                  position: LatLng(m.lat, m.lng),
                  infoWindow: InfoWindow(title: m.name, snippet: '₹${m.discountedPrice} · ${m.distanceKm} km'),
                  onTap: () => _showMarkerSheet(context, m),
                ),
              )
              .toSet();

          return GoogleMap(
            initialCameraPosition: CameraPosition(target: LatLng(loc.lat, loc.lng), zoom: 14),
            myLocationEnabled: loc.fromGps,
            markers: gMarkers,
          );
        },
      ),
    );
  }
}
