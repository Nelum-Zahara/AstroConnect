import 'package:flutter/material.dart';
import '../models/astrologer_model.dart';
import '../services/api_service.dart';
import 'consultation_chat_screen.dart';

class AstrologerDetailScreen extends StatefulWidget {
  final AstrologerModel astrologer;
  final VoidCallback onSessionUpdated;

  const AstrologerDetailScreen({
    super.key,
    required this.astrologer,
    required this.onSessionUpdated,
  });

  @override
  State<AstrologerDetailScreen> createState() => _AstrologerDetailScreenState();
}

class _AstrologerDetailScreenState extends State<AstrologerDetailScreen> {
  final _api = ApiService();
  bool _isStarting = false;
  List<Map<String, dynamic>> _reviews = [];
  bool _loadingReviews = true;

  @override
  void initState() {
    super.initState();
    _loadReviews();
  }

  Future<void> _loadReviews() async {
    try {
      final list = await _api.getAstrologerReviews(widget.astrologer.id);
      if (mounted) setState(() => _reviews = list);
    } catch (_) {} finally {
      if (mounted) setState(() => _loadingReviews = false);
    }
  }

  Future<void> _startConsultation(String type) async {
    setState(() => _isStarting = true);
    try {
      final session =
          await _api.initiateConsultation(widget.astrologer.id, type);
      widget.onSessionUpdated();
      if (!mounted) return;
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => ConsultationChatScreen(
            consultation: session,
            onSessionUpdated: () {
              widget.onSessionUpdated();
              _loadReviews();
            },
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: Colors.red.shade700,
        ),
      );
    } finally {
      if (mounted) setState(() => _isStarting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final astro = widget.astrologer;

    return Scaffold(
      appBar: AppBar(
        title: Text(astro.name),
        backgroundColor: const Color(0xFF1E1B4B),
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Profile header
          Card(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(18),
            ),
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                children: [
                  CircleAvatar(
                    radius: 40,
                    backgroundColor: const Color(0xFFEDE9FE),
                    child: Text(
                      astro.name.isNotEmpty ? astro.name[0].toUpperCase() : 'A',
                      style: const TextStyle(
                        fontSize: 32,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF6C3EF4),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        astro.name,
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      if (astro.isVerified) ...[
                        const SizedBox(width: 6),
                        const Icon(
                          Icons.verified,
                          color: Color(0xFF22C55E),
                          size: 20,
                        ),
                      ],
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    astro.languages.join(' • '),
                    style: TextStyle(color: Colors.grey.shade600),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                    children: [
                      _statItem('Rating', '${astro.rating.toStringAsFixed(1)} ★'),
                      _statItem('Experience', '${astro.experienceYears} yrs'),
                      _statItem('Sessions', '${astro.totalConsultations}'),
                    ],
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Specialties
          const Text(
            'Specialties',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: astro.specialties
                .map(
                  (s) => Chip(
                    label: Text(s),
                    backgroundColor: const Color(0xFFEDE9FE),
                  ),
                )
                .toList(),
          ),
          const SizedBox(height: 16),

          // Bio
          const Text(
            'About',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 8),
          Text(
            astro.bio ?? 'Verified astrology consultant on AstroConnect.',
            style: const TextStyle(height: 1.5, color: Colors.black87),
          ),
          const SizedBox(height: 28),

          // Action buttons
          Row(
            children: [
              Expanded(
                child: ElevatedButton.icon(
                  onPressed:
                      (_isStarting || !astro.isOnline)
                          ? null
                          : () => _startConsultation('chat'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF6C3EF4),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Icon(Icons.chat_bubble_outline),
                  label: Text(
                    'Chat\n₹${astro.perMinuteChatRate.toStringAsFixed(0)}/min',
                    textAlign: TextAlign.center,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: ElevatedButton.icon(
                  onPressed:
                      (_isStarting || !astro.isOnline)
                          ? null
                          : () => _startConsultation('call'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFF5A623),
                    foregroundColor: const Color(0xFF1E1B4B),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Icon(Icons.call_outlined),
                  label: Text(
                    'Call\n₹${astro.perMinuteCallRate.toStringAsFixed(0)}/min',
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                ),
              ),
            ],
          ),
          if (!astro.isOnline)
            Padding(
              padding: const EdgeInsets.only(top: 10),
              child: Text(
                'Astrologer is currently ${astro.status}. Consultations are available when online.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12.5, color: Colors.grey.shade600),
              ),
            ),
          const SizedBox(height: 24),

          // Customer Reviews
          Text(
            'Customer Reviews (${astro.totalReviews})',
            style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 10),
          if (_loadingReviews)
            const Padding(
              padding: EdgeInsets.all(16),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_reviews.isEmpty)
            Card(
              elevation: 0,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
                side: BorderSide(color: Colors.grey.shade200),
              ),
              child: const Padding(
                padding: EdgeInsets.all(18),
                child: Center(child: Text('No reviews yet.')),
              ),
            )
          else
            ..._reviews.map((rev) {
              final user = rev['user'] as Map<String, dynamic>?;
              final userName = user?['name']?.toString() ?? 'User';
              final rating = int.tryParse(rev['rating']?.toString() ?? '5') ?? 5;
              final comment = rev['review']?.toString() ?? '';
              return Card(
                elevation: 0,
                margin: const EdgeInsets.only(bottom: 10),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                  side: BorderSide(color: Colors.grey.shade200),
                ),
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(
                            userName,
                            style: const TextStyle(fontWeight: FontWeight.bold),
                          ),
                          const Spacer(),
                          ...List.generate(
                            5,
                            (i) => Icon(
                              i < rating
                                  ? Icons.star_rounded
                                  : Icons.star_outline_rounded,
                              size: 16,
                              color: const Color(0xFFF5A623),
                            ),
                          ),
                        ],
                      ),
                      if (comment.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Text(
                          comment,
                          style: const TextStyle(
                            fontSize: 13,
                            color: Colors.black87,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _statItem(String label, String value) {
    return Column(
      children: [
        Text(
          value,
          style: const TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color: Color(0xFF1E1B4B),
          ),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
        ),
      ],
    );
  }
}

