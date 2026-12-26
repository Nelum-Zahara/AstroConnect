import 'package:flutter/material.dart';
import '../models/astrologer_model.dart';
import '../models/consultation_model.dart';
import '../services/api_service.dart';
import 'consultation_chat_screen.dart';

class AstrologerPanelScreen extends StatefulWidget {
  const AstrologerPanelScreen({super.key});

  @override
  State<AstrologerPanelScreen> createState() => _AstrologerPanelScreenState();
}

class _AstrologerPanelScreenState extends State<AstrologerPanelScreen> {
  final _api = ApiService();

  AstrologerModel? _profile;
  double _totalEarnings = 0.0;
  int _ongoingSessions = 0;
  List<ConsultationModel> _consultations = [];
  bool _loading = true;
  bool _togglingStatus = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadPanel();
  }

  Future<void> _loadPanel() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final profileData = await _api.getAstrologerPanelProfile();
      final consultations = await _api.getAstrologerConsultations();
      if (!mounted) return;
      setState(() {
        _profile = AstrologerModel.fromJson(
          profileData['astrologer'] as Map<String, dynamic>,
        );
        _totalEarnings =
            double.tryParse(profileData['total_earnings']?.toString() ?? '0') ??
                0.0;
        _ongoingSessions =
            int.tryParse(profileData['ongoing_sessions']?.toString() ?? '0') ??
                0;
        _consultations = consultations;
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _toggleStatus(bool online) async {
    if (_togglingStatus) return;
    setState(() => _togglingStatus = true);
    try {
      final updated =
          await _api.updateAstrologerStatus(online ? 'online' : 'offline');
      if (mounted) {
        setState(() => _profile = updated);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Status updated to ${updated.status}.'),
            backgroundColor: const Color(0xFF22C55E),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _togglingStatus = false);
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
                onPressed: _loadPanel,
                child: const Text('Retry'),
              ),
            ],
          ),
        ),
      );
    }

    final astro = _profile;
    if (astro == null) {
      return const Center(child: Text('No astrologer profile found.'));
    }

    return RefreshIndicator(
      onRefresh: _loadPanel,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Availability & Earnings card
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF1E1B4B), Color(0xFF5228D4)],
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
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            astro.name,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 19,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Status: ${astro.status.toUpperCase()}',
                            style: TextStyle(
                              color: astro.isOnline
                                  ? const Color(0xFF4ADE80)
                                  : Colors.white70,
                              fontWeight: FontWeight.w700,
                              fontSize: 12.5,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Switch(
                      value: astro.isOnline,
                      activeThumbColor: const Color(0xFF22C55E),
                      onChanged: _togglingStatus ? null : _toggleStatus,
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    _statBox(
                      'Total Earnings',
                      '₹${_totalEarnings.toStringAsFixed(0)}',
                    ),
                    const SizedBox(width: 10),
                    _statBox('Ongoing', '$_ongoingSessions'),
                    const SizedBox(width: 10),
                    _statBox('Rating', '${astro.rating.toStringAsFixed(1)} ★'),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          const Text(
            'Assigned Consultations',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 10),

          if (_consultations.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: Text('No consultations assigned yet.')),
              ),
            )
          else
            ..._consultations.map(
              (c) => Card(
                elevation: 0,
                margin: const EdgeInsets.only(bottom: 10),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                  side: BorderSide(color: Colors.grey.shade200),
                ),
                child: ListTile(
                  onTap: () {
                    Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) => ConsultationChatScreen(
                          consultation: c,
                          isAstrologerView: true,
                          onSessionUpdated: _loadPanel,
                        ),
                      ),
                    );
                  },
                  leading: CircleAvatar(
                    backgroundColor: c.status == 'ongoing'
                        ? const Color(0xFFDCFCE7)
                        : const Color(0xFFEDE9FE),
                    child: Icon(
                      c.type == 'call' ? Icons.call : Icons.chat_bubble,
                      color: c.status == 'ongoing'
                          ? const Color(0xFF16A34A)
                          : const Color(0xFF6C3EF4),
                      size: 20,
                    ),
                  ),
                  title: Text(
                    c.customerName ?? 'Customer',
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                  subtitle: Text(
                    '${c.type.toUpperCase()} • ${c.status.toUpperCase()} • ${c.durationMinutes} min',
                  ),
                  trailing: Text(
                    '₹${(c.astrologerEarning ?? c.totalAmount).toStringAsFixed(0)}',
                    style: const TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 15,
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _statBox(String label, String value) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 10),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              value,
              style: const TextStyle(
                color: Color(0xFFF5A623),
                fontSize: 16,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              style: const TextStyle(color: Colors.white70, fontSize: 11),
            ),
          ],
        ),
      ),
    );
  }
}
