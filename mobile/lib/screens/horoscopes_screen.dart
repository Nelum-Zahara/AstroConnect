import 'package:flutter/material.dart';
import '../services/api_service.dart';

class HoroscopesScreen extends StatefulWidget {
  const HoroscopesScreen({super.key});

  @override
  State<HoroscopesScreen> createState() => _HoroscopesScreenState();
}

class _HoroscopesScreenState extends State<HoroscopesScreen> {
  final _api = ApiService();
  List<Map<String, dynamic>> _horoscopes = [];
  bool _loading = true;
  String? _error;
  int _selectedIndex = 0;

  static const _signSymbols = <String, String>{
    'Aries': '♈',
    'Taurus': '♉',
    'Gemini': '♊',
    'Cancer': '♋',
    'Leo': '♌',
    'Virgo': '♍',
    'Libra': '♎',
    'Scorpio': '♏',
    'Sagittarius': '♐',
    'Capricorn': '♑',
    'Aquarius': '♒',
    'Pisces': '♓',
  };

  @override
  void initState() {
    super.initState();
    _loadHoroscopes();
  }

  Future<void> _loadHoroscopes() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final list = await _api.getHoroscopes();
      if (mounted) {
        setState(() {
          _horoscopes = list;
          if (_selectedIndex >= list.length) _selectedIndex = 0;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline, size: 44, color: Colors.red),
              const SizedBox(height: 12),
              Text(_error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              ElevatedButton(
                onPressed: _loadHoroscopes,
                child: const Text('Retry'),
              ),
            ],
          ),
        ),
      );
    }

    if (_horoscopes.isEmpty) {
      return const Center(child: Text('No horoscopes available today.'));
    }

    final current = _horoscopes[_selectedIndex];
    final sign = current['sign']?.toString() ?? 'Aries';
    final symbol = _signSymbols[sign] ?? '✨';

    return RefreshIndicator(
      onRefresh: _loadHoroscopes,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Header banner
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF1E1B4B), Color(0xFF6C3EF4)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    CircleAvatar(
                      radius: 26,
                      backgroundColor: Colors.white.withValues(alpha: 0.16),
                      child: Text(
                        symbol,
                        style: const TextStyle(fontSize: 26, color: Color(0xFFF5A623)),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            sign,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 22,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          Text(
                            '${current['date_range'] ?? ''} • ${current['element'] ?? ''} Sign',
                            style: TextStyle(
                              color: Colors.white.withValues(alpha: 0.8),
                              fontSize: 12.5,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF5A623),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        current['mood']?.toString() ?? 'Balanced',
                        style: const TextStyle(
                          color: Color(0xFF1E1B4B),
                          fontWeight: FontWeight.bold,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Text(
                  current['prediction']?.toString() ?? '',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 14.5,
                    height: 1.5,
                  ),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    _metaPill(
                      Icons.palette_outlined,
                      'Lucky Color: ${current['lucky_color'] ?? '-'}',
                    ),
                    const SizedBox(width: 10),
                    _metaPill(
                      Icons.looks_one_outlined,
                      'Lucky No: ${current['lucky_number'] ?? '-'}',
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          const Text(
            'All Zodiac Signs',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 10),

          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: _horoscopes.length,
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 3,
              mainAxisSpacing: 10,
              crossAxisSpacing: 10,
              childAspectRatio: 1.05,
            ),
            itemBuilder: (context, index) {
              final item = _horoscopes[index];
              final itemSign = item['sign']?.toString() ?? '';
              final selected = index == _selectedIndex;
              return InkWell(
                borderRadius: BorderRadius.circular(14),
                onTap: () => setState(() => _selectedIndex = index),
                child: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: selected ? const Color(0xFF6C3EF4) : Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: selected
                          ? const Color(0xFF6C3EF4)
                          : Colors.grey.shade200,
                    ),
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        _signSymbols[itemSign] ?? '✨',
                        style: TextStyle(
                          fontSize: 26,
                          color: selected
                              ? const Color(0xFFF5A623)
                              : const Color(0xFF6C3EF4),
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        itemSign,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 13,
                          color: selected ? Colors.white : const Color(0xFF1E1B4B),
                        ),
                      ),
                      Text(
                        item['mood']?.toString() ?? '',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 10.5,
                          color: selected ? Colors.white70 : Colors.grey.shade600,
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _metaPill(IconData icon, String text) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          children: [
            Icon(icon, size: 15, color: const Color(0xFFF5A623)),
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                text,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
