import 'dart:async';
import 'package:flutter/material.dart';
import '../models/consultation_model.dart';
import '../services/api_service.dart';

class ConsultationChatScreen extends StatefulWidget {
  final ConsultationModel consultation;
  final bool isAstrologerView;
  final VoidCallback? onSessionUpdated;

  const ConsultationChatScreen({
    super.key,
    required this.consultation,
    this.isAstrologerView = false,
    this.onSessionUpdated,
  });

  @override
  State<ConsultationChatScreen> createState() => _ConsultationChatScreenState();
}

class _ConsultationChatScreenState extends State<ConsultationChatScreen> {
  final _api = ApiService();
  final _msgCtrl = TextEditingController();
  final _scrollCtrl = ScrollController();

  late ConsultationModel _consultation;
  List<Map<String, dynamic>> _messages = [];
  bool _loading = true;
  bool _sending = false;
  bool _ending = false;
  Timer? _pollTimer;
  Timer? _clockTimer;
  int _elapsedSeconds = 0;

  bool get _isOngoing => _consultation.status == 'ongoing';

  @override
  void initState() {
    super.initState();
    _consultation = widget.consultation;
    _loadMessages();

    if (_isOngoing) {
      _pollTimer = Timer.periodic(
        const Duration(seconds: 3),
        (_) => _loadMessages(silent: true),
      );
      _clockTimer = Timer.periodic(const Duration(seconds: 1), (_) {
        if (mounted) setState(() => _elapsedSeconds++);
      });
    }
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    _clockTimer?.cancel();
    _msgCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadMessages({bool silent = false}) async {
    if (!silent) setState(() => _loading = true);
    try {
      final list = await _api.getConsultationMessages(_consultation.id);
      if (!mounted) return;
      final hadMore = list.length != _messages.length;
      setState(() => _messages = list);
      if (hadMore) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (_scrollCtrl.hasClients) {
            _scrollCtrl.jumpTo(_scrollCtrl.position.maxScrollExtent);
          }
        });
      }
    } catch (e) {
      if (!silent && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (!silent && mounted) setState(() => _loading = false);
    }
  }

  Future<void> _sendMessage() async {
    final text = _msgCtrl.text.trim();
    if (text.isEmpty || _sending || !_isOngoing) return;

    setState(() => _sending = true);
    _msgCtrl.clear();
    try {
      final msg = await _api.sendConsultationMessage(_consultation.id, text);
      if (!mounted) return;
      setState(() => _messages = [..._messages, msg]);
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (_scrollCtrl.hasClients) {
          _scrollCtrl.animateTo(
            _scrollCtrl.position.maxScrollExtent,
            duration: const Duration(milliseconds: 200),
            curve: Curves.easeOut,
          );
        }
      });
    } catch (e) {
      if (mounted) {
        _msgCtrl.text = text;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _endSession() async {
    if (_ending) return;
    setState(() => _ending = true);
    try {
      final result = await _api.endConsultation(_consultation.id);
      _pollTimer?.cancel();
      _clockTimer?.cancel();
      widget.onSessionUpdated?.call();

      if (!mounted) return;
      final updatedJson = result['consultation'] as Map<String, dynamic>?;
      setState(() {
        _consultation = updatedJson != null
            ? ConsultationModel.fromJson(updatedJson)
            : ConsultationModel(
                id: _consultation.id,
                astrologerId: _consultation.astrologerId,
                astrologerName: _consultation.astrologerName,
                customerName: _consultation.customerName,
                type: _consultation.type,
                status: 'completed',
                perMinuteRate: _consultation.perMinuteRate,
                durationMinutes:
                    int.tryParse(result['duration_minutes']?.toString() ?? '1') ?? 1,
                totalAmount:
                    double.tryParse(result['total_billed']?.toString() ?? '0') ?? 0.0,
              );
      });

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Session ended. Billed ₹${result['total_billed']} (${result['duration_minutes']} min).',
          ),
          backgroundColor: const Color(0xFF22C55E),
        ),
      );

      if (!widget.isAstrologerView && _consultation.rating == null) {
        await _showRatingDialog();
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _ending = false);
    }
  }

  Future<void> _showRatingDialog() async {
    int selectedRating = 5;
    final reviewCtrl = TextEditingController();
    bool submitting = false;

    await showDialog<void>(
      context: context,
      builder: (dialogCtx) {
        return StatefulBuilder(
          builder: (ctx, setDialogState) {
            return AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(18),
              ),
              title: Text('Rate ${_consultation.astrologerName}'),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: List.generate(5, (index) {
                      final star = index + 1;
                      return IconButton(
                        onPressed: () =>
                            setDialogState(() => selectedRating = star),
                        icon: Icon(
                          star <= selectedRating
                              ? Icons.star_rounded
                              : Icons.star_outline_rounded,
                          color: const Color(0xFFF5A623),
                          size: 32,
                        ),
                      );
                    }),
                  ),
                  const SizedBox(height: 8),
                  TextField(
                    controller: reviewCtrl,
                    maxLines: 3,
                    decoration: InputDecoration(
                      hintText: 'Share your experience (optional)',
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed:
                      submitting ? null : () => Navigator.of(dialogCtx).pop(),
                  child: const Text('Later'),
                ),
                ElevatedButton(
                  onPressed: submitting
                      ? null
                      : () async {
                          setDialogState(() => submitting = true);
                          try {
                            await _api.rateConsultation(
                              _consultation.id,
                              rating: selectedRating,
                              review: reviewCtrl.text,
                            );
                            widget.onSessionUpdated?.call();
                            if (!dialogCtx.mounted) return;
                            Navigator.of(dialogCtx).pop();
                            if (!mounted) return;
                            setState(() {
                              _consultation = ConsultationModel(
                                id: _consultation.id,
                                astrologerId: _consultation.astrologerId,
                                astrologerName: _consultation.astrologerName,
                                customerName: _consultation.customerName,
                                type: _consultation.type,
                                status: _consultation.status,
                                perMinuteRate: _consultation.perMinuteRate,
                                durationMinutes: _consultation.durationMinutes,
                                totalAmount: _consultation.totalAmount,
                                rating: selectedRating,
                                review: reviewCtrl.text.trim(),
                              );
                            });
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(
                                content: Text('Thank you for your rating!'),
                                backgroundColor: Color(0xFF22C55E),
                              ),
                            );
                          } catch (e) {
                            setDialogState(() => submitting = false);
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
                    backgroundColor: const Color(0xFF6C3EF4),
                    foregroundColor: Colors.white,
                  ),
                  child: Text(submitting ? 'Saving...' : 'Submit'),
                ),
              ],
            );
          },
        );
      },
    );
    reviewCtrl.dispose();
  }

  String _formatDuration(int totalSeconds) {
    final mins = (totalSeconds ~/ 60).toString().padLeft(2, '0');
    final secs = (totalSeconds % 60).toString().padLeft(2, '0');
    return '$mins:$secs';
  }

  @override
  Widget build(BuildContext context) {
    final peerName = widget.isAstrologerView
        ? (_consultation.customerName ?? 'Customer')
        : _consultation.astrologerName;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: const Color(0xFF1E1B4B),
        foregroundColor: Colors.white,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(peerName, style: const TextStyle(fontSize: 16)),
            Text(
              _isOngoing
                  ? '${_consultation.type.toUpperCase()} • ₹${_consultation.perMinuteRate.toStringAsFixed(0)}/min • ${_formatDuration(_elapsedSeconds)}'
                  : '${_consultation.type.toUpperCase()} • ${_consultation.durationMinutes} min • ₹${_consultation.totalAmount.toStringAsFixed(0)}',
              style: const TextStyle(fontSize: 11.5, color: Color(0xFFF5A623)),
            ),
          ],
        ),
        actions: [
          if (_isOngoing)
            Padding(
              padding: const EdgeInsets.only(right: 8),
              child: TextButton.icon(
                onPressed: _ending ? null : _endSession,
                style: TextButton.styleFrom(
                  backgroundColor: Colors.red.shade600,
                  foregroundColor: Colors.white,
                ),
                icon: const Icon(Icons.call_end, size: 16),
                label: Text(_ending ? 'Ending...' : 'End'),
              ),
            )
          else if (!widget.isAstrologerView &&
              _consultation.status == 'completed' &&
              _consultation.rating == null)
            TextButton.icon(
              onPressed: _showRatingDialog,
              style: TextButton.styleFrom(foregroundColor: const Color(0xFFF5A623)),
              icon: const Icon(Icons.star_outline, size: 18),
              label: const Text('Rate'),
            ),
        ],
      ),
      body: Column(
        children: [
          if (_consultation.type == 'call' && _isOngoing)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
              color: const Color(0xFFEDE9FE),
              child: const Row(
                children: [
                  Icon(Icons.call, color: Color(0xFF6C3EF4), size: 18),
                  SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Voice call session is active. You can also exchange notes below.',
                      style: TextStyle(fontSize: 12.5, color: Color(0xFF1E1B4B)),
                    ),
                  ),
                ],
              ),
            ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _messages.isEmpty
                    ? Center(
                        child: Text(
                          _isOngoing
                              ? 'Session started. Say hello to $peerName!'
                              : 'No chat messages in this session.',
                          style: TextStyle(color: Colors.grey.shade600),
                        ),
                      )
                    : ListView.builder(
                        controller: _scrollCtrl,
                        padding: const EdgeInsets.all(14),
                        itemCount: _messages.length,
                        itemBuilder: (context, index) {
                          final msg = _messages[index];
                          final senderType = msg['sender_type']?.toString() ?? 'user';
                          final isMe = widget.isAstrologerView
                              ? senderType == 'astrologer'
                              : senderType == 'user';
                          return Align(
                            alignment: isMe
                                ? Alignment.centerRight
                                : Alignment.centerLeft,
                            child: Container(
                              margin: const EdgeInsets.only(bottom: 8),
                              padding: const EdgeInsets.symmetric(
                                horizontal: 14,
                                vertical: 10,
                              ),
                              constraints: BoxConstraints(
                                maxWidth: MediaQuery.of(context).size.width * 0.75,
                              ),
                              decoration: BoxDecoration(
                                color: isMe
                                    ? const Color(0xFF6C3EF4)
                                    : Colors.white,
                                borderRadius: BorderRadius.circular(14),
                                border: isMe
                                    ? null
                                    : Border.all(color: Colors.grey.shade200),
                              ),
                              child: Text(
                                msg['message']?.toString() ?? '',
                                style: TextStyle(
                                  color: isMe ? Colors.white : Colors.black87,
                                  fontSize: 14,
                                ),
                              ),
                            ),
                          );
                        },
                      ),
          ),
          if (_isOngoing)
            SafeArea(
              child: Container(
                padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
                decoration: BoxDecoration(
                  color: Colors.white,
                  border: Border(top: BorderSide(color: Colors.grey.shade200)),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _msgCtrl,
                        textInputAction: TextInputAction.send,
                        onSubmitted: (_) => _sendMessage(),
                        decoration: InputDecoration(
                          hintText: 'Type your message...',
                          isDense: true,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(24),
                          ),
                          contentPadding: const EdgeInsets.symmetric(
                            horizontal: 16,
                            vertical: 10,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    CircleAvatar(
                      backgroundColor: const Color(0xFF6C3EF4),
                      child: IconButton(
                        onPressed: _sending ? null : _sendMessage,
                        icon: const Icon(Icons.send, color: Colors.white, size: 18),
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
