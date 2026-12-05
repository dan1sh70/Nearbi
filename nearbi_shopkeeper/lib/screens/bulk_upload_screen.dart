import 'package:dio/dio.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import '../core/api_client.dart';

class BulkUploadScreen extends ConsumerStatefulWidget {
  const BulkUploadScreen({super.key});

  @override
  ConsumerState<BulkUploadScreen> createState() => _BulkUploadScreenState();
}

class _BulkUploadScreenState extends ConsumerState<BulkUploadScreen> {
  final _barcodeCtrl = TextEditingController();
  String _status = '';

  @override
  void dispose() {
    _barcodeCtrl.dispose();
    super.dispose();
  }

  Future<void> _lookupBarcode() async {
    try {
      final res = await ref.read(shopkeeperApiProvider).dio.post(
        '/shopkeeper/upload/barcode',
        data: {'barcode': _barcodeCtrl.text.trim()},
      );
      if (!mounted) return;
      final found = res.data['found'] as bool? ?? false;
      setState(() {
        _status = found ? 'Matched: ${res.data['product']['name']}' : 'Barcode not found in catalogue.';
      });
    } catch (e) {
      setState(() => _status = ShopkeeperApiClient.extractError(e));
    }
  }

  Future<void> _scanImage() async {
    final picker = ImagePicker();
    final photo = await picker.pickImage(source: ImageSource.camera);
    if (photo == null) return;
    try {
      final form = FormData.fromMap({'image': await MultipartFile.fromFile(photo.path)});
      final res = await ref.read(shopkeeperApiProvider).dio.post('/shopkeeper/upload/image-scan', data: form);
      if (!mounted) return;
      setState(() => _status = 'AI suggestions: ${res.data['suggestions']}');
    } catch (e) {
      setState(() => _status = ShopkeeperApiClient.extractError(e));
    }
  }

  Future<void> _uploadCsv() async {
    final picked = await FilePicker.platform.pickFiles(type: FileType.custom, allowedExtensions: ['csv', 'xlsx', 'xls']);
    final path = picked?.files.single.path;
    if (path == null) return;
    try {
      final form = FormData.fromMap({'file': await MultipartFile.fromFile(path)});
      final res = await ref.read(shopkeeperApiProvider).dio.post('/shopkeeper/upload/csv', data: form);
      if (!mounted) return;
      setState(() => _status = 'Upload queued: Job #${res.data['job']['id']}');
    } catch (e) {
      setState(() => _status = ShopkeeperApiClient.extractError(e));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Bulk Upload & Scan')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          TextField(
            controller: _barcodeCtrl,
            decoration: InputDecoration(
              labelText: 'Barcode Lookup',
              suffixIcon: IconButton(icon: const Icon(Icons.search), onPressed: _lookupBarcode),
              border: const OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: _scanImage,
            icon: const Icon(Icons.camera_alt),
            label: const Text('AI Image Scan'),
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: _uploadCsv,
            icon: const Icon(Icons.upload_file),
            label: const Text('Upload CSV / Excel'),
          ),
          if (_status.isNotEmpty) ...[
            const SizedBox(height: 20),
            Card(child: Padding(padding: const EdgeInsets.all(12), child: Text(_status))),
          ],
        ],
      ),
    );
  }
}
