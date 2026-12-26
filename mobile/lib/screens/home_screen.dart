import 'package:flutter/material.dart';
import '../models/astrologer_model.dart';
import '../models/consultation_model.dart';
import '../models/user_model.dart';
import '../services/api_service.dart';
import '../widgets/astrologer_card.dart';
import 'astrologer_detail_screen.dart';
import 'astrologer_panel_screen.dart';
import 'consultation_chat_screen.dart';
import 'horoscopes_screen.dart';
import 'login_screen.dart';
import 'profile_edit_screen.dart';
import 'wallet_screen.dart';

class HomeScreen extends StatefulWidget {
  final UserModel initialUser;

  const HomeScreen({super.key, required this.initialUser});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final _api = ApiService();
  final _searchCtrl = TextEditingController();

  late UserModel _user;
  int _selectedTab = 0;

  // Astrologers state
  String _bannerText = 'Welcome to AstroConnect!';
  List<String> _specialties = [];
  List<String> _languages = [];
  String? _selectedSpecialty;
  String? _selectedLanguage;
  bool _onlineOnly = false;
  List<AstrologerModel> _astrologers = [];
  bool _loadingAstrologers = true;

  // Consultations history state
  List<ConsultationModel> _consultations = [];
  bool _loadingHistory = false;

  @override
  void initState() {
    super.initState();
    _user = widget.initialUser;
    _loadInitialData();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadInitialData() async {
    await Future.wait([
      _refreshUser(),
      _loadBannerAndSpecialties(),
      _loadAstrologers(),
    ]);
  }

  Future<void> _refreshUser() async {
    try {
      final freshUser = await _api.getMe();
      if (mounted) setState(() => _user = freshUser);
    } catch (_) {}
  }

  Future<void> _loadBannerAndSpecialties() async {
    try {
      final banner = await _api.getBanners();
      final specs = await _api.getSpecialties();
      final langs = await _api.getLanguages();
      if (!mounted) return;
      setState(() {
        _bannerText = banner['notice_banner']?.toString() ?? _bannerText;
        _specialties = specs;
        _languages = langs;
      });
    } catch (_) {}
  }

  Future<void> _loadAstrologers() async {
    setState(() => _loadingAstrologers = true);
    try {
      final list = await _api.getAstrologers(
        search: _searchCtrl.text,
        status: _onlineOnly ? 'online' : null,
        specialty: _selectedSpecialty,
        language: _selectedLanguage,
      );
      if (mounted) setState(() => _astrologers = list);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _loadingAstrologers = false);
    }
  }

  Future<void> _loadHistory() async {
    setState(() => _loadingHistory = true);
    try {
      final list = await _api.getConsultations();
      if (mounted) setState(() => _consultations = list);
    } catch (_) {} finally {
      if (mounted) setState(() => _loadingHistory = false);
    }
  }

