import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import '../core/api_client.dart';
import '../models/search_models.dart';

final apiClientProvider = Provider<ApiClient>((ref) => ApiClient());

class UserLocation {
  const UserLocation(this.lat, this.lng, {this.fromGps = false});
  final double lat;
  final double lng;
  final bool fromGps;
}

final locationProvider = FutureProvider<UserLocation>((ref) async {
  try {
    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    if (permission == LocationPermission.always || permission == LocationPermission.whileInUse) {
      final pos = await Geolocator.getCurrentPosition(desiredAccuracy: LocationAccuracy.medium);
      return UserLocation(pos.latitude, pos.longitude, fromGps: true);
    }
  } catch (_) {
    // Fallback to default center coordinates if GPS is unavailable
  }
  return const UserLocation(12.9716, 77.5946, fromGps: false);
});

class SearchFilterState {
  const SearchFilterState({
    this.query = '',
    this.radiusKm = 5.0,
    this.sort = 'distance',
    this.inStock = true,
  });

  final String query;
  final double radiusKm;
  final String sort;
  final bool inStock;

  SearchFilterState copyWith({String? query, double? radiusKm, String? sort, bool? inStock}) {
    return SearchFilterState(
      query: query ?? this.query,
      radiusKm: radiusKm ?? this.radiusKm,
      sort: sort ?? this.sort,
      inStock: inStock ?? this.inStock,
    );
  }
}

final searchFilterProvider = StateProvider<SearchFilterState>((ref) => const SearchFilterState());

final searchResultsProvider = FutureProvider<Map<String, dynamic>>((ref) async {
  final filter = ref.watch(searchFilterProvider);
  if (filter.query.trim().isEmpty) {
    return {'data': <SearchResultItem>[], 'suggestions': null};
  }

  final loc = await ref.watch(locationProvider.future);
  final client = ref.read(apiClientProvider);

  final res = await client.dio.get('/search', queryParameters: {
    'q': filter.query.trim(),
    'lat': loc.lat,
    'lng': loc.lng,
    'radius': filter.radiusKm,
    'sort': filter.sort,
    'in_stock': filter.inStock ? 1 : 0,
  });

  final rawList = (res.data['data'] as List<dynamic>? ?? []);
  final items = rawList.map((e) => SearchResultItem.fromJson(e as Map<String, dynamic>)).toList();

  return {
    'data': items,
    'suggestions': res.data['suggestions'],
  };
});

final mapMarkersProvider = FutureProvider<List<MapMarkerItem>>((ref) async {
  final filter = ref.watch(searchFilterProvider);
  if (filter.query.trim().isEmpty) {
    return [];
  }

  final loc = await ref.watch(locationProvider.future);
  final client = ref.read(apiClientProvider);

  final res = await client.dio.get('/map/markers', queryParameters: {
    'q': filter.query.trim(),
    'lat': loc.lat,
    'lng': loc.lng,
    'radius': filter.radiusKm,
  });

  final raw = (res.data['data'] as List<dynamic>? ?? []);
  return raw.map((e) => MapMarkerItem.fromJson(e as Map<String, dynamic>)).toList();
});
