import 'package:flutter/material.dart';
import '../models/consultation_model.dart';
import '../services/api_service.dart';

class WalletScreen extends StatefulWidget {
  final VoidCallback onBalanceChanged;

  const WalletScreen({super.key, required this.onBalanceChanged});

  @override
  State<WalletScreen> createState() => _WalletScreenState();
}

class _WalletScreenState extends State<WalletScreen> {
  final _api = ApiService();
  final _amountCtrl = TextEditingController();

  double _balance = 0.0;
  double _minRecharge = 50.0;
  List<int> _packs = [100, 250, 500, 1000, 2000];
  List<WalletTransactionModel> _transactions = [];
  String _paymentMethod = 'upi';
  bool _isLoading = true;
  bool _isRecharging = false;

  @override
  void initState() {
    super.initState();
    _loadWallet();
  }

  @override
  void dispose() {
    _amountCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadWallet() async {
    setState(() => _isLoading = true);
    try {
      final walletData = await _api.getWallet();
      final txList = await _api.getTransactions();

      if (!mounted) return;
      setState(() {
        _balance =
            double.tryParse(walletData['wallet_balance'].toString()) ?? 0.0;
        _minRecharge =
            double.tryParse(walletData['min_recharge'].toString()) ?? 50.0;
        _packs = (walletData['suggested_packs'] as List<dynamic>?)
                ?.map((e) => int.tryParse(e.toString()) ?? 100)
                .toList() ??
            [100, 250, 500, 1000, 2000];
        _transactions = txList;
      });
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _recharge([double? quickAmount]) async {
    final amount =
        quickAmount ?? double.tryParse(_amountCtrl.text.trim()) ?? 0.0;

    if (amount < _minRecharge) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Minimum recharge amount is ₹${_minRecharge.toStringAsFixed(0)}',
          ),
          backgroundColor: Colors.orange.shade800,
        ),
      );
      return;
    }

    setState(() => _isRecharging = true);
    try {
      final newBalance = await _api.rechargeWallet(
        amount,
        paymentMethod: _paymentMethod,
      );
      _amountCtrl.clear();
      if (!mounted) return;
      setState(() => _balance = newBalance);
      widget.onBalanceChanged();
      await _loadWallet();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('₹${amount.toStringAsFixed(0)} added to your wallet!'),
          backgroundColor: const Color(0xFF22C55E),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _isRecharging = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }

    return RefreshIndicator(
      onRefresh: _loadWallet,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Balance Card
          Container(
            padding: const EdgeInsets.all(20),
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
                const Text(
                  'Available Wallet Balance',
                  style: TextStyle(color: Colors.white70, fontSize: 13),
                ),
                const SizedBox(height: 6),
                Text(
                  '₹${_balance.toStringAsFixed(2)}',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 32,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Min recharge: ₹${_minRecharge.toStringAsFixed(0)}',
                  style: const TextStyle(color: Color(0xFFF5A623), fontSize: 12),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          // Quick Recharge Packs
          const Text(
            'Quick Recharge',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: _packs.map((pack) {
              return ActionChip(
                label: Text(
                  '+ ₹$pack',
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
                backgroundColor: const Color(0xFFEDE9FE),
                side: const BorderSide(color: Color(0xFF6C3EF4)),
                onPressed: _isRecharging ? null : () => _recharge(pack.toDouble()),
              );
            }).toList(),
          ),
          const SizedBox(height: 16),

          // Custom Recharge Form
          Row(
            children: [
              Expanded(
                flex: 2,
                child: TextField(
                  controller: _amountCtrl,
                  keyboardType: TextInputType.number,
                  textInputAction: TextInputAction.done,
                  onSubmitted: (_) => _isRecharging ? null : _recharge(),
                  decoration: const InputDecoration(
                    labelText: 'Custom Amount (₹)',
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: DropdownButtonFormField<String>(
                  initialValue: _paymentMethod,
                  decoration: const InputDecoration(
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                  items: const [
                    DropdownMenuItem(value: 'upi', child: Text('UPI')),
                    DropdownMenuItem(value: 'card', child: Text('Card')),
                    DropdownMenuItem(value: 'netbanking', child: Text('NetBank')),
                  ],
                  onChanged: (v) {
                    if (v != null) setState(() => _paymentMethod = v);
                  },
                ),
              ),
              const SizedBox(width: 10),
              ElevatedButton(
                onPressed: _isRecharging ? null : () => _recharge(),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF6C3EF4),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                ),
                child: _isRecharging
                    ? const SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Text('Add'),
              ),
            ],
          ),
          const SizedBox(height: 24),

          // Transactions List
          const Text(
            'Recent Transactions',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 10),
          if (_transactions.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Center(
                  child: Text('No transactions yet.'),
                ),
              ),
            )
          else
            ..._transactions.map((tx) {
              final isCredit = tx.type == 'credit';
              return Card(
                elevation: 0,
                margin: const EdgeInsets.only(bottom: 8),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                  side: BorderSide(color: Colors.grey.shade200),
                ),
                child: ListTile(
                  leading: CircleAvatar(
                    backgroundColor: isCredit
                        ? const Color(0xFFDCFCE7)
                        : const Color(0xFFFEE2E2),
                    child: Icon(
                      isCredit ? Icons.arrow_downward : Icons.arrow_upward,
                      color: isCredit ? const Color(0xFF16A34A) : Colors.red,
                    ),
                  ),
                  title: Text(
                    tx.description,
                    style: const TextStyle(
                      fontWeight: FontWeight.w600,
                      fontSize: 13.5,
                    ),
                  ),
                  subtitle: Text(
                    tx.referenceId ?? '',
                    style: const TextStyle(fontSize: 11.5),
                  ),
                  trailing: Text(
                    '${isCredit ? '+' : '-'}₹${tx.amount.toStringAsFixed(0)}',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 15,
                      color: isCredit ? const Color(0xFF16A34A) : Colors.red,
                    ),
                  ),
                ),
              );
            }),
        ],
      ),
    );
  }
}