  Future<void> _logout() async {
    await _api.logout();
    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => const LoginScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: const Color(0xFF1E1B4B),
        foregroundColor: Colors.white,
        title: RichText(
          text: const TextSpan(
            style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
            children: [
              TextSpan(text: 'Astro'),
              TextSpan(
                text: 'Connect',
                style: TextStyle(color: Color(0xFFF5A623)),
              ),
            ],
          ),
        ),
        actions: [
          // Wallet badge button
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 10),
            child: InkWell(
              borderRadius: BorderRadius.circular(20),
              onTap: () => setState(() => _selectedTab = 2),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: const Color(0xFFF5A623)),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.account_balance_wallet_outlined,
                      size: 16,
                      color: Color(0xFFF5A623),
                    ),
                    const SizedBox(width: 6),
                    Text(
                      '₹${_user.walletBalance.toStringAsFixed(0)}',
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          IconButton(
            icon: const Icon(Icons.logout),
            tooltip: 'Logout',
            onPressed: _logout,
          ),
        ],
      ),
      body: IndexedStack(
        index: _selectedTab,
        children: [
          _buildAstrologersTab(),
          const HoroscopesScreen(),
          WalletScreen(onBalanceChanged: _refreshUser),
          _buildHistoryAndProfileTab(),
          if (_user.role == 'astrologer') const AstrologerPanelScreen(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedTab,
        onDestinationSelected: (index) {
          setState(() => _selectedTab = index);
          if (index == 3) {
            _loadHistory();
          }
        },
        destinations: [
          const NavigationDestination(
            icon: Icon(Icons.auto_awesome_outlined),
            selectedIcon: Icon(Icons.auto_awesome),
            label: 'Astrologers',
          ),
          const NavigationDestination(
            icon: Icon(Icons.nights_stay_outlined),
            selectedIcon: Icon(Icons.nights_stay),
            label: 'Horoscopes',
          ),
          const NavigationDestination(
            icon: Icon(Icons.account_balance_wallet_outlined),
            selectedIcon: Icon(Icons.account_balance_wallet),
            label: 'Wallet',
          ),
          const NavigationDestination(
            icon: Icon(Icons.history_outlined),
            selectedIcon: Icon(Icons.history),
            label: 'History',
          ),
          if (_user.role == 'astrologer')
            const NavigationDestination(
              icon: Icon(Icons.work_outline),
              selectedIcon: Icon(Icons.work),
              label: 'Panel',
            ),
        ],
      ),
    );
  }

  Widget _buildAstrologersTab() {
    return RefreshIndicator(
      onRefresh: () async {
        await _refreshUser();
        await _loadAstrologers();
      },
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Notice banner
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF6C3EF4), Color(0xFF5228D4)],
              ),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Row(
              children: [
                const Icon(Icons.campaign, color: Color(0xFFF5A623), size: 28),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    _bannerText,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),

          // Search box
          TextField(
            controller: _searchCtrl,
            onSubmitted: (_) => _loadAstrologers(),
            decoration: InputDecoration(
              hintText: 'Search astrologer by name or skill...',
              prefixIcon: const Icon(Icons.search),
              suffixIcon: _searchCtrl.text.isNotEmpty
                  ? IconButton(
                      icon: const Icon(Icons.clear),
                      onPressed: () {
                        _searchCtrl.clear();
                        _loadAstrologers();
                      },
                    )
                  : null,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
              ),
              isDense: true,
            ),
          ),
          const SizedBox(height: 12),

          // Specialty & Status filter chips
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: FilterChip(
                    label: const Text('Online Only'),
                    selected: _onlineOnly,
                    onSelected: (val) {
                      setState(() => _onlineOnly = val);
                      _loadAstrologers();
                    },
                  ),
                ),
                if (_languages.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: DropdownButtonHideUnderline(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: Colors.grey.shade300),
                        ),
                        child: DropdownButton<String?>(
                          value: _selectedLanguage,
                          hint: const Text('Language', style: TextStyle(fontSize: 13)),
                          isDense: true,
                          items: [
                            const DropdownMenuItem<String?>(
                              value: null,
                              child: Text('All Languages'),
                            ),
                            ..._languages.map(
                              (lang) => DropdownMenuItem<String?>(
                                value: lang,
                                child: Text(lang),
                              ),
                            ),
                          ],
                          onChanged: (val) {
                            setState(() => _selectedLanguage = val);
                            _loadAstrologers();
                          },
                        ),
                      ),
                    ),
                  ),
                if (_specialties.isNotEmpty) ...[
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: const Text('All'),
                      selected: _selectedSpecialty == null,
                      onSelected: (_) {
                        setState(() => _selectedSpecialty = null);
                        _loadAstrologers();
                      },
                    ),
                  ),
                  ..._specialties.map((spec) {
                    final selected = _selectedSpecialty == spec;
                    return Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(spec),
                        selected: selected,
                        onSelected: (_) {
                          setState(
                            () => _selectedSpecialty = selected ? null : spec,
                          );
                          _loadAstrologers();
                        },
                      ),
                    );
                  }),
                ],
              ],
            ),
          ),
          const SizedBox(height: 14),

          if (_loadingAstrologers)
            const Padding(
              padding: EdgeInsets.all(40),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_astrologers.isEmpty)
            const Padding(
              padding: EdgeInsets.all(40),
              child: Center(
                child: Text('No astrologers found matching your filter.'),
              ),
            )
          else
            ..._astrologers.map(
              (astro) => AstrologerCard(
                astrologer: astro,
                onTap: () {
                  Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) => AstrologerDetailScreen(
                        astrologer: astro,
                        onSessionUpdated: () {
                          _refreshUser();
                          _loadAstrologers();
                        },
                      ),
                    ),
                  );
                },
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildHistoryAndProfileTab() {
    return RefreshIndicator(
      onRefresh: () async {
        await _refreshUser();
        await _loadHistory();
      },
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Profile summary card
          Card(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
            child: ListTile(
              contentPadding: const EdgeInsets.all(16),
              leading: CircleAvatar(
                radius: 26,
                backgroundColor: const Color(0xFFEDE9FE),
                child: Text(
                  _user.name.isNotEmpty ? _user.name[0].toUpperCase() : 'U',
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF6C3EF4),
                  ),
                ),
              ),
              title: Text(
                _user.name,
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 17),
              ),
              subtitle: Text(
                '${_user.email}\nBirthplace: ${_user.placeOfBirth ?? 'Not set'}',
              ),
              trailing: IconButton(
                icon: const Icon(Icons.edit_outlined, color: Color(0xFF6C3EF4)),
                tooltip: 'Edit Profile',
                onPressed: () async {
                  final updated = await Navigator.of(context).push<UserModel>(
                    MaterialPageRoute(
                      builder: (_) => ProfileEditScreen(user: _user),
                    ),
                  );
                  if (updated != null && mounted) {
                    setState(() => _user = updated);
                  }
                },
              ),
            ),
          ),
          const SizedBox(height: 18),

          const Text(
            'Consultation History',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 10),

          if (_loadingHistory)
            const Center(child: CircularProgressIndicator())
          else if (_consultations.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: Text('No consultations yet.')),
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
                          onSessionUpdated: () {
                            _refreshUser();
                            _loadHistory();
                          },
                        ),
                      ),
                    );
                  },
                  leading: CircleAvatar(
                    backgroundColor: const Color(0xFFEDE9FE),
                    child: Icon(
                      c.type == 'call' ? Icons.call : Icons.chat_bubble,
                      color: const Color(0xFF6C3EF4),
                      size: 20,
                    ),
                  ),
                  title: Text(
                    c.astrologerName,
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                  subtitle: Text(
                    '${c.type.toUpperCase()} • ${c.durationMinutes} min • ${c.status}',
                  ),
                  trailing: Text(
                    '₹${c.totalAmount.toStringAsFixed(0)}',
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
}

