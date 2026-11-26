import 'package:flutter/material.dart';
import '../models/astrologer_model.dart';
import '../models/consultation_model.dart';
import '../services/api_service.dart';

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

  Future<void> _startConsultation(String type) async {
    setState(() => _isStarting = true);
    try {
      final session =
          await _api.initiateConsultation(widget.astrologer.id, type);
      widget.onSessionUpdated();
      if (!mounted) return;
      _showActiveSessionDialog(session);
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

  void _showActiveSessionDialog(ConsultationModel session) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (dialogCtx) {
        bool isEnding = false;
        return StatefulBuilder(
          builder: (ctx, setDialogState) {
            return AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(18),
              ),
              title: Row(
                children: [
                  const Icon(Icons.circle, color: Color(0xFF22C55E), size: 14),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Live ${session.type.toUpperCase()} Session',
                      style: const TextStyle(fontSize: 18),
                    ),
                  ),
                ],
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Connected with ${widget.astrologer.name}'),
                  const SizedBox(height: 8),
                  Text(
                    'Rate: ₹${session.perMinuteRate.toStringAsFixed(0)}/min',
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Session is active. Click "End & Bill Session" when finished to calculate duration and update your wallet.',
                    style: TextStyle(fontSize: 12.5, color: Colors.black54),
                  ),
                ],
              ),
              actions: [
                ElevatedButton.icon(
                  onPressed: isEnding
                      ? null
                      : () async {
                          setDialogState(() => isEnding = true);
                          try {
                            final result =
                                await _api.endConsultation(session.id);
                            widget.onSessionUpdated();
                            if (!dialogCtx.mounted) return;
                            Navigator.of(dialogCtx).pop();
                            if (!mounted) return;
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(
                                  'Session ended. Billed ₹${result['total_billed']} (${result['duration_minutes']} min). Balance: ₹${result['wallet_balance']}',
                                ),
                                backgroundColor: const Color(0xFF22C55E),
                              ),
                            );
                          } catch (e) {
                            setDialogState(() => isEnding = false);
                            if (!mounted) return;
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(e.toString()),
                                backgroundColor: Colors.red,
                              ),
                            );
                          }
                        },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.red.shade600,
                    foregroundColor: Colors.white,
                  ),
                  icon: const Icon(Icons.call_end),
                  label: Text(isEnding ? 'Ending...' : 'End & Bill Session'),
                ),
              ],
            );
          },
        );
      },
    );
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

