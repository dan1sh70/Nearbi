class ProductSummaryInfo {
  ProductSummaryInfo({
    required this.id,
    required this.name,
    this.unit,
    this.brand,
    this.image,
  });

  final int id;
  final String name;
  final String? unit;
  final String? brand;
  final String? image;

  factory ProductSummaryInfo.fromJson(Map<String, dynamic> json) {
    return ProductSummaryInfo(
      id: json['id'] as int,
      name: json['name'] as String,
      unit: json['unit'] as String?,
      brand: json['brand'] as String?,
      image: json['image'] as String?,
    );
  }
}

class ShopMatch {
  ShopMatch({
    required this.shopId,
    required this.name,
    required this.address,
    required this.lat,
    required this.lng,
    required this.distanceKm,
    required this.isOpenNow,
    required this.price,
    required this.discountedPrice,
    required this.stockStatus,
    required this.directionsUrl,
    required this.mapUrl,
    required this.badges,
    required this.canOrder,
    this.phone,
    this.discountLabel,
    this.lastConfirmedAt,
  });

  final int shopId;
  final String name;
  final String address;
  final String? phone;
  final double lat;
  final double lng;
  final double distanceKm;
  final bool isOpenNow;
  final double price;
  final double discountedPrice;
  final String? discountLabel;
  final String stockStatus;
  final String? lastConfirmedAt;
  final String directionsUrl;
  final String mapUrl;
  final List<String> badges;
  final bool canOrder;

  factory ShopMatch.fromJson(Map<String, dynamic> json) {
    final loc = json['location'] as Map<String, dynamic>;
    return ShopMatch(
      shopId: json['shop_id'] as int,
      name: json['name'] as String,
      address: (json['address'] as String?) ?? '',
      phone: json['phone'] as String?,
      lat: (loc['lat'] as num).toDouble(),
      lng: (loc['lng'] as num).toDouble(),
      distanceKm: (json['distance_km'] as num).toDouble(),
      isOpenNow: json['is_open_now'] as bool? ?? false,
      price: (json['price'] as num).toDouble(),
      discountedPrice: (json['discounted_price'] as num).toDouble(),
      discountLabel: json['discount_label'] as String?,
      stockStatus: (json['stock_status'] as String?) ?? 'in_stock',
      lastConfirmedAt: json['last_confirmed_at'] as String?,
      directionsUrl: json['directions_url'] as String,
      mapUrl: json['map_url'] as String,
      badges: (json['badges'] as List<dynamic>? ?? []).map((e) => e.toString()).toList(),
      canOrder: json['can_order'] as bool? ?? false,
    );
  }
}

class SearchResultItem {
  SearchResultItem({
    required this.product,
    required this.shopCount,
    required this.minPrice,
    required this.maxPrice,
    required this.nearestKm,
    required this.shops,
  });

  final ProductSummaryInfo product;
  final int shopCount;
  final double minPrice;
  final double maxPrice;
  final double nearestKm;
  final List<ShopMatch> shops;

  factory SearchResultItem.fromJson(Map<String, dynamic> json) {
    final summary = json['summary'] as Map<String, dynamic>;
    return SearchResultItem(
      product: ProductSummaryInfo.fromJson(json['product'] as Map<String, dynamic>),
      shopCount: summary['shop_count'] as int,
      minPrice: (summary['min_price'] as num).toDouble(),
      maxPrice: (summary['max_price'] as num).toDouble(),
      nearestKm: (summary['nearest_km'] as num).toDouble(),
      shops: (json['shops'] as List<dynamic>)
          .map((e) => ShopMatch.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class MapMarkerItem {
  MapMarkerItem({
    required this.shopId,
    required this.name,
    required this.lat,
    required this.lng,
    required this.price,
    required this.discountedPrice,
    required this.stockStatus,
    required this.distanceKm,
    required this.isOpenNow,
  });

  final int shopId;
  final String name;
  final double lat;
  final double lng;
  final double price;
  final double discountedPrice;
  final String stockStatus;
  final double distanceKm;
  final bool isOpenNow;

  factory MapMarkerItem.fromJson(Map<String, dynamic> json) {
    return MapMarkerItem(
      shopId: json['shop_id'] as int,
      name: json['name'] as String,
      lat: (json['lat'] as num).toDouble(),
      lng: (json['lng'] as num).toDouble(),
      price: (json['price'] as num).toDouble(),
      discountedPrice: (json['discounted_price'] as num).toDouble(),
      stockStatus: (json['stock_status'] as String?) ?? 'in_stock',
      distanceKm: (json['distance_km'] as num).toDouble(),
      isOpenNow: json['is_open_now'] as bool? ?? false,
    );
  }
}
